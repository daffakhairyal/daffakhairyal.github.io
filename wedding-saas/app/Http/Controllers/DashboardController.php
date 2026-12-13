<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\InvitationGallery;
use App\Models\InvitationGift;
use App\Models\InvitationStory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    private function getOrCreateInvitation(): Invitation
    {
        $invitation = auth()->user()->activeInvitation();
        abort_unless($invitation !== null, 404, 'Belum ada undangan aktif. Silakan buat undangan terlebih dahulu.');

        return $invitation;
    }

    public function index()
    {
        $invitation = auth()->user()->activeInvitation();
        if (! $invitation) {
            return redirect()
                ->route('dashboard.invitations')
                ->with('success', 'Silakan buat undangan pasangan pertama Anda terlebih dahulu.');
        }

        $invitation->load(['guests', 'rsvps', 'stories', 'galleries']);

        $stats = [
            'total_guests' => $invitation->guests->count(),
            'sent_guests' => $invitation->guests->where('is_sent', true)->count(),
            'total_rsvps' => $invitation->rsvps->count(),
            'hadir_count' => $invitation->rsvps->where('attendance', 'hadir')->count(),
            'hadir_pax' => $invitation->rsvps->where('attendance', 'hadir')->sum('guest_count'),
            'tidak_hadir_count' => $invitation->rsvps->where('attendance', 'tidak_hadir')->count(),
            'views_count' => $invitation->views_count,
        ];

        $recentRsvps = $invitation->rsvps->take(5);
        $themes = Invitation::availableThemes();

        return view('dashboard.index', compact('invitation', 'stats', 'recentRsvps', 'themes'));
    }

    public function editContent(Request $request)
    {
        $invitation = auth()->user()->activeInvitation();
        if (! $invitation) {
            return redirect()
                ->route('dashboard.invitations')
                ->with('success', 'Buat undangan pasangan terlebih dahulu untuk mulai mengedit konten.');
        }

        $invitation->load(['package', 'stories', 'galleries', 'gifts']);
        $themes = Invitation::availableThemes();
        $allowedThemeKeys = array_keys($invitation->allowedThemes());
        $eventTypes = Invitation::eventTypes();
        $spiritualPresets = Invitation::spiritualPresets();
        $dresscodePalettes = Invitation::dresscodePalettes();
        $backgroundSections = Invitation::backgroundSections();
        $activeTab = $request->query('tab', 'general');

        return view('dashboard.content', compact(
            'invitation',
            'themes',
            'allowedThemeKeys',
            'eventTypes',
            'spiritualPresets',
            'dresscodePalettes',
            'backgroundSections',
            'activeTab'
        ));
    }

    public function updateSpiritual(Request $request)
    {
        $invitation = $this->getOrCreateInvitation();

        $validated = $request->validate([
            'spiritual_enabled' => ['nullable', 'boolean'],
            'spiritual_title' => ['nullable', 'string', 'max:120'],
            'spiritual_script' => ['nullable', 'string', 'max:2000'],
            'spiritual_is_rtl' => ['nullable', 'boolean'],
            'spiritual_translation' => ['nullable', 'string', 'max:2000'],
            'spiritual_source' => ['nullable', 'string', 'max:120'],
        ]);

        $invitation->update([
            'spiritual_enabled' => $request->boolean('spiritual_enabled'),
            'spiritual_title' => $validated['spiritual_title'] ?? null,
            'spiritual_script' => $validated['spiritual_script'] ?? null,
            'spiritual_is_rtl' => $request->boolean('spiritual_is_rtl'),
            'spiritual_translation' => $validated['spiritual_translation'] ?? null,
            'spiritual_source' => $validated['spiritual_source'] ?? null,
        ]);

        return redirect()
            ->route('dashboard.content', ['tab' => 'spiritual'])
            ->with('success', 'Section Ayat & Rohani berhasil disimpan.');
    }

    public function updateGeneral(Request $request)
    {
        $invitation = $this->getOrCreateInvitation();
        $allowedThemes = array_keys($invitation->allowedThemes());
        $eventTypes = array_keys(Invitation::eventTypes());

        $validated = $request->validate([
            'event_type' => ['nullable', Rule::in($eventTypes)],
            'slug' => [
                'required',
                'string',
                'max:80',
                'regex:/^[a-z0-9\-]+$/',
                Rule::unique('invitations', 'slug')->ignore($invitation->id),
            ],
            'theme' => ['required', Rule::in($allowedThemes)],
            'title' => ['required', 'string', 'max:140'],
            'event_subtitle' => ['nullable', 'string', 'max:180'],
            'host_name' => ['nullable', 'string', 'max:140'],
            'host_role' => ['nullable', 'string', 'max:140'],
            'event_date' => ['nullable', 'date'],
            'event_city' => ['nullable', 'string', 'max:120'],
            'opening_quote' => ['nullable', 'string', 'max:1000'],
            'is_published' => ['nullable', 'boolean'],
            'is_private' => ['nullable', 'boolean'],
            'hero_photo' => ['nullable', 'image', 'max:4096'],
            'music_file' => ['nullable', 'mimes:mp3,wav,ogg', 'max:10240'],
        ]);

        $data = [
            'event_type' => $validated['event_type'] ?? ($invitation->event_type ?: 'wedding'),
            'slug' => Str::slug($validated['slug']),
            'theme' => $validated['theme'],
            'title' => $validated['title'],
            'event_subtitle' => $validated['event_subtitle'] ?? $invitation->event_subtitle,
            'host_name' => $validated['host_name'] ?? $invitation->host_name,
            'host_role' => $validated['host_role'] ?? $invitation->host_role,
            'event_date' => $validated['event_date'] ?? null,
            'event_city' => $validated['event_city'] ?? null,
            'opening_quote' => $validated['opening_quote'] ?? null,
            'is_published' => $invitation->payment_status === 'pending' ? false : $request->boolean('is_published'),
            'is_private' => $invitation->hasFeature('private_mode') ? $request->boolean('is_private') : false,
        ];

        $bgMap = is_array($invitation->section_backgrounds) ? $invitation->section_backgrounds : [];
        if ($request->hasFile('hero_photo')) {
            $uploadedHero = $request->file('hero_photo')->store('uploads/hero', 'public');
            $data['hero_photo'] = $uploadedHero;

            $existingHeroBgs = array_values(array_filter(is_array($bgMap['hero'] ?? null) ? $bgMap['hero'] : []));
            $hasCustomHero = collect($existingHeroBgs)->contains(fn ($p) => str_starts_with((string) $p, 'uploads/'));
            if (! $hasCustomHero) {
                $bgMap['hero'] = [$uploadedHero];
            } else {
                array_unshift($existingHeroBgs, $uploadedHero);
                $bgMap['hero'] = array_slice(array_values(array_unique($existingHeroBgs)), 0, 10);
            }
            $data['section_backgrounds'] = $bgMap;
        } elseif ($invitation->theme !== $validated['theme']) {
            // Jika masih memakai foto bawaan tema lama, otomatis sinkronkan ke foto tema baru
            $isDefaultPhoto = ! $invitation->hero_photo || ! str_starts_with($invitation->hero_photo, 'uploads/');
            if ($isDefaultPhoto) {
                $newDefaultHero = Invitation::defaultHeroFor($validated['theme']);
                $data['hero_photo'] = $newDefaultHero;
                $existingHeroBgs = array_values(array_filter(is_array($bgMap['hero'] ?? null) ? $bgMap['hero'] : []));
                $hasCustomHero = collect($existingHeroBgs)->contains(fn ($p) => str_starts_with((string) $p, 'uploads/'));
                if (! $hasCustomHero) {
                    $bgMap['hero'] = [$newDefaultHero];
                    $data['section_backgrounds'] = $bgMap;
                }
            }
        }
        if ($request->hasFile('music_file')) {
            if (! $invitation->hasFeature('custom_music')) {
                return back()->withErrors(['music_file' => 'Fitur upload musik custom tidak aktif pada paket undangan ini.']);
            }
            $data['music_path'] = $request->file('music_file')->store('uploads/audio', 'public');
        }

        $invitation->update($data);

        return redirect()
            ->route('dashboard.content', ['tab' => 'general'])
            ->with('success', 'Pengaturan umum & tema undangan berhasil disimpan.');
    }

    public function updateCouple(Request $request)
    {
        $invitation = $this->getOrCreateInvitation();

        $isWedding = $invitation->isWedding();

        $validated = $request->validate([
            'host_name' => ['nullable', 'string', 'max:140'],
            'host_role' => ['nullable', 'string', 'max:140'],
            'groom_nickname' => [$isWedding ? 'required' : 'nullable', 'string', 'max:60'],
            'groom_full_name' => [$isWedding ? 'required' : 'nullable', 'string', 'max:120'],
            'groom_bio' => ['nullable', 'string', 'max:600'],
            'groom_parents' => ['nullable', 'string', 'max:200'],
            'groom_instagram' => ['nullable', 'string', 'max:80'],
            'groom_photo' => ['nullable', 'image', 'max:4096'],

            'bride_nickname' => [$isWedding ? 'required' : 'nullable', 'string', 'max:60'],
            'bride_full_name' => [$isWedding ? 'required' : 'nullable', 'string', 'max:120'],
            'bride_bio' => ['nullable', 'string', 'max:600'],
            'bride_parents' => ['nullable', 'string', 'max:200'],
            'bride_instagram' => ['nullable', 'string', 'max:80'],
            'bride_photo' => ['nullable', 'image', 'max:4096'],
        ]);

        unset($validated['groom_photo'], $validated['bride_photo']);

        if (! $isWedding) {
            $validated['groom_nickname'] = $validated['groom_nickname'] ?: Str::limit((string) ($validated['host_name'] ?? $invitation->host_name ?? 'Host'), 55, '');
            $validated['groom_full_name'] = $validated['groom_full_name'] ?: ($validated['host_name'] ?? $invitation->host_name ?? 'Host');
            $validated['bride_nickname'] = $validated['bride_nickname'] ?: $invitation->bride_nickname;
            $validated['bride_full_name'] = $validated['bride_full_name'] ?: $invitation->bride_full_name;
        }

        if ($request->hasFile('groom_photo')) {
            $validated['groom_photo'] = $request->file('groom_photo')->store('uploads/couple', 'public');
        }
        if ($request->hasFile('bride_photo')) {
            $validated['bride_photo'] = $request->file('bride_photo')->store('uploads/couple', 'public');
        }

        $invitation->update($validated);

        return redirect()
            ->route('dashboard.content', ['tab' => 'couple'])
            ->with('success', $isWedding ? 'Data mempelai pria & wanita berhasil diperbarui.' : 'Profil acara & penyelenggara berhasil diperbarui.');
    }

    public function storeCouplePrewed(Request $request)
    {
        $invitation = $this->getOrCreateInvitation();

        $existing = array_values(is_array($invitation->couple_prewed_photos) ? $invitation->couple_prewed_photos : []);
        $remaining = max(0, 3 - count($existing));
        if ($remaining === 0) {
            return redirect()
                ->route('dashboard.content', ['tab' => 'couple'])
                ->withErrors(['photos' => 'Maksimal 3 foto pre-wedding di section Mempelai sudah tercapai. Hapus salah satu foto terlebih dahulu untuk menggantinya.']);
        }

        $validated = $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:3'],
            'photos.*' => ['required', 'image', 'max:8192'],
            'caption' => ['nullable', 'string', 'max:80'],
        ]);

        $caption = trim((string) ($validated['caption'] ?? ''));
        $added = 0;
        foreach ($request->file('photos') as $file) {
            if (count($existing) >= 3) {
                break;
            }
            $existing[] = [
                'path' => $file->store('uploads/couple-prewed', 'public'),
                'caption' => $caption,
            ];
            $added++;
        }

        $invitation->update(['couple_prewed_photos' => array_slice($existing, 0, 3)]);

        return redirect()
            ->route('dashboard.content', ['tab' => 'couple'])
            ->with('success', "{$added} foto pre-wedding pasangan berhasil ditambahkan (" . count($existing) . '/3 foto).');
    }

    public function destroyCouplePrewed(int $index)
    {
        $invitation = $this->getOrCreateInvitation();
        $existing = array_values(is_array($invitation->couple_prewed_photos) ? $invitation->couple_prewed_photos : []);

        if (isset($existing[$index])) {
            $item = $existing[$index];
            $path = is_array($item) ? (string) ($item['path'] ?? '') : (string) $item;
            if (str_starts_with($path, 'uploads/')) {
                Storage::disk('public')->delete($path);
            }
            array_splice($existing, $index, 1);
            $invitation->update(['couple_prewed_photos' => $existing]);
        }

        return redirect()
            ->route('dashboard.content', ['tab' => 'couple'])
            ->with('success', 'Foto pre-wedding pasangan berhasil dihapus.');
    }

    public function updateEvent(Request $request)
    {
        $invitation = $this->getOrCreateInvitation();

        $validated = $request->validate([
            'akad_title' => ['required', 'string', 'max:80'],
            'akad_date' => ['nullable', 'string', 'max:120'],
            'akad_time' => ['nullable', 'string', 'max:100'],
            'akad_note' => ['nullable', 'string', 'max:500'],
            'resepsi_title' => ['required', 'string', 'max:80'],
            'resepsi_date' => ['nullable', 'string', 'max:120'],
            'resepsi_time' => ['nullable', 'string', 'max:100'],
            'resepsi_note' => ['nullable', 'string', 'max:500'],
            'venue_address' => ['nullable', 'string', 'max:500'],
            'maps_url' => ['nullable', 'url', 'max:500'],
            'maps_embed_url' => ['nullable', 'string', 'max:1500'],
            'info_bg_photo' => ['nullable', 'image', 'max:4096'],
            'agenda_times' => ['nullable', 'array'],
            'agenda_times.*' => ['nullable', 'string', 'max:80'],
            'agenda_titles' => ['nullable', 'array'],
            'agenda_titles.*' => ['nullable', 'string', 'max:160'],
            'agenda_speakers' => ['nullable', 'array'],
            'agenda_speakers.*' => ['nullable', 'string', 'max:140'],
            'agenda_notes' => ['nullable', 'array'],
            'agenda_notes.*' => ['nullable', 'string', 'max:250'],
        ]);

        $agenda = [];
        $times = $validated['agenda_times'] ?? [];
        $titles = $validated['agenda_titles'] ?? [];
        $speakers = $validated['agenda_speakers'] ?? [];
        $notes = $validated['agenda_notes'] ?? [];
        $maxRows = max(count($times), count($titles));
        for ($i = 0; $i < $maxRows; $i++) {
            $t = trim((string) ($times[$i] ?? ''));
            $title = trim((string) ($titles[$i] ?? ''));
            $spk = trim((string) ($speakers[$i] ?? ''));
            $note = trim((string) ($notes[$i] ?? ''));
            if ($t === '' && $title === '') {
                continue;
            }
            $agenda[] = [
                'time' => $t,
                'title' => $title,
                'speaker' => $spk,
                'note' => $note,
            ];
        }

        unset(
            $validated['info_bg_photo'],
            $validated['agenda_times'],
            $validated['agenda_titles'],
            $validated['agenda_speakers'],
            $validated['agenda_notes']
        );
        $validated['event_agenda'] = $invitation->hasFeature('story')
            ? $agenda
            : $invitation->event_agenda;

        if (! $invitation->hasFeature('maps')) {
            unset($validated['maps_url'], $validated['maps_embed_url']);
        } elseif (! empty($validated['maps_embed_url']) && str_contains($validated['maps_embed_url'], '<iframe')) {
            // Extract src="..." if user pasted a full <iframe> snippet
            if (preg_match('/src=["\']([^"\']+)["\']/', $validated['maps_embed_url'], $m)) {
                $validated['maps_embed_url'] = $m[1];
            }
        }

        if ($request->hasFile('info_bg_photo')) {
            $uploadedInfoBg = $request->file('info_bg_photo')->store('uploads/info', 'public');
            $validated['info_bg_photo'] = $uploadedInfoBg;

            $bgMap = is_array($invitation->section_backgrounds) ? $invitation->section_backgrounds : [];
            $existingInfoBgs = array_values(array_filter(is_array($bgMap['info'] ?? null) ? $bgMap['info'] : []));
            $hasCustomInfo = collect($existingInfoBgs)->contains(fn ($p) => str_starts_with((string) $p, 'uploads/'));
            if (! $hasCustomInfo) {
                $bgMap['info'] = [$uploadedInfoBg];
            } else {
                array_unshift($existingInfoBgs, $uploadedInfoBg);
                $bgMap['info'] = array_slice(array_values(array_unique($existingInfoBgs)), 0, 10);
            }
            $validated['section_backgrounds'] = $bgMap;
        }

        $invitation->update($validated);

        return redirect()
            ->route('dashboard.content', ['tab' => 'event'])
            ->with('success', 'Jadwal Akad Nikah, Resepsi, dan Lokasi berhasil diperbarui.');
    }

    public function updateDresscode(Request $request)
    {
        $invitation = $this->getOrCreateInvitation();

        $validated = $request->validate([
            'dresscode_enabled' => ['nullable', 'boolean'],
            'dresscode_title' => ['nullable', 'string', 'max:120'],
            'dresscode_note' => ['nullable', 'string', 'max:1000'],
            'color_names' => ['nullable', 'array'],
            'color_names.*' => ['nullable', 'string', 'max:50'],
            'color_hexes' => ['nullable', 'array'],
            'color_hexes.*' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'photo_captions' => ['nullable', 'array'],
            'photo_captions.*' => ['nullable', 'string', 'max:120'],
            'new_dresscode_photos' => ['nullable', 'array'],
            'new_dresscode_photos.*' => ['image', 'max:4096'],
            'new_photo_caption' => ['nullable', 'string', 'max:120'],
        ]);

        // Build clean color palette array
        $names = $validated['color_names'] ?? [];
        $hexes = $validated['color_hexes'] ?? [];
        $colors = [];
        foreach ($hexes as $idx => $hex) {
            if (! $hex) {
                continue;
            }
            $colors[] = [
                'name' => trim((string) ($names[$idx] ?? '')) ?: strtoupper($hex),
                'hex' => strtoupper($hex),
            ];
        }

        // Preserve existing photos (updating edited captions) and append newly uploaded photos
        $existingPhotos = array_values($invitation->dresscode_photos ?? []);
        $editedCaptions = $validated['photo_captions'] ?? [];
        foreach ($existingPhotos as $idx => &$photoItem) {
            if (array_key_exists($idx, $editedCaptions)) {
                $photoItem['caption'] = trim((string) $editedCaptions[$idx]);
            }
        }
        unset($photoItem);

        if ($request->hasFile('new_dresscode_photos')) {
            $newCaption = trim((string) ($validated['new_photo_caption'] ?? ''));
            foreach ($request->file('new_dresscode_photos') as $file) {
                $path = $file->store('uploads/dresscode', 'public');
                $existingPhotos[] = [
                    'path' => $path,
                    'caption' => $newCaption ?: 'Contoh Dresscode',
                ];
            }
        }

        $invitation->update([
            'dresscode_enabled' => $request->boolean('dresscode_enabled'),
            'dresscode_title' => $validated['dresscode_title'] ?: 'Dress Code',
            'dresscode_note' => $validated['dresscode_note'] ?? null,
            'dresscode_colors' => $colors,
            'dresscode_photos' => $existingPhotos,
        ]);

        return redirect()
            ->route('dashboard.content', ['tab' => 'event'])
            ->with('success', 'Pengaturan Dresscode, warna & foto contoh berhasil disimpan.');
    }

    public function destroyDresscodePhoto(int $index)
    {
        $invitation = $this->getOrCreateInvitation();
        $photos = array_values($invitation->dresscode_photos ?? []);

        if (isset($photos[$index])) {
            $path = $photos[$index]['path'] ?? '';
            if (str_starts_with($path, 'uploads/')) {
                Storage::disk('public')->delete($path);
            }
            array_splice($photos, $index, 1);
            $invitation->update(['dresscode_photos' => $photos]);
        }

        return redirect()
            ->route('dashboard.content', ['tab' => 'event'])
            ->with('success', 'Foto contoh dresscode dihapus.');
    }

    public function updateClosing(Request $request)
    {
        $invitation = $this->getOrCreateInvitation();

        $validated = $request->validate([
            'closing_enabled' => ['nullable', 'boolean'],
            'closing_heading' => ['nullable', 'string', 'max:180'],
            'closing_body' => ['nullable', 'string', 'max:1500'],
            'closing_subheading' => ['nullable', 'string', 'max:180'],
            'closing_couple_label' => ['nullable', 'string', 'max:140'],
            'closing_groom_family' => ['nullable', 'string', 'max:220'],
            'closing_bride_family' => ['nullable', 'string', 'max:220'],
            'closing_cohosts_title' => ['nullable', 'string', 'max:120'],
            'closing_cohosts' => ['nullable', 'string', 'max:2000'],
        ]);

        $invitation->update([
            'closing_enabled' => $request->boolean('closing_enabled'),
            'closing_heading' => $validated['closing_heading'] ?? null,
            'closing_body' => $validated['closing_body'] ?? null,
            'closing_subheading' => $validated['closing_subheading'] ?? null,
            'closing_couple_label' => $validated['closing_couple_label'] ?? null,
            'closing_groom_family' => $validated['closing_groom_family'] ?? null,
            'closing_bride_family' => $validated['closing_bride_family'] ?? null,
            'closing_cohosts_title' => $validated['closing_cohosts_title'] ?? null,
            'closing_cohosts' => $validated['closing_cohosts'] ?? null,
        ]);

        return redirect()
            ->route('dashboard.content', ['tab' => 'closing'])
            ->with('success', 'Konten section Terima Kasih berhasil disimpan.');
    }

    public function storeSectionBackground(Request $request, string $section)
    {
        $invitation = $this->getOrCreateInvitation();
        $sectionsMeta = Invitation::backgroundSections();
        abort_unless(array_key_exists($section, $sectionsMeta), 404);

        $sectionFeatureMap = [
            'gallery' => ['gallery', 'Galeri Foto'],
            'gifts' => ['gifts', 'Amplop Digital'],
            'rsvp' => ['rsvp', 'RSVP & Ucapan'],
        ];
        if (isset($sectionFeatureMap[$section]) && ! $invitation->hasFeature($sectionFeatureMap[$section][0])) {
            return back()->withErrors([
                'photos' => "Fitur {$sectionFeatureMap[$section][1]} tidak aktif pada paket undangan ini.",
            ]);
        }

        $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:10'],
            'photos.*' => ['required', 'image', 'max:8192'],
            'return_tab' => ['nullable', 'string', 'max:40'],
        ]);

        $map = is_array($invitation->section_backgrounds) ? $invitation->section_backgrounds : [];
        $current = array_values(array_filter(is_array($map[$section] ?? null) ? $map[$section] : []));

        // Jika sebelumnya hanya berisi gambar bawaan tema (bukan hasil upload user), ganti dengan foto unggahan user
        $hasCustomUploads = collect($current)->contains(fn ($p) => str_starts_with((string) $p, 'uploads/'));
        if (! $hasCustomUploads) {
            $current = [];
        }

        foreach ($request->file('photos') as $file) {
            if (count($current) >= 10) {
                break;
            }
            $current[] = $file->store("uploads/backgrounds/{$section}", 'public');
        }

        $map[$section] = $current;
        $updates = ['section_backgrounds' => $map];
        if ($section === 'hero' && isset($current[0])) {
            $updates['hero_photo'] = $current[0];
        } elseif ($section === 'info' && isset($current[0])) {
            $updates['info_bg_photo'] = $current[0];
        }

        $invitation->update($updates);

        $secLabel = $sectionsMeta[$section]['label'] ?? ucfirst($section);
        $fadeHint = count($current) > 1 ? ' Animasi fade otomatis aktif!' : '';
        $returnTab = (string) $request->input('return_tab', $sectionsMeta[$section]['tab'] ?? 'general');
        $message = "Foto background untuk {$secLabel} berhasil diunggah ({$this->countPhotosLabel(count($current))}).{$fadeHint}";

        if ($returnTab === 'rsvp') {
            return redirect()->route('dashboard.rsvps')->with('success', $message);
        }

        return redirect()
            ->route('dashboard.content', ['tab' => $returnTab])
            ->with('success', $message);
    }

    public function destroySectionBackground(Request $request, string $section, int $index)
    {
        $invitation = $this->getOrCreateInvitation();
        $sectionsMeta = Invitation::backgroundSections();
        abort_unless(array_key_exists($section, $sectionsMeta), 404);

        $map = is_array($invitation->section_backgrounds) ? $invitation->section_backgrounds : [];
        $current = array_values(is_array($map[$section] ?? null) ? $map[$section] : []);

        if (isset($current[$index])) {
            $path = (string) $current[$index];
            if (str_starts_with($path, 'uploads/')) {
                Storage::disk('public')->delete($path);
            }
            array_splice($current, $index, 1);
            $map[$section] = $current;

            $updates = ['section_backgrounds' => $map];
            if ($section === 'hero') {
                $updates['hero_photo'] = $current[0] ?? Invitation::defaultHeroFor($invitation->theme);
            } elseif ($section === 'info') {
                $updates['info_bg_photo'] = $current[0] ?? null;
            }
            $invitation->update($updates);
        }

        $returnTab = (string) $request->input('return_tab', $sectionsMeta[$section]['tab'] ?? 'general');
        if ($returnTab === 'rsvp') {
            return redirect()->route('dashboard.rsvps')->with('success', 'Foto background berhasil dihapus.');
        }

        return redirect()
            ->route('dashboard.content', ['tab' => $returnTab])
            ->with('success', 'Foto background berhasil dihapus.');
    }

    public function clearSectionBackground(Request $request, string $section)
    {
        $invitation = $this->getOrCreateInvitation();
        $sectionsMeta = Invitation::backgroundSections();
        abort_unless(array_key_exists($section, $sectionsMeta), 404);

        $map = is_array($invitation->section_backgrounds) ? $invitation->section_backgrounds : [];
        $current = array_values(is_array($map[$section] ?? null) ? $map[$section] : []);

        foreach ($current as $path) {
            if (is_string($path) && str_starts_with($path, 'uploads/')) {
                Storage::disk('public')->delete($path);
            }
        }

        $map[$section] = [];
        $updates = ['section_backgrounds' => $map];
        if ($section === 'hero') {
            if ($invitation->hero_photo && str_starts_with($invitation->hero_photo, 'uploads/')) {
                Storage::disk('public')->delete($invitation->hero_photo);
            }
            $updates['hero_photo'] = Invitation::defaultHeroFor($invitation->theme);
        } elseif ($section === 'info') {
            if ($invitation->info_bg_photo && str_starts_with($invitation->info_bg_photo, 'uploads/')) {
                Storage::disk('public')->delete($invitation->info_bg_photo);
            }
            $updates['info_bg_photo'] = null;
        }

        $invitation->update($updates);

        $secLabel = $sectionsMeta[$section]['label'] ?? ucfirst($section);
        $returnTab = (string) $request->input('return_tab', $sectionsMeta[$section]['tab'] ?? 'general');
        $message = "Semua foto background untuk {$secLabel} berhasil dihapus (kembali ke default tema).";

        if ($returnTab === 'rsvp') {
            return redirect()->route('dashboard.rsvps')->with('success', $message);
        }

        return redirect()
            ->route('dashboard.content', ['tab' => $returnTab])
            ->with('success', $message);
    }

    public function destroyPhoto(Request $request, string $field)
    {
        $invitation = $this->getOrCreateInvitation();

        $allowed = [
            'hero_photo' => ['tab' => 'general', 'label' => 'Cover Hero'],
            'groom_photo' => ['tab' => 'couple', 'label' => $invitation->isWedding() ? 'Mempelai Pria' : 'Profil Host'],
            'bride_photo' => ['tab' => 'couple', 'label' => 'Mempelai Wanita'],
            'info_bg_photo' => ['tab' => 'event', 'label' => 'Background Informasi Acara'],
            'video_poster_photo' => ['tab' => 'media', 'label' => 'Poster Video'],
        ];
        abort_unless(array_key_exists($field, $allowed), 404);

        $currentPath = (string) ($invitation->{$field} ?? '');
        if ($currentPath !== '' && str_starts_with($currentPath, 'uploads/')) {
            Storage::disk('public')->delete($currentPath);
        }

        $updates = [$field => null];
        $bgMap = is_array($invitation->section_backgrounds) ? $invitation->section_backgrounds : [];

        if ($field === 'hero_photo') {
            $heroList = array_values(array_filter(
                is_array($bgMap['hero'] ?? null) ? $bgMap['hero'] : [],
                fn ($p) => (string) $p !== $currentPath
            ));
            $bgMap['hero'] = $heroList;
            $updates['section_backgrounds'] = $bgMap;
            $updates['hero_photo'] = $heroList[0] ?? Invitation::defaultHeroFor($invitation->theme);
        } elseif ($field === 'info_bg_photo') {
            $infoList = array_values(array_filter(
                is_array($bgMap['info'] ?? null) ? $bgMap['info'] : [],
                fn ($p) => (string) $p !== $currentPath
            ));
            $bgMap['info'] = $infoList;
            $updates['section_backgrounds'] = $bgMap;
            $updates['info_bg_photo'] = $infoList[0] ?? null;
        }

        $invitation->update($updates);

        return redirect()
            ->route('dashboard.content', ['tab' => $allowed[$field]['tab']])
            ->with('success', "Foto {$allowed[$field]['label']} berhasil dihapus.");
    }

    private function countPhotosLabel(int $count): string
    {
        return "total {$count} foto";
    }

    public function updateVideo(Request $request)
    {
        $invitation = $this->getOrCreateInvitation();
        if (! $invitation->hasFeature('video')) {
            return redirect()->route('dashboard.content', ['tab' => 'media'])
                ->withErrors(['video' => 'Fitur Video Pre-Wedding tidak aktif pada paket undangan ini.']);
        }

        $validated = $request->validate([
            'video_title' => ['nullable', 'string', 'max:120'],
            'video_youtube_input' => ['nullable', 'string', 'max:300'],
            'video_caption' => ['nullable', 'string', 'max:500'],
            'video_poster_photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $youtubeId = trim($validated['video_youtube_input'] ?? '');
        if ($youtubeId !== '' && str_contains($youtubeId, 'http')) {
            if (preg_match('/(?:v=|youtu\.be\/|embed\/|shorts\/)([A-Za-z0-9_-]{6,})/', $youtubeId, $m)) {
                $youtubeId = $m[1];
            }
        }

        $data = [
            'video_title' => $validated['video_title'] ?: 'Our Moments in Motion',
            'video_youtube_id' => $youtubeId ?: null,
            'video_caption' => $validated['video_caption'] ?? null,
        ];

        if ($request->hasFile('video_poster_photo')) {
            $data['video_poster_photo'] = $request->file('video_poster_photo')->store('uploads/video', 'public');
        }

        $invitation->update($data);

        return redirect()
            ->route('dashboard.content', ['tab' => 'media'])
            ->with('success', 'Section Video Pre-Wedding berhasil diperbarui.');
    }

    public function storeStory(Request $request)
    {
        $invitation = $this->getOrCreateInvitation();
        if (! $invitation->hasFeature('story')) {
            return redirect()->route('dashboard.content', ['tab' => 'story'])
                ->withErrors(['story' => 'Fitur Kisah Cinta (Our Story) tidak aktif pada paket undangan ini.']);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'event_date' => ['nullable', 'string', 'max:80'],
            'body' => ['required', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $photoPath = 'img/japandi-hero.jpg';
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('uploads/stories', 'public');
        }

        $invitation->stories()->create([
            'title' => $validated['title'],
            'event_date' => $validated['event_date'] ?? null,
            'body' => $validated['body'],
            'photo_path' => $photoPath,
            'sort_order' => ($invitation->stories()->max('sort_order') ?? 0) + 1,
        ]);

        return redirect()
            ->route('dashboard.content', ['tab' => 'story'])
            ->with('success', 'Bab cerita baru berhasil ditambahkan ke Our Story.');
    }

    public function updateStory(Request $request, InvitationStory $story)
    {
        $invitation = $this->getOrCreateInvitation();
        abort_unless($story->invitation_id === $invitation->id, 403);
        if (! $invitation->hasFeature('story')) {
            return redirect()->route('dashboard.content', ['tab' => 'story'])
                ->withErrors(['story' => 'Fitur Kisah / Highlight Acara tidak aktif pada paket undangan ini.']);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'event_date' => ['nullable', 'string', 'max:80'],
            'body' => ['required', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);

        $data = [
            'title' => $validated['title'],
            'event_date' => $validated['event_date'] ?? null,
            'body' => $validated['body'],
        ];

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('uploads/stories', 'public');
        }

        $story->update($data);

        return redirect()
            ->route('dashboard.content', ['tab' => 'story'])
            ->with('success', 'Bab Our Story berhasil diperbarui.');
    }

    public function destroyStoryPhoto(InvitationStory $story)
    {
        $invitation = $this->getOrCreateInvitation();
        abort_unless($story->invitation_id === $invitation->id, 403);
        if (! $invitation->hasFeature('story')) {
            return redirect()->route('dashboard.content', ['tab' => 'story'])
                ->withErrors(['story' => 'Fitur Kisah / Highlight Acara tidak aktif pada paket undangan ini.']);
        }

        if ($story->photo_path && str_starts_with($story->photo_path, 'uploads/')) {
            Storage::disk('public')->delete($story->photo_path);
        }
        $story->update(['photo_path' => 'img/japandi-hero.jpg']);

        return redirect()
            ->route('dashboard.content', ['tab' => 'story'])
            ->with('success', 'Foto bab Our Story berhasil dihapus (kembali ke default).');
    }

    public function destroyStory(InvitationStory $story)
    {
        $invitation = $this->getOrCreateInvitation();
        abort_unless($story->invitation_id === $invitation->id, 403);

        $story->delete();

        return redirect()
            ->route('dashboard.content', ['tab' => 'story'])
            ->with('success', 'Bab Our Story dihapus.');
    }

    public function storeGallery(Request $request)
    {
        $invitation = $this->getOrCreateInvitation();
        if (! $invitation->hasFeature('gallery')) {
            return redirect()->route('dashboard.content', ['tab' => 'media'])
                ->withErrors(['photo' => 'Fitur Galeri Foto tidak aktif pada paket undangan ini.']);
        }
        $limit = $invitation->galleryLimit();
        if ($limit !== null && $invitation->galleries()->count() >= $limit) {
            return redirect()->route('dashboard.content', ['tab' => 'media'])
                ->withErrors(['photo' => "Batas maksimal {$limit} foto galeri pada paket ini sudah tercapai."]);
        }

        $validated = $request->validate([
            'photo' => ['required', 'image', 'max:4096'],
            'caption' => ['nullable', 'string', 'max:120'],
        ]);

        $path = $request->file('photo')->store('uploads/gallery', 'public');

        $invitation->galleries()->create([
            'photo_path' => $path,
            'caption' => $validated['caption'] ?? null,
            'sort_order' => ($invitation->galleries()->max('sort_order') ?? 0) + 1,
        ]);

        return redirect()
            ->route('dashboard.content', ['tab' => 'media'])
            ->with('success', 'Foto galeri berhasil diunggah.');
    }

    public function destroyGallery(InvitationGallery $gallery)
    {
        $invitation = $this->getOrCreateInvitation();
        abort_unless($gallery->invitation_id === $invitation->id, 403);

        if (str_starts_with($gallery->photo_path, 'uploads/')) {
            Storage::disk('public')->delete($gallery->photo_path);
        }
        $gallery->delete();

        return redirect()
            ->route('dashboard.content', ['tab' => 'media'])
            ->with('success', 'Foto galeri berhasil dihapus.');
    }

    public function storeGift(Request $request)
    {
        $invitation = $this->getOrCreateInvitation();
        if (! $invitation->hasFeature('gifts')) {
            return redirect()->route('dashboard.content', ['tab' => 'gifts'])
                ->withErrors(['bank_name' => 'Fitur Amplop Digital / Kirim Hadiah tidak aktif pada paket undangan ini.']);
        }

        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:80'],
            'account_number' => ['nullable', 'string', 'max:60'],
            'account_holder' => ['nullable', 'string', 'max:120'],
            'qr_image' => ['nullable', 'image', 'max:4096'],
        ]);

        $qrPath = null;
        if ($request->hasFile('qr_image')) {
            $qrPath = $request->file('qr_image')->store('uploads/gifts', 'public');
        }

        $invitation->gifts()->create([
            'bank_name' => $validated['bank_name'],
            'account_number' => $validated['account_number'] ?? null,
            'account_holder' => $validated['account_holder'] ?? null,
            'qr_image_path' => $qrPath,
        ]);

        return redirect()
            ->route('dashboard.content', ['tab' => 'gifts'])
            ->with('success', 'Rekening / QR hadiah digital berhasil ditambahkan.');
    }

    public function destroyGift(InvitationGift $gift)
    {
        $invitation = $this->getOrCreateInvitation();
        abort_unless($gift->invitation_id === $invitation->id, 403);

        $gift->delete();

        return redirect()
            ->route('dashboard.content', ['tab' => 'gifts'])
            ->with('success', 'Data hadiah digital dihapus.');
    }
}
