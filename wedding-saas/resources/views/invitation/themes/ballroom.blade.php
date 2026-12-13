@php
    use App\Models\Invitation;
    use App\Support\InvitationPresenter;

    $p = InvitationPresenter::data($invitation, $guestSalutation ?? null, $guestName ?? null, $withPartner ?? true);
    $gamePayload = InvitationPresenter::gamePayload(
        $invitation,
        $guestSalutation ?? null,
        $guestName ?? null,
        $withPartner ?? true,
        (bool) ($isDemo ?? false),
        $guestToken ?? null
    );
    $eventDate = $p['eventDate'];
    $stories = $p['stories'];
    $galleries = $p['galleries'];
    $heroGateBg = Invitation::resolveAsset($invitation->hero_photo, 'img/themes/ballroom-hero.jpg');
    $dressColors = collect($invitation->dresscode_colors ?? [])->filter(fn ($c) => ! empty($c['hex']))->values();
    $dressPhotos = collect($invitation->dresscode_photos ?? [])->filter(fn ($ph) => ! empty($ph['path']))->values();
    $hasDresscode = (bool) ($invitation->dresscode_enabled ?? false) && ($dressColors->isNotEmpty() || $dressPhotos->isNotEmpty() || filled($invitation->dresscode_note));
    $hasSpiritual = (bool) ($invitation->spiritual_enabled ?? false) && (filled($invitation->spiritual_script) || filled($invitation->spiritual_translation));
