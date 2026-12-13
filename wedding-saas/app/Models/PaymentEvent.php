<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PaymentEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'order_id',
        'invoice_number',
        'event_type',
        'status',
        'request_id',
        'channel',
        'amount',
        'ip_address',
        'message',
        'payload',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'payload' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Safely record a payment audit trail entry without ever breaking checkout/webhook flow.
     */
    public static function record(array $data): ?self
    {
        try {
            if (! Schema::hasTable('payment_events')) {
                return null;
            }

            return self::create($data);
        } catch (Throwable) {
            return null;
        }
    }
}
