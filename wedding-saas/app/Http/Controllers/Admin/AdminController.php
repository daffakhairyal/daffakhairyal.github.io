<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AffiliateCommission;
use App\Models\Discount;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\PaymentEvent;
use App\Models\Setting;
use App\Models\User;
use App\Services\BillingService;
use App\Services\DokuCheckoutService;
use App\Services\GoogleOAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function dashboard(DokuCheckoutService $doku, GoogleOAuthService $google)
    {
        $stats = [
            'revenue' => (int) Order::where('status', 'paid')->sum('final_amount'),
            'paid_orders' => Order::where('status', 'paid')->count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'users' => User::where('is_superadmin', false)->count(),
            'google_users' => Schema::hasColumn('users', 'google_id') ? User::whereNotNull('google_id')->count() : 0,
            'invitations' => Invitation::count(),
            'affiliate_unpaid' => (int) AffiliateCommission::where('status', 'approved')->sum('commission_amount'),
            'affiliate_paid' => (int) AffiliateCommission::where('status', 'paid_out')->sum('commission_amount'),
            'active_packages' => Package::where('is_active', true)->count(),
            'active_discounts' => Discount::where('is_active', true)->count(),
        ];

        $recentOrders = Order::with(['user', 'invitation', 'package'])->latest()->take(8)->get();
        $recentCommissions = AffiliateCommission::with(['referrer', 'referredUser', 'order'])->latest()->take(6)->get();

        return view('admin.dashboard', compact('stats', 'recentOrders', 'recentCommissions', 'doku', 'google'));
    }

    /* ================= REGISTERED USERS ================= */
    public function users(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', 'all');
        $provider = (string) $request->query('provider', 'all');
        $billingFilter = (string) $request->query('billing', 'all');
        $hasGoogleCol = Schema::hasColumn('users', 'google_id');

        $kpi = [
            'total' => User::count(),
            'regular' => User::where('is_superadmin', false)->count(),
            'new_this_month' => User::where('created_at', '>=', now()->startOfMonth())->count(),
            'google' => $hasGoogleCol ? User::whereNotNull('google_id')->count() : 0,
            'paying' => User::whereHas('orders', fn ($q) => $q->where('status', 'paid'))->count(),
        ];

        $query = User::query()
            ->with(['referrer'])
            ->withCount([
                'invitations',
                'referrals',
                'orders as paid_orders_count' => fn ($q) => $q->where('status', 'paid'),
            ])
            ->withSum(['orders as total_spent' => fn ($q) => $q->where('status', 'paid')], 'final_amount')
            ->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('referral_code', 'like', "%{$search}%");
            });
        }

        if ($role === 'superadmin') {
            $query->where('is_superadmin', true);
        } elseif ($role === 'user') {
            $query->where('is_superadmin', false);
        }

        if ($hasGoogleCol && $provider === 'google') {
            $query->whereNotNull('google_id');
        } elseif ($hasGoogleCol && $provider === 'email') {
            $query->whereNull('google_id');
        }

        if ($billingFilter === 'paid') {
            $query->whereHas('orders', fn ($q) => $q->where('status', 'paid'));
        } elseif ($billingFilter === 'unpaid') {
            $query->whereDoesntHave('orders', fn ($q) => $q->where('status', 'paid'));
        }

        $users = $query->paginate(20)->withQueryString();

        return view('admin.users', compact('users', 'kpi', 'search', 'role', 'provider', 'billingFilter'));
    }

    public function showUser(User $user)
    {
        $user->load([
            'referrer',
            'invitations' => fn ($q) => $q->with('package')->withCount(['guests', 'rsvps'])->latest(),
            'orders' => fn ($q) => $q->with(['invitation', 'package'])->latest(),
            'referrals' => fn ($q) => $q->latest(),
            'affiliateCommissions' => fn ($q) => $q->with(['referredUser', 'order'])->latest(),
        ]);

        return view('admin.user-show', compact('user'));
    }

    public function toggleUserAdmin(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'Anda tidak dapat mengubah status Superadmin milik akun sendiri.']);
        }

        $user->update(['is_superadmin' => ! $user->is_superadmin]);

        return back()->with('success', $user->is_superadmin
            ? "{$user->name} sekarang memiliki akses Superadmin."
            : "Akses Superadmin untuk {$user->name} telah dicabut.");
    }

    /* ================= PACKAGES ================= */
    public function packages()
    {
        $packages = Package::withCount('orders')->orderBy('sort_order')->orderBy('price')->get();
        $featureCatalog = Package::FEATURE_CATALOG;

        return view('admin.packages', compact('packages', 'featureCatalog'));
    }

    public function storePackage(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9\-]+$/', 'unique:packages,slug'],
            'price' => ['required', 'integer', 'min:0'],
            'badge' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:500'],
            'features_text' => ['nullable', 'string'],
            'feature_flags' => ['nullable', 'array'],
            'max_guests' => ['nullable', 'integer', 'min:1'],
            'max_galleries' => ['nullable', 'integer', 'min:1'],
            'bonus_free_couples' => ['nullable', 'integer', 'min:0', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $slug = trim((string) ($validated['slug'] ?? '')) ?: Str::slug($validated['name']);
        while (Package::where('slug', $slug)->exists()) {
            $slug .= '-' . strtolower(Str::random(3));
        }

        Package::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'price' => (int) $validated['price'],
            'badge' => $validated['badge'] ?: null,
            'description' => $validated['description'] ?: null,
            'features' => $this->parseLines($validated['features_text'] ?? ''),
            'feature_flags' => Package::normalizeFlags($request->input('feature_flags', [])),
            'max_guests' => $validated['max_guests'] ?: null,
            'max_galleries' => $validated['max_galleries'] ?: null,
            'bonus_free_couples' => ($validated['bonus_free_couples'] ?? '') === '' || $validated['bonus_free_couples'] === null ? null : (int) $validated['bonus_free_couples'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.packages')->with('success', "Paket '{$validated['name']}' berhasil ditambahkan.");
    }

    public function updatePackage(Request $request, Package $package)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9\-]+$/', Rule::unique('packages', 'slug')->ignore($package->id)],
            'price' => ['required', 'integer', 'min:0'],
            'badge' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:500'],
            'features_text' => ['nullable', 'string'],
            'feature_flags' => ['nullable', 'array'],
            'max_guests' => ['nullable', 'integer', 'min:1'],
            'max_galleries' => ['nullable', 'integer', 'min:1'],
            'bonus_free_couples' => ['nullable', 'integer', 'min:0', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $package->update([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'price' => (int) $validated['price'],
            'badge' => $validated['badge'] ?: null,
            'description' => $validated['description'] ?: null,
            'features' => $this->parseLines($validated['features_text'] ?? ''),
            'feature_flags' => Package::normalizeFlags($request->input('feature_flags', [])),
            'max_guests' => $validated['max_guests'] ?: null,
            'max_galleries' => $validated['max_galleries'] ?: null,
            'bonus_free_couples' => ($validated['bonus_free_couples'] ?? '') === '' || $validated['bonus_free_couples'] === null ? null : (int) $validated['bonus_free_couples'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.packages')->with('success', "Paket '{$package->name}' berhasil diperbarui.");
    }

    public function destroyPackage(Package $package)
    {
        $name = $package->name;
        $package->delete();

        return redirect()->route('admin.packages')->with('success', "Paket '{$name}' berhasil dihapus.");
    }

    /* ================= DISCOUNTS / PROMO CODES ================= */
    public function discounts()
    {
        $discounts = Discount::latest()->get();

        return view('admin.discounts', compact('discounts'));
    }

    public function storeDiscount(Request $request)
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_\-]+$/', 'unique:discounts,code'],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['percent', 'fixed'])],
            'value' => ['required', 'integer', 'min:1'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'min_amount' => ['nullable', 'integer', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($validated['type'] === 'percent' && $validated['value'] > 100) {
            return back()->withErrors(['value' => 'Diskon persen maksimal 100%.'])->withInput();
        }

        Discount::create([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'type' => $validated['type'],
            'value' => (int) $validated['value'],
            'max_discount' => $validated['max_discount'] ?: null,
            'min_amount' => (int) ($validated['min_amount'] ?? 0),
            'max_uses' => $validated['max_uses'] ?: null,
            'starts_at' => $validated['starts_at'] ?: null,
            'ends_at' => $validated['ends_at'] ?: null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.discounts')->with('success', "Voucher promo '{$validated['code']}' berhasil dibuat.");
    }

    public function updateDiscount(Request $request, Discount $discount)
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_\-]+$/', Rule::unique('discounts', 'code')->ignore($discount->id)],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['percent', 'fixed'])],
            'value' => ['required', 'integer', 'min:1'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'min_amount' => ['nullable', 'integer', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($validated['type'] === 'percent' && $validated['value'] > 100) {
            return back()->withErrors(['value' => 'Diskon persen maksimal 100%.'])->withInput();
        }

        $discount->update([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'type' => $validated['type'],
            'value' => (int) $validated['value'],
            'max_discount' => $validated['max_discount'] ?: null,
            'min_amount' => (int) ($validated['min_amount'] ?? 0),
            'max_uses' => $validated['max_uses'] ?: null,
            'starts_at' => $validated['starts_at'] ?: null,
            'ends_at' => $validated['ends_at'] ?: null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.discounts')->with('success', "Voucher '{$discount->code}' berhasil diperbarui.");
    }

    public function destroyDiscount(Discount $discount)
    {
        $code = $discount->code;
        $discount->delete();

        return redirect()->route('admin.discounts')->with('success', "Voucher '{$code}' berhasil dihapus.");
    }

    /* ================= ORDERS & AUDIT LOG ================= */
    public function orders(Request $request, BillingService $billing, DokuCheckoutService $doku)
    {
        $billing->expireStaleOrders();

        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));
        $query = Order::with(['user', 'invitation', 'package', 'referrer'])->latest();

        if (in_array($status, ['pending', 'paid', 'failed', 'expired', 'cancelled'], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $orders = $query->paginate(25)->withQueryString();
        $recentEvents = Schema::hasTable('payment_events')
            ? PaymentEvent::latest('created_at')->take(20)->get()
            : collect();

        return view('admin.orders', compact('orders', 'status', 'search', 'recentEvents', 'doku'));
    }

    public function syncOrderStatus(Request $request, Order $order, BillingService $billing, DokuCheckoutService $doku)
    {
        $result = $billing->syncOrderWithDoku($order, $doku, $request->ip());

        return back()->with('success', "[{$order->invoice_number}] {$result['message']}");
    }

    public function markOrderPaid(Request $request, Order $order, BillingService $billing)
    {
        $billing->markOrderPaid(
            $order,
            'ADMIN-MANUAL',
            ['verified_by' => auth()->user()->email],
            'admin_manual',
            $request->ip()
        );

        return back()->with('success', "Invoice {$order->invoice_number} ditandai LUNAS dan undangan diaktifkan.");
    }

    /* ================= AFFILIATES & COMMISSIONS ================= */
    public function affiliates()
    {
        $commissions = AffiliateCommission::with(['referrer', 'referredUser', 'order'])->latest()->get();
        $topAffiliates = User::whereHas('referrals')
            ->withCount('referrals')
            ->withSum(['affiliateCommissions as total_commission' => fn ($q) => $q->whereIn('status', ['approved', 'paid_out'])], 'commission_amount')
            ->withSum(['affiliateCommissions as unpaid_commission' => fn ($q) => $q->where('status', 'approved')], 'commission_amount')
            ->orderByDesc('total_commission')
            ->get();

        return view('admin.affiliates', compact('commissions', 'topAffiliates'));
    }

    public function markCommissionPaidOut(Request $request, AffiliateCommission $commission)
    {
        $validated = $request->validate([
            'payout_note' => ['nullable', 'string', 'max:255'],
        ]);

        $commission->update([
            'status' => 'paid_out',
            'paid_out_at' => now(),
            'payout_note' => $validated['payout_note'] ?: 'Ditransfer oleh Superadmin',
        ]);

        return redirect()->route('admin.affiliates')->with('success', 'Komisi affiliate berhasil ditandai sudah ditransfer (Paid Out).');
    }

    /* ================= BONUS PROMO DASHBOARD (GRATIS X PASANGAN SETELAH TRANSAKSI KE-1) ================= */
    public function bonusPromo(Request $request)
    {
        $filter = $request->query('filter', 'all');
        $search = trim((string) $request->query('q', ''));

        $bonusEnabled = Setting::bool('first_order_bonus_enabled', true);
        $defaultQuota = Setting::int('free_couple_quota', 3);

        $allUsers = User::where('is_superadmin', false)->get();
        $kpi = [
            'granted_users' => $allUsers->whereNotNull('bonus_quota_granted_at')->count(),
            'total_quota_granted' => (int) $allUsers->sum('free_quota'),
            'total_quota_used' => (int) $allUsers->sum('free_used'),
            'total_quota_remaining' => (int) $allUsers->sum(fn (User $u) => $u->remainingFreeQuota()),
        ];

        $query = User::where('is_superadmin', false)
            ->withCount([
                'invitations',
                'orders as paid_orders_count' => fn ($q) => $q->where('status', 'paid'),
            ])
            ->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($filter === 'granted') {
            $query->whereNotNull('bonus_quota_granted_at');
        } elseif ($filter === 'remaining') {
            $query->whereColumn('free_quota', '>', 'free_used');
        } elseif ($filter === 'pending') {
            $query->whereNull('bonus_quota_granted_at');
        }

        $users = $query->get();
        $packages = Package::orderBy('sort_order')->orderBy('price')->get();

        return view('admin.bonus-promo', compact(
            'bonusEnabled',
            'defaultQuota',
            'kpi',
            'users',
            'packages',
            'filter',
            'search'
        ));
    }

    public function updateBonusPromo(Request $request)
    {
        $validated = $request->validate([
            'first_order_bonus_enabled' => ['nullable', 'boolean'],
            'free_couple_quota' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        $enabled = $request->boolean('first_order_bonus_enabled');
        Setting::setValue('first_order_bonus_enabled', $enabled ? '1' : '0');
        Setting::setValue('free_couple_quota', (int) $validated['free_couple_quota']);

        return redirect()
            ->route('admin.bonus-promo')
            ->with('success', $enabled
                ? "Fitur Bonus Promo AKTIF: user baru otomatis mendapat gratis {$validated['free_couple_quota']} pasangan setelah transaksi pertama!"
                : 'Fitur Bonus Promo Gratis Pasangan dinonaktifkan.');
    }

    public function updateUserQuota(Request $request, User $user)
    {
        $validated = $request->validate([
            'free_quota' => ['required', 'integer', 'min:0', 'max:500'],
            'free_used' => ['required', 'integer', 'min:0', 'max:500'],
        ]);

        $user->update([
            'free_quota' => (int) $validated['free_quota'],
            'free_used' => min((int) $validated['free_used'], (int) $validated['free_quota']),
        ]);

        return redirect()
            ->route('admin.bonus-promo')
            ->with('success', "Kuota gratis untuk {$user->name} berhasil diperbarui ({$user->remainingFreeQuota()} tersisa dari {$user->free_quota}).");
    }

    /* ================= GLOBAL SETTINGS ================= */
    public function settings(DokuCheckoutService $doku)
    {
        $settings = [
            'first_order_bonus_enabled' => Setting::bool('first_order_bonus_enabled', true),
            'free_couple_quota' => Setting::int('free_couple_quota', 3),
            'referral_discount_percent' => Setting::float('referral_discount_percent', 10),
            'affiliate_commission_percent' => Setting::float('affiliate_commission_percent', 10),
        ];

        return view('admin.settings', compact('settings', 'doku'));
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'first_order_bonus_enabled' => ['nullable', 'boolean'],
            'free_couple_quota' => ['required', 'integer', 'min:0', 'max:100'],
            'referral_discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'affiliate_commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        Setting::setValue('first_order_bonus_enabled', $request->boolean('first_order_bonus_enabled') ? '1' : '0');
        Setting::setValue('free_couple_quota', $validated['free_couple_quota']);
        Setting::setValue('referral_discount_percent', $validated['referral_discount_percent']);
        Setting::setValue('affiliate_commission_percent', $validated['affiliate_commission_percent']);

        return redirect()->route('admin.settings')->with('success', 'Pengaturan kuota promo, diskon referral & komisi affiliate berhasil disimpan.');
    }

    private function parseLines(string $raw): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw))));
    }
}
