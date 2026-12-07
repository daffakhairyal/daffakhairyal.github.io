<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'value',
        'max_discount',
        'min_amount',
        'max_uses',
        'used_count',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'max_discount' => 'integer',
            'min_amount' => 'integer',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function isValidForAmount(int $amount): array
    {
        if (! $this->is_active) {
            return [false, 'Kode promo sedang tidak aktif.'];
        }
        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return [false, 'Kode promo belum berlaku.'];
        }
        if ($this->ends_at && $now->gt($this->ends_at)) {
            return [false, 'Kode promo sudah kedaluwarsa.'];
        }
        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return [false, 'Kuota penggunaan kode promo sudah habis.'];
        }
        if ($amount < $this->min_amount) {
            return [false, 'Minimal transaksi Rp ' . number_format($this->min_amount, 0, ',', '.') . ' untuk promo ini.'];
        }

        return [true, null];
    }

    public function calculateDiscount(int $amount): int
    {
        if ($amount <= 0) {
            return 0;
        }

        if ($this->type === 'percent') {
            $cut = (int) round($amount * min(100, $this->value) / 100);
            if ($this->max_discount !== null && $this->max_discount > 0) {
                $cut = min($cut, $this->max_discount);
            }

            return min($amount, max(0, $cut));
        }

        return min($amount, max(0, $this->value));
    }

    public function formattedValue(): string
    {
        return $this->type === 'percent'
            ? "{$this->value}%"
            : 'Rp ' . number_format($this->value, 0, ',', '.');
    }
}
