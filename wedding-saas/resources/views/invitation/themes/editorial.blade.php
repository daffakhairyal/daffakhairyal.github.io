@php
    use App\Models\Invitation;
    use App\Support\InvitationPresenter;

    $p = InvitationPresenter::data($invitation, $guestSalutation ?? null, $guestName ?? null, $withPartner ?? true);
    $eventDate = $p['eventDate'];
    $stories = $p['stories'];
    $galleries = $p['galleries'];
    $dressColors = collect($invitation->dresscode_colors ?? [])->filter(fn ($c) => ! empty($c['hex']))->values();
    $dressPhotos = collect($invitation->dresscode_photos ?? [])->filter(fn ($ph) => ! empty($ph['path']))->values();
    $hasDresscode = (bool) ($invitation->dresscode_enabled ?? false) && ($dressColors->isNotEmpty() || $dressPhotos->isNotEmpty() || filled($invitation->dresscode_title) || filled($invitation->dresscode_note));
    $hasSpiritual = (bool) ($invitation->spiritual_enabled ?? false) && (filled($invitation->spiritual_script) || filled($invitation->spiritual_translation));
    $hadirTotal = $invitation->rsvps->where('attendance', 'hadir')->count();
    $tidakHadirTotal = $invitation->rsvps->where('attendance', 'tidak_hadir')->count();
    $raguTotal = $invitation->rsvps->where('attendance', 'ragu')->count();
