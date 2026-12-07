<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Official DOKU Checkout API (Jokul) integration with HMAC-SHA256 Digest + Signature.
 * Automatically falls back to local DOKU Sandbox Simulator if DOKU_CLIENT_ID/SECRET_KEY are empty.
 */
class DokuCheckoutService
{
    public const CHECKOUT_PATH = '/checkout/v1/payment';

    public function clientId(): string
    {
        return trim((string) config('services.doku.client_id', ''));
    }

    public function secretKey(): string
    {
        return trim((string) config('services.doku.secret_key', ''));
    }

    public function isProduction(): bool
    {
        return (bool) config('services.doku.is_production', false);
    }

    public function isConfigured(): bool
    {
        return $this->clientId() !== '' && $this->secretKey() !== '';
    }

    public function baseUrl(): string
    {
        return $this->isProduction()
            ? 'https://api.doku.com'
            : 'https://api-sandbox.doku.com';
    }

    public function modeLabel(): string
    {
        if (! $this->isConfigured()) {
            return 'Simulator Lokal (Isi DOKU_CLIENT_ID & DOKU_SECRET_KEY di .env untuk koneksi API DOKU)';
        }

        return $this->isProduction() ? 'DOKU Production (Live)' : 'DOKU Sandbox API';
    }

    /**
     * Build DOKU Checkout payment URL for an Order.
     *
     * @return array{payment_url: string, gateway_reference: string, gateway: string, payload: array}
     */
    public function createPayment(Order $order): array
    {
        $order->loadMissing(['user', 'package', 'invitation']);

        // Fallback to local simulator so developers/owners can test end-to-end before DOKU KYC keys are filled
        if (! $this->isConfigured()) {
            return [
                'payment_url' => route('payment.doku.simulator', $order->invoice_number),
                'gateway_reference' => 'SIM-' . $order->invoice_number,
                'gateway' => 'doku_simulator',
                'payload' => [
                    'mode' => 'local_simulator',
                    'invoice_number' => $order->invoice_number,
                    'amount' => $order->final_amount,
                ],
            ];
        }

        $dueMinutes = max(15, (int) config('services.doku.payment_due_minutes', 60));
        $pairName = $order->invitation
            ? "{$order->invitation->groom_nickname} dan {$order->invitation->bride_nickname}"
            : 'Undangan Baru';
        $pkgName = $order->package?->name ?? 'Paket Undangan';

        $itemName = $this->sanitizeDokuText("Undangan {$pairName} ({$pkgName})", 60, 'Paket Undangan');
        $customerName = $this->sanitizeDokuText((string) ($order->user->name ?? 'Pelanggan'), 60, 'Pelanggan');

        $body = [
            'order' => [
                'amount' => (int) $order->final_amount,
                'invoice_number' => $order->invoice_number,
                'currency' => 'IDR',
                'callback_url' => route('dashboard.billing.show', $order->invoice_number),
                'callback_url_cancel' => route('dashboard.billing.show', $order->invoice_number),
                'language' => 'ID',
                'auto_redirect' => true,
                'line_items' => [
                    [
                        'id' => 'PKG-' . ($order->package_id ?? 1),
                        'name' => $itemName,
                        'quantity' => 1,
                        'price' => (int) $order->final_amount,
                    ],
                ],
            ],
            'payment' => [
                'payment_due_date' => $dueMinutes,
            ],
            'customer' => [
                'id' => 'USR-' . $order->user_id,
                'name' => $customerName,
                'email' => trim((string) ($order->user->email ?? 'customer@undanganku.id')),
            ],
        ];

        $jsonBody = json_encode($body, JSON_UNESCAPED_SLASHES);
        $requestId = (string) Str::uuid();
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $signature = $this->generateSignature(
            $this->clientId(),
            $requestId,
            $timestamp,
            self::CHECKOUT_PATH,
            $jsonBody,
            $this->secretKey()
        );

        $response = Http::timeout(20)
            ->withHeaders([
                'Client-Id' => $this->clientId(),
                'Request-Id' => $requestId,
                'Request-Timestamp' => $timestamp,
                'Signature' => $signature,
                'Content-Type' => 'application/json',
            ])
            ->withBody($jsonBody, 'application/json')
            ->post($this->baseUrl() . self::CHECKOUT_PATH);

        $data = $response->json() ?? [];

        if (! $response->successful() || empty($data['response']['payment']['url'])) {
            Log::error('DOKU Checkout API failed', [
                'invoice' => $order->invoice_number,
                'status' => $response->status(),
                'body' => $data,
            ]);

            $errMsg = $data['error']['message'] ?? $data['message'][0] ?? 'Gagal menghubungi DOKU Checkout API.';
            throw new RuntimeException($errMsg);
        }

        return [
            'payment_url' => (string) $data['response']['payment']['url'],
            'gateway_reference' => (string) ($data['response']['payment']['token_id'] ?? $requestId),
            'gateway' => 'doku',
            'payload' => $data,
        ];
    }

    /**
     * Sanitize strings to DOKU Checkout's strict whitelist:
     * a-z A-Z 0-9 . - / + , = _ : ' @ % ( ) and spaces (no &, !, ?, #, emoji).
     */
    public function sanitizeDokuText(string $text, int $maxLength = 60, string $fallback = 'Undangan'): string
    {
        $clean = str_replace('&', ' dan ', $text);
        $clean = preg_replace("/[^a-zA-Z0-9 .\\-\\/+,=_:'@%()]/", ' ', $clean) ?? '';
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? '');

        if ($clean === '') {
            return $fallback;
        }

        return trim(Str::limit($clean, $maxLength, ''));
    }

    /**
     * Generate official DOKU HMAC-SHA256 signature.
     */
    public function generateSignature(
        string $clientId,
        string $requestId,
        string $timestamp,
        string $requestTarget,
        string $rawBody,
        string $secretKey
    ): string {
        $digest = base64_encode(hash('sha256', $rawBody, true));
        $component = "Client-Id:{$clientId}\n"
            . "Request-Id:{$requestId}\n"
            . "Request-Timestamp:{$timestamp}\n"
            . "Request-Target:{$requestTarget}\n"
            . "Digest:{$digest}";

        return 'HMACSHA256=' . base64_encode(hash_hmac('sha256', $component, $secretKey, true));
    }

    /**
     * Verify incoming DOKU HTTP Notification webhook signature.
     */
    public function verifyWebhook(Request $request): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $incomingClientId = (string) $request->header('Client-Id', '');
        $requestId = (string) $request->header('Request-Id', '');
        $timestamp = (string) $request->header('Request-Timestamp', '');
        $incomingSig = (string) $request->header('Signature', '');

        if ($incomingClientId === '' || $requestId === '' || $timestamp === '' || $incomingSig === '') {
            return false;
        }

        if (! hash_equals($this->clientId(), $incomingClientId)) {
            return false;
        }

        $targetPath = '/' . ltrim($request->path(), '/');
        $expected = $this->generateSignature(
            $incomingClientId,
            $requestId,
            $timestamp,
            $targetPath,
            (string) $request->getContent(),
            $this->secretKey()
        );

        return hash_equals($expected, $incomingSig);
    }
}
