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
    $hasVideo = filled($invitation->video_youtube_id) && $invitation->hasFeature('video');
    $hadirTotal = $invitation->rsvps->where('attendance', 'hadir')->count();
    $tidakHadirTotal = $invitation->rsvps->where('attendance', 'tidak_hadir')->count();
    $raguTotal = $invitation->rsvps->where('attendance', 'ragu')->count();
    $vividScrim = 'background: linear-gradient(180deg, rgba(17,17,22,0.58) 0%, rgba(17,17,22,0.4) 50%, rgba(17,17,22,0.68) 100%);';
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
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Bangers&family=Bebas+Neue&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="{{ asset('css/theme-marvel.css') }}?v={{ filemtime(public_path('css/theme-marvel.css')) }}" />
  </head>
  <body class="theme-marvel {{ $isDemo ? 'has-demo-bar' : '' }} scroll-locked">

    @if (! $isDemo && ! empty($isOwnerPreview) && $invitation->is_private)
      <div class="owner-preview-pill">
        <i class="bi bi-shield-lock me-1"></i> Mode Privat Aktif (1 Tamu = 1 Perangkat) · Preview Pemilik
      </div>
    @endif

    @if ($isDemo)
      @include('invitation.partials.demo-bar')
    @endif

    <!-- ================= COMIC COLLECTOR'S ISSUE #01 GATE ================= -->
    <section id="cmGate" class="cm-gate" aria-label="Buka Undangan Comic">
      @include('invitation.partials.bg-fader', ['urls' => $p['heroBgUrls'], 'interval' => 5500])
      <div class="cm-gate-scrim" aria-hidden="true"></div>
      <div class="cm-issue-cover">
        <div class="cm-masthead">
          <span class="cm-display fs-4 lh-1">QAVYA COMICS</span>
          <span class="cm-masthead-badge">ISSUE #01 · {{ $eventDate->format('Y') }}</span>
        </div>
        <div class="p-4">
          <div class="cm-caption-box mb-3">SPECIAL WEDDING EDITION!</div>
          <h1 class="cm-display mb-1" style="font-size:clamp(2.8rem, 8.5vw, 4rem); color:var(--cm-red); text-shadow:3px 3px 0 var(--cm-ink); line-height:1;">
            {{ $invitation->groom_nickname }} <span style="color:var(--cm-gold);">&amp;</span> {{ $invitation->bride_nickname }}
          </h1>
          <div class="cm-condensed fs-6 text-dark mb-2">
            {{ $eventDate->format('d · m · Y') }} — {{ strtoupper($invitation->event_city ?: 'INDONESIA') }}
          </div>

          <div class="cm-guest-box">
            <div class="text-uppercase fw-bold" style="font-size:.66rem; letter-spacing:.18em; color:var(--cm-red);">VIP GUEST PASS · KEPADA YTH.</div>
            <div class="fw-extrabold fs-5 mt-1">{{ rtrim($p['guestDisplay'], ',') }}</div>
          </div>

          <button type="button" class="cm-btn-hero w-100" onclick="openMarvelInvite()">
            <i class="bi bi-lightning-charge-fill"></i>
            <span>BUKA EDISI KOMIK!</span>
          </button>
        </div>
      </div>
    </section>

    <!-- ================= STICKY COMIC NAV ================= -->
    <header class="cm-nav">
      <div class="container d-flex align-items-center justify-content-between gap-3">
        <a href="#top" class="cm-display text-decoration-none fs-3 flex-shrink-0" style="color:var(--cm-gold);">
          {{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}
        </a>
        <nav class="cm-nav-links" aria-label="Navigasi Undangan">
          <a class="cm-nav-link" href="#mempelai">HEROES</a>
          <a class="cm-nav-link" href="#acara">MISSION</a>
          @if ($stories->count() && $invitation->hasFeature('story'))
            <a class="cm-nav-link" href="#kisah">ORIGIN</a>
          @endif
          @if ($galleries->count() && $invitation->hasFeature('gallery'))
            <a class="cm-nav-link" href="#galeri">PANELS</a>
          @endif
          @if ($invitation->hasFeature('rsvp'))
            <a class="cm-nav-link" href="#rsvp">RSVP</a>
          @endif
          @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
            <a class="cm-nav-link" href="#hadiah">LOOT</a>
          @endif
        </nav>
      </div>
    </header>

    <!-- ================= HERO BANNER ================= -->
    <section id="top" class="cm-hero text-center">
      @include('invitation.partials.bg-fader', ['urls' => $p['heroBgUrls'], 'interval' => 5500, 'filter' => 'brightness(0.45) contrast(1.12)'])
      <div class="container position-relative z-2" data-reveal>
        <div class="cm-caption-box mb-3">THE ULTIMATE TEAM-UP · ISSUE #01</div>
        <h2 class="cm-display mb-2" style="font-size:clamp(3.2rem, 9vw, 5.6rem); color:#fff; text-shadow:5px 5px 0 var(--cm-red), 8px 8px 0 var(--cm-ink); line-height:.98;">
          {{ $invitation->groom_nickname }} <span style="color:var(--cm-gold);">&amp;</span> {{ $invitation->bride_nickname }}
        </h2>
        <div class="cm-condensed fs-5 text-warning mb-2">
          {{ $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y') }} · {{ $invitation->event_city ?: 'Indonesia' }}
        </div>
        <div class="cm-countdown">
          <div class="cm-cd-box"><div class="cm-cd-num" data-cd="days">00</div><div class="cm-cd-label">Days</div></div>
          <div class="cm-cd-box"><div class="cm-cd-num" data-cd="hours">00</div><div class="cm-cd-label">Hrs</div></div>
          <div class="cm-cd-box"><div class="cm-cd-num" data-cd="minutes">00</div><div class="cm-cd-label">Min</div></div>
          <div class="cm-cd-box"><div class="cm-cd-num" data-cd="seconds">00</div><div class="cm-cd-label">Sec</div></div>
        </div>
      </div>
    </section>

    <!-- ================= AYAT & ROHANI ================= -->
    @if ($hasSpiritual)
      <section id="spiritual" class="cm-section cm-section-alt text-center {{ count($invitation->customSectionBgUrls('spiritual')) ? 'cm-has-photo-bg has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'spiritual', 'scrimStyle' => $vividScrim])
        <div class="container position-relative z-2" style="max-width:820px;" data-reveal>
          <div class="cm-panel text-center">
            @if ($invitation->spiritual_title)
              <div class="fs-5 fw-bold mb-2" style="color:var(--cm-red); font-family:'Amiri', serif;">{{ $invitation->spiritual_title }}</div>
            @endif
            @if ($invitation->spiritual_script)
              <p class="fs-4 my-3" dir="{{ $invitation->spiritual_is_rtl ? 'rtl' : 'ltr' }}" style="font-family:'Amiri', serif; line-height:2.2;">{{ $invitation->spiritual_script }}</p>
            @endif
            @if ($invitation->spiritual_translation)
              <p class="small fst-italic text-secondary mb-2">“{{ $invitation->spiritual_translation }}”</p>
            @endif
            @if ($invitation->spiritual_source)
              <div class="cm-caption-box mt-2">{{ $invitation->spiritual_source }}</div>
            @endif
          </div>
        </div>
      </section>
    @endif

    <!-- ================= THE COUPLE & HEROES (MEMPELAI) ================= -->
    <section id="mempelai" class="cm-section {{ count($invitation->customSectionBgUrls('couple')) ? 'cm-has-photo-bg has-photo-bg' : '' }}">
      @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'couple', 'scrimStyle' => $vividScrim])
      <div class="container position-relative z-2">
        @include('invitation.partials.couple-prewed', ['invitation' => $invitation, 'variant' => 'editorial'])

        <div class="text-center mx-auto mb-5" style="max-width:720px;" data-reveal>
          <div class="cm-caption-box mb-2">WALIMATUL URSY · STARRING</div>
          <h2 class="cm-display display-4 mb-2" style="color:var(--cm-red); text-shadow:2px 2px 0 var(--cm-ink);">MEET THE HEROES!</h2>
          <p class="small fw-medium cm-lead mb-0">{{ $invitation->opening_quote }}</p>
        </div>

        <div class="row g-4 justify-content-center">
          <div class="col-md-5" data-reveal>
            <div class="cm-panel text-center h-100">
              <span class="cm-caption-box mb-3">PLAYER 01 · THE GROOM</span>
              <div><img src="{{ $p['groomPhotoUrl'] }}" alt="{{ $invitation->groom_full_name }}" class="cm-portrait mb-3" /></div>
              <h3 class="cm-condensed fs-2 mb-1">{{ $invitation->groom_full_name }}</h3>
              @if ($invitation->groomParentsLine())
                <div class="small fw-bold mb-2" style="color:var(--cm-red);">{{ $invitation->groomParentsLine() }}</div>
              @endif
              <p class="small text-secondary mb-0">{{ $invitation->groom_bio }}</p>
            </div>
          </div>
          <div class="col-md-5" data-reveal data-delay="90">
            <div class="cm-panel text-center h-100">
              <span class="cm-caption-box mb-3">PLAYER 02 · THE BRIDE</span>
              <div><img src="{{ $p['bridePhotoUrl'] }}" alt="{{ $invitation->bride_full_name }}" class="cm-portrait mb-3" /></div>
              <h3 class="cm-condensed fs-2 mb-1">{{ $invitation->bride_full_name }}</h3>
              @if ($invitation->brideParentsLine())
                <div class="small fw-bold mb-2" style="color:var(--cm-red);">{{ $invitation->brideParentsLine() }}</div>
              @endif
              <p class="small text-secondary mb-0">{{ $invitation->bride_bio }}</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= MISSION BRIEFING (ACARA, MAPS & DRESSCODE) ================= -->
    <section id="acara" class="cm-section cm-section-alt {{ count($invitation->customSectionBgUrls('info')) ? 'cm-has-photo-bg has-photo-bg' : '' }}">
      @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'info', 'scrimStyle' => $vividScrim])
      <div class="container position-relative z-2">
        <div class="text-center mb-5" data-reveal>
          <div class="cm-caption-box mb-2">SAVE THE DATE!</div>
          <h2 class="cm-display display-4" style="color:var(--cm-ink);">MISSION SCHEDULE &amp; HQ</h2>
        </div>

        <div class="row g-4 justify-content-center mb-4">
          <div class="col-md-5" data-reveal>
            <div class="cm-panel text-center h-100">
              <div class="cm-caption-box mb-2">ACT I · SAKRAL</div>
              <h3 class="cm-condensed fs-2 mb-2">{{ $invitation->akad_title ?: 'Akad Nikah' }}</h3>
              <div class="fw-bold small">{{ $invitation->akad_date }}</div>
              <div class="small fw-extrabold mb-3" style="color:var(--cm-red);">{{ $invitation->akad_time }}</div>
              <p class="small text-secondary mb-0">{{ $invitation->akad_note }}</p>
            </div>
          </div>
          <div class="col-md-5" data-reveal data-delay="90">
            <div class="cm-panel text-center h-100">
              <div class="cm-caption-box mb-2">ACT II · CELEBRATION</div>
              <h3 class="cm-condensed fs-2 mb-2">{{ $invitation->resepsi_title ?: 'Resepsi' }}</h3>
              <div class="fw-bold small">{{ $invitation->resepsi_date ?: $invitation->akad_date }}</div>
              <div class="small fw-extrabold mb-3" style="color:var(--cm-red);">{{ $invitation->resepsi_time }}</div>
              <p class="small text-secondary mb-0">{{ $invitation->resepsi_note }}</p>
            </div>
          </div>
        </div>

        <div class="row g-4 justify-content-center">
          @if ($invitation->hasFeature('maps') && ($invitation->maps_embed_url || $invitation->maps_url))
            <div class="col-lg-{{ $hasDresscode ? '6' : '10' }}" data-reveal>
              <div class="cm-panel h-100 d-flex flex-column">
                <div class="cm-caption-box mb-2 align-self-start">HEADQUARTERS</div>
                <h4 class="cm-condensed fs-3 mb-2">LOKASI ACARA</h4>
                <p class="small text-secondary mb-3"><i class="bi bi-geo-alt-fill text-danger me-1"></i>{{ $invitation->venue_address }}</p>
                @if ($invitation->maps_embed_url)
                  <div class="ratio ratio-16x9 border border-3 border-dark mb-3">
                    <iframe src="{{ $invitation->maps_embed_url }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta Lokasi"></iframe>
                  </div>
                @endif
                @if ($invitation->maps_url)
                  <div class="mt-auto">
                    <a href="{{ $invitation->maps_url }}" target="_blank" rel="noopener" class="cm-btn-gold"><i class="bi bi-map-fill"></i> BUKA GOOGLE MAPS</a>
                  </div>
                @endif
              </div>
            </div>
          @endif

          @if ($hasDresscode)
            <div class="col-lg-{{ $invitation->hasFeature('maps') ? '6' : '10' }}" data-reveal data-delay="80">
              <div class="cm-panel h-100">
                <div class="cm-caption-box mb-2">HERO SUIT · DRESSCODE</div>
                <h4 class="cm-condensed fs-3 mb-2">{{ $invitation->dresscode_title ?: 'DRESS CODE' }}</h4>
                @if ($invitation->dresscode_note)
                  <p class="small text-secondary mb-3">{{ $invitation->dresscode_note }}</p>
                @endif
                @if ($dressColors->isNotEmpty())
                  <div class="d-flex flex-wrap gap-2 mb-3">
                    @foreach ($dressColors as $color)
                      <span class="cm-swatch"><span class="cm-swatch-dot" style="background:{{ $color['hex'] }}"></span><span>{{ $color['name'] ?? $color['hex'] }}</span></span>
                    @endforeach
                  </div>
                @endif
                @if ($dressPhotos->isNotEmpty())
                  <div class="row g-2">
                    @foreach ($dressPhotos as $ph)
                      <div class="col-4">
                        <a href="{{ Invitation::resolveAsset($ph['path']) }}" data-toggle="lightbox" data-gallery="cm-dresscode" data-caption="{{ $ph['caption'] ?? 'Dresscode' }}" class="d-block border border-2 border-dark">
                          <img src="{{ Invitation::resolveAsset($ph['path']) }}" alt="{{ $ph['caption'] ?? 'Dresscode' }}" class="w-100" style="aspect-ratio:3/4; object-fit:cover;" />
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

    <!-- ================= ORIGIN STORY ================= -->
    @if ($stories->count() && $invitation->hasFeature('story'))
      <section id="kisah" class="cm-section">
        <div class="container">
          <div class="text-center mb-5" data-reveal>
            <div class="cm-caption-box mb-2">PREVIOUSLY ON...</div>
            <h2 class="cm-display display-4" style="color:var(--cm-red); text-shadow:2px 2px 0 var(--cm-ink);">THE ORIGIN STORY</h2>
          </div>
          <div class="row g-4">
            @foreach ($stories as $idx => $st)
              <div class="col-md-6 col-lg-3" data-reveal data-delay="{{ ($idx % 4) * 60 }}">
                <div class="cm-panel p-0 overflow-hidden h-100">
                  <div class="position-relative">
                    <img src="{{ $st['photo'] }}" alt="{{ $st['title'] }}" class="w-100 border-bottom border-3 border-dark" style="aspect-ratio:4/3; object-fit:cover;" />
                    <span class="position-absolute top-0 start-0 m-2 px-2 py-0.5 fw-bold small" style="background:var(--cm-gold); border:2px solid var(--cm-ink);">#{{ $idx + 1 }}</span>
                  </div>
                  <div class="p-3">
                    <div class="small fw-bold text-danger text-uppercase mb-1">{{ $st['date'] ?: 'Issue #' . ($idx + 1) }}</div>
                    <h4 class="cm-condensed fs-4 mb-2">{{ $st['title'] }}</h4>
                    <p class="small text-secondary mb-0">{{ $st['body'] }}</p>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= VIDEO (HANYA TAMPIL JIKA USER MENGISI VIDEO) ================= -->
    @if ($hasVideo)
      <section id="video" class="cm-section cm-section-alt">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="cm-caption-box mb-2">OFFICIAL TRAILER</div>
            <h2 class="cm-display display-4">{{ $invitation->video_title ?: 'THE MOVIE TRAILER' }}</h2>
          </div>
          <div class="cm-video-frame mx-auto" style="max-width:880px;" id="cmVideoFrame" data-youtube-id="{{ $invitation->video_youtube_id }}" data-reveal>
            <div class="cm-video-poster" id="cmVideoPoster">
              <img src="{{ $p['videoPosterUrl'] }}" alt="Video" />
              <button type="button" id="cmPlayVideoBtn" class="cm-btn-hero position-relative z-2"><i class="bi bi-play-fill"></i> PLAY TRAILER!</button>
            </div>
            <div class="cm-video-mount" id="cmVideoMount"></div>
            <button type="button" id="cmCloseVideoBtn" class="btn btn-sm btn-warning border border-2 border-dark fw-bold position-absolute top-0 end-0 m-3 z-3 d-none">CLOSE</button>
          </div>
        </div>
      </section>
    @endif

    <!-- ================= COMIC PANELS (GALERI) ================= -->
    @if ($galleries->count() && $invitation->hasFeature('gallery'))
      <section id="galeri" class="cm-section {{ count($invitation->customSectionBgUrls('gallery')) ? 'cm-has-photo-bg has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'gallery', 'scrimStyle' => $vividScrim])
        <div class="container position-relative z-2">
          <div class="text-center mb-4" data-reveal>
            <div class="cm-caption-box mb-2">ACTION SHOTS</div>
            <h2 class="cm-display display-4">GALLERY PANELS</h2>
          </div>
          <div class="row g-3">
            @foreach ($galleries as $idx => $g)
              <div class="col-6 col-md-4" data-reveal data-delay="{{ ($idx % 3) * 60 }}">
                <a href="{{ $g['url'] }}" data-toggle="lightbox" data-gallery="cm-gallery" data-caption="{{ $g['caption'] }}" class="d-block cm-panel p-1.5">
                  <img src="{{ $g['url'] }}" alt="{{ $g['caption'] }}" class="w-100" style="aspect-ratio:4/3; object-fit:cover;" />
                </a>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= RSVP & SPEECH BUBBLES ================= -->
    @if ($invitation->hasFeature('rsvp'))
      <section id="rsvp" class="cm-section cm-section-alt {{ count($invitation->customSectionBgUrls('rsvp')) ? 'cm-has-photo-bg has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'rsvp', 'scrimStyle' => $vividScrim])
        <div class="container position-relative z-2">
          <div class="text-center mb-4" data-reveal>
            <div class="cm-caption-box mb-2">ASSEMBLE!</div>
            <h2 class="cm-display display-4">RSVP &amp; FAN MAIL</h2>
          </div>
          <div class="row g-4">
            <div class="col-lg-6" data-reveal>
              <form class="cm-panel h-100" id="rsvpForm" method="POST" action="{{ $isDemo ? '#' : route('invitation.rsvp', $invitation->slug) }}" data-is-demo="{{ $isDemo ? '1' : '0' }}">
                @csrf
                <input type="hidden" name="guest_token" value="{{ $guestToken ?? '' }}" />
                <div style="position:absolute;left:-9999px;opacity:0;pointer-events:none;" aria-hidden="true">
                  <input type="text" name="website" tabindex="-1" autocomplete="off" />
                </div>
                <div class="row g-3">
                  <div class="col-12">
                    <label class="form-label small fw-bold text-uppercase">Hero Name / Nama Lengkap</label>
                    <input type="text" class="form-control border-2 border-dark rounded-0" name="guest_name" value="{{ $guestName }}" maxlength="100" required />
                  </div>
                  <div class="col-5">
                    <label class="form-label small fw-bold text-uppercase">Squad Size</label>
                    <input type="number" class="form-control border-2 border-dark rounded-0" name="guest_count" min="1" max="10" value="1" required />
                  </div>
                  <div class="col-7">
                    <label class="form-label small fw-bold text-uppercase">Status</label>
                    <select name="attendance" class="form-select border-2 border-dark rounded-0" required>
                      <option value="hadir">Hadir (Assemble!)</option>
                      <option value="tidak_hadir">Tidak Hadir</option>
                      <option value="ragu">Masih Ragu</option>
                    </select>
                  </div>
                  <div class="col-12">
                    <div class="d-flex justify-content-between mb-1">
                      <label class="form-label small fw-bold text-uppercase mb-0">Ucapan &amp; Doa</label>
                      <span id="msgCharCounter" class="small text-secondary">0 / 400</span>
                    </div>
                    <textarea class="form-control border-2 border-dark rounded-0" name="message" rows="3" maxlength="400" placeholder="Kirim ucapan super untuk kedua mempelai..."></textarea>
                  </div>
                  <div class="col-12 text-end">
                    <button type="submit" class="cm-btn-hero py-2 px-4">KIRIM!</button>
                  </div>
                </div>
              </form>
            </div>
            <div class="col-lg-6" data-reveal data-delay="90">
              <div class="cm-panel h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom border-2 border-dark">
                  <strong class="cm-condensed fs-5">SPEECH BUBBLES (<span id="totalWishesCount">{{ $invitation->rsvps->count() }}</span>)</strong>
                  <div class="d-flex gap-1 small">
                    <span class="badge text-bg-danger">Hadir: <span id="hadirWishesCount">{{ $hadirTotal }}</span></span>
                    <span class="badge text-bg-warning text-dark">Ragu: <span id="raguWishesCount">{{ $raguTotal }}</span></span>
                    <span class="badge text-bg-dark">Tidak: <span id="tidakHadirWishesCount">{{ $tidakHadirTotal }}</span></span>
                  </div>
                </div>
                <div class="cm-wishes-scroll flex-grow-1 pe-1" id="wishesScrollBox">
                  <div id="wishesList">
                    @forelse ($invitation->rsvps as $rsvp)
                      <div class="cm-speech-bubble">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                          <strong class="small text-uppercase">{{ $rsvp->guest_name }}</strong>
                          <span class="badge text-bg-warning text-dark border border-dark" style="font-size:.66rem;">{{ $rsvp->attendance === 'hadir' ? 'Hadir (' . $rsvp->guest_count . ')' : ($rsvp->attendance === 'ragu' ? 'Ragu' : 'Tidak Hadir') }}</span>
                        </div>
                        @if ($rsvp->message)<p class="small mb-0">{{ $rsvp->message }}</p>@endif
                      </div>
                    @empty
                      <div id="emptyWishState" class="text-center text-secondary py-4 small">Jadilah yang pertama mengirim ucapan!</div>
                    @endforelse
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    @endif

    <!-- ================= DIGITAL LOOT (HADIAH) ================= -->
    @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
      <section id="hadiah" class="cm-section {{ count($invitation->customSectionBgUrls('gifts')) ? 'cm-has-photo-bg has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'gifts', 'scrimStyle' => $vividScrim])
        <div class="container position-relative z-2">
          <div class="text-center mb-4" data-reveal>
            <div class="cm-caption-box mb-2">SUPPORT THE HEROES</div>
            <h2 class="cm-display display-4">WEDDING GIFT</h2>
          </div>
          <div class="row g-3 justify-content-center">
            @foreach ($invitation->gifts as $gift)
              <div class="col-md-4" data-reveal>
                <div class="cm-panel text-center h-100">
                  <div class="cm-caption-box mb-2">{{ $gift->bank_name }}</div>
                  @if ($gift->account_number)<div class="cm-condensed fs-2 my-2">{{ $gift->account_number }}</div>@endif
                  <div class="small fw-semibold text-secondary mb-3">{{ $gift->account_holder }}</div>
                  @if ($gift->qr_image_path)
                    <img src="{{ Invitation::resolveAsset($gift->qr_image_path) }}" alt="QR" class="img-fluid border border-2 border-dark mb-2" style="max-height:170px;" />
                  @endif
                  @if ($gift->account_number)
                    <button type="button" class="cm-btn-gold copy-account-btn" data-copy="{{ $gift->account_number }}" data-label="{{ $gift->bank_name }}">
                      <i class="bi bi-copy"></i> SALIN REKENING
                    </button>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    @include('invitation.partials.wedding-closing', [
      'invitation' => $invitation,
      'variant' => 'netflix',
      'bgUrls' => $p['closingBgUrls'],
    ])

    <audio id="bgMusic" loop preload="none"><source src="{{ $p['musicUrl'] }}" type="audio/mpeg" /></audio>
    <button type="button" id="audioToggleBtn" class="cm-audio-fab d-none" aria-label="Putar/Jeda Musik"><i class="bi bi-music-note-beamed" id="audioToggleIcon"></i></button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bs5-lightbox@1.8.3/dist/index.bundle.min.js"></script>
    <script src="{{ asset('js/invitation-core.js') }}?v={{ filemtime(public_path('js/invitation-core.js')) }}"></script>
    <script>
      (function () {
        const audio = InvCore.createAudio(document.getElementById('bgMusic'), (playing) => {
          const icon = document.getElementById('audioToggleIcon');
          if (icon) icon.className = playing ? 'bi bi-pause-fill fs-5' : 'bi bi-music-note-beamed';
        });
        window.openMarvelInvite = function () {
          document.getElementById('cmGate')?.classList.add('is-hidden');
          InvCore.unlockScroll();
          document.getElementById('audioToggleBtn')?.classList.remove('d-none');
          audio.play();
        };
        document.getElementById('audioToggleBtn')?.addEventListener('click', () => audio.toggle());
        const pad = (n) => String(n).padStart(2, '0');
        InvCore.countdown({{ $p['eventTimestampMs'] }}, (c) => {
          document.querySelectorAll('[data-cd="days"]').forEach((el) => (el.textContent = pad(c.days)));
          document.querySelectorAll('[data-cd="hours"]').forEach((el) => (el.textContent = pad(c.hours)));
          document.querySelectorAll('[data-cd="minutes"]').forEach((el) => (el.textContent = pad(c.minutes)));
          document.querySelectorAll('[data-cd="seconds"]').forEach((el) => (el.textContent = pad(c.seconds)));
        });
        InvCore.initReveal('[data-reveal]');
        InvCore.initCopy('.copy-account-btn');
        InvCore.initVideo({
          frame: document.getElementById('cmVideoFrame'),
          poster: document.getElementById('cmVideoPoster'),
          mount: document.getElementById('cmVideoMount'),
          playBtn: document.getElementById('cmPlayVideoBtn'),
          closeBtn: document.getElementById('cmCloseVideoBtn'),
          onPlay: () => audio.pause(),
        });
        InvCore.initRsvp({
          form: document.getElementById('rsvpForm'),
          counterEl: document.getElementById('msgCharCounter'),
          listEl: document.getElementById('wishesList'),
          scrollBox: document.getElementById('wishesScrollBox'),
          renderCard(d) {
            const div = document.createElement('div');
            div.className = 'cm-speech-bubble';
            div.innerHTML = '<div class="d-flex justify-content-between align-items-center mb-1"><strong class="small text-uppercase"></strong><span class="badge text-bg-warning text-dark border border-dark" style="font-size:.66rem;"></span></div><p class="small mb-0"></p>';
            div.querySelector('strong').textContent = d.guest_name;
            div.querySelector('span').textContent = InvCore.attendanceLabel(d.attendance, d.guest_count);
            div.querySelector('p').textContent = d.message || '';
            return div;
          },
        });
      })();
    </script>
  </body>
</html>
