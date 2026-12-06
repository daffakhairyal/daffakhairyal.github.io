<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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
            $first = Auth::user()->activeInvitation();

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

        return view('auth.register', compact('selectedTheme'));
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'theme' => ['nullable', 'string'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        $themes = Invitation::availableThemes();
        if (! empty($validated['theme']) && array_key_exists($validated['theme'], $themes)) {
            session(['preferred_theme' => $validated['theme']]);
        }

        return redirect()
            ->route('dashboard.invitations')
            ->with('success', "Selamat datang, {$user->name}! Anda sekarang dapat membuat undangan untuk satu maupun banyak pasangan klien.");
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}
