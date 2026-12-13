<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Package;
use App\Models\Setting;
use Illuminate\Http\Request;

class LandingController extends Controller
{
    public function index()
    {
        $themes = Invitation::availableThemes();
        $packages = Package::activeForDisplay();
        $bonusSummary = Package::activeBonusSummary();
        $freeQuota = $bonusSummary['max'];
        $bonusEnabled = $freeQuota > 0;
        $referralDiscountPercent = Setting::float('referral_discount_percent', 10);
        $affiliateCommissionPercent = Setting::float('affiliate_commission_percent', 10);

        return view('landing.index', compact(
            'themes',
            'packages',
            'bonusSummary',
            'bonusEnabled',
            'freeQuota',
            'referralDiscountPercent',
            'affiliateCommissionPercent'
        ));
    }

    public function themes(Request $request)
    {
        $themes = Invitation::availableThemes();
        $eventTypes = Invitation::eventTypes();
        $initialCategory = (string) $request->query('category', 'all');
        if ($initialCategory !== 'all' && ! array_key_exists($initialCategory, $eventTypes)) {
            $initialCategory = 'all';
        }

        return view('landing.themes', compact('themes', 'eventTypes', 'initialCategory'));
    }

    public function demo(Request $request, string $theme = 'japandi')
    {
        $themes = Invitation::availableThemes();
        if (! array_key_exists($theme, $themes)) {
            $theme = 'japandi';
        }

        $invitation = Invitation::buildDemo($theme);
        $guestName = $request->query('n', 'Daffa Khairy');
        $guestSalutation = $request->query('p', 'Bapak');
        $withPartner = $request->query('partner', '1') !== '0';

        return view(Invitation::viewForTheme($theme), [
            'invitation' => $invitation,
            'isDemo' => true,
            'themes' => $themes,
            'guestName' => $guestName,
            'guestSalutation' => $guestSalutation,
            'withPartner' => $withPartner,
        ]);
    }
}
