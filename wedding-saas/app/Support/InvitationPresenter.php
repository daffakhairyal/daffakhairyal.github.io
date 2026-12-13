<?php

namespace App\Support;

use App\Models\Invitation;
use Carbon\Carbon;

/**
 * Shared, theme-agnostic view data for app-inspired invitation layouts (Netflix / Spotify).
 */
class InvitationPresenter
{
    public static function data(Invitation $invitation, ?string $guestSalutation, ?string $guestName, bool $withPartner = true): array
    {
        $eventDate = $invitation->event_date ? Carbon::parse($invitation->event_date) : now()->addDays(42);

        $guestName = trim((string) $guestName);
        $salutation = trim((string) ($guestSalutation ?: 'Bapak/Ibu/Saudara/i'));
        $guestDisplay = trim($salutation . ' ' . $guestName);
        if ($guestName !== '' && $withPartner) {
            $guestDisplay .= ' & Pasangan';
        }
        $guestInitial = mb_strtoupper(mb_substr($guestName !== '' ? $guestName : 'Tamu', 0, 1));

        $heroPath = $invitation->hero_photo ?: Invitation::defaultHeroFor((string) $invitation->theme);

        $stories = $invitation->stories->values()->map(function ($st, $idx) use ($invitation) {
            return [
                'index' => $idx + 1,
                'total' => max(1, $invitation->stories->count()),
                'date' => $st->event_date ?: '',
                'title' => $st->title,
                'body' => $st->body,
                'photo' => Invitation::resolveAsset($st->photo_path, 'img/japandi-hero.jpg'),
            ];
        });

        $galleryLimit = $invitation->galleryLimit();
        $galleryCollection = $galleryLimit !== null
            ? $invitation->galleries->take($galleryLimit)
            : $invitation->galleries;
        $galleries = $galleryCollection->values()->map(fn ($g) => [
            'url' => Invitation::resolveAsset($g->photo_path),
            'caption' => $g->caption ?: 'Pre-Wedding',
        ]);

        return [
            'eventDate' => $eventDate,
            'eventTimestampMs' => $eventDate->getTimestamp() * 1000,
            'heroUrl' => Invitation::resolveAsset($heroPath, 'img/japandi-hero.jpg'),
            'heroBgUrls' => $invitation->sectionBgUrls('hero', [$heroPath]),
            'infoBgUrls' => $invitation->sectionBgUrls('info', [$invitation->info_bg_photo ?: 'img/rings-bouquet.jpg']),
            'rsvpBgUrls' => $invitation->sectionBgUrls('rsvp', ['img/scenery-twilight.jpg']),
            'closingBgUrls' => $invitation->sectionBgUrls('closing', [$heroPath, 'img/hands-sunset.jpg']),
            'closing' => $invitation->closingData(),
            'groomPhotoUrl' => Invitation::resolveAsset($invitation->groom_photo, 'img/profile.jpg'),
            'bridePhotoUrl' => Invitation::resolveAsset($invitation->bride_photo, 'img/profile (1).jpeg'),
            'videoPosterUrl' => Invitation::resolveAsset($invitation->video_poster_photo, 'img/hands-sunset.jpg'),
            'musicUrl' => Invitation::resolveAsset($invitation->effectiveMusicPath(), 'audio/safe and sound.mp3'),
            'guestDisplay' => $guestDisplay,
            'guestInitial' => $guestInitial,
            'stories' => $stories,
            'galleries' => $galleries,
            'accent' => self::accentColor($heroPath),
            'coupleInitials' => mb_strtoupper(mb_substr((string) $invitation->groom_nickname, 0, 1) . mb_substr((string) $invitation->bride_nickname, 0, 1)),
        ];
    }

    /**
     * Spotify-style dominant color extracted from the cover photo, tuned to a rich muted tone.
     */
    public static function accentColor(?string $path, string $fallback = '#7b4a55'): string
    {
        if (! $path || ! function_exists('imagecreatefromstring')) {
            return $fallback;
        }

        $file = str_starts_with($path, 'img/') || str_starts_with($path, 'audio/')
            ? public_path($path)
            : storage_path('app/public/' . ltrim(preg_replace('#^storage/#', '', $path), '/'));

        if (! is_file($file)) {
            return $fallback;
        }

        $raw = @file_get_contents($file);
        $src = $raw ? @imagecreatefromstring($raw) : false;
        if (! $src) {
            return $fallback;
        }

        $px = imagecreatetruecolor(1, 1);
        imagecopyresampled($px, $src, 0, 0, 0, 0, 1, 1, imagesx($src), imagesy($src));
        $rgb = imagecolorat($px, 0, 0);
        imagedestroy($px);
        imagedestroy($src);

        [$h, $s, $l] = self::rgbToHsl(($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF);
        $s = min(0.62, max(0.28, $s * 1.35));
        $l = min(0.40, max(0.26, $l * 0.72));
        [$r, $g, $b] = self::hslToRgb($h, $s, $l);

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    private static function rgbToHsl(int $r, int $g, int $b): array
    {
        $r /= 255; $g /= 255; $b /= 255;
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        if ($max === $min) {
            return [0.0, 0.0, $l];
        }
        $dlt = $max - $min;
        $s = $l > 0.5 ? $dlt / (2 - $max - $min) : $dlt / ($max + $min);
        if ($max === $r) {
            $h = ($g - $b) / $dlt + ($g < $b ? 6 : 0);
        } elseif ($max === $g) {
            $h = ($b - $r) / $dlt + 2;
        } else {
            $h = ($r - $g) / $dlt + 4;
        }

        return [$h / 6, $s, $l];
    }

    private static function hslToRgb(float $h, float $s, float $l): array
    {
        if ($s == 0.0) {
            $v = (int) round($l * 255);

            return [$v, $v, $v];
        }
        $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
        $p = 2 * $l - $q;
        $f = function ($t) use ($p, $q) {
            if ($t < 0) $t += 1;
            if ($t > 1) $t -= 1;
            if ($t < 1 / 6) return $p + ($q - $p) * 6 * $t;
            if ($t < 1 / 2) return $q;
            if ($t < 2 / 3) return $p + ($q - $p) * (2 / 3 - $t) * 6;

            return $p;
        };

        return [
            (int) round($f($h + 1 / 3) * 255),
            (int) round($f($h) * 255),
            (int) round($f($h - 1 / 3) * 255),
        ];
    }
}
