<?php

namespace App\Services;

use App\Models\AffiliateCommission;
use App\Models\Discount;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\PaymentEvent;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Central pricing calculator & idempotent payment fulfillment engine.
 * Enforces:
 * - Promo akun baru: gratis 3 pasangan pertama (Setting: free_couple_quota)
 * - Diskon referral: HANYA transaksi berbayar pertama user baru
 * - Komisi affiliate (10%): HANYA dari transaksi berbayar pertama user baru
 */
class BillingService
{
    /**
     * Calculate final checkout pricing for a user, package, and optional promo code.
     */
    public function calculatePricing(User $user, Package $package, ?string $promoCode = null): array
    {
        $base = max(0, (int) $package->price);
        $promoDiscount = null;
        $promoAmount = 0;
        $promoError = null;

        $code = strtoupper(trim((string) $promoCode));
        if ($code !== '') {
            $promoDiscount = Discount::where('code', $code)->first();
            if (! $promoDiscount) {
                $promoError = "Kode promo '{$code}' tidak ditemukan.";
            } else {
                [$ok, $reason] = $promoDiscount->isValidForAmount($base);
                if (! $ok) {
                    $promoError = $reason;
                    $promoDiscount = null;
                } else {
                    $promoAmount = $promoDiscount->calculateDiscount($base);
                }
            }
        }

        // Referral discount applies ONLY on the referred user's FIRST paid order
        $referralPercent = Setting::float('referral_discount_percent', 10.0);
        $referralEligible = $user->canUseReferralDiscount() && $referralPercent > 0;
        $referralAmount = 0;
        if ($referralEligible) {
            $afterPromo = max(0, $base - $promoAmount);
            $referralAmount = (int) round($afterPromo * min(100, $referralPercent) / 100);
        }

        $final = max(0, $base - $promoAmount - $referralAmount);

        return [
            'base_amount' => $base,
            'discount' => $promoDiscount,
            'discount_code' => $promoDiscount?->code,
            'promo_discount_amount' => $promoAmount,
            'promo_error' => $promoError,
            'referral_eligible' => $referralEligible,
            'referral_percent' => $referralEligible ? $referralPercent : 0,
            'referral_discount_amount' => $referralAmount,
            'final_amount' => $final,
        ];
    }

    /**
     * Mark stale pending orders whose expires_at has passed as expired.
     */
    public function expireStaleOrders(?int $userId = null): int
    {
        $query = Order::where('status', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now());

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        return $query->update(['status' => 'expired']);
    }

