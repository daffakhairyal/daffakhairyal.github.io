<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Throwable;

class Package extends Model
{
    public const FEATURE_CATALOG = [
        'all_themes' => [
            'label' => 'Semua 19 Tema Premium (Pernikahan, Resmi, Pesta & Syukuran)',
            'short' => 'Semua 19 Tema Multi-Acara',
            'icon' => 'bi-palette',
        ],
        'game_mode' => [
            'label' => 'Tema Game Interaktif (Garden & Grand Ballroom RPG), Online Multiplayer & Photobooth',
            'short' => 'Tema Game Interaktif (Garden & Ballroom) + Photobooth',
            'icon' => 'bi-controller',
        ],
        'private_mode' => [
            'label' => 'Mode Privat (1 Undangan = 1 Perangkat)',
            'short' => 'Mode Privat 1-Perangkat',
            'icon' => 'bi-shield-lock',
        ],
        'wa_blast' => [
            'label' => 'Kirim Undangan WhatsApp 1-Klik & Bulk Import',
            'short' => 'Kirim WA & Bulk Import',
            'icon' => 'bi-whatsapp',
        ],
        'rsvp' => [
            'label' => 'RSVP Konfirmasi Kehadiran & Ucapan Doa',
            'short' => 'RSVP & Buku Tamu',
            'icon' => 'bi-chat-heart',
        ],
        'story' => [
            'label' => 'Section Kisah / Highlight & Rundown Acara',
            'short' => 'Kisah, Highlight & Rundown',
            'icon' => 'bi-book-half',
        ],
        'gallery' => [
            'label' => 'Galeri Foto Acara HD',
            'short' => 'Galeri Foto Acara',
            'icon' => 'bi-images',
        ],
        'video' => [
            'label' => 'Video Teaser / Highlight (YouTube Cinema)',
            'short' => 'Video Teaser Acara',
            'icon' => 'bi-play-btn',
        ],
        'gifts' => [
            'label' => 'Amplop Digital (Transfer Bank & QRIS)',
            'short' => 'Amplop Digital & QRIS',
            'icon' => 'bi-gift',
        ],
        'custom_music' => [
            'label' => 'Upload Musik Latar Custom (MP3)',
            'short' => 'Custom Musik MP3',
            'icon' => 'bi-music-note-beamed',
        ],
        'maps' => [
            'label' => 'Peta Lokasi & Petunjuk Arah Google Maps',
            'short' => 'Google Maps & Navigasi',
            'icon' => 'bi-geo-alt',
        ],
    ];

