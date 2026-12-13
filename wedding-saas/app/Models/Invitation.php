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
            'paid_at' => 'datetime',
            'spiritual_enabled' => 'boolean',
            'spiritual_is_rtl' => 'boolean',
            'dresscode_enabled' => 'boolean',
            'dresscode_colors' => 'array',
            'dresscode_photos' => 'array',
            'event_agenda' => 'array',
        ];
    }

    /**
     * Supported invitation categories for multi-event SaaS (Wedding, Official, Party, Syukuran).
     */
    public static function eventTypes(): array
    {
        return [
            'wedding' => [
                'label' => 'Pernikahan',
                'short' => 'Pernikahan',
                'icon' => 'bi-heart-fill',
                'color' => '#9A5A42',
                'description' => 'Akad nikah, resepsi, sangjit, hingga intimate garden wedding',
                'default_theme' => 'japandi',
                'default_title' => 'Undangan Pernikahan',
            ],
            'official' => [
                'label' => 'Acara Resmi & Korporat',
                'short' => 'Resmi & Korporat',
                'icon' => 'bi-briefcase-fill',
                'color' => '#1E3A5F',
                'description' => 'Summit, gala dinner, pelantikan, seminar, wisuda & rapat resmi',
                'default_theme' => 'corporate',
                'default_title' => 'Undangan Resmi',
            ],
            'party' => [
                'label' => 'Pesta & Ulang Tahun',
                'short' => 'Pesta & Ultah',
                'icon' => 'bi-stars',
                'color' => '#DB2777',
                'description' => 'Ulang tahun, Sweet 17, anniversary, rooftop soirée & gathering',
                'default_theme' => 'party',
                'default_title' => 'VIP Party Invitation',
            ],
            'syukuran' => [
                'label' => 'Aqiqah & Syukuran',
                'short' => 'Aqiqah & Syukuran',
                'icon' => 'bi-moon-stars-fill',
                'color' => '#2F5D50',
                'description' => 'Walimatul aqiqah, khitanan, tasyakuran rumah baru & pengajian',
                'default_theme' => 'syukuran',
                'default_title' => 'Undangan Tasyakuran & Aqiqah',
            ],
        ];
    }

    /**
     * Preset color palettes for Dresscode 1-click fill in Dashboard.
     */
    public static function dresscodePalettes(): array
    {
        return [
            'earth_tone' => [
                'label' => 'Earth Tone & Warm Pastel',
                'title' => 'Earth Tone & Warm Pastel',
                'note' => 'Kami sangat berbahagia apabila Bapak/Ibu/Saudara/i berkenan mengenakan busana bernuansa Earth Tone atau pastel hangat. Mohon berkenan menghindari warna putih polos.',
                'colors' => [
                    ['name' => 'Cream Sand', 'hex' => '#E8DCCB'],
                    ['name' => 'Warm Taupe', 'hex' => '#B99E85'],
                    ['name' => 'Terracotta', 'hex' => '#A7654B'],
                    ['name' => 'Olive Sage', 'hex' => '#7C8B74'],
                    ['name' => 'Espresso', 'hex' => '#4A382E'],
                ],
            ],
            'botanical_sage' => [
                'label' => 'Botanical Sage & Ivory',
                'title' => 'Botanical Sage & Champagne',
                'note' => 'Nuansa hijau sage lembut, champagne, dan krem hangat untuk suasana taman yang segar dan elegan.',
                'colors' => [
                    ['name' => 'Soft Sage', 'hex' => '#A5B494'],
                    ['name' => 'Eucalyptus', 'hex' => '#6D826B'],
                    ['name' => 'Champagne', 'hex' => '#E6D7C3'],
                    ['name' => 'Dusty Rose', 'hex' => '#C99B9B'],
                    ['name' => 'Forest', 'hex' => '#364A3B'],
                ],
            ],
            'royal_javanese' => [
                'label' => 'Royal Batik & Gold',
                'title' => 'Batik Klasik, Sogan & Emas',
                'note' => 'Busana batik formal, kebaya klasik, atau beskap dengan sentuhan warna cokelat sogan, maroon, dan emas.',
                'colors' => [
                    ['name' => 'Krem Emas', 'hex' => '#E5C67E'],
                    ['name' => 'Sogan', 'hex' => '#7B4F2C'],
                    ['name' => 'Maroon', 'hex' => '#682124'],
                    ['name' => 'Hitam Elegan', 'hex' => '#261D1A'],
                ],
            ],
            'midnight_gala' => [
                'label' => 'Midnight Navy & Silver',
                'title' => 'Evening Gala · Navy & Gold',
                'note' => 'Busana formal malam bernuansa biru dongker, emerald, champagne gold, atau abu-abu perak.',
                'colors' => [
                    ['name' => 'Midnight Navy', 'hex' => '#142143'],
                    ['name' => 'Champagne Gold', 'hex' => '#DFC186'],
                    ['name' => 'Dusty Blue', 'hex' => '#62799E'],
                    ['name' => 'Silver Mist', 'hex' => '#C9D2E0'],
                    ['name' => 'Charcoal', 'hex' => '#252A36'],
                ],
            ],
            'pastel_blush' => [
                'label' => 'Romantic Blush & Mauve',
                'title' => 'Romantic Pastel & Mauve',
                'note' => 'Pilihan warna lembut bernuansa blush pink, mauve, dusty lilac, dan krem hangat.',
                'colors' => [
                    ['name' => 'Soft Blush', 'hex' => '#EBC7C5'],
                    ['name' => 'Dusty Mauve', 'hex' => '#B8858E'],
                    ['name' => 'Warm Cream', 'hex' => '#EFE5D6'],
                    ['name' => 'Lilac Grey', 'hex' => '#9E93A8'],
                ],
            ],
            'corporate_formal' => [
                'label' => 'Formal Executive · Navy & Gold',
                'title' => 'Business Formal / Black Tie Optional',
                'note' => 'Dimohon hadir mengenakan Batik Lengan Panjang, Jas Formal, atau Gaun Malam bernuansa Navy, Charcoal, Champagne, atau Ivory.',
                'colors' => [
                    ['name' => 'Executive Navy', 'hex' => '#0B1221'],
                    ['name' => 'Champagne Gold', 'hex' => '#C8A253'],
                    ['name' => 'Slate Charcoal', 'hex' => '#334155'],
                    ['name' => 'Pearl Ivory', 'hex' => '#F4F1EA'],
                ],
            ],
            'neon_soiree' => [
                'label' => 'Party Glam · Midnight & Magenta',
                'title' => 'Cocktail Chic & Metallic Glam',
                'note' => 'Tampil bebas bergaya pesta malam dengan sentuhan warna gelap, metalik, magenta, violet, atau aksen kilau emas.',
                'colors' => [
                    ['name' => 'Midnight Black', 'hex' => '#141124'],
                    ['name' => 'Neon Magenta', 'hex' => '#FF2E93'],
                    ['name' => 'Electric Violet', 'hex' => '#7C3AED'],
                    ['name' => 'Sparkling Gold', 'hex' => '#FFD166'],
                ],
            ],
        ];
    }

    public static function defaultDresscodePhotos(): array
    {
        return [
            ['path' => 'img/dresscode/women.jpg', 'caption' => 'Wanita · Kebaya / Dress Pastel'],
            ['path' => 'img/dresscode/men.jpg', 'caption' => 'Pria · Batik / Jas Earth Tone'],
            ['path' => 'img/dresscode/couple.jpg', 'caption' => 'Pasangan · Serasi Formal Hangat'],
        ];
    }

    /**
     * Multi-faith scripture & spiritual quote presets for 1-click fill in Dashboard.
     */
    public static function spiritualPresets(): array
    {
        return [
            'islam_arrum' => [
                'label' => 'Islam · QS. Ar-Rum : 21',
                'title' => 'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ',
                'script' => 'وَمِنْ آيَاتِهِ أَنْ خَلَقَ لَكُمْ مِنْ أَنْفُسِكُمْ أَزْوَاجًا لِتَسْكُنُوا إِلَيْهَا وَجَعَلَ بَيْنَكُمْ مَوَدَّةً وَرَحْمَةً ۚ إِنَّ فِي ذَٰلِكَ لَآيَاتٍ لِقَوْمٍ يَتَفَكَّرُونَ',
                'is_rtl' => true,
                'translation' => 'Dan di antara tanda-tanda (kebesaran)-Nya ialah Dia menciptakan pasangan-pasangan untukmu dari jenismu sendiri, agar kamu cenderung dan merasa tenteram kepadanya, dan Dia menjadikan di antaramu rasa kasih dan sayang. Sungguh, pada yang demikian itu benar-benar terdapat tanda-tanda (kebesaran Allah) bagi kaum yang berpikir.',
                'source' => 'QS. Ar-Rum : 21',
            ],
            'islam_adzdzariyat' => [
                'label' => 'Islam · QS. Adz-Dzariyat : 49',
                'title' => 'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ',
                'script' => 'وَمِنْ كُلِّ شَيْءٍ خَلَقْنَا زَوْجَيْنِ لَعَلَّكُمْ تَذَكَّرُونَ',
                'is_rtl' => true,
                'translation' => 'Dan segala sesuatu Kami ciptakan berpasang-pasangan supaya kamu mengingat kebesaran Allah.',
                'source' => 'QS. Adz-Dzariyat : 49',
            ],
            'kristen_korintus' => [
                'label' => 'Kristen · 1 Korintus 13 : 4–7',
                'title' => 'Firman Tuhan',
                'script' => '',
                'is_rtl' => false,
                'translation' => 'Kasih itu sabar; kasih itu murah hati; ia tidak cemburu. Ia tidak memegahkan diri dan tidak sombong. Ia menutupi segala sesuatu, percaya segala sesuatu, mengharapkan segala sesuatu, sabar menanggung segala sesuatu.',
                'source' => '1 Korintus 13 : 4–7',
            ],
            'katolik_matius' => [
                'label' => 'Katolik · Matius 19 : 6',
                'title' => 'Sabda Kasih',
                'script' => '',
                'is_rtl' => false,
                'translation' => 'Demikianlah mereka bukan lagi dua, melainkan satu. Karena itu, apa yang telah dipersatukan Allah, tidak boleh diceraikan manusia.',
                'source' => 'Matius 19 : 6',
            ],
            'hindu_rgveda' => [
                'label' => 'Hindu · Rgveda X.85.42',
                'title' => 'Om Swastyastu',
                'script' => 'Ihaiva stam ma vi yaustam, visvam ayur vyasnutam. Kridantau putrair naptrbhih, modamanau sve grhe.',
                'is_rtl' => false,
                'translation' => 'Wahai pasangan suami-istri, semoga kalian tetap bersatu dan tidak pernah terpisahkan. Semoga kalian mencapai hidup penuh kebahagiaan, tinggal di rumah yang penuh kegembiraan bersama seluruh keturunanmu.',
                'source' => 'Rgveda X.85.42',
            ],
            'buddha_dhammapada' => [
                'label' => 'Buddha · Sabda Kebajikan',
                'title' => 'Namo Buddhaya',
                'script' => 'Sabbe Satta Bhavantu Sukhitatta',
                'is_rtl' => false,
                'translation' => 'Semoga semua makhluk berbahagia. Bila pasangan hidup saling menghormati, penuh cinta kasih, setia, dan saling mendukung dalam kebajikan, maka kebahagiaan dan keharmonisan akan selalu menyertai rumah tangga mereka.',
                'source' => 'Dhammapada & Sigalovada Sutta',
            ],
            'universal' => [
                'label' => 'Universal · Doa Pernikahan',
                'title' => 'Doa & Harapan',
                'script' => '',
                'is_rtl' => false,
                'translation' => 'Cinta sejati bukan hanya tentang saling memandang, melainkan melangkah bersama menuju satu tujuan dengan penuh kesabaran, rasa syukur, dan saling menjaga hingga akhir waktu.',
                'source' => 'Doa Kedua Mempelai',
            ],
            'islam_syukuran' => [
                'label' => 'Islam · Syukuran & Aqiqah (QS. Ibrahim : 7)',
                'title' => 'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ',
                'script' => 'وَإِذْ تَأَذَّنَ رَبُّكُمْ لَئِنْ شَكَرْتُمْ لَأَزِيدَنَّكُمْ',
                'is_rtl' => true,
                'translation' => 'Dan (ingatlah) tatkala Tuhanmu memaklumkan: Sesungguhnya jika kamu bersyukur, pasti Kami akan menambah (nikmat) kepadamu. Semoga buah hati dan keluarga senantiasa dilimpahi keberkahan, kesehatan, dan dijadikan anak yang shalih/shalihah.',
                'source' => 'QS. Ibrahim : 7 · Doa Tasyakuran',
            ],
        ];
    }

    public static function availableThemes(): array
    {
        return [
            'japandi' => [
                'name' => 'Japandi Arch & Warm Sun',
                'short' => 'Japandi',
                'category' => 'wedding',
                'tagline' => 'Minimalis hangat, lengkungan travertine & kertas washi',
                'badge' => 'Terfavorit',
                'preview_image' => 'img/japandi-hero.jpg',
                'swatches' => ['#F3EFE7', '#E9E2D5', '#9A5A42', '#262320'],
            ],
            'javanese' => [
                'name' => 'Royal Javanese Heritage',
                'short' => 'Javanese',
                'category' => 'wedding',
                'tagline' => 'Kraton sogan gelap, cahaya lilin & aksen emas sakral',
                'badge' => 'Adat Mewah',
                'preview_image' => 'img/javanese-hero.jpg',
                'swatches' => ['#1F1410', '#DFBA5A', '#F7EFE2', '#5C1A1B'],
            ],
            'botanical' => [
                'name' => 'Botanical Sage Garden',
                'short' => 'Botanical',
                'category' => 'wedding',
                'tagline' => 'Eucalyptus lembut, bunga putih & linen garden wedding',
                'badge' => 'Outdoor',
                'preview_image' => 'img/venue-candle.jpg',
                'swatches' => ['#F6F4EE', '#526855', '#A5B494', '#263228'],
            ],
            'bali' => [
                'name' => 'Bali Sunset & Terracotta',
                'short' => 'Bali',
                'category' => 'wedding',
                'tagline' => 'Nuansa pantai senja keemasan, pasir hangat & boho arch',
                'badge' => 'Senja Romantis',
                'preview_image' => 'img/bali-sunset.jpg',
                'swatches' => ['#F6EDE3', '#B4573A', '#E4A367', '#34211B'],
            ],
            'celestial' => [
                'name' => 'Celestial Midnight Gala',
                'short' => 'Celestial',
                'category' => 'wedding',
                'tagline' => 'Langit malam berbintang, fairy lights & dark glass',
                'badge' => 'Resepsi Malam',
                'preview_image' => 'img/celestial-hero.jpg',
                'swatches' => ['#0B132B', '#182240', '#E8CC96', '#CBD5E1'],
            ],
            'netflix' => [
                'name' => 'Cinema Stream (ala Netflix)',
                'short' => 'Netflix',
                'category' => 'wedding',
                'layout' => 'netflix',
                'tagline' => 'Layar "Siapa yang menonton?", intro sinematik, billboard & episode kisah cinta',
                'badge' => 'Kekinian',
                'preview_image' => 'img/themes/netflix-preview.jpg',
                'default_hero' => 'img/hands-sunset.jpg',
                'swatches' => ['#141414', '#E50914', '#B3B3B3', '#FFFFFF'],
            ],
            'spotify' => [
                'name' => 'Wedding Playlist (ala Spotify)',
                'short' => 'Spotify',
                'category' => 'wedding',
                'layout' => 'spotify',
                'tagline' => 'Now Playing, piringan vinyl berputar, tracklist acara & lirik kisah cinta',
                'badge' => 'Kekinian',
                'preview_image' => 'img/themes/spotify-preview.jpg',
                'default_hero' => 'img/floral-couple.jpg',
                'swatches' => ['#121212', '#1DB954', '#282828', '#FFFFFF'],
            ],
            'corporate' => [
                'name' => 'Executive Summit & Formal Gala',
                'short' => 'Resmi',
                'category' => 'official',
                'layout' => 'corporate',
                'tagline' => 'Undangan resmi korporat, seminar, pelantikan & gala dinner dengan rundown interaktif',
                'badge' => 'Baru · Resmi',
                'preview_image' => 'img/themes/corporate-hero.jpg',
                'default_hero' => 'img/themes/corporate-hero.jpg',
                'swatches' => ['#0B1221', '#C8A253', '#F8F7F4', '#1E293B'],
            ],
            'party' => [
                'name' => 'Neon Soirée & Birthday Bash',
                'short' => 'Pesta',
                'category' => 'party',
                'layout' => 'party',
                'tagline' => 'VIP party pass untuk ulang tahun, Sweet 17, anniversary & rooftop gathering modern',
                'badge' => 'Baru · Pesta',
                'preview_image' => 'img/themes/party-hero.jpg',
                'default_hero' => 'img/themes/party-hero.jpg',
                'swatches' => ['#0D0A1A', '#FF2E93', '#7C3AED', '#FFD166'],
            ],
            'syukuran' => [
                'name' => 'Serene Aqiqah & Syukuran',
                'short' => 'Syukuran',
                'category' => 'syukuran',
                'layout' => 'syukuran',
                'tagline' => 'Hangat & khidmat untuk walimatul aqiqah, khitanan, pengajian & tasyakuran keluarga',
                'badge' => 'Baru · Syukuran',
                'preview_image' => 'img/themes/syukuran-hero.jpg',
                'default_hero' => 'img/themes/syukuran-hero.jpg',
                'swatches' => ['#FBF9F5', '#2F5D50', '#C69C54', '#1F3A32'],
            ],
        ];
    }

    /**
     * Blade view that renders a given theme. Classic wedding themes share invitation.show,
     * while app-inspired and multi-event themes have dedicated bespoke layouts.
     */
    public static function viewForTheme(?string $theme): string
    {
        $layout = self::availableThemes()[$theme ?? '']['layout'] ?? 'classic';

        return match ($layout) {
            'netflix' => 'invitation.themes.netflix',
            'spotify' => 'invitation.themes.spotify',
            'corporate' => 'invitation.themes.corporate',
            'party' => 'invitation.themes.party',
            'syukuran' => 'invitation.themes.syukuran',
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

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest();
    }

    public function isPendingPayment(): bool
    {
        return $this->payment_status === 'pending';
    }

    public function isWedding(): bool
    {
        return ($this->event_type ?: 'wedding') === 'wedding';
    }

    public function eventTypeMeta(): array
    {
        $types = self::eventTypes();
        $key = $this->event_type ?: 'wedding';

        return $types[$key] ?? $types['wedding'];
    }

    /**
     * Primary display title for lists, switchers, WhatsApp templates, and DOKU invoices.
     */
    public function displayName(): string
    {
        if ($this->isWedding()) {
            $pair = trim(($this->groom_nickname ?: 'Fulan') . ' & ' . ($this->bride_nickname ?: 'Fulanah'));

            return $pair !== '&' ? $pair : ($this->title ?: 'Undangan Pernikahan');
        }

        return trim((string) ($this->title ?: $this->host_name ?: $this->groom_nickname ?: 'Undangan Digital'));
    }

    public function groomParentsLine(): string
    {
        $raw = trim((string) $this->groom_parents);
        if ($raw === '') {
            return '';
        }

        return preg_match('/^bin\b/i', $raw) ? $raw : 'bin ' . $raw;
    }

    public function brideParentsLine(): string
    {
        $raw = trim((string) $this->bride_parents);
        if ($raw === '') {
            return '';
        }

        return preg_match('/^binti\b/i', $raw) ? $raw : 'binti ' . $raw;
    }

    /**
     * Check whether a feature is unlocked for this invitation's package.
     * Promo free starter invitations (no package attached) & demos have all features enabled.
     */
    public function hasFeature(string $key): bool
    {
        if (! $this->package_id) {
            return true;
        }

        $pkg = $this->relationLoaded('package') ? $this->package : $this->package()->first();

        return $pkg ? $pkg->hasFeature($key) : true;
    }

    public function guestLimit(): ?int
    {
        if (! $this->package_id) {
            return null;
        }

        $pkg = $this->relationLoaded('package') ? $this->package : $this->package()->first();

        return $pkg?->max_guests ?: null;
    }

    public function galleryLimit(): ?int
    {
        if (! $this->package_id) {
            return null;
        }

        $pkg = $this->relationLoaded('package') ? $this->package : $this->package()->first();

        return $pkg?->max_galleries ?: null;
    }

    public function allowedThemes(): array
    {
        $all = self::availableThemes();
        if ($this->hasFeature('all_themes')) {
            return $all;
        }

        return array_intersect_key($all, array_flip(['japandi', 'botanical', 'corporate', 'party', 'syukuran']));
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

    public static function defaultWaTemplate(?string $eventType = 'wedding'): string
    {
        return match ($eventType) {
            'official' => "Dengan hormat,\n\nKepada Yth. {sapaan} {nama},\n\nKami mengundang {sapaan} untuk menghadiri acara resmi *{mempelai}*.\n\nDetail susunan acara, lokasi, dresscode & konfirmasi kehadiran (RSVP) dapat diakses melalui tautan undangan digital berikut:\n{link}\n\nAtas perhatian dan kehadirannya, kami ucapkan terima kasih.",
            'party' => "Halo {sapaan} {nama}!\n\nYou're officially invited to *{mempelai}*!\n\nCek detail acara, lineup, dresscode & konfirmasi kehadiranmu melalui VIP pass digital berikut:\n{link}\n\nSampai jumpa di lokasi dan mari rayakan bersama!",
            'syukuran' => "Assalamu'alaikum Wr. Wb.\n\nKepada Yth. {sapaan} {nama},\n\nDengan memohon rahmat dan ridho Allah SWT, kami bermaksud mengundang {sapaan} untuk menghadiri acara *{mempelai}*.\n\nDetail acara, peta lokasi & konfirmasi kehadiran dapat diakses melalui undangan digital berikut:\n{link}\n\nMerupakan suatu kehormatan dan kebahagiaan bagi kami apabila {sapaan} berkenan hadir dan memberikan doa restu.\n\nWassalamu'alaikum Wr. Wb.",
            default => "Assalamu'alaikum Wr. Wb.\n\nKepada Yth. {sapaan} {nama},\n\nDengan memohon rahmat dan ridho Allah SWT, kami bermaksud mengundang {sapaan} untuk hadir pada acara pernikahan kami, *{mempelai}*.\n\nInformasi lengkap acara & konfirmasi kehadiran dapat diakses melalui undangan digital berikut:\n{link}\n\nMerupakan suatu kehormatan dan kebahagiaan bagi kami apabila {sapaan} berkenan hadir dan memberikan doa restu.\n\nTerima kasih.\nWassalamu'alaikum Wr. Wb.",
        };
    }

    /**
     * Create a ready-to-edit invitation (wedding, official, party, or syukuran) owned by a user.
     */
    public static function createStarterForUser(User $user, array $overrides = []): self
    {
        $eventTypes = self::eventTypes();
        $eventType = trim((string) ($overrides['event_type'] ?? 'wedding'));
        if (! array_key_exists($eventType, $eventTypes)) {
            $eventType = 'wedding';
        }

        $theme = $overrides['theme'] ?? $eventTypes[$eventType]['default_theme'];
        if (! array_key_exists($theme, self::availableThemes())) {
            $theme = $eventTypes[$eventType]['default_theme'];
        }

        $isWedding = $eventType === 'wedding';
        $groomNick = trim((string) ($overrides['groom_nickname'] ?? ($isWedding ? 'Fulan' : ($overrides['host_name'] ?? 'Panitia Acara'))));
        $brideNick = trim((string) ($overrides['bride_nickname'] ?? ($isWedding ? 'Fulanah' : $eventTypes[$eventType]['short'])));
        $hostName = trim((string) ($overrides['host_name'] ?? match ($eventType) {
            'official' => 'PT Nusantara Digital Tbk',
            'party' => 'Nadia Putri',
            'syukuran' => 'Ananda Muhammad Al-Fatih',
            default => "{$groomNick} & {$brideNick}",
        }));
        $hostRole = trim((string) ($overrides['host_role'] ?? match ($eventType) {
            'official' => 'Dewan Direksi & Panitia Penyelenggara',
            'party' => 'Birthday Host · Turning 25',
            'syukuran' => 'Putra Pertama Bpk. Fulan & Ibu Fulanah',
            default => '',
        }));
        $title = trim((string) ($overrides['title'] ?? match ($eventType) {
            'official' => 'Annual Innovation Summit & Executive Gala',
            'party' => 'Nadia’s 25th Midnight Rooftop Soirée',
            'syukuran' => 'Walimatul Aqiqah & Tasyakuran',
            default => 'Undangan Pernikahan',
        }));
        $subtitle = trim((string) ($overrides['event_subtitle'] ?? match ($eventType) {
            'official' => 'Keynote Forum, Networking & Appreciation Gala Dinner',
            'party' => 'Music, Good Vibes, Sparkling Toast & Unforgettable Night',
            'syukuran' => 'Ungkapan Rasa Syukur & Doa Bersama Keluarga',
            default => 'The Wedding Celebration',
        }));

        $heroByTheme = [
            'japandi' => 'img/japandi-hero.jpg',
            'javanese' => 'img/javanese-hero.jpg',
            'botanical' => 'img/venue-candle.jpg',
            'bali' => 'img/bali-sunset.jpg',
            'celestial' => 'img/celestial-hero.jpg',
            'netflix' => 'img/hands-sunset.jpg',
            'spotify' => 'img/floral-couple.jpg',
            'corporate' => 'img/themes/corporate-hero.jpg',
            'party' => 'img/themes/party-hero.jpg',
            'syukuran' => 'img/themes/syukuran-hero.jpg',
        ];

        $infoByTheme = [
            'japandi' => 'img/rings-bouquet.jpg',
            'javanese' => 'img/venue-candle.jpg',
            'botanical' => 'img/rings-bouquet.jpg',
            'bali' => 'img/anniversary.jpg',
            'celestial' => 'img/celestial-hero.jpg',
            'netflix' => 'img/venue-candle.jpg',
            'spotify' => 'img/rings-bouquet.jpg',
            'corporate' => 'img/themes/corporate-hero.jpg',
            'party' => 'img/themes/party-hero.jpg',
            'syukuran' => 'img/themes/syukuran-hero.jpg',
        ];

        $requestedSlug = trim((string) ($overrides['slug'] ?? ''));
        $baseSlug = $requestedSlug !== ''
            ? Str::slug($requestedSlug)
            : Str::slug($isWedding ? ($groomNick . '-' . $brideNick) : $title);
        if ($baseSlug === '') {
            $baseSlug = 'undangan';
        }

        $slug = $baseSlug;
        while (self::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . Str::lower(Str::random(4));
        }

        $eventDate = ! empty($overrides['event_date'])
            ? \Carbon\Carbon::parse($overrides['event_date'])
            : now()->addMonths(2)->setTime($eventType === 'party' ? 19 : 9, 0);

        $paletteKey = match ($eventType) {
            'official' => 'corporate_formal',
            'party' => 'neon_soiree',
            'syukuran' => 'botanical_sage',
            default => 'earth_tone',
        };
        $palette = self::dresscodePalettes()[$paletteKey];

        $spiritualKey = $eventType === 'syukuran' ? 'islam_syukuran' : 'islam_arrum';
        $spiritual = self::spiritualPresets()[$spiritualKey];

        $agenda = match ($eventType) {
            'official' => [
                ['time' => '17.30 – 18.30 WIB', 'title' => 'Registrasi & Welcome Cocktail', 'speaker' => 'Ballroom Foyer · Lobby VIP', 'note' => 'Penukaran kartu akses & sesi foto media'],
                ['time' => '18.30 – 19.30 WIB', 'title' => 'Opening Keynote & Annual Outlook', 'speaker' => 'Direktur Utama · Main Stage', 'note' => 'Paparan visi strategis dan peluncuran program baru'],
                ['time' => '19.30 – 21.00 WIB', 'title' => 'Executive Gala Dinner & Awarding Night', 'speaker' => 'Grand Ballroom', 'note' => 'Jamuan makan malam resmi & penghargaan mitra terbaik'],
                ['time' => '21.00 – 22.00 WIB', 'title' => 'Networking Lounge & Closing', 'speaker' => 'Sky Lounge', 'note' => 'Sesi ramah tamah & pertukaran cendera mata'],
            ],
            'party' => [
                ['time' => '19.00 – 19.45 WIB', 'title' => 'Red Carpet Check-In & Welcome Drink', 'speaker' => 'Rooftop Deck', 'note' => 'Foto 360° photobooth & signature mocktail'],
                ['time' => '19.45 – 20.45 WIB', 'title' => 'Birthday Toast, Cake Cutting & Acoustic Live', 'speaker' => 'Main Lounge', 'note' => 'Momen spesial, tiup lilin & ucapan sahabat'],
                ['time' => '20.45 – 22.30 WIB', 'title' => 'DJ Set, Games & Best Dress Award', 'speaker' => 'Neon Stage', 'note' => 'Hadiah menarik untuk kostum terbaik malam ini'],
                ['time' => '22.30 – Selesai', 'title' => 'After-Hours Chill & Midnight Snack', 'speaker' => 'Sky Bar', 'note' => 'Santai bersama menikmati pemandangan lampu kota'],
            ],
            'syukuran' => [
                ['time' => '09.00 – 09.30 WIB', 'title' => 'Penyambutan Tamu & Pembukaan', 'speaker' => 'Kediaman Keluarga', 'note' => 'Pembacaan basmalah & sambutan tuan rumah'],
                ['time' => '09.30 – 10.30 WIB', 'title' => 'Pembacaan Maulid, Tausiyah & Doa Bersama', 'speaker' => 'Ustadz Pembimbing', 'note' => 'Prosesi pemotongan rambut (tahallul) & doa keberkahan'],
                ['time' => '10.30 – 12.30 WIB', 'title' => 'Ramah Tamah & Santap Siang Bersama', 'speaker' => 'Pendopo Keluarga', 'note' => 'Hidangan aqiqah & pembagian bingkisan syukuran'],
            ],
            default => [],
        };

        $openingQuote = match ($eventType) {
            'official' => 'Dengan penuh rasa hormat, kami mengundang Bapak/Ibu pimpinan beserta delegasi untuk menghadiri acara resmi dan malam apresiasi yang kami selenggarakan.',
            'party' => 'Malam spesial tidak akan lengkap tanpa kehadiran orang-orang terdekat! Mari merayakan bersama dengan musik, tawa, dan kenangan terbaik tahun ini.',
            'syukuran' => 'Dengan memohon rahmat dan ridho Allah SWT, kami mengundang Bapak/Ibu/Saudara/i untuk hadir dalam acara tasyakuran & doa bersama keluarga kami.',
            default => 'Oleh karena itu, dengan segala hormat, kami bermaksud mengundang Bapak/Ibu/Saudara/i untuk hadir dan memberikan doa restu pada acara pernikahan kami.',
        };

        $session1Title = match ($eventType) {
            'official' => 'Sesi Utama & Keynote',
            'party' => 'Opening & Dinner Toast',
            'syukuran' => 'Pengajian & Doa Aqiqah',
            default => 'Akad Nikah',
        };
        $session1Time = match ($eventType) {
            'official' => '17.30 – 19.30 WIB',
            'party' => '19.00 – 20.45 WIB',
            'syukuran' => '09.00 – 10.30 WIB',
            default => '08.00 – 10.00 WIB',
        };
        $session2Title = match ($eventType) {
            'official' => 'Gala Dinner & Networking',
            'party' => 'Live DJ & After Party',
            'syukuran' => 'Ramah Tamah & Santap Siang',
            default => 'Resepsi',
        };
        $session2Time = match ($eventType) {
            'official' => '19.30 – 22.00 WIB',
            'party' => '20.45 – 23.30 WIB',
            'syukuran' => '10.30 – 12.30 WIB',
            default => '11.00 – 15.00 WIB',
        };
        $venueAddress = match ($eventType) {
            'official' => 'The Ritz-Carlton Grand Ballroom, Kawasan Mega Kuningan, Jakarta Selatan',
            'party' => 'Skyloft Rooftop Lounge Lt. 28, Jl. Jenderal Sudirman Kav. 52, Jakarta',
            'syukuran' => 'Kediaman Keluarga Bpk. Fulan, Jl. Melati Asri No. 18, Kemang, Jakarta Selatan',
            default => 'Glass House Botanical Hall, Jl. Pajajaran No. 88, Bogor / Jakarta',
        };

        $invitation = self::create([
            'user_id' => $user->id,
            'event_type' => $eventType,
            'slug' => $slug,
            'theme' => $theme,
            'title' => $title,
            'event_subtitle' => $subtitle,
            'host_name' => $hostName,
            'host_role' => $hostRole,
            'event_agenda' => $agenda,
            'hero_photo' => $heroByTheme[$theme] ?? 'img/japandi-hero.jpg',
            'music_path' => 'audio/safe and sound.mp3',
            'opening_quote' => $openingQuote,
            'spiritual_enabled' => in_array($eventType, ['wedding', 'syukuran'], true),
            'spiritual_title' => $spiritual['title'],
            'spiritual_script' => $spiritual['script'],
            'spiritual_is_rtl' => (bool) $spiritual['is_rtl'],
            'spiritual_translation' => $spiritual['translation'],
            'spiritual_source' => $spiritual['source'],
            'event_date' => $eventDate,
            'event_city' => $overrides['event_city'] ?? 'Jakarta, Indonesia',
            'groom_nickname' => $groomNick,
            'groom_full_name' => $overrides['groom_full_name'] ?? ($isWedding ? $groomNick : $hostName),
            'groom_bio' => $isWedding
                ? 'Putra pertama yang penuh ketulusan dan harapan menapaki babak baru bersama.'
                : $subtitle,
            'groom_parents' => $overrides['groom_parents'] ?? 'Bpk. Fulan & Ibu Fulanah',
            'groom_photo' => 'img/profile.jpg',
            'bride_nickname' => $brideNick,
            'bride_full_name' => $overrides['bride_full_name'] ?? $brideNick,
            'bride_bio' => 'Putri tercinta yang melangkah hangat bersama menuju hari bahagia.',
            'bride_parents' => $overrides['bride_parents'] ?? 'Bpk. Fulan & Ibu Fulanah',
            'bride_photo' => 'img/profile (1).jpeg',
            'akad_title' => $session1Title,
            'akad_date' => $eventDate->translatedFormat('l, d F Y'),
            'akad_time' => $session1Time,
            'akad_note' => $isWedding
                ? 'Saat prosesi akad nikah berlangsung, hadirin diharapkan menjaga kekhidmatan acara.'
                : 'Mohon hadir 15 menit sebelum acara dimulai untuk kelancaran registrasi.',
            'resepsi_title' => $session2Title,
            'resepsi_date' => $eventDate->translatedFormat('l, d F Y'),
            'resepsi_time' => $session2Time,
            'resepsi_note' => 'Merupakan kehormatan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir.',
            'venue_address' => $venueAddress,
            'maps_url' => 'https://maps.app.goo.gl/DQMUKZZAC42QeweW7',
            'maps_embed_url' => 'https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d15853.456677345708!2d106.8067991!3d-6.6015853!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69c5c5287d2ae7%3A0x9edb391e7c74be19!2sBotani%20Square%20Mall%20Bogor!5e0!3m2!1sen!2sid!4v1701796115168!5m2!1sen!2sid',
            'info_bg_photo' => $infoByTheme[$theme] ?? 'img/rings-bouquet.jpg',
            'dresscode_enabled' => true,
            'dresscode_title' => $palette['title'],
            'dresscode_note' => $palette['note'],
            'dresscode_colors' => $palette['colors'],
            'dresscode_photos' => self::defaultDresscodePhotos(),
            'video_title' => match ($eventType) {
                'official' => 'Event Teaser & Annual Recap',
                'party' => 'Party Throwback & Teaser',
                'syukuran' => 'Momen Hangat Keluarga',
                default => 'Our Moments in Motion',
            },
            'video_youtube_id' => 'ysz5S6PUM-U',
            'video_poster_photo' => $heroByTheme[$theme] ?? 'img/hands-sunset.jpg',
            'video_caption' => match ($eventType) {
                'official' => 'Cuplikan perjalanan dan pencapaian bersama sepanjang tahun menuju malam puncak acara.',
                'party' => 'Kilas balik momen seru bersama sahabat sebelum kita merayakan malam ini.',
                'syukuran' => 'Untaian momen penuh syukur dan kebahagiaan keluarga kecil kami.',
                default => 'Potongan singkat cerita hangat kami yang terekam dalam bingkai pre-wedding film.',
            },
            'wa_message_template' => self::defaultWaTemplate($eventType),
            'package_id' => $overrides['package_id'] ?? null,
            'is_published' => array_key_exists('is_published', $overrides) ? (bool) $overrides['is_published'] : true,
            'payment_status' => $overrides['payment_status'] ?? 'free',
            'paid_at' => $overrides['paid_at'] ?? null,
            'is_private' => (bool) ($overrides['is_private'] ?? false),
        ]);

        $stories = match ($eventType) {
            'official' => [
                ['Visi & Kolaborasi', 'Q1 · Transformasi', 'Menyatukan para pemimpin industri, mitra strategis, dan inovator dalam satu forum eksklusif.', 'img/themes/corporate-hero.jpg', 1],
                ['Apresiasi Mitra', 'Q3 · Pencapaian', 'Merayakan pencapaian luar biasa dan memberikan penghargaan kepada para kontributor terbaik.', 'img/celestial-hero.jpg', 2],
                ['Malam Puncak Gala', $eventDate->format('Y'), 'Sesi keynote utama dilanjutkan dengan jamuan makan malam resmi serta networking lounge.', 'img/venue-candle.jpg', 3],
            ],
            'party' => [
                ['Chapter Baru', 'Turning 25', 'Setahun penuh petualangan, tawa, dan pencapaian baru yang layak dirayakan bersama sahabat terdekat.', 'img/themes/party-hero.jpg', 1],
                ['Rooftop Vibes', 'Live DJ & Toast', 'Suasana rooftop malam dengan sparkling drinks, lighting neon estetik, dan playlist spesial.', 'img/celestial-hero.jpg', 2],
                ['Dress to Impress', 'Best Outfit Prize', 'Kenakan outfit cocktail terbaikmu dan menangkan hadiah kejutan di puncak acara!', 'img/venue-candle.jpg', 3],
            ],
            'syukuran' => [
                ['Kelahiran Buah Hati', 'Anugerah Terindah', 'Alhamdulillah telah lahir dengan sehat putra kami tercinta yang membawa kebahagiaan tak terhingga bagi keluarga.', 'img/themes/syukuran-hero.jpg', 1],
                ['Makna Nama', 'Doa & Harapan', 'Nama yang kami sematkan menjadi untaian doa agar kelak tumbuh menjadi anak yang shalih, cerdas, dan berbakti.', 'img/japandi-hero.jpg', 2],
                ['Walimatul Aqiqah', $eventDate->format('Y'), 'Sebagai wujud rasa syukur kepada Allah SWT, kami mengundang keluarga & handai taulan untuk hadir dan mendoakan.', 'img/venue-candle.jpg', 3],
            ],
            default => [
                ['Pertama Bertemu', '1 Juni 2023', 'Berawal dari pertemuan sederhana yang tak terduga. Obrolan singkat yang terasa begitu hangat perlahan membuat kami menyadari ada rasa nyaman yang berbeda.', $heroByTheme[$theme] ?? 'img/japandi-hero.jpg', 1],
                ['Mulai Serius', '1 Juli 2023', 'Seiring waktu berjalan, kami saling mengenal lebih dalam—berbagi mimpi, belajar saling mengerti, hingga mantap menyatukan visi untuk melangkah bersama.', 'img/bali-sunset.jpg', 2],
                ['Lamaran', '1 Oktober 2023', 'Di hadapan kedua keluarga besar dengan penuh rasa syukur dan haru, kami mengikat janji suci sebagai langkah awal menuju bahtera rumah tangga.', 'img/rings-bouquet.jpg', 3],
                ['Menuju Hari H', $eventDate->format('Y'), 'Kini tibalah hari yang kami nantikan. Dengan penuh kebahagiaan, kami mengundang Bapak/Ibu/Saudara/i untuk menjadi saksi awal perjalanan selamanya kami.', 'img/hands-sunset.jpg', 4],
            ],
        };

        foreach ($stories as [$stTitle, $date, $body, $photo, $order]) {
            $invitation->stories()->create([
                'title' => $stTitle,
                'event_date' => $date,
                'body' => $body,
                'photo_path' => $photo,
                'sort_order' => $order,
            ]);
        }

        $galleries = match ($eventType) {
            'official' => [
                ['img/themes/corporate-hero.jpg', 'Grand Ballroom Stage', 1],
                ['img/celestial-hero.jpg', 'Gala Dinner Ambience', 2],
                ['img/venue-candle.jpg', 'VIP Banquet Setup', 3],
                ['img/scenery-twilight.jpg', 'Evening Arrival', 4],
            ],
            'party' => [
                ['img/themes/party-hero.jpg', 'Rooftop Neon Lounge', 1],
                ['img/celestial-hero.jpg', 'Starlight Deck', 2],
                ['img/venue-candle.jpg', 'Cocktail Table', 3],
                ['img/bali-sunset.jpg', 'Sunset Pre-Drinks', 4],
            ],
            'syukuran' => [
                ['img/themes/syukuran-hero.jpg', 'Ruang Tasyakuran', 1],
                ['img/japandi-hero.jpg', 'Dekorasi Hangat', 2],
                ['img/venue-candle.jpg', 'Suasana Khidmat', 3],
                ['img/rings-bouquet.jpg', 'Rangkaian Bunga Putih', 4],
            ],
            default => [
                [$heroByTheme[$theme] ?? 'img/japandi-hero.jpg', 'Warm Sun Arch', 1],
                ['img/rings-bouquet.jpg', 'Buket & Cincin', 2],
                ['img/bali-sunset.jpg', 'Golden Hour', 3],
                ['img/hands-sunset.jpg', 'Melangkah Bersama', 4],
                ['img/venue-candle.jpg', 'Intimate Evening', 5],
                ['img/floral-couple.jpg', 'Taman Sore', 6],
            ],
        };

        foreach ($galleries as [$photo, $caption, $order]) {
            $invitation->galleries()->create([
                'photo_path' => $photo,
                'caption' => $caption,
                'sort_order' => $order,
            ]);
        }

        if ($eventType !== 'official') {
            $invitation->gifts()->createMany([
                ['bank_name' => 'BCA', 'account_number' => '1234567890', 'account_holder' => strtoupper($isWedding ? ($overrides['groom_full_name'] ?? $groomNick) : $hostName)],
                ['bank_name' => 'MANDIRI', 'account_number' => '9876543210', 'account_holder' => strtoupper($isWedding ? ($overrides['bride_full_name'] ?? $brideNick) : 'KELUARGA ' . $groomNick)],
                ['bank_name' => 'SAWERIA / QRIS', 'account_number' => null, 'account_holder' => 'Scan QR untuk tanda kasih digital', 'qr_image_path' => 'img/saweria.png'],
            ]);
        }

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

        $category = $themes[$theme]['category'] ?? 'wedding';

        $heroByTheme = [
            'japandi' => 'img/japandi-hero.jpg',
            'javanese' => 'img/javanese-hero.jpg',
            'botanical' => 'img/venue-candle.jpg',
            'bali' => 'img/bali-sunset.jpg',
            'celestial' => 'img/celestial-hero.jpg',
            'netflix' => 'img/hands-sunset.jpg',
            'spotify' => 'img/floral-couple.jpg',
            'corporate' => 'img/themes/corporate-hero.jpg',
            'party' => 'img/themes/party-hero.jpg',
            'syukuran' => 'img/themes/syukuran-hero.jpg',
        ];

        $infoByTheme = [
            'japandi' => 'img/rings-bouquet.jpg',
            'javanese' => 'img/venue-candle.jpg',
            'botanical' => 'img/rings-bouquet.jpg',
            'bali' => 'img/anniversary.jpg',
            'celestial' => 'img/celestial-hero.jpg',
            'netflix' => 'img/venue-candle.jpg',
            'spotify' => 'img/rings-bouquet.jpg',
            'corporate' => 'img/themes/corporate-hero.jpg',
            'party' => 'img/themes/party-hero.jpg',
            'syukuran' => 'img/themes/syukuran-hero.jpg',
        ];

        if ($category === 'official') {
            $palette = self::dresscodePalettes()['corporate_formal'];
            $demo = (new self())->forceFill([
                'slug' => 'demo-' . $theme,
                'event_type' => 'official',
                'theme' => $theme,
                'title' => 'Annual Innovation Summit & Executive Gala 2026',
                'event_subtitle' => 'Keynote Forum, Strategic Collaboration & Appreciation Night',
                'host_name' => 'PT Nusantara Digital Tbk',
                'host_role' => 'Dewan Direksi & Panitia Penyelenggara',
                'event_agenda' => [
                    ['time' => '17.30 – 18.30 WIB', 'title' => 'VIP Registration & Welcome Lounge', 'speaker' => 'Grand Foyer', 'note' => 'Verifikasi QR undangan, penerimaan lanyard & coffee reception'],
                    ['time' => '18.30 – 19.30 WIB', 'title' => 'Opening Keynote: Indonesia Digital Horizon 2030', 'speaker' => 'Ir. Fulan Santoso, MBA (Direktur Utama)', 'note' => 'Paparan strategi transformasi & peluncuran inisiatif kolaborasi'],
                    ['time' => '19.30 – 21.00 WIB', 'title' => 'Executive Gala Dinner & Partner Awards', 'speaker' => 'Grand Ballroom', 'note' => 'Jamuan makan malam fine dining & penyerahan penghargaan mitra'],
                    ['time' => '21.00 – 22.00 WIB', 'title' => 'Executive Networking & Closing', 'speaker' => 'Sky Lounge', 'note' => 'Ramah tamah pimpinan lintas industri & sesi foto bersama'],
                ],
                'hero_photo' => $heroByTheme[$theme],
                'music_path' => 'audio/safe and sound.mp3',
                'opening_quote' => 'Dengan hormat, kami mengundang Bapak/Ibu pimpinan instansi serta mitra strategis untuk menghadiri malam puncak Annual Innovation Summit & Executive Gala 2026 sebagai wujud apresiasi atas sinergi dan kontribusi sepanjang tahun.',
                'spiritual_enabled' => false,
                'event_date' => now()->addDays(28)->setTime(17, 30),
                'event_city' => 'Jakarta Selatan, Indonesia',
                'groom_nickname' => 'Nusantara',
                'groom_full_name' => 'PT Nusantara Digital Tbk',
                'groom_bio' => 'Forum tahunan bergengsi yang mempertemukan 300+ eksekutif, pemimpin teknologi, dan mitra strategis nasional.',
                'groom_parents' => 'Divisi Corporate Relations',
                'groom_photo' => 'img/themes/corporate-hero.jpg',
                'bride_nickname' => 'Summit',
                'bride_full_name' => 'Executive Gala 2026',
                'bride_bio' => 'Malam penghargaan & gala dinner eksklusif.',
                'bride_parents' => 'Panitia Penyelenggara',
                'bride_photo' => 'img/celestial-hero.jpg',
                'akad_title' => 'Keynote Forum & Opening',
                'akad_date' => 'Kamis, 19 November 2026',
                'akad_time' => '17.30 – 19.30 WIB',
                'akad_note' => 'Dimohon membawa undangan digital ini untuk proses registrasi cepat di meja VIP.',
                'resepsi_title' => 'Executive Gala Dinner',
                'resepsi_date' => 'Kamis, 19 November 2026',
                'resepsi_time' => '19.30 – 22.00 WIB',
                'resepsi_note' => 'Jamuan makan malam resmi diiringi chamber orchestra & sesi networking.',
                'venue_address' => 'The Ritz-Carlton Grand Ballroom, Jl. DR. Ide Anak Agung Gde Agung, Mega Kuningan, Jakarta',
                'maps_url' => 'https://maps.app.goo.gl/DQMUKZZAC42QeweW7',
                'maps_embed_url' => 'https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d15853.456677345708!2d106.8067991!3d-6.6015853!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69c5c5287d2ae7%3A0x9edb391e7c74be19!2sBotani%20Square%20Mall%20Bogor!5e0!3m2!1sen!2sid!4v1701796115168!5m2!1sen!2sid',
                'info_bg_photo' => $infoByTheme[$theme],
                'dresscode_enabled' => true,
                'dresscode_title' => $palette['title'],
                'dresscode_note' => $palette['note'],
                'dresscode_colors' => $palette['colors'],
                'dresscode_photos' => self::defaultDresscodePhotos(),
                'video_title' => 'Summit Highlight & Teaser 2026',
                'video_youtube_id' => 'ysz5S6PUM-U',
                'video_poster_photo' => 'img/themes/corporate-hero.jpg',
                'video_caption' => 'Kilas balik kesuksesan penyelenggaraan tahun lalu dan pratinjau agenda utama tahun ini.',
                'is_published' => true,
            ]);

            $demo->setRelation('stories', collect([
                (new InvitationStory())->forceFill(['title' => 'Keynote Speakers', 'event_date' => '3 Pemimpin Industri', 'body' => 'Menghadirkan jajaran direksi, pakar transformasi digital, dan ekonom nasional membahas outlook 2030.', 'photo_path' => 'img/themes/corporate-hero.jpg']),
                (new InvitationStory())->forceFill(['title' => 'Partner Appreciation', 'event_date' => '12 Kategori Penghargaan', 'body' => 'Penganugerahan prestasi kepada mitra strategis dengan kontribusi inovasi dan pertumbuhan terbaik.', 'photo_path' => 'img/celestial-hero.jpg']),
                (new InvitationStory())->forceFill(['title' => 'Executive Networking', 'event_date' => '300+ Undangan VIP', 'body' => 'Ruang kolaborasi eksklusif bagi para pengambil keputusan dari berbagai sektor bisnis.', 'photo_path' => 'img/venue-candle.jpg']),
            ]));
            $demo->setRelation('galleries', collect([
                (new InvitationGallery())->forceFill(['photo_path' => 'img/themes/corporate-hero.jpg', 'caption' => 'Main Ballroom Stage']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/celestial-hero.jpg', 'caption' => 'Evening Gala Lights']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/venue-candle.jpg', 'caption' => 'Fine Dining Setup']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/scenery-twilight.jpg', 'caption' => 'Twilight Reception']),
            ]));
            $demo->setRelation('gifts', collect());
            $demo->setRelation('rsvps', collect([
                (new Rsvp())->forceFill(['guest_name' => 'Dr. Hendra Wijaya (PT Karya Mandiri)', 'guest_count' => 2, 'attendance' => 'hadir', 'message' => 'Terima kasih atas undangannya. Kami konfirmasi hadir tepat waktu bersama Direktur Operasional.']),
                (new Rsvp())->forceFill(['guest_name' => 'Sinta Pratama (Bank Nusantara)', 'guest_count' => 1, 'attendance' => 'hadir', 'message' => 'Suatu kehormatan dapat berpartisipasi pada malam puncak Annual Innovation Summit 2026.']),
                (new Rsvp())->forceFill(['guest_name' => 'Bambang Kusumo (Asosiasi Teknologi)', 'guest_count' => 2, 'attendance' => 'hadir', 'message' => 'Sukses selalu untuk penyelenggaraan acara. Sampai jumpa di Grand Ballroom!']),
            ]));

            return $demo;
        }

        if ($category === 'party') {
            $palette = self::dresscodePalettes()['neon_soiree'];
            $demo = (new self())->forceFill([
                'slug' => 'demo-' . $theme,
                'event_type' => 'party',
                'theme' => $theme,
                'title' => 'Nadia’s 25th Midnight Rooftop Soirée',
                'event_subtitle' => 'Sparkling Night · Live DJ · Best Outfit Awards',
                'host_name' => 'Nadia Putri',
                'host_role' => 'Birthday Celebrant · Turning 25',
                'event_agenda' => [
                    ['time' => '19.00 – 19.45 WIB', 'title' => 'VIP Check-In & 360° Photobooth', 'speaker' => 'Skyloft Entrance', 'note' => 'Dapatkan welcome mocktail & neon wristband di pintu masuk'],
                    ['time' => '19.45 – 20.45 WIB', 'title' => 'Birthday Toast, Cake Cutting & Acoustic Band', 'speaker' => 'Main Terrace', 'note' => 'Make a wish bersama sahabat & jamuan dinner buffet'],
                    ['time' => '20.45 – 22.30 WIB', 'title' => 'Live DJ Set & Best Outfit Competition', 'speaker' => 'Neon Deck', 'note' => 'Tunjukkan gaya terbaikmu dan menangkan hadiah kejutan'],
                    ['time' => '22.30 – Late', 'title' => 'Starlight Chill & Midnight Treats', 'speaker' => 'Sky Bar', 'note' => 'Santai menikmati city lights & foto polaroid bareng'],
                ],
                'hero_photo' => $heroByTheme[$theme],
                'music_path' => 'audio/safe and sound.mp3',
                'opening_quote' => 'Quarter-life unlocked! Tidak ada cara terbaik merayakan usia ke-25 selain berkumpul bersama orang-orang tersayang di bawah gemerlap lampu kota. Bring your best energy & let’s make tonight unforgettable!',
                'spiritual_enabled' => false,
                'event_date' => now()->addDays(18)->setTime(19, 0),
                'event_city' => 'SCBD, Jakarta',
                'groom_nickname' => 'Nadia',
                'groom_full_name' => 'Nadia Putri',
                'groom_bio' => 'Cheers to 25 years of laughter, late-night stories, and unforgettable memories with my favorite people!',
                'groom_parents' => 'Hosted by Nadia & Besties',
                'groom_photo' => 'img/profile (1).jpeg',
                'bride_nickname' => '25th',
                'bride_full_name' => 'Midnight Soirée',
                'bride_bio' => 'Rooftop Party',
                'bride_parents' => 'SCBD Rooftop',
                'bride_photo' => 'img/themes/party-hero.jpg',
                'akad_title' => 'Cocktail & Birthday Toast',
                'akad_date' => 'Sabtu, 28 November 2026',
                'akad_time' => '19.00 – 20.45 WIB',
                'akad_note' => 'Tunjukkan VIP pass ini di resepsionis lift lantai 28 untuk akses langsung ke rooftop.',
                'resepsi_title' => 'DJ Night & Rooftop Party',
                'resepsi_date' => 'Sabtu, 28 November 2026',
                'resepsi_time' => '20.45 – Selesai',
                'resepsi_note' => 'Ada photobooth gratis, doorprize, dan penghargaan Best Dress of The Night!',
                'venue_address' => 'Skyloft Rooftop Lounge Lt. 28, District 8 SCBD, Jl. Jenderal Sudirman Kav. 52, Jakarta',
                'maps_url' => 'https://maps.app.goo.gl/DQMUKZZAC42QeweW7',
                'maps_embed_url' => 'https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d15853.456677345708!2d106.8067991!3d-6.6015853!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69c5c5287d2ae7%3A0x9edb391e7c74be19!2sBotani%20Square%20Mall%20Bogor!5e0!3m2!1sen!2sid!4v1701796115168!5m2!1sen!2sid',
                'info_bg_photo' => $infoByTheme[$theme],
                'dresscode_enabled' => true,
                'dresscode_title' => $palette['title'],
                'dresscode_note' => $palette['note'],
                'dresscode_colors' => $palette['colors'],
                'dresscode_photos' => self::defaultDresscodePhotos(),
                'video_title' => '25 Years Highlight Reel',
                'video_youtube_id' => 'ysz5S6PUM-U',
                'video_poster_photo' => 'img/themes/party-hero.jpg',
                'video_caption' => 'Cuplikan momen seru perjalanan setahun terakhir bersama sahabat dan keluarga.',
                'is_published' => true,
            ]);

            $demo->setRelation('stories', collect([
                (new InvitationStory())->forceFill(['title' => '360° Neon Photobooth', 'event_date' => 'Unlimited Prints', 'body' => 'Abadikan OOTD terbaikmu dengan kamera 360° & cetak foto instan sebagai suvenir malam ini.', 'photo_path' => 'img/themes/party-hero.jpg']),
                (new InvitationStory())->forceFill(['title' => 'Signature Drinks & Tapas', 'event_date' => 'Free Flow Bar', 'body' => 'Nikmati pilihan mocktail spesial, dessert bar, dan hidangan rooftop pilihan chef.', 'photo_path' => 'img/venue-candle.jpg']),
                (new InvitationStory())->forceFill(['title' => 'Best Outfit Prize', 'event_date' => 'Special Giveaway', 'body' => 'Tampil standout dengan dresscode Midnight & Neon Glam untuk kesempatan membawa pulang hadiah utama!', 'photo_path' => 'img/celestial-hero.jpg']),
            ]));
            $demo->setRelation('galleries', collect([
                (new InvitationGallery())->forceFill(['photo_path' => 'img/themes/party-hero.jpg', 'caption' => 'Rooftop Soirée']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/celestial-hero.jpg', 'caption' => 'Midnight Glow']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/bali-sunset.jpg', 'caption' => 'Golden Hour Vibe']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/venue-candle.jpg', 'caption' => 'Table Toast']),
            ]));
            $demo->setRelation('gifts', collect([
                (new InvitationGift())->forceFill(['bank_name' => 'BCA · BIRTHDAY WISHLIST', 'account_number' => '1234567890', 'account_holder' => 'NADIA PUTRI']),
                (new InvitationGift())->forceFill(['bank_name' => 'QRIS DIGITAL GIFT', 'account_number' => null, 'account_holder' => 'Scan QR untuk kado digital', 'qr_image_path' => 'img/saweria.png']),
            ]));
            $demo->setRelation('rsvps', collect([
                (new Rsvp())->forceFill(['guest_name' => 'Kevin & Clara', 'guest_count' => 2, 'attendance' => 'hadir', 'message' => 'Happy early 25th Nad!! Pasti datang, udah siapin outfit neon paling kece!']),
                (new Rsvp())->forceFill(['guest_name' => 'Rania', 'guest_count' => 1, 'attendance' => 'hadir', 'message' => 'Can’t wait to celebrate with you! Wishing you the happiest chapter ahead!']),
                (new Rsvp())->forceFill(['guest_name' => 'Dimas Pratama', 'guest_count' => 1, 'attendance' => 'hadir', 'message' => 'See you on the rooftop! Siap jadi juara Best Dress haha.']),
            ]));

            return $demo;
        }

        if ($category === 'syukuran') {
            $palette = self::dresscodePalettes()['botanical_sage'];
            $spiritual = self::spiritualPresets()['islam_syukuran'];
            $demo = (new self())->forceFill([
                'slug' => 'demo-' . $theme,
                'event_type' => 'syukuran',
                'theme' => $theme,
                'title' => 'Walimatul Aqiqah & Tasyakuran',
                'event_subtitle' => 'Ungkapan Rasa Syukur atas Kelahiran Putra Pertama Kami',
                'host_name' => 'Muhammad Al-Fatih',
                'host_role' => 'Putra Pertama dari Bpk. Fulan & Ibu Fulanah',
                'event_agenda' => [
                    ['time' => '09.00 – 09.30 WIB', 'title' => 'Penyambutan Tamu & Pembukaan', 'speaker' => 'Keluarga Besar Bpk. Fulan', 'note' => 'Pembacaan basmalah & sambutan hangat tuan rumah'],
                    ['time' => '09.30 – 10.30 WIB', 'title' => 'Pembacaan Maulid, Tahallul & Doa Aqiqah', 'speaker' => 'Ustadz Ahmad Fauzi, Lc.', 'note' => 'Prosesi pemotongan rambut & doa keberkahan bagi buah hati'],
                    ['time' => '10.30 – 12.30 WIB', 'title' => 'Ramah Tamah & Santap Siang Bersama', 'speaker' => 'Pendopo Keluarga', 'note' => 'Menikmati hidangan tasyakuran & silaturahmi keluarga'],
                ],
                'hero_photo' => $heroByTheme[$theme],
                'music_path' => 'audio/safe and sound.mp3',
                'opening_quote' => 'Alhamdulillah, segala puji bagi Allah SWT yang telah menganugerahkan buah hati tercinta di tengah keluarga kami. Dengan penuh rasa syukur, kami mengundang Bapak/Ibu/Saudara/i untuk hadir dalam acara Walimatul Aqiqah & Doa Bersama.',
                'spiritual_enabled' => true,
                'spiritual_title' => $spiritual['title'],
                'spiritual_script' => $spiritual['script'],
                'spiritual_is_rtl' => true,
                'spiritual_translation' => $spiritual['translation'],
                'spiritual_source' => $spiritual['source'],
                'event_date' => now()->addDays(21)->setTime(9, 0),
                'event_city' => 'Jakarta Selatan, Indonesia',
                'groom_nickname' => 'Al-Fatih',
                'groom_full_name' => 'Muhammad Al-Fatih',
                'groom_bio' => 'Lahir dengan sehat pada 12 Oktober 2026 di Jakarta. Semoga tumbuh menjadi anak yang shalih, berakhlak mulia, cerdas, dan membawa keberkahan bagi keluarga serta sesama.',
                'groom_parents' => 'Bpk. Fulan & Ibu Fulanah',
                'groom_photo' => 'img/themes/syukuran-hero.jpg',
                'bride_nickname' => 'Keluarga',
                'bride_full_name' => 'Keluarga Bpk. Fulan & Ibu Fulanah',
                'bride_bio' => 'Tuan Rumah Tasyakuran',
                'bride_parents' => 'Bpk. Fulan & Ibu Fulanah',
                'bride_photo' => 'img/japandi-hero.jpg',
                'akad_title' => 'Pengajian & Doa Aqiqah',
                'akad_date' => 'Minggu, 22 November 2026',
                'akad_time' => '09.00 – 10.30 WIB',
                'akad_note' => 'Pembacaan shalawat, tausiyah singkat, prosesi tahallul, dan doa bersama.',
                'resepsi_title' => 'Ramah Tamah & Santap Siang',
                'resepsi_date' => 'Minggu, 22 November 2026',
                'resepsi_time' => '10.30 – 12.30 WIB',
                'resepsi_note' => 'Merupakan kebahagiaan bagi kami apabila Bapak/Ibu berkenan hadir dan bersilaturahmi.',
                'venue_address' => 'Kediaman Keluarga Bpk. Fulan, Jl. Melati Asri No. 18, Kemang, Jakarta Selatan',
                'maps_url' => 'https://maps.app.goo.gl/DQMUKZZAC42QeweW7',
                'maps_embed_url' => 'https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d15853.456677345708!2d106.8067991!3d-6.6015853!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69c5c5287d2ae7%3A0x9edb391e7c74be19!2sBotani%20Square%20Mall%20Bogor!5e0!3m2!1sen!2sid!4v1701796115168!5m2!1sen!2sid',
                'info_bg_photo' => $infoByTheme[$theme],
                'dresscode_enabled' => true,
                'dresscode_title' => 'Busana Muslim · Sage & Ivory',
                'dresscode_note' => 'Tamu dipersilakan mengenakan busana muslim sopan bernuansa putih gading, hijau sage, atau krem hangat.',
                'dresscode_colors' => $palette['colors'],
                'dresscode_photos' => self::defaultDresscodePhotos(),
                'video_title' => 'Momen Bahagia Keluarga',
                'video_youtube_id' => 'ysz5S6PUM-U',
                'video_poster_photo' => 'img/themes/syukuran-hero.jpg',
                'video_caption' => 'Cuplikan kehangatan hari-hari pertama kehadiran buah hati tercinta di rumah kami.',
                'is_published' => true,
            ]);

            $demo->setRelation('stories', collect([
                (new InvitationStory())->forceFill(['title' => 'Anugerah Kelahiran', 'event_date' => '12 Oktober 2026', 'body' => 'Alhamdulillah telah lahir dengan selamat putra pertama kami dengan berat 3,4 kg dan panjang 50 cm.', 'photo_path' => 'img/themes/syukuran-hero.jpg']),
                (new InvitationStory())->forceFill(['title' => 'Doa di Balik Nama', 'event_date' => 'Muhammad Al-Fatih', 'body' => 'Semoga kelak menjadi pribadi pembuka kebaikan, berilmu luas, rendah hati, dan selalu dalam lindungan Allah SWT.', 'photo_path' => 'img/japandi-hero.jpg']),
            ]));
            $demo->setRelation('galleries', collect([
                (new InvitationGallery())->forceFill(['photo_path' => 'img/themes/syukuran-hero.jpg', 'caption' => 'Ruang Tasyakuran']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/japandi-hero.jpg', 'caption' => 'Nuansa Hangat']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/venue-candle.jpg', 'caption' => 'Lentera & Bunga Putih']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/rings-bouquet.jpg', 'caption' => 'Rangkaian Melati']),
            ]));
            $demo->setRelation('gifts', collect([
                (new InvitationGift())->forceFill(['bank_name' => 'BSI · TABUNGAN ANANDA', 'account_number' => '7123456789', 'account_holder' => 'FULAN']),
                (new InvitationGift())->forceFill(['bank_name' => 'QRIS TANDA KASIH', 'account_number' => null, 'account_holder' => 'Scan QR untuk kado digital buah hati', 'qr_image_path' => 'img/saweria.png']),
            ]));
            $demo->setRelation('rsvps', collect([
                (new Rsvp())->forceFill(['guest_name' => 'Ustadz Ahmad & Keluarga', 'guest_count' => 2, 'attendance' => 'hadir', 'message' => 'Barakallahu fiikum. Semoga ananda Al-Fatih tumbuh menjadi anak shalih penyejuk hati orang tua.']),
                (new Rsvp())->forceFill(['guest_name' => 'Ibu Rahmawati', 'guest_count' => 3, 'attendance' => 'hadir', 'message' => 'MasyaAllah selamat ya Pak Fulan & Ibu Fulanah! InsyaAllah kami sekeluarga hadir mendoakan.']),
                (new Rsvp())->forceFill(['guest_name' => 'Hendra & Sari', 'guest_count' => 2, 'attendance' => 'hadir', 'message' => 'Semoga acaranya lancar penuh berkah dan ananda sehat selalu.']),
            ]));

            return $demo;
        }

        $demo = (new self())->forceFill([
            'slug' => 'demo-' . $theme,
            'event_type' => 'wedding',
            'theme' => $theme,
            'title' => 'Undangan Pernikahan',
            'event_subtitle' => 'The Wedding Celebration',
            'host_name' => 'Fulan & Fulanah',
            'hero_photo' => $heroByTheme[$theme],
            'music_path' => 'audio/safe and sound.mp3',
            'opening_quote' => 'Dengan memohon rahmat dan ridho Tuhan Yang Maha Esa, kami bermaksud mengundang Bapak/Ibu/Saudara/i untuk hadir dan memberikan doa restu pada acara pernikahan kami.',
            'spiritual_enabled' => true,
            'spiritual_title' => self::spiritualPresets()['islam_arrum']['title'],
            'spiritual_script' => self::spiritualPresets()['islam_arrum']['script'],
            'spiritual_is_rtl' => true,
            'spiritual_translation' => self::spiritualPresets()['islam_arrum']['translation'],
            'spiritual_source' => self::spiritualPresets()['islam_arrum']['source'],
            'event_date' => now()->addDays(42)->setTime(8, 0),
            'event_city' => 'Jakarta, Indonesia',
            'groom_nickname' => 'Fulan',
            'groom_full_name' => 'Fulan, S.T',
            'groom_bio' => 'Putra pertama yang penuh ketulusan dan harapan menapaki babak baru bersama.',
            'groom_parents' => 'Bpk. Fulan & Ibu Fulanah',
            'groom_photo' => 'img/profile.jpg',
            'bride_nickname' => 'Fulanah',
            'bride_full_name' => 'Fulanah, S.Pd',
            'bride_bio' => 'Putri kedua yang melangkah hangat bersama menuju hari bahagia.',
            'bride_parents' => 'Bpk. Fulan & Ibu Fulanah',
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
            'dresscode_enabled' => true,
            'dresscode_title' => self::dresscodePalettes()['earth_tone']['title'],
            'dresscode_note' => self::dresscodePalettes()['earth_tone']['note'],
            'dresscode_colors' => self::dresscodePalettes()['earth_tone']['colors'],
            'dresscode_photos' => self::defaultDresscodePhotos(),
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
            (new InvitationGift())->forceFill(['bank_name' => 'BCA', 'account_number' => '1234567890', 'account_holder' => 'FULAN']),
            (new InvitationGift())->forceFill(['bank_name' => 'MANDIRI', 'account_number' => '9876543210', 'account_holder' => 'FULANAH']),
            (new InvitationGift())->forceFill(['bank_name' => 'SAWERIA / QRIS', 'account_number' => null, 'account_holder' => 'Scan QR untuk tanda kasih digital', 'qr_image_path' => 'img/saweria.png']),
        ]));

        $demo->setRelation('rsvps', collect([
            (new Rsvp())->forceFill(['guest_name' => 'Raka & Dina', 'guest_count' => 2, 'attendance' => 'hadir', 'message' => 'Selamat menempuh hidup baru Fulan & Fulanah! Semoga sakinah, mawaddah, warahmah selamanya.']),
            (new Rsvp())->forceFill(['guest_name' => 'Budi Santoso', 'guest_count' => 2, 'attendance' => 'hadir', 'message' => 'MasyaAllah, lancar sampai hari H ya! InsyaAllah hadir bersama istri.']),
            (new Rsvp())->forceFill(['guest_name' => 'Nadia Kusuma', 'guest_count' => 1, 'attendance' => 'hadir', 'message' => 'Desain undangannya cantik banget! Doa terbaik untuk kalian berdua.']),
        ]));

        return $demo;
    }
}
