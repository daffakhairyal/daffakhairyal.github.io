<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use Illuminate\Http\Request;

class LandingController extends Controller
{
    public function index()
    {
        $themes = Invitation::availableThemes();

        return view('landing.index', compact('themes'));
    }

    public function demo(Request $request, string $theme = 'japandi')
    {
        $themes = Invitation::availableThemes();
        if (! array_key_exists($theme, $themes)) {
            $theme = 'japandi';
        }

        $invitation = Invitation::buildDemo($theme);
        $guestName = $request->query('n', 'Budi Santoso');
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
