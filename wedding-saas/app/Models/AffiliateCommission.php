<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AffiliateCommission extends Model
{
    protected $fillable = [
        'referrer_id',
        'referred_user_id',
        'order_id',
        'order_amount',
        'commission_rate',
        'commission_amount',
        'status',
        'paid_out_at',
        'payout_note',
    ];

    protected function casts(): array
    {
        return [
            'order_amount' => 'integer',
            'commission_rate' => 'float',
            'commission_amount' => 'integer',
            'paid_out_at' => 'datetime',
        ];
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function referredUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
