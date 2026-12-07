<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\BillingService;
use App\Services\DokuCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentWebhookController extends Controller
{
    public function doku(Request $request, DokuCheckoutService $doku, BillingService $billing)
    {
        if (! $doku->verifyWebhook($request)) {
            Log::warning('DOKU webhook signature verification failed', [
                'ip' => $request->ip(),
                'client_id' => $request->header('Client-Id'),
            ]);

            return response()->json(['message' => 'Invalid signature'], 401);
        }

        $payload = $request->json()->all();
        $invoiceNumber = data_get($payload, 'order.invoice_number');
        $status = strtoupper((string) data_get($payload, 'transaction.status', ''));
        $channel = (string) data_get($payload, 'channel.id', data_get($payload, 'service.id', 'DOKU'));

        if (! $invoiceNumber) {
            return response()->json(['message' => 'Missing invoice_number'], 422);
        }

        $order = Order::where('invoice_number', $invoiceNumber)->first();
        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        if ($status === 'SUCCESS') {
            $billing->markOrderPaid($order, $channel, $payload);
        } elseif (in_array($status, ['FAILED', 'EXPIRED'], true) && $order->status === 'pending') {
            $order->update([
                'status' => strtolower($status),
                'payment_channel' => $channel,
                'gateway_payload' => $payload,
            ]);
        }

        return response()->json(['message' => 'OK']);
    }
}
