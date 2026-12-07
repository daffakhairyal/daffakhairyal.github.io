<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Invitation extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $dateFormat = 'Y-m-d H:i:s';

    protected function casts(): array
    {
        return [
            'event_date' => 'datetime',
            'is_published' => 'boolean',
            'is_private' => 'boolean',
        ];
    }

    public static function availableThemes(): array
    {
        return [
            'japandi' => [
                'name' => 'Japandi Arch & Warm Sun',
                'tagline' => 'Minimalis hangat, lengkungan travertine & kertas washi',
                'badge' => 'Terfavorit',
                'preview_image' => 'img/japandi-hero.jpg',
                'swatches' => ['#F3EFE7', '#E9E2D5', '#9A5A42', '#262320'],
            ],
            'javanese' => [
                'name' => 'Royal Javanese Heritage',
                'tagline' => 'Kraton sogan gelap, cahaya lilin & aksen emas sakral',
                'badge' => 'Adat Mewah',
                'preview_image' => 'img/javanese-hero.jpg',
                'swatches' => ['#1F1410', '#DFBA5A', '#F7EFE2', '#5C1A1B'],
            ],
            'botanical' => [
                'name' => 'Botanical Sage Garden',
                'tagline' => 'Eucalyptus lembut, bunga putih & linen garden wedding',
                'badge' => 'Outdoor',
                'preview_image' => 'img/venue-candle.jpg',
                'swatches' => ['#F6F4EE', '#526855', '#A5B494', '#263228'],
            ],
            'bali' => [
                'name' => 'Bali Sunset & Terracotta',
                'tagline' => 'Nuansa pantai senja keemasan, pasir hangat & boho arch',
                'badge' => 'Senja Romantis',
                'preview_image' => 'img/bali-sunset.jpg',
                'swatches' => ['#F6EDE3', '#B4573A', '#E4A367', '#34211B'],
            ],
            'celestial' => [
                'name' => 'Celestial Midnight Gala',
                'tagline' => 'Langit malam berbintang, fairy lights & dark glass',
                'badge' => 'Resepsi Malam',
                'preview_image' => 'img/celestial-hero.jpg',
                'swatches' => ['#0B132B', '#182240', '#E8CC96', '#CBD5E1'],
            ],
            'netflix' => [
                'name' => 'Cinema Stream (ala Netflix)',
                'short' => 'Netflix',
                'layout' => 'netflix',
                'tagline' => 'Layar "Siapa yang menonton?", intro sinematik, billboard & episode kisah cinta',
                'badge' => 'Baru · Kekinian',
                'preview_image' => 'img/themes/netflix-preview.jpg',
                'default_hero' => 'img/hands-sunset.jpg',
                'swatches' => ['#141414', '#E50914', '#B3B3B3', '#FFFFFF'],
            ],
            'spotify' => [
                'name' => 'Wedding Playlist (ala Spotify)',
                'short' => 'Spotify',
                'layout' => 'spotify',
                'tagline' => 'Now Playing, piringan vinyl berputar, tracklist acara & lirik kisah cinta',
                'badge' => 'Baru · Kekinian',
                'preview_image' => 'img/themes/spotify-preview.jpg',
                'default_hero' => 'img/floral-couple.jpg',
                'swatches' => ['#121212', '#1DB954', '#282828', '#FFFFFF'],
            ],
        ];
    }

    /**
     * Blade view that renders a given theme. Classic themes share invitation.show,
     * app-inspired themes (Netflix / Spotify) have their own full layouts.
     */
    public static function viewForTheme(?string $theme): string
    {
        $layout = self::availableThemes()[$theme ?? '']['layout'] ?? 'classic';

        return match ($layout) {
            'netflix' => 'invitation.themes.netflix',
            'spotify' => 'invitation.themes.spotify',
            default => 'invitation.show',
        };
    }

    /**
     * Default hero/cover photo for a theme (used when creating or switching themes).
     */
    public static function defaultHeroFor(string $theme): string
    {
        $meta = self::availableThemes()[$theme] ?? [];

        return $meta['default_hero'] ?? $meta['preview_image'] ?? 'img/japandi-hero.jpg';
    }

    /**
     * Separated 5-layer parallax assets & matching section backdrops per theme.
     */
    public static function parallaxAssets(string $theme): array
    {
        $valid = ['japandi', 'javanese', 'botanical', 'bali', 'celestial'];
        $t = in_array($theme, $valid, true) ? $theme : 'japandi';

        $backdrops = [
            'japandi' => [
                'mode' => 'pavilion',
                'info_bg' => 'img/scenery-courtyard.jpg',
                'rsvp_bg' => 'img/scenery-twilight.jpg',
                'footer_bg' => 'img/scenery-twilight.jpg',
                'dark_sky' => false,
            ],
            'javanese' => [
                'mode' => 'joglo',
                'info_bg' => 'img/venue-candle.jpg',
                'rsvp_bg' => 'img/javanese-hero.jpg',
                'footer_bg' => 'img/javanese-hero.jpg',
                'dark_sky' => true,
            ],
            'botanical' => [
                'mode' => 'courtyard_gates',
                'info_bg' => 'img/rings-bouquet.jpg',
                'rsvp_bg' => 'img/venue-candle.jpg',
                'footer_bg' => 'img/scenery-courtyard.jpg',
                'dark_sky' => false,
            ],
            'bali' => [
                'mode' => 'ocean_palms',
                'info_bg' => 'img/bali-sunset.jpg',
                'rsvp_bg' => 'img/anniversary.jpg',
                'footer_bg' => 'img/anniversary.jpg',
                'dark_sky' => true,
            ],
            'celestial' => [
                'mode' => 'starry_lanterns',
                'info_bg' => 'img/celestial-hero.jpg',
                'rsvp_bg' => 'img/scenery-twilight.jpg',
                'footer_bg' => 'img/celestial-hero.jpg',
                'dark_sky' => true,
            ],
        ];

        $cfg = $backdrops[$t];

        return [
            'mode' => $cfg['mode'],
            'sky' => "img/parallax/{$t}/layer-sky.jpg",
            'house' => "img/parallax/{$t}/layer-house.png",
            'trees_left' => "img/parallax/{$t}/layer-trees-left.png",
            'trees_right' => "img/parallax/{$t}/layer-trees-right.png",
            'gate_left' => "img/parallax/botanical/layer-gate-left.png",
            'gate_right' => "img/parallax/botanical/layer-gate-right.png",
            'flowers' => "img/parallax/{$t}/layer-flowers-fg.png",
            'info_bg' => $cfg['info_bg'],
            'rsvp_bg' => $cfg['rsvp_bg'],
            'footer_bg' => $cfg['footer_bg'],
            'dark_sky' => $cfg['dark_sky'],
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function stories(): HasMany
    {
        return $this->hasMany(InvitationStory::class)->orderBy('sort_order')->orderBy('id');
    }

    public function galleries(): HasMany
    {
        return $this->hasMany(InvitationGallery::class)->orderBy('sort_order')->orderBy('id');
    }

    public function gifts(): HasMany
    {
        return $this->hasMany(InvitationGift::class)->orderBy('id');
    }

    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class)->latest();
    }

    public function rsvps(): HasMany
    {
        return $this->hasMany(Rsvp::class)->latest();
    }

    /**
     * Resolve asset URL whether stored in public/img or storage/app/public.
     */
    public static function resolveAsset(?string $path, string $fallback = 'img/japandi-hero.jpg'): string
    {
        if (! $path) {
            return asset($fallback);
        }
        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }
        if (Str::startsWith($path, ['img/', 'audio/', 'countdown/', 'storage/'])) {
            return asset($path);
        }

        return asset('storage/' . ltrim($path, '/'));
    }

    public static function defaultWaTemplate(): string
    {
        return "Assalamu'alaikum Wr. Wb.\n\nKepada Yth. {sapaan} {nama},\n\nDengan memohon rahmat dan ridho Allah SWT, kami bermaksud mengundang {sapaan} untuk hadir pada acara pernikahan kami, *{mempelai}*.\n\nInformasi lengkap acara & konfirmasi kehadiran dapat diakses melalui undangan digital berikut:\n{link}\n\nMerupakan suatu kehormatan dan kebahagiaan bagi kami apabila {sapaan} berkenan hadir dan memberikan doa restu.\n\nTerima kasih.\nWassalamu'alaikum Wr. Wb.";
    }

    /**
     * Create a ready-to-edit invitation for a couple owned by a user (EO/WO/MUA/personal).
     */
    public static function createStarterForUser(User $user, array $overrides = []): self
    {
        $groomNick = trim($overrides['groom_nickname'] ?? 'Daffa');
        $brideNick = trim($overrides['bride_nickname'] ?? 'Diva');
        $theme = $overrides['theme'] ?? 'japandi';
        if (! array_key_exists($theme, self::availableThemes())) {
            $theme = 'japandi';
        }

        $heroByTheme = [
            'japandi' => 'img/japandi-hero.jpg',
            'javanese' => 'img/javanese-hero.jpg',
            'botanical' => 'img/venue-candle.jpg',
            'bali' => 'img/bali-sunset.jpg',
            'celestial' => 'img/celestial-hero.jpg',
            'netflix' => 'img/hands-sunset.jpg',
            'spotify' => 'img/floral-couple.jpg',
        ];

        $infoByTheme = [
            'japandi' => 'img/rings-bouquet.jpg',
            'javanese' => 'img/venue-candle.jpg',
            'botanical' => 'img/rings-bouquet.jpg',
            'bali' => 'img/anniversary.jpg',
            'celestial' => 'img/celestial-hero.jpg',
            'netflix' => 'img/venue-candle.jpg',
            'spotify' => 'img/rings-bouquet.jpg',
        ];

        $requestedSlug = trim((string) ($overrides['slug'] ?? ''));
        $baseSlug = $requestedSlug !== ''
            ? Str::slug($requestedSlug)
            : Str::slug($groomNick . '-' . $brideNick);
        if ($baseSlug === '') {
            $baseSlug = 'undangan';
        }

        $slug = $baseSlug;
        while (self::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . Str::lower(Str::random(4));
        }

        $eventDate = ! empty($overrides['event_date'])
            ? \Carbon\Carbon::parse($overrides['event_date'])
            : now()->addMonths(3)->setTime(8, 0);

        $invitation = self::create([
            'user_id' => $user->id,
            'slug' => $slug,
            'theme' => $theme,
            'title' => $overrides['title'] ?? 'Undangan Pernikahan',
            'hero_photo' => $heroByTheme[$theme] ?? 'img/japandi-hero.jpg',
            'music_path' => 'audio/safe and sound.mp3',
            'opening_quote' => 'Oleh karena itu, dengan segala hormat, kami bermaksud mengundang Bapak/Ibu/Saudara/i untuk hadir dan memberikan doa restu pada acara pernikahan kami.',
            'event_date' => $eventDate,
            'event_city' => $overrides['event_city'] ?? 'Jakarta, Indonesia',
            'groom_nickname' => $groomNick,
            'groom_full_name' => $overrides['groom_full_name'] ?? $groomNick,
            'groom_bio' => 'Putra pertama yang penuh ketulusan dan harapan menapaki babak baru bersama.',
            'groom_parents' => 'Bpk. ... & Ibu ...',
            'groom_photo' => 'img/profile.jpg',
            'bride_nickname' => $brideNick,
            'bride_full_name' => $overrides['bride_full_name'] ?? $brideNick,
            'bride_bio' => 'Putri tercinta yang melangkah hangat bersama menuju hari bahagia.',
            'bride_parents' => 'Bpk. ... & Ibu ...',
            'bride_photo' => 'img/profile (1).jpeg',
            'akad_title' => 'Akad Nikah',
            'akad_date' => $eventDate->translatedFormat('l, d F Y'),
            'akad_time' => '08.00 – 10.00 WIB',
            'akad_note' => 'Saat prosesi akad nikah berlangsung, hadirin diharapkan menjaga kekhidmatan acara.',
            'resepsi_title' => 'Resepsi',
            'resepsi_date' => $eventDate->translatedFormat('l, d F Y'),
            'resepsi_time' => '11.00 – 15.00 WIB',
            'resepsi_note' => 'Merupakan kehormatan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir.',
            'venue_address' => 'Glass House Botanical Hall, Jl. Pajajaran No. 88, Bogor / Jakarta',
            'maps_url' => 'https://maps.app.goo.gl/DQMUKZZAC42QeweW7',
            'maps_embed_url' => 'https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d15853.456677345708!2d106.8067991!3d-6.6015853!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69c5c5287d2ae7%3A0x9edb391e7c74be19!2sBotani%20Square%20Mall%20Bogor!5e0!3m2!1sen!2sid!4v1701796115168!5m2!1sen!2sid',
            'info_bg_photo' => $infoByTheme[$theme] ?? 'img/rings-bouquet.jpg',
            'video_title' => 'Our Moments in Motion',
            'video_youtube_id' => 'ysz5S6PUM-U',
            'video_poster_photo' => 'img/hands-sunset.jpg',
            'video_caption' => 'Potongan singkat cerita hangat kami yang terekam dalam bingkai pre-wedding film.',
            'wa_message_template' => self::defaultWaTemplate(),
            'is_published' => true,
            'is_private' => (bool) ($overrides['is_private'] ?? false),
        ]);

        $stories = [
            ['Pertama Bertemu', '1 Juni 2023', 'Berawal dari pertemuan sederhana yang tak terduga. Obrolan singkat yang terasa begitu hangat perlahan membuat kami menyadari ada rasa nyaman yang berbeda.', $heroByTheme[$theme] ?? 'img/japandi-hero.jpg', 1],
            ['Mulai Serius', '1 Juli 2023', 'Seiring waktu berjalan, kami saling mengenal lebih dalam—berbagi mimpi, belajar saling mengerti, hingga mantap menyatukan visi untuk melangkah bersama.', 'img/bali-sunset.jpg', 2],
            ['Lamaran', '1 Oktober 2023', 'Di hadapan kedua keluarga besar dengan penuh rasa syukur dan haru, kami mengikat janji suci sebagai langkah awal menuju bahtera rumah tangga.', 'img/rings-bouquet.jpg', 3],
            ['Menuju Hari H', $eventDate->format('Y'), 'Kini tibalah hari yang kami nantikan. Dengan penuh kebahagiaan, kami mengundang Bapak/Ibu/Saudara/i untuk menjadi saksi awal perjalanan selamanya kami.', 'img/hands-sunset.jpg', 4],
        ];

        foreach ($stories as [$title, $date, $body, $photo, $order]) {
            $invitation->stories()->create([
                'title' => $title,
                'event_date' => $date,
                'body' => $body,
                'photo_path' => $photo,
                'sort_order' => $order,
            ]);
        }

        $galleries = [
            [$heroByTheme[$theme] ?? 'img/japandi-hero.jpg', 'Warm Sun Arch', 1],
            ['img/rings-bouquet.jpg', 'Buket & Cincin', 2],
            ['img/bali-sunset.jpg', 'Golden Hour', 3],
            ['img/hands-sunset.jpg', 'Melangkah Bersama', 4],
            ['img/venue-candle.jpg', 'Intimate Evening', 5],
            ['img/floral-couple.jpg', 'Taman Sore', 6],
        ];

        foreach ($galleries as [$photo, $caption, $order]) {
            $invitation->galleries()->create([
                'photo_path' => $photo,
                'caption' => $caption,
                'sort_order' => $order,
            ]);
        }

        $invitation->gifts()->createMany([
            ['bank_name' => 'BCA', 'account_number' => '1234567890', 'account_holder' => strtoupper($overrides['groom_full_name'] ?? $groomNick)],
            ['bank_name' => 'MANDIRI', 'account_number' => '9876543210', 'account_holder' => strtoupper($overrides['bride_full_name'] ?? $brideNick)],
            ['bank_name' => 'SAWERIA / QRIS', 'account_number' => null, 'account_holder' => 'Scan QR untuk tanda kasih digital', 'qr_image_path' => 'img/saweria.png'],
        ]);

        return $invitation;
    }

    /**
     * Build an in-memory demo Invitation object for /demo/{theme} so demo always works
     * even before running database migrations.
     */
    public static function buildDemo(string $theme = 'japandi'): self
    {
        $themes = self::availableThemes();
        if (! array_key_exists($theme, $themes)) {
            $theme = 'japandi';
        }

        $heroByTheme = [
            'japandi' => 'img/japandi-hero.jpg',
            'javanese' => 'img/javanese-hero.jpg',
            'botanical' => 'img/venue-candle.jpg',
            'bali' => 'img/bali-sunset.jpg',
            'celestial' => 'img/celestial-hero.jpg',
            'netflix' => 'img/hands-sunset.jpg',
            'spotify' => 'img/floral-couple.jpg',
        ];

        $infoByTheme = [
            'japandi' => 'img/rings-bouquet.jpg',
            'javanese' => 'img/venue-candle.jpg',
            'botanical' => 'img/rings-bouquet.jpg',
            'bali' => 'img/anniversary.jpg',
            'celestial' => 'img/celestial-hero.jpg',
            'netflix' => 'img/venue-candle.jpg',
            'spotify' => 'img/rings-bouquet.jpg',
        ];

        $demo = (new self())->forceFill([
            'slug' => 'demo-' . $theme,
            'theme' => $theme,
            'title' => 'Undangan Pernikahan',
            'hero_photo' => $heroByTheme[$theme],
            'music_path' => 'audio/safe and sound.mp3',
            'opening_quote' => 'Dengan memohon rahmat dan ridho Tuhan Yang Maha Esa, kami bermaksud mengundang Bapak/Ibu/Saudara/i untuk hadir dan memberikan doa restu pada acara pernikahan kami.',
            'event_date' => now()->addDays(42)->setTime(8, 0),
            'event_city' => 'Jakarta, Indonesia',
            'groom_nickname' => 'Daffa',
            'groom_full_name' => 'Daffa Khairy Almayrizq, S.Pt',
            'groom_bio' => 'Putra pertama yang penuh ketulusan dan harapan menapaki babak baru bersama.',
            'groom_parents' => 'Bpk. Hendra Wijaya & Ibu Siti Rahma',
            'groom_photo' => 'img/profile.jpg',
            'bride_nickname' => 'Diva',
            'bride_full_name' => 'Diva Monica, S.Mat',
            'bride_bio' => 'Putri kedua yang melangkah hangat bersama menuju hari bahagia.',
            'bride_parents' => 'Bpk. Ahmad Fauzi & Ibu Nurul Hidayah',
            'bride_photo' => 'img/profile (1).jpeg',
            'akad_title' => 'Akad Nikah',
            'akad_date' => 'Sabtu, 16 Januari 2027',
            'akad_time' => '08.00 – 10.00 WIB',
            'akad_note' => 'Saat prosesi akad nikah berlangsung, hadirin diharapkan menjaga kekhidmatan acara.',
            'resepsi_title' => 'Resepsi',
            'resepsi_date' => 'Sabtu, 16 Januari 2027',
            'resepsi_time' => '11.00 – 15.00 WIB',
            'resepsi_note' => 'Kehadiran & doa restu Bapak/Ibu/Saudara/i merupakan kehormatan terbesar bagi kami.',
            'venue_address' => 'Glass House Botanical Hall, Jl. Pajajaran No. 88, Bogor / Jakarta',
            'maps_url' => 'https://maps.app.goo.gl/DQMUKZZAC42QeweW7',
            'maps_embed_url' => 'https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d15853.456677345708!2d106.8067991!3d-6.6015853!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69c5c5287d2ae7%3A0x9edb391e7c74be19!2sBotani%20Square%20Mall%20Bogor!5e0!3m2!1sen!2sid!4v1701796115168!5m2!1sen!2sid',
            'info_bg_photo' => $infoByTheme[$theme],
            'video_title' => 'Our Moments in Motion',
            'video_youtube_id' => 'ysz5S6PUM-U',
            'video_poster_photo' => 'img/hands-sunset.jpg',
            'video_caption' => 'Potongan singkat cerita hangat kami yang terekam dalam bingkai pre-wedding film.',
            'is_published' => true,
        ]);

        $demo->setRelation('stories', collect([
            (new InvitationStory())->forceFill(['title' => 'Pertama Bertemu', 'event_date' => '1 Juni 2023', 'body' => 'Berawal dari pertemuan sederhana yang tak terduga. Obrolan singkat yang terasa begitu hangat perlahan membuat kami menyadari ada rasa nyaman yang berbeda.', 'photo_path' => $heroByTheme[$theme]]),
            (new InvitationStory())->forceFill(['title' => 'Mulai Serius', 'event_date' => '1 Juli 2023', 'body' => 'Seiring waktu berjalan, kami saling mengenal lebih dalam—berbagi mimpi, belajar saling mengerti, hingga mantap menyatukan visi untuk melangkah bersama.', 'photo_path' => 'img/bali-sunset.jpg']),
            (new InvitationStory())->forceFill(['title' => 'Lamaran', 'event_date' => '1 Oktober 2023', 'body' => 'Di hadapan kedua keluarga besar dengan penuh rasa syukur dan haru, kami mengikat janji suci sebagai langkah awal menuju bahtera rumah tangga.', 'photo_path' => 'img/rings-bouquet.jpg']),
            (new InvitationStory())->forceFill(['title' => 'Menuju Hari H', 'event_date' => '16 Januari 2027', 'body' => 'Kini tibalah hari yang kami nantikan. Dengan penuh kebahagiaan, kami mengundang Bapak/Ibu/Saudara/i untuk menjadi saksi awal perjalanan selamanya kami.', 'photo_path' => 'img/hands-sunset.jpg']),
        ]));

        $demo->setRelation('galleries', collect([
            (new InvitationGallery())->forceFill(['photo_path' => $heroByTheme[$theme], 'caption' => 'Moment Utama']),
            (new InvitationGallery())->forceFill(['photo_path' => 'img/rings-bouquet.jpg', 'caption' => 'Buket & Cincin']),
            (new InvitationGallery())->forceFill(['photo_path' => 'img/bali-sunset.jpg', 'caption' => 'Golden Hour']),
            (new InvitationGallery())->forceFill(['photo_path' => 'img/hands-sunset.jpg', 'caption' => 'Melangkah Bersama']),
            (new InvitationGallery())->forceFill(['photo_path' => 'img/venue-candle.jpg', 'caption' => 'Intimate Evening']),
            (new InvitationGallery())->forceFill(['photo_path' => 'img/floral-couple.jpg', 'caption' => 'Taman Sore']),
        ]));

        $demo->setRelation('gifts', collect([
            (new InvitationGift())->forceFill(['bank_name' => 'BCA', 'account_number' => '1234567890', 'account_holder' => 'DAFFA KHAIRY ALMAYRIZQ']),
            (new InvitationGift())->forceFill(['bank_name' => 'MANDIRI', 'account_number' => '9876543210', 'account_holder' => 'DIVA MONICA']),
            (new InvitationGift())->forceFill(['bank_name' => 'SAWERIA / QRIS', 'account_number' => null, 'account_holder' => 'Scan QR untuk tanda kasih digital', 'qr_image_path' => 'img/saweria.png']),
        ]));

        $demo->setRelation('rsvps', collect([
            (new Rsvp())->forceFill(['guest_name' => 'Raka & Dina', 'guest_count' => 2, 'attendance' => 'hadir', 'message' => 'Selamat menempuh hidup baru Daffa & Diva! Semoga sakinah, mawaddah, warahmah selamanya.']),
            (new Rsvp())->forceFill(['guest_name' => 'Budi Santoso', 'guest_count' => 2, 'attendance' => 'hadir', 'message' => 'MasyaAllah, lancar sampai hari H ya! InsyaAllah hadir bersama istri.']),
            (new Rsvp())->forceFill(['guest_name' => 'Nadia Kusuma', 'guest_count' => 1, 'attendance' => 'hadir', 'message' => 'Desain undangannya cantik banget! Doa terbaik untuk kalian berdua.']),
        ]));

        return $demo;
    }
}
