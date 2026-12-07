@extends('layouts.dashboard')

@section('title', 'Editor Konten Undangan')
@section('heading', 'Editor Konten Undangan')

@section('content')
  @php use App\Models\Invitation; @endphp

  <!-- Tab Navigation -->
  <ul class="nav nav-pills gap-2 mb-4 flex-nowrap overflow-auto pb-1">
    @foreach ([
      'general' => ['bi-palette', 'Umum & Tema'],
      'couple' => ['bi-heart', 'Mempelai'],
      'event' => ['bi-calendar-event', 'Acara & Lokasi'],
      'story' => ['bi-journal-bookmark', 'Our Story'],
      'media' => ['bi-film', 'Video & Galeri'],
      'gifts' => ['bi-gift', 'Amplop Digital'],
    ] as $tabKey => [$icon, $label])
      <li class="nav-item">
        <a href="{{ route('dashboard.content', ['tab' => $tabKey]) }}"
           class="nav-link rounded-pill px-3 py-2 small fw-medium text-nowrap {{ $activeTab === $tabKey ? 'active' : 'bg-white border text-dark' }}"
           style="{{ $activeTab === $tabKey ? 'background:var(--clay);' : '' }}">
          <i class="bi {{ $icon }} me-1"></i> {{ $label }}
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

          <div class="col-md-6">
            <label class="form-label small fw-medium">Tanggal &amp; Jam Countdown Hari H</label>
            <input type="datetime-local" name="event_date" value="{{ old('event_date', $invitation->event_date?->format('Y-m-d\TH:i')) }}" class="form-control" />
          </div>

          <div class="col-md-6">
            <label class="form-label small fw-medium">Kota Acara</label>
            <input type="text" name="event_city" value="{{ old('event_city', $invitation->event_city) }}" class="form-control" placeholder="Jakarta, Indonesia" />
          </div>

          <div class="col-12">
            <label class="form-label small fw-medium">Pilih Tema Visual ({{ count($themes) }} Tema Siap Pakai)</label>
            <div class="row g-3">
              @foreach ($themes as $key => $t)
                <div class="col-md-4">
                  <label class="d-block border rounded-4 p-2 cursor-pointer h-100 {{ $invitation->theme === $key ? 'border-2' : '' }}" style="cursor:pointer; {{ $invitation->theme === $key ? 'border-color:var(--clay)!important; background:var(--clay-soft);' : 'background:#fff;' }}">
                    <img src="{{ asset($t['preview_image']) }}" alt="{{ $t['name'] }}" class="w-100 rounded-3 mb-2" style="height:105px; object-fit:cover;" />
                    <div class="d-flex align-items-center gap-2 px-1">
                      <input type="radio" name="theme" value="{{ $key }}" {{ old('theme', $invitation->theme) === $key ? 'checked' : '' }} />
                      <div>
                        <div class="small fw-semibold">{{ $t['name'] }}</div>
                        <div class="text-muted" style="font-size:0.72rem">{{ $t['badge'] }}</div>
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
            <label class="form-label small fw-medium">Upload Foto Background Cover Hero</label>
            <input type="file" name="hero_photo" accept="image/*" class="form-control" />
            <div class="mt-2">
              <img src="{{ Invitation::resolveAsset($invitation->hero_photo) }}" alt="Hero" class="rounded-3 border" style="height:90px; width:140px; object-fit:cover;" />
            </div>
          </div>

          <div class="col-md-6">
            <label class="form-label small fw-medium">Upload Musik Latar (MP3, opsional)</label>
            <input type="file" name="music_file" accept="audio/*" class="form-control" />
            <div class="form-text">Saat ini: <code>{{ $invitation->music_path ?: 'audio/safe and sound.mp3' }}</code></div>
          </div>

          <div class="col-12">
            <div class="form-check form-switch mb-2">
              <input class="form-check-input" type="checkbox" name="is_published" value="1" id="isPublished" {{ $invitation->is_published ? 'checked' : '' }} />
              <label class="form-check-label small fw-medium" for="isPublished">Publikasikan undangan (dapat diakses oleh tamu via link publik)</label>
            </div>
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
          </div>
        </div>

        <div class="mt-4">
          <button type="submit" class="btn btn-clay px-4">Simpan Pengaturan Umum</button>
        </div>
      </form>
    </div>
  @endif

  {{-- TAB 2: COUPLE --}}
  @if ($activeTab === 'couple')
    <form method="POST" action="{{ route('dashboard.content.couple') }}" enctype="multipart/form-data">
      @csrf
      @method('PUT')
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
              <label class="form-label small fw-medium">Nama Orang Tua</label>
              <input type="text" name="groom_parents" value="{{ old('groom_parents', $invitation->groom_parents) }}" class="form-control" placeholder="Bpk. ... & Ibu ..." />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Bio Singkat</label>
              <textarea name="groom_bio" rows="3" class="form-control">{{ old('groom_bio', $invitation->groom_bio) }}</textarea>
            </div>
            <div class="mb-2">
              <label class="form-label small fw-medium">Foto Profil Pria</label>
              <input type="file" name="groom_photo" accept="image/*" class="form-control" />
              <img src="{{ Invitation::resolveAsset($invitation->groom_photo, 'img/profile.jpg') }}" class="rounded-3 border mt-2" style="height:88px;width:72px;object-fit:cover;" alt="Pria" />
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
              <label class="form-label small fw-medium">Nama Orang Tua</label>
              <input type="text" name="bride_parents" value="{{ old('bride_parents', $invitation->bride_parents) }}" class="form-control" placeholder="Bpk. ... & Ibu ..." />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-medium">Bio Singkat</label>
              <textarea name="bride_bio" rows="3" class="form-control">{{ old('bride_bio', $invitation->bride_bio) }}</textarea>
            </div>
            <div class="mb-2">
              <label class="form-label small fw-medium">Foto Profil Wanita</label>
              <input type="file" name="bride_photo" accept="image/*" class="form-control" />
              <img src="{{ Invitation::resolveAsset($invitation->bride_photo, 'img/profile (1).jpeg') }}" class="rounded-3 border mt-2" style="height:88px;width:72px;object-fit:cover;" alt="Wanita" />
            </div>
          </div>
        </div>
      </div>
      <div class="mt-4">
        <button type="submit" class="btn btn-clay px-4">Simpan Data Mempelai</button>
      </div>
    </form>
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
              <div class="col-md-6">
                <label class="form-label small fw-medium">Link Tombol Google Maps</label>
                <input type="url" name="maps_url" value="{{ old('maps_url', $invitation->maps_url) }}" class="form-control" placeholder="https://maps.app.goo.gl/..." />
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-medium">Foto Background Section Info (opsional)</label>
                <input type="file" name="info_bg_photo" accept="image/*" class="form-control" />
              </div>
              <div class="col-12">
                <label class="form-label small fw-medium">Google Maps Embed URL (boleh tempel langsung kode &lt;iframe&gt;)</label>
                <textarea name="maps_embed_url" rows="2" class="form-control">{{ old('maps_embed_url', $invitation->maps_embed_url) }}</textarea>
              </div>
            </div>
          </div>
        </div>
        <div class="mt-4">
          <button type="submit" class="btn btn-clay px-4">Simpan Jadwal &amp; Lokasi</button>
        </div>
      </form>
    </div>
  @endif

  {{-- TAB 4: OUR STORY (DYNAMIC BLUR BACKGROUNDS) --}}
  @if ($activeTab === 'story')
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
                <img src="{{ Invitation::resolveAsset($st->photo_path) }}" alt="{{ $st->title }}" class="rounded-3 border flex-shrink-0" style="width:76px;height:96px;object-fit:cover;" />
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

  {{-- TAB 5: VIDEO & GALLERY --}}
  @if ($activeTab === 'media')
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
          </div>
        </div>
        <button type="submit" class="btn btn-clay mt-3 px-4">Simpan Pengaturan Video</button>
      </form>
    </div>

    <div class="dash-card p-4">
      <h2 class="h6 fw-semibold mb-3">Galeri Foto Pre-Wedding</h2>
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
  @endif

  {{-- TAB 6: GIFTS --}}
  @if ($activeTab === 'gifts')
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
  @endif
@endsection