@endphp
<!doctype html>
<html lang="id" class="scroll-locked">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }} — {{ $invitation->title }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/qavya-mark.svg') }}" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Bodoni+Moda:ital,opsz,wght@0,6..96,500;0,6..96,700;1,6..96,500&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="{{ asset('css/theme-editorial.css') }}?v={{ filemtime(public_path('css/theme-editorial.css')) }}" />
    <style>:root { --ed-hero-bg: url('{{ $p['heroUrl'] }}'); }</style>
  </head>
  <body class="theme-editorial {{ $isDemo ? 'has-demo-bar' : '' }} scroll-locked">

    @if (! $isDemo && ! empty($isOwnerPreview) && $invitation->is_private)
      <div class="owner-preview-pill">
        <i class="bi bi-shield-lock me-1"></i> Mode Privat Aktif (1 Tamu = 1 Perangkat) · Preview Pemilik
      </div>
    @endif

    @if ($isDemo)
      @include('invitation.partials.demo-bar')
    @endif

    <!-- ================= MAGAZINE COVER GATE ================= -->
    <section id="edGate" class="ed-gate" aria-label="Buka Undangan Editorial">
      @include('invitation.partials.bg-fader', ['urls' => $p['heroBgUrls'], 'interval' => 5500, 'filter' => 'grayscale(45%) contrast(1.06) brightness(0.45)'])
      <div class="ed-magazine">
        <div class="d-flex justify-content-between small text-uppercase mb-2" style="font-size:.66rem; letter-spacing:.2em; opacity:.75;">
          <span>THE WEDDING ISSUE</span>
          <span>VOL. {{ $eventDate->format('Y') }}</span>
        </div>
        <div class="ed-masthead">{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}</div>
        <div class="small text-uppercase mb-3" style="letter-spacing:.22em; color:var(--ed-taupe);">
          {{ $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y') }} · {{ $invitation->event_city ?: 'Indonesia' }}
        </div>

        <div class="py-3 my-3 border-top border-bottom" style="border-color:rgba(250,249,246,.22)!important;">
          <div class="text-uppercase" style="font-size:.64rem; letter-spacing:.22em; opacity:.7;">Specially Addressed To</div>
          <div class="fs-5 ed-serif fst-italic mt-1">{{ $p['guestDisplay'] }}</div>
        </div>

        <button type="button" class="ed-btn-ink w-100" onclick="openEditorialIssue()">
          <span>Buka Edisi Undangan</span>
          <i class="bi bi-arrow-right"></i>
        </button>
      </div>
    </section>

    <!-- ================= STICKY EDITORIAL NAV ================= -->
    <header class="ed-nav">
      <div class="container d-flex align-items-center justify-content-between gap-3">
        <a href="#top" class="ed-serif text-decoration-none text-dark fs-4 fw-semibold flex-shrink-0">
          {{ $invitation->groom_nickname }} <span class="fst-italic fw-normal">&amp;</span> {{ $invitation->bride_nickname }}
        </a>
        <nav class="ed-nav-links" aria-label="Navigasi Undangan">
          <a class="ed-nav-link" href="#mempelai">Mempelai</a>
          <a class="ed-nav-link" href="#acara">Acara &amp; Dresscode</a>
          @if ($stories->count() && $invitation->hasFeature('story'))
            <a class="ed-nav-link" href="#kisah">Kisah</a>
          @endif
          @if ($galleries->count() && $invitation->hasFeature('gallery'))
            <a class="ed-nav-link" href="#galeri">Galeri</a>
          @endif
          @if ($invitation->hasFeature('rsvp'))
            <a class="ed-nav-link" href="#rsvp">RSVP</a>
          @endif
          @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
            <a class="ed-nav-link" href="#hadiah">Hadiah</a>
          @endif
        </nav>
      </div>
    </header>

    <!-- ================= EDITORIAL HERO SPREAD ================= -->
    <section id="top" class="ed-hero">
      <div class="container">
        <div class="text-center mb-4" data-reveal>
          <div class="ed-kicker mb-2">{{ $invitation->title }} · {{ $invitation->event_city ?: 'Indonesia' }}</div>
          <h1 class="ed-serif mb-2" style="font-size:clamp(3rem,8vw,5.6rem); line-height:0.98; letter-spacing:-0.01em;">
            {{ $invitation->groom_nickname }} <span class="fst-italic fw-normal" style="color:var(--ed-taupe);">&amp;</span> {{ $invitation->bride_nickname }}
          </h1>
          <div class="small text-uppercase mt-2" style="letter-spacing:.22em; color:var(--ed-muted);">
            {{ $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y') }}
          </div>
          <div class="ed-countdown">
            <div class="ed-cd-box"><div class="ed-cd-num" data-cd="days">00</div><div class="ed-cd-label">Hari</div></div>
            <div class="ed-cd-box"><div class="ed-cd-num" data-cd="hours">00</div><div class="ed-cd-label">Jam</div></div>
            <div class="ed-cd-box"><div class="ed-cd-num" data-cd="minutes">00</div><div class="ed-cd-label">Menit</div></div>
            <div class="ed-cd-box"><div class="ed-cd-num" data-cd="seconds">00</div><div class="ed-cd-label">Detik</div></div>
          </div>
        </div>

        <div class="ed-hero-frame mx-auto" style="max-width:980px;" data-reveal data-delay="90">
          <div class="position-relative overflow-hidden w-100" style="aspect-ratio: 16 / 10;">
            @include('invitation.partials.bg-fader', ['urls' => $p['heroBgUrls'], 'interval' => 5500, 'filter' => 'grayscale(22%) contrast(1.04)'])
          </div>
        </div>
      </div>
    </section>

    <!-- ================= AYAT & ROHANI ================= -->
    @if ($hasSpiritual)
      <section class="ed-section ed-section-ink text-center position-relative overflow-hidden">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'spiritual', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(16,14,13,0.52) 0%, rgba(16,14,13,0.34) 50%, rgba(16,14,13,0.58) 100%);'])
        <div class="container position-relative z-2" style="max-width:820px;" data-reveal>
          @if ($invitation->spiritual_title)
            <div class="fs-5 mb-3 {{ $invitation->spiritual_is_rtl ? 'ed-arabic' : 'ed-kicker' }}" style="color:var(--ed-taupe);">
              {{ $invitation->spiritual_title }}
            </div>
          @endif
          @if ($invitation->spiritual_script)
            <p class="fs-3 mb-3 {{ $invitation->spiritual_is_rtl ? 'ed-arabic' : 'ed-serif' }}" dir="{{ $invitation->spiritual_is_rtl ? 'rtl' : 'ltr' }}">
              {{ $invitation->spiritual_script }}
            </p>
          @endif
          @if ($invitation->spiritual_translation)
            <p class="mb-3" style="color:rgba(250,249,246,.82); line-height:1.85;">“{{ $invitation->spiritual_translation }}”</p>
          @endif
          @if ($invitation->spiritual_source)
            <div class="small text-uppercase" style="letter-spacing:.22em; color:var(--ed-taupe);">— {{ $invitation->spiritual_source }} —</div>
          @endif
        </div>
      </section>
    @endif

    <!-- ================= PROFIL MEMPELAI (EDITORIAL SPREAD) ================= -->
    <section id="mempelai" class="ed-section position-relative overflow-hidden {{ count($invitation->customSectionBgUrls('couple')) ? 'ed-has-photo-bg' : '' }}">
      @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'couple', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(16,14,13,0.52) 0%, rgba(16,14,13,0.34) 50%, rgba(16,14,13,0.58) 100%);'])
      <div class="container position-relative z-2">
        @include('invitation.partials.couple-prewed', ['invitation' => $invitation, 'variant' => 'editorial'])

        <div class="text-center mb-5 mx-auto" style="max-width:720px;" data-reveal>
          <div class="ed-kicker mb-2">Walimatul Ursy</div>
          <h2 class="ed-serif display-5 mb-3">Mempelai Berbahagia</h2>
          <p class="text-secondary small lh-lg mb-0">{{ $invitation->opening_quote }}</p>
        </div>

        <div class="row g-5 align-items-center justify-content-center">
          <div class="col-md-5 text-center" data-reveal>
            <img src="{{ $p['groomPhotoUrl'] }}" alt="{{ $invitation->groom_full_name }}" class="ed-portrait mb-3" />
            <div class="ed-kicker mb-1">The Groom</div>
            <h3 class="ed-serif fs-2 mb-1">{{ $invitation->groom_full_name }}</h3>
            @if ($invitation->groomParentsLine())
              <div class="small fw-semibold mb-2 ed-couple-parents" style="color:var(--ed-muted);">{{ $invitation->groomParentsLine() }}</div>
            @endif
            <p class="small text-secondary mx-auto mb-0" style="max-width:320px;">{{ $invitation->groom_bio }}</p>
          </div>

          <div class="col-md-2 text-center">
            <div class="ed-serif fst-italic display-3" style="color:var(--ed-taupe);">&amp;</div>
          </div>

          <div class="col-md-5 text-center" data-reveal data-delay="90">
            <img src="{{ $p['bridePhotoUrl'] }}" alt="{{ $invitation->bride_full_name }}" class="ed-portrait mb-3" />
            <div class="ed-kicker mb-1">The Bride</div>
            <h3 class="ed-serif fs-2 mb-1">{{ $invitation->bride_full_name }}</h3>
            @if ($invitation->brideParentsLine())
              <div class="small fw-semibold mb-2 ed-couple-parents" style="color:var(--ed-muted);">{{ $invitation->brideParentsLine() }}</div>
            @endif
            <p class="small text-secondary mx-auto mb-0" style="max-width:320px;">{{ $invitation->bride_bio }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= INFORMASI ACARA, MAPS & DRESSCODE ================= -->
    <section id="acara" class="ed-section ed-section-stone position-relative overflow-hidden {{ count($invitation->customSectionBgUrls('info')) ? 'ed-has-photo-bg' : '' }}">
      @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'info', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(16,14,13,0.52) 0%, rgba(16,14,13,0.34) 50%, rgba(16,14,13,0.58) 100%);'])
      <div class="container position-relative z-2">
        <div class="text-center mb-5" data-reveal>
          <div class="ed-kicker mb-2">Save The Date</div>
          <h2 class="ed-serif display-5">Rangkaian Acara &amp; Lokasi</h2>
        </div>

        <div class="row g-4 mb-4">
          <div class="col-md-6" data-reveal>
            <div class="ed-card h-100 text-center">
              <div class="ed-kicker mb-2">Chapter 01</div>
              <h3 class="ed-serif fs-2 mb-2">{{ $invitation->akad_title ?: 'Akad Nikah' }}</h3>
              <div class="fw-semibold small">{{ $invitation->akad_date }}</div>
              <div class="small mb-3" style="color:var(--ed-taupe); font-weight:700;">{{ $invitation->akad_time }}</div>
              <p class="small text-secondary mb-0">{{ $invitation->akad_note }}</p>
            </div>
          </div>
          <div class="col-md-6" data-reveal data-delay="80">
            <div class="ed-card h-100 text-center">
              <div class="ed-kicker mb-2">Chapter 02</div>
              <h3 class="ed-serif fs-2 mb-2">{{ $invitation->resepsi_title ?: 'Resepsi' }}</h3>
              <div class="fw-semibold small">{{ $invitation->resepsi_date ?: $invitation->akad_date }}</div>
              <div class="small mb-3" style="color:var(--ed-taupe); font-weight:700;">{{ $invitation->resepsi_time }}</div>
              <p class="small text-secondary mb-0">{{ $invitation->resepsi_note }}</p>
            </div>
          </div>
        </div>

        <div class="row g-4">
          @if ($invitation->hasFeature('maps'))
            <div class="col-lg-{{ $hasDresscode ? '6' : '12' }}" data-reveal>
              <div class="ed-card h-100 d-flex flex-column">
                <div class="ed-kicker mb-1">Venue</div>
                <h4 class="ed-serif fs-3 mb-2">Lokasi Pernikahan</h4>
                <p class="small text-secondary mb-3"><i class="bi bi-geo-alt me-1"></i>{{ $invitation->venue_address }}</p>
                @if ($invitation->maps_embed_url)
                  <div class="ratio ratio-16x9 border mb-3">
                    <iframe src="{{ $invitation->maps_embed_url }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta Lokasi"></iframe>
                  </div>
                @endif
                @if ($invitation->maps_url)
                  <div class="mt-auto">
                    <a href="{{ $invitation->maps_url }}" target="_blank" rel="noopener" class="ed-btn-dark">Buka Google Maps</a>
                  </div>
                @endif
              </div>
            </div>
          @endif

          @if ($hasDresscode)
            <div class="col-lg-{{ $invitation->hasFeature('maps') ? '6' : '12' }}" data-reveal data-delay="80">
              <div class="ed-card h-100">
                <div class="ed-kicker mb-1">Style Guide</div>
                <h4 class="ed-serif fs-3 mb-2">{{ $invitation->dresscode_title ?: 'Dress Code' }}</h4>
                @if ($invitation->dresscode_note)
                  <p class="small text-secondary mb-3">{{ $invitation->dresscode_note }}</p>
                @endif
                @if ($dressColors->isNotEmpty())
                  <div class="d-flex flex-wrap gap-2 mb-4">
                    @foreach ($dressColors as $color)
                      <span class="ed-swatch">
                        <span class="ed-swatch-dot" style="background:{{ $color['hex'] }}"></span>
                        <span>{{ $color['name'] ?? $color['hex'] }}</span>
                      </span>
                    @endforeach
                  </div>
                @endif
                @if ($dressPhotos->isNotEmpty())
                  <div class="row g-2">
                    @foreach ($dressPhotos as $ph)
                      <div class="col-4">
                        <a href="{{ Invitation::resolveAsset($ph['path']) }}" data-toggle="lightbox" data-gallery="ed-dresscode" data-caption="{{ $ph['caption'] ?? 'Dresscode' }}" class="d-block text-decoration-none">
                          <img src="{{ Invitation::resolveAsset($ph['path']) }}" alt="{{ $ph['caption'] ?? 'Dresscode' }}" class="w-100" style="aspect-ratio:3/4; object-fit:cover;" />
                          @if (! empty($ph['caption']))
                            <div class="text-truncate text-secondary mt-1" style="font-size:.7rem;">{{ $ph['caption'] }}</div>
                          @endif
                        </a>
                      </div>
                    @endforeach
                  </div>
                @endif
              </div>
            </div>
          @endif
        </div>
      </div>
    </section>

    <!-- ================= OUR STORY (MAGAZINE CHAPTERS) ================= -->
    @if ($stories->count() && $invitation->hasFeature('story'))
      <section id="kisah" class="ed-section">
        <div class="container">
          <div class="text-center mb-5" data-reveal>
            <div class="ed-kicker mb-2">Editorial Story</div>
            <h2 class="ed-serif display-5">Perjalanan Cinta Kami</h2>
          </div>
          <div class="row g-4">
            @foreach ($stories as $idx => $st)
              <div class="col-md-6 col-lg-3" data-reveal data-delay="{{ ($idx % 4) * 60 }}">
                <div class="ed-card p-0 h-100">
                  <img src="{{ $st['photo'] }}" alt="{{ $st['title'] }}" class="w-100" style="aspect-ratio:4/3; object-fit:cover; filter:grayscale(22%);" />
                  <div class="p-3">
                    <div class="ed-kicker mb-1">{{ $st['date'] ?: 'Chapter ' . ($idx + 1) }}</div>
                    <h4 class="ed-serif fs-4 mb-2">{{ $st['title'] }}</h4>
                    <p class="small text-secondary mb-0">{{ $st['body'] }}</p>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= VIDEO & GALERI ================= -->
    @if ($invitation->video_youtube_id && $invitation->hasFeature('video'))
      <section class="ed-section ed-section-stone">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="ed-kicker mb-2">Motion Picture</div>
            <h2 class="ed-serif display-5">{{ $invitation->video_title ?: 'Our Moments in Motion' }}</h2>
          </div>
          <div class="ed-video-frame mx-auto" style="max-width:900px;" id="edVideoFrame" data-youtube-id="{{ $invitation->video_youtube_id }}" data-reveal>
            <div class="ed-video-poster" id="edVideoPoster">
              <img src="{{ $p['videoPosterUrl'] }}" alt="Video" />
              <div class="position-relative z-2 text-center px-3 text-white">
                <button type="button" id="edPlayVideoBtn" class="ed-btn-ink"><i class="bi bi-play-fill"></i> Putar Film</button>
              </div>
            </div>
            <div class="ed-video-mount" id="edVideoMount"></div>
            <button type="button" id="edCloseVideoBtn" class="btn btn-sm btn-dark position-absolute top-0 end-0 m-3 z-3 d-none">Tutup</button>
          </div>
        </div>
      </section>
    @endif

    @if ($galleries->count() && $invitation->hasFeature('gallery'))
      <section id="galeri" class="ed-section position-relative overflow-hidden {{ count($invitation->customSectionBgUrls('gallery')) ? 'ed-has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'gallery', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(16,14,13,0.52) 0%, rgba(16,14,13,0.34) 50%, rgba(16,14,13,0.58) 100%);'])
        <div class="container position-relative z-2">
          <div class="text-center mb-4" data-reveal>
            <div class="ed-kicker mb-2">Lookbook</div>
            <h2 class="ed-serif display-5">Galeri Potret</h2>
          </div>
          <div class="row g-3">
            @foreach ($galleries as $idx => $g)
              <div class="col-6 col-md-4" data-reveal data-delay="{{ ($idx % 3) * 60 }}">
                <a href="{{ $g['url'] }}" data-toggle="lightbox" data-gallery="ed-gallery" data-caption="{{ $g['caption'] }}" class="d-block border p-2 bg-white text-decoration-none">
                  <img src="{{ $g['url'] }}" alt="{{ $g['caption'] }}" class="w-100" style="aspect-ratio:4/3; object-fit:cover; filter:grayscale(18%);" />
                </a>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= RSVP & AMPLOP DIGITAL ================= -->
    @if ($invitation->hasFeature('rsvp'))
      <section id="rsvp" class="ed-section ed-section-stone position-relative overflow-hidden {{ count($invitation->customSectionBgUrls('rsvp')) ? 'ed-has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'rsvp', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(16,14,13,0.52) 0%, rgba(16,14,13,0.34) 50%, rgba(16,14,13,0.58) 100%);'])
        <div class="container position-relative z-2">
          <div class="text-center mb-4" data-reveal>
            <div class="ed-kicker mb-2">Répondez S’il Vous Plaît</div>
            <h2 class="ed-serif display-5">Konfirmasi Kehadiran &amp; Doa</h2>
          </div>
          <div class="row g-4">
            <div class="col-lg-6" data-reveal>
              <form class="ed-card h-100" id="rsvpForm" method="POST" action="{{ $isDemo ? '#' : route('invitation.rsvp', $invitation->slug) }}" data-is-demo="{{ $isDemo ? '1' : '0' }}">
                @csrf
                <input type="hidden" name="guest_token" value="{{ $guestToken ?? '' }}" />
                <div style="position:absolute;left:-9999px;opacity:0;pointer-events:none;" aria-hidden="true">
                  <input type="text" name="website" tabindex="-1" autocomplete="off" />
                </div>
                <div class="row g-3">
                  <div class="col-12">
                    <label class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" class="form-control rounded-0" name="guest_name" value="{{ $guestName }}" maxlength="100" required />
                  </div>
                  <div class="col-5">
                    <label class="form-label small fw-semibold">Jumlah Tamu</label>
                    <input type="number" class="form-control rounded-0" name="guest_count" min="1" max="10" value="1" required />
                  </div>
                  <div class="col-7">
                    <label class="form-label small fw-semibold">Konfirmasi</label>
                    <select name="attendance" class="form-select rounded-0" required>
                      <option value="hadir">Hadir</option>
                      <option value="tidak_hadir">Tidak Hadir</option>
                      <option value="ragu">Masih Ragu</option>
                    </select>
                  </div>
                  <div class="col-12">
                    <div class="d-flex justify-content-between mb-1">
                      <label class="form-label small fw-semibold mb-0">Ucapan &amp; Doa</label>
                      <span id="msgCharCounter" class="small text-secondary">0 / 400</span>
                    </div>
                    <textarea class="form-control rounded-0" name="message" rows="3" maxlength="400" placeholder="Tuliskan doa terbaik Anda..."></textarea>
                  </div>
                  <div class="col-12 d-flex justify-content-between align-items-center pt-1">
                    <span class="small text-secondary"><i class="bi bi-shield-check me-1"></i>Anti-spam</span>
                    <button type="submit" class="ed-btn-dark">Kirim Ucapan</button>
                  </div>
                </div>
              </form>
            </div>
            <div class="col-lg-6" data-reveal data-delay="90">
              <div class="ed-card h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center pb-3 mb-2 border-bottom">
                  <strong class="small text-uppercase" style="letter-spacing:.12em;">Guestbook (<span id="totalWishesCount">{{ $invitation->rsvps->count() }}</span>)</strong>
                  <div class="d-flex gap-1 small">
                    <span class="badge text-bg-dark">Hadir: <span id="hadirWishesCount">{{ $hadirTotal }}</span></span>
                    <span class="badge text-bg-secondary">Ragu: <span id="raguWishesCount">{{ $raguTotal }}</span></span>
                    <span class="badge text-bg-light border text-dark">Tidak: <span id="tidakHadirWishesCount">{{ $tidakHadirTotal }}</span></span>
                  </div>
                </div>
                <div class="ed-wishes-scroll flex-grow-1" id="wishesScrollBox">
                  <div id="wishesList">
                    @forelse ($invitation->rsvps as $rsvp)
                      <div class="ed-wish-item">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                          <strong class="small">{{ $rsvp->guest_name }}</strong>
                          <span class="small text-uppercase text-muted" style="font-size:.7rem;">{{ $rsvp->attendance === 'hadir' ? 'Hadir (' . $rsvp->guest_count . ')' : ($rsvp->attendance === 'ragu' ? 'Ragu' : 'Tidak Hadir') }}</span>
                        </div>
                        @if ($rsvp->message)
                          <p class="small text-secondary mb-0">{{ $rsvp->message }}</p>
                        @endif
                      </div>
                    @empty
                      <div id="emptyWishState" class="text-center text-secondary py-4 small">Jadilah yang pertama menulis doa restu.</div>
                    @endforelse
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    @endif

    @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
      <section id="hadiah" class="ed-section position-relative overflow-hidden {{ count($invitation->customSectionBgUrls('gifts')) ? 'ed-has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'gifts', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(16,14,13,0.52) 0%, rgba(16,14,13,0.34) 50%, rgba(16,14,13,0.58) 100%);'])
        <div class="container position-relative z-2">
          <div class="text-center mb-4" data-reveal>
            <div class="ed-kicker mb-2">Wedding Gift</div>
            <h2 class="ed-serif display-5">Tanda Kasih Digital</h2>
          </div>
          <div class="row g-3 justify-content-center">
            @foreach ($invitation->gifts as $gift)
              <div class="col-md-4" data-reveal>
                <div class="ed-card text-center h-100">
                  <div class="ed-kicker mb-2">{{ $gift->bank_name }}</div>
                  @if ($gift->account_number)
                    <div class="ed-serif fs-3 my-2">{{ $gift->account_number }}</div>
                  @endif
                  <div class="small text-secondary mb-3">{{ $gift->account_holder }}</div>
                  @if ($gift->qr_image_path)
                    <img src="{{ Invitation::resolveAsset($gift->qr_image_path) }}" alt="QRIS" class="border mb-2" style="max-width:150px;" />
                  @endif
                  @if ($gift->account_number)
                    <div>
                      <button type="button" class="ed-btn-dark py-2 px-3 copy-account-btn" data-copy="{{ $gift->account_number }}" data-label="{{ $gift->bank_name }}">Salin Rekening</button>
                    </div>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= TERIMA KASIH & PENUTUP ================= -->
    @include('invitation.partials.wedding-closing', [
      'invitation' => $invitation,
      'variant' => 'editorial',
      'bgUrls' => $p['closingBgUrls'],
    ])

    <audio id="bgMusic" loop preload="none"><source src="{{ $p['musicUrl'] }}" type="audio/mpeg" /></audio>
    <button type="button" id="audioToggleBtn" class="ed-audio-fab d-none" aria-label="Putar/Jeda Musik"><i class="bi bi-music-note-beamed" id="audioToggleIcon"></i></button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bs5-lightbox@1.8.3/dist/index.bundle.min.js"></script>
    <script src="{{ asset('js/invitation-core.js') }}?v={{ filemtime(public_path('js/invitation-core.js')) }}"></script>
    <script>
      (function () {
        const audio = InvCore.createAudio(document.getElementById('bgMusic'), (playing) => {
          const icon = document.getElementById('audioToggleIcon');
          if (icon) icon.className = playing ? 'bi bi-pause-fill fs-5' : 'bi bi-music-note-beamed';
        });
        window.openEditorialIssue = function () {
          document.getElementById('edGate')?.classList.add('is-hidden');
          InvCore.unlockScroll();
          document.getElementById('audioToggleBtn')?.classList.remove('d-none');
          audio.play();
        };
        document.getElementById('audioToggleBtn')?.addEventListener('click', () => audio.toggle());
        InvCore.countdown({{ $eventDate->timestamp * 1000 }}, (t) => {
          const pad = (n) => String(n).padStart(2, '0');
          document.querySelector('[data-cd="days"]').textContent = pad(t.days);
          document.querySelector('[data-cd="hours"]').textContent = pad(t.hours);
          document.querySelector('[data-cd="minutes"]').textContent = pad(t.minutes);
          document.querySelector('[data-cd="seconds"]').textContent = pad(t.seconds);
        });
        InvCore.initReveal();
        InvCore.initCopy();
        InvCore.initVideo({
          frame: document.getElementById('edVideoFrame'),
          poster: document.getElementById('edVideoPoster'),
          mount: document.getElementById('edVideoMount'),
          playBtn: document.getElementById('edPlayVideoBtn'),
          closeBtn: document.getElementById('edCloseVideoBtn'),
          onPlay: () => audio.pause(),
        });
        InvCore.initRsvp({
          form: document.getElementById('rsvpForm'),
          counterEl: document.getElementById('msgCharCounter'),
          listEl: document.getElementById('wishesList'),
          scrollBox: document.getElementById('wishesScrollBox'),
          renderCard(d) {
            const card = document.createElement('div');
            card.className = 'ed-wish-item';
            const head = document.createElement('div');
            head.className = 'd-flex justify-content-between align-items-center mb-1';
            const nm = document.createElement('strong');
            nm.className = 'small';
            nm.textContent = d.guest_name || 'Tamu';
            const st = document.createElement('span');
            st.className = 'small text-uppercase text-muted';
            st.style.fontSize = '.7rem';
            st.textContent = InvCore.attendanceLabel(d.attendance, d.guest_count);
            head.append(nm, st);
            card.appendChild(head);
            if (d.message) {
              const p = document.createElement('p');
              p.className = 'small text-secondary mb-0';
              p.textContent = d.message;
              card.appendChild(p);
            }
            return card;
          },
        });
      })();
    </script>
  </body>
</html>
