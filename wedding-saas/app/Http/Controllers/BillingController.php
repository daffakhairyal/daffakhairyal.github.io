<?php

namespace App\Http\Controllers;

use App\Models\Discount;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\PaymentEvent;
use App\Models\Setting;
use App\Services\BillingService;
use App\Services\DokuCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class BillingController extends Controller
{
    public function index(BillingService $billing, DokuCheckoutService $doku)
    {
        $user = auth()->user();
        $billing->expireStaleOrders($user->id);

        $orders = $user->orders()->with(['invitation', 'package'])->get();
        $pendingInvitations = $user->invitations()->with('package')->where('payment_status', 'pending')->get();
        $packages = Package::activeForDisplay();
        $selectedPackage = $pendingInvitations->first(fn (Invitation $inv) => $inv->package !== null)?->package
            ?? Package::resolveActiveBySlugOrId(session('preferred_package_id'));
        $bonusSummary = Package::activeBonusSummary();
        $referralPercent = Setting::float('referral_discount_percent', 10);

        return view('dashboard.billing.index', compact(
            'user',
            'orders',
            'pendingInvitations',
            'packages',
            'selectedPackage',
            'bonusSummary',
            'referralPercent',
            'doku'
        ));
    }

    public function checkout(Invitation $invitation, BillingService $billing, DokuCheckoutService $doku)
    {
        abort_unless($invitation->user_id === auth()->id(), 403);

        if ($invitation->payment_status !== 'pending') {
            return redirect()
                ->route('dashboard.content')
                ->with('success', "Undangan {$invitation->displayName()} sudah aktif.");
        }

        $user = auth()->user();
        $billing->expireStaleOrders($user->id);

        $packages = Package::activeForDisplay();
        $selectedPackage = $packages->firstWhere('id', $invitation->package_id)
            ?? $packages->firstWhere('is_featured', true)
            ?? $packages->first();

        $pricing = $selectedPackage
            ? $billing->calculatePricing($user, $selectedPackage)
            : null;

        return view('dashboard.billing.checkout', compact(
            'invitation',
            'user',
            'packages',
            'selectedPackage',
            'pricing',
            'doku'
        ));
    }

    public function preview(Request $request, BillingService $billing)
    {
        $validated = $request->validate([
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'discount_code' => ['nullable', 'string', 'max:40'],
        ]);

        $package = Package::where('id', $validated['package_id'])->where('is_active', true)->firstOrFail();
        $calc = $billing->calculatePricing(auth()->user(), $package, $validated['discount_code'] ?? null);

        return response()->json([
            'ok' => $calc['promo_error'] === null,
            'base_amount' => $calc['base_amount'],
            'promo_discount_amount' => $calc['promo_discount_amount'],
            'referral_eligible' => $calc['referral_eligible'],
            'referral_percent' => $calc['referral_percent'],
            'referral_discount_amount' => $calc['referral_discount_amount'],
            'final_amount' => $calc['final_amount'],
            'discount_code' => $calc['discount_code'],
            'promo_error' => $calc['promo_error'],
        ]);
    }

    public function pay(
        Request $request,
        Invitation $invitation,
        BillingService $billing,
        DokuCheckoutService $doku
    ) {
        abort_unless($invitation->user_id === auth()->id(), 403);

        $validated = $request->validate([
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'discount_code' => ['nullable', 'string', 'max:40'],
        ]);

        $user = auth()->user();
        $package = Package::where('id', $validated['package_id'])->where('is_active', true)->firstOrFail();

        // Atomic cache lock prevents double-click / multi-tab race conditions creating duplicate DOKU invoices
        $lock = Cache::lock("checkout:inv:{$invitation->id}", 15);
        if (! $lock->get()) {
            return back()->withErrors([
                'payment' => 'Permintaan pembayaran untuk undangan ini sedang diproses. Mohon tunggu beberapa detik.',
            ]);
        }

        try {
            $txResult = DB::transaction(function () use ($invitation, $user, $package, $validated, $billing, $doku) {
                /** @var Invitation $lockedInv */
                $lockedInv = Invitation::where('id', $invitation->id)->lockForUpdate()->firstOrFail();

                if ($lockedInv->payment_status !== 'pending') {
                    return ['already_paid' => true];
                }

                // Lock voucher row if provided so limited quota cannot be oversubscribed concurrently
                $promoCode = strtoupper(trim((string) ($validated['discount_code'] ?? '')));
                if ($promoCode !== '') {
                    Discount::where('code', $promoCode)->lockForUpdate()->first();
                }

                $calc = $billing->calculatePricing($user, $package, $promoCode !== '' ? $promoCode : null);
                if ($calc['promo_error'] !== null) {
                    return ['promo_error' => $calc['promo_error']];
                }

                // Reuse existing active pending order if exact same package, promo & amount (prevents duplicate charges)
                $existingActive = Order::where('invitation_id', $lockedInv->id)
                    ->where('status', 'pending')
                    ->where('package_id', $package->id)
                    ->where('final_amount', $calc['final_amount'])
                    ->where(function ($q) use ($calc) {
                        if ($calc['discount_code']) {
                            $q->where('discount_code', $calc['discount_code']);
                        } else {
                            $q->whereNull('discount_code');
                        }
                    })
                    ->whereNotNull('payment_url')
                    ->where('expires_at', '>', now()->addMinutes(3))
                    ->latest()
                    ->first();

                if ($existingActive) {
                    return ['reuse_order' => $existingActive];
                }

                // Expire/cancel older pending orders for this invitation before creating a fresh invoice
                Order::where('invitation_id', $lockedInv->id)
                    ->where('status', 'pending')
                    ->update(['status' => 'cancelled']);

                $dueMinutes = max(15, (int) config('services.doku.payment_due_minutes', 60));

                $order = Order::create([
                    'invoice_number' => Order::generateInvoiceNumber(),
                    'idempotency_key' => (string) Str::uuid(),
                    'user_id' => $user->id,
                    'invitation_id' => $lockedInv->id,
                    'package_id' => $package->id,
                    'discount_id' => $calc['discount']?->id,
                    'discount_code' => $calc['discount_code'],
                    'referrer_id' => $user->referred_by,
                    'base_amount' => $calc['base_amount'],
                    'promo_discount_amount' => $calc['promo_discount_amount'],
                    'referral_discount_amount' => $calc['referral_discount_amount'],
                    'final_amount' => $calc['final_amount'],
                    'status' => 'pending',
                    'payment_gateway' => $doku->isConfigured() ? 'doku' : 'doku_simulator',
                    'expires_at' => now()->addMinutes($dueMinutes),
                ]);

                $lockedInv->update(['package_id' => $package->id]);

                return ['order' => $order];
            });

            if (! empty($txResult['already_paid'])) {
                return redirect()->route('dashboard.invitations')->with('success', 'Undangan ini sudah aktif.');
            }

            if (! empty($txResult['promo_error'])) {
                return back()
                    ->withErrors(['discount_code' => $txResult['promo_error']])
                    ->withInput();
            }

            if (! empty($txResult['reuse_order'])) {
                /** @var Order $reuse */
                $reuse = $txResult['reuse_order'];

                return redirect()->away($reuse->payment_url);
            }

            /** @var Order $order */
            $order = $txResult['order'];

            // If 100% promo makes final amount Rp0, fulfill immediately without gateway call
            if ($order->final_amount <= 0) {
                $billing->markOrderPaid($order, 'PROMO-100', ['promo_code' => $order->discount_code], 'promo_100', $request->ip());

                return redirect()
                    ->route('dashboard.billing.show', $order->invoice_number)
                    ->with('success', 'Pembayaran Rp0 selesai! Undangan Anda sekarang aktif.');
            }

            try {
                $result = $doku->createPayment($order);
            } catch (RuntimeException $e) {
                $order->update([
                    'status' => 'failed',
                    'failure_reason' => Str::limit($e->getMessage(), 480),
                ]);

                PaymentEvent::record([
                    'order_id' => $order->id,
                    'invoice_number' => $order->invoice_number,
                    'event_type' => 'checkout_failed',
                    'status' => 'failed',
                    'amount' => $order->final_amount,
                    'ip_address' => $request->ip(),
                    'message' => $e->getMessage(),
                ]);

                return back()
                    ->withErrors(['payment' => 'DOKU Checkout error: ' . $e->getMessage()])
                    ->withInput();
            }

            $order->update([
                'payment_gateway' => $result['gateway'],
                'payment_url' => $result['payment_url'],
                'gateway_reference' => $result['gateway_reference'],
                'gateway_payload' => $result['payload'],
            ]);

            PaymentEvent::record([
                'order_id' => $order->id,
                'invoice_number' => $order->invoice_number,
                'event_type' => 'checkout_created',
                'status' => 'pending',
                'channel' => strtoupper($result['gateway']),
                'amount' => $order->final_amount,
                'ip_address' => $request->ip(),
                'message' => 'Link pembayaran DOKU Checkout berhasil dibuat.',
            ]);

            return redirect()->away($result['payment_url']);
        } finally {
            $lock->release();
        }
    }

    public function show(Request $request, string $invoiceNumber, BillingService $billing, DokuCheckoutService $doku)
    {
        $order = Order::with(['invitation', 'package', 'discount', 'affiliateCommission'])
            ->where('invoice_number', $invoiceNumber)
            ->firstOrFail();

        abort_unless($order->user_id === auth()->id() || auth()->user()->is_superadmin, 403);

        // Auto-reconcile pending DOKU order when user returns from payment page (rate-limited 1x / 10s)
        if (
            $order->status === 'pending'
            && $order->payment_gateway === 'doku'
            && $doku->isConfigured()
            && (! $order->last_synced_at || $order->last_synced_at->lt(now()->subSeconds(10)))
        ) {
            $sync = $billing->syncOrderWithDoku($order, $doku, $request->ip());
            $order->refresh()->load(['invitation', 'package', 'discount', 'affiliateCommission']);
            if ($sync['changed'] && $sync['status'] === 'paid') {
                session()->flash('success', $sync['message']);
            }
        } elseif ($order->isExpired()) {
            $order->update(['status' => 'expired']);
        }

        return view('dashboard.billing.invoice', compact('order', 'doku'));
    }

    public function syncStatus(Request $request, string $invoiceNumber, BillingService $billing, DokuCheckoutService $doku)
    {
        $order = Order::where('invoice_number', $invoiceNumber)->firstOrFail();
        abort_unless($order->user_id === auth()->id() || auth()->user()->is_superadmin, 403);

        $result = $billing->syncOrderWithDoku($order, $doku, $request->ip());

        return redirect()
            ->route('dashboard.billing.show', $order->invoice_number)
            ->with('success', $result['message']);
    }

    public function simulator(string $invoiceNumber)
    {
        $order = Order::with(['invitation', 'package', 'user'])
            ->where('invoice_number', $invoiceNumber)
            ->firstOrFail();

        abort_unless($order->user_id === auth()->id() || auth()->user()->is_superadmin, 403);

        if ($order->status === 'paid') {
            return redirect()->route('dashboard.billing.show', $order->invoice_number);
        }

        return view('dashboard.billing.doku-simulator', compact('order'));
    }

    public function simulatorComplete(Request $request, string $invoiceNumber, BillingService $billing)
    {
        $order = Order::where('invoice_number', $invoiceNumber)->firstOrFail();
        abort_unless($order->user_id === auth()->id() || auth()->user()->is_superadmin, 403);

        $action = $request->input('action', 'success');
        $channel = $request->input('channel', 'QRIS');

        if ($action === 'success') {
            $hadBonusBefore = (bool) $order->user?->hasReceivedBonusQuota();
            $billing->markOrderPaid($order, 'DOKU-' . strtoupper($channel), [
                'simulated' => true,
                'channel' => $channel,
                'paid_at' => now()->toIso8601String(),
            ], 'doku_simulator', $request->ip());

            if ($order->invitation_id) {
                session(['active_invitation_id' => $order->invitation_id]);
            }

            $grantedBonus = $order->package ? $order->package->effectiveBonusCouples() : Package::maxActiveBonusCouples();
            $bonusMsg = (! $hadBonusBefore && $grantedBonus > 0)
                ? " Selamat! Anda otomatis mendapat bonus gratis {$grantedBonus} undangan berikutnya."
                : '';

            return redirect()
                ->route('dashboard.billing.show', $order->invoice_number)
                ->with('success', "Pembayaran DOKU ({$channel}) berhasil! Undangan Anda kini aktif.{$bonusMsg}");
        }

        $order->update(['status' => 'cancelled']);

        return redirect()
            ->route('dashboard.billing.show', $order->invoice_number)
            ->with('success', 'Pembayaran dibatalkan. Anda dapat mengulang pembayaran kapan saja.');
    }
}
