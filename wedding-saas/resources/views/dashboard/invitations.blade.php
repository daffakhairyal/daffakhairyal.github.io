@extends('layouts.dashboard')

@section('title', 'Daftar Undangan')
@section('heading', 'Daftar Undangan Acara & Klien')

@section('content')
  @php use App\Models\Invitation; @endphp

  <!-- Top Header + Quota Info + Create CTA -->
  <div class="dash-card p-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
      <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
        <h2 class="h5 fw-semibold mb-0">Kelola Semua Undangan Digital Anda</h2>
        @if ($remainingFree > 0)
          <span class="badge rounded-pill text-bg-success">
            <i class="bi bi-gift me-1"></i>Bonus Gratis Aktif: Sisa {{ $remainingFree }} / {{ $freeQuota }} Undangan
          </span>
        @elseif (! $hasReceivedBonus && ! empty($bonusEnabled) && ($bonusQuotaSetting ?? 0) > 0)
          <span class="badge rounded-pill text-bg-primary">
            @if (! empty($bonusPackageScope))
              <i class="bi bi-stars me-1"></i>Promo Paket {{ $bonusPackageScope }}: Gratis {{ $bonusQuotaSetting }} Undangan Setelah Transaksi Pertama
            @else
              <i class="bi bi-stars me-1"></i>Promo: Gratis {{ $bonusQuotaSetting }} Undangan Setelah Transaksi Pertama
            @endif
          </span>
        @elseif (! empty($selectedPackage) && ! $hasReceivedBonus)
          <span class="badge rounded-pill text-bg-warning">
            <i class="bi bi-credit-card me-1"></i>Paket {{ $selectedPackage->name }} · Bayar via DOKU
          </span>
        @else
          <span class="badge rounded-pill text-bg-warning">
            <i class="bi bi-credit-card me-1"></i>Bayar per Undangan via DOKU
          </span>
        @endif
      </div>
      <p class="small text-muted mb-0">
        @if ($remainingFree > 0)
          Buat undangan Pernikahan, Acara Resmi/Korporat, Pesta, maupun Aqiqah &amp; Syukuran. Anda memiliki <strong>{{ $remainingFree }} kuota bonus gratis</strong> siap pakai!
        @elseif (! $hasReceivedBonus && ! empty($bonusEnabled) && ($bonusQuotaSetting ?? 0) > 0)
          Isi data acara pertama Anda (Pernikahan, Resmi, Pesta, atau Syukuran) lalu selesaikan pembayaran{{ ! empty($bonusPackageScope) ? " paket {$bonusPackageScope}" : '' }} via <strong>DOKU Checkout</strong> untuk otomatis membuka <strong>bonus gratis {{ $bonusQuotaSetting }} undangan berikutnya</strong>.
          @if ($canUseReferralDiscount)
            <span class="text-success fw-semibold">Diskon referral {{ $referralDiscountPercent }}% aktif otomatis di transaksi pertama ini!</span>
          @endif
        @else
          Buat undangan untuk berbagai acara (Pernikahan, Resmi, Pesta, Syukuran), lalu lanjutkan pembayaran{{ ! empty($selectedPackage) ? " paket {$selectedPackage->name}" : '' }} via <strong>DOKU Checkout</strong>.
          @if ($canUseReferralDiscount)
            <span class="text-success fw-semibold">Diskon referral {{ $referralDiscountPercent }}% aktif otomatis di transaksi pertama ini!</span>
          @endif
        @endif
      </p>
    </div>
    <button type="button" class="btn btn-clay px-4" data-bs-toggle="collapse" data-bs-target="#createInvitationBox" aria-expanded="{{ $invitations->isEmpty() ? 'true' : 'false' }}">
      <i class="bi bi-plus-lg me-1"></i> Buat Undangan Baru
    </button>
  </div>

  <!-- Create New Multi-Event Invitation Form -->
  <div class="collapse {{ $invitations->isEmpty() ? 'show' : '' }} mb-4" id="createInvitationBox">
    <div class="dash-card p-4" style="border-color: var(--clay);">
      <h3 class="h6 fw-semibold mb-3"><i class="bi bi-sparkles me-1" style="color:var(--clay)"></i> Buat Undangan Digital Baru (Multi-Acara)</h3>
      <form method="POST" action="{{ route('dashboard.invitations.store') }}" id="createInvitationForm">
        @csrf
        <div class="row g-3">
          <!-- Step 1: Event Type Selector -->
          <div class="col-12">
            <label class="form-label small fw-semibold">1. Pilih Jenis Acara <span class="text-danger">*</span></label>
            <div class="row g-2">
              @foreach ($eventTypes as $etKey => $et)
                <div class="col-6 col-lg-3">
                  <label class="d-block border rounded-3 p-2.5 h-100 event-type-card" data-event-card="{{ $etKey }}" style="cursor:pointer; background:#faf8f4;">
                    <div class="d-flex align-items-center gap-2 mb-1">
                      <input type="radio" name="event_type" value="{{ $etKey }}" class="event-type-radio"
                        data-default-theme="{{ $et['default_theme'] }}"
                        {{ old('event_type', $preferredEventType ?? 'wedding') === $etKey ? 'checked' : '' }} />
                      <i class="bi {{ $et['icon'] }}" style="color:{{ $et['color'] }}"></i>
                      <span class="small fw-semibold">{{ $et['short'] }}</span>
                    </div>
                    <div class="text-muted" style="font-size:0.72rem; line-height:1.35;">{{ $et['description'] }}</div>
                  </label>
                </div>
              @endforeach
            </div>
          </div>

          <!-- Wedding Fields -->
          <div class="col-12" id="weddingFieldsWrap">
            <div class="row g-3">
              <div class="col-md-3 col-6">
                <label class="form-label small fw-medium">Panggilan Pria <span class="text-danger">*</span></label>
                <input type="text" name="groom_nickname" value="{{ old('groom_nickname') }}" class="form-control wedding-req" placeholder="Contoh: Fulan" />
              </div>
              <div class="col-md-3 col-6">
                <label class="form-label small fw-medium">Nama Lengkap Pria <span class="text-danger">*</span></label>
                <input type="text" name="groom_full_name" value="{{ old('groom_full_name') }}" class="form-control wedding-req" placeholder="Fulan, S.T" />
              </div>
              <div class="col-md-3 col-6">
                <label class="form-label small fw-medium">Panggilan Wanita <span class="text-danger">*</span></label>
                <input type="text" name="bride_nickname" value="{{ old('bride_nickname') }}" class="form-control wedding-req" placeholder="Contoh: Fulanah" />
              </div>
              <div class="col-md-3 col-6">
                <label class="form-label small fw-medium">Nama Lengkap Wanita <span class="text-danger">*</span></label>
                <input type="text" name="bride_full_name" value="{{ old('bride_full_name') }}" class="form-control wedding-req" placeholder="Fulanah, S.Pd" />
              </div>
            </div>
          </div>

          <!-- Non-Wedding Event Fields -->
          <div class="col-12 d-none" id="nonWeddingFieldsWrap">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label small fw-medium">Judul Acara <span class="text-danger">*</span></label>
                <input type="text" name="title" value="{{ old('title') }}" class="form-control nonwedding-req" id="nonWeddingTitle" placeholder="Contoh: Annual Summit 2026 / Ulang Tahun ke-25 Nadia / Aqiqah Al-Fatih" />
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-medium">Penyelenggara / Host / Nama Ananda <span class="text-danger">*</span></label>
                <input type="text" name="host_name" value="{{ old('host_name') }}" class="form-control nonwedding-req" id="nonWeddingHost" placeholder="Contoh: PT Nusantara Tbk / Nadia Putri / Muhammad Al-Fatih" />
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-medium">Subjudul / Tema Singkat (opsional)</label>
                <input type="text" name="event_subtitle" value="{{ old('event_subtitle') }}" class="form-control" placeholder="Contoh: Keynote Forum & Executive Gala Dinner" />
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-medium">Keterangan Host / Orang Tua (opsional)</label>
                <input type="text" name="host_role" value="{{ old('host_role') }}" class="form-control" placeholder="Contoh: Dewan Direksi / Putra dari Bpk. Fulan & Ibu Fulanah" />
              </div>
            </div>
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
            @php
              $allowedList = $allowedThemeKeys ?? array_keys($themes);
              $defaultPickTheme = in_array(old('theme', $preferredTheme), $allowedList, true)
                ? old('theme', $preferredTheme)
                : ($allowedList[0] ?? 'japandi');
              $canPrivateCreate = ! $selectedPackage || $selectedPackage->hasFeature('private_mode');
            @endphp
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
              <label class="form-label small fw-semibold mb-0">
                2. Pilih Tema Undangan ({{ count($allowedList) }} dari {{ count($themes) }} Tema Tersedia{{ ! empty($selectedPackage) ? " di Paket {$selectedPackage->name}" : '' }})
              </label>
              @if (! empty($selectedPackage) && count($allowedList) < count($themes))
                <span class="badge rounded-pill text-bg-light border" style="font-size:0.7rem;">
                  <i class="bi bi-lock-fill me-1 text-muted"></i>Tema terkunci khusus paket dengan fitur Semua Tema / Game Eksklusif
                </span>
              @endif
            </div>
            <div class="row g-2">
              @foreach ($themes as $key => $t)
                @php
                  $themeUnlocked = in_array($key, $allowedList, true);
                  $isGameTheme = in_array($key, Invitation::GAME_THEMES, true);
                @endphp
                <div class="col-6 col-md-4 col-lg-3 theme-pick-col" data-theme-cat="{{ $t['category'] ?? 'wedding' }}">
                  <label class="d-block border rounded-3 p-2 h-100 position-relative {{ $themeUnlocked ? '' : 'opacity-50' }}" style="cursor:{{ $themeUnlocked ? 'pointer' : 'not-allowed' }}; background:#faf8f4;">
                    @if (! $themeUnlocked)
                      <span class="badge text-bg-dark position-absolute top-0 end-0 m-2" style="font-size:0.62rem;">
                        <i class="bi bi-lock-fill me-1"></i>{{ $isGameTheme ? 'Eksklusif' : 'Terkunci' }}
                      </span>
                    @endif
                    <img src="{{ asset($t['preview_image']) }}" alt="{{ $t['name'] }}" class="w-100 rounded-2 mb-1" style="height:76px; object-fit:cover; {{ $themeUnlocked ? '' : 'filter:grayscale(0.6);' }}" />
                    <div class="d-flex align-items-center justify-content-between gap-1">
                      <div class="d-flex align-items-center gap-1 min-w-0">
                        <input type="radio" name="theme" value="{{ $key }}" {{ $defaultPickTheme === $key ? 'checked' : '' }} {{ $themeUnlocked ? '' : 'disabled' }} />
                        <span style="font-size:0.75rem" class="fw-semibold text-truncate">{{ $t['short'] ?? explode(' ', $t['name'])[0] }}</span>
                      </div>
                      <span class="badge text-bg-light border" style="font-size:0.62rem;">{{ $eventTypes[$t['category'] ?? 'wedding']['short'] ?? 'Acara' }}</span>
                    </div>
                  </label>
                </div>
              @endforeach
            </div>
          </div>

          <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2">
            @if ($canPrivateCreate)
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_private" value="1" id="createIsPrivate" />
                <label class="form-check-label small" for="createIsPrivate">
                  Aktifkan Mode Privat (1 Undangan = 1 Perangkat) — <em>opsional</em>
                </label>
              </div>
            @else
              <div class="small text-muted">
                <i class="bi bi-lock-fill me-1"></i>Mode Privat (1 Perangkat) tidak aktif pada paket <strong>{{ $selectedPackage->name }}</strong>
              </div>
            @endif
            <button type="submit" class="btn btn-clay px-4">
              @if ($remainingFree > 0)
                <i class="bi bi-check2-circle me-1"></i> Simpan Gratis (Sisa {{ $remainingFree }} Kuota)
              @else
                <i class="bi bi-credit-card me-1"></i> Simpan &amp; Lanjut ke Proses Pembayaran →
              @endif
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
              @if ($inv->isPendingPayment())
                <span class="badge rounded-pill text-bg-warning" style="font-size:0.68rem">
                  <i class="bi bi-hourglass-split me-1"></i>Menunggu Pembayaran
                </span>
              @else
                <span class="badge rounded-pill {{ $inv->is_published ? 'text-bg-success' : 'text-bg-secondary' }}" style="font-size:0.68rem">
                  {{ $inv->is_published ? ($inv->payment_status === 'paid' ? 'Aktif · Berbayar' : 'Aktif · Promo Gratis') : 'Draft' }}
                </span>
              @endif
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
              <span class="badge rounded-pill mb-1" style="background:{{ $inv->eventTypeMeta()['color'] }}; font-size:0.64rem;">
                <i class="bi {{ $inv->eventTypeMeta()['icon'] }} me-1"></i>{{ $inv->eventTypeMeta()['short'] }}
              </span>
              <div class="font-serif fst-italic fs-4 lh-1 text-truncate">{{ $inv->displayName() }}</div>
              <div class="small opacity-75 text-truncate">
                @if ($inv->isWedding())
                  {{ $inv->groom_full_name }} &amp; {{ $inv->bride_full_name }}
                @else
                  {{ $inv->host_name ?: $inv->event_subtitle ?: $inv->event_city }}
                @endif
              </div>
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
              @if ($inv->isPendingPayment())
                <span class="text-muted"><i class="bi bi-lock-fill text-warning me-1"></i>/u/{{ $inv->slug }} · Terkunci sampai pembayaran lunas</span>
              @else
                <a href="{{ $liveUrl }}" target="_blank" class="text-decoration-none" style="color:var(--clay)">
                  <i class="bi bi-link-45deg"></i>{{ $liveUrl }}
                </a>
              @endif
            </div>

            <div class="mt-auto d-flex flex-wrap gap-1.5">
              @if ($inv->isPendingPayment())
                <a href="{{ route('dashboard.billing.checkout', $inv) }}" class="btn btn-warning btn-sm flex-fill fw-semibold">
                  <i class="bi bi-credit-card me-1"></i> Bayar Sekarang
                </a>
                <a href="{{ route('demo.show', $inv->theme) }}" target="_blank" class="btn btn-outline-secondary btn-sm" title="Preview Demo Tema">
                  <i class="bi bi-eye"></i>
                </a>
              @else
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
              @endif
              <form method="POST" action="{{ route('dashboard.invitations.destroy', $inv) }}" onsubmit="return confirm('Hapus undangan {{ addslashes($inv->displayName()) }} beserta seluruh tamu dan RSVP-nya?')">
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
          <div class="fw-semibold text-dark mb-1">Belum Ada Undangan</div>
          <p class="small mb-0">Isi formulir di atas untuk membuat undangan pertama Anda (Pernikahan, Resmi, Pesta, atau Syukuran).</p>
        </div>
      </div>
    @endforelse
  </div>

  @push('scripts')
  <script>
    (function () {
      const radios = document.querySelectorAll('.event-type-radio');
      const weddingWrap = document.getElementById('weddingFieldsWrap');
      const nonWeddingWrap = document.getElementById('nonWeddingFieldsWrap');
      const weddingReqs = document.querySelectorAll('.wedding-req');
      const nonWeddingReqs = document.querySelectorAll('.nonwedding-req');

      function syncEventType(autoSelectTheme) {
        const checked = document.querySelector('.event-type-radio:checked');
        const type = checked ? checked.value : 'wedding';
        const isWedding = type === 'wedding';

        if (weddingWrap) weddingWrap.classList.toggle('d-none', !isWedding);
        if (nonWeddingWrap) nonWeddingWrap.classList.toggle('d-none', isWedding);

        weddingReqs.forEach((el) => { el.required = isWedding; });
        nonWeddingReqs.forEach((el) => { el.required = !isWedding; });

        document.querySelectorAll('.event-type-card').forEach((card) => {
          const active = card.dataset.eventCard === type;
          card.style.borderColor = active ? 'var(--clay)' : '';
          card.style.background = active ? 'var(--clay-soft)' : '#faf8f4';
        });

        document.querySelectorAll('.theme-pick-col').forEach((col) => {
          const match = col.dataset.themeCat === type;
          col.style.opacity = match ? '1' : '0.62';
        });

        if (autoSelectTheme && checked && checked.dataset.defaultTheme) {
          const targetRadio = document.querySelector('input[name="theme"][value="' + checked.dataset.defaultTheme + '"]:not(:disabled)');
          if (targetRadio) targetRadio.checked = true;
        }
      }

      radios.forEach((r) => r.addEventListener('change', () => syncEventType(true)));
      syncEventType(false);
    })();
  </script>
  @endpush
@endsection
