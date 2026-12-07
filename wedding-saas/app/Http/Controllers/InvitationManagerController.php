<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Package;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvitationManagerController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $invitations = $user->invitations()
            ->with(['package'])
            ->withCount(['guests', 'rsvps'])
            ->get();

        $activeInvitation = $user->activeInvitation();
        $themes = Invitation::availableThemes();
        $preferredTheme = session('preferred_theme', 'japandi');
        $packages = Package::activeForDisplay();
        $remainingFree = $user->remainingFreeQuota();
        $freeQuota = (int) $user->free_quota;
        $bonusEnabled = Setting::bool('first_order_bonus_enabled', true);
        $bonusQuotaSetting = $bonusEnabled ? Setting::int('free_couple_quota', 3) : 0;
        $hasReceivedBonus = $user->hasReceivedBonusQuota();
        $referralDiscountPercent = Setting::float('referral_discount_percent', 10);
        $canUseReferralDiscount = $user->canUseReferralDiscount();

        return view('dashboard.invitations', compact(
            'invitations',
            'activeInvitation',
            'themes',
            'preferredTheme',
            'packages',
            'remainingFree',
            'freeQuota',
            'bonusEnabled',
            'bonusQuotaSetting',
            'hasReceivedBonus',
            'referralDiscountPercent',
            'canUseReferralDiscount'
        ));
    }

    public function store(Request $request)
    {
        $themes = array_keys(Invitation::availableThemes());
        $user = auth()->user();

        $validated = $request->validate([
            'groom_nickname' => ['required', 'string', 'max:60'],
            'groom_full_name' => ['required', 'string', 'max:120'],
            'bride_nickname' => ['required', 'string', 'max:60'],
            'bride_full_name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9\-]+$/', 'unique:invitations,slug'],
            'theme' => ['required', Rule::in($themes)],
            'event_date' => ['nullable', 'date'],
            'event_city' => ['nullable', 'string', 'max:120'],
            'is_private' => ['nullable', 'boolean'],
            'package_id' => ['nullable', 'integer', 'exists:packages,id'],
        ]);

        // Gunakan kuota bonus gratis jika sudah dimiliki (didapat setelah transaksi berbayar pertama)
        $useFreeSlot = $user->hasFreeQuota();

        $invitation = Invitation::createStarterForUser($user, [
            'groom_nickname' => $validated['groom_nickname'],
            'groom_full_name' => $validated['groom_full_name'],
            'bride_nickname' => $validated['bride_nickname'],
            'bride_full_name' => $validated['bride_full_name'],
            'slug' => $validated['slug'] ?? '',
            'theme' => $validated['theme'],
            'event_date' => $validated['event_date'] ?? null,
            'event_city' => $validated['event_city'] ?? 'Jakarta, Indonesia',
            'is_private' => $request->boolean('is_private'),
            'package_id' => $useFreeSlot ? null : ($validated['package_id'] ?? null),
            'payment_status' => $useFreeSlot ? 'free' : 'pending',
            'is_published' => $useFreeSlot,
        ]);

        session(['active_invitation_id' => $invitation->id]);
        session()->forget('preferred_theme');

        if ($useFreeSlot) {
            $user->increment('free_used');
            $left = $user->fresh()->remainingFreeQuota();

            return redirect()
                ->route('dashboard.content')
                ->with('success', "Undangan {$invitation->groom_nickname} & {$invitation->bride_nickname} berhasil dibuat GRATIS dari kuota bonus! Sisa kuota gratis Anda: {$left} pasangan.");
        }

        $bonusHint = ! $user->hasReceivedBonusQuota()
            ? ' Setelah transaksi pertama ini lunas, Anda otomatis mendapat bonus gratis ' . Setting::int('free_couple_quota', 3) . ' pasangan berikutnya!'
            : '';

        return redirect()
            ->route('dashboard.billing.checkout', $invitation)
            ->with('success', "Data pasangan {$invitation->groom_nickname} & {$invitation->bride_nickname} tersimpan! Silakan pilih paket & bayar via DOKU.{$bonusHint}");
    }

    public function switch(Request $request, Invitation $invitation)
    {
        abort_unless($invitation->user_id === auth()->id(), 403);

        session(['active_invitation_id' => $invitation->id]);

        $target = $request->input('redirect', 'index');
        $routeMap = [
            'index' => 'dashboard.index',
            'content' => 'dashboard.content',
            'guests' => 'dashboard.guests',
            'rsvps' => 'dashboard.rsvps',
        ];
        $routeName = $routeMap[$target] ?? 'dashboard.index';

        return redirect()
            ->route($routeName)
            ->with('success', "Beralih mengelola undangan {$invitation->groom_nickname} & {$invitation->bride_nickname}.");
    }

    public function destroy(Invitation $invitation)
    {
        abort_unless($invitation->user_id === auth()->id(), 403);

        $pairName = "{$invitation->groom_nickname} & {$invitation->bride_nickname}";
        $wasActive = session('active_invitation_id') == $invitation->id;
        $invitation->delete();

        if ($wasActive) {
            $next = auth()->user()->invitations()->first();
            session(['active_invitation_id' => $next?->id]);
        }

        return redirect()
            ->route('dashboard.invitations')
            ->with('success', "Undangan pasangan {$pairName} berhasil dihapus.");
    }
}
