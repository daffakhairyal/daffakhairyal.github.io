@extends('layouts.dashboard')

@section('title', 'Daftar Undangan Klien')
@section('heading', 'Daftar Undangan Pasangan')

@section('content')
  @php use App\Models\Invitation; @endphp

  <!-- Top Header + Create CTA -->
  <div class="dash-card p-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
      <h2 class="h5 fw-semibold mb-1">Kelola Semua Undangan Klien Anda</h2>
      <p class="small text-muted mb-0">
        Satu akun (EO, WO, MUA, maupun pribadi) dapat membuat dan mengelola <strong>lebih dari 1 undangan pasangan</strong> secara terpisah — lengkap dengan tema, galeri, daftar tamu WA, dan rekap RSVP masing-masing.
      </p>
    </div>
    <button type="button" class="btn btn-clay px-4" data-bs-toggle="collapse" data-bs-target="#createInvitationBox" aria-expanded="{{ $invitations->isEmpty() ? 'true' : 'false' }}">
      <i class="bi bi-plus-lg me-1"></i> Buat Undangan Pasangan Baru
    </button>
  </div>

  <!-- Create New Couple Invitation Form (Open automatically if 0 invitations) -->
  <div class="collapse {{ $invitations->isEmpty() ? 'show' : '' }} mb-4" id="createInvitationBox">
    <div class="dash-card p-4" style="border-color: var(--clay);">
      <h3 class="h6 fw-semibold mb-3"><i class="bi bi-heart me-1" style="color:var(--clay)"></i> Buat Undangan Pasangan Baru</h3>
      <form method="POST" action="{{ route('dashboard.invitations.store') }}">
        @csrf
        <div class="row g-3">
          <div class="col-md-3 col-6">
            <label class="form-label small fw-medium">Panggilan Pria <span class="text-danger">*</span></label>
            <input type="text" name="groom_nickname" value="{{ old('groom_nickname') }}" class="form-control" placeholder="Contoh: Daffa" required />
          </div>
          <div class="col-md-3 col-6">
            <label class="form-label small fw-medium">Nama Lengkap Pria <span class="text-danger">*</span></label>
            <input type="text" name="groom_full_name" value="{{ old('groom_full_name') }}" class="form-control" placeholder="Daffa Khairy Almayrizq, S.Pt" required />
          </div>
          <div class="col-md-3 col-6">
            <label class="form-label small fw-medium">Panggilan Wanita <span class="text-danger">*</span></label>
            <input type="text" name="bride_nickname" value="{{ old('bride_nickname') }}" class="form-control" placeholder="Contoh: Diva" required />
          </div>
          <div class="col-md-3 col-6">
            <label class="form-label small fw-medium">Nama Lengkap Wanita <span class="text-danger">*</span></label>
            <input type="text" name="bride_full_name" value="{{ old('bride_full_name') }}" class="form-control" placeholder="Diva Monica, S.Mat" required />
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-medium">Slug URL Kustom (opsional)</label>
            <div class="input-group input-group-sm">
              <span class="input-group-text">{{ url('/u') }}/</span>
              <input type="text" name="slug" value="{{ old('slug') }}" class="form-control" placeholder="otomatis-dari-nama" />
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-medium">Tanggal &amp; Jam Acara</label>
            <input type="datetime-local" name="event_date" value="{{ old('event_date') }}" class="form-control form-control-sm" />
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-medium">Kota Acara</label>
            <input type="text" name="event_city" value="{{ old('event_city', 'Jakarta, Indonesia') }}" class="form-control form-control-sm" />
          </div>

          <div class="col-12">
            <label class="form-label small fw-medium">Pilih Tema Undangan</label>
            <div class="row g-2">
              @foreach ($themes as $key => $t)
                <div class="col-6 col-md-4 col-lg">
                  <label class="d-block border rounded-3 p-2 h-100" style="cursor:pointer; background:#faf8f4;">
                    <img src="{{ asset($t['preview_image']) }}" alt="{{ $t['name'] }}" class="w-100 rounded-2 mb-1" style="height:76px; object-fit:cover;" />
                    <div class="d-flex align-items-center gap-1">
                      <input type="radio" name="theme" value="{{ $key }}" {{ old('theme', $preferredTheme) === $key ? 'checked' : '' }} />
                      <span style="font-size:0.75rem" class="fw-semibold text-truncate">{{ explode(' ', $t['name'])[0] }}</span>
                    </div>
                  </label>
                </div>
              @endforeach
            </div>
          </div>

          <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" name="is_private" value="1" id="createIsPrivate" />
              <label class="form-check-label small" for="createIsPrivate">
                Aktifkan Mode Privat (1 Undangan = 1 Perangkat) — <em>opsional</em>
              </label>
            </div>
            <button type="submit" class="btn btn-clay px-4">
              <i class="bi bi-check2-circle me-1"></i> Simpan &amp; Buka Editor Konten
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Grid of All Client Invitations -->
  <div class="row g-4">
    @forelse ($invitations as $inv)
      @php
        $isActive = $activeInvitation && $activeInvitation->id === $inv->id;
        $themeMeta = $themes[$inv->theme] ?? ['name' => ucfirst($inv->theme)];
        $liveUrl = route('invitation.show', $inv->slug);
      @endphp
      <div class="col-md-6 col-xl-4">
        <div class="dash-card overflow-hidden h-100 d-flex flex-column" style="{{ $isActive ? 'border: 2px solid var(--clay);' : '' }}">
          <div class="position-relative" style="height:155px; overflow:hidden;">
            <img src="{{ Invitation::resolveAsset($inv->hero_photo) }}" alt="{{ $inv->groom_nickname }} & {{ $inv->bride_nickname }}" class="w-100 h-100 object-fit-cover" />
            <div class="position-absolute inset-0" style="inset:0; background:linear-gradient(180deg, rgba(20,16,12,0.18), rgba(20,16,12,0.78));"></div>
            <div class="position-absolute top-0 start-0 end-0 p-2 d-flex justify-content-between align-items-start gap-1">
              <span class="badge rounded-pill {{ $inv->is_published ? 'text-bg-success' : 'text-bg-secondary' }}" style="font-size:0.68rem">
                {{ $inv->is_published ? 'Aktif' : 'Draft' }}
              </span>
              <div class="d-flex gap-1">
                @if ($inv->is_private)
                  <span class="badge rounded-pill text-bg-dark" style="font-size:0.68rem"><i class="bi bi-shield-lock me-1"></i>Privat</span>
                @endif
                @if ($isActive)
                  <span class="badge rounded-pill" style="background:var(--clay); color:#fff; font-size:0.68rem">Sedang Dikelola</span>
                @endif
              </div>
            </div>
            <div class="position-absolute bottom-0 start-0 end-0 p-3 text-white">
              <div class="font-serif fst-italic fs-3 lh-1">{{ $inv->groom_nickname }} &amp; {{ $inv->bride_nickname }}</div>
              <div class="small opacity-75 text-truncate">{{ $inv->groom_full_name }} &amp; {{ $inv->bride_full_name }}</div>
            </div>
          </div>

          <div class="p-3 flex-grow-1 d-flex flex-column">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 small text-muted mb-2">
              <span><i class="bi bi-palette me-1"></i>{{ $themeMeta['name'] }}</span>
              <span>{{ $inv->event_date?->format('d M Y') ?: '-' }}</span>
            </div>

            <div class="d-flex gap-3 py-2 border-y mb-3 small" style="border-top:1px solid var(--border); border-bottom:1px solid var(--border);">
              <div><strong>{{ $inv->guests_count }}</strong> <span class="text-muted">Tamu</span></div>
              <div><strong>{{ $inv->rsvps_count }}</strong> <span class="text-muted">RSVP</span></div>
              <div><strong>{{ number_format($inv->views_count) }}</strong> <span class="text-muted">Views</span></div>
            </div>

            <div class="small text-truncate mb-3">
              <a href="{{ $liveUrl }}" target="_blank" class="text-decoration-none" style="color:var(--clay)">
                <i class="bi bi-link-45deg"></i>{{ $liveUrl }}
              </a>
            </div>

            <div class="mt-auto d-flex flex-wrap gap-1.5">
              <form method="POST" action="{{ route('dashboard.invitations.switch', $inv) }}" class="flex-fill">
                @csrf
                <input type="hidden" name="redirect" value="content" />
                <button type="submit" class="btn btn-clay btn-sm w-100">
                  <i class="bi bi-pencil-square me-1"></i> Konten
                </button>
              </form>
              <form method="POST" action="{{ route('dashboard.invitations.switch', $inv) }}" class="flex-fill">
                @csrf
                <input type="hidden" name="redirect" value="guests" />
                <button type="submit" class="btn btn-wa btn-sm w-100">
                  <i class="bi bi-people me-1"></i> Tamu WA
                </button>
              </form>
              <a href="{{ $liveUrl }}" target="_blank" class="btn btn-outline-secondary btn-sm" title="Lihat Undangan Live">
                <i class="bi bi-box-arrow-up-right"></i>
              </a>
              <form method="POST" action="{{ route('dashboard.invitations.destroy', $inv) }}" onsubmit="return confirm('Hapus undangan {{ $inv->groom_nickname }} & {{ $inv->bride_nickname }} beserta seluruh tamu dan RSVP-nya?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus Undangan"><i class="bi bi-trash"></i></button>
              </form>
            </div>
          </div>
        </div>
      </div>
    @empty
      <div class="col-12">
        <div class="dash-card p-5 text-center text-muted">
          <i class="bi bi-envelope-heart fs-1 d-block mb-2" style="color:var(--clay)"></i>
          <div class="fw-semibold text-dark mb-1">Belum Ada Undangan Pasangan</div>
          <p class="small mb-0">Isi formulir di atas untuk membuat undangan pasangan pertama Anda.</p>
        </div>
      </div>
    @endforelse
  </div>
@endsection
