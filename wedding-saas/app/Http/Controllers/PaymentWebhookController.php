<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PaymentEvent;
use App\Services\BillingService;
use App\Services\DokuCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PaymentWebhookController extends Controller
{
    public function doku(Request $request, DokuCheckoutService $doku, BillingService $billing)
    {
        $requestId = trim((string) $request->header('Request-Id', ''));
        $ip = $request->ip();

        if (! $doku->verifyWebhook($request)) {
            Log::warning('DOKU webhook signature/timestamp verification failed', [
                'ip' => $ip,
                'client_id' => $request->header('Client-Id'),
                'request_id' => $requestId,
            ]);

            PaymentEvent::record([
                'invoice_number' => data_get($request->json()->all(), 'order.invoice_number'),
                'event_type' => 'webhook_invalid_sig',
                'status' => 'rejected',
                'ip_address' => $ip,
                'message' => 'Signature atau timestamp webhook DOKU tidak valid.',
                'payload' => ['client_id' => $request->header('Client-Id'), 'request_id' => $requestId],
            ]);

            return response()->json(['message' => 'Invalid signature'], 401);
        }

        // Deduplicate retried webhooks by DOKU Request-Id
        if ($requestId !== '' && Schema::hasTable('payment_events') && PaymentEvent::where('request_id', $requestId)->exists()) {
            return response()->json(['message' => 'OK (duplicate ignored)']);
        }

        $payload = $request->json()->all();
        $invoiceNumber = (string) data_get($payload, 'order.invoice_number', '');
        $status = strtoupper((string) data_get($payload, 'transaction.status', ''));
        $channel = (string) (data_get($payload, 'channel.id') ?: data_get($payload, 'service.id') ?: 'DOKU');
        $amountRaw = data_get($payload, 'order.amount');
        $incomingAmount = is_numeric($amountRaw) ? (int) round((float) $amountRaw) : null;

        if ($invoiceNumber === '') {
            return response()->json(['message' => 'Missing invoice_number'], 422);
        }

        $order = Order::where('invoice_number', $invoiceNumber)->first();
        if (! $order) {
            PaymentEvent::record([
                'invoice_number' => $invoiceNumber,
                'event_type' => 'webhook_order_not_found',
                'status' => strtolower($status),
                'request_id' => $requestId ?: null,
                'channel' => $channel,
                'amount' => $incomingAmount,
                'ip_address' => $ip,
                'message' => 'Webhook diterima tetapi nomor invoice tidak ditemukan.',
                'payload' => $payload,
            ]);

            return response()->json(['message' => 'Order not found'], 404);
        }

        // Strict exact amount validation before fulfilling any SUCCESS webhook
        if (in_array($status, ['SUCCESS', 'PAID'], true) && $incomingAmount !== null && $incomingAmount !== (int) $order->final_amount) {
            Log::critical('DOKU webhook amount mismatch', [
                'invoice' => $invoiceNumber,
                'expected' => $order->final_amount,
                'incoming' => $incomingAmount,
                'request_id' => $requestId,
            ]);

            PaymentEvent::record([
                'order_id' => $order->id,
                'invoice_number' => $invoiceNumber,
                'event_type' => 'webhook_amount_mismatch',
                'status' => 'rejected',
                'request_id' => $requestId ?: null,
                'channel' => $channel,
                'amount' => $incomingAmount,
                'ip_address' => $ip,
                'message' => "Nominal tidak cocok! Invoice: Rp {$order->final_amount}, DOKU: Rp {$incomingAmount}.",
                'payload' => $payload,
            ]);

            return response()->json(['message' => 'Amount mismatch'], 422);
        }

        PaymentEvent::record([
            'order_id' => $order->id,
            'invoice_number' => $invoiceNumber,
            'event_type' => 'webhook_received',
            'status' => strtolower($status),
            'request_id' => $requestId ?: null,
            'channel' => $channel,
            'amount' => $incomingAmount ?? $order->final_amount,
            'ip_address' => $ip,
            'message' => "Webhook DOKU diterima dengan status {$status} ({$channel}).",
            'payload' => $payload,
        ]);

        if (in_array($status, ['SUCCESS', 'PAID'], true)) {
            $billing->markOrderPaid($order, $channel, $payload, 'doku_webhook', $ip);
        } elseif (in_array($status, ['FAILED', 'EXPIRED', 'CANCELLED'], true) && $order->status === 'pending') {
            $order->update([
                'status' => strtolower($status),
                'payment_channel' => $channel,
                'gateway_payload' => $payload,
            ]);
        }

        return response()->json(['message' => 'OK']);
    }
}
