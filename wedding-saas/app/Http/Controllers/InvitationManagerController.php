<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Package;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvitationManagerController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        $packageParam = trim((string) $request->query('package', ''));
        if ($packageParam !== '') {
            $picked = Package::resolveActiveBySlugOrId($packageParam);
            if ($picked) {
                session(['preferred_package_id' => $picked->id]);
            }
        }

        $invitations = $user->invitations()
            ->with(['package'])
            ->withCount(['guests', 'rsvps'])
            ->get();

        $activeInvitation = $user->activeInvitation();
        $themes = Invitation::availableThemes();
        $eventTypes = Invitation::eventTypes();
        $preferredTheme = session('preferred_theme', 'japandi');
        $preferredEventType = $themes[$preferredTheme]['category'] ?? 'wedding';
        $packages = Package::activeForDisplay();
        $remainingFree = $user->remainingFreeQuota();
        $freeQuota = (int) $user->free_quota;
        $hasReceivedBonus = $user->hasReceivedBonusQuota();

        // Determine if user already selected a specific package (from pending invitation checkout or landing CTA)
        $pendingWithPackage = $invitations->first(fn (Invitation $inv) => $inv->isPendingPayment() && $inv->package !== null);
        $selectedPackage = $pendingWithPackage?->package
            ?? Package::resolveActiveBySlugOrId(session('preferred_package_id'));

        $bonusSummary = Package::activeBonusSummary();
        if ($selectedPackage) {
            $bonusQuotaSetting = $selectedPackage->effectiveBonusCouples();
            $bonusPackageScope = $selectedPackage->name;
        } else {
            $bonusQuotaSetting = $bonusSummary['max'];
            $bonusPackageScope = $bonusSummary['all_have_bonus'] ? '' : $bonusSummary['eligible_label'];
        }
        $bonusEnabled = $bonusQuotaSetting > 0;
        $referralDiscountPercent = Setting::float('referral_discount_percent', 10);
        $canUseReferralDiscount = $user->canUseReferralDiscount();

        $allowedThemeKeys = array_keys(Invitation::allowedThemesForPackage($selectedPackage));

        return view('dashboard.invitations', compact(
            'invitations',
            'activeInvitation',
            'themes',
            'allowedThemeKeys',
            'eventTypes',
            'preferredTheme',
            'preferredEventType',
            'packages',
            'selectedPackage',
            'remainingFree',
            'freeQuota',
            'bonusEnabled',
            'bonusQuotaSetting',
            'bonusPackageScope',
            'hasReceivedBonus',
            'referralDiscountPercent',
            'canUseReferralDiscount'
        ));
    }

    public function store(Request $request)
    {
        $chosenPackage = Package::resolveActiveBySlugOrId($request->input('package_id') ?? session('preferred_package_id'));
        $themes = array_keys(Invitation::allowedThemesForPackage($chosenPackage));
        $eventTypes = array_keys(Invitation::eventTypes());
        $user = auth()->user();

        $eventType = (string) $request->input('event_type', 'wedding');
        if (! in_array($eventType, $eventTypes, true)) {
            $eventType = 'wedding';
        }
        $isWedding = $eventType === 'wedding';

        $validated = $request->validate([
            'event_type' => ['required', Rule::in($eventTypes)],
            'title' => [$isWedding ? 'nullable' : 'required', 'string', 'max:140'],
            'event_subtitle' => ['nullable', 'string', 'max:180'],
            'host_name' => [$isWedding ? 'nullable' : 'required', 'string', 'max:140'],
            'host_role' => ['nullable', 'string', 'max:140'],
            'groom_nickname' => [$isWedding ? 'required' : 'nullable', 'string', 'max:60'],
            'groom_full_name' => [$isWedding ? 'required' : 'nullable', 'string', 'max:120'],
            'bride_nickname' => [$isWedding ? 'required' : 'nullable', 'string', 'max:60'],
            'bride_full_name' => [$isWedding ? 'required' : 'nullable', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9\-]+$/', 'unique:invitations,slug'],
            'theme' => ['required', Rule::in($themes)],
            'event_date' => ['nullable', 'date'],
            'event_city' => ['nullable', 'string', 'max:120'],
            'is_private' => ['nullable', 'boolean'],
            'package_id' => ['nullable', 'integer', 'exists:packages,id'],
        ]);

        $allowPrivate = ! $chosenPackage || $chosenPackage->hasFeature('private_mode');

        $overrides = [
            'event_type' => $eventType,
            'slug' => $validated['slug'] ?? '',
            'theme' => $validated['theme'],
            'event_date' => $validated['event_date'] ?? null,
            'event_city' => $validated['event_city'] ?? 'Jakarta, Indonesia',
            'is_private' => $allowPrivate ? $request->boolean('is_private') : false,
            'package_id' => $chosenPackage?->id,
        ];

        if ($isWedding) {
            $overrides['groom_nickname'] = $validated['groom_nickname'];
            $overrides['groom_full_name'] = $validated['groom_full_name'];
            $overrides['bride_nickname'] = $validated['bride_nickname'];
            $overrides['bride_full_name'] = $validated['bride_full_name'];
            if (! empty($validated['title'])) {
                $overrides['title'] = $validated['title'];
            }
        } else {
            $overrides['title'] = $validated['title'];
            $overrides['event_subtitle'] = $validated['event_subtitle'] ?? '';
            $overrides['host_name'] = $validated['host_name'];
            $overrides['host_role'] = $validated['host_role'] ?? '';
            $overrides['groom_nickname'] = \Illuminate\Support\Str::limit($validated['host_name'], 55, '');
            $overrides['groom_full_name'] = $validated['host_name'];
            $overrides['bride_nickname'] = Invitation::eventTypes()[$eventType]['short'];
            $overrides['bride_full_name'] = $validated['title'];
        }

        // Bungkus pengecekan & pemakaian kuota bonus gratis dalam transaksi DB + row lock agar bebas race condition
        [$invitation, $useFreeSlot, $left] = \Illuminate\Support\Facades\DB::transaction(function () use ($user, $overrides) {
            /** @var \App\Models\User $lockedUser */
            $lockedUser = \App\Models\User::where('id', $user->id)->lockForUpdate()->firstOrFail();
            $useFree = $lockedUser->hasFreeQuota();

            $overrides['package_id'] = $useFree ? null : ($overrides['package_id'] ?? null);
            $overrides['payment_status'] = $useFree ? 'free' : 'pending';
            $overrides['is_published'] = $useFree;

            $inv = Invitation::createStarterForUser($lockedUser, $overrides);

            $remaining = 0;
            if ($useFree) {
                $lockedUser->increment('free_used');
                $remaining = max(0, (int) $lockedUser->free_quota - ((int) $lockedUser->free_used + 1));
            }

            return [$inv, $useFree, $remaining];
        });

        session(['active_invitation_id' => $invitation->id]);
        session()->forget(['preferred_theme', 'preferred_package_id']);

        $label = $invitation->displayName();

        if ($useFreeSlot) {
            return redirect()
                ->route('dashboard.content')
                ->with('success', "Undangan {$label} berhasil dibuat GRATIS dari kuota bonus! Sisa kuota gratis Anda: {$left} undangan.");
        }

        $bonusHint = '';
        if (! $user->hasReceivedBonusQuota()) {
            if ($chosenPackage) {
                $pkgBonus = $chosenPackage->effectiveBonusCouples();
                if ($pkgBonus > 0) {
                    $bonusHint = " Setelah transaksi pertama paket {$chosenPackage->name} ini lunas, Anda otomatis mendapat bonus gratis {$pkgBonus} undangan berikutnya!";
                }
            } else {
                $bonusSummary = Package::activeBonusSummary();
                if ($bonusSummary['max'] > 0) {
                    $scopeText = $bonusSummary['all_have_bonus']
                        ? ''
                        : " (khusus paket {$bonusSummary['eligible_label']})";
                    $bonusHint = " Setelah transaksi pertama ini lunas{$scopeText}, Anda otomatis mendapat bonus gratis {$bonusSummary['max']} undangan berikutnya!";
                }
            }
        }

        return redirect()
            ->route('dashboard.billing.checkout', $invitation)
            ->with('success', "Data undangan {$label} tersimpan! Silakan pilih paket & bayar.{$bonusHint}");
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
            ->with('success', "Beralih mengelola undangan {$invitation->displayName()}.");
    }

    public function destroy(Invitation $invitation)
    {
        abort_unless($invitation->user_id === auth()->id(), 403);

        $pairName = $invitation->displayName();
        $wasActive = session('active_invitation_id') == $invitation->id;
        $invitation->delete();

        if ($wasActive) {
            $next = auth()->user()->invitations()->first();
            session(['active_invitation_id' => $next?->id]);
        }

        return redirect()
            ->route('dashboard.invitations')
            ->with('success', "Undangan {$pairName} berhasil dihapus.");
    }
}
