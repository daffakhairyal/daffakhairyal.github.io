<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\Setting;
use App\Services\BillingService;
use App\Services\DokuCheckoutService;
use Illuminate\Http\Request;
use RuntimeException;

class BillingController extends Controller
{
    public function index(DokuCheckoutService $doku)
    {
        $user = auth()->user();
        $orders = $user->orders()->with(['invitation', 'package'])->get();
        $pendingInvitations = $user->invitations()->where('payment_status', 'pending')->get();
        $packages = Package::activeForDisplay();
        $referralPercent = Setting::float('referral_discount_percent', 10);

        return view('dashboard.billing.index', compact(
            'user',
            'orders',
            'pendingInvitations',
            'packages',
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
                ->with('success', "Undangan {$invitation->groom_nickname} & {$invitation->bride_nickname} sudah aktif.");
        }

        $user = auth()->user();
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

        if ($invitation->payment_status !== 'pending') {
            return redirect()->route('dashboard.invitations')->with('success', 'Undangan ini sudah aktif.');
        }

        $validated = $request->validate([
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'discount_code' => ['nullable', 'string', 'max:40'],
        ]);

        $user = auth()->user();
        $package = Package::where('id', $validated['package_id'])->where('is_active', true)->firstOrFail();
        $calc = $billing->calculatePricing($user, $package, $validated['discount_code'] ?? null);

        if ($calc['promo_error'] !== null) {
            return back()
                ->withErrors(['discount_code' => $calc['promo_error']])
                ->withInput();
        }

        // Cancel older pending orders for this same invitation so invoice list stays tidy
        Order::where('invitation_id', $invitation->id)
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']);

        $dueMinutes = max(15, (int) config('services.doku.payment_due_minutes', 60));

        $order = Order::create([
            'invoice_number' => Order::generateInvoiceNumber(),
            'user_id' => $user->id,
            'invitation_id' => $invitation->id,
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

        $invitation->update(['package_id' => $package->id]);

        // If 100% promo makes final amount Rp0, fulfill immediately without gateway call
        if ($order->final_amount <= 0) {
            $billing->markOrderPaid($order, 'PROMO-100');

            return redirect()
                ->route('dashboard.billing.show', $order->invoice_number)
                ->with('success', 'Pembayaran Rp0 selesai! Undangan pasangan Anda sekarang aktif.');
        }

        try {
            $result = $doku->createPayment($order);
        } catch (RuntimeException $e) {
            $order->update(['status' => 'failed']);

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

        return redirect()->away($result['payment_url']);
    }

    public function show(string $invoiceNumber)
    {
        $order = Order::with(['invitation', 'package', 'discount', 'affiliateCommission'])
            ->where('invoice_number', $invoiceNumber)
            ->firstOrFail();

        abort_unless($order->user_id === auth()->id() || auth()->user()->is_superadmin, 403);

        return view('dashboard.billing.invoice', compact('order'));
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
            ]);

            if ($order->invitation_id) {
                session(['active_invitation_id' => $order->invitation_id]);
            }

            $bonusMsg = ! $hadBonusBefore
                ? ' Selamat! Anda otomatis mendapat bonus gratis ' . Setting::int('free_couple_quota', 3) . ' undangan pasangan berikutnya.'
                : '';

            return redirect()
                ->route('dashboard.billing.show', $order->invoice_number)
                ->with('success', "Pembayaran DOKU ({$channel}) berhasil! Undangan pasangan Anda kini aktif.{$bonusMsg}");
        }

        $order->update(['status' => 'cancelled']);

        return redirect()
            ->route('dashboard.billing.show', $order->invoice_number)
            ->with('success', 'Pembayaran dibatalkan. Anda dapat mengulang pembayaran kapan saja.');
    }
}
