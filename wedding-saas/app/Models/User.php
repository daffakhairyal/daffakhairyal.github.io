<?php

namespace App\Models;

use App\Notifications\IndonesianResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'google_id',
        'avatar_url',
        'email_verified_at',
        'password',
        'is_superadmin',
        'free_quota',
        'free_used',
        'bonus_quota_granted_at',
        'referral_code',
        'referred_by',
        'referral_discount_used_at',
        'payout_bank_name',
        'payout_bank_code',
        'payout_account_number',
        'payout_account_holder',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_superadmin' => 'boolean',
            'free_quota' => 'integer',
            'free_used' => 'integer',
            'bonus_quota_granted_at' => 'datetime',
            'referral_discount_used_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            // Promo gratis 3 pasangan diberikan SETELAH transaksi berbayar pertama (bukan saat daftar)
            if ($user->free_quota === null) {
                $user->free_quota = 0;
            }
            if ($user->free_used === null) {
                $user->free_used = 0;
            }
            if (! $user->referral_code) {
                $user->referral_code = self::generateUniqueReferralCode($user->name ?? 'USER');
            }
        });
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new IndonesianResetPassword($token));
    }

    public static function indonesianBanks(): array
    {
        return [
            '014' => 'Bank Central Asia (BCA)',
            '008' => 'Bank Mandiri',
            '002' => 'Bank Rakyat Indonesia (BRI)',
            '009' => 'Bank Negara Indonesia (BNI)',
            '451' => 'Bank Syariah Indonesia (BSI)',
            '022' => 'CIMB Niaga',
            '013' => 'Bank Permata',
            '011' => 'Bank Danamon',
            '200' => 'Bank BTN',
            '028' => 'Bank OCBC NISP',
            '019' => 'Bank Panin',
            '016' => 'Maybank Indonesia',
            '426' => 'Bank Mega',
            '535' => 'SeaBank Indonesia',
            '542' => 'Bank Jago',
            '501' => 'Blu by BCA Digital',
            '567' => 'Allo Bank Indonesia',
            '490' => 'Bank Neo Commerce (BNC)',
            '111' => 'Bank DKI',
            '110' => 'Bank BJB',
            '113' => 'Bank Jateng',
            '114' => 'Bank Jatim',
        ];
    }

    public static function generateUniqueReferralCode(string $name): string
    {
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $name));
        $prefix = substr($prefix !== '' ? $prefix : 'REF', 0, 5);

        do {
            $code = $prefix . strtoupper(Str::random(4));
        } while (self::where('referral_code', $code)->exists());

        return $code;
    }

    public function ensureReferralCode(): string
    {
        if (! $this->referral_code) {
            $this->referral_code = self::generateUniqueReferralCode($this->name ?? 'USER');
            $this->save();
        }

        return $this->referral_code;
    }

    public function remainingFreeQuota(): int
    {
        return max(0, (int) $this->free_quota - (int) $this->free_used);
    }

    public function hasFreeQuota(): bool
    {
        return $this->remainingFreeQuota() > 0;
    }

    public function hasReceivedBonusQuota(): bool
    {
        return $this->bonus_quota_granted_at !== null
            || $this->orders()->where('status', 'paid')->exists();
    }

    public function hasGoogleAccount(): bool
    {
        return ! empty($this->google_id);
    }

    public function formattedPayoutBank(): string
    {
        if (! $this->payout_bank_name) {
            return '';
        }

        return $this->payout_bank_code
            ? "[{$this->payout_bank_code}] {$this->payout_bank_name}"
            : $this->payout_bank_name;
    }

    /**
     * Referral discount applies ONLY on the referred user's FIRST paid transaction.
     */
    public function canUseReferralDiscount(): bool
    {
        if (! $this->referred_by || $this->referral_discount_used_at !== null) {
            return false;
        }

        return ! $this->orders()->where('status', 'paid')->exists();
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class)->latest();
    }

    public function invitation(): HasOne
    {
        return $this->hasOne(Invitation::class)->latestOfMany();
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(User::class, 'referred_by')->latest();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest();
    }

    public function affiliateCommissions(): HasMany
    {
        return $this->hasMany(AffiliateCommission::class, 'referrer_id')->latest();
    }

    /**
     * Resolve currently selected client invitation from session, or latest owned invitation.
     */
    public function activeInvitation(): ?Invitation
    {
        $activeId = session('active_invitation_id');

        if ($activeId) {
            $found = $this->invitations()->where('id', $activeId)->first();
            if ($found) {
                return $found;
            }
        }

        $latest = $this->invitations()->first();
        if ($latest) {
            session(['active_invitation_id' => $latest->id]);
        }

        return $latest;
    }
}
