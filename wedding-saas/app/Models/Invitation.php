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
            'closing_enabled' => 'boolean',
            'section_backgrounds' => 'array',
            'couple_prewed_photos' => 'array',
            'event_agenda' => 'array',
        ];
    }

    /**
     * Sections that support multiple crossfading background photos.
     */
    public static function backgroundSections(): array
    {
        return [
            'hero' => [
                'label' => 'Background Cover Hero Utama',
                'desc' => 'Latar belakang halaman sampul / cover pertama saat undangan dibuka.',
                'tab' => 'general',
            ],
            'spiritual' => [
                'label' => 'Background Section Ayat & Rohani',
                'desc' => 'Latar belakang foto lembut di belakang ayat suci / doa (opsional).',
                'tab' => 'spiritual',
            ],
            'couple' => [
                'label' => 'Background Section Mempelai / Profil',
                'desc' => 'Latar belakang foto di belakang profil mempelai / host acara (opsional).',
                'tab' => 'couple',
            ],
            'info' => [
                'label' => 'Background Section Informasi Acara',
                'desc' => 'Latar belakang section jadwal akad, resepsi, peta lokasi & dresscode.',
                'tab' => 'event',
            ],
            'gallery' => [
                'label' => 'Background Section Video & Galeri',
                'desc' => 'Latar belakang foto di belakang galeri & video (opsional).',
                'tab' => 'media',
            ],
            'rsvp' => [
                'label' => 'Background Section RSVP & Ucapan Doa',
                'desc' => 'Latar belakang formulir konfirmasi kehadiran & buku tamu.',
                'tab' => 'rsvp',
            ],
            'gifts' => [
                'label' => 'Background Section Amplop / Kado Digital',
                'desc' => 'Latar belakang foto di belakang informasi rekening & QRIS (opsional).',
                'tab' => 'gifts',
            ],
            'closing' => [
                'label' => 'Background Section Terima Kasih (Penutup)',
                'desc' => 'Latar belakang ucapan terima kasih, keluarga besar & turut mengundang.',
                'tab' => 'closing',
            ],
        ];
    }

    /**
     * Return ONLY explicitly configured background URLs for a section (empty if none set).
     *
     * @return array<int, string>
     */
    public function customSectionBgUrls(string $section): array
    {
        $map = is_array($this->section_backgrounds) ? $this->section_backgrounds : [];
        $paths = array_values(array_filter(
            is_array($map[$section] ?? null) ? $map[$section] : [],
            fn ($p) => is_string($p) && trim($p) !== ''
        ));

        return array_values(array_map(fn (string $p) => self::resolveAsset($p), $paths));
    }

    /**
     * Return up to 3 optional couple pre-wedding showcase photos with resolved URLs.
     *
     * @return array<int, array{path: string, url: string, caption: string}>
     */
    public function couplePrewedPhotos(): array
    {
        $raw = is_array($this->couple_prewed_photos) ? $this->couple_prewed_photos : [];
        $items = [];
        foreach ($raw as $entry) {
            if (count($items) >= 3) {
                break;
            }
            if (is_string($entry) && trim($entry) !== '') {
                $items[] = [
                    'path' => $entry,
                    'url' => self::resolveAsset($entry),
                    'caption' => '',
                ];
            } elseif (is_array($entry) && ! empty($entry['path'])) {
                $items[] = [
                    'path' => (string) $entry['path'],
                    'url' => self::resolveAsset((string) $entry['path']),
                    'caption' => trim((string) ($entry['caption'] ?? '')),
                ];
            }
        }

        return $items;
    }

    /**
     * Return resolved absolute URLs for a section's multi-background fader.
     *
     * @param  array<int, ?string>  $fallbacks
     * @return array<int, string>
     */
    public function sectionBgUrls(string $section, array $fallbacks = []): array
    {
        $map = is_array($this->section_backgrounds) ? $this->section_backgrounds : [];
        $paths = array_values(array_filter(
            is_array($map[$section] ?? null) ? $map[$section] : [],
            fn ($p) => is_string($p) && trim($p) !== ''
        ));

        if ($paths === []) {
            $paths = array_values(array_filter(
                $fallbacks,
                fn ($p) => is_string($p) && trim($p) !== ''
            ));
        }

        if ($paths === []) {
            $paths = [self::defaultHeroFor((string) ($this->theme ?: 'japandi'))];
        }

        return array_values(array_map(fn (string $p) => self::resolveAsset($p), $paths));
    }

    /**
     * Resolved editable Closing ("Terima Kasih") section data with graceful defaults.
     */
    public function closingData(): array
    {
        $coupleDefault = trim(($this->groom_nickname ?: 'Fulan') . ' & ' . ($this->bride_nickname ?: 'Fulanah'));
        $groomFamDefault = $this->groom_parents ? 'Keluarga Besar ' . $this->groom_parents : 'Keluarga Besar Bpk. Fulan & Ibu Fulanah';
        $brideFamDefault = $this->bride_parents ? 'Keluarga Besar ' . $this->bride_parents : 'Keluarga Besar Bpk. Fulan & Ibu Fulanah';

        $cohostsRaw = trim((string) ($this->closing_cohosts ?? ''));
        $cohostsLines = $cohostsRaw !== ''
            ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $cohostsRaw))))
            : ['Keluarga Besar Mempelai Pria & Mempelai Wanita'];

        return [
            'enabled' => $this->closing_enabled !== false,
            'heading' => trim((string) ($this->closing_heading ?: 'Terima Kasih atas Doa & Kehadiran Anda')),
            'body' => trim((string) ($this->closing_body ?: 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir serta memberikan doa restu untuk memulai babak baru kehidupan kami berdua.')),
            'subheading' => trim((string) ($this->closing_subheading ?: 'Sampai Jumpa di Hari Bahagia Kami')),
            'couple_label' => trim((string) ($this->closing_couple_label ?: $coupleDefault)),
            'groom_family' => trim((string) ($this->closing_groom_family ?: $groomFamDefault)),
            'bride_family' => trim((string) ($this->closing_bride_family ?: $brideFamDefault)),
            'cohosts_title' => trim((string) ($this->closing_cohosts_title ?: 'Turut Mengundang')),
            'cohosts_lines' => $cohostsLines,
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
            'editorial' => [
                'name' => 'Vogue Editorial Monochrome',
                'short' => 'Editorial',
                'category' => 'wedding',
                'layout' => 'editorial',
                'tagline' => 'Gaya majalah mode Paris, tipografi kontras tinggi, monokrom hangat & bingkai editorial',
                'badge' => 'Editorial',
                'preview_image' => 'img/themes/editorial-hero.jpg',
                'default_hero' => 'img/themes/editorial-hero.jpg',
                'swatches' => ['#FAF9F6', '#111111', '#BFA582', '#EAE6DE'],
            ],
            'islami' => [
                'name' => 'Islami · Syar’i Emerald & Gold',
                'short' => 'Islami',
                'category' => 'wedding',
                'layout' => 'islami',
                'tagline' => 'Nuansa islami anggun & khidmat dengan lengkung Moorish, zamrud teduh, emas antik & kaligrafi Arab',
                'badge' => 'Baru · Islami',
                'preview_image' => 'img/themes/islami-hero.jpg',
                'default_hero' => 'img/themes/islami-hero.jpg',
                'swatches' => ['#0D2F27', '#C9A24B', '#FAF6EE', '#1A4B40'],
            ],
            'rustic' => [
                'name' => 'Rustic & Boho · Pampas Terracotta',
                'short' => 'Rustic',
                'category' => 'wedding',
                'layout' => 'rustic',
                'tagline' => 'Hangat & organik ala pampas kering, kayu alami, linen krem & sentuhan boho terracotta',
                'badge' => 'Baru · Rustic',
                'preview_image' => 'img/themes/rustic-hero.jpg',
                'default_hero' => 'img/themes/rustic-hero.jpg',
                'swatches' => ['#F4ECE2', '#A85A3B', '#DFCFC0', '#2D211B'],
            ],
            'watercolor' => [
                'name' => 'Floral Garden & Cat Air',
                'short' => 'Cat Air',
                'category' => 'wedding',
                'layout' => 'watercolor',
                'tagline' => 'Lukisan cat air lembut penuh bunga peoni, mawar krem & dedaunan sage di atas kertas kapas',
                'badge' => 'Baru · Cat Air',
                'preview_image' => 'img/themes/watercolor-hero.jpg',
                'default_hero' => 'img/themes/watercolor-hero.jpg',
                'swatches' => ['#FDFBF8', '#C98C8E', '#637D66', '#8A9BB5'],
            ],
            'marvel' => [
                'name' => 'Comic Marvel · Issue #01',
                'short' => 'Comic',
                'category' => 'wedding',
                'layout' => 'marvel',
                'tagline' => 'Edisi komik superhero penuh energi dengan panel tinta tebal, titik halftone & cover Collector’s Edition',
                'badge' => 'Baru · Comic',
                'preview_image' => 'img/themes/marvel-hero.jpg',
                'default_hero' => 'img/themes/marvel-hero.jpg',
                'swatches' => ['#D71920', '#FFD21F', '#111111', '#FFFDF5'],
            ],
            'minimalist' => [
                'name' => 'Minimalis & Modern · Swiss Gallery',
                'short' => 'Minimalis',
                'category' => 'wedding',
                'layout' => 'minimalist',
                'tagline' => 'Estetika arsitektural ultra-bersih, ruang lega, garis grid presisi & tipografi modern kontemporer',
                'badge' => 'Baru · Modern',
                'preview_image' => 'img/themes/minimalist-hero.jpg',
                'default_hero' => 'img/themes/minimalist-hero.jpg',
                'swatches' => ['#FAFAFA', '#141414', '#E5E3DC', '#76746E'],
            ],
            'harvest' => [
                'name' => 'Garden Wedding RPG · ala Harvest Moon',
                'short' => 'Game Taman',
                'category' => 'wedding',
                'layout' => 'harvest',
                'tagline' => 'Undangan interaktif ala Harvest Moon! Jelajahi taman pernikahan, pelaminan, kursi tamu, pojok galeri foto, paviliun kado & buku tamu',
                'badge' => 'Eksklusif · Game RPG',
                'preview_image' => 'img/themes/harvest-hero.jpg',
                'default_hero' => 'img/themes/harvest-hero.jpg',
                'swatches' => ['#76B852', '#FDF7EA', '#D9526B', '#4A2C1A'],
            ],
            'ballroom' => [
                'name' => 'Grand Ballroom RPG · Royal Gala',
                'short' => 'Game Ballroom',
                'category' => 'wedding',
                'layout' => 'ballroom',
                'tagline' => 'Undangan game interaktif di Grand Hotel Ballroom berlampu chandelier! Lengkap dengan panggung pelaminan, kursi VIP, galeri emas, angpao, online multiplayer & VIP Photobooth',
                'badge' => 'Eksklusif · Game RPG',
                'preview_image' => 'img/themes/ballroom-hero.jpg',
                'default_hero' => 'img/themes/ballroom-hero.jpg',
                'swatches' => ['#2B1824', '#E5B852', '#94223B', '#FAF4E8'],
            ],
            'corporate' => [
                'name' => 'Executive Summit & Formal Gala',
                'short' => 'Resmi',
                'category' => 'official',
                'layout' => 'corporate',
                'tagline' => 'Undangan resmi korporat, seminar, pelantikan & gala dinner dengan rundown interaktif',
                'badge' => 'Resmi',
                'preview_image' => 'img/themes/corporate-hero.jpg',
                'default_hero' => 'img/themes/corporate-hero.jpg',
                'swatches' => ['#0B1221', '#C8A253', '#F8F7F4', '#1E293B'],
            ],
            'diplomatic' => [
                'name' => 'Diplomatic Ivory & Emerald',
                'short' => 'Diplomatik',
                'category' => 'official',
                'layout' => 'diplomatic',
                'tagline' => 'Undangan kehormatan terang & berwibawa untuk pelantikan, wisuda, forum instansi & seremoni',
                'badge' => 'Baru · Resmi',
                'preview_image' => 'img/themes/diplomatic-hero.jpg',
                'default_hero' => 'img/themes/diplomatic-hero.jpg',
                'swatches' => ['#F7F5F0', '#13382E', '#B8924A', '#1E2925'],
            ],
            'party' => [
                'name' => 'Neon Soirée & Birthday Bash',
                'short' => 'Pesta',
                'category' => 'party',
                'layout' => 'party',
                'tagline' => 'VIP party pass untuk ulang tahun, Sweet 17, anniversary & rooftop gathering modern',
                'badge' => 'Pesta',
                'preview_image' => 'img/themes/party-hero.jpg',
                'default_hero' => 'img/themes/party-hero.jpg',
                'swatches' => ['#0D0A1A', '#FF2E93', '#7C3AED', '#FFD166'],
            ],
            'gatsby' => [
                'name' => 'Art Deco Champagne Gala',
                'short' => 'Gatsby',
                'category' => 'party',
                'layout' => 'gatsby',
                'tagline' => 'Glamor Art Deco emas & beludru untuk Sweet 17, anniversary, prom night & gala party',
                'badge' => 'Baru · Pesta',
                'preview_image' => 'img/themes/gatsby-hero.jpg',
                'default_hero' => 'img/themes/gatsby-hero.jpg',
                'swatches' => ['#0C0B0E', '#DFB968', '#5B1427', '#F6EFE0'],
            ],
            'syukuran' => [
                'name' => 'Serene Aqiqah & Syukuran',
                'short' => 'Syukuran',
                'category' => 'syukuran',
                'layout' => 'syukuran',
                'tagline' => 'Hangat & khidmat untuk walimatul aqiqah, khitanan, pengajian & tasyakuran keluarga',
                'badge' => 'Syukuran',
                'preview_image' => 'img/themes/syukuran-hero.jpg',
                'default_hero' => 'img/themes/syukuran-hero.jpg',
                'swatches' => ['#FBF9F5', '#2F5D50', '#C69C54', '#1F3A32'],
            ],
            'andalusia' => [
                'name' => 'Andalusia Terracotta Arch',
                'short' => 'Andalusia',
                'category' => 'syukuran',
                'layout' => 'andalusia',
                'tagline' => 'Nuansa pelataran Andalusia hangat, lengkung terakota & lentera untuk khitanan & tasyakuran',
                'badge' => 'Baru · Syukuran',
                'preview_image' => 'img/themes/andalusia-hero.jpg',
                'default_hero' => 'img/themes/andalusia-hero.jpg',
                'swatches' => ['#F6EFE6', '#A85538', '#5C6447', '#2D221B'],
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
            'editorial' => 'invitation.themes.editorial',
            'islami' => 'invitation.themes.islami',
            'rustic' => 'invitation.themes.rustic',
            'watercolor' => 'invitation.themes.watercolor',
            'marvel' => 'invitation.themes.marvel',
            'minimalist' => 'invitation.themes.minimalist',
            'harvest' => 'invitation.themes.harvest',
            'ballroom' => 'invitation.themes.ballroom',
            'corporate' => 'invitation.themes.corporate',
            'diplomatic' => 'invitation.themes.diplomatic',
            'party' => 'invitation.themes.party',
            'gatsby' => 'invitation.themes.gatsby',
            'syukuran' => 'invitation.themes.syukuran',
            'andalusia' => 'invitation.themes.andalusia',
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
            'sky_mobile' => "img/parallax/{$t}/layer-sky-mobile.jpg",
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

    public const STARTER_THEMES = ['japandi', 'botanical', 'corporate', 'party', 'syukuran'];

    public const GAME_THEMES = ['harvest', 'ballroom'];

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

    public function packageName(): string
    {
        if (! $this->package_id) {
            return $this->payment_status === 'free' ? 'Promo Gratis' : 'Semua Fitur';
        }

        $pkg = $this->relationLoaded('package') ? $this->package : $this->package()->first();

        return $pkg ? $pkg->name : 'Paket Aktif';
    }

    public function effectiveMusicPath(): string
    {
        if (
            $this->music_path
            && str_starts_with($this->music_path, 'uploads/')
            && ! $this->hasFeature('custom_music')
        ) {
            return 'audio/safe and sound.mp3';
        }

        return $this->music_path ?: 'audio/safe and sound.mp3';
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

    public static function defaultStarterThemeFor(?string $eventType): string
    {
        return match ($eventType) {
            'formal' => 'corporate',
            'party' => 'party',
            'syukuran' => 'syukuran',
            default => 'japandi',
        };
    }

    public static function allowedThemesForPackage(?Package $package): array
    {
        $all = self::availableThemes();
        if (! $package) {
            return $all;
        }

        $allowed = $package->hasFeature('all_themes')
            ? array_diff_key($all, array_flip(self::GAME_THEMES))
            : array_intersect_key($all, array_flip(self::STARTER_THEMES));

        if ($package->hasFeature('game_mode')) {
            foreach (self::GAME_THEMES as $gameKey) {
                if (isset($all[$gameKey])) {
                    $allowed[$gameKey] = $all[$gameKey];
                }
            }
        }

        return $allowed;
    }

    public static function isThemeAllowedForPackage(?Package $package, string $theme): bool
    {
        return array_key_exists($theme, self::allowedThemesForPackage($package));
    }

    public function allowedThemes(): array
    {
        if (! $this->package_id) {
            return self::availableThemes();
        }

        $pkg = $this->relationLoaded('package') ? $this->package : $this->package()->first();

        return self::allowedThemesForPackage($pkg);
    }

    public function isThemeAllowed(?string $theme = null): bool
    {
        $target = (string) ($theme ?? $this->theme);

        return array_key_exists($target, $this->allowedThemes());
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
            'editorial' => 'img/themes/editorial-hero.jpg',
            'islami' => 'img/themes/islami-hero.jpg',
            'rustic' => 'img/themes/rustic-hero.jpg',
            'watercolor' => 'img/themes/watercolor-hero.jpg',
            'marvel' => 'img/themes/marvel-hero.jpg',
            'minimalist' => 'img/themes/minimalist-hero.jpg',
            'harvest' => 'img/themes/harvest-hero.jpg',
            'ballroom' => 'img/themes/ballroom-hero.jpg',
            'corporate' => 'img/themes/corporate-hero.jpg',
            'diplomatic' => 'img/themes/diplomatic-hero.jpg',
            'party' => 'img/themes/party-hero.jpg',
            'gatsby' => 'img/themes/gatsby-hero.jpg',
            'syukuran' => 'img/themes/syukuran-hero.jpg',
            'andalusia' => 'img/themes/andalusia-hero.jpg',
        ];

        $infoByTheme = [
            'japandi' => 'img/rings-bouquet.jpg',
            'javanese' => 'img/venue-candle.jpg',
            'botanical' => 'img/rings-bouquet.jpg',
            'bali' => 'img/anniversary.jpg',
            'celestial' => 'img/celestial-hero.jpg',
            'netflix' => 'img/venue-candle.jpg',
            'spotify' => 'img/rings-bouquet.jpg',
            'editorial' => 'img/themes/editorial-hero.jpg',
            'islami' => 'img/themes/islami-hero.jpg',
            'rustic' => 'img/themes/rustic-hero.jpg',
            'watercolor' => 'img/themes/watercolor-hero.jpg',
            'marvel' => 'img/themes/marvel-hero.jpg',
            'minimalist' => 'img/themes/minimalist-hero.jpg',
            'harvest' => 'img/themes/harvest-hero.jpg',
            'ballroom' => 'img/themes/ballroom-hero.jpg',
            'corporate' => 'img/themes/corporate-hero.jpg',
            'diplomatic' => 'img/themes/diplomatic-hero.jpg',
            'party' => 'img/themes/party-hero.jpg',
            'gatsby' => 'img/themes/gatsby-hero.jpg',
            'syukuran' => 'img/themes/syukuran-hero.jpg',
            'andalusia' => 'img/themes/andalusia-hero.jpg',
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
            'closing_enabled' => true,
            'closing_heading' => 'Terima Kasih atas Doa & Kehadiran Anda',
            'closing_body' => 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir serta memberikan doa restu bagi langkah awal perjalanan kami berdua.',
            'closing_subheading' => 'Sampai Jumpa di Hari Bahagia Kami',
            'closing_couple_label' => $isWedding ? "{$groomNick} & {$brideNick}" : $title,
            'closing_groom_family' => 'Keluarga Besar ' . ($overrides['groom_parents'] ?? 'Bpk. Fulan & Ibu Fulanah'),
            'closing_bride_family' => 'Keluarga Besar ' . ($overrides['bride_parents'] ?? 'Bpk. Fulan & Ibu Fulanah'),
            'closing_cohosts_title' => 'Turut Mengundang',
            'closing_cohosts' => "Keluarga Besar Mempelai Pria\nKeluarga Besar Mempelai Wanita",
            'section_backgrounds' => [
                'hero' => [$heroByTheme[$theme] ?? 'img/japandi-hero.jpg'],
                'info' => [$infoByTheme[$theme] ?? 'img/rings-bouquet.jpg'],
                'rsvp' => ['img/scenery-twilight.jpg'],
                'closing' => [$heroByTheme[$theme] ?? 'img/japandi-hero.jpg', 'img/hands-sunset.jpg'],
            ],
            'video_title' => match ($eventType) {
                'official' => 'Event Teaser & Annual Recap',
                'party' => 'Party Throwback & Teaser',
                'syukuran' => 'Momen Hangat Keluarga',
                default => 'Our Moments in Motion',
            },
            'video_youtube_id' => $overrides['video_youtube_id'] ?? null,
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
            'editorial' => 'img/themes/editorial-hero.jpg',
            'islami' => 'img/themes/islami-hero.jpg',
            'rustic' => 'img/themes/rustic-hero.jpg',
            'watercolor' => 'img/themes/watercolor-hero.jpg',
            'marvel' => 'img/themes/marvel-hero.jpg',
            'minimalist' => 'img/themes/minimalist-hero.jpg',
            'harvest' => 'img/themes/harvest-hero.jpg',
            'ballroom' => 'img/themes/ballroom-hero.jpg',
            'corporate' => 'img/themes/corporate-hero.jpg',
            'diplomatic' => 'img/themes/diplomatic-hero.jpg',
            'party' => 'img/themes/party-hero.jpg',
            'gatsby' => 'img/themes/gatsby-hero.jpg',
            'syukuran' => 'img/themes/syukuran-hero.jpg',
            'andalusia' => 'img/themes/andalusia-hero.jpg',
        ];

        $infoByTheme = [
            'japandi' => 'img/rings-bouquet.jpg',
            'javanese' => 'img/venue-candle.jpg',
            'botanical' => 'img/rings-bouquet.jpg',
            'bali' => 'img/anniversary.jpg',
            'celestial' => 'img/celestial-hero.jpg',
            'netflix' => 'img/venue-candle.jpg',
            'spotify' => 'img/rings-bouquet.jpg',
            'editorial' => 'img/themes/editorial-hero.jpg',
            'islami' => 'img/themes/islami-hero.jpg',
            'rustic' => 'img/themes/rustic-hero.jpg',
            'watercolor' => 'img/themes/watercolor-hero.jpg',
            'marvel' => 'img/themes/marvel-hero.jpg',
            'minimalist' => 'img/themes/minimalist-hero.jpg',
            'harvest' => 'img/themes/harvest-hero.jpg',
            'ballroom' => 'img/themes/ballroom-hero.jpg',
            'corporate' => 'img/themes/corporate-hero.jpg',
            'diplomatic' => 'img/themes/diplomatic-hero.jpg',
            'party' => 'img/themes/party-hero.jpg',
            'gatsby' => 'img/themes/gatsby-hero.jpg',
            'syukuran' => 'img/themes/syukuran-hero.jpg',
            'andalusia' => 'img/themes/andalusia-hero.jpg',
        ];

        if ($category === 'official') {
            $isDiplomatic = $theme === 'diplomatic';
            $palette = self::dresscodePalettes()['corporate_formal'];
            $demo = (new self())->forceFill([
                'slug' => 'demo-' . $theme,
                'event_type' => 'official',
                'theme' => $theme,
                'title' => $isDiplomatic
                    ? 'Sidang Terbuka & Pelantikan Pimpinan Periode 2026–2030'
                    : 'Annual Innovation Summit & Executive Gala 2026',
                'event_subtitle' => $isDiplomatic
                    ? 'Upacara Pengukuhan Resmi, Orasi Ilmiah & Ramah Tamah Kehormatan'
                    : 'Keynote Forum, Strategic Collaboration & Appreciation Night',
                'host_name' => $isDiplomatic ? 'Institut Teknologi & Manajemen Nusantara' : 'PT Nusantara Digital Tbk',
                'host_role' => $isDiplomatic ? 'Senat Kehormatan & Panitia Pelantikan' : 'Dewan Direksi & Panitia Penyelenggara',
                'event_agenda' => $isDiplomatic ? [
                    ['time' => '08.30 – 09.15 WIB', 'title' => 'Registrasi Tamu Kehormatan & Prosesi Senat', 'speaker' => 'Selasar Utama Auditorium', 'note' => 'Pengisian buku tamu digital & pengantaran menuju kursi VIP'],
                    ['time' => '09.15 – 10.30 WIB', 'title' => 'Upacara Pelantikan & Pengucapan Sumpah Jabatan', 'speaker' => 'Ketua Dewan Pengurus · Panggung Utama', 'note' => 'Prosesi resmi penandatanganan berita acara pelantikan'],
                    ['time' => '10.30 – 11.30 WIB', 'title' => 'Orasi Kehormatan & Visi Strategis 2030', 'speaker' => 'Prof. Dr. H. Fulan Santoso, M.Sc.', 'note' => 'Pidato pengukuhan & paparan arah kebijakan lembaga'],
                    ['time' => '11.30 – 13.00 WIB', 'title' => 'Sesi Foto Resmi & Jamuan Ramah Tamah', 'speaker' => 'Paviliun Kehormatan', 'note' => 'Ucapan selamat & santap siang bersama seluruh delegasi'],
                ] : [
                    ['time' => '17.30 – 18.30 WIB', 'title' => 'VIP Registration & Welcome Lounge', 'speaker' => 'Grand Foyer', 'note' => 'Verifikasi QR undangan, penerimaan lanyard & coffee reception'],
                    ['time' => '18.30 – 19.30 WIB', 'title' => 'Opening Keynote: Indonesia Digital Horizon 2030', 'speaker' => 'Ir. Fulan Santoso, MBA (Direktur Utama)', 'note' => 'Paparan strategi transformasi & peluncuran inisiatif kolaborasi'],
                    ['time' => '19.30 – 21.00 WIB', 'title' => 'Executive Gala Dinner & Partner Awards', 'speaker' => 'Grand Ballroom', 'note' => 'Jamuan makan malam fine dining & penyerahan penghargaan mitra'],
                    ['time' => '21.00 – 22.00 WIB', 'title' => 'Executive Networking & Closing', 'speaker' => 'Sky Lounge', 'note' => 'Ramah tamah pimpinan lintas industri & sesi foto bersama'],
                ],
                'hero_photo' => $heroByTheme[$theme],
                'music_path' => 'audio/safe and sound.mp3',
                'opening_quote' => $isDiplomatic
                    ? 'Dengan segala hormat, kami mengundang Bapak/Ibu pimpinan lembaga, akademisi, serta tamu kehormatan untuk menghadiri Sidang Terbuka dan Upacara Pelantikan Pimpinan Periode 2026–2030.'
                    : 'Dengan hormat, kami mengundang Bapak/Ibu pimpinan instansi serta mitra strategis untuk menghadiri malam puncak Annual Innovation Summit & Executive Gala 2026 sebagai wujud apresiasi atas sinergi dan kontribusi sepanjang tahun.',
                'spiritual_enabled' => false,
                'event_date' => now()->addDays(28)->setTime($isDiplomatic ? 8 : 17, 30),
                'event_city' => 'Jakarta Pusat, Indonesia',
                'groom_nickname' => 'Nusantara',
                'groom_full_name' => $isDiplomatic ? 'Institut Nusantara' : 'PT Nusantara Digital Tbk',
                'groom_bio' => 'Penyelenggaraan seremoni resmi berstandar protokoler kehormatan.',
                'groom_parents' => 'Panitia Protokoler',
                'groom_photo' => $heroByTheme[$theme],
                'bride_nickname' => 'Resmi',
                'bride_full_name' => $isDiplomatic ? 'Pelantikan 2026' : 'Executive Gala 2026',
                'bride_bio' => 'Acara resmi & ramah tamah kehormatan.',
                'bride_parents' => 'Panitia Penyelenggara',
                'bride_photo' => 'img/celestial-hero.jpg',
                'akad_title' => $isDiplomatic ? 'Prosesi Pelantikan & Orasi' : 'Keynote Forum & Opening',
                'akad_date' => 'Kamis, 19 November 2026',
                'akad_time' => $isDiplomatic ? '08.30 – 11.30 WIB' : '17.30 – 19.30 WIB',
                'akad_note' => 'Dimohon hadir 20 menit sebelum acara dimulai dan menunjukkan undangan digital ini di meja registrasi VIP.',
                'resepsi_title' => $isDiplomatic ? 'Ramah Tamah & Jamuan Siang' : 'Executive Gala Dinner',
                'resepsi_date' => 'Kamis, 19 November 2026',
                'resepsi_time' => $isDiplomatic ? '11.30 – 13.00 WIB' : '19.30 – 22.00 WIB',
                'resepsi_note' => 'Sesi foto bersama, ucapan selamat, serta ramah tamah lintas instansi.',
                'venue_address' => $isDiplomatic
                    ? 'Balai Sidang Auditorium Utama, Jl. Merdeka Selatan No. 12, Jakarta Pusat'
                    : 'The Ritz-Carlton Grand Ballroom, Jl. DR. Ide Anak Agung Gde Agung, Mega Kuningan, Jakarta',
                'maps_url' => 'https://maps.app.goo.gl/DQMUKZZAC42QeweW7',
                'maps_embed_url' => 'https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d15853.456677345708!2d106.8067991!3d-6.6015853!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69c5c5287d2ae7%3A0x9edb391e7c74be19!2sBotani%20Square%20Mall%20Bogor!5e0!3m2!1sen!2sid!4v1701796115168!5m2!1sen!2sid',
                'info_bg_photo' => $infoByTheme[$theme],
                'dresscode_enabled' => true,
                'dresscode_title' => $isDiplomatic ? 'Pakaian Sipil Lengkap (PSL) / Batik Resmi' : $palette['title'],
                'dresscode_note' => $isDiplomatic
                    ? 'Tamu kehormatan dimohon mengenakan Jas Resmi (PSL), Kebaya Nasional, atau Batik Lengan Panjang bernuansa Emerald, Ivory, atau Navy.'
                    : $palette['note'],
                'dresscode_colors' => $isDiplomatic ? [
                    ['name' => 'Royal Emerald', 'hex' => '#13382E'],
                    ['name' => 'Warm Ivory', 'hex' => '#F7F5F0'],
                    ['name' => 'Antique Gold', 'hex' => '#B8924A'],
                    ['name' => 'Charcoal', 'hex' => '#1E293B'],
                ] : $palette['colors'],
                'dresscode_photos' => self::defaultDresscodePhotos(),
                'video_title' => $isDiplomatic ? 'Profil Lembaga & Kilas Pengabdian' : 'Summit Highlight & Teaser 2026',
                'video_youtube_id' => 'ysz5S6PUM-U',
                'video_poster_photo' => $heroByTheme[$theme],
                'video_caption' => 'Cuplikan perjalanan dan pencapaian bersama menuju babak kepemimpinan baru.',
                'is_published' => true,
            ]);

            $demo->setRelation('stories', collect([
                (new InvitationStory())->forceFill(['title' => $isDiplomatic ? 'Orasi Kehormatan' : 'Keynote Speakers', 'event_date' => '3 Tokoh Nasional', 'body' => 'Menghadirkan jajaran pimpinan, akademisi, dan pakar strategis membahas arah transformasi 2030.', 'photo_path' => $heroByTheme[$theme]]),
                (new InvitationStory())->forceFill(['title' => $isDiplomatic ? 'Penandatanganan Piagam' : 'Partner Appreciation', 'event_date' => 'Momen Pengukuhan', 'body' => 'Penyerahan tanda kehormatan dan apresiasi kepada kontributor terbaik lembaga.', 'photo_path' => 'img/celestial-hero.jpg']),
                (new InvitationStory())->forceFill(['title' => $isDiplomatic ? 'Ramah Tamah Delegasi' : 'Executive Networking', 'event_date' => '300+ Tamu VIP', 'body' => 'Ruang silaturahmi dan kolaborasi resmi bagi pimpinan lintas instansi.', 'photo_path' => 'img/venue-candle.jpg']),
            ]));
            $demo->setRelation('galleries', collect([
                (new InvitationGallery())->forceFill(['photo_path' => $heroByTheme[$theme], 'caption' => 'Auditorium Utama']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/themes/corporate-hero.jpg', 'caption' => 'Ballroom Setup']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/venue-candle.jpg', 'caption' => 'Jamuan Kehormatan']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/scenery-twilight.jpg', 'caption' => 'Suasana Acara']),
            ]));
            $demo->setRelation('gifts', collect());
            $demo->setRelation('rsvps', collect([
                (new Rsvp())->forceFill(['guest_name' => 'Dr. Hendra Wijaya (PT Karya Mandiri)', 'guest_count' => 2, 'attendance' => 'hadir', 'message' => 'Terima kasih atas undangan kehormatannya. Kami konfirmasi hadir tepat waktu.']),
                (new Rsvp())->forceFill(['guest_name' => 'Prof. Sinta Pratama (Universitas Merdeka)', 'guest_count' => 1, 'attendance' => 'hadir', 'message' => 'Selamat atas pelantikan dan sukses selalu untuk seluruh rangkaian acara.']),
                (new Rsvp())->forceFill(['guest_name' => 'Bambang Kusumo (Asosiasi Nasional)', 'guest_count' => 2, 'attendance' => 'hadir', 'message' => 'Suatu kehormatan dapat hadir mewakili asosiasi pada kesempatan mulia ini.']),
            ]));

            return $demo;
        }

        if ($category === 'party') {
            $isGatsby = $theme === 'gatsby';
            $palette = self::dresscodePalettes()['neon_soiree'];
            $demo = (new self())->forceFill([
                'slug' => 'demo-' . $theme,
                'event_type' => 'party',
                'theme' => $theme,
                'title' => $isGatsby ? 'Aurelia’s Sweet 17 · The Golden Gatsby Gala' : 'Nadia’s 25th Midnight Rooftop Soirée',
                'event_subtitle' => $isGatsby
                    ? 'Art Deco Glamour · Live Jazz Band · Champagne Tower Toast'
                    : 'Sparkling Night · Live DJ · Best Outfit Awards',
                'host_name' => $isGatsby ? 'Aurelia Kirana' : 'Nadia Putri',
                'host_role' => $isGatsby ? 'Sweet Seventeen Celebrant · Roaring 20s' : 'Birthday Celebrant · Turning 25',
                'event_agenda' => $isGatsby ? [
                    ['time' => '18.30 – 19.15 WIB', 'title' => 'Red Carpet Arrival & Vintage Portrait Studio', 'speaker' => 'Grand Foyer', 'note' => 'Sesi foto Art Deco backdrop & welcome sparkling Mocktail'],
                    ['time' => '19.15 – 20.15 WIB', 'title' => 'Grand Entrance, 17 Candles & Waltz Performance', 'speaker' => 'Golden Ballroom', 'note' => 'Momen spesial penyalaan 17 lilin bersama keluarga & sahabat'],
                    ['time' => '20.15 – 21.30 WIB', 'title' => 'Gala Dinner, Live Jazz & Best Gatsby Dress Award', 'speaker' => 'Main Stage', 'note' => 'Penghargaan kostum Art Deco terbaik untuk pria & wanita'],
                    ['time' => '21.30 – 23.00 WIB', 'title' => 'Champagne Tower Toast & After-Party Dance', 'speaker' => 'Velvet Lounge', 'note' => 'Dansa bebas diiringi DJ & live saxophone'],
                ] : [
                    ['time' => '19.00 – 19.45 WIB', 'title' => 'VIP Check-In & 360° Photobooth', 'speaker' => 'Skyloft Entrance', 'note' => 'Dapatkan welcome mocktail & neon wristband di pintu masuk'],
                    ['time' => '19.45 – 20.45 WIB', 'title' => 'Birthday Toast, Cake Cutting & Acoustic Band', 'speaker' => 'Main Terrace', 'note' => 'Make a wish bersama sahabat & jamuan dinner buffet'],
                    ['time' => '20.45 – 22.30 WIB', 'title' => 'Live DJ Set & Best Outfit Competition', 'speaker' => 'Neon Deck', 'note' => 'Tunjukkan gaya terbaikmu dan menangkan hadiah kejutan'],
                    ['time' => '22.30 – Late', 'title' => 'Starlight Chill & Midnight Treats', 'speaker' => 'Sky Bar', 'note' => 'Santai menikmati city lights & foto polaroid bareng'],
                ],
                'hero_photo' => $heroByTheme[$theme],
                'music_path' => 'audio/safe and sound.mp3',
                'opening_quote' => $isGatsby
                    ? 'A little party never killed nobody! Dengan penuh kebahagiaan, aku mengundangmu menjadi bagian dari malam glamor bergaya Art Deco untuk merayakan babak baru usia ke-17 bersamaku.'
                    : 'Quarter-life unlocked! Tidak ada cara terbaik merayakan usia ke-25 selain berkumpul bersama orang-orang tersayang di bawah gemerlap lampu kota. Bring your best energy & let’s make tonight unforgettable!',
                'spiritual_enabled' => false,
                'event_date' => now()->addDays(18)->setTime(19, 0),
                'event_city' => $isGatsby ? 'Senayan, Jakarta' : 'SCBD, Jakarta',
                'groom_nickname' => $isGatsby ? 'Aurelia' : 'Nadia',
                'groom_full_name' => $isGatsby ? 'Aurelia Kirana' : 'Nadia Putri',
                'groom_bio' => $isGatsby
                    ? 'Celebrating 17 golden years surrounded by family, timeless music, and my dearest friends.'
                    : 'Cheers to 25 years of laughter, late-night stories, and unforgettable memories with my favorite people!',
                'groom_parents' => $isGatsby ? 'Keluarga Bpk. Fulan & Ibu Fulanah' : 'Hosted by Nadia & Besties',
                'groom_photo' => 'img/profile (1).jpeg',
                'bride_nickname' => $isGatsby ? '17th' : '25th',
                'bride_full_name' => $isGatsby ? 'Golden Gatsby Gala' : 'Midnight Soirée',
                'bride_bio' => 'Private Gala Party',
                'bride_parents' => 'Jakarta',
                'bride_photo' => $heroByTheme[$theme],
                'akad_title' => $isGatsby ? 'Red Carpet & 17 Candles' : 'Cocktail & Birthday Toast',
                'akad_date' => 'Sabtu, 28 November 2026',
                'akad_time' => $isGatsby ? '18.30 – 20.15 WIB' : '19.00 – 20.45 WIB',
                'akad_note' => 'Tunjukkan undangan VIP ini di pintu utama ballroom untuk penerimaan kartu meja & souvenir.',
                'resepsi_title' => $isGatsby ? 'Gala Dinner & Jazz After-Party' : 'DJ Night & Rooftop Party',
                'resepsi_date' => 'Sabtu, 28 November 2026',
                'resepsi_time' => $isGatsby ? '20.15 – 23.00 WIB' : '20.45 – Selesai',
                'resepsi_note' => 'Ada photobooth gratis, doorprize, dan penghargaan Best Dress of The Night!',
                'venue_address' => $isGatsby
                    ? 'The Fairmont Golden Ballroom, Jl. Asia Afrika No. 8, Gelora Bung Karno, Senayan, Jakarta'
                    : 'Skyloft Rooftop Lounge Lt. 28, District 8 SCBD, Jl. Jenderal Sudirman Kav. 52, Jakarta',
                'maps_url' => 'https://maps.app.goo.gl/DQMUKZZAC42QeweW7',
                'maps_embed_url' => 'https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d15853.456677345708!2d106.8067991!3d-6.6015853!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69c5c5287d2ae7%3A0x9edb391e7c74be19!2sBotani%20Square%20Mall%20Bogor!5e0!3m2!1sen!2sid!4v1701796115168!5m2!1sen!2sid',
                'info_bg_photo' => $infoByTheme[$theme],
                'dresscode_enabled' => true,
                'dresscode_title' => $isGatsby ? 'Great Gatsby · Black, Gold & Burgundy Velvet' : $palette['title'],
                'dresscode_note' => $isGatsby
                    ? 'Kenakan gaun malam berkilau, tuxedo, atau sentuhan aksen emas, hitam klasik, dan burgundy ala Roaring 20s.'
                    : $palette['note'],
                'dresscode_colors' => $isGatsby ? [
                    ['name' => 'Obsidian Black', 'hex' => '#111014'],
                    ['name' => 'Champagne Gold', 'hex' => '#DFB968'],
                    ['name' => 'Burgundy Velvet', 'hex' => '#5B1427'],
                    ['name' => 'Pearl Ivory', 'hex' => '#F6EFE0'],
                ] : $palette['colors'],
                'dresscode_photos' => self::defaultDresscodePhotos(),
                'video_title' => $isGatsby ? 'Golden Memories Film' : '25 Years Highlight Reel',
                'video_youtube_id' => 'ysz5S6PUM-U',
                'video_poster_photo' => $heroByTheme[$theme],
                'video_caption' => 'Cuplikan momen seru perjalanan bersama sahabat dan keluarga.',
                'is_published' => true,
            ]);

            $demo->setRelation('stories', collect([
                (new InvitationStory())->forceFill(['title' => $isGatsby ? 'Vintage Portrait Studio' : '360° Neon Photobooth', 'event_date' => 'Unlimited Prints', 'body' => 'Abadikan OOTD terbaikmu di studio foto eksklusif & bawa pulang cetak foto instan.', 'photo_path' => $heroByTheme[$theme]]),
                (new InvitationStory())->forceFill(['title' => $isGatsby ? 'Champagne & Fine Dining' : 'Signature Drinks & Tapas', 'event_date' => 'Chef’s Course', 'body' => 'Nikmati sajian makan malam spesial, dessert bar, dan signature mocktail sepanjang malam.', 'photo_path' => 'img/venue-candle.jpg']),
                (new InvitationStory())->forceFill(['title' => 'Best Outfit Prize', 'event_date' => 'Special Giveaway', 'body' => 'Tampil standout sesuai dresscode untuk kesempatan membawa pulang hadiah eksklusif!', 'photo_path' => 'img/celestial-hero.jpg']),
            ]));
            $demo->setRelation('galleries', collect([
                (new InvitationGallery())->forceFill(['photo_path' => $heroByTheme[$theme], 'caption' => 'Gala Ballroom']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/themes/party-hero.jpg', 'caption' => 'Evening Toast']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/celestial-hero.jpg', 'caption' => 'Midnight Glow']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/venue-candle.jpg', 'caption' => 'Candlelit Table']),
            ]));
            $demo->setRelation('gifts', collect([
                (new InvitationGift())->forceFill(['bank_name' => 'BCA · BIRTHDAY WISHLIST', 'account_number' => '1234567890', 'account_holder' => strtoupper($isGatsby ? 'AURELIA KIRANA' : 'NADIA PUTRI')]),
                (new InvitationGift())->forceFill(['bank_name' => 'QRIS DIGITAL GIFT', 'account_number' => null, 'account_holder' => 'Scan QR untuk kado digital', 'qr_image_path' => 'img/saweria.png']),
            ]));
            $demo->setRelation('rsvps', collect([
                (new Rsvp())->forceFill(['guest_name' => 'Kevin & Clara', 'guest_count' => 2, 'attendance' => 'hadir', 'message' => 'Can’t wait for the golden night!! Sudah siapin outfit terbaik nih!']),
                (new Rsvp())->forceFill(['guest_name' => 'Rania', 'guest_count' => 1, 'attendance' => 'hadir', 'message' => 'Happy birthday! Wishing you the brightest and happiest chapter ahead!']),
                (new Rsvp())->forceFill(['guest_name' => 'Dimas Pratama', 'guest_count' => 1, 'attendance' => 'hadir', 'message' => 'Count me in! Siap meramaikan malam ini sampai selesai.']),
            ]));

            return $demo;
        }

        if ($category === 'syukuran') {
            $isAndalusia = $theme === 'andalusia';
            $palette = self::dresscodePalettes()[$isAndalusia ? 'earth_tone' : 'botanical_sage'];
            $spiritual = self::spiritualPresets()['islam_syukuran'];
            $demo = (new self())->forceFill([
                'slug' => 'demo-' . $theme,
                'event_type' => 'syukuran',
                'theme' => $theme,
                'title' => $isAndalusia ? 'Walimatul Khitan & Tasyakuran' : 'Walimatul Aqiqah & Tasyakuran',
                'event_subtitle' => $isAndalusia
                    ? 'Ungkapan Rasa Syukur & Doa Keberkahan untuk Putra Kami'
                    : 'Ungkapan Rasa Syukur atas Kelahiran Putra Pertama Kami',
                'host_name' => $isAndalusia ? 'Ibrahim Al-Faruq' : 'Muhammad Al-Fatih',
                'host_role' => 'Putra dari Bpk. Fulan & Ibu Fulanah',
                'event_agenda' => $isAndalusia ? [
                    ['time' => '09.00 – 09.30 WIB', 'title' => 'Penyambutan Tamu & Sambutan Keluarga', 'speaker' => 'Bpk. Fulan (Tuan Rumah)', 'note' => 'Pembacaan basmalah & ucapan terima kasih atas kehadiran'],
                    ['time' => '09.30 – 10.30 WIB', 'title' => 'Tilawah Al-Qur’an, Tausiyah & Doa Walimatul Khitan', 'speaker' => 'Ustadz Dr. H. Fulan Hakim', 'note' => 'Doa keberkahan agar ananda tumbuh shalih, berani & berbakti'],
                    ['time' => '10.30 – 13.00 WIB', 'title' => 'Ramah Tamah & Santap Siang Keluarga', 'speaker' => 'Pelataran Pendopo', 'note' => 'Hidangan tasyakuran & silaturahmi bersama handai taulan'],
                ] : [
                    ['time' => '09.00 – 09.30 WIB', 'title' => 'Penyambutan Tamu & Pembukaan', 'speaker' => 'Keluarga Besar Bpk. Fulan', 'note' => 'Pembacaan basmalah & sambutan hangat tuan rumah'],
                    ['time' => '09.30 – 10.30 WIB', 'title' => 'Pembacaan Maulid, Tahallul & Doa Aqiqah', 'speaker' => 'Ustadz Ahmad Fauzi, Lc.', 'note' => 'Prosesi pemotongan rambut & doa keberkahan bagi buah hati'],
                    ['time' => '10.30 – 12.30 WIB', 'title' => 'Ramah Tamah & Santap Siang Bersama', 'speaker' => 'Pendopo Keluarga', 'note' => 'Menikmati hidangan tasyakuran & silaturahmi keluarga'],
                ],
                'hero_photo' => $heroByTheme[$theme],
                'music_path' => 'audio/safe and sound.mp3',
                'opening_quote' => $isAndalusia
                    ? 'Alhamdulillah, dengan memohon rahmat dan ridho Allah SWT, kami mengundang Bapak/Ibu/Saudara/i untuk menghadiri acara Walimatul Khitan putra kami serta memanjatkan doa agar kelak menjadi anak yang shalih dan berbakti.'
                    : 'Alhamdulillah, segala puji bagi Allah SWT yang telah menganugerahkan buah hati tercinta di tengah keluarga kami. Dengan penuh rasa syukur, kami mengundang Bapak/Ibu/Saudara/i untuk hadir dalam acara Walimatul Aqiqah & Doa Bersama.',
                'spiritual_enabled' => true,
                'spiritual_title' => $spiritual['title'],
                'spiritual_script' => $spiritual['script'],
                'spiritual_is_rtl' => true,
                'spiritual_translation' => $spiritual['translation'],
                'spiritual_source' => $spiritual['source'],
                'event_date' => now()->addDays(21)->setTime(9, 0),
                'event_city' => 'Jakarta Selatan, Indonesia',
                'groom_nickname' => $isAndalusia ? 'Ibrahim' : 'Al-Fatih',
                'groom_full_name' => $isAndalusia ? 'Ibrahim Al-Faruq' : 'Muhammad Al-Fatih',
                'groom_bio' => $isAndalusia
                    ? 'Semoga langkah awal menuju kedewasaan ini senantiasa diberkahi Allah SWT, menjadikan Ibrahim pribadi yang tekun beribadah, lembut hatinya, dan bermanfaat bagi sesama.'
                    : 'Lahir dengan sehat pada 12 Oktober 2026 di Jakarta. Semoga tumbuh menjadi anak yang shalih, berakhlak mulia, cerdas, dan membawa keberkahan bagi keluarga serta sesama.',
                'groom_parents' => 'Bpk. Fulan & Ibu Fulanah',
                'groom_photo' => $heroByTheme[$theme],
                'bride_nickname' => 'Keluarga',
                'bride_full_name' => 'Keluarga Bpk. Fulan & Ibu Fulanah',
                'bride_bio' => 'Tuan Rumah Tasyakuran',
                'bride_parents' => 'Bpk. Fulan & Ibu Fulanah',
                'bride_photo' => 'img/japandi-hero.jpg',
                'akad_title' => $isAndalusia ? 'Pengajian & Doa Khitan' : 'Pengajian & Doa Aqiqah',
                'akad_date' => 'Minggu, 22 November 2026',
                'akad_time' => '09.00 – 10.30 WIB',
                'akad_note' => 'Pembacaan ayat suci, tausiyah singkat, dan doa bersama keluarga.',
                'resepsi_title' => 'Ramah Tamah & Santap Siang',
                'resepsi_date' => 'Minggu, 22 November 2026',
                'resepsi_time' => '10.30 – 13.00 WIB',
                'resepsi_note' => 'Merupakan kebahagiaan bagi kami apabila Bapak/Ibu berkenan hadir dan bersilaturahmi.',
                'venue_address' => 'Kediaman Keluarga Bpk. Fulan, Jl. Melati Asri No. 18, Kemang, Jakarta Selatan',
                'maps_url' => 'https://maps.app.goo.gl/DQMUKZZAC42QeweW7',
                'maps_embed_url' => 'https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d15853.456677345708!2d106.8067991!3d-6.6015853!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69c5c5287d2ae7%3A0x9edb391e7c74be19!2sBotani%20Square%20Mall%20Bogor!5e0!3m2!1sen!2sid!4v1701796115168!5m2!1sen!2sid',
                'info_bg_photo' => $infoByTheme[$theme],
                'dresscode_enabled' => true,
                'dresscode_title' => $isAndalusia ? 'Busana Muslim · Terracotta & Sand Cream' : 'Busana Muslim · Sage & Ivory',
                'dresscode_note' => $isAndalusia
                    ? 'Tamu dipersilakan mengenakan busana muslim sopan bernuansa krem pasir, cokelat hangat, terakota lembut, atau zaitun.'
                    : 'Tamu dipersilakan mengenakan busana muslim sopan bernuansa putih gading, hijau sage, atau krem hangat.',
                'dresscode_colors' => $palette['colors'],
                'dresscode_photos' => self::defaultDresscodePhotos(),
                'video_title' => 'Momen Bahagia Keluarga',
                'video_youtube_id' => 'ysz5S6PUM-U',
                'video_poster_photo' => $heroByTheme[$theme],
                'video_caption' => 'Cuplikan kehangatan momen penuh syukur di tengah keluarga kami.',
                'is_published' => true,
            ]);

            $demo->setRelation('stories', collect([
                (new InvitationStory())->forceFill(['title' => $isAndalusia ? 'Rasa Syukur Keluarga' : 'Anugerah Kelahiran', 'event_date' => 'Alhamdulillah', 'body' => 'Segala puji bagi Allah SWT atas limpahan kesehatan, kebahagiaan, dan karunia-Nya bagi keluarga kami.', 'photo_path' => $heroByTheme[$theme]]),
                (new InvitationStory())->forceFill(['title' => 'Doa di Balik Nama', 'event_date' => $isAndalusia ? 'Ibrahim Al-Faruq' : 'Muhammad Al-Fatih', 'body' => 'Semoga kelak menjadi pribadi pembawa kebaikan, berilmu luas, rendah hati, dan selalu dalam lindungan Allah SWT.', 'photo_path' => 'img/japandi-hero.jpg']),
            ]));
            $demo->setRelation('galleries', collect([
                (new InvitationGallery())->forceFill(['photo_path' => $heroByTheme[$theme], 'caption' => 'Pelataran Tasyakuran']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/themes/syukuran-hero.jpg', 'caption' => 'Ruang Doa Keluarga']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/japandi-hero.jpg', 'caption' => 'Nuansa Hangat']),
                (new InvitationGallery())->forceFill(['photo_path' => 'img/venue-candle.jpg', 'caption' => 'Lentera & Melati']),
            ]));
            $demo->setRelation('gifts', collect([
                (new InvitationGift())->forceFill(['bank_name' => 'BSI · TABUNGAN ANANDA', 'account_number' => '7123456789', 'account_holder' => 'FULAN']),
                (new InvitationGift())->forceFill(['bank_name' => 'QRIS TANDA KASIH', 'account_number' => null, 'account_holder' => 'Scan QR untuk kado digital buah hati', 'qr_image_path' => 'img/saweria.png']),
            ]));
            $demo->setRelation('rsvps', collect([
                (new Rsvp())->forceFill(['guest_name' => 'Ustadz Ahmad & Keluarga', 'guest_count' => 2, 'attendance' => 'hadir', 'message' => 'Barakallahu fiikum. Semoga ananda tumbuh menjadi anak shalih penyejuk hati orang tua.']),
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
            'couple_prewed_photos' => [
                ['path' => 'img/hands-sunset.jpg', 'caption' => 'Golden Hour'],
                ['path' => $heroByTheme[$theme], 'caption' => 'The Prelude'],
                ['path' => 'img/floral-couple.jpg', 'caption' => 'Quiet Afternoon'],
            ],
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
            'closing_enabled' => true,
            'closing_heading' => 'Terima Kasih atas Doa & Kehadiran Anda',
            'closing_body' => 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir serta memberikan doa restu untuk memulai babak baru kehidupan kami berdua.',
            'closing_subheading' => 'Sampai Jumpa di Hari Bahagia Kami',
            'closing_couple_label' => 'Fulan & Fulanah',
            'closing_groom_family' => 'Keluarga Besar Bpk. Fulan & Ibu Fulanah',
            'closing_bride_family' => 'Keluarga Besar Bpk. Fulan & Ibu Fulanah',
            'closing_cohosts_title' => 'Turut Mengundang',
            'closing_cohosts' => "Keluarga Besar Bpk. Fulan & Ibu Fulanah\nKeluarga Besar Mempelai Wanita",
            'section_backgrounds' => [
                'hero' => [$heroByTheme[$theme], 'img/hands-sunset.jpg'],
                'info' => [$infoByTheme[$theme], 'img/venue-candle.jpg'],
                'rsvp' => ['img/scenery-twilight.jpg', 'img/bali-sunset.jpg'],
                'closing' => [$heroByTheme[$theme], 'img/hands-sunset.jpg', 'img/floral-couple.jpg'],
            ],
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
            (new Rsvp())->forceFill(['guest_name' => 'Daffa Khairy', 'guest_count' => 2, 'attendance' => 'hadir', 'message' => 'MasyaAllah, lancar sampai hari H ya! InsyaAllah hadir bersama istri.']),
            (new Rsvp())->forceFill(['guest_name' => 'Nadia Kusuma', 'guest_count' => 1, 'attendance' => 'hadir', 'message' => 'Desain undangannya cantik banget! Doa terbaik untuk kalian berdua.']),
        ]));

        return $demo;
    }
}