@endphp
<!doctype html>
<html lang="id" class="scroll-locked">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }} — Grand Ballroom Wedding RPG</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/qavya-mark.svg') }}" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="{{ asset('css/wedding-garden-game.css') }}?v={{ filemtime(public_path('css/wedding-garden-game.css')) }}" />
    <style>
      body.theme-ballroom {
        margin: 0;
        background: #1c1424;
        color: #2c1824;
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
      }
      body.theme-ballroom.scroll-locked {
        overflow: hidden;
      }
      .theme-ballroom .hm-gate {
        background: #181120;
      }
      .theme-ballroom .hm-gate-scrim {
        background: radial-gradient(circle at center, rgba(32, 16, 28, 0.25) 0%, rgba(16, 10, 22, 0.82) 100%);
      }
      .theme-ballroom .hm-gate-card {
        background: linear-gradient(180deg, #fffdf7 0%, #f5ead4 100%);
        border-color: #3b1726;
        outline-color: rgba(229, 184, 82, 0.85);
      }
      .theme-ballroom .hm-avatar-opt.is-selected {
        border-color: #8f1f36;
        background: #fdf0f3;
        box-shadow: 0 0 0 3px rgba(143, 31, 54, 0.16);
      }
      .theme-ballroom .hm-btn-royal {
        background: linear-gradient(180deg, #b02a46 0%, #7d182d 100%);
        color: #fffdf8;
        border-color: #3f0b17;
      }
      .owner-preview-pill {
        position: fixed;
        top: 12px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 1095;
        background: rgba(34, 18, 28, 0.92);
        color: #ffe391;
        border: 1px solid rgba(255, 227, 145, 0.45);
        border-radius: 999px;
        padding: 4px 14px;
        font-size: 0.72rem;
        font-weight: 600;
      }
      .hm-audio-fab {
        position: fixed;
        right: 14px;
        bottom: 104px;
        z-index: 1082;
        width: 42px;
        height: 42px;
        border-radius: 50%;
        border: 3px solid #3b1726;
        background: linear-gradient(180deg, #fff9ec 0%, #f2dfb8 100%);
        color: #3b1726;
        display: none;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        box-shadow: 0 5px 14px rgba(18, 10, 16, 0.42);
        cursor: pointer;
      }
      .hm-audio-fab.is-spinning i {
        display: inline-block;
        animation: hmSpin 4s linear infinite;
      }
      @keyframes hmSpin {
        to { transform: rotate(360deg); }
      }
      .hm-classic-view {
        display: none;
        background: #faf5eb;
        min-height: 100vh;
        padding-bottom: 5rem;
      }
      .hm-classic-view.is-active {
        display: block;
      }
      body.has-demo-bar .hm-classic-view {
        padding-top: 44px;
      }
      .hm-classic-topbar {
        position: sticky;
        top: 0;
        z-index: 1020;
        background: rgba(43, 20, 34, 0.97);
        color: #fff8ea;
        border-bottom: 3px solid #e5b852;
        padding: 10px 0;
      }
      body.has-demo-bar .hm-classic-topbar {
        top: 44px;
      }
      .hm-classic-section {
        padding: 3.5rem 0;
      }
      .hm-classic-section.alt {
        background: #f2e7d3;
      }
      .hm-classic-heading {
        font-family: 'Cormorant Garamond', Georgia, serif;
        font-weight: 700;
        color: #3b1726;
      }
      .inv-toast {
        position: fixed;
        bottom: 24px;
        left: 50%;
        transform: translateX(-50%) translateY(16px);
        z-index: 1100;
        background: #3b1726;
        color: #fff8ea;
        border: 2px solid #e5b852;
        border-radius: 999px;
        padding: 9px 18px;
        font-size: 0.82rem;
        font-weight: 700;
        opacity: 0;
        pointer-events: none;
        transition: all 0.25s ease;
      }
      .inv-toast.is-visible {
        opacity: 1;
        transform: translateX(-50%) translateY(0);
      }
    </style>
  </head>
  <body class="theme-ballroom {{ $isDemo ? 'has-demo-bar' : '' }} scroll-locked">

    @if (! $isDemo && ! empty($isOwnerPreview) && $invitation->is_private)
      <div class="owner-preview-pill">
        <i class="bi bi-shield-lock me-1"></i> Mode Privat Aktif (1 Tamu = 1 Perangkat) · Preview Pemilik
      </div>
    @endif

    @if ($isDemo)
      @include('invitation.partials.demo-bar')
    @endif

    <!-- ================= 1. GRAND BALLROOM ROYAL WELCOME GATE ================= -->
    <section id="hmGate" class="hm-gate" aria-label="Selamat Datang di Grand Ballroom Pernikahan">
      <div class="hm-gate-bg" style="background-image: url('{{ $heroGateBg }}');" aria-hidden="true"></div>
      <div class="hm-gate-scrim" aria-hidden="true"></div>

      <div class="hm-gate-card">
        <div class="d-inline-flex align-items-center gap-1 px-3 py-1 rounded-pill mb-2" style="background:#3b1726; color:#f7d77e; font-size:.68rem; font-weight:800; letter-spacing:.14em; text-transform:uppercase;">
          <i class="bi bi-stars"></i> Grand Ballroom RPG
        </div>

        <h1 class="mb-1" style="font-family:'Cormorant Garamond',serif; font-size:clamp(2.3rem, 7vw, 3.2rem); font-weight:700; color:#3b1726; line-height:1.05;">
          {{ $invitation->groom_nickname }} <span style="color:#c48b28;">&amp;</span> {{ $invitation->bride_nickname }}
        </h1>
        <div class="small fw-semibold mb-3" style="color:#6c5749;">
          {{ $eventDate->format('d · m · Y') }} · {{ $invitation->event_city ?: 'Indonesia' }}
        </div>

        <div class="hm-card-box py-2 px-3 mb-3">
          <div style="font-size:.66rem; text-transform:uppercase; letter-spacing:.15em; color:#6c5749; font-weight:700;">Kepada Yth. Tamu VIP</div>
          <div class="fw-bold fs-6 mt-1" style="color:#2c1824;">{{ rtrim($p['guestDisplay'], ',') }}</div>
        </div>

        @if (! empty($gamePayload['initialBoothCode']))
          <div class="mb-3 px-3 py-2 rounded-3 small fw-bold" style="background:#ffe7ec; border:2px solid #94223b; color:#6e1629;">
            <i class="bi bi-camera-fill me-1"></i>
            Anda diundang foto bareng di VIP Ballroom Photobooth! (#{{ $gamePayload['initialBoothCode'] }})
          </div>
        @endif

        <div class="small fw-bold" style="color:#3b1726;">Pilih Karakter Tamu Gala Anda:</div>
        <div class="hm-avatar-picker">
          <button type="button" class="hm-avatar-opt is-selected" data-pick-avatar="male">
            <canvas class="hm-avatar-preview" width="48" height="48" data-avatar-canvas="male"></canvas>
            <span>Tamu Pria</span>
          </button>
          <button type="button" class="hm-avatar-opt" data-pick-avatar="female">
            <canvas class="hm-avatar-preview" width="48" height="48" data-avatar-canvas="female"></canvas>
            <span>Tamu Wanita</span>
          </button>
        </div>

        <button type="button" id="hmEnterGardenBtn" class="hm-hud-btn hm-btn-royal w-100 justify-content-center py-2.5 fs-6">
          <i class="bi bi-door-open-fill"></i>
          <span>Masuk ke Grand Ballroom</span>
        </button>

        <button type="button" id="hmOpenClassicDirectly" class="btn btn-link btn-sm mt-2 text-decoration-none fw-semibold" style="color:#6c5749; font-size:.76rem;">
          Atau baca dalam mode undangan klasik →
        </button>
      </div>
    </section>

    <!-- ================= 2. FULLSCREEN PLAYABLE GRAND BALLROOM RPG WORLD ================= -->
    <main id="hmThemeGameRoot" class="hm-game-root hm-venue-ballroom is-hidden" aria-label="Game Grand Ballroom Pernikahan"></main>

    <!-- ================= 3. OPTIONAL CLASSIC READING MODE (TOGGLEABLE) ================= -->
    <div id="hmClassicView" class="hm-classic-view">
      <header class="hm-classic-topbar">
        <div class="container d-flex align-items-center justify-content-between gap-2">
          <div class="fw-bold" style="font-family:'Cormorant Garamond',serif; font-size:1.35rem; color:#f7d77e;">
            {{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}
          </div>
          <button type="button" id="hmReturnToGameBtn" class="hm-hud-btn hm-btn-royal">
            <i class="bi bi-controller"></i>
            <span>Kembali ke Grand Ballroom</span>
          </button>
        </div>
      </header>

      @if ($hasSpiritual)
        <section class="hm-classic-section alt text-center">
          <div class="container" style="max-width:780px;">
            <div class="hm-card-box p-4">
              @if ($invitation->spiritual_title)
                <div class="fs-5 fw-bold mb-2" style="font-family:'Amiri',serif; color:#8f1f36;">{{ $invitation->spiritual_title }}</div>
              @endif
              @if ($invitation->spiritual_script)
                <p class="fs-4 my-3" dir="{{ $invitation->spiritual_is_rtl ? 'rtl' : 'ltr' }}" style="font-family:'Amiri',serif; line-height:2.1;">{{ $invitation->spiritual_script }}</p>
              @endif
              @if ($invitation->spiritual_translation)
                <p class="small fst-italic text-secondary mb-2">“{{ $invitation->spiritual_translation }}”</p>
              @endif
              @if ($invitation->spiritual_source)
                <div class="hm-bank-badge mb-0" style="background:#3b1726;">— {{ $invitation->spiritual_source }} —</div>
              @endif
            </div>
          </div>
        </section>
      @endif

      <section class="hm-classic-section">
        <div class="container" style="max-width:860px;">
          <div class="text-center mb-4">
            <div class="small fw-bold text-uppercase" style="color:#8f1f36; letter-spacing:.16em;">Royal Wedding Celebration</div>
            <h2 class="hm-classic-heading display-6">Mempelai Berbahagia</h2>
            <p class="small text-secondary mx-auto" style="max-width:600px;">{{ $invitation->opening_quote }}</p>
          </div>
          <div class="hm-couple-grid">
            <div class="hm-card-box text-center">
              <div class="hm-portrait-frame"><img src="{{ $p['groomPhotoUrl'] }}" alt="{{ $invitation->groom_full_name }}" /></div>
              <h3 class="hm-classic-heading fs-3 mb-1">{{ $invitation->groom_full_name }}</h3>
              @if ($invitation->groomParentsLine())
                <div class="small fw-semibold mb-2" style="color:#8f1f36;">Putra {{ $invitation->groomParentsLine() }}</div>
              @endif
              <p class="small text-secondary mb-0">{{ $invitation->groom_bio }}</p>
            </div>
            <div class="hm-card-box text-center">
              <div class="hm-portrait-frame"><img src="{{ $p['bridePhotoUrl'] }}" alt="{{ $invitation->bride_full_name }}" /></div>
              <h3 class="hm-classic-heading fs-3 mb-1">{{ $invitation->bride_full_name }}</h3>
              @if ($invitation->brideParentsLine())
                <div class="small fw-semibold mb-2" style="color:#8f1f36;">Putri {{ $invitation->brideParentsLine() }}</div>
              @endif
              <p class="small text-secondary mb-0">{{ $invitation->bride_bio }}</p>
            </div>
          </div>
        </div>
      </section>

      <section class="hm-classic-section alt">
        <div class="container" style="max-width:860px;">
          <div class="text-center mb-4">
            <div class="small fw-bold text-uppercase" style="color:#8f1f36; letter-spacing:.16em;">Save The Date</div>
            <h2 class="hm-classic-heading display-6">Informasi Acara &amp; Lokasi Ballroom</h2>
            <p class="small text-secondary mb-0">{{ $invitation->venue_address }}</p>
          </div>
          <div class="hm-couple-grid">
            <div class="hm-card-box text-center">
              <span class="hm-bank-badge" style="background:#3b1726;">01 · SAKRAL</span>
              <h4 class="hm-classic-heading fs-3">{{ $invitation->akad_title ?: 'Akad Nikah' }}</h4>
              <div class="small fw-semibold">{{ $invitation->akad_date }}</div>
              <div class="small fw-semibold mb-2" style="color:#8f1f36;">{{ $invitation->akad_time }}</div>
              <p class="small text-secondary mb-0">{{ $invitation->akad_note }}</p>
            </div>
            <div class="hm-card-box text-center">
              <span class="hm-bank-badge" style="background:#8f1f36;">02 · GALA RESEPSI</span>
              <h4 class="hm-classic-heading fs-3">{{ $invitation->resepsi_title ?: 'Resepsi' }}</h4>
              <div class="small fw-semibold">{{ $invitation->resepsi_date }}</div>
              <div class="small fw-semibold mb-2" style="color:#8f1f36;">{{ $invitation->resepsi_time }}</div>
              <p class="small text-secondary mb-0">{{ $invitation->resepsi_note }}</p>
            </div>
          </div>

          @if ($hasDresscode)
            <div class="hm-card-box text-center mt-4">
              <div class="small fw-bold text-uppercase mb-1" style="color:#8f1f36; letter-spacing:.14em;">Dress Code</div>
              <h4 class="hm-classic-heading fs-4">{{ $invitation->dresscode_title ?: 'Dress Code Acara' }}</h4>
              @if ($invitation->dresscode_note)
                <p class="small text-secondary mb-3">{{ $invitation->dresscode_note }}</p>
              @endif
              @if ($dressColors->isNotEmpty())
                <div class="hm-swatch-row">
                  @foreach ($dressColors as $c)
                    <span class="hm-swatch-chip">
                      <span class="hm-swatch-dot" style="background:{{ $c['hex'] }}"></span>
                      {{ $c['name'] ?? $c['hex'] }}
                    </span>
                  @endforeach
                </div>
              @endif
            </div>
          @endif

          @if ($invitation->hasFeature('maps') && ($invitation->maps_embed_url || $invitation->maps_url))
            <div class="hm-card-box mt-4">
              @if ($invitation->maps_embed_url)
                <iframe src="{{ $invitation->maps_embed_url }}" width="100%" height="260" style="border:0; border-radius:12px;" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Lokasi Acara"></iframe>
              @endif
              @if ($invitation->maps_url)
                <div class="text-end mt-2">
                  <a href="{{ $invitation->maps_url }}" target="_blank" rel="noopener" class="hm-hud-btn hm-btn-royal text-decoration-none">
                    <i class="bi bi-geo-alt-fill"></i> Buka Google Maps
                  </a>
                </div>
              @endif
            </div>
          @endif
        </div>
      </section>

      @if ($stories->count() && $invitation->hasFeature('story'))
        <section class="hm-classic-section">
          <div class="container" style="max-width:860px;">
            <div class="text-center mb-4">
              <div class="small fw-bold text-uppercase" style="color:#8f1f36; letter-spacing:.16em;">Our Story</div>
              <h2 class="hm-classic-heading display-6">Kisah Cinta Kami</h2>
            </div>
            <div class="row g-3">
              @foreach ($stories as $st)
                <div class="col-md-6">
                  <div class="hm-card-box h-100">
                    <img src="{{ $st['photo'] }}" alt="{{ $st['title'] }}" style="width:100%; height:180px; object-fit:cover; border-radius:12px;" class="mb-2" />
                    <div class="small fw-bold" style="color:#8f1f36;">{{ $st['date'] }}</div>
                    <h4 class="hm-classic-heading fs-4 mb-1">{{ $st['title'] }}</h4>
                    <p class="small text-secondary mb-0">{{ $st['body'] }}</p>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        </section>
      @endif

      @if ($galleries->count() && $invitation->hasFeature('gallery'))
        <section class="hm-classic-section alt">
          <div class="container" style="max-width:900px;">
            <div class="text-center mb-4">
              <div class="small fw-bold text-uppercase" style="color:#8f1f36; letter-spacing:.16em;">Gallery</div>
              <h2 class="hm-classic-heading display-6">Potret Bahagia</h2>
            </div>
            <div class="hm-gallery-grid">
              @foreach ($galleries as $item)
                <a href="{{ $item['url'] }}" data-toggle="lightbox" data-gallery="hm-ballroom-gallery" data-caption="{{ $item['caption'] }}" class="hm-gallery-item text-decoration-none">
                  <img src="{{ $item['url'] }}" alt="{{ $item['caption'] }}" loading="lazy" />
                  @if ($item['caption'])
                    <div class="hm-gallery-cap">{{ $item['caption'] }}</div>
                  @endif
                </a>
              @endforeach
            </div>
          </div>
        </section>
      @endif

      @if ($invitation->hasFeature('rsvp'))
        <section class="hm-classic-section">
          <div class="container" style="max-width:740px;">
            <div class="text-center mb-4">
              <div class="small fw-bold text-uppercase" style="color:#8f1f36; letter-spacing:.16em;">Buku Tamu VIP</div>
              <h2 class="hm-classic-heading display-6">Konfirmasi Kehadiran &amp; Doa</h2>
            </div>
            <form
              class="hm-card-box mb-3"
              id="hmClassicRsvpForm"
              method="POST"
              action="{{ $isDemo ? '#' : route('invitation.rsvp', $invitation->slug) }}"
              data-is-demo="{{ $isDemo ? '1' : '0' }}"
            >
              @csrf
              <input type="hidden" name="guest_token" value="{{ $guestToken ?? '' }}" />
              <div style="position:absolute;left:-9999px;opacity:0;pointer-events:none;" aria-hidden="true">
                <input type="text" name="website" tabindex="-1" autocomplete="off" />
              </div>
              <div class="row g-2">
                <div class="col-md-5">
                  <label class="small fw-bold mb-1">Nama Lengkap</label>
                  <input type="text" name="guest_name" class="hm-input" value="{{ $guestName }}" maxlength="100" required />
                </div>
                <div class="col-md-3 col-5">
                  <label class="small fw-bold mb-1">Jumlah</label>
                  <input type="number" name="guest_count" class="hm-input" min="1" max="10" value="1" required />
                </div>
                <div class="col-md-4 col-7">
                  <label class="small fw-bold mb-1">Konfirmasi</label>
                  <select name="attendance" class="hm-input" required>
                    <option value="hadir">Hadir</option>
                    <option value="tidak_hadir">Tidak Hadir</option>
                    <option value="ragu">Masih Ragu</option>
                  </select>
                </div>
                <div class="col-12">
                  <label class="small fw-bold mb-1">Ucapan &amp; Doa</label>
                  <textarea name="message" class="hm-input" rows="2" maxlength="400" placeholder="Tuliskan doa terbaik..."></textarea>
                </div>
                <div class="col-12 text-end">
                  <button type="submit" class="hm-hud-btn hm-btn-royal">Kirim Konfirmasi &amp; Doa</button>
                </div>
              </div>
            </form>
            <div class="hm-card-box">
              <div class="small fw-bold mb-2">Ucapan (<span id="totalWishesCount">{{ $invitation->rsvps->count() }}</span>)</div>
              <div class="hm-wishes-list" id="hmClassicWishesList">
                @forelse ($invitation->rsvps as $wish)
                  <div class="hm-wish-item">
                    <div class="d-flex justify-content-between gap-2 mb-1">
                      <strong class="small">{{ $wish->guest_name }}</strong>
                      <span class="badge rounded-pill text-bg-success" style="font-size:.66rem;">{{ $wish->attendance }}</span>
                    </div>
                    @if ($wish->message)
                      <p class="small text-secondary mb-0">{{ $wish->message }}</p>
                    @endif
                  </div>
                @empty
                  <div id="emptyWishState" class="small text-center text-secondary py-2">Belum ada ucapan.</div>
                @endforelse
              </div>
            </div>
          </div>
        </section>
      @endif

      @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
        <section class="hm-classic-section alt">
          <div class="container" style="max-width:860px;">
            <div class="text-center mb-4">
              <div class="small fw-bold text-uppercase" style="color:#8f1f36; letter-spacing:.16em;">Tanda Kasih</div>
              <h2 class="hm-classic-heading display-6">Kirim Hadiah</h2>
            </div>
            <div class="hm-gift-grid">
              @foreach ($invitation->gifts as $gift)
                <div class="hm-gift-card">
                  <div class="hm-bank-badge" style="background:#3b1726;">{{ $gift->bank_name }}</div>
                  @if ($gift->qr_image_path)
                    <div><img src="{{ Invitation::resolveAsset($gift->qr_image_path) }}" alt="{{ $gift->bank_name }}" style="max-width:170px; width:100%; border-radius:12px;" class="my-2" /></div>
                    <div class="small text-secondary">{{ $gift->account_holder ?: 'Scan QR' }}</div>
                  @else
                    <div class="hm-acc-num my-1">{{ $gift->account_number }}</div>
                    <div class="small text-secondary mb-3">a.n. {{ $gift->account_holder }}</div>
                    <button type="button" class="hm-hud-btn hm-btn-royal w-100 justify-content-center copy-account-btn" data-copy="{{ $gift->account_number }}" data-label="{{ $gift->bank_name }}">
                      <i class="bi bi-copy"></i> Salin No. Rekening
                    </button>
                  @endif
                </div>
              @endforeach
            </div>
          </div>
        </section>
      @endif

      @include('invitation.partials.wedding-closing', [
        'invitation' => $invitation,
        'variant' => 'classic',
        'bgUrls' => $p['closingBgUrls'],
      ])
    </div>

    <!-- Background Wedding Music -->
    <audio id="song" loop><source src="{{ $p['musicUrl'] }}" type="audio/mp3" /></audio>
    <button type="button" id="hmAudioFab" class="hm-audio-fab" aria-label="Musik Latar">
      <i class="bi bi-disc"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bs5-lightbox@1.8.3/dist/index.bundle.min.js"></script>
    <script src="{{ asset('js/invitation-core.js') }}?v={{ filemtime(public_path('js/invitation-core.js')) }}"></script>
    <script src="{{ asset('js/wedding-garden-game.js') }}?v={{ filemtime(public_path('js/wedding-garden-game.js')) }}"></script>

    <script>
      (function () {
        const payload = @json($gamePayload);
        const gateEl = document.getElementById('hmGate');
        const gameRoot = document.getElementById('hmThemeGameRoot');
        const classicEl = document.getElementById('hmClassicView');
        const audioFab = document.getElementById('hmAudioFab');
        const songEl = document.getElementById('song');
        let selectedAvatar = 'male';
        let game = null;
        let wasPlayingBeforeVideo = false;

        const spriteImg = new Image();
        spriteImg.onload = function () {
          document.querySelectorAll('[data-avatar-canvas]').forEach((cv) => {
            const c = cv.getContext('2d');
            c.imageSmoothingEnabled = false;
            c.clearRect(0, 0, cv.width, cv.height);
            const row = cv.dataset.avatarCanvas === 'female' ? 2 : 0;
            c.drawImage(spriteImg, 0, row * 32, 32, 32, 0, 0, 48, 48);
          });
        };
        spriteImg.src = payload.charactersUrl || (payload.gameAssetsBase + 'sprites-characters.png?v=3');

        document.querySelectorAll('[data-pick-avatar]').forEach((btn) => {
          btn.addEventListener('click', () => {
            selectedAvatar = btn.dataset.pickAvatar;
            document.querySelectorAll('[data-pick-avatar]').forEach((b) => b.classList.remove('is-selected'));
            btn.classList.add('is-selected');
          });
        });

        const audio = InvCore.createAudio(songEl, (playing) => {
          audioFab.style.display = 'inline-flex';
          audioFab.classList.toggle('is-spinning', playing);
          audioFab.innerHTML = playing ? '<i class="bi bi-disc"></i>' : '<i class="bi bi-pause-circle"></i>';
        });
        audioFab.addEventListener('click', () => audio.toggle());

        function enterBallroom() {
          gateEl.classList.add('is-hidden');
          classicEl.classList.remove('is-active');
          InvCore.lockScroll();
          gameRoot.classList.remove('is-hidden');
          audio.play();

          if (!game) {
            game = window.WeddingGardenGame.mount(gameRoot, payload, {
              mode: 'theme',
              avatar: selectedAvatar,
              onToggleClassic: showClassic,
              onPauseMusic: () => {
                wasPlayingBeforeVideo = audio.isPlaying();
                if (wasPlayingBeforeVideo) audio.pause();
              },
              onResumeMusic: () => {
                if (wasPlayingBeforeVideo) {
                  wasPlayingBeforeVideo = false;
                  audio.play();
                }
              },
            });
          } else {
            game.setAvatar(selectedAvatar);
          }
          game.start();
        }

        function showClassic() {
          if (game) game.pause();
          gateEl.classList.add('is-hidden');
          gameRoot.classList.add('is-hidden');
          classicEl.classList.add('is-active');
          InvCore.unlockScroll();
          audio.play();
        }

        document.getElementById('hmEnterGardenBtn').addEventListener('click', enterBallroom);
        document.getElementById('hmOpenClassicDirectly').addEventListener('click', showClassic);
        document.getElementById('hmReturnToGameBtn').addEventListener('click', enterBallroom);

        InvCore.initCopy('.copy-account-btn');
        InvCore.initRsvp({
          form: document.getElementById('hmClassicRsvpForm'),
          listEl: document.getElementById('hmClassicWishesList'),
          renderCard(item) {
            const div = document.createElement('div');
            div.className = 'hm-wish-item';
            div.innerHTML = `<div class="d-flex justify-content-between gap-2 mb-1"><strong class="small"></strong><span class="badge rounded-pill text-bg-success" style="font-size:.66rem;"></span></div><p class="small text-secondary mb-0"></p>`;
            div.querySelector('strong').textContent = item.guest_name || '';
            div.querySelector('.badge').textContent = InvCore.attendanceLabel(item.attendance, item.guest_count);
            div.querySelector('p').textContent = item.message || '';
            return div;
          },
        });
      })();
    </script>
  </body>
</html>
