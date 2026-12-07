<?php

namespace App\Services;

use App\Models\AffiliateCommission;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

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
     * Idempotently mark an order as PAID, unlock its Invitation, mark referral discount used,
     * increment promo usage, and award 10% Affiliate Commission on the referred user's FIRST paid order.
     */
    public function markOrderPaid(Order $order, ?string $channel = null, ?array $payload = null): Order
    {
        return DB::transaction(function () use ($order, $channel, $payload) {
            /** @var Order $locked */
            $locked = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'paid') {
                return $locked;
            }

            $now = now();
            $locked->update([
                'status' => 'paid',
                'payment_channel' => $channel ?: ($locked->payment_channel ?: 'DOKU'),
                'gateway_payload' => $payload ?? $locked->gateway_payload,
                'paid_at' => $now,
            ]);

            // 1. Unlock & publish the associated couple invitation
            if ($locked->invitation_id) {
                $invitation = $locked->invitation()->lockForUpdate()->first();
                if ($invitation) {
                    $invitation->update([
                        'package_id' => $locked->package_id,
                        'payment_status' => 'paid',
                        'paid_at' => $now,
                        'is_published' => true,
                    ]);
                }
            }

            // 2. Increment promo voucher used_count if applied
            if ($locked->discount_id) {
                Discount::where('id', $locked->discount_id)->increment('used_count');
            }

            // 3. Grant first-transaction bonus (if feature enabled, respecting per-package override or global default) & mark referral discount used
            $buyer = User::where('id', $locked->user_id)->lockForUpdate()->first();
            if ($buyer) {
                $buyerUpdates = [];
                if ($buyer->bonus_quota_granted_at === null && Setting::bool('first_order_bonus_enabled', true)) {
                    $pkg = $locked->package_id ? Package::find($locked->package_id) : null;
                    $bonusQuota = $pkg ? $pkg->effectiveBonusCouples() : Setting::int('free_couple_quota', 3);
                    if ($bonusQuota > 0) {
                        $buyerUpdates['free_quota'] = (int) $buyer->free_quota + $bonusQuota;
                        $buyerUpdates['bonus_quota_granted_at'] = $now;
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
            if ($buyer && $buyer->referred_by && $locked->final_amount > 0) {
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

            return $locked->fresh(['invitation', 'package', 'affiliateCommission']);
        });
    }
}
