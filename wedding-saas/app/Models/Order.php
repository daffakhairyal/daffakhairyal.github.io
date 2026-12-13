<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'invoice_number',
        'idempotency_key',
        'user_id',
        'invitation_id',
        'package_id',
        'discount_id',
        'discount_code',
        'referrer_id',
        'base_amount',
        'promo_discount_amount',
        'referral_discount_amount',
        'final_amount',
        'status',
        'payment_gateway',
        'payment_channel',
        'payment_url',
        'gateway_reference',
        'gateway_payload',
        'paid_at',
        'expires_at',
        'last_synced_at',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'base_amount' => 'integer',
            'promo_discount_amount' => 'integer',
            'referral_discount_amount' => 'integer',
            'final_amount' => 'integer',
            'gateway_payload' => 'array',
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    public static function generateInvoiceNumber(): string
    {
        do {
            $invoice = 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8));
        } while (self::where('invoice_number', $invoice)->exists());

        return $invoice;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function affiliateCommission(): HasOne
    {
        return $this->hasOne(AffiliateCommission::class);
    }

    public function events(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PaymentEvent::class)->latest('created_at');
    }

    public function isExpired(): bool
    {
        return $this->status === 'pending'
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