    protected $fillable = [
        'name',
        'slug',
        'price',
        'badge',
        'description',
        'features',
        'feature_flags',
        'max_guests',
        'max_galleries',
        'bonus_free_couples',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'features' => 'array',
            'feature_flags' => 'array',
            'max_guests' => 'integer',
            'max_galleries' => 'integer',
            'bonus_free_couples' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public static function allEnabledFlags(): array
    {
        $flags = [];
        foreach (array_keys(self::FEATURE_CATALOG) as $key) {
            $flags[$key] = true;
        }

        return $flags;
    }

    public static function normalizeFlags(?array $raw): array
    {
        $normalized = [];
        foreach (array_keys(self::FEATURE_CATALOG) as $key) {
            $normalized[$key] = $raw === null ? true : (bool) ($raw[$key] ?? false);
        }

        return $normalized;
    }

    public function resolvedFlags(): array
    {
        return self::normalizeFlags($this->feature_flags);
    }

    public function hasFeature(string $key): bool
    {
        $flags = $this->resolvedFlags();

        return (bool) ($flags[$key] ?? false);
    }

    public function effectiveBonusCouples(): int
    {
        if (! Setting::bool('first_order_bonus_enabled', true)) {
            return 0;
        }

        if ($this->bonus_free_couples !== null) {
            return max(0, (int) $this->bonus_free_couples);
        }

        return Setting::int('free_couple_quota', 3);
    }

    /**
     * Effective maximum first-order bonus across all currently active packages.
     * Returns 0 when the global promo toggle is off OR every active package sets bonus_free_couples = 0.
     */
    public static function maxActiveBonusCouples(): int
    {
        return self::activeBonusSummary()['max'];
    }

    /**
     * Structured summary of active packages that offer a first-order bonus.
     *
     * @return array{max: int, min: int, all_have_bonus: bool, eligible_names: array<int, string>, eligible_label: string}
     */
    public static function activeBonusSummary(): array
    {
        if (! Setting::bool('first_order_bonus_enabled', true)) {
            return [
                'max' => 0,
                'min' => 0,
                'all_have_bonus' => false,
                'eligible_names' => [],
                'eligible_label' => '',
            ];
        }

        $active = self::activeForDisplay();
        if ($active->isEmpty()) {
            $fallback = max(0, Setting::int('free_couple_quota', 3));

            return [
                'max' => $fallback,
                'min' => $fallback,
                'all_have_bonus' => $fallback > 0,
                'eligible_names' => [],
                'eligible_label' => '',
            ];
        }

        $eligible = $active->filter(fn (self $pkg) => $pkg->effectiveBonusCouples() > 0);
        if ($eligible->isEmpty()) {
            return [
                'max' => 0,
                'min' => 0,
                'all_have_bonus' => false,
                'eligible_names' => [],
                'eligible_label' => '',
            ];
        }

        $names = $eligible->pluck('name')->values()->all();
        $max = (int) $eligible->max(fn (self $pkg) => $pkg->effectiveBonusCouples());
        $min = (int) $eligible->min(fn (self $pkg) => $pkg->effectiveBonusCouples());

        return [
            'max' => $max,
            'min' => $min,
            'all_have_bonus' => $eligible->count() === $active->count(),
            'eligible_names' => $names,
            'eligible_label' => implode(' / ', $names),
        ];
    }

    public static function resolveActiveBySlugOrId(int|string|null $identifier): ?self
    {
        if ($identifier === null || $identifier === '') {
            return null;
        }

        $query = self::where('is_active', true);

        return is_numeric($identifier)
            ? $query->where('id', (int) $identifier)->first()
            : $query->where('slug', (string) $identifier)->first();
    }

    /**
     * Build structured checklist for Landing Page & Checkout cards (enabled toggles + limits + bonus + extra notes).
     *
     * @return array<int, array{label: string, enabled: bool}>
     */
    public function displayFeatures(): array
    {
        $items = [];
        $flags = $this->resolvedFlags();

        $bonus = $this->effectiveBonusCouples();
        if (Setting::bool('first_order_bonus_enabled', true)) {
            $items[] = [
                'key' => 'first_order_bonus',
                'label' => $bonus > 0
                    ? "Bonus Gratis {$bonus} Pasangan (Setelah Transaksi ke-1)"
                    : 'Bonus Gratis Pasangan Transaksi Pertama',
                'enabled' => $bonus > 0,
            ];
        }

        foreach (self::FEATURE_CATALOG as $key => $meta) {
            $enabled = (bool) ($flags[$key] ?? false);
            $label = $meta['short'];

            if ($key === 'wa_blast' && $enabled) {
                $label = $this->max_guests
                    ? "Hingga {$this->max_guests} Tamu & Kirim WA"
                    : 'Unlimited Tamu, WA 1-Klik & Bulk Import';
            } elseif ($key === 'gallery' && $enabled && $this->max_galleries) {
                $label = "Galeri Foto (Maks. {$this->max_galleries} Foto)";
            }

            $items[] = [
                'key' => $key,
                'label' => $label,
                'enabled' => $enabled,
            ];
        }

        foreach (($this->features ?? []) as $extra) {
            $txt = trim((string) $extra);
            if ($txt !== '') {
                $items[] = [
                    'key' => 'extra',
                    'label' => $txt,
                    'enabled' => true,
                ];
            }
        }

        return $items;
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function formattedPrice(): string
    {
        return 'Rp ' . number_format($this->price, 0, ',', '.');
    }

    public static function defaultSeedData(): array
    {
        return [
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'price' => 49000,
                'badge' => null,
                'description' => 'Cocok untuk akad intim maupun resepsi sederhana per pasangan.',
                'features' => ['Aktif Selamanya & Bebas Edit Konten'],
                'feature_flags' => [
                    'all_themes' => false,
                    'game_mode' => false,
                    'private_mode' => false,
                    'wa_blast' => true,
                    'rsvp' => true,
                    'story' => true,
                    'gallery' => true,
                    'video' => false,
                    'gifts' => true,
                    'custom_music' => false,
                    'maps' => true,
                ],
                'max_guests' => 150,
                'max_galleries' => 6,
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Signature',
                'slug' => 'signature',
                'price' => 149000,
                'badge' => 'Paling Diminati',
                'description' => 'Paket lengkap untuk EO, WO, MUA, maupun pasangan tanpa batas tamu.',
                'features' => ['Aktif Selamanya & Bebas Ganti Tema'],
                'feature_flags' => array_merge(self::allEnabledFlags(), [
                    'game_mode' => false,
                ]),
                'max_guests' => null,
                'max_galleries' => null,
                'is_featured' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Exclusive',
                'slug' => 'exclusive',
                'price' => 299000,
                'badge' => 'Eksklusif · Game RPG',
                'description' => 'Akses eksklusif Tema Game Taman ala Harvest Moon (Online + Photobooth) & setup penuh prioritas hingga hari H.',
                'features' => [
                    'Bantuan Input Data & Foto Penuh',
                    'Dukungan Teknis Prioritas Hingga Hari H',
                ],
                'feature_flags' => self::allEnabledFlags(),
                'max_guests' => null,
                'max_galleries' => null,
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];
    }

    /**
     * Fetch active packages from DB, or fallback in-memory list before DB is migrated.
     */
    public static function activeForDisplay(): Collection
    {
        try {
            if (Schema::hasTable('packages')) {
                $rows = self::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('price')
                    ->get();

                if ($rows->isNotEmpty()) {
                    return $rows;
                }
            }
        } catch (Throwable) {
            // Fallback to default packages
        }

        return collect(self::defaultSeedData())->map(fn ($row) => (new self())->forceFill($row));
    }
}
