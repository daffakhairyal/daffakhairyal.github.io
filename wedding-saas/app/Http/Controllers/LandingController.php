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

    public function sitemap()
    {
        $urls = [
            [
                'loc' => rtrim(route('landing'), '/').'/',
                'lastmod' => $this->viewLastModified('landing/index.blade.php'),
                'changefreq' => 'weekly',
                'priority' => '1.0',
            ],
            [
                'loc' => route('themes.index'),
                'lastmod' => $this->viewLastModified('landing/themes.blade.php'),
                'changefreq' => 'weekly',
                'priority' => '0.9',
            ],
        ];

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($urls as $url) {
            $loc = htmlspecialchars($url['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $lines[] = '    <url>';
            $lines[] = "        <loc>{$loc}</loc>";
            $lines[] = "        <lastmod>{$url['lastmod']}</lastmod>";
            $lines[] = "        <changefreq>{$url['changefreq']}</changefreq>";
            $lines[] = "        <priority>{$url['priority']}</priority>";
            $lines[] = '    </url>';
        }

        $lines[] = '</urlset>';

        return response(implode("\n", $lines)."\n", 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    private function viewLastModified(string $relativeViewPath): string
    {
        $fullPath = resource_path('views/'.$relativeViewPath);
        $timestamp = is_file($fullPath) ? @filemtime($fullPath) : false;

        return date('Y-m-d', $timestamp !== false ? $timestamp : time());
    }
}
