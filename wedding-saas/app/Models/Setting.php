<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'first_order_bonus_enabled' => '1',
        'free_couple_quota' => '3',
        'referral_discount_percent' => '10',
        'affiliate_commission_percent' => '10',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $fallback = $default ?? (self::DEFAULTS[$key] ?? null);

        try {
            if (! Schema::hasTable('settings')) {
                return $fallback;
            }
            $row = self::query()->find($key);

            return $row ? $row->value : $fallback;
        } catch (Throwable) {
            return $fallback;
        }
    }

    public static function setValue(string $key, mixed $value): void
    {
        self::query()->updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value]
        );
    }

    public static function int(string $key, int $default = 0): int
    {
        return max(0, (int) self::getValue($key, $default));
    }

    public static function float(string $key, float $default = 0.0): float
    {
        return max(0.0, (float) self::getValue($key, $default));
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $val = self::getValue($key, $default ? '1' : '0');

        return in_array(strtolower((string) $val), ['1', 'true', 'yes', 'on'], true);
    }
}