    /**
     * Idempotently mark an order as PAID, unlock its Invitation, mark referral discount used,
     * increment promo usage (with row lock), award 10% Affiliate Commission on FIRST paid order,
     * and record full audit trail in payment_events.
     */
    public function markOrderPaid(
        Order $order,
        ?string $channel = null,
        ?array $payload = null,
        string $source = 'webhook',
        ?string $ip = null
    ): Order {
        return DB::transaction(function () use ($order, $channel, $payload, $source, $ip) {
            /** @var Order $locked */
            $locked = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'paid') {
                return $locked;
            }

            $previousStatus = $locked->status;
            $now = now();
            $resolvedChannel = $channel ?: ($locked->payment_channel ?: 'DOKU');

            $locked->update([
                'status' => 'paid',
                'payment_channel' => $resolvedChannel,
                'gateway_payload' => $payload ?? $locked->gateway_payload,
                'paid_at' => $now,
                'failure_reason' => null,
            ]);

            $duplicatePaidWarning = false;

            // 1. Unlock & publish the associated invitation (handle late payments safely)
            if ($locked->invitation_id) {
                $invitation = $locked->invitation()->lockForUpdate()->first();
                if ($invitation) {
                    $alreadyPaidByOtherOrder = $invitation->payment_status === 'paid'
                        && Order::where('invitation_id', $invitation->id)
                            ->where('status', 'paid')
                            ->where('id', '!=', $locked->id)
                            ->exists();

                    if ($alreadyPaidByOtherOrder) {
                        $duplicatePaidWarning = true;
                        Log::critical('Duplicate paid order detected for already-paid invitation (review for refund)', [
                            'order_id' => $locked->id,
                            'invoice' => $locked->invoice_number,
                            'invitation_id' => $invitation->id,
                            'amount' => $locked->final_amount,
                        ]);
                    } else {
                        $paidPkg = $locked->package_id ? Package::find($locked->package_id) : null;
                        $invUpdates = [
                            'package_id' => $locked->package_id,
                            'payment_status' => 'paid',
                            'paid_at' => $now,
                            'is_published' => true,
                        ];

                        // Enforce purchased package restrictions immediately upon activation
                        if ($paidPkg && ! $paidPkg->hasFeature('private_mode')) {
                            $invUpdates['is_private'] = false;
                        }
                        if ($paidPkg && ! $paidPkg->hasFeature('all_themes') && ! in_array($invitation->theme, Invitation::STARTER_THEMES, true)) {
                            $fallbackTheme = Invitation::defaultStarterThemeFor($invitation->event_type);
                            $invUpdates['theme'] = $fallbackTheme;
                            if (! $invitation->hero_photo || ! str_starts_with($invitation->hero_photo, 'uploads/')) {
                                $invUpdates['hero_photo'] = Invitation::defaultHeroFor($fallbackTheme);
                            }
                        }

                        $invitation->update($invUpdates);

                        // Cancel any other lingering pending orders for this same invitation
                        Order::where('invitation_id', $invitation->id)
                            ->where('id', '!=', $locked->id)
                            ->where('status', 'pending')
                            ->update(['status' => 'cancelled']);
                    }
                }
            }

            // 2. Increment promo voucher used_count atomically with row lock
            if ($locked->discount_id) {
                $disc = Discount::where('id', $locked->discount_id)->lockForUpdate()->first();
                if ($disc) {
                    $disc->increment('used_count');
                }
            }

            // 3. Grant first-transaction bonus (if eligible) & mark first transaction complete
            $buyer = User::where('id', $locked->user_id)->lockForUpdate()->first();
            if ($buyer) {
                $buyerUpdates = [];
                if ($buyer->bonus_quota_granted_at === null) {
                    // Always mark first-transaction bonus evaluation complete once the first paid order settles,
                    // even if the chosen package sets bonus_free_couples = 0.
                    $buyerUpdates['bonus_quota_granted_at'] = $now;

                    if (Setting::bool('first_order_bonus_enabled', true)) {
                        $pkg = $locked->package_id ? Package::find($locked->package_id) : null;
                        $bonusQuota = $pkg ? $pkg->effectiveBonusCouples() : Setting::int('free_couple_quota', 3);
                        if ($bonusQuota > 0) {
                            $buyerUpdates['free_quota'] = (int) $buyer->free_quota + $bonusQuota;
                        }
                    }
                }
                if ($buyer->referred_by && $buyer->referral_discount_used_at === null) {
                    $buyerUpdates['referral_discount_used_at'] = $now;
                }
                if ($buyerUpdates !== []) {
                    $buyer->update($buyerUpdates);
                }
            }

            // 4. Award affiliate commission (default 10%) ONLY from the referred user's FIRST paid transaction
            if ($buyer && $buyer->referred_by && $locked->final_amount > 0 && ! $duplicatePaidWarning) {
                $alreadyRewarded = AffiliateCommission::where('referred_user_id', $buyer->id)->exists();
                if (! $alreadyRewarded) {
                    $rate = Setting::float('affiliate_commission_percent', 10.0);
                    $commissionAmount = (int) round($locked->final_amount * ($rate / 100));

                    if ($commissionAmount > 0) {
                        AffiliateCommission::create([
                            'referrer_id' => $buyer->referred_by,
                            'referred_user_id' => $buyer->id,
                            'order_id' => $locked->id,
                            'order_amount' => $locked->final_amount,
                            'commission_rate' => $rate,
                            'commission_amount' => $commissionAmount,
                            'status' => 'approved',
                        ]);
                    }
                }
            }

            // 5. Audit log
            $eventType = $duplicatePaidWarning
                ? 'duplicate_paid_alert'
                : (in_array($previousStatus, ['expired', 'cancelled', 'failed'], true)
                    ? 'late_payment_recovered'
                    : ($source === 'admin_manual' ? 'admin_manual_paid' : 'order_paid'));

            PaymentEvent::record([
                'order_id' => $locked->id,
                'invoice_number' => $locked->invoice_number,
                'event_type' => $eventType,
                'status' => 'paid',
                'channel' => $resolvedChannel,
                'amount' => $locked->final_amount,
                'ip_address' => $ip,
                'message' => $duplicatePaidWarning
                    ? 'PERHATIAN: Undangan sudah pernah dibayar order lain. Perlu tinjauan refund.'
                    : "Pembayaran dilunasi via {$source} (status sebelumnya: {$previousStatus}).",
                'payload' => $payload,
            ]);

            return $locked->fresh(['invitation', 'package', 'affiliateCommission']);
        });
    }

    /**
     * Reconcile a single order directly against DOKU Check Status API (recovers missed/delayed webhooks).
     *
     * @return array{changed: bool, status: string, message: string}
     */
    public function syncOrderWithDoku(Order $order, DokuCheckoutService $doku, ?string $ip = null): array
    {
        if ($order->status === 'paid') {
            return ['changed' => false, 'status' => 'paid', 'message' => 'Transaksi sudah LUNAS.'];
        }

        $res = $doku->checkOrderStatus($order);
        $order->update(['last_synced_at' => now()]);

        if (! $res['ok']) {
            if ($order->isExpired()) {
                $order->update(['status' => 'expired']);
            }

            return ['changed' => false, 'status' => $order->status, 'message' => $res['message']];
        }

        $remote = $res['status'];

        if (in_array($remote, ['SUCCESS', 'PAID'], true)) {
            if ($res['amount'] !== null && (int) $res['amount'] !== (int) $order->final_amount) {
                PaymentEvent::record([
                    'order_id' => $order->id,
                    'invoice_number' => $order->invoice_number,
                    'event_type' => 'sync_amount_mismatch',
                    'status' => $remote,
                    'channel' => $res['channel'],
                    'amount' => $res['amount'],
                    'ip_address' => $ip,
                    'message' => "Nominal DOKU ({$res['amount']}) tidak cocok dengan invoice ({$order->final_amount}).",
                    'payload' => $res['payload'],
                ]);

                return [
                    'changed' => false,
                    'status' => $order->status,
                    'message' => 'Nominal dari DOKU tidak cocok dengan invoice. Hubungi admin.',
                ];
            }

            $this->markOrderPaid($order, $res['channel'], $res['payload'], 'doku_status_sync', $ip);

            return [
                'changed' => true,
                'status' => 'paid',
                'message' => 'Pembayaran terkonfirmasi LUNAS dari DOKU! Undangan Anda kini aktif.',
            ];
        }

        if (in_array($remote, ['FAILED', 'EXPIRED', 'CANCELLED'], true) && $order->status === 'pending') {
            $newStatus = strtolower($remote);
            $order->update([
                'status' => $newStatus,
                'payment_channel' => $res['channel'] ?: $order->payment_channel,
                'gateway_payload' => $res['payload'],
            ]);

            PaymentEvent::record([
                'order_id' => $order->id,
                'invoice_number' => $order->invoice_number,
                'event_type' => 'status_synced',
                'status' => $newStatus,
                'channel' => $res['channel'],
                'amount' => $res['amount'] ?? $order->final_amount,
                'ip_address' => $ip,
                'message' => "Status disinkronkan dari DOKU menjadi {$remote}.",
                'payload' => $res['payload'],
            ]);

            return [
                'changed' => true,
                'status' => $newStatus,
                'message' => "Status pembayaran diperbarui: {$remote}. Anda dapat membuat pembayaran baru.",
            ];
        }

        PaymentEvent::record([
            'order_id' => $order->id,
            'invoice_number' => $order->invoice_number,
            'event_type' => 'status_synced',
            'status' => strtolower($remote),
            'channel' => $res['channel'],
            'amount' => $res['amount'] ?? $order->final_amount,
            'ip_address' => $ip,
            'message' => "Sinkronisasi DOKU: transaksi masih {$remote}.",
            'payload' => $res['payload'],
        ]);

        return [
            'changed' => false,
            'status' => $order->status,
            'message' => 'Pembayaran masih menunggu penyelesaian di DOKU.',
        ];
    }
}
