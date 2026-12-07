<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;

class AffiliateController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $code = $user->ensureReferralCode();
        $referralLink = route('register', ['ref' => $code]);
        $commissionPercent = Setting::float('affiliate_commission_percent', 10);
        $referralDiscountPercent = Setting::float('referral_discount_percent', 10);
        $banks = User::indonesianBanks();

        $referrals = $user->referrals()
            ->withCount(['invitations', 'orders as paid_orders_count' => fn ($q) => $q->where('status', 'paid')])
            ->get();

        $commissions = $user->affiliateCommissions()
            ->with(['referredUser', 'order'])
            ->get();

        $summary = [
            'total_referrals' => $referrals->count(),
            'total_earned' => (int) $commissions->whereIn('status', ['approved', 'paid_out'])->sum('commission_amount'),
            'pending_payout' => (int) $commissions->where('status', 'approved')->sum('commission_amount'),
            'paid_out' => (int) $commissions->where('status', 'paid_out')->sum('commission_amount'),
        ];

        return view('dashboard.affiliate', compact(
            'user',
            'code',
            'referralLink',
            'commissionPercent',
            'referralDiscountPercent',
            'banks',
            'referrals',
            'commissions',
            'summary'
        ));
    }

    public function updatePayout(Request $request)
    {
        $validated = $request->validate([
            'payout_bank_code' => ['required', 'string', 'max:16'],
            'payout_bank_name' => ['required', 'string', 'max:60'],
            'payout_account_number' => ['required', 'string', 'max:60'],
            'payout_account_holder' => ['required', 'string', 'max:120'],
        ]);

        auth()->user()->update([
            'payout_bank_code' => strtoupper(trim($validated['payout_bank_code'])),
            'payout_bank_name' => trim($validated['payout_bank_name']),
            'payout_account_number' => trim($validated['payout_account_number']),
            'payout_account_holder' => trim($validated['payout_account_holder']),
        ]);

        return redirect()
            ->route('dashboard.affiliate')
            ->with('success', 'Rekening & kode bank pencairan komisi affiliate berhasil disimpan.');
    }
}
