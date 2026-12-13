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

        $invitation->load(['stories', 'galleries', 'gifts']);
        $themes = Invitation::availableThemes();
        $eventTypes = Invitation::eventTypes();
        $spiritualPresets = Invitation::spiritualPresets();
        $dresscodePalettes = Invitation::dresscodePalettes();
        $activeTab = $request->query('tab', 'general');

        return view('dashboard.content', compact('invitation', 'themes', 'eventTypes', 'spiritualPresets', 'dresscodePalettes', 'activeTab'));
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

        if ($request->hasFile('hero_photo')) {
            $data['hero_photo'] = $request->file('hero_photo')->store('uploads/hero', 'public');
        } elseif ($invitation->theme !== $validated['theme']) {
            // Jika masih memakai foto bawaan tema lama, otomatis sinkronkan ke foto tema baru
            $isDefaultPhoto = ! $invitation->hero_photo || ! str_starts_with($invitation->hero_photo, 'uploads/');
            if ($isDefaultPhoto) {
                $data['hero_photo'] = Invitation::defaultHeroFor($validated['theme']);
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
        $validated['event_agenda'] = $agenda;

        // Extract src="..." if user pasted a full <iframe> snippet
        if (! empty($validated['maps_embed_url']) && str_contains($validated['maps_embed_url'], '<iframe')) {
            if (preg_match('/src=["\']([^"\']+)["\']/', $validated['maps_embed_url'], $m)) {
                $validated['maps_embed_url'] = $m[1];
            }
        }

        if ($request->hasFile('info_bg_photo')) {
            $validated['info_bg_photo'] = $request->file('info_bg_photo')->store('uploads/info', 'public');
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
