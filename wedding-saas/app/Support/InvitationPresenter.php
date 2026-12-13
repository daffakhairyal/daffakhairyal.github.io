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
     * Structured JSON-serializable payload for the Harvest Moon Wedding Garden RPG engine.
     */
    public static function gamePayload(
        Invitation $invitation,
        ?string $guestSalutation = null,
        ?string $guestName = null,
        bool $withPartner = true,
        bool $isDemo = false,
        ?string $guestToken = null
    ): array {
        $d = self::data($invitation, $guestSalutation, $guestName, $withPartner);
        $eventDate = $d['eventDate'];
        $cleanGuest = trim((string) $guestName);

        $dressColors = collect($invitation->dresscode_colors ?? [])
            ->filter(fn ($c) => ! empty($c['hex']))
            ->values()
            ->all();

        $dressPhotos = collect($invitation->dresscode_photos ?? [])
            ->filter(fn ($ph) => ! empty($ph['path']))
            ->map(fn ($ph) => [
                'url' => Invitation::resolveAsset($ph['path']),
                'caption' => $ph['caption'] ?? '',
            ])
            ->values()
            ->all();

        $gifts = $invitation->gifts->values()->map(fn ($g) => [
            'bank_name' => $g->bank_name,
            'account_number' => $g->account_number,
            'account_holder' => $g->account_holder,
            'qr_url' => $g->qr_image_path ? Invitation::resolveAsset($g->qr_image_path) : null,
        ])->all();

        $rsvps = $invitation->rsvps->values()->map(fn ($r) => [
            'guest_name' => $r->guest_name,
            'guest_count' => (int) ($r->guest_count ?: 1),
            'attendance' => $r->attendance,
            'message' => $r->message,
            'created_at' => $r->created_at ? $r->created_at->diffForHumans() : '',
        ])->all();

        $hasSpiritual = (bool) ($invitation->spiritual_enabled ?? false)
            && (filled($invitation->spiritual_script) || filled($invitation->spiritual_translation));

        // Privacy-safe directory of invited/RSVP guest names for "Ajak Tamu Belum Online" in Photobooth
        $invitedGuests = [];
        if ($isDemo) {
            $invitedGuests = [
                ['name' => 'Rina Putri', 'avatar' => 'female'],
                ['name' => 'Budi Santoso', 'avatar' => 'male'],
                ['name' => 'Siti Rahma', 'avatar' => 'female'],
                ['name' => 'Dimas Pratama', 'avatar' => 'male'],
                ['name' => 'Nadia Kusuma', 'avatar' => 'female'],
                ['name' => 'Fajar Hidayat', 'avatar' => 'male'],
            ];
        } else {
            $seenNames = [];
            $dbGuests = $invitation->guests()->limit(35)->get(['name', 'salutation']);
            foreach ($dbGuests as $g) {
                $nm = trim((string) $g->name);
                if ($nm === '' || isset($seenNames[strtolower($nm)])) {
                    continue;
                }
                $seenNames[strtolower($nm)] = true;
                $sal = strtolower((string) $g->salutation);
                $av = (str_contains($sal, 'ibu') || str_contains($sal, 'sdri') || str_contains($sal, 'mbak') || str_contains($sal, 'ms'))
                    ? 'female'
                    : 'male';
                $invitedGuests[] = ['name' => $nm, 'avatar' => $av];
            }
            foreach ($invitation->rsvps->take(20) as $r) {
                $nm = trim((string) $r->guest_name);
                if ($nm === '' || isset($seenNames[strtolower($nm)])) {
                    continue;
                }
                $seenNames[strtolower($nm)] = true;
                $invitedGuests[] = ['name' => $nm, 'avatar' => 'male'];
            }
        }

        $roomSlug = $invitation->slug ?: ('demo-' . ($invitation->theme ?: 'harvest'));
        $shareBaseUrl = $isDemo
            ? route('demo.show', ['theme' => $invitation->theme ?: 'harvest'])
            : route('invitation.show', ['slug' => $invitation->slug]);
        $initialBoothCode = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', (string) request()->query('booth', '')));

        $isBallroom = $invitation->theme === 'ballroom';

        return [
            'isDemo' => $isDemo,
            'venue' => $isBallroom ? 'ballroom' : 'garden',
            'slug' => $roomSlug,
            'rsvpAction' => $isDemo ? '' : route('invitation.rsvp', $invitation->slug),
            'shareBaseUrl' => $shareBaseUrl,
            'initialBoothCode' => strlen($initialBoothCode) >= 4 && strlen($initialBoothCode) <= 12 ? $initialBoothCode : '',
            'onlineUrls' => [
                'sync' => route('garden.sync', ['slug' => $roomSlug]),
                'leave' => route('garden.leave', ['slug' => $roomSlug]),
                'boothUpsert' => route('garden.booth.upsert', ['slug' => $roomSlug]),
                'boothShowBase' => url('/garden/' . rawurlencode($roomSlug) . '/photobooth/session'),
                'boothDismiss' => route('garden.booth.dismiss', ['slug' => $roomSlug]),
            ],
            'invitedGuests' => $invitedGuests,
            'guestToken' => (string) ($guestToken ?? ''),
            'guestName' => $cleanGuest,
            'guestShort' => $cleanGuest !== '' ? $cleanGuest : 'Tamu Undangan',
            'guestDisplay' => rtrim($d['guestDisplay'], ','),
            'groomNick' => $invitation->groom_nickname ?: 'Mempelai Pria',
            'brideNick' => $invitation->bride_nickname ?: 'Mempelai Wanita',
            'groomFull' => $invitation->groom_full_name ?: $invitation->groom_nickname,
            'brideFull' => $invitation->bride_full_name ?: $invitation->bride_nickname,
            'groomBio' => $invitation->groom_bio,
            'brideBio' => $invitation->bride_bio,
            'groomParents' => $invitation->groomParentsLine(),
            'brideParents' => $invitation->brideParentsLine(),
            'groomPhoto' => $d['groomPhotoUrl'],
            'bridePhoto' => $d['bridePhotoUrl'],
            'prewedPhotos' => $invitation->couplePrewedPhotos(),
            'openingQuote' => $invitation->opening_quote,
            'eventDateShort' => $eventDate->format('d · m · Y'),
            'eventTimestampMs' => $d['eventTimestampMs'],
            'eventCity' => $invitation->event_city ?: 'Indonesia',
            'akadTitle' => $invitation->akad_title ?: 'Akad Nikah',
            'akadDate' => $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y'),
            'akadTime' => $invitation->akad_time,
            'akadNote' => $invitation->akad_note,
            'resepsiTitle' => $invitation->resepsi_title ?: 'Resepsi',
            'resepsiDate' => $invitation->resepsi_date ?: $eventDate->translatedFormat('l, d F Y'),
            'resepsiTime' => $invitation->resepsi_time,
            'resepsiNote' => $invitation->resepsi_note,
            'venueAddress' => $invitation->venue_address,
            'hasMaps' => $invitation->hasFeature('maps') && (filled($invitation->maps_embed_url) || filled($invitation->maps_url)),
            'mapsUrl' => $invitation->maps_url,
            'mapsEmbedUrl' => $invitation->maps_embed_url,
            'dresscode' => [
                'enabled' => (bool) ($invitation->dresscode_enabled ?? false),
                'title' => $invitation->dresscode_title ?: 'Dress Code Acara',
                'note' => $invitation->dresscode_note,
                'colors' => $dressColors,
                'photos' => $dressPhotos,
            ],
            'hasStory' => $d['stories']->count() > 0 && $invitation->hasFeature('story'),
            'stories' => $d['stories']->all(),
            'hasGallery' => $d['galleries']->count() > 0 && $invitation->hasFeature('gallery'),
            'galleries' => $d['galleries']->all(),
            'hasVideo' => filled($invitation->video_youtube_id) && $invitation->hasFeature('video'),
            'videoTitle' => $invitation->video_title ?: 'Pre-Wedding Film',
            'videoCaption' => $invitation->video_caption,
            'videoYoutubeId' => $invitation->video_youtube_id,
            'hasGifts' => count($gifts) > 0 && $invitation->hasFeature('gifts'),
            'gifts' => $gifts,
            'hasRsvp' => $invitation->hasFeature('rsvp'),
            'rsvps' => $rsvps,
            'hasSpiritual' => $hasSpiritual,
            'spiritual' => [
                'title' => $invitation->spiritual_title,
                'script' => $invitation->spiritual_script,
                'isRtl' => (bool) $invitation->spiritual_is_rtl,
                'translation' => $invitation->spiritual_translation,
                'source' => $invitation->spiritual_source,
            ],
            'closing' => $d['closing'],
            'gameAssetsBase' => rtrim(asset('img/game'), '/') . '/',
            'tilesetUrl' => $isBallroom ? asset('img/game-ballroom/tileset-ballroom.png') . '?v=1' : asset('img/game/tileset-garden.png') . '?v=3',
            'propsUrl' => $isBallroom ? asset('img/game-ballroom/props-ballroom.png') . '?v=1' : asset('img/game/props-venue.png') . '?v=3',
            'charactersUrl' => asset('img/game/sprites-characters.png') . '?v=3',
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
