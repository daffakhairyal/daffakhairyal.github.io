<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Guest extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'with_partner' => 'boolean',
            'lock_one_device' => 'boolean',
            'is_sent' => 'boolean',
            'sent_at' => 'datetime',
            'device_bound_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $guest) {
            if (empty($guest->invite_token)) {
                $guest->invite_token = Str::random(24);
            }
        });
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    /**
     * Normalize Indonesian phone/WA number into 628... format,
     * while preserving WhatsApp Group JIDs (e.g. 120363042188812345@g.us) for API Gateway blast.
     */
    public static function normalizeWhatsapp(?string $number): ?string
    {
        if (! $number) {
            return null;
        }
        $trimmed = trim($number);
        if (str_ends_with(strtolower($trimmed), '@g.us')) {
            $cleanJid = preg_replace('/[^0-9\-]/', '', substr($trimmed, 0, -5));

            return $cleanJid !== '' ? $cleanJid . '@g.us' : null;
        }
        $digits = preg_replace('/\D+/', '', $trimmed);
        if (! $digits) {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    public static function isGroupJid(?string $value): bool
    {
        return $value !== null && str_ends_with(strtolower(trim($value)), '@g.us');
    }

    /**
     * Build the personalized invitation link for this guest (includes unique token for private 1-device mode).
     */
    public function invitationLink(Invitation $invitation): string
    {
        if ($this->exists && empty($this->invite_token)) {
            $this->update(['invite_token' => Str::random(24)]);
        }

        $params = [];
        if (! empty($this->invite_token)) {
            $params['token'] = $this->invite_token;
        }
        $params['p'] = $this->salutation ?: 'Bapak/Ibu';
        $params['n'] = $this->name;
        if (! $this->with_partner) {
            $params['partner'] = '0';
        }

        return route('invitation.show', ['slug' => $invitation->slug]) . '?' . http_build_query($params);
    }

    /**
     * Build a human-friendly device label from bound_user_agent.
     */
    public function deviceSummary(): string
    {
        $ua = strtolower((string) $this->bound_user_agent);
        if ($ua === '') {
            return 'Perangkat Terdaftar';
        }

        $os = 'Perangkat';
        if (str_contains($ua, 'iphone') || str_contains($ua, 'ipad')) {
            $os = 'iPhone/iOS';
        } elseif (str_contains($ua, 'android')) {
            $os = 'Android';
        } elseif (str_contains($ua, 'windows')) {
            $os = 'Windows';
        } elseif (str_contains($ua, 'macintosh') || str_contains($ua, 'mac os')) {
            $os = 'macOS';
        } elseif (str_contains($ua, 'linux')) {
            $os = 'Linux';
        }

        $browser = '';
        if (str_contains($ua, 'edg')) {
            $browser = 'Edge';
        } elseif (str_contains($ua, 'chrome') || str_contains($ua, 'crios')) {
            $browser = 'Chrome';
        } elseif (str_contains($ua, 'safari')) {
            $browser = 'Safari';
        } elseif (str_contains($ua, 'firefox')) {
            $browser = 'Firefox';
        }

        return trim($os . ($browser ? " · {$browser}" : ''));
    }

    /**
     * Build the ready-to-send WhatsApp message text for this guest.
     */
    public function whatsappMessage(Invitation $invitation): string
    {
        $template = $invitation->wa_message_template ?: Invitation::defaultWaTemplate($invitation->event_type ?: 'wedding');
        $eventLabel = $invitation->displayName();
        $link = $this->invitationLink($invitation);

        return str_replace(
            ['{sapaan}', '{nama}', '{mempelai}', '{acara}', '{link}'],
            [$this->salutation ?: 'Bapak/Ibu', $this->name, $eventLabel, $eventLabel, $link],
            $template
        );
    }

    /**
     * Build wa.me URL with pre-filled personalized invitation message.
     */
    public function whatsappUrl(Invitation $invitation): string
    {
        $waNumber = self::normalizeWhatsapp($this->whatsapp ?: $this->phone);
        $text = rawurlencode($this->whatsappMessage($invitation));

        // Untuk grup WA (@g.us) atau nomor kosong, buka pemilih grup/kontak WhatsApp langsung
        if ($waNumber && ! self::isGroupJid($waNumber)) {
            return "https://wa.me/{$waNumber}?text={$text}";
        }

        return "https://wa.me/?text={$text}";
    }
}
