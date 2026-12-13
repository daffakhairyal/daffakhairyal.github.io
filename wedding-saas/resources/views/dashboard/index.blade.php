@extends('layouts.dashboard')

@section('title', 'Ringkasan')
@section('heading', 'Ringkasan Undangan')

@section('content')
  @php
    $publicUrl = route('invitation.show', $invitation->slug);
    $activeTheme = $themes[$invitation->theme] ?? ['name' => ucfirst($invitation->theme)];
    $isUnpaid = $invitation->isPendingPayment();
    $guestLimit = $invitation->guestLimit();
    $canRsvp = $invitation->hasFeature('rsvp');
    $canWa = $invitation->hasFeature('wa_blast');
    $canStory = $invitation->hasFeature('story');
    $canVideo = $invitation->hasFeature('video');
    $canGallery = $invitation->hasFeature('gallery');
    $canPrivate = $invitation->hasFeature('private_mode');
  @endphp

  <!-- Live Link Banner -->
  <div class="dash-card p-4 mb-4">
    <div class="row align-items-center g-3">
      <div class="col-lg-8">
        <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
          @if ($isUnpaid)
            <span class="badge rounded-pill text-bg-warning">
              <i class="bi bi-lock-fill me-1"></i>Menunggu Pembayaran
            </span>
          @else
            <span class="badge rounded-pill {{ $invitation->is_published ? 'text-bg-success' : 'text-bg-secondary' }}">
              {{ $invitation->is_published ? 'Aktif / Dipublikasikan' : 'Draft' }}
            </span>
          @endif
          @if ($canPrivate)
            <span class="badge rounded-pill {{ $invitation->is_private ? 'text-bg-dark' : 'text-bg-light border' }}">
              <i class="bi {{ $invitation->is_private ? 'bi-shield-lock' : 'bi-globe' }} me-1"></i>
              {{ $invitation->is_private ? 'Privat (1 Undangan = 1 Device)' : 'Publik' }}
            </span>
          @endif
          <span class="badge rounded-pill text-bg-light border">Tema: {{ $activeTheme['name'] }}</span>
          <span class="badge rounded-pill" style="background:var(--clay-soft); color:var(--clay);">Paket: {{ $invitation->packageName() }}</span>
        </div>
        <h2 class="font-serif fst-italic fs-2 mb-1">{{ $invitation->displayName() }}</h2>
        <div class="small text-muted text-break">
          @if ($isUnpaid)
            <i class="bi bi-lock-fill text-warning me-1"></i>Link publik <code>/u/{{ $invitation->slug }}</code> belum aktif sampai pembayaran lunas.
          @else
            Link publik: <a href="{{ $publicUrl }}" target="_blank" class="fw-medium text-decoration-none" style="color:var(--clay)">{{ $publicUrl }}</a>
          @endif
        </div>
      </div>
      <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
        @if ($isUnpaid)
          <a href="{{ route('demo.show', $invitation->theme) }}" target="_blank" class="btn btn-outline-secondary btn-sm px-3 rounded-3">
            <i class="bi bi-eye me-1"></i> Preview Demo
          </a>
          <a href="{{ route('dashboard.billing.checkout', $invitation) }}" class="btn btn-warning btn-sm px-3 fw-semibold rounded-3">
            <i class="bi bi-credit-card me-1"></i> Bayar Sekarang
          </a>
        @else
          <button type="button" onclick="copyToClipboard('{{ $publicUrl }}', 'Link undangan berhasil disalin!')" class="btn btn-outline-secondary btn-sm px-3 rounded-3">
            <i class="bi bi-copy me-1"></i> Salin Link
          </button>
          <a href="{{ route('dashboard.guests') }}" class="btn {{ $canWa ? 'btn-wa' : 'btn-clay' }} btn-sm px-3">
            <i class="bi {{ $canWa ? 'bi-whatsapp' : 'bi-people' }} me-1"></i> {{ $canWa ? 'Kirim ke Tamu' : 'Kelola Tamu' }}
          </a>
        @endif
      </div>
    </div>
  </div>

  <!-- Stat Cards -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
      <div class="dash-card p-3 p-lg-4 h-100">
        <div class="small text-muted mb-1">Daftar Tamu</div>
        <div class="fs-2 fw-bold">
          {{ $stats['total_guests'] }}@if ($guestLimit !== null)<span class="fs-6 fw-normal text-muted"> / {{ $guestLimit }}</span>@endif
        </div>
        <div class="small {{ $canWa ? 'text-success' : 'text-muted' }}">
          {{ $canWa ? "{$stats['sent_guests']} sudah dikirim WA" : ($guestLimit !== null ? "Kuota paket maks. {$guestLimit} tamu" : 'Tamu terdaftar') }}
        </div>
      </div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="dash-card p-3 p-lg-4 h-100">
        <div class="small text-muted mb-1">Konfirmasi Hadir</div>
        <div class="fs-2 fw-bold text-success">{{ $stats['hadir_count'] }}</div>
        <div class="small text-muted">Total estimasi {{ $stats['hadir_pax'] }} orang</div>
      </div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="dash-card p-3 p-lg-4 h-100">
        <div class="small text-muted mb-1">Tidak Hadir</div>
        <div class="fs-2 fw-bold text-secondary">{{ $stats['tidak_hadir_count'] }}</div>
        <div class="small text-muted">Dari {{ $stats['total_rsvps'] }} respons RSVP</div>
      </div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="dash-card p-3 p-lg-4 h-100">
        <div class="small text-muted mb-1">Total Kunjungan</div>
        <div class="fs-2 fw-bold" style="color:var(--clay)">{{ number_format($stats['views_count']) }}</div>
        <div class="small text-muted">Halaman undangan dibuka</div>
      </div>
    </div>
  </div>

  <!-- Quick Links & Recent Wishes -->
  <div class="row g-4">
    <div class="col-lg-6">
      <div class="dash-card p-4 h-100">
        <h3 class="h6 fw-semibold mb-3">Kelola Konten Cepat</h3>
        <div class="row g-2">
          <div class="col-6">
            <a href="{{ route('dashboard.content', ['tab' => 'general']) }}" class="d-block p-3 rounded-3 border text-decoration-none text-dark">
              <i class="bi bi-palette fs-5 d-block mb-1" style="color:var(--clay)"></i>
              <div class="small fw-semibold">Tema &amp; Cover</div>
              <div class="text-muted" style="font-size:0.74rem">URL, tema, lagu, foto hero</div>
            </a>
          </div>
          <div class="col-6">
            <a href="{{ route('dashboard.content', ['tab' => 'couple']) }}" class="d-block p-3 rounded-3 border text-decoration-none text-dark">
              <i class="bi bi-heart fs-5 d-block mb-1" style="color:var(--clay)"></i>
              <div class="small fw-semibold">Data Mempelai</div>
              <div class="text-muted" style="font-size:0.74rem">Nama, bio, foto profil</div>
            </a>
          </div>
          <div class="col-6">
            <a href="{{ route('dashboard.content', ['tab' => 'story']) }}" class="d-block p-3 rounded-3 border text-decoration-none text-dark {{ $canStory ? '' : 'opacity-50' }}">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <i class="bi bi-journal-bookmark fs-5" style="color:var(--clay)"></i>
                @if (! $canStory)<i class="bi bi-lock-fill text-muted small"></i>@endif
              </div>
              <div class="small fw-semibold">Our Story ({{ $invitation->stories->count() }})</div>
              <div class="text-muted" style="font-size:0.74rem">{{ $canStory ? 'Kisah & foto blur dinamis' : 'Tidak aktif di paket ini' }}</div>
            </a>
          </div>
          <div class="col-6">
            <a href="{{ route('dashboard.content', ['tab' => 'media']) }}" class="d-block p-3 rounded-3 border text-decoration-none text-dark {{ ($canVideo || $canGallery) ? '' : 'opacity-50' }}">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <i class="bi bi-film fs-5" style="color:var(--clay)"></i>
                @if (! $canVideo && ! $canGallery)<i class="bi bi-lock-fill text-muted small"></i>@endif
              </div>
              <div class="small fw-semibold">Video &amp; Galeri ({{ $invitation->galleries->count() }})</div>
              <div class="text-muted" style="font-size:0.74rem">{{ ($canVideo || $canGallery) ? 'YouTube prewed & foto' : 'Tidak aktif di paket ini' }}</div>
            </a>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="dash-card p-4 h-100">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <h3 class="h6 fw-semibold mb-0">Ucapan &amp; RSVP Terbaru</h3>
          @if ($canRsvp)
            <a href="{{ route('dashboard.rsvps') }}" class="small text-decoration-none" style="color:var(--clay)">Lihat semua →</a>
          @endif
        </div>

        @if (! $canRsvp)
          @include('dashboard.partials.feature-locked', [
            'invitation' => $invitation,
            'compact' => true,
            'title' => 'Fitur RSVP & Buku Tamu Terkunci',
            'description' => "Fitur RSVP & Ucapan tidak diaktifkan pada paket {$invitation->packageName()}.",
          ])
        @else
          @forelse ($recentRsvps as $rsvp)
            <div class="pb-3 mb-3 border-bottom last-border-0">
              <div class="d-flex align-items-center justify-content-between gap-2">
                <strong class="small">{{ $rsvp->guest_name }}</strong>
                <span class="badge rounded-pill {{ $rsvp->attendance === 'hadir' ? 'text-bg-success' : ($rsvp->attendance === 'ragu' ? 'text-bg-warning' : 'text-bg-secondary') }}">
                  {{ $rsvp->attendance === 'hadir' ? 'Hadir (' . $rsvp->guest_count . ')' : ($rsvp->attendance === 'ragu' ? 'Ragu' : 'Tidak Hadir') }}
                </span>
              </div>
              @if ($rsvp->message)
                <p class="small text-muted mb-0 mt-1">{{ $rsvp->message }}</p>
              @endif
            </div>
          @empty
            <p class="small text-muted mb-0">Belum ada konfirmasi RSVP yang masuk. Bagikan link undangan Anda ke tamu!</p>
          @endforelse
        @endif
      </div>
    </div>
  </div>
@endsection
