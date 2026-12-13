<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();
            $user->ensureReferralCode();

            if ($user->is_superadmin) {
                return redirect()->intended(route('admin.dashboard'));
            }

            $first = $user->activeInvitation();

            return redirect()->intended($first ? route('dashboard.index') : route('dashboard.invitations'));
        }

        return back()
            ->withErrors(['email' => 'Email atau password tidak sesuai.'])
            ->onlyInput('email');
    }

    public function showRegister(Request $request)
    {
        $selectedTheme = $request->query('theme', 'japandi');
        $themes = Invitation::availableThemes();
        if (! array_key_exists($selectedTheme, $themes)) {
            $selectedTheme = 'japandi';
        }

        $refCode = strtoupper(trim((string) $request->query('ref', session('referral_code_input', ''))));
        $referrer = $refCode !== '' ? User::where('referral_code', $refCode)->first() : null;
        if ($referrer) {
            session(['referral_code_input' => $referrer->referral_code]);
        }

        $packageParam = trim((string) $request->query('package', ''));
        $selectedPackage = $packageParam !== ''
            ? Package::resolveActiveBySlugOrId($packageParam)
            : Package::resolveActiveBySlugOrId(session('preferred_package_id'));
        if ($packageParam !== '' && $selectedPackage) {
            session(['preferred_package_id' => $selectedPackage->id]);
        }

        if ($selectedPackage) {
            $freeQuota = $selectedPackage->effectiveBonusCouples();
            $bonusPackageScope = $selectedPackage->name;
        } else {
            $bonusSummary = Package::activeBonusSummary();
            $freeQuota = $bonusSummary['max'];
            $bonusPackageScope = $bonusSummary['all_have_bonus'] ? '' : $bonusSummary['eligible_label'];
        }
        $bonusEnabled = $freeQuota > 0;
        $referralDiscountPercent = Setting::float('referral_discount_percent', 10);

        return view('auth.register', compact(
            'selectedTheme',
            'selectedPackage',
            'refCode',
            'referrer',
            'bonusEnabled',
            'freeQuota',
            'bonusPackageScope',
            'referralDiscountPercent'
        ));
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'theme' => ['nullable', 'string'],
            'package' => ['nullable', 'string', 'max:100'],
            'referral_code' => ['nullable', 'string', 'max:32'],
        ]);

        $refCode = strtoupper(trim((string) ($validated['referral_code'] ?? '')));
        $referrer = null;
        if ($refCode !== '') {
            $referrer = User::where('referral_code', $refCode)->first();
            if (! $referrer) {
                return back()
                    ->withErrors(['referral_code' => "Kode referral '{$refCode}' tidak ditemukan."])
                    ->withInput();
            }
        }

        $selectedPackage = Package::resolveActiveBySlugOrId(
            $validated['package'] ?? session('preferred_package_id')
        );

        // Akun baru mulai dengan free_quota = 0; bonus gratis diberikan SETELAH transaksi pertama lunas (sesuai paket)!
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'free_quota' => 0,
            'free_used' => 0,
            'referred_by' => $referrer?->id,
        ]);

        session()->forget('referral_code_input');
        Auth::login($user);
        $request->session()->regenerate();

        $themes = Invitation::availableThemes();
        if (! empty($validated['theme']) && array_key_exists($validated['theme'], $themes)) {
            session(['preferred_theme' => $validated['theme']]);
        }
        if ($selectedPackage) {
            session(['preferred_package_id' => $selectedPackage->id]);
        }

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
                $bonusMsg = " Selesaikan transaksi pertama Anda{$scopeText} untuk otomatis mendapatkan bonus gratis {$bonusSummary['max']} undangan pasangan berikutnya.";
            } else {
                $bonusMsg = ' Silakan mulai buat undangan digital pertama Anda.';
            }
        }
        $refMsg = $referrer
            ? ' Diskon referral aktif otomatis untuk transaksi pertama Anda.'
            : '';

        return redirect()
            ->route('dashboard.invitations')
            ->with('success', "Selamat datang, {$user->name}!{$bonusMsg}{$refMsg}");
    }

    /* ================= FORGOT & RESET PASSWORD ================= */
    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $validated['email'])->first();
        if (! $user) {
            return back()
                ->withErrors(['email' => 'Email tersebut tidak terdaftar di sistem kami.'])
                ->onlyInput('email');
        }

        $token = Password::broker()->createToken($user);
        $user->sendPasswordResetNotification($token);

        $flash = [
            'status' => 'Tautan reset password telah dikirim ke email Anda. Silakan cek kotak masuk atau folder spam.',
        ];

        // Pada environment lokal dengan MAIL_MAILER=log, tampilkan link test langsung agar mudah diuji
        if (app()->environment('local') && config('mail.default') === 'log') {
            $flash['dev_reset_url'] = route('password.reset', [
                'token' => $token,
                'email' => $user->email,
            ]);
        }

        return back()->with($flash);
    }

    public function showResetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('status', 'Password berhasil diatur ulang! Silakan masuk dengan password baru Anda.');
        }

        return back()
            ->withErrors(['email' => 'Tautan reset password tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.'])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}
