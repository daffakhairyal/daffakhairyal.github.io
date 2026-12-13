<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Services\GoogleOAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request, GoogleOAuthService $google)
    {
        if (! $google->isConfigured()) {
            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Login & daftar dengan Google belum aktif. Admin perlu mengisi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di file .env.',
                ]);
        }

        // Preserve optional referral code & theme selection across OAuth roundtrip
        $ref = strtoupper(trim((string) $request->query('ref', '')));
        if ($ref !== '') {
            session(['referral_code_input' => $ref]);
        }

        $theme = trim((string) $request->query('theme', ''));
        if ($theme !== '' && array_key_exists($theme, Invitation::availableThemes())) {
            session(['preferred_theme' => $theme]);
        }

        $packageParam = trim((string) $request->query('package', ''));
        if ($packageParam !== '') {
            $pkg = Package::resolveActiveBySlugOrId($packageParam);
            if ($pkg) {
                session(['preferred_package_id' => $pkg->id]);
            }
        }

        $state = Str::random(40);
        session(['google_oauth_state' => $state]);

        return redirect()->away($google->authorizationUrl($state));
    }

    public function callback(Request $request, GoogleOAuthService $google)
    {
        if (! $google->isConfigured()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google OAuth belum dikonfigurasi.',
            ]);
        }

        if ($request->filled('error')) {
            return redirect()->route('login')->withErrors([
                'email' => 'Autentikasi Google dibatalkan.',
            ]);
        }

        $expectedState = (string) session()->pull('google_oauth_state', '');
        $incomingState = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        if ($expectedState === '' || $incomingState === '' || ! hash_equals($expectedState, $incomingState) || $code === '') {
            return redirect()->route('login')->withErrors([
                'email' => 'Sesi login Google tidak valid atau sudah kedaluwarsa. Silakan coba lagi.',
            ]);
        }

        try {
            $profile = $google->exchangeCodeForUser($code);
        } catch (Throwable $e) {
            Log::warning('Google OAuth callback failed', ['error' => $e->getMessage()]);

            return redirect()->route('login')->withErrors([
                'email' => 'Gagal masuk dengan Google: ' . $e->getMessage(),
            ]);
        }

        $isNewUser = false;
        $user = User::where('google_id', $profile['google_id'])->first();

        if (! $user) {
            $existingByEmail = User::where('email', $profile['email'])->first();

            if ($existingByEmail) {
                if (! $profile['email_verified']) {
                    return redirect()->route('login')->withErrors([
                        'email' => 'Email Google Anda belum terverifikasi sehingga tidak dapat ditautkan ke akun yang sudah ada.',
                    ]);
                }

                $existingByEmail->update([
                    'google_id' => $profile['google_id'],
                    'avatar_url' => $profile['avatar_url'] ?: $existingByEmail->avatar_url,
                    'email_verified_at' => $existingByEmail->email_verified_at ?? now(),
                ]);
                $user = $existingByEmail;
            } else {
                $refCode = strtoupper(trim((string) session()->pull('referral_code_input', '')));
                $referrer = $refCode !== '' ? User::where('referral_code', $refCode)->first() : null;

                $user = User::create([
                    'name' => $profile['name'],
                    'email' => $profile['email'],
                    'google_id' => $profile['google_id'],
                    'avatar_url' => $profile['avatar_url'],
                    'email_verified_at' => $profile['email_verified'] ? now() : null,
                    'password' => Hash::make(Str::random(32)),
                    'free_quota' => 0,
                    'free_used' => 0,
                    'referred_by' => $referrer?->id,
                ]);
                $isNewUser = true;
            }
        } else {
            $user->update([
                'avatar_url' => $profile['avatar_url'] ?: $user->avatar_url,
                'email_verified_at' => $user->email_verified_at ?? ($profile['email_verified'] ? now() : null),
            ]);
        }

        $user->ensureReferralCode();
        Auth::login($user, true);
        $request->session()->regenerate();

        if ($user->is_superadmin) {
            return redirect()->intended(route('admin.dashboard'));
        }

        if ($isNewUser) {
            $selectedPackage = Package::resolveActiveBySlugOrId(session('preferred_package_id'));
            if ($selectedPackage) {
                $pkgBonus = $selectedPackage->effectiveBonusCouples();
                $bonusMsg = $pkgBonus > 0
                    ? " Paket {$selectedPackage->name} dipilih — selesaikan transaksi pertama Anda untuk otomatis mendapatkan bonus gratis {$pkgBonus} undangan berikutnya."
                    : " Paket {$selectedPackage->name} dipilih — silakan mulai buat undangan digital pertama Anda.";
            } else {
                $bonusSummary = Package::activeBonusSummary();
                if ($bonusSummary['max'] > 0) {
                    $scopeText = $bonusSummary['all_have_bonus']
                        ? ''
                        : " (khusus paket {$bonusSummary['eligible_label']})";
                    $bonusMsg = " Selesaikan transaksi pertama Anda{$scopeText} untuk otomatis mendapatkan bonus gratis {$bonusSummary['max']} undangan berikutnya.";
                } else {
                    $bonusMsg = '';
                }
            }
            $refMsg = $user->referred_by
                ? ' Diskon referral aktif otomatis untuk transaksi pertama Anda.'
                : '';

            return redirect()
                ->route('dashboard.invitations')
                ->with('success', "Selamat datang, {$user->name}! Akun Google Anda berhasil terdaftar.{$bonusMsg}{$refMsg}");
        }

        $first = $user->activeInvitation();

        return redirect()->intended($first ? route('dashboard.index') : route('dashboard.invitations'));
    }
}
