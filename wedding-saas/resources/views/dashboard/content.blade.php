@extends('layouts.dashboard')

@section('title', 'Editor Konten Undangan')
@section('heading', 'Editor Konten Undangan')

@section('content')
  @php
    use App\Models\Invitation;
    $allowedList = $allowedThemeKeys ?? array_keys($invitation->allowedThemes());
    $canAllThemes = $invitation->hasFeature('all_themes');
    $canGameMode = $invitation->hasFeature('game_mode');
    $canPrivateMode = $invitation->hasFeature('private_mode');
    $canCustomMusic = $invitation->hasFeature('custom_music');
    $canMaps = $invitation->hasFeature('maps');
    $canStory = $invitation->hasFeature('story');
    $canVideo = $invitation->hasFeature('video');
    $canGallery = $invitation->hasFeature('gallery');
    $canGifts = $invitation->hasFeature('gifts');
    $galleryLimit = $invitation->galleryLimit();
    $galleryCount = $invitation->galleries->count();
    $galleryFull = $galleryLimit !== null && $galleryCount >= $galleryLimit;
  @endphp

  <!-- Tab Navigation -->
  <ul class="nav nav-pills gap-2 mb-4 flex-nowrap overflow-auto pb-1">
    @foreach ([
      'general' => ['bi-palette', 'Umum & Tema', false],
      'spiritual' => ['bi-book-half', 'Ayat & Rohani', false],
      'couple' => [$invitation->isWedding() ? 'bi-heart' : 'bi-person-badge', $invitation->isWedding() ? 'Mempelai' : 'Profil Acara & Host', false],
      'event' => ['bi-calendar-event', 'Acara, Rundown & Lokasi', false],
      'story' => ['bi-journal-bookmark', $invitation->isWedding() ? 'Our Story' : 'Highlight Acara', ! $canStory],
      'media' => ['bi-film', 'Video & Galeri', (! $canVideo && ! $canGallery)],
      'gifts' => ['bi-gift', 'Amplop / Kado Digital', ! $canGifts],
      'closing' => ['bi-stars', 'Terima Kasih', false],
    ] as $tabKey => [$icon, $label, $tabLocked])
      <li class="nav-item">
        <a href="{{ route('dashboard.content', ['tab' => $tabKey]) }}"
           class="nav-link rounded-pill px-3 py-2 small fw-medium text-nowrap {{ $activeTab === $tabKey ? 'active' : 'bg-white border text-dark' }} {{ $tabLocked && $activeTab !== $tabKey ? 'opacity-75' : '' }}"
           style="{{ $activeTab === $tabKey ? 'background:var(--clay);' : '' }}">
          <i class="bi {{ $icon }} me-1"></i> {{ $label }}
          @if ($tabLocked)
            <i class="bi bi-lock-fill ms-1" style="font-size:0.72rem;" title="Tidak aktif pada paket {{ $invitation->packageName() }}"></i>
          @endif
        </a>
      </li>
    @endforeach
  </ul>

  {{-- TAB 1: GENERAL & THEME --}}
  @if ($activeTab === 'general')
    <div class="dash-card p-4">
      <h2 class="h6 fw-semibold mb-3">Pengaturan Umum, Tema &amp; Cover Hero</h2>
      <form method="POST" action="{{ route('dashboard.content.general') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label small fw-medium">Slug URL Undangan</label>
            <div class="input-group">
              <span class="input-group-text small">{{ url('/u') }}/</span>
              <input type="text" name="slug" value="{{ old('slug', $invitation->slug) }}" class="form-control" required />
            </div>
            <div class="form-text">Hanya huruf kecil, angka, dan tanda hubung (-).</div>
          </div>

          <div class="col-md-6">
            <label class="form-label small fw-medium">Judul Cover Undangan</label>
            <input type="text" name="title" value="{{ old('title', $invitation->title) }}" class="form-control" required />
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-medium">Jenis Acara</label>
            <select name="event_type" class="form-select">
              @foreach ($eventTypes as $etKey => $et)
                <option value="{{ $etKey }}" {{ old('event_type', $invitation->event_type ?: 'wedding') === $etKey ? 'selected' : '' }}>
                  {{ $et['label'] }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-medium">Penyelenggara / Host / Ananda</label>
            <input type="text" name="host_name" value="{{ old('host_name', $invitation->host_name) }}" class="form-control" placeholder="PT Nusantara / Nadia / Al-Fatih" />
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-medium">Subjudul Acara (opsional)</label>
            <input type="text" name="event_subtitle" value="{{ old('event_subtitle', $invitation->event_subtitle) }}" class="form-control" placeholder="Keynote Forum / Turning 25 / Tasyakuran" />
          </div>

          <div class="col-md-6">
            <label class="form-label small fw-medium">Tanggal &amp; Jam Countdown Hari H</label>
            <input type="datetime-local" name="event_date" value="{{ old('event_date', $invitation->event_date?->format('Y-m-d\TH:i')) }}" class="form-control" />
          </div>

          <div class="col-md-6">
            <label class="form-label small fw-medium">Kota Acara</label>
            <input type="text" name="event_city" value="{{ old('event_city', $invitation->event_city) }}" class="form-control" placeholder="Jakarta, Indonesia" />
          </div>

          <div class="col-12">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
              <label class="form-label small fw-medium mb-0">
                Pilih Tema Visual ({{ count($allowedList) }} dari {{ count($themes) }} Tema Aktif di Paket {{ $invitation->packageName() }})
              </label>
              @if (! $canAllThemes || ! $canGameMode)
                <span class="badge rounded-pill text-bg-light border" style="font-size:0.72rem;">
                  <i class="bi bi-lock-fill me-1 text-muted"></i>{{ ! $canGameMode && $canAllThemes ? 'Tema Game khusus paket Eksklusif (fitur Game Interaktif)' : 'Tema terkunci khusus paket dengan fitur Semua Tema / Game Eksklusif' }}
                </span>
              @endif
            </div>
            <div class="row g-3">
              @foreach ($themes as $key => $t)
                @php
                  $themeUnlocked = in_array($key, $allowedList, true);
                  $isGameTheme = in_array($key, Invitation::GAME_THEMES, true);
                @endphp
                <div class="col-md-4">
                  <label class="d-block border rounded-4 p-2 h-100 position-relative {{ $invitation->theme === $key ? 'border-2' : '' }} {{ $themeUnlocked ? '' : 'opacity-50' }}" style="cursor:{{ $themeUnlocked ? 'pointer' : 'not-allowed' }}; {{ $invitation->theme === $key ? 'border-color:var(--clay)!important; background:var(--clay-soft);' : 'background:#fff;' }}">
                    @if (! $themeUnlocked)
                      <span class="badge text-bg-dark position-absolute top-0 end-0 m-3" style="font-size:0.65rem;">
                        <i class="bi bi-lock-fill me-1"></i>{{ $isGameTheme ? 'Eksklusif' : 'Terkunci' }}
                      </span>
                    @endif
                    <img src="{{ asset($t['preview_image']) }}" alt="{{ $t['name'] }}" class="w-100 rounded-3 mb-2" style="height:105px; object-fit:cover; {{ $themeUnlocked ? '' : 'filter:grayscale(0.65);' }}" />
                    <div class="d-flex align-items-center gap-2 px-1">
                      <input type="radio" name="theme" value="{{ $key }}" {{ old('theme', $invitation->theme) === $key ? 'checked' : '' }} {{ $themeUnlocked ? '' : 'disabled' }} />
                      <div>
                        <div class="small fw-semibold">{{ $t['name'] }}</div>
                        <div class="text-muted" style="font-size:0.72rem">{{ $themeUnlocked ? $t['badge'] : ($isGameTheme ? 'Khusus paket fitur Game Interaktif' : 'Tidak termasuk di paket ini') }}</div>
                      </div>
                    </div>
                  </label>
                </div>
              @endforeach
            </div>
          </div>

          <div class="col-12">
            <label class="form-label small fw-medium">Teks Pembuka / Kutipan Undangan</label>
            <textarea name="opening_quote" rows="3" class="form-control">{{ old('opening_quote', $invitation->opening_quote) }}</textarea>
          </div>

          <div class="col-md-6">
            <label class="form-label small fw-medium">Background Cover Hero Utama</label>
            @php
              $heroBgsPreview = array_values(array_filter(is_array(($invitation->section_backgrounds ?? [])['hero'] ?? null) ? $invitation->section_backgrounds['hero'] : []));
            @endphp
            <div class="p-3 rounded-3 border bg-light d-flex flex-wrap align-items-center justify-content-between gap-3">
              <div class="d-flex align-items-center gap-2">
                <img src="{{ Invitation::resolveAsset($heroBgsPreview[0] ?? $invitation->hero_photo) }}" alt="Hero" class="rounded-3 border" style="height:64px; width:96px; object-fit:cover;" />
                <div>
                  <div class="small fw-semibold">
                    @if (count($heroBgsPreview) > 1)
                      {{ count($heroBgsPreview) }} Foto · Animasi Fade Aktif
                    @elseif (count($heroBgsPreview) === 1)
                      1 Foto Background Aktif
                    @else
                      Default Tema
                    @endif
                  </div>
                  <div class="text-muted" style="font-size:0.74rem;">Upload 1 atau banyak foto (animasi fade) di panel bawah.</div>
                </div>
              </div>
              <a href="#section-bg-hero" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="bi bi-images me-1"></i> Kelola Foto ↓
              </a>
            </div>
          </div>

          <div class="col-md-6">
            <label class="form-label small fw-medium">Upload Musik Latar (MP3, opsional)</label>
            @if ($canCustomMusic)
              <input type="file" name="music_file" accept="audio/*" class="form-control" />
              <div class="form-text">Saat ini: <code>{{ $invitation->music_path ?: 'audio/safe and sound.mp3' }}</code></div>
            @else
              @include('dashboard.partials.feature-locked', [
                'invitation' => $invitation,
                'compact' => true,
                'title' => 'Upload Musik Custom MP3 Terkunci',
                'description' => "Paket {$invitation->packageName()} menggunakan musik latar standar bawaan.",
              ])
            @endif
          </div>

          <div class="col-12">
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" name="is_published" value="1" id="isPublished" {{ $invitation->is_published ? 'checked' : '' }} />
              <label class="form-check-label small fw-medium" for="isPublished">Publikasikan undangan (dapat diakses oleh tamu via link publik)</label>
            </div>
            @if ($canPrivateMode)
              <div class="p-3 rounded-4 border mt-2" style="background:var(--clay-soft);">
                <div class="form-check form-switch mb-1">
                  <input class="form-check-input" type="checkbox" name="is_private" value="1" id="isPrivate" {{ $invitation->is_private ? 'checked' : '' }} />
                  <label class="form-check-label small fw-semibold" for="isPrivate">
                    <i class="bi bi-shield-lock me-1"></i> Mode Undangan Privat (1 Undangan = 1 Perangkat)
                  </label>
                </div>
                <div class="text-muted" style="font-size:0.78rem; padding-left:2.5rem;">
                  Fitur opsional: nonaktifkan jika undangan dibagikan bebas ke grup/rombongan. Jika diaktifkan, tamu perorangan terkunci pada perangkat pertama, namun Anda tetap bisa menandai tamu tertentu sebagai <strong>Rombongan (Multi-Device)</strong> atau me-reset perangkat di menu <strong>Daftar Tamu &amp; WA</strong>.
                </div>
              </div>
            @else
              <div class="mt-2">
                @include('dashboard.partials.feature-locked', [
                  'invitation' => $invitation,
                  'compact' => true,
                  'title' => 'Mode Undangan Privat (1 Perangkat) Terkunci',
                  'description' => "Fitur kunci 1 undangan = 1 perangkat tidak aktif pada paket {$invitation->packageName()}.",
                ])
              </div>
            @endif
          </div>
        </div>

        <div class="mt-4">
          <button type="submit" class="btn btn-clay px-4">Simpan Pengaturan Umum</button>
        </div>
      </form>
      <form id="delPhotoHero" method="POST" action="{{ route('dashboard.content.photo.destroy', 'hero_photo') }}" class="d-none">
        @csrf
        @method('DELETE')
      </form>
    </div>

    @include('dashboard.partials.section-bg-manager', [
      'section' => 'hero',
      'invitation' => $invitation,
      'returnTab' => 'general',
    ])
  @endif

  {{-- TAB 1B: AYAT & ROHANI (TEPAT SETELAH UMUM & TEMA) --}}
  @if ($activeTab === 'spiritual')
    <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet" />
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="dash-card p-4">
          <h2 class="h6 fw-semibold mb-1"><i class="bi bi-book-half me-1" style="color:var(--clay)"></i> Section Rohani &amp; Ayat Kitab Suci</h2>
          <p class="small text-muted mb-3">
            Tampilkan ayat suci Al-Qur'an lengkap dengan tulisan Arab, atau ayat dari Alkitab, Weda, Dhammapada, maupun doa universal sesuai keyakinan kedua mempelai.
          </p>

          <!-- 1-Click Multi-Faith Presets -->
          <div class="p-3 rounded-4 border mb-3" style="background:#faf8f4;">
            <div class="small fw-semibold mb-2"><i class="bi bi-magic me-1" style="color:var(--clay)"></i> Pilih Template Cepat (1-Klik Isi Otomatis):</div>
            <div class="d-flex flex-wrap gap-1.5">
              @foreach ($spiritualPresets as $pKey => $preset)
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1" style="font-size:0.75rem;" onclick="applySpiritualPreset('{{ $pKey }}')">
                  {{ $preset['label'] }}
                </button>
              @endforeach
            </div>
          </div>

          <form method="POST" action="{{ route('dashboard.content.spiritual') }}">
            @csrf
            @method('PUT')

            <div class="form-check form-switch mb-3">
              <input class="form-check-input" type="checkbox" name="spiritual_enabled" value="1" id="spiritualEnabled" {{ old('spiritual_enabled', $invitation->spiritual_enabled) ? 'checked' : '' }} />
              <label class="form-check-label small fw-semibold" for="spiritualEnabled">
                Tampilkan Section Ayat &amp; Rohani di Halaman Undangan
              </label>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-medium">Salam Pembuka / Judul Atas (opsional)</label>
              <input type="text" name="spiritual_title" id="spTitle" value="{{ old('spiritual_title', $invitation->spiritual_title) }}" class="form-control" placeholder="Contoh: بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ / Firman Tuhan / Om Swastyastu" />
            </div>

            <div class="mb-2">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label small fw-medium mb-0">Teks Ayat Asli (Bahasa Arab / Aksara Kitab — opsional)</label>
                <div class="form-check form-switch mb-0">
                  <input class="form-check-input" type="checkbox" name="spiritual_is_rtl" value="1" id="spRtl" {{ old('spiritual_is_rtl', $invitation->spiritual_is_rtl) ? 'checked' : '' }} />
                  <label class="form-check-label small text-muted" for="spRtl" style="font-size:0.74rem;">Format Arab (Kanan → Kiri)</label>
                </div>
              </div>
              <textarea name="spiritual_script" id="spScript" rows="3" class="form-control" dir="{{ old('spiritual_is_rtl', $invitation->spiritual_is_rtl) ? 'rtl' : 'ltr' }}" style="font-family:'Amiri', Georgia, serif; font-size:1.25rem; line-height:2;" placeholder="Masukkan teks ayat berbahasa Arab (atau kosongkan jika hanya memakai terjemahan)...">{{ old('spiritual_script', $invitation->spiritual_script) }}</textarea>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-medium">Terjemahan / Isi Ayat / Kutipan Doa</label>
              <textarea name="spiritual_translation" id="spTrans" rows="4" class="form-control" placeholder="Tuliskan terjemahan atau isi ayat suci...">{{ old('spiritual_translation', $invitation->spiritual_translation) }}</textarea>
            </div>

            <div class="mb-4">
              <label class="form-label small fw-medium">Sumber Surat / Pasal / Kitab</label>
              <input type="text" name="spiritual_source" id="spSource" value="{{ old('spiritual_source', $invitation->spiritual_source) }}" class="form-control" placeholder="Contoh: QS. Ar-Rum : 21 / 1 Korintus 13 : 4–7 / Rgveda X.85.42" />
            </div>

            <button type="submit" class="btn btn-clay px-4">
              <i class="bi bi-check2-circle me-1"></i> Simpan Section Ayat &amp; Rohani
            </button>
          </form>
        </div>
      </div>

      <!-- Live Preview -->
      <div class="col-lg-5">
        <div class="dash-card p-4 sticky-top text-center" style="top:86px; background:#faf8f4;">
          <div class="text-uppercase small text-muted mb-3" style="letter-spacing:0.18em; font-size:0.68rem;">Live Preview Tampilan Undangan</div>
          <div class="p-4 rounded-4 border bg-white">
            <div id="pvTitle" class="mb-2 fw-semibold" style="color:var(--clay); font-family:'Amiri', 'Cormorant Garamond', serif; font-size:1.2rem;">
              {{ $invitation->spiritual_title ?: 'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ' }}
            </div>
            <div id="pvScript" dir="{{ $invitation->spiritual_is_rtl ? 'rtl' : 'ltr' }}" class="my-3" style="font-family:'Amiri', Georgia, serif; font-size:1.45rem; line-height:2.15; color:#24201d;">
              {{ $invitation->spiritual_script }}
            </div>
            <div style="width:48px; height:1px; background:var(--clay); margin:0.9rem auto; opacity:0.5;"></div>
            <p id="pvTrans" class="small fst-italic text-muted mb-2" style="line-height:1.8;">
              "{{ $invitation->spiritual_translation }}"
            </p>
            <div id="pvSource" class="small fw-semibold" style="color:var(--clay); letter-spacing:0.08em;">
              — {{ $invitation->spiritual_source }} —
            </div>
          </div>
        </div>
      </div>
    </div>

    @include('dashboard.partials.section-bg-manager', [
      'section' => 'spiritual',
      'invitation' => $invitation,
      'returnTab' => 'spiritual',
    ])

    @push('scripts')
    <script>
      const SPIRITUAL_PRESETS = @json($spiritualPresets);
      function syncSpiritualPreview() {
        const title = document.getElementById('spTitle').value.trim();
        const script = document.getElementById('spScript').value.trim();
        const trans = document.getElementById('spTrans').value.trim();
        const src = document.getElementById('spSource').value.trim();
        const isRtl = document.getElementById('spRtl').checked;

        document.getElementById('spScript').dir = isRtl ? 'rtl' : 'ltr';
        document.getElementById('pvTitle').textContent = title;
        document.getElementById('pvTitle').style.display = title ? '' : 'none';
        const pvScript = document.getElementById('pvScript');
        pvScript.textContent = script;
        pvScript.dir = isRtl ? 'rtl' : 'ltr';
        pvScript.style.display = script ? '' : 'none';
        document.getElementById('pvTrans').textContent = trans ? `"${trans}"` : '';
        document.getElementById('pvSource').textContent = src ? `— ${src} —` : '';
      }
      function applySpiritualPreset(key) {
        const p = SPIRITUAL_PRESETS[key];
        if (!p) return;
        document.getElementById('spTitle').value = p.title || '';
        document.getElementById('spScript').value = p.script || '';
        document.getElementById('spRtl').checked = !!p.is_rtl;
        document.getElementById('spTrans').value = p.translation || '';
        document.getElementById('spSource').value = p.source || '';
        document.getElementById('spiritualEnabled').checked = true;
        syncSpiritualPreview();
      }
      ['spTitle', 'spScript', 'spTrans', 'spSource', 'spRtl'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('input', syncSpiritualPreview);
        if (el) el.addEventListener('change', syncSpiritualPreview);
      });
      syncSpiritualPreview();
    </script>
    @endpush
  @endif

  {{-- TAB 2: COUPLE / HOST PROFILE --}}
  @if ($activeTab === 'couple')
    <form method="POST" action="{{ route('dashboard.content.couple') }}" enctype="multipart/form-data">
      @csrf
      @method('PUT')
      @if (! $invitation->isWedding())
        <div class="dash-card p-4 mb-4">
          <h2 class="h6 fw-semibold mb-3"><i class="bi bi-person-badge me-1" style="color:var(--clay)"></i> Profil Penyelenggara / Tuan Rumah / Celebrant</h2>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label small fw-medium">Nama Penyelenggara / Host / Nama Ananda</label>
              <input type="text" name="host_name" value="{{ old('host_name', $invitation->host_name) }}" class="form-control" required />
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-medium">Jabatan / Peran / Orang Tua</label>
              <input type="text" name="host_role" value="{{ old('host_role', $invitation->host_role) }}" class="form-control" placeholder="Contoh: Dewan Direksi / Putra Bpk. Fulan & Ibu Fulanah" />
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-medium">Deskripsi / Bio Singkat</label>
              <textarea name="groom_bio" rows="3" class="form-control">{{ old('groom_bio', $invitation->groom_bio) }}</textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-medium">Foto Profil Host / Ananda</label>
              <input type="file" name="groom_photo" accept="image/*" class="form-control" />
              <div class="d-flex align-items-center gap-3 mt-2">
                <img src="{{ Invitation::resolveAsset($invitation->groom_photo, 'img/profile.jpg') }}" class="rounded-3 border" style="height:88px;width:88px;object-fit:cover;" alt="Host" />
                @if ($invitation->groom_photo && str_starts_with($invitation->groom_photo, 'uploads/'))
                  <button type="button" class="btn btn-outline-danger btn-sm" onclick="if(confirm('Hapus foto profil ini dan kembali ke default?')) document.getElementById('delPhotoGroom').submit();">
                    <i class="bi bi-trash me-1"></i> Hapus Foto
                  </button>
                @endif
              </div>
            </div>
          </div>
          <input type="hidden" name="groom_nickname" value="{{ $invitation->groom_nickname }}" />
          <input type="hidden" name="groom_full_name" value="{{ $invitation->groom_full_name }}" />
          <input type="hidden" name="bride_nickname" value="{{ $invitation->bride_nickname }}" />
          <input type="hidden" name="bride_full_name" value="{{ $invitation->bride_full_name }}" />
        </div>
      @else
      <div class="row g-4">
        <div class="col-lg-6">
          <div class="dash-card p-4 h-100">
            <h2 class="h6 fw-semibold mb-3">Mempelai Pria</h2>
            <div class="mb-3">
              <label class="form-label small fw-medium">Nama Panggilan</label>
              <input type="text" name="groom_nickname" value="{{ old('groom_nickname', $invitation->groom_nickname) }}" class="form-control" required />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Nama Lengkap + Gelar</label>
              <input type="text" name="groom_full_name" value="{{ old('groom_full_name', $invitation->groom_full_name) }}" class="form-control" required />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Nama Orang Tua (bin)</label>
              <input type="text" name="groom_parents" value="{{ old('groom_parents', $invitation->groom_parents) }}" class="form-control" placeholder="Bpk. Fulan &amp; Ibu Fulanah" />
              <div class="form-text">Akan otomatis ditampilkan sebagai <em>bin {{ $invitation->groom_parents ?: 'Bpk. Fulan & Ibu Fulanah' }}</em>.</div>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Bio Singkat</label>
              <textarea name="groom_bio" rows="3" class="form-control">{{ old('groom_bio', $invitation->groom_bio) }}</textarea>
            </div>
            <div class="mb-2">
              <label class="form-label small fw-medium">Foto Profil Pria</label>
              <input type="file" name="groom_photo" accept="image/*" class="form-control" />
              <div class="d-flex align-items-center gap-3 mt-2">
                <img src="{{ Invitation::resolveAsset($invitation->groom_photo, 'img/profile.jpg') }}" class="rounded-3 border" style="height:88px;width:72px;object-fit:cover;" alt="Pria" />
                @if ($invitation->groom_photo && str_starts_with($invitation->groom_photo, 'uploads/'))
                  <button type="button" class="btn btn-outline-danger btn-sm" onclick="if(confirm('Hapus foto Mempelai Pria ini dan kembali ke default?')) document.getElementById('delPhotoGroom').submit();">
                    <i class="bi bi-trash me-1"></i> Hapus Foto
                  </button>
                @endif
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="dash-card p-4 h-100">
            <h2 class="h6 fw-semibold mb-3">Mempelai Wanita</h2>
            <div class="mb-3">
              <label class="form-label small fw-medium">Nama Panggilan</label>
              <input type="text" name="bride_nickname" value="{{ old('bride_nickname', $invitation->bride_nickname) }}" class="form-control" required />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Nama Lengkap + Gelar</label>
              <input type="text" name="bride_full_name" value="{{ old('bride_full_name', $invitation->bride_full_name) }}" class="form-control" required />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Nama Orang Tua (binti)</label>
              <input type="text" name="bride_parents" value="{{ old('bride_parents', $invitation->bride_parents) }}" class="form-control" placeholder="Bpk. Fulan &amp; Ibu Fulanah" />
              <div class="form-text">Akan otomatis ditampilkan sebagai <em>binti {{ $invitation->bride_parents ?: 'Bpk. Fulan & Ibu Fulanah' }}</em>.</div>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Bio Singkat</label>
              <textarea name="bride_bio" rows="3" class="form-control">{{ old('bride_bio', $invitation->bride_bio) }}</textarea>
            </div>
            <div class="mb-2">
              <label class="form-label small fw-medium">Foto Profil Wanita</label>
              <input type="file" name="bride_photo" accept="image/*" class="form-control" />
              <div class="d-flex align-items-center gap-3 mt-2">
                <img src="{{ Invitation::resolveAsset($invitation->bride_photo, 'img/profile (1).jpeg') }}" class="rounded-3 border" style="height:88px;width:72px;object-fit:cover;" alt="Wanita" />
                @if ($invitation->bride_photo && str_starts_with($invitation->bride_photo, 'uploads/'))
                  <button type="button" class="btn btn-outline-danger btn-sm" onclick="if(confirm('Hapus foto Mempelai Wanita ini dan kembali ke default?')) document.getElementById('delPhotoBride').submit();">
                    <i class="bi bi-trash me-1"></i> Hapus Foto
                  </button>
                @endif
              </div>
            </div>
          </div>
        </div>
      </div>
      @endif
      <div class="mt-4">
        <button type="submit" class="btn btn-clay px-4">{{ $invitation->isWedding() ? 'Simpan Data Mempelai' : 'Simpan Profil Acara & Host' }}</button>
      </div>
    </form>

    <form id="delPhotoGroom" method="POST" action="{{ route('dashboard.content.photo.destroy', 'groom_photo') }}" class="d-none">
      @csrf
      @method('DELETE')
    </form>
    <form id="delPhotoBride" method="POST" action="{{ route('dashboard.content.photo.destroy', 'bride_photo') }}" class="d-none">
      @csrf
      @method('DELETE')
    </form>

    @if ($invitation->isWedding())
      @php
        $prewedList = $invitation->couplePrewedPhotos();
        $prewedCount = count($prewedList);
      @endphp
      <div class="dash-card p-4 mt-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
          <div>
            <h3 class="h6 fw-semibold mb-1">
              <i class="bi bi-camera2 me-1" style="color:var(--clay)"></i>
              Foto Pre-Wedding Pasangan di Section Mempelai (Opsional)
            </h3>
            <p class="small text-muted mb-0">
              Tampil sebagai kolase editorial <strong>The Couple</strong> tepat sebelum Walimatul Ursy / profil mempelai. Boleh dikosongkan jika tidak ingin ditampilkan; maksimal <strong>3 foto</strong>.
            </p>
          </div>
          <span class="badge rounded-pill {{ $prewedCount > 0 ? 'text-bg-success' : 'text-bg-light border text-muted' }}">
            {{ $prewedCount }} / 3 Foto
          </span>
        </div>

        @if ($prewedCount > 0)
          <div class="row g-3 mb-3">
            @foreach ($prewedList as $pwIdx => $pw)
              <div class="col-6 col-md-4">
                <div class="border rounded-4 overflow-hidden bg-white h-100 d-flex flex-column">
                  <div class="position-relative bg-light" style="aspect-ratio:4/5; overflow:hidden;">
                    <img src="{{ $pw['url'] }}" alt="{{ $pw['caption'] ?: 'Pre-Wedding ' . ($pwIdx + 1) }}" class="w-100 h-100 object-fit-cover" />
                    <span class="position-absolute top-0 start-0 m-2 px-2 py-0.5 rounded-pill text-white" style="font-size:0.68rem; background:rgba(20,18,16,0.68);">
                      0{{ $pwIdx + 1 }}
                    </span>
                  </div>
                  <div class="p-2 d-flex align-items-center justify-content-between gap-2 mt-auto">
                    <span class="small text-muted text-truncate">{{ $pw['caption'] ?: 'Tanpa keterangan' }}</span>
                    <form method="POST" action="{{ route('dashboard.content.couple-prewed.destroy', $pwIdx) }}" onsubmit="return confirm('Hapus foto pre-wedding ini?')">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size:0.74rem;">
                        <i class="bi bi-trash me-1"></i>Hapus
                      </button>
                    </form>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        @endif

        @if ($prewedCount < 3)
          <form method="POST" action="{{ route('dashboard.content.couple-prewed.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="row g-2 align-items-end">
              <div class="col-md-5">
                <label class="form-label small fw-medium mb-1">Pilih Foto Pre-Wed (sisa {{ 3 - $prewedCount }} slot)</label>
                <input type="file" name="photos[]" accept="image/*" multiple class="form-control form-control-sm" required />
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-medium mb-1">Keterangan Singkat (opsional)</label>
                <input type="text" name="caption" maxlength="80" class="form-control form-control-sm" placeholder="Contoh: Golden Hour / The Prelude" />
              </div>
              <div class="col-md-3 d-grid">
                <button type="submit" class="btn btn-clay btn-sm">
                  <i class="bi bi-upload me-1"></i> Tambah Foto Pre-Wed
                </button>
              </div>
            </div>
            <div class="form-text" style="font-size:0.74rem;">
              Maksimal 3 foto total (maks. 8MB/foto). Disarankan foto portrait/vertikal agar komposisi editorial terlihat maksimal.
            </div>
          </form>
        @else
          <div class="alert alert-light border small mb-0 py-2">
            <i class="bi bi-check-circle-fill text-success me-1"></i>
            Sudah mencapai batas maksimal <strong>3 foto</strong>. Hapus salah satu foto di atas jika ingin menggantinya.
          </div>
        @endif
      </div>
    @endif

    @include('dashboard.partials.section-bg-manager', [
      'section' => 'couple',
      'invitation' => $invitation,
      'returnTab' => 'couple',
    ])
  @endif

  {{-- TAB 3: EVENT & MAPS --}}
  @if ($activeTab === 'event')
    <div class="dash-card p-4">
      <h2 class="h6 fw-semibold mb-3">Jadwal Akad Nikah, Resepsi &amp; Peta Lokasi</h2>
      <form method="POST" action="{{ route('dashboard.content.event') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="row g-4">
          <div class="col-md-6">
            <h3 class="small text-uppercase fw-bold text-muted">Sesi 1: Akad Nikah</h3>
            <div class="mb-2">
              <label class="form-label small">Judul Sesi</label>
              <input type="text" name="akad_title" value="{{ old('akad_title', $invitation->akad_title) }}" class="form-control" required />
            </div>
            <div class="mb-2">
              <label class="form-label small">Hari &amp; Tanggal</label>
              <input type="text" name="akad_date" value="{{ old('akad_date', $invitation->akad_date) }}" class="form-control" placeholder="Sabtu, 16 Januari 2027" />
            </div>
            <div class="mb-2">
              <label class="form-label small">Jam</label>
              <input type="text" name="akad_time" value="{{ old('akad_time', $invitation->akad_time) }}" class="form-control" placeholder="08.00 – 10.00 WIB" />
            </div>
            <div class="mb-2">
              <label class="form-label small">Catatan</label>
              <textarea name="akad_note" rows="2" class="form-control">{{ old('akad_note', $invitation->akad_note) }}</textarea>
            </div>
          </div>

          <div class="col-md-6">
            <h3 class="small text-uppercase fw-bold text-muted">Sesi 2: Resepsi</h3>
            <div class="mb-2">
              <label class="form-label small">Judul Sesi</label>
              <input type="text" name="resepsi_title" value="{{ old('resepsi_title', $invitation->resepsi_title) }}" class="form-control" required />
            </div>
            <div class="mb-2">
              <label class="form-label small">Hari &amp; Tanggal</label>
              <input type="text" name="resepsi_date" value="{{ old('resepsi_date', $invitation->resepsi_date) }}" class="form-control" />
            </div>
            <div class="mb-2">
              <label class="form-label small">Jam</label>
              <input type="text" name="resepsi_time" value="{{ old('resepsi_time', $invitation->resepsi_time) }}" class="form-control" />
            </div>
            <div class="mb-2">
              <label class="form-label small">Catatan</label>
              <textarea name="resepsi_note" rows="2" class="form-control">{{ old('resepsi_note', $invitation->resepsi_note) }}</textarea>
            </div>
          </div>

          <div class="col-12 border-top pt-3">
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label small fw-medium">Alamat Lengkap Gedung / Kediaman</label>
                <textarea name="venue_address" rows="2" class="form-control">{{ old('venue_address', $invitation->venue_address) }}</textarea>
              </div>
              @if ($canMaps)
                <div class="col-md-6">
                  <label class="form-label small fw-medium">Link Tombol Google Maps</label>
                  <input type="url" name="maps_url" value="{{ old('maps_url', $invitation->maps_url) }}" class="form-control" placeholder="https://maps.app.goo.gl/..." />
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-medium">Background Section Informasi Acara</label>
                  <div class="p-2.5 rounded-3 border bg-light d-flex align-items-center justify-content-between gap-2">
                    <span class="small text-muted">Upload 1 atau banyak foto (animasi fade) di panel bawah halaman ini.</span>
                    <a href="#section-bg-info" class="btn btn-outline-secondary btn-sm rounded-pill px-3 flex-shrink-0">
                      <i class="bi bi-images me-1"></i> Kelola ↓
                    </a>
                  </div>
                </div>
                <div class="col-12">
                  <label class="form-label small fw-medium">Google Maps Embed URL (boleh tempel langsung kode &lt;iframe&gt;)</label>
                  <textarea name="maps_embed_url" rows="2" class="form-control">{{ old('maps_embed_url', $invitation->maps_embed_url) }}</textarea>
                </div>
              @else
                <div class="col-md-6">
                  <label class="form-label small fw-medium">Peta Lokasi &amp; Google Maps</label>
                  @include('dashboard.partials.feature-locked', [
                    'invitation' => $invitation,
                    'compact' => true,
                    'title' => 'Google Maps & Navigasi Terkunci',
                    'description' => "Peta interaktif & tombol navigasi Google Maps tidak aktif pada paket {$invitation->packageName()}.",
                  ])
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-medium">Background Section Informasi Acara</label>
                  <div class="p-2.5 rounded-3 border bg-light d-flex align-items-center justify-content-between gap-2">
                    <span class="small text-muted">Upload 1 atau banyak foto (animasi fade) di panel bawah halaman ini.</span>
                    <a href="#section-bg-info" class="btn btn-outline-secondary btn-sm rounded-pill px-3 flex-shrink-0">
                      <i class="bi bi-images me-1"></i> Kelola ↓
                    </a>
                  </div>
                </div>
              @endif
            </div>
          </div>

          <!-- RUNDOWN / SUSUNAN ACARA (Tampil di Tema Resmi, Pesta & Syukuran) -->
          @php $agendaRows = array_values($invitation->event_agenda ?? []); @endphp
          <div class="col-12 border-top pt-3">
            @if ($canStory)
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                  <h3 class="small text-uppercase fw-bold text-muted mb-0">Susunan Acara / Rundown Detail (opsional)</h3>
                  <div class="text-muted" style="font-size:0.75rem;">Tampil rapi sebagai timeline pada tema <strong>Resmi &amp; Korporat</strong>, <strong>Pesta</strong>, dan <strong>Aqiqah &amp; Syukuran</strong>.</div>
                </div>
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="addAgendaRow()">
                  <i class="bi bi-plus-lg me-1"></i> Tambah Baris Rundown
                </button>
              </div>
              <div id="agendaRowsWrap" class="d-flex flex-column gap-2">
                @foreach ($agendaRows as $ag)
                  <div class="row g-2 align-items-center border rounded-3 p-2 bg-light agenda-row">
                    <div class="col-md-2">
                      <input type="text" name="agenda_times[]" value="{{ $ag['time'] ?? '' }}" class="form-control form-control-sm" placeholder="19.00 – 20.00 WIB" />
                    </div>
                    <div class="col-md-3">
                      <input type="text" name="agenda_titles[]" value="{{ $ag['title'] ?? '' }}" class="form-control form-control-sm" placeholder="Judul Sesi / Acara" />
                    </div>
                    <div class="col-md-3">
                      <input type="text" name="agenda_speakers[]" value="{{ $ag['speaker'] ?? '' }}" class="form-control form-control-sm" placeholder="Pembicara / Lokasi Ruangan" />
                    </div>
                    <div class="col-md-3">
                      <input type="text" name="agenda_notes[]" value="{{ $ag['note'] ?? '' }}" class="form-control form-control-sm" placeholder="Catatan singkat" />
                    </div>
                    <div class="col-md-1 text-end">
                      <button type="button" class="btn btn-outline-danger btn-sm" onclick="this.closest('.agenda-row').remove()" title="Hapus"><i class="bi bi-x-lg"></i></button>
                    </div>
                  </div>
                @endforeach
              </div>
            @else
              @include('dashboard.partials.feature-locked', [
                'invitation' => $invitation,
                'compact' => true,
                'title' => 'Rundown & Highlight Acara Terkunci',
                'description' => "Fitur Kisah, Highlight & Rundown tidak aktif pada paket {$invitation->packageName()}.",
              ])
            @endif
          </div>
        </div>
        <div class="mt-4">
          <button type="submit" class="btn btn-clay px-4">Simpan Jadwal, Rundown &amp; Lokasi</button>
        </div>
      </form>
      <form id="delPhotoInfoBg" method="POST" action="{{ route('dashboard.content.photo.destroy', 'info_bg_photo') }}" class="d-none">
        @csrf
        @method('DELETE')
      </form>
    </div>

    <script>
      function addAgendaRow() {
        const wrap = document.getElementById('agendaRowsWrap');
        if (!wrap) return;
        const row = document.createElement('div');
        row.className = 'row g-2 align-items-center border rounded-3 p-2 bg-light agenda-row';
        row.innerHTML =
          '<div class="col-md-2"><input type="text" name="agenda_times[]" class="form-control form-control-sm" placeholder="19.00 – 20.00 WIB" /></div>' +
          '<div class="col-md-3"><input type="text" name="agenda_titles[]" class="form-control form-control-sm" placeholder="Judul Sesi / Acara" /></div>' +
          '<div class="col-md-3"><input type="text" name="agenda_speakers[]" class="form-control form-control-sm" placeholder="Pembicara / Lokasi Ruangan" /></div>' +
          '<div class="col-md-3"><input type="text" name="agenda_notes[]" class="form-control form-control-sm" placeholder="Catatan singkat" /></div>' +
          '<div class="col-md-1 text-end"><button type="button" class="btn btn-outline-danger btn-sm" onclick="this.closest(\'.agenda-row\').remove()" title="Hapus"><i class="bi bi-x-lg"></i></button></div>';
        wrap.appendChild(row);
      }
    </script>

    <!-- DRESSCODE ACARA: PILIHAN WARNA & FOTO CONTOH -->
    @php
      $dcColors = $invitation->dresscode_colors ?: Invitation::dresscodePalettes()['earth_tone']['colors'];
      $dcPhotos = array_values($invitation->dresscode_photos ?? []);
    @endphp
    <div class="dash-card p-4 mt-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h2 class="h6 fw-semibold mb-0"><i class="bi bi-stars me-1" style="color:var(--clay)"></i> Dresscode Acara (Pilihan Warna &amp; Foto Contoh)</h2>
          <p class="small text-muted mb-0">Tampil di dalam section <strong>Informasi Acara</strong> pada semua {{ count($themes) }} tema undangan.</p>
        </div>
      </div>

      <!-- 1-Click Color Palette Presets -->
      <div class="p-3 rounded-4 border mb-3" style="background:#faf8f4;">
        <div class="small fw-semibold mb-2"><i class="bi bi-palette2 me-1" style="color:var(--clay)"></i> Preset Palet Warna Cepat (1-Klik):</div>
        <div class="d-flex flex-wrap gap-1.5">
          @foreach ($dresscodePalettes as $pKey => $pal)
            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size:0.75rem;" onclick="applyDresscodePalette('{{ $pKey }}')">
              @foreach (array_slice($pal['colors'], 0, 3) as $sw)
                <span class="rounded-circle border" style="width:10px;height:10px;display:inline-block;background:{{ $sw['hex'] }}"></span>
              @endforeach
              <span>{{ $pal['label'] }}</span>
            </button>
          @endforeach
        </div>
      </div>

      <form method="POST" action="{{ route('dashboard.content.dresscode') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" name="dresscode_enabled" value="1" id="dcEnabled" {{ old('dresscode_enabled', $invitation->dresscode_enabled) ? 'checked' : '' }} />
          <label class="form-check-label small fw-semibold" for="dcEnabled">Tampilkan Dresscode di Bagian Informasi Acara</label>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-5">
            <label class="form-label small fw-medium">Judul / Tema Dresscode</label>
            <input type="text" name="dresscode_title" id="dcTitle" value="{{ old('dresscode_title', $invitation->dresscode_title) }}" class="form-control" placeholder="Earth Tone & Warm Pastel" />
          </div>
          <div class="col-md-7">
            <label class="form-label small fw-medium">Catatan / Arahan Busana</label>
            <input type="text" name="dresscode_note" id="dcNote" value="{{ old('dresscode_note', $invitation->dresscode_note) }}" class="form-control" placeholder="Mohon mengenakan busana bernuansa Earth Tone / Pastel..." />
          </div>
        </div>

        <!-- Dynamic Color Swatches -->
        <div class="mb-4">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <label class="form-label small fw-semibold mb-0">Pilihan Warna Dresscode</label>
            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-0" style="font-size:0.75rem;" onclick="addDresscodeColorRow('#C59B76', 'Warna Baru')">
              <i class="bi bi-plus-lg"></i> Tambah Warna
            </button>
          </div>
          <div id="dcColorRows" class="row g-2">
            @foreach ($dcColors as $c)
              <div class="col-sm-6 col-md-4 dc-color-item">
                <div class="d-flex align-items-center gap-2 p-2 rounded-3 border bg-light">
                  <input type="color" name="color_hexes[]" value="{{ $c['hex'] ?? '#E8DCCB' }}" class="form-control form-control-color p-0 border-0" style="width:36px;height:32px;" />
                  <input type="text" name="color_names[]" value="{{ $c['name'] ?? '' }}" class="form-control form-control-sm" placeholder="Nama warna" />
                  <button type="button" class="btn btn-outline-danger btn-sm py-0 px-1.5" onclick="this.closest('.dc-color-item').remove()" title="Hapus warna"><i class="bi bi-x"></i></button>
                </div>
              </div>
            @endforeach
          </div>
        </div>

        <!-- Reference Outfit Photos -->
        <div class="mb-4 border-top pt-3">
          <label class="form-label small fw-semibold">Foto Contoh / Inspirasi Dresscode ({{ count($dcPhotos) }} foto)</label>
          <div class="row g-3 mb-3">
            @foreach ($dcPhotos as $pIdx => $photo)
              <div class="col-6 col-md-4 col-lg-3">
                <div class="border rounded-4 overflow-hidden bg-light h-100 d-flex flex-column">
                  <div class="position-relative" style="aspect-ratio:3/4; overflow:hidden;">
                    <img src="{{ Invitation::resolveAsset($photo['path'] ?? '') }}" alt="{{ $photo['caption'] ?? 'Dresscode' }}" class="w-100 h-100 object-fit-cover" />
                    <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-2 py-0 px-1.5" onclick="if(confirm('Hapus foto contoh dresscode ini?')) document.getElementById('delDcPhoto{{ $pIdx }}').submit();" title="Hapus foto">
                      <i class="bi bi-trash"></i>
                    </button>
                  </div>
                  <div class="p-2">
                    <input type="text" name="photo_captions[{{ $pIdx }}]" value="{{ $photo['caption'] ?? '' }}" class="form-control form-control-sm" style="font-size:0.74rem;" placeholder="Keterangan contoh..." />
                  </div>
                </div>
              </div>
            @endforeach
          </div>

          <div class="row g-2 align-items-end p-3 rounded-3 bg-light border">
            <div class="col-md-6">
              <label class="form-label small fw-medium mb-1">Upload Tambah Foto Contoh (bisa pilih beberapa foto sekaligus)</label>
              <input type="file" name="new_dresscode_photos[]" accept="image/*" multiple class="form-control form-control-sm" />
            </div>
            <div class="col-md-6">
              <label class="form-label small fw-medium mb-1">Keterangan untuk Foto Baru (opsional)</label>
              <input type="text" name="new_photo_caption" class="form-control form-control-sm" placeholder="Contoh: Kebaya / Batik Earth Tone" />
            </div>
          </div>
        </div>

        <button type="submit" class="btn btn-clay px-4">
          <i class="bi bi-check2-circle me-1"></i> Simpan Dresscode &amp; Foto Contoh
        </button>
      </form>

      @foreach ($dcPhotos as $pIdx => $photo)
        <form id="delDcPhoto{{ $pIdx }}" method="POST" action="{{ route('dashboard.content.dresscode.photo.destroy', $pIdx) }}" class="d-none">
          @csrf
          @method('DELETE')
        </form>
      @endforeach
    </div>

    @include('dashboard.partials.section-bg-manager', [
      'section' => 'info',
      'invitation' => $invitation,
      'returnTab' => 'event',
    ])

    @push('scripts')
    <script>
      const DRESSCODE_PALETTES = @json($dresscodePalettes);
      function addDresscodeColorRow(hex, name) {
        const wrap = document.getElementById('dcColorRows');
        const col = document.createElement('div');
        col.className = 'col-sm-6 col-md-4 dc-color-item';
        col.innerHTML = `<div class="d-flex align-items-center gap-2 p-2 rounded-3 border bg-light"><input type="color" name="color_hexes[]" class="form-control form-control-color p-0 border-0" style="width:36px;height:32px;" /><input type="text" name="color_names[]" class="form-control form-control-sm" placeholder="Nama warna" /><button type="button" class="btn btn-outline-danger btn-sm py-0 px-1.5" onclick="this.closest('.dc-color-item').remove()"><i class="bi bi-x"></i></button></div>`;
        col.querySelector('input[type="color"]').value = hex || '#E8DCCB';
        col.querySelector('input[type="text"]').value = name || '';
        wrap.appendChild(col);
      }
      function applyDresscodePalette(key) {
        const pal = DRESSCODE_PALETTES[key];
        if (!pal) return;
        document.getElementById('dcTitle').value = pal.title || '';
        document.getElementById('dcNote').value = pal.note || '';
        document.getElementById('dcEnabled').checked = true;
        const wrap = document.getElementById('dcColorRows');
        wrap.innerHTML = '';
        (pal.colors || []).forEach((c) => addDresscodeColorRow(c.hex, c.name));
      }
    </script>
    @endpush
  @endif

  {{-- TAB 4: OUR STORY (DYNAMIC BLUR BACKGROUNDS) --}}
  @if ($activeTab === 'story')
    @if (! $canStory)
      @include('dashboard.partials.feature-locked', [
        'invitation' => $invitation,
        'title' => 'Fitur Kisah / Highlight Acara Tidak Aktif',
        'description' => "Section Our Story / Highlight Acara tidak diaktifkan pada paket {$invitation->packageName()} sesuai pengaturan Harga & Paket.",
      ])
    @else
      <div class="row g-4">
      <div class="col-lg-5">
        <div class="dash-card p-4">
          <h2 class="h6 fw-semibold mb-2">Tambah Bab Our Story</h2>
          <p class="small text-muted mb-3">Foto yang diunggah pada setiap bab akan otomatis tampil tajam di bingkai dan menjadi background blur dinamis saat tamu mengklik bab tersebut.</p>
          <form method="POST" action="{{ route('dashboard.stories.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="mb-3">
              <label class="form-label small fw-medium">Judul Bab (contoh: Pertama Bertemu)</label>
              <input type="text" name="title" class="form-control" required />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Tanggal / Tahun</label>
              <input type="text" name="event_date" class="form-control" placeholder="1 Juni 2023" />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Cerita Singkat</label>
              <textarea name="body" rows="3" class="form-control" required></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Foto Momen (untuk bingkai &amp; background blur)</label>
              <input type="file" name="photo" accept="image/*" class="form-control" />
            </div>
            <button type="submit" class="btn btn-clay w-100">Tambah Bab Cerita</button>
          </form>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="d-flex flex-column gap-3">
          @foreach ($invitation->stories as $idx => $st)
            <div class="dash-card p-3 p-lg-4">
              <div class="d-flex align-items-start gap-3">
                <div class="flex-shrink-0 text-center">
                  <img src="{{ Invitation::resolveAsset($st->photo_path) }}" alt="{{ $st->title }}" class="rounded-3 border d-block" style="width:76px;height:96px;object-fit:cover;" />
                  @if ($st->photo_path && str_starts_with($st->photo_path, 'uploads/'))
                    <form method="POST" action="{{ route('dashboard.stories.photo.destroy', $st) }}" class="mt-1" onsubmit="return confirm('Hapus foto bab cerita ini?')">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-1.5 w-100" style="font-size:0.68rem;">
                        <i class="bi bi-trash"></i> Hapus
                      </button>
                    </form>
                  @endif
                </div>
                <div class="flex-grow-1">
                  <form method="POST" action="{{ route('dashboard.stories.update', $st) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="row g-2 mb-2">
                      <div class="col-sm-7">
                        <input type="text" name="title" value="{{ $st->title }}" class="form-control form-control-sm fw-semibold" required />
                      </div>
                      <div class="col-sm-5">
                        <input type="text" name="event_date" value="{{ $st->event_date }}" class="form-control form-control-sm" placeholder="Tanggal" />
                      </div>
                      <div class="col-12">
                        <textarea name="body" rows="2" class="form-control form-control-sm" required>{{ $st->body }}</textarea>
                      </div>
                      <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <input type="file" name="photo" accept="image/*" class="form-control form-control-sm w-auto" />
                        <button type="submit" class="btn btn-clay btn-sm px-3">Simpan Bab #{{ $idx + 1 }}</button>
                      </div>
                    </div>
                  </form>
                  <form method="POST" action="{{ route('dashboard.stories.destroy', $st) }}" class="mt-1" onsubmit="return confirm('Hapus bab cerita ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-link text-danger btn-sm p-0 text-decoration-none">Hapus bab</button>
                  </form>
                </div>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </div>
    @endif
  @endif

  {{-- TAB 5: VIDEO & GALLERY --}}
  @if ($activeTab === 'media')
    @if (! $canVideo)
      <div class="mb-4">
        @include('dashboard.partials.feature-locked', [
          'invitation' => $invitation,
          'title' => 'Fitur Video Teaser / Highlight Tidak Aktif',
          'description' => "Section Video YouTube tidak diaktifkan pada paket {$invitation->packageName()} sesuai pengaturan Harga & Paket.",
        ])
      </div>
    @else
    <div class="dash-card p-4 mb-4">
      <h2 class="h6 fw-semibold mb-3">Section Video Pre-Wedding (YouTube)</h2>
      <form method="POST" action="{{ route('dashboard.content.video') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label small fw-medium">Judul Section Video</label>
            <input type="text" name="video_title" value="{{ old('video_title', $invitation->video_title) }}" class="form-control" />
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-medium">Link YouTube atau YouTube Video ID</label>
            <input type="text" name="video_youtube_input" value="{{ old('video_youtube_input', $invitation->video_youtube_id) }}" class="form-control" placeholder="https://youtu.be/xxxxx atau xxxxx" />
            <div class="form-text">Kosongkan jika ingin menyembunyikan section Video.</div>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-medium">Deskripsi Singkat Video</label>
            <input type="text" name="video_caption" value="{{ old('video_caption', $invitation->video_caption) }}" class="form-control" />
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-medium">Foto Poster / Thumbnail Video</label>
            <input type="file" name="video_poster_photo" accept="image/*" class="form-control" />
            @if ($invitation->video_poster_photo && str_starts_with($invitation->video_poster_photo, 'uploads/'))
              <div class="d-flex align-items-center gap-3 mt-2">
                <img src="{{ Invitation::resolveAsset($invitation->video_poster_photo) }}" alt="Video Poster" class="rounded-3 border" style="height:68px; width:110px; object-fit:cover;" />
                <button type="button" class="btn btn-outline-danger btn-sm" onclick="if(confirm('Hapus foto poster video ini?')) document.getElementById('delPhotoVideoPoster').submit();">
                  <i class="bi bi-trash me-1"></i> Hapus Foto
                </button>
              </div>
            @endif
          </div>
        </div>
        <button type="submit" class="btn btn-clay mt-3 px-4">Simpan Pengaturan Video</button>
      </form>
      <form id="delPhotoVideoPoster" method="POST" action="{{ route('dashboard.content.photo.destroy', 'video_poster_photo') }}" class="d-none">
        @csrf
        @method('DELETE')
      </form>
    </div>
    @endif

    @if (! $canGallery)
      @include('dashboard.partials.feature-locked', [
        'invitation' => $invitation,
        'title' => 'Fitur Galeri Foto Acara Tidak Aktif',
        'description' => "Section Galeri Foto tidak diaktifkan pada paket {$invitation->packageName()} sesuai pengaturan Harga & Paket.",
      ])
    @else
    <div class="dash-card p-4">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h6 fw-semibold mb-0">Galeri Foto Pre-Wedding / Acara</h2>
        @if ($galleryLimit !== null)
          <span class="badge rounded-pill {{ $galleryFull ? 'text-bg-warning' : 'text-bg-light border' }}">
            Kuota Paket: {{ $galleryCount }} / {{ $galleryLimit }} foto
          </span>
        @endif
      </div>
      @if ($galleryFull)
        <div class="alert alert-warning small py-2 rounded-3 mb-4">
          <i class="bi bi-exclamation-triangle me-1"></i> Batas maksimal <strong>{{ $galleryLimit }} foto galeri</strong> pada paket <strong>{{ $invitation->packageName() }}</strong> sudah tercapai. Hapus foto lama jika ingin mengganti.
        </div>
      @else
        <form method="POST" action="{{ route('dashboard.galleries.store') }}" enctype="multipart/form-data" class="row g-2 align-items-end mb-4">
          @csrf
          <div class="col-md-5">
            <label class="form-label small">Upload Foto Baru</label>
            <input type="file" name="photo" accept="image/*" class="form-control" required />
          </div>
          <div class="col-md-5">
            <label class="form-label small">Caption (opsional)</label>
            <input type="text" name="caption" class="form-control" placeholder="Contoh: Golden Hour" />
          </div>
          <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-clay">Upload</button>
          </div>
        </form>
      @endif

      <div class="row g-3">
        @foreach ($invitation->galleries as $item)
          <div class="col-6 col-md-4 col-lg-3">
            <div class="border rounded-4 overflow-hidden bg-white h-100 d-flex flex-column">
              <img src="{{ Invitation::resolveAsset($item->photo_path) }}" alt="{{ $item->caption }}" class="w-100" style="height:170px; object-fit:cover;" />
              <div class="p-2 d-flex align-items-center justify-content-between gap-2">
                <span class="small text-truncate">{{ $item->caption ?: 'Foto' }}</span>
                <form method="POST" action="{{ route('dashboard.galleries.destroy', $item) }}" onsubmit="return confirm('Hapus foto ini?')">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2"><i class="bi bi-trash"></i></button>
                </form>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    </div>

    @include('dashboard.partials.section-bg-manager', [
      'section' => 'gallery',
      'invitation' => $invitation,
      'returnTab' => 'media',
    ])
    @endif
  @endif

  {{-- TAB 6: GIFTS --}}
  @if ($activeTab === 'gifts')
    @if (! $canGifts)
      @include('dashboard.partials.feature-locked', [
        'invitation' => $invitation,
        'title' => 'Fitur Amplop Digital & QRIS Tidak Aktif',
        'description' => "Fitur Amplop Digital (Transfer Bank & QRIS) tidak diaktifkan pada paket {$invitation->packageName()} sesuai pengaturan Harga & Paket.",
      ])
    @else
    <div class="row g-4">
      <div class="col-lg-5">
        <div class="dash-card p-4">
          <h2 class="h6 fw-semibold mb-3">Tambah Rekening / QRIS Hadiah</h2>
          <form method="POST" action="{{ route('dashboard.gifts.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="mb-3">
              <label class="form-label small fw-medium">Nama Bank / E-Wallet</label>
              <input type="text" name="bank_name" class="form-control" placeholder="BCA / MANDIRI / GOPAY / QRIS" required />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Nomor Rekening (kosongkan jika hanya QR)</label>
              <input type="text" name="account_number" class="form-control" placeholder="1234567890" />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Atas Nama</label>
              <input type="text" name="account_holder" class="form-control" placeholder="NAMA PEMILIK REKENING" />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Gambar QRIS / Saweria (opsional)</label>
              <input type="file" name="qr_image" accept="image/*" class="form-control" />
            </div>
            <button type="submit" class="btn btn-clay w-100">Tambah Hadiah Digital</button>
          </form>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="dash-card p-4">
          <h2 class="h6 fw-semibold mb-3">Daftar Rekening &amp; QR Aktif</h2>
          <div class="d-flex flex-column gap-3">
            @forelse ($invitation->gifts as $gift)
              <div class="border rounded-4 p-3 d-flex align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                  @if ($gift->qr_image_path)
                    <img src="{{ Invitation::resolveAsset($gift->qr_image_path) }}" alt="QR" class="rounded border" style="width:58px;height:58px;object-fit:contain;" />
                  @endif
                  <div>
                    <span class="badge rounded-pill" style="background:var(--clay-soft); color:var(--clay)">{{ $gift->bank_name }}</span>
                    @if ($gift->account_number)
                      <div class="fw-bold mt-1">{{ $gift->account_number }}</div>
                    @endif
                    <div class="small text-muted">{{ $gift->account_holder }}</div>
                  </div>
                </div>
                <form method="POST" action="{{ route('dashboard.gifts.destroy', $gift) }}" onsubmit="return confirm('Hapus rekening ini?')">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                </form>
              </div>
            @empty
              <p class="small text-muted mb-0">Belum ada rekening hadiah ditambahkan.</p>
            @endforelse
          </div>
        </div>
      </div>
    </div>

    @include('dashboard.partials.section-bg-manager', [
      'section' => 'gifts',
      'invitation' => $invitation,
      'returnTab' => 'gifts',
    ])
    @endif
  @endif

  {{-- TAB 7: TERIMA KASIH & BACKGROUND MULTI-FOTO (FADE) --}}
  @if ($activeTab === 'closing')
    @php $cl = $invitation->closingData(); @endphp
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="dash-card p-4">
          <h2 class="h6 fw-semibold mb-1"><i class="bi bi-heart-fill me-1" style="color:var(--clay)"></i> Konten Section Terima Kasih (Penutup)</h2>
          <p class="small text-muted mb-3">
            Semua teks di bawah dapat diedit bebas dan tampil elegan pada bagian penutup undangan pernikahan Anda.
          </p>

          <form method="POST" action="{{ route('dashboard.content.closing') }}">
            @csrf
            @method('PUT')

            <div class="form-check form-switch mb-3">
              <input class="form-check-input" type="checkbox" name="closing_enabled" value="1" id="closingEnabled" {{ old('closing_enabled', $cl['enabled']) ? 'checked' : '' }} />
              <label class="form-check-label small fw-semibold" for="closingEnabled">
                Tampilkan Section Terima Kasih Lengkap di Halaman Undangan
              </label>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-medium">Teks Besar (Judul Utama)</label>
              <input type="text" name="closing_heading" id="clHeading" value="{{ old('closing_heading', $cl['heading']) }}" class="form-control" placeholder="Terima Kasih atas Doa &amp; Kehadiran Anda" />
            </div>

            <div class="mb-3">
              <label class="form-label small fw-medium">Kalimat / Paragraf Ucapan</label>
              <textarea name="closing_body" id="clBody" rows="3" class="form-control" placeholder="Merupakan suatu kehormatan dan kebahagiaan bagi kami...">{{ old('closing_body', $cl['body']) }}</textarea>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label small fw-medium">Teks Sedang</label>
                <input type="text" name="closing_subheading" id="clSub" value="{{ old('closing_subheading', $cl['subheading']) }}" class="form-control" placeholder="Sampai Jumpa di Hari Bahagia Kami" />
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-medium">Teks Besar Nama Pasangan</label>
                <input type="text" name="closing_couple_label" id="clCouple" value="{{ old('closing_couple_label', $cl['couple_label']) }}" class="form-control" placeholder="{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}" />
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label class="form-label small fw-medium">Keluarga Besar Mempelai Pria</label>
                <input type="text" name="closing_groom_family" id="clGroomFam" value="{{ old('closing_groom_family', $cl['groom_family']) }}" class="form-control" placeholder="Keluarga Besar Bpk. Fulan &amp; Ibu Fulanah" />
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-medium">Keluarga Besar Mempelai Wanita</label>
                <input type="text" name="closing_bride_family" id="clBrideFam" value="{{ old('closing_bride_family', $cl['bride_family']) }}" class="form-control" placeholder="Keluarga Besar Bpk. Fulan &amp; Ibu Fulanah" />
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-medium">Judul Turut Mengundang</label>
              <input type="text" name="closing_cohosts_title" id="clCohostsTitle" value="{{ old('closing_cohosts_title', $cl['cohosts_title']) }}" class="form-control" placeholder="Turut Mengundang" />
            </div>

            <div class="mb-4">
              <label class="form-label small fw-medium">Isi Turut Mengundang / Keluarga Besar (1 baris per entri)</label>
              <textarea name="closing_cohosts" id="clCohosts" rows="3" class="form-control" placeholder="Keluarga Besar Mempelai Pria&#10;Keluarga Besar Mempelai Wanita">{{ old('closing_cohosts', $invitation->closing_cohosts ?: implode("\n", $cl['cohosts_lines'])) }}</textarea>
            </div>

            <button type="submit" class="btn btn-clay px-4">
              <i class="bi bi-check2-circle me-1"></i> Simpan Section Terima Kasih
            </button>
          </form>
        </div>
      </div>

      <!-- Live Mini Preview -->
      <div class="col-lg-5">
        <div class="dash-card p-4 sticky-top text-center text-white" style="top:86px; background:linear-gradient(180deg, #27211d, #161210);">
          <div class="text-uppercase small mb-3" style="letter-spacing:0.2em; font-size:0.65rem; color:#f2dec5;">Live Preview Section Terima Kasih</div>
          <h3 id="pvClHeading" class="font-serif fs-3 mb-2">{{ $cl['heading'] }}</h3>
          <p id="pvClBody" class="small opacity-75 mb-3" style="line-height:1.7;">{{ $cl['body'] }}</p>
          <div id="pvClSub" class="small fw-semibold mb-1" style="color:#f2dec5;">{{ $cl['subheading'] }}</div>
          <div id="pvClCouple" class="font-serif fst-italic fs-2 mb-3">{{ $cl['couple_label'] }}</div>
          <div class="row g-2 small mb-3">
            <div class="col-6">
              <div class="p-2 rounded-3" style="background:rgba(255,255,255,0.08);">
                <div style="font-size:0.62rem; color:#f2dec5; text-transform:uppercase;">Keluarga Pria</div>
                <div id="pvClGroomFam" class="fw-semibold" style="font-size:0.76rem;">{{ $cl['groom_family'] }}</div>
              </div>
            </div>
            <div class="col-6">
              <div class="p-2 rounded-3" style="background:rgba(255,255,255,0.08);">
                <div style="font-size:0.62rem; color:#f2dec5; text-transform:uppercase;">Keluarga Wanita</div>
                <div id="pvClBrideFam" class="fw-semibold" style="font-size:0.76rem;">{{ $cl['bride_family'] }}</div>
              </div>
            </div>
          </div>
          <div class="pt-2 border-top" style="border-color:rgba(255,255,255,0.15)!important;">
            <div id="pvClCohostsTitle" class="text-uppercase fw-semibold mb-1" style="font-size:0.65rem; letter-spacing:0.18em; color:#f2dec5;">{{ $cl['cohosts_title'] }}</div>
            <div id="pvClCohosts" class="small opacity-85" style="white-space:pre-line; font-size:0.78rem;">{{ implode("\n", $cl['cohosts_lines']) }}</div>
          </div>
        </div>
      </div>
    </div>

    @include('dashboard.partials.section-bg-manager', [
      'section' => 'closing',
      'invitation' => $invitation,
      'returnTab' => 'closing',
    ])

    @push('scripts')
    <script>
      (function () {
        const pairs = [
          ['clHeading', 'pvClHeading'],
          ['clBody', 'pvClBody'],
          ['clSub', 'pvClSub'],
          ['clCouple', 'pvClCouple'],
          ['clGroomFam', 'pvClGroomFam'],
          ['clBrideFam', 'pvClBrideFam'],
          ['clCohostsTitle', 'pvClCohostsTitle'],
          ['clCohosts', 'pvClCohosts'],
        ];
        pairs.forEach(([inId, outId]) => {
          const inp = document.getElementById(inId);
          const out = document.getElementById(outId);
          if (!inp || !out) return;
          inp.addEventListener('input', () => { out.textContent = inp.value; });
        });
      })();
    </script>
    @endpush
  @endif
@endsection
