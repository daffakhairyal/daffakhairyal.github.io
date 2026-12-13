<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Lightweight, zero-dependency Google OAuth 2.0 / OpenID Connect client
 * using Laravel's native HTTP client.
 */
class GoogleOAuthService
{
    public const AUTH_ENDPOINT = 'https://accounts.google.com/o/oauth2/v2/auth';
    public const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';
    public const USERINFO_ENDPOINT = 'https://openidconnect.googleapis.com/v1/userinfo';

    public function clientId(): string
    {
        return trim((string) config('services.google.client_id', ''));
    }

    public function clientSecret(): string
    {
        return trim((string) config('services.google.client_secret', ''));
    }

    public function isConfigured(): bool
    {
        return $this->clientId() !== '' && $this->clientSecret() !== '';
    }

    public function redirectUri(): string
    {
        $configured = trim((string) config('services.google.redirect', ''));

        return $configured !== '' ? $configured : route('auth.google.callback');
    }

    public function authorizationUrl(string $state): string
    {
        $query = http_build_query([
            'client_id' => $this->clientId(),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'access_type' => 'online',
            'prompt' => 'select_account',
        ]);

        return self::AUTH_ENDPOINT . '?' . $query;
    }

    /**
     * Exchange Google OAuth authorization code for verified user profile.
     *
     * @return array{google_id: string, email: string, email_verified: bool, name: string, avatar_url: ?string}
     */
    public function exchangeCodeForUser(string $code): array
    {
        $tokenRes = Http::connectTimeout(8)
            ->timeout(15)
            ->asForm()
            ->post(self::TOKEN_ENDPOINT, [
                'code' => $code,
                'client_id' => $this->clientId(),
                'client_secret' => $this->clientSecret(),
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ]);

        if (! $tokenRes->successful()) {
            $err = $tokenRes->json('error_description') ?: $tokenRes->json('error') ?: 'Gagal menukar kode otorisasi Google.';
            throw new RuntimeException((string) $err);
        }

        $accessToken = (string) $tokenRes->json('access_token', '');
        if ($accessToken === '') {
            throw new RuntimeException('Access token Google tidak ditemukan.');
        }

        $profileRes = Http::connectTimeout(8)
            ->timeout(15)
            ->withToken($accessToken)
            ->get(self::USERINFO_ENDPOINT);

        if (! $profileRes->successful()) {
            throw new RuntimeException('Gagal mengambil informasi profil akun Google.');
        }

        $profile = $profileRes->json() ?? [];
        $sub = trim((string) ($profile['sub'] ?? ''));
        $email = strtolower(trim((string) ($profile['email'] ?? '')));

        if ($sub === '' || $email === '') {
            throw new RuntimeException('Data identitas Google tidak lengkap (email tidak tersedia).');
        }

        return [
            'google_id' => $sub,
            'email' => $email,
            'email_verified' => (bool) ($profile['email_verified'] ?? false),
            'name' => trim((string) ($profile['name'] ?? explode('@', $email)[0])),
            'avatar_url' => ! empty($profile['picture']) ? (string) $profile['picture'] : null,
        ];
    }
}
