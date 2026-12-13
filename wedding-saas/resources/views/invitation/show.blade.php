@php
    use App\Models\Invitation;
    $px = Invitation::parallaxAssets($invitation->theme);
    $heroUrl = Invitation::resolveAsset($invitation->hero_photo, 'img/japandi-hero.jpg');
    $isCustomInfoBg = $invitation->info_bg_photo && str_starts_with($invitation->info_bg_photo, 'uploads/');
    $infoBgFallback = $isCustomInfoBg ? $invitation->info_bg_photo : $px['info_bg'];
    $heroBgUrls = $invitation->sectionBgUrls('hero', [$invitation->hero_photo ?: 'img/japandi-hero.jpg']);
    $infoBgUrls = $invitation->sectionBgUrls('info', [$infoBgFallback]);
    $rsvpBgUrls = $invitation->sectionBgUrls('rsvp', [$px['rsvp_bg']]);
    $closingBgUrls = $invitation->sectionBgUrls('closing', [$px['footer_bg'], $invitation->hero_photo ?: 'img/japandi-hero.jpg']);
    $infoBgUrl = $infoBgUrls[0];
    $rsvpBgUrl = $rsvpBgUrls[0];
    $footerBgUrl = $closingBgUrls[0];
    $groomPhotoUrl = Invitation::resolveAsset($invitation->groom_photo, 'img/profile.jpg');
    $bridePhotoUrl = Invitation::resolveAsset($invitation->bride_photo, 'img/profile (1).jpeg');
    $videoPosterUrl = Invitation::resolveAsset($invitation->video_poster_photo, 'img/hands-sunset.jpg');
    $musicUrl = Invitation::resolveAsset($invitation->effectiveMusicPath(), 'audio/safe and sound.mp3');
    $eventDate = $invitation->event_date ?: now()->addDays(42);

    $formattedGuest = trim(($guestSalutation ?: 'Bapak/Ibu/Saudara/i') . ' ' . ($guestName ?? ''));
    if (!empty($guestName) && ($withPartner ?? true)) {
        $formattedGuest .= ' dan Pasangan';
    }
    $formattedGuest .= ',';

    $storiesPayload = $invitation->stories->values()->map(function ($st, $idx) use ($invitation) {
        return [
            'badge' => sprintf('Chapter %02d / %02d', $idx + 1, max(1, $invitation->stories->count())),
            'date' => $st->event_date ?: '',
            'title' => $st->title,
            'body' => $st->body,
            'photo' => Invitation::resolveAsset($st->photo_path, 'img/japandi-hero.jpg'),
        ];
    });
@endphp
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }} — {{ $invitation->title }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/qavya-mark.svg') }}" />
    <script>
      if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
      }
      if (window.location.hash) {
        history.replaceState(null, '', window.location.pathname + window.location.search);
      }
      document.documentElement.classList.add('scroll-locked');
      window.scrollTo(0, 0);
    </script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Plus+Jakarta+Sans:wght@300;400;500;600&family=Sacramento&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="{{ asset('countdown/simplyCountdown.theme.default.css') }}" />
    <script src="{{ asset('countdown/simplyCountdown.min.js') }}"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="{{ asset('css/invitation.css') }}?v={{ filemtime(public_path('css/invitation.css')) }}" />
  </head>
  <body class="theme-{{ $invitation->theme }} {{ $isDemo ? 'has-demo-bar' : '' }} scroll-locked">

    @if (! $isDemo && ! empty($isOwnerPreview) && $invitation->is_private)
      <div class="owner-preview-pill">
        <i class="bi bi-shield-lock me-1"></i> Mode Privat Aktif (1 Tamu = 1 Perangkat) · Preview Pemilik
      </div>
    @endif

    @if ($isDemo)
      <div class="demo-top-bar">
        <div class="container demo-bar-inner">
          <div class="demo-pills-scroll">
            <a href="{{ route('landing') }}" class="text-decoration-none text-light fw-semibold me-1 text-nowrap">←</a>
            @foreach ($themes as $key => $meta)
              <a
                href="{{ route('demo.show', ['theme' => $key, 'p' => $guestSalutation, 'n' => $guestName]) }}"
                class="demo-theme-pill {{ $invitation->theme === $key ? 'is-active' : '' }}"
              >
                {{ $meta['short'] ?? explode(' ', $meta['name'])[0] }}
              </a>
            @endforeach
          </div>
          <a href="{{ route('register', ['theme' => $invitation->theme]) }}" class="btn btn-sm rounded-pill px-2.5 fw-semibold flex-shrink-0 text-nowrap" style="background:#f2dec5; color:#1c1815; font-size:0.72rem;">
            Pakai →
          </a>
        </div>
      </div>
    @endif

    <!-- ================= 1. HERO COVER ================= -->
    <section id="hero" class="hero w-100 text-center">
      @include('invitation.partials.bg-fader', ['urls' => $heroBgUrls, 'interval' => 5500])
      <div class="hero-scrim" aria-hidden="true"></div>

      <main class="hero-arch-frame position-relative z-2">
        <div class="hero-ornament hero-enter" style="--enter-delay: 0.05s">
          <span></span><i class="bi bi-brightness-high"></i><span></span>
        </div>

        <p class="hero-eyebrow hero-enter" style="--enter-delay: 0.15s">{{ $invitation->title }}</p>

        <h1 class="hero-title hero-enter" style="--enter-delay: 0.28s">
          {{ $invitation->groom_nickname }} <span>&amp;</span> {{ $invitation->bride_nickname }}
        </h1>

        <div class="hero-date-line hero-enter" style="--enter-delay: 0.38s">
          <span>{{ $eventDate->format('d · m · Y') }}</span>
          <span class="hero-date-dot" aria-hidden="true"></span>
          <span>{{ $invitation->event_city ?: 'Indonesia' }}</span>
        </div>

        <p class="hero-subtitle hero-enter" style="--enter-delay: 0.48s">
          Akan melangsungkan resepsi pernikahan dalam
        </p>

        <div class="simply-countdown hero-enter" style="--enter-delay: 0.58s"></div>

        <div class="hero-guest-plate hero-enter" style="--enter-delay: 0.7s">
          <span class="hero-guest-label">Kepada Yth.</span>
          <div class="hero-guest-name">{{ rtrim($formattedGuest, ',') }}</div>
        </div>

        <button type="button" id="openInvitationBtn" class="btn btn-japandi-light mt-3 hero-enter" style="--enter-delay: 0.82s" onclick="openInvitation()">
          <span>Lihat Undangan</span>
          <i class="bi bi-arrow-down-short ms-1"></i>
        </button>
      </main>
    </section>

    <!-- ================= 1B. LOCKED FULL-SCREEN PER-THEME 3D PARALLAX STAGE ================= -->
    <section
      id="scenery"
      class="scenery-stage mode-{{ $px['mode'] }} {{ $px['dark_sky'] ? 'scenery-dark-sky' : '' }}"
      data-px-mode="{{ $px['mode'] }}"
      aria-label="Pemandangan Parallax Tema {{ $invitation->theme }}"
    >
      <!-- True Native-Retina 2D Canvas Parallax Stage (1:1 DPR Sharpness at Every Zoom Frame!) -->
      <div class="scenery-reveal-wrap" aria-hidden="true">
        <canvas id="pxCanvas" class="px-canvas"></canvas>
      </div>

      <!-- Layer 2: Couple Title Floating in Open Sunlit Sky -->
      <div class="scenery-sky-content">
        <div class="scenery-text-parallax" id="pxText">
          <span class="scenery-eyebrow">The Wedding Celebration Of</span>
          <h2 class="scenery-couple-title">
            {{ $invitation->groom_nickname }} <span>&amp;</span> {{ $invitation->bride_nickname }}
          </h2>
          <div class="scenery-date-pill">
            <i class="bi bi-calendar2-heart" style="color: var(--clay)"></i>
            <span>{{ $invitation->akad_date ?: $eventDate->format('d F Y') }}</span>
          </div>
        </div>
      </div>

      <!-- Soft Bottom Mist Blend -->
      <div class="scenery-bottom-blend" aria-hidden="true"></div>

      <!-- Gentle Exit Veil when Zoom Completes -->
      <div class="scenery-exit-veil" id="pxExitVeil" aria-hidden="true"></div>

      <!-- Interactive Scroll Prompt (or tap to play smooth zoom into #home!) -->
      <button type="button" class="scenery-scroll-hint" onclick="autoPlaySceneryZoom()">
        <span>Scroll ke Atas untuk Masuk</span>
        <i class="bi bi-chevron-down"></i>
      </button>

      <!-- Tactile Scroll-Zoom Progress Hairline -->
      <div class="scenery-progress-track" aria-hidden="true">
        <div class="scenery-progress-bar" id="pxProgressBar"></div>
      </div>
    </section>

    <!-- ================= STICKY NAVBAR ================= -->
    <nav class="navbar navbar-expand-md sticky-top mynavbar">
      <div class="container">
        <a class="navbar-brand" href="#home" onclick="event.preventDefault(); replayScenery();">{{ substr($invitation->groom_nickname, 0, 1) }} &amp; {{ substr($invitation->bride_nickname, 0, 1) }}</a>
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNavbar" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="offcanvas offcanvas-end japandi-offcanvas" tabindex="-1" id="offcanvasNavbar">
          <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title">{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}</h5>
            <button type="button" class="btn-close shadow-none" data-bs-dismiss="offcanvas"></button>
          </div>
          <div class="offcanvas-body">
            <div class="navbar-nav ms-auto gap-md-2">
              <a class="nav-link" href="#home">Home</a>
              <a class="nav-link" href="#info">Info</a>
              @if ($storiesPayload->count() && $invitation->hasFeature('story'))
                <a class="nav-link" href="#story">Story</a>
              @endif
              @if ($invitation->video_youtube_id && $invitation->hasFeature('video'))
                <a class="nav-link" href="#video">Video</a>
              @endif
              @if ($invitation->galleries->count() && $invitation->hasFeature('gallery'))
                <a class="nav-link" href="#gallery">Gallery</a>
              @endif
              @if ($invitation->hasFeature('rsvp'))
                <a class="nav-link" href="#rsvp">RSVP</a>
              @endif
              @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
                <a class="nav-link" href="#gifts">Gift</a>
              @endif
            </div>
          </div>
        </div>
      </div>
    </nav>

    <!-- ================= 1C. SECTION ROHANI & AYAT SUCI ================= -->
    @if ($invitation->spiritual_enabled && ($invitation->spiritual_script || $invitation->spiritual_translation))
      <section id="spiritual" class="spiritual-section position-relative overflow-hidden {{ count($invitation->customSectionBgUrls('spiritual')) ? 'has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'spiritual', 'scrimClass' => 'info-scrim'])
        <div class="container position-relative z-2">
          <div class="row justify-content-center">
            <div class="col-lg-9 col-md-11" data-reveal="fade-up">
              <div class="spiritual-card text-center">
                @if ($invitation->spiritual_title)
                  <div class="spiritual-title">{{ $invitation->spiritual_title }}</div>
                @endif
                @if ($invitation->spiritual_script)
                  <p class="spiritual-script {{ $invitation->spiritual_is_rtl ? 'is-rtl' : '' }}" dir="{{ $invitation->spiritual_is_rtl ? 'rtl' : 'ltr' }}">
                    {{ $invitation->spiritual_script }}
                  </p>
                @endif
                <div class="japandi-divider mx-auto my-3"></div>
                @if ($invitation->spiritual_translation)
                  <p class="spiritual-translation">“{{ $invitation->spiritual_translation }}”</p>
                @endif
                @if ($invitation->spiritual_source)
                  <div class="spiritual-source">— {{ $invitation->spiritual_source }} —</div>
                @endif
              </div>
            </div>
          </div>
        </div>
      </section>
    @endif

    <!-- ================= 2. HOME & MEMPELAI ================= -->
    <section id="home" class="home position-relative overflow-hidden {{ count($invitation->customSectionBgUrls('couple')) ? 'has-photo-bg' : '' }}">
      @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'couple', 'scrimClass' => 'info-scrim'])
      <div class="container position-relative z-2">
        @include('invitation.partials.couple-prewed', ['invitation' => $invitation, 'variant' => 'classic'])

        <div class="row justify-content-center">
          <div class="col-lg-8 col-md-10 text-center" data-reveal="fade-up">
            <span class="section-eyebrow">Walimatul Ursy</span>
            <h2>Acara Pernikahan</h2>
            <div class="japandi-divider mx-auto my-3"></div>
            <h3>Diselenggarakan pada {{ $invitation->akad_date ?: $eventDate->format('d F Y') }} di {{ $invitation->event_city ?: 'Indonesia' }}</h3>
            <p class="section-lead mx-auto">{{ $invitation->opening_quote }}</p>
          </div>
        </div>

        <div class="row couple align-items-center justify-content-center g-4 g-lg-5">
          <div class="col-lg-5 col-md-10" data-reveal="fade-right" data-delay="100">
            <div class="couple-card text-center">
              <div class="arch-portrait-wrap mx-auto">
                <img src="{{ $groomPhotoUrl }}" alt="{{ $invitation->groom_full_name }}" class="arch-portrait" />
              </div>
              <span class="couple-role">Mempelai Pria</span>
              <h3>{{ $invitation->groom_full_name }}</h3>
              <p class="couple-bio">{{ $invitation->groom_bio }}</p>
              <div class="couple-parents">
                <span>Putra dari</span>
                <strong>{{ $invitation->groomParentsLine() }}</strong>
              </div>
            </div>
          </div>

          <div class="col-lg-2 text-center" data-reveal="zoom-in" data-delay="180">
            <div class="couple-ampersand mx-auto"><span>&amp;</span></div>
          </div>

          <div class="col-lg-5 col-md-10" data-reveal="fade-left" data-delay="220">
            <div class="couple-card text-center">
              <div class="arch-portrait-wrap mx-auto">
                <img src="{{ $bridePhotoUrl }}" alt="{{ $invitation->bride_full_name }}" class="arch-portrait" />
              </div>
              <span class="couple-role">Mempelai Wanita</span>
              <h3>{{ $invitation->bride_full_name }}</h3>
              <p class="couple-bio">{{ $invitation->bride_bio }}</p>
              <div class="couple-parents">
                <span>Putri dari</span>
                <strong>{{ $invitation->brideParentsLine() }}</strong>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= 3. INFORMASI ACARA ================= -->
    <section id="info" class="info">
      @include('invitation.partials.bg-fader', ['urls' => $infoBgUrls, 'interval' => 6000, 'filter' => 'blur(4px)'])
      <div class="info-scrim" aria-hidden="true"></div>

      <div class="container position-relative z-2">
        <div class="row justify-content-center">
          <div class="col-lg-8 col-md-10 text-center" data-reveal="fade-up">
            <span class="section-eyebrow">Save The Date</span>
            <h2>Informasi Acara</h2>
            <div class="japandi-divider mx-auto my-3"></div>
            <p class="alamat">{{ $invitation->venue_address }}</p>
          </div>
        </div>

        <div class="row justify-content-center g-4 mt-3">
          <div class="col-md-5 col-11" data-reveal="fade-up" data-delay="100">
            <div class="event-arch-card text-center h-100">
              <div class="event-badge">01 · Sakral</div>
              <h3 class="event-title">{{ $invitation->akad_title ?: 'Akad Nikah' }}</h3>
              <div class="event-meta">
                <div class="event-meta-item"><i class="bi bi-calendar2-heart"></i><span>{{ $invitation->akad_date }}</span></div>
                <div class="event-meta-item"><i class="bi bi-clock"></i><span>{{ $invitation->akad_time }}</span></div>
              </div>
              <p class="event-note">{{ $invitation->akad_note }}</p>
            </div>
          </div>

          <div class="col-md-5 col-11" data-reveal="fade-up" data-delay="220">
            <div class="event-arch-card text-center h-100">
              <div class="event-badge">02 · Perayaan</div>
              <h3 class="event-title">{{ $invitation->resepsi_title ?: 'Resepsi' }}</h3>
              <div class="event-meta">
                <div class="event-meta-item"><i class="bi bi-calendar2-heart"></i><span>{{ $invitation->resepsi_date }}</span></div>
                <div class="event-meta-item"><i class="bi bi-clock"></i><span>{{ $invitation->resepsi_time }}</span></div>
              </div>
              <p class="event-note">{{ $invitation->resepsi_note }}</p>
            </div>
          </div>
        </div>

        @if ($invitation->dresscode_enabled && (! empty($invitation->dresscode_colors) || ! empty($invitation->dresscode_photos)))
          <div class="row justify-content-center mt-5">
            <div class="col-lg-10 col-11" data-reveal="fade-up" data-delay="120">
              <div class="dresscode-card text-center">
                <span class="event-badge mb-2">Dress Code</span>
                <h3 class="dresscode-title">{{ $invitation->dresscode_title ?: 'Dress Code Acara' }}</h3>
                @if ($invitation->dresscode_note)
                  <p class="dresscode-note mx-auto">{{ $invitation->dresscode_note }}</p>
                @endif

                @if (! empty($invitation->dresscode_colors))
                  <div class="dresscode-swatches justify-content-center my-4">
                    @foreach ($invitation->dresscode_colors as $c)
                      <div class="dresscode-swatch-item">
                        <span class="dresscode-swatch-circle" style="background-color: {{ $c['hex'] ?? '#E8DCCB' }};"></span>
                        <span class="dresscode-swatch-name">{{ $c['name'] ?? ($c['hex'] ?? '') }}</span>
                      </div>
                    @endforeach
                  </div>
                @endif

                @if (! empty($invitation->dresscode_photos))
                  <div class="row row-cols-2 row-cols-md-3 g-3 justify-content-center mt-2">
                    @foreach ($invitation->dresscode_photos as $dcPhoto)
                      @php $dcUrl = Invitation::resolveAsset($dcPhoto['path'] ?? ''); @endphp
                      <div class="col">
                        <a href="{{ $dcUrl }}" data-toggle="lightbox" data-caption="{{ $dcPhoto['caption'] ?? 'Contoh Dresscode' }}" data-gallery="dresscode-gallery" class="dresscode-photo-tile">
                          <img src="{{ $dcUrl }}" alt="{{ $dcPhoto['caption'] ?? 'Dresscode' }}" loading="lazy" />
                          @if (! empty($dcPhoto['caption']))
                            <span class="dresscode-photo-cap">{{ $dcPhoto['caption'] }}</span>
                          @endif
                        </a>
                      </div>
                    @endforeach
                  </div>
                @endif
              </div>
            </div>
          </div>
        @endif

        @if ($invitation->hasFeature('maps') && ($invitation->maps_embed_url || $invitation->maps_url))
          <div class="row justify-content-center mt-5">
            <div class="col-lg-10 col-11" data-reveal="fade-up" data-delay="150">
              <div class="map-frame-card">
                @if ($invitation->maps_embed_url)
                  <iframe src="{{ $invitation->maps_embed_url }}" width="100%" height="270" style="border: 0" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Lokasi Acara"></iframe>
                @endif
                <div class="map-frame-footer d-flex flex-wrap align-items-center justify-content-between gap-3">
                  <p class="mb-0 text-start small" style="color: var(--muted)">{{ $invitation->venue_address }}</p>
                  @if ($invitation->maps_url)
                    <a href="{{ $invitation->maps_url }}" target="_blank" rel="noopener" class="btn btn-japandi-primary flex-shrink-0">
                      <i class="bi bi-geo-alt me-1"></i> Klik untuk membuka peta
                    </a>
                  @endif
                </div>
              </div>
            </div>
          </div>
        @endif
      </div>
    </section>

    <!-- ================= 4. OUR STORY (INTERACTIVE DYNAMIC BLUR BACKDROP) ================= -->
    @if ($storiesPayload->count() && $invitation->hasFeature('story'))
      <section id="story" class="story-interactive">
        <div class="story-bg-layer is-active" id="storyBgA" aria-hidden="true"></div>
        <div class="story-bg-layer" id="storyBgB" aria-hidden="true"></div>
        <div class="story-bg-scrim" aria-hidden="true"></div>

        <div class="container position-relative z-2">
          <div class="row justify-content-center">
            <div class="col-lg-8 col-11 text-center" data-reveal="fade-up">
              <span class="section-eyebrow light-eyebrow">Bagaimana Cinta Kami Bersemi</span>
              <h2 class="story-heading">Our Story</h2>
              <p class="story-intro mx-auto">Pilih tiap bab kisah kami di bawah untuk mengubah suasana latar foto secara langsung.</p>
            </div>
          </div>

          <div class="d-flex justify-content-center flex-wrap gap-2 mt-4" role="tablist" data-reveal="fade-up" data-delay="100">
            @foreach ($storiesPayload as $idx => $st)
              <button type="button" class="story-tab {{ $idx === 0 ? 'is-active' : '' }}" data-story-index="{{ $idx }}">
                <span class="story-tab-num">{{ sprintf('%02d', $idx + 1) }}</span>
                <span>{{ $st['title'] }}</span>
              </button>
            @endforeach
          </div>

          <div class="row justify-content-center mt-4">
            <div class="col-lg-10 col-12" data-reveal="fade-up" data-delay="180">
              <div class="story-stage-card">
                <div class="row g-4 align-items-center">
                  <div class="col-md-5 text-center">
                    <div class="story-arch-photo-frame mx-auto">
                      <img id="storyActivePhoto" src="{{ $storiesPayload[0]['photo'] }}" alt="{{ $storiesPayload[0]['title'] }}" class="story-arch-photo" />
                    </div>
                  </div>
                  <div class="col-md-7">
                    <div id="storyTextContent" class="story-text-content">
                      <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
                        <span id="storyChapterBadge" class="story-chapter-pill">{{ $storiesPayload[0]['badge'] }}</span>
                        <span id="storyDateBadge" class="story-date-text">{{ $storiesPayload[0]['date'] }}</span>
                      </div>
                      <h3 id="storyTitle" class="story-card-title">{{ $storiesPayload[0]['title'] }}</h3>
                      <p id="storyBody" class="story-card-body">{{ $storiesPayload[0]['body'] }}</p>

                      <div class="story-card-footer d-flex align-items-center justify-content-between gap-3 pt-3 mt-4">
                        <div class="story-progress-dots">
                          @foreach ($storiesPayload as $idx => $st)
                            <span class="story-dot {{ $idx === 0 ? 'is-active' : '' }}" data-story-index="{{ $idx }}"></span>
                          @endforeach
                        </div>
                        <div class="d-flex align-items-center gap-2">
                          <button type="button" id="storyPrevBtn" class="story-nav-btn" aria-label="Sebelumnya"><i class="bi bi-arrow-left"></i></button>
                          <button type="button" id="storyNextBtn" class="story-nav-btn" aria-label="Berikutnya"><i class="bi bi-arrow-right"></i></button>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    @endif

    <!-- ================= 5. VIDEO PRE-WEDDING ================= -->
    @if ($invitation->video_youtube_id && $invitation->hasFeature('video'))
      <section id="video" class="video-section">
        <div class="container">
          <div class="row justify-content-center">
            <div class="col-lg-8 col-md-10 text-center" data-reveal="fade-up">
              <span class="section-eyebrow">Pre-Wedding Film</span>
              <h2>{{ $invitation->video_title ?: 'Our Moments in Motion' }}</h2>
              <div class="japandi-divider mx-auto my-3"></div>
              <p class="section-lead mx-auto">{{ $invitation->video_caption }}</p>
            </div>
          </div>

          <div class="row justify-content-center mt-4">
            <div class="col-lg-9 col-md-11" data-reveal="zoom-in" data-delay="120">
              <div class="video-cinema-frame" id="weddingVideoFrame" data-youtube-id="{{ $invitation->video_youtube_id }}">
                <div class="video-poster-overlay" id="videoPosterOverlay">
                  <img src="{{ $videoPosterUrl }}" alt="Pre-Wedding Teaser" class="video-poster-img" />
                  <div class="video-poster-scrim"></div>
                  <div class="video-poster-content text-center">
                    <button type="button" id="playVideoBtn" class="video-play-btn" aria-label="Putar Video">
                      <span class="video-play-ring"></span>
                      <i class="bi bi-play-fill"></i>
                    </button>
                    <div class="mt-3">
                      <span class="video-tag">Pre-Wedding Teaser · HD</span>
                      <h4 class="fst-italic">{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }} — The Film</h4>
                    </div>
                  </div>
                </div>
                <div class="video-player-mount" id="videoPlayerMount"></div>
                <button type="button" id="closeVideoBtn" class="video-close-btn d-none"><i class="bi bi-x-lg me-1"></i> Tutup Video</button>
              </div>
            </div>
          </div>
        </div>
      </section>
    @endif

    <!-- ================= 6. GALLERY PREWED ================= -->
    @if ($invitation->galleries->count() && $invitation->hasFeature('gallery'))
      <section id="gallery" class="gallery position-relative overflow-hidden {{ count($invitation->customSectionBgUrls('gallery')) ? 'has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'gallery', 'scrimClass' => 'info-scrim'])
        <div class="container position-relative z-2">
          <div class="row justify-content-center">
            <div class="col-lg-8 col-md-10 text-center" data-reveal="fade-up">
              <span class="section-eyebrow">Memory of Our Story</span>
              <h2>Gallery</h2>
              <div class="japandi-divider mx-auto my-3"></div>
              <p class="section-lead mx-auto">Kumpulan potret hangat perjalanan kami menuju hari bahagia.</p>
            </div>
          </div>

          <div class="row row-cols-lg-3 row-cols-md-3 row-cols-2 g-3 g-md-4 mt-3 justify-content-center">
            @foreach ($invitation->galleries as $idx => $item)
              @php $imgUrl = Invitation::resolveAsset($item->photo_path); @endphp
              <div class="col" data-reveal="fade-up" data-delay="{{ ($idx % 3) * 80 }}">
                <a href="{{ $imgUrl }}" data-toggle="lightbox" data-caption="{{ $item->caption ?: 'Pre-Wedding' }}" data-gallery="mygallery" class="gallery-tile {{ $idx % 2 === 0 ? 'tile-arch' : '' }}">
                  <img src="{{ $imgUrl }}" alt="{{ $item->caption ?: 'Gallery' }}" class="gallery-img" />
                  @if ($item->caption)
                    <span class="gallery-caption">{{ $item->caption }}</span>
                  @endif
                </a>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    @if ($invitation->hasFeature('rsvp'))
    <!-- ================= 7. RSVP & UCAPAN DOA ================= -->
    <section id="rsvp" class="rsvp">
      @include('invitation.partials.bg-fader', ['urls' => $rsvpBgUrls, 'interval' => 6000, 'filter' => 'blur(4px) brightness(0.8)'])
      <div class="rsvp-scrim" aria-hidden="true"></div>

      <div class="container position-relative z-2">
        <div class="row justify-content-center">
          <div class="col-lg-8 col-11 text-center" data-reveal="fade-up">
            <span class="section-eyebrow light-eyebrow">Kehadiran &amp; Doa</span>
            <h2>Konfirmasi Kehadiran</h2>
            <p class="mx-auto small opacity-75" style="max-width:520px">Silakan konfirmasi kehadiran serta kirimkan ucapan doa terbaik untuk kami.</p>
          </div>
        </div>

        <div class="row justify-content-center mt-4">
          <div class="col-lg-8 col-md-10 col-11" data-reveal="fade-up" data-delay="120">
            <form
              class="rsvp-glass-card"
              id="rsvpForm"
              method="POST"
              action="{{ $isDemo ? '#' : route('invitation.rsvp', $invitation->slug) }}"
              data-is-demo="{{ $isDemo ? '1' : '0' }}"
            >
              @csrf
              <input type="hidden" name="guest_token" value="{{ $guestToken ?? '' }}" />
              <!-- Honeypot anti-bot -->
              <div style="position:absolute;left:-9999px;opacity:0;pointer-events:none;" aria-hidden="true">
                <label for="website">Website</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off" />
              </div>
              <div class="row g-3">
                <div class="col-md-5">
                  <label for="guest_name" class="form-label">Nama Lengkap</label>
                  <input type="text" class="form-control japandi-input" id="guest_name" name="guest_name" value="{{ $guestName }}" maxlength="100" placeholder="Nama Anda" required />
                </div>
                <div class="col-md-3 col-5">
                  <label for="guest_count" class="form-label">Jumlah</label>
                  <input type="number" class="form-control japandi-input" id="guest_count" name="guest_count" min="1" max="10" value="1" required />
                </div>
                <div class="col-md-4 col-7">
                  <label for="attendance" class="form-label">Konfirmasi</label>
                  <select name="attendance" id="attendance" class="form-select japandi-input" required>
                    <option value="hadir">Hadir</option>
                    <option value="tidak_hadir">Tidak Hadir</option>
                    <option value="ragu">Masih Ragu</option>
                  </select>
                </div>
                <div class="col-12">
                  <div class="d-flex justify-content-between align-items-center">
                    <label for="message" class="form-label">Ucapan &amp; Doa</label>
                    <span id="msgCharCounter" class="small opacity-75" style="font-size:0.72rem;">0 / 400</span>
                  </div>
                  <textarea class="form-control japandi-input" id="message" name="message" rows="2" maxlength="400" placeholder="Tuliskan doa terbaik untuk kedua mempelai..."></textarea>
                </div>
                <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2">
                  <span class="small opacity-75" style="font-size:0.73rem;">
                    <i class="bi bi-shield-check me-1"></i>Dilindungi anti-spam
                  </span>
                  <button type="submit" id="rsvpSubmitBtn" class="btn btn-japandi-light px-4">Kirim Konfirmasi &amp; Doa</button>
                </div>
              </div>
            </form>
          </div>
        </div>

        <!-- Scrollable Live Guestbook Wishes -->
        @php
          $hadirTotal = $invitation->rsvps->where('attendance', 'hadir')->count();
          $tidakHadirTotal = $invitation->rsvps->where('attendance', 'tidak_hadir')->count();
          $raguTotal = $invitation->rsvps->where('attendance', 'ragu')->count();
        @endphp
        <div class="row justify-content-center mt-4">
          <div class="col-lg-8 col-md-10 col-11" data-reveal="fade-up" data-delay="180">
            <div class="wishes-panel">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-3 border-bottom" style="border-color: rgba(250,246,238,0.2) !important;">
                <div class="small fw-semibold">
                  <i class="bi bi-chat-heart me-1" style="color:var(--cream-accent)"></i>
                  Ucapan &amp; Kehadiran (<span id="totalWishesCount">{{ $invitation->rsvps->count() }}</span>)
                </div>
                <div class="d-flex flex-wrap gap-2" style="font-size:0.72rem;">
                  <span class="badge rounded-pill text-bg-success">Hadir: <span id="hadirWishesCount">{{ $hadirTotal }}</span></span>
                  <span class="badge rounded-pill text-bg-secondary">Tidak Hadir: <span id="tidakHadirWishesCount">{{ $tidakHadirTotal }}</span></span>
                  <span class="badge rounded-pill text-bg-warning">Ragu: <span id="raguWishesCount">{{ $raguTotal }}</span></span>
                </div>
              </div>

              <div class="wishes-scroll-box" id="wishesScrollBox">
                <div id="wishesList" class="d-flex flex-column gap-2.5">
                  @forelse ($invitation->rsvps as $wish)
                    <div class="wish-card">
                      <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <strong class="small">{{ $wish->guest_name }}</strong>
                        <span class="badge rounded-pill {{ $wish->attendance === 'hadir' ? 'text-bg-success' : ($wish->attendance === 'ragu' ? 'text-bg-warning' : 'text-bg-secondary') }}" style="font-size:0.7rem;">
                          {{ $wish->attendance === 'hadir' ? 'Hadir (' . $wish->guest_count . ')' : ($wish->attendance === 'ragu' ? 'Ragu' : 'Tidak Hadir') }}
                        </span>
                      </div>
                      @if ($wish->message)
                        <p class="mb-0 small" style="color: var(--muted)">{{ $wish->message }}</p>
                      @endif
                      @if ($wish->created_at)
                        <div class="mt-1" style="font-size:0.7rem; color: var(--muted); opacity:0.75;">
                          {{ $wish->created_at->diffForHumans() }}
                        </div>
                      @endif
                    </div>
                  @empty
                    <div id="emptyWishState" class="text-center py-4 small opacity-75">
                      Belum ada ucapan. Jadilah yang pertama mengirimkan doa untuk kedua mempelai!
                    </div>
                  @endforelse
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    @endif

    <!-- ================= 8. KIRIM HADIAH ================= -->
    @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
      <section id="gifts" class="gifts position-relative overflow-hidden {{ count($invitation->customSectionBgUrls('gifts')) ? 'has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'gifts', 'scrimClass' => 'info-scrim'])
        <div class="container position-relative z-2">
          <div class="row justify-content-center">
            <div class="col-lg-8 col-md-10 text-center" data-reveal="fade-up">
              <span class="section-eyebrow">Ungkapan Tanda Kasih</span>
              <h2>Kirim Hadiah</h2>
              <div class="japandi-divider mx-auto my-3"></div>
              <p class="section-lead mx-auto">Doa restu Anda adalah karunia terindah bagi kami. Namun jika memberi adalah ungkapan tanda kasih, berikut informasi rekening kami.</p>
            </div>
          </div>

          <div class="row justify-content-center g-4 mt-3">
            @foreach ($invitation->gifts as $idx => $gift)
              <div class="col-lg-4 col-md-6 col-11" data-reveal="fade-up" data-delay="{{ $idx * 80 }}">
                <div class="gift-card h-100">
                  <div class="gift-bank-badge">{{ $gift->bank_name }}</div>
                  @if ($gift->qr_image_path)
                    <img src="{{ Invitation::resolveAsset($gift->qr_image_path) }}" alt="{{ $gift->bank_name }}" class="gift-qr-img my-2" />
                    <div class="gift-acc-owner">{{ $gift->account_holder ?: 'Scan QR untuk mengirim hadiah' }}</div>
                  @else
                    <div class="gift-acc-number">{{ $gift->account_number }}</div>
                    <div class="gift-acc-owner">a.n. {{ $gift->account_holder }}</div>
                    <button type="button" class="btn btn-japandi-outline mt-3 copy-account-btn" data-copy="{{ $gift->account_number }}" data-label="{{ $gift->bank_name }}">
                      <i class="bi bi-copy me-1"></i> Salin No. Rekening
                    </button>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= 9. TERIMA KASIH & PENUTUP ================= -->
    @include('invitation.partials.wedding-closing', [
      'invitation' => $invitation,
      'variant' => 'classic',
      'bgUrls' => $closingBgUrls,
    ])

    <!-- Floating Audio -->
    <div id="audio-container">
      <audio id="song" loop><source src="{{ $musicUrl }}" type="audio/mp3" /></audio>
      <button type="button" class="audio-icon-wrapper" style="display: none" aria-label="Musik latar"><i class="bi bi-disc"></i></button>
    </div>

    <div id="japandiToast" class="japandi-toast" role="status"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bs5-lightbox@1.8.3/dist/index.bundle.min.js"></script>

    <script>
      simplyCountdown('.simply-countdown', {
        year: {{ $eventDate->year }},
        month: {{ $eventDate->month }},
        day: {{ $eventDate->day }},
        hours: {{ $eventDate->hour }},
        words: {
          days: { singular: 'Hari', plural: 'Hari' },
          hours: { singular: 'Jam', plural: 'Jam' },
          minutes: { singular: 'Menit', plural: 'Menit' },
          seconds: { singular: 'Detik', plural: 'Detik' },
        },
      });

      function showToast(msg) {
        const t = document.getElementById('japandiToast');
        t.textContent = msg;
        t.classList.add('is-visible');
        clearTimeout(t._timer);
        t._timer = setTimeout(() => t.classList.remove('is-visible'), 2500);
      }

      // 3-Stage State Machine: 'hero' -> 'scenery' (100% LOCKED FULL-SCREEN PARALLAX) -> 'content' (#home dst.)
      const rootEl = document.documentElement;
      const bodyEl = document.body;
      const heroEl = document.getElementById('hero');
      const sceneryEl = document.getElementById('scenery');
      const audioBtn = document.querySelector('.audio-icon-wrapper');
      const audioIcon = audioBtn.querySelector('i');
      const song = document.getElementById('song');
      let isPlaying = false;
      let wasPlayingBeforeVideo = false;
      let stage = 'hero'; // 'hero' | 'scenery' | 'content'

      // True Native-Retina 2D Canvas Parallax Engine (ZERO CSS scale() GPU texture blur on Laptop & Mobile!)
      const pxCanvas = document.getElementById('pxCanvas');
      const pxCtx = pxCanvas ? pxCanvas.getContext('2d', { alpha: false }) : null;
      const pxText = document.getElementById('pxText');
      const pxExitVeil = document.getElementById('pxExitVeil');
      const pxProgressBar = document.getElementById('pxProgressBar');
      const pxMode = sceneryEl ? (sceneryEl.dataset.pxMode || 'pavilion') : 'pavilion';
      const pxTheme = @json($invitation->theme);
      const scrollHintEl = document.querySelector('.scenery-scroll-hint');
      const parallaxImgs = document.querySelectorAll('[data-parallax-img]');

      const PX_URLS = {
        sky: @json(asset($px['sky']) . '?v=7'),
        sky_mobile: @json(asset($px['sky_mobile']) . '?v=7'),
        house: @json(asset($px['house']) . '?v=7'),
        trees_left: @json(asset($px['trees_left']) . '?v=7'),
        trees_right: @json(asset($px['trees_right']) . '?v=7'),
        gate_left: @json(asset($px['gate_left']) . '?v=7'),
        gate_right: @json(asset($px['gate_right']) . '?v=7'),
        flowers: @json(asset($px['flowers']) . '?v=7'),
      };

      const pxBitmaps = {};
      let pxViewW = 0;
      let pxViewH = 0;
      let pxDpr = 1;

      function clampNum(minV, val, maxV) {
        return Math.max(minV, Math.min(maxV, val));
      }

      function sizePxCanvas() {
        if (!pxCanvas || !pxCtx) return;
        const rect = sceneryEl ? sceneryEl.getBoundingClientRect() : { width: window.innerWidth, height: window.innerHeight };
        pxViewW = Math.max(1, rect.width || window.innerWidth || 390);
        pxViewH = Math.max(1, rect.height || window.innerHeight || 800);
        pxDpr = Math.min(window.devicePixelRatio || 1, 3);
        const targetW = Math.round(pxViewW * pxDpr);
        const targetH = Math.round(pxViewH * pxDpr);
        if (pxCanvas.width !== targetW || pxCanvas.height !== targetH) {
          pxCanvas.width = targetW;
          pxCanvas.height = targetH;
        }
        pxCtx.setTransform(pxDpr, 0, 0, pxDpr, 0, 0);
        pxCtx.imageSmoothingEnabled = true;
        pxCtx.imageSmoothingQuality = 'high';
      }

      function preloadPxLayer(key) {
        const url = PX_URLS[key];
        if (!url || pxBitmaps[key]) return;
        const img = new Image();
        img.decoding = 'async';
        img.onload = () => {
          pxBitmaps[key] = img;
          renderSceneryProgress(currentProgress);
        };
        img.src = url;
      }

      // Preload only the layers needed for active theme + both desktop/mobile skies
      preloadPxLayer('sky');
      preloadPxLayer('sky_mobile');
      if (pxMode === 'courtyard_gates') {
        preloadPxLayer('gate_left');
        preloadPxLayer('gate_right');
      } else if (pxMode === 'starry_lanterns') {
        preloadPxLayer('trees_left');
        preloadPxLayer('trees_right');
        preloadPxLayer('flowers');
      } else {
        preloadPxLayer('trees_left');
        preloadPxLayer('trees_right');
        preloadPxLayer('house');
        preloadPxLayer('flowers');
      }

      function drawCoverBitmap(img, boxX, boxY, boxW, boxH, anchorY, tx, ty, scale, originX, originY, alpha = 1, composite = 'source-over') {
        if (!pxCtx || !img || !img.naturalWidth || alpha <= 0.001) return;
        const iw = img.naturalWidth;
        const ih = img.naturalHeight;
        const coverScale = Math.max(boxW / iw, boxH / ih);
        const dw = iw * coverScale;
        const dh = ih * coverScale;
        const dx = boxX + (boxW - dw) * 0.5;
        const dy = boxY + (boxH - dh) * anchorY;

        pxCtx.save();
        pxCtx.globalAlpha = alpha;
        pxCtx.globalCompositeOperation = composite;
        pxCtx.translate(originX + tx, originY + ty);
        pxCtx.scale(scale, scale);
        pxCtx.drawImage(img, dx - originX, dy - originY, dw, dh);
        pxCtx.restore();
      }

      function drawCutoutBitmap(img, x, y, w, h, ox, oy, tx, ty, scale, alpha = 1) {
        if (!pxCtx || !img || !img.naturalWidth || alpha <= 0.001) return;
        pxCtx.save();
        pxCtx.globalAlpha = alpha;
        pxCtx.translate(ox + tx, oy + ty);
        pxCtx.scale(scale, scale);
        pxCtx.drawImage(img, x - ox, y - oy, w, h);
        pxCtx.restore();
      }

      // Locked Interactive Scenery Progress (0.0 -> 1.0)
      let currentProgress = 0;
      let targetProgress = 0;
      let sceneryRafId = null;
      let autoZooming = false;
      let touchLastY = null;
      let touchVelocity = 0;
      let contentParallaxTicking = false;

      function lockPageScroll() {
        rootEl.style.scrollBehavior = 'auto';
        rootEl.classList.add('scroll-locked');
        bodyEl.classList.add('scroll-locked');
        window.scrollTo(0, 0);
      }

      function unlockPageScroll() {
        rootEl.classList.remove('scroll-locked');
        bodyEl.classList.remove('scroll-locked');
        window.scrollTo(0, 0);
        requestAnimationFrame(() => {
          rootEl.style.scrollBehavior = 'smooth';
        });
      }

      function renderSceneryProgress(p) {
        sizePxCanvas();
        const vw = pxViewW || window.innerWidth || 390;
        const vh = pxViewH || window.innerHeight || 800;
        const isMobile = vw <= 768;
        const isJavanese = pxTheme === 'javanese';
        const clamped = Math.min(Math.max(p, 0), 1);
        const easeP = clamped * (2 - clamped);

        if (pxProgressBar) {
          pxProgressBar.style.transform = `scaleX(${clamped.toFixed(4)})`;
        }

        // Couple title floats up & fades gracefully in first half of zoom
        if (pxText) {
          pxText.style.transform = `translate3d(0, ${(-clamped * (isMobile ? 135 : 125)).toFixed(1)}px, 0) scale(${(1 - clamped * 0.08).toFixed(4)})`;
          pxText.style.opacity = Math.max(0, 1 - clamped * 2.1).toFixed(3);
        }

        if (pxCtx) {
          pxCtx.setTransform(pxDpr, 0, 0, pxDpr, 0, 0);
          pxCtx.imageSmoothingEnabled = true;
          pxCtx.imageSmoothingQuality = 'high';
          pxCtx.fillStyle = pxTheme === 'celestial' ? '#0f1833' : '#f3efe7';
          pxCtx.fillRect(0, 0, vw, vh);

          const skyImg = (isMobile && pxBitmaps.sky_mobile) ? pxBitmaps.sky_mobile : (pxBitmaps.sky || pxBitmaps.sky_mobile);
          const skyBoxX = -0.03 * vw;
          const skyBoxY = -0.06 * vh;
          const skyBoxW = 1.06 * vw;
          const skyBoxH = 1.14 * vh;

          if (pxMode === 'courtyard_gates') {
            // Botanical: Portrait/QHD garden sky + parting white rose gates
            drawCoverBitmap(
              skyImg, skyBoxX, skyBoxY, skyBoxW, skyBoxH,
              0.62, 0, clamped * 24, 1 + easeP * (isMobile ? 0.56 : 0.48),
              vw * 0.5, vh * 0.58
            );
            const gateSpread = isMobile ? 245 : 360;
            const gateAlpha = Math.max(0, 1 - Math.max(0, clamped - 0.65) * 3.0);
            const gateScale = 1 + clamped * 0.78;
            if (pxBitmaps.gate_left) {
              const g = pxBitmaps.gate_left;
              const gw = isMobile ? vw * 0.56 : clampNum(240, vw * 0.40, 600);
              const gh = gw * (g.naturalHeight / g.naturalWidth);
              const gx = isMobile ? -0.06 * vw : -0.03 * vw;
              const gy = vh - (isMobile ? -0.01 * vh : -0.04 * vh) - gh;
              drawCutoutBitmap(g, gx, gy, gw, gh, gx, gy + gh, -clamped * gateSpread, clamped * 115, gateScale, gateAlpha);
            }
            if (pxBitmaps.gate_right) {
              const g = pxBitmaps.gate_right;
              const gw = isMobile ? vw * 0.56 : clampNum(240, vw * 0.40, 600);
              const gh = gw * (g.naturalHeight / g.naturalWidth);
              const gx = vw - (isMobile ? -0.06 * vw : -0.03 * vw) - gw;
              const gy = vh - (isMobile ? -0.01 * vh : -0.04 * vh) - gh;
              drawCutoutBitmap(g, gx, gy, gw, gh, gx + gw, gy + gh, clamped * gateSpread, clamped * 115, gateScale, gateAlpha);
            }
          } else if (pxMode === 'ocean_palms') {
            // Bali: Ocean sunset + palms + sunset villa + foreground blooms
            drawCoverBitmap(
              skyImg, skyBoxX, skyBoxY, skyBoxW, skyBoxH,
              0.60, 0, -clamped * 30, 1 + easeP * 0.22,
              vw * 0.5, vh * 0.58
            );
            const spread = isMobile ? 245 : 335;
            const treeScale = 1 + clamped * 0.74;
            if (pxBitmaps.trees_left) {
              const t = pxBitmaps.trees_left;
              const ar = t.naturalWidth / t.naturalHeight;
              const tw = isMobile ? vw * 0.46 : clampNum(280, vh * 0.62, 560) * ar;
              const th = tw / ar;
              const tx0 = isMobile ? -0.10 * vw : clampNum(0, vw * 0.04, vw * 0.06);
              const ty0 = vh - (isMobile ? 0.06 * vh : 0.07 * vh) - th;
              drawCutoutBitmap(t, tx0, ty0, tw, th, tx0 + tw * 0.5, ty0 + th, -clamped * spread, clamped * 76, treeScale);
            }
            if (pxBitmaps.trees_right) {
              const t = pxBitmaps.trees_right;
              const ar = t.naturalWidth / t.naturalHeight;
              const tw = isMobile ? vw * 0.46 : clampNum(280, vh * 0.62, 560) * ar;
              const th = tw / ar;
              const tx0 = vw - (isMobile ? -0.10 * vw : clampNum(0, vw * 0.04, vw * 0.06)) - tw;
              const ty0 = vh - (isMobile ? 0.06 * vh : 0.07 * vh) - th;
              drawCutoutBitmap(t, tx0, ty0, tw, th, tx0 + tw * 0.5, ty0 + th, clamped * spread, clamped * 76, treeScale);
            }
            if (pxBitmaps.house) {
              const hImg = pxBitmaps.house;
              const hw = isMobile ? vw * 0.92 : clampNum(320, vw * 0.48, 740);
              const hh = hw * (hImg.naturalHeight / hImg.naturalWidth);
              const hx = (vw - hw) * 0.5;
              const hy = vh - (isMobile ? 0.10 * vh : 0.11 * vh) - hh;
              const hZoom = isMobile ? 0.96 : 0.92;
              drawCutoutBitmap(hImg, hx, hy, hw, hh, vw * 0.5, hy + hh * 0.78, 0, clamped * (isMobile ? 22 : 34), 1 + easeP * hZoom);
            }
            if (pxBitmaps.flowers) {
              const f = pxBitmaps.flowers;
              const fw = isMobile ? vw * 1.48 : vw * 1.06;
              const fh = fw * (f.naturalHeight / f.naturalWidth);
              const fx = isMobile ? -0.24 * vw : -0.03 * vw;
              const fy = vh - (isMobile ? -0.02 * vh : clampNum(-140, -0.16 * vh, -28)) - fh;
              const fAlpha = Math.max(0, 1 - Math.max(0, clamped - 0.68) * 3.2);
              drawCutoutBitmap(f, fx, fy, fw, fh, vw * 0.5, fy + fh, 0, clamped * (isMobile ? 165 : 210), 1 + clamped * 0.88, fAlpha);
            }
          } else if (pxMode === 'starry_lanterns') {
            // Celestial: Midnight starry sky + night cypresses + rising golden bokeh
            drawCoverBitmap(
              skyImg, skyBoxX, skyBoxY, skyBoxW, skyBoxH,
              0.62, 0, clamped * 24, 1 + easeP * (isMobile ? 0.56 : 0.48),
              vw * 0.5, vh * 0.58
            );
            const spread = isMobile ? 240 : 325;
            const treeScale = 1 + clamped * 0.74;
            if (pxBitmaps.trees_left) {
              const t = pxBitmaps.trees_left;
              const ar = t.naturalWidth / t.naturalHeight;
              const tw = isMobile ? vw * 0.36 : clampNum(280, vh * 0.62, 560) * ar;
              const th = tw / ar;
              const tx0 = isMobile ? -0.10 * vw : -0.03 * vw;
              const ty0 = vh - th;
              drawCutoutBitmap(t, tx0, ty0, tw, th, tx0 + tw * 0.5, ty0 + th, -clamped * spread, clamped * 74, treeScale);
            }
            if (pxBitmaps.trees_right) {
              const t = pxBitmaps.trees_right;
              const ar = t.naturalWidth / t.naturalHeight;
              const tw = isMobile ? vw * 0.36 : clampNum(280, vh * 0.64, 580) * ar;
              const th = tw / ar;
              const tx0 = vw - (isMobile ? -0.10 * vw : -0.03 * vw) - tw;
              const ty0 = vh - th;
              drawCutoutBitmap(t, tx0, ty0, tw, th, tx0 + tw * 0.5, ty0 + th, clamped * spread, clamped * 74, treeScale);
            }
            if (pxBitmaps.flowers) {
              drawCoverBitmap(
                pxBitmaps.flowers, -0.06 * vw, -0.06 * vh, 1.12 * vw, 1.12 * vh,
                0.5, 0, -clamped * 195, 1 + clamped * 0.54,
                vw * 0.5, vh * 0.5, 0.92, 'screen'
              );
            }
          } else {
            // Japandi (Travertine Pavilion) & Javanese (Pendopo Joglo + Merapi) Full 5-Layer HD Stage
            drawCoverBitmap(
              skyImg, skyBoxX, skyBoxY, skyBoxW, skyBoxH,
              1.0, 0, -clamped * 34, 1 + clamped * 0.22,
              vw * 0.5, vh * 0.55
            );
            const treeSpread = isMobile ? 255 : 335;
            const treeScale = 1 + clamped * 0.74;
            if (pxBitmaps.trees_left) {
              const t = pxBitmaps.trees_left;
              const ar = t.naturalWidth / t.naturalHeight;
              const tw = isMobile ? vw * 0.48 : clampNum(250, vh * 0.56, 520) * ar;
              const th = tw / ar;
              const tx0 = isMobile ? -0.14 * vw : clampNum(0.02 * vw, 0.07 * vw, 0.10 * vw);
              const ty0 = vh - (isMobile ? 0.08 * vh : 0.09 * vh) - th;
              drawCutoutBitmap(t, tx0, ty0, tw, th, tx0 + tw * 0.5, ty0 + th, -clamped * treeSpread, clamped * 76, treeScale);
            }
            if (pxBitmaps.trees_right) {
              const t = pxBitmaps.trees_right;
              const ar = t.naturalWidth / t.naturalHeight;
              const tw = isMobile ? vw * 0.44 : clampNum(270, vh * 0.60, 550) * ar;
              const th = tw / ar;
              const tx0 = vw - (isMobile ? -0.14 * vw : clampNum(0.02 * vw, 0.07 * vw, 0.10 * vw)) - tw;
              const ty0 = vh - (isMobile ? 0.08 * vh : 0.09 * vh) - th;
              drawCutoutBitmap(t, tx0, ty0, tw, th, tx0 + tw * 0.5, ty0 + th, clamped * treeSpread, clamped * 76, treeScale);
            }
            if (pxBitmaps.house) {
              const hImg = pxBitmaps.house;
              const hw = isMobile
                ? vw * (isJavanese ? 0.94 : 0.92)
                : clampNum(320, vw * (isJavanese ? 0.50 : 0.48), isJavanese ? 760 : 740);
              const hh = hw * (hImg.naturalHeight / hImg.naturalWidth);
              const hx = (vw - hw) * 0.5;
              const hy = vh - (isMobile ? (isJavanese ? 0.09 : 0.10) * vh : (isJavanese ? 0.10 : 0.11) * vh) - hh;
              const hZoom = isMobile ? 0.98 : 0.94;
              drawCutoutBitmap(hImg, hx, hy, hw, hh, vw * 0.5, hy + hh * 0.78, 0, clamped * (isMobile ? 22 : 34), 1 + easeP * hZoom);
            }
            if (pxBitmaps.flowers) {
              const f = pxBitmaps.flowers;
              const fw = isMobile ? vw * 1.48 : vw * 1.06;
              const fh = fw * (f.naturalHeight / f.naturalWidth);
              const fx = isMobile ? -0.24 * vw : -0.03 * vw;
              const fy = vh - (isMobile ? -0.02 * vh : clampNum(-140, -0.16 * vh, -28)) - fh;
              const fAlpha = Math.max(0, 1 - Math.max(0, clamped - 0.68) * 3.2);
              drawCutoutBitmap(f, fx, fy, fw, fh, vw * 0.5, fy + fh, 0, clamped * (isMobile ? 165 : 210), 1 + clamped * 0.88, fAlpha);
            }
          }
        }

        // Warm transition veil gently blooms near completion (0.76 -> 1.0)
        if (pxExitVeil) {
          const veil = Math.max(0, (clamped - 0.76) / 0.24) * 0.85;
          pxExitVeil.style.opacity = veil.toFixed(3);
        }

        if (scrollHintEl) {
          scrollHintEl.style.opacity = Math.max(0, 1 - clamped * 4.2).toFixed(3);
          scrollHintEl.style.pointerEvents = clamped > 0.25 ? 'none' : 'auto';
        }
      }

      function finishSceneryToContent() {
        if (stage !== 'scenery') return;
        stage = 'content';
        autoZooming = false;
        if (sceneryRafId) {
          cancelAnimationFrame(sceneryRafId);
          sceneryRafId = null;
        }
        renderSceneryProgress(1);

        // Buka scroll ke #home di posisi 0 & crossfade keluar #scenery dengan mulus
        unlockPageScroll();
        if (typeof revealVisibleNow === 'function') {
          requestAnimationFrame(revealVisibleNow);
          setTimeout(revealVisibleNow, 350);
        }
        if (sceneryEl) sceneryEl.classList.add('is-completed');
        setTimeout(() => {
          if (stage === 'content' && sceneryEl) {
            sceneryEl.classList.add('is-dismissed');
          }
        }, 720);
      }

      function runSceneryLoop() {
        sceneryRafId = null;
        if (stage !== 'scenery') return;

        // Apply gentle inertial touch glide when finger lifted
        if (touchLastY === null && Math.abs(touchVelocity) > 0.0005) {
          targetProgress = Math.min(1, Math.max(0, targetProgress + touchVelocity));
          touchVelocity *= 0.88;
        } else if (touchLastY === null) {
          touchVelocity = 0;
        }

        if (autoZooming) {
          targetProgress = Math.min(1, targetProgress + 0.018);
        }

        const easeRate = autoZooming ? 0.16 : 0.14;
        currentProgress += (targetProgress - currentProgress) * easeRate;
        if (Math.abs(targetProgress - currentProgress) < 0.001) {
          currentProgress = targetProgress;
        }

        renderSceneryProgress(currentProgress);

        // HANYA pindah ke section selanjutnya (#home) setelah parallax zoom benar-benar selesai (>= 99%)!
        if (currentProgress >= 0.992 && targetProgress >= 0.995) {
          finishSceneryToContent();
          return;
        }

        if (autoZooming || Math.abs(targetProgress - currentProgress) > 0.0008 || Math.abs(touchVelocity) > 0.0005) {
          sceneryRafId = requestAnimationFrame(runSceneryLoop);
        }
      }

      function kickSceneryLoop() {
        if (stage !== 'scenery') return;
        if (!sceneryRafId) {
          sceneryRafId = requestAnimationFrame(runSceneryLoop);
        }
      }

      function openInvitation() {
        if (stage !== 'hero') return;
        stage = 'scenery';
        playAudio();

        // Tetap kunci scroll halaman agar TIDAK BISA lompat ke #home sebelum parallax selesai!
        lockPageScroll();
        currentProgress = 0;
        targetProgress = 0;
        touchVelocity = 0;
        autoZooming = false;
        renderSceneryProgress(0);

        if (heroEl) heroEl.classList.add('is-opening');
        if (sceneryEl) {
          sceneryEl.classList.remove('is-completed', 'is-dismissed');
          sceneryEl.classList.add('is-active');
        }

        setTimeout(() => {
          if (heroEl) heroEl.classList.add('is-dismissed');
        }, 950);
      }

      function autoPlaySceneryZoom() {
        if (stage !== 'scenery') return;
        autoZooming = true;
        kickSceneryLoop();
      }

      function replayScenery() {
        if (!sceneryEl) return;
        stage = 'scenery';
        currentProgress = 0;
        targetProgress = 0;
        touchVelocity = 0;
        autoZooming = false;
        lockPageScroll();
        sceneryEl.classList.remove('is-dismissed', 'is-completed');
        sceneryEl.classList.add('is-active');
        renderSceneryProgress(0);
      }

      // 1. Desktop Wheel / Trackpad Capture (100% locked di #scenery sampai zoom 100%)
      window.addEventListener('wheel', (e) => {
        if (stage !== 'scenery') return;
        if (e.target && e.target.closest('.demo-top-bar')) return;
        e.preventDefault();
        autoZooming = false;
        const clampedDelta = Math.max(-130, Math.min(130, e.deltaY));
        targetProgress = Math.min(1, Math.max(0, targetProgress + clampedDelta / 1050));
        kickSceneryLoop();
      }, { passive: false });

      // 2. Mobile Touch Swipe Capture (100% locked di #scenery sampai zoom 100% — tidak akan lompat ke section lain!)
      window.addEventListener('touchstart', (e) => {
        if (stage !== 'scenery') return;
        if (e.target && e.target.closest('.demo-top-bar, button, a')) return;
        if (e.touches && e.touches.length) {
          touchLastY = e.touches[0].clientY;
          touchVelocity = 0;
          autoZooming = false;
        }
      }, { passive: true });

      window.addEventListener('touchmove', (e) => {
        if (stage !== 'scenery') return;
        if (e.target && e.target.closest('.demo-top-bar')) return;
        if (!e.touches || !e.touches.length) return;
        e.preventDefault(); // Kunci scroll native browser sepenuhnya selama zoom parallax berlangsung!

        const y = e.touches[0].clientY;
        if (touchLastY === null) {
          touchLastY = y;
          return;
        }
        const dy = touchLastY - y; // swipe ke atas = positif (zoom masuk)
        touchLastY = y;

        // Batasi lonjakan per frame agar 1 swipe cepat tetap halus & terkontrol (tidak langsung bablas!)
        const step = Math.max(-0.075, Math.min(0.075, dy / 760));
        targetProgress = Math.min(1, Math.max(0, targetProgress + step));
        touchVelocity = Math.max(-0.024, Math.min(0.024, step * 0.45));
        kickSceneryLoop();
      }, { passive: false });

      window.addEventListener('touchend', () => {
        if (stage !== 'scenery') return;
        touchLastY = null;
        kickSceneryLoop();
      }, { passive: true });

      window.addEventListener('touchcancel', () => {
        touchLastY = null;
        touchVelocity = 0;
      }, { passive: true });

      // 3. Keyboard Navigation while in Scenery Stage
      window.addEventListener('keydown', (e) => {
        if (stage !== 'scenery') return;
        if (['ArrowDown', 'PageDown', ' '].includes(e.key)) {
          e.preventDefault();
          autoZooming = false;
          targetProgress = Math.min(1, targetProgress + 0.16);
          kickSceneryLoop();
        } else if (['ArrowUp', 'PageUp'].includes(e.key)) {
          e.preventDefault();
          autoZooming = false;
          targetProgress = Math.max(0, targetProgress - 0.16);
          kickSceneryLoop();
        }
      });

      // 4. Subtle Background Parallax for Content Sections (#info, #rsvp, footer) AFTER scenery finishes
      function updateContentParallax() {
        contentParallaxTicking = false;
        if (stage !== 'content') return;
        const vh = window.innerHeight || document.documentElement.clientHeight || 800;
        parallaxImgs.forEach((img) => {
          const parent = img.parentElement;
          if (!parent) return;
          const rect = parent.getBoundingClientRect();
          if (rect.bottom < -120 || rect.top > vh + 120) return;
          const speed = parseFloat(img.dataset.parallaxImg || '0.16');
          const offset = (rect.top - vh * 0.5) * speed;
          img.style.transform = `translate3d(0, ${offset.toFixed(1)}px, 0)`;
        });
      }

      window.addEventListener('scroll', () => {
        if (stage !== 'content') {
          window.scrollTo(0, 0);
          return;
        }
        if (!contentParallaxTicking) {
          contentParallaxTicking = true;
          requestAnimationFrame(updateContentParallax);
        }
      }, { passive: true });

      window.addEventListener('resize', () => {
        if (stage !== 'content') renderSceneryProgress(currentProgress);
        else updateContentParallax();
      }, { passive: true });

      window.addEventListener('load', () => {
        if (stage !== 'content') {
          if (window.location.hash) {
            history.replaceState(null, '', window.location.pathname + window.location.search);
          }
          lockPageScroll();
          renderSceneryProgress(currentProgress);
        }
      });

      window.addEventListener('pageshow', () => {
        if (stage !== 'content') lockPageScroll();
      });

      lockPageScroll();

      let pausedAudioBySystem = false;

      function playAudio() {
        pausedAudioBySystem = false;
        song.volume = 0.15;
        audioBtn.style.display = 'flex';
        const p = song.play();
        if (p && typeof p.then === 'function') {
          p.then(() => {
            isPlaying = true;
            audioBtn.classList.add('is-spinning');
            audioIcon.className = 'bi bi-disc';
          }).catch(() => {
            isPlaying = false;
            audioBtn.classList.remove('is-spinning');
            audioIcon.className = 'bi bi-pause-circle';
          });
        } else {
          isPlaying = true;
          audioBtn.classList.add('is-spinning');
          audioIcon.className = 'bi bi-disc';
        }
      }
      function pauseAudio() {
        pausedAudioBySystem = false;
        song.pause();
        isPlaying = false;
        audioBtn.classList.remove('is-spinning');
        audioIcon.className = 'bi bi-pause-circle';
      }
      function autoPauseOnLeave(permanent = false) {
        if (!song) return;
        const wasActive = isPlaying || !song.paused;
        if (!wasActive) return;
        song.pause();
        isPlaying = false;
        pausedAudioBySystem = !permanent;
        audioBtn.classList.remove('is-spinning');
        audioIcon.className = 'bi bi-pause-circle';
      }
      function autoResumeOnReturn() {
        if (!pausedAudioBySystem || document.hidden) return;
        playAudio();
      }
      document.addEventListener('visibilitychange', () => {
        if (document.hidden) autoPauseOnLeave(false);
        else autoResumeOnReturn();
      });
      window.addEventListener('pagehide', () => autoPauseOnLeave(true));
      window.addEventListener('beforeunload', () => autoPauseOnLeave(true));
      window.addEventListener('freeze', () => autoPauseOnLeave(false));
      window.addEventListener('blur', () => {
        setTimeout(() => {
          const activeTag = document.activeElement ? document.activeElement.tagName : '';
          if (document.hidden || (!document.hasFocus() && activeTag !== 'IFRAME')) {
            autoPauseOnLeave(false);
          }
        }, 120);
      });
      window.addEventListener('focus', () => {
        if (!document.hidden) autoResumeOnReturn();
      });
      audioBtn.onclick = () => (isPlaying ? pauseAudio() : playAudio());

      // Dynamic Blurred Our Story
      const STORY_CHAPTERS = @json($storiesPayload);
      if (STORY_CHAPTERS.length) {
        const bgA = document.getElementById('storyBgA');
        const bgB = document.getElementById('storyBgB');
        const photoEl = document.getElementById('storyActivePhoto');
        const textWrap = document.getElementById('storyTextContent');
        const badgeEl = document.getElementById('storyChapterBadge');
        const dateEl = document.getElementById('storyDateBadge');
        const titleEl = document.getElementById('storyTitle');
        const bodyEl = document.getElementById('storyBody');
        const tabs = document.querySelectorAll('.story-tab');
        const dots = document.querySelectorAll('.story-dot');
        let idx = 0, useA = true;

        STORY_CHAPTERS.forEach((c) => { const i = new Image(); i.src = c.photo; });
        bgA.style.backgroundImage = `url('${STORY_CHAPTERS[0].photo}')`;

        function setChapter(next) {
          const n = (next + STORY_CHAPTERS.length) % STORY_CHAPTERS.length;
          if (n === idx) return;
          idx = n;
          const ch = STORY_CHAPTERS[idx];
          tabs.forEach((t, i) => t.classList.toggle('is-active', i === idx));
          dots.forEach((d, i) => d.classList.toggle('is-active', i === idx));

          const inBg = useA ? bgB : bgA;
          const outBg = useA ? bgA : bgB;
          inBg.style.backgroundImage = `url('${ch.photo}')`;
          inBg.classList.add('is-active');
          outBg.classList.remove('is-active');
          useA = !useA;

          photoEl.classList.add('is-switching');
          textWrap.classList.add('is-switching');
          setTimeout(() => {
            photoEl.src = ch.photo;
            photoEl.alt = ch.title;
            badgeEl.textContent = ch.badge;
            dateEl.textContent = ch.date;
            titleEl.textContent = ch.title;
            bodyEl.textContent = ch.body;
            requestAnimationFrame(() => {
              photoEl.classList.remove('is-switching');
              textWrap.classList.remove('is-switching');
            });
          }, 220);
        }

        tabs.forEach((t) => t.addEventListener('click', () => setChapter(Number(t.dataset.storyIndex))));
        dots.forEach((d) => d.addEventListener('click', () => setChapter(Number(d.dataset.storyIndex))));
        document.getElementById('storyPrevBtn').addEventListener('click', () => setChapter(idx - 1));
        document.getElementById('storyNextBtn').addEventListener('click', () => setChapter(idx + 1));
      }

      // Wedding Video
      const vFrame = document.getElementById('weddingVideoFrame');
      if (vFrame) {
        const poster = document.getElementById('videoPosterOverlay');
        const mount = document.getElementById('videoPlayerMount');
        const closeBtn = document.getElementById('closeVideoBtn');
        document.getElementById('playVideoBtn').addEventListener('click', () => {
          wasPlayingBeforeVideo = isPlaying;
          if (isPlaying) pauseAudio();
          const yt = vFrame.dataset.youtubeId;
          mount.innerHTML = `<iframe src="https://www.youtube.com/embed/${yt}?autoplay=1&rel=0" allow="autoplay; encrypted-media" allowfullscreen></iframe>`;
          poster.classList.add('is-hidden');
          closeBtn.classList.remove('d-none');
        });
        closeBtn.addEventListener('click', () => {
          mount.innerHTML = '';
          poster.classList.remove('is-hidden');
          closeBtn.classList.add('d-none');
          if (wasPlayingBeforeVideo) playAudio();
        });
      }

      // Copy bank account
      document.querySelectorAll('.copy-account-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
          navigator.clipboard?.writeText(btn.dataset.copy);
          showToast(`No. Rekening ${btn.dataset.label} berhasil disalin!`);
        });
      });

      // Scroll reveal (threshold rendah + fallback agar section tinggi di HP tidak pernah stuck transparan/kosong)
      const reveals = Array.from(document.querySelectorAll('[data-reveal]'));
      function markRevealed(el) {
        if (!el || el.classList.contains('is-revealed')) return;
        el.style.transitionDelay = `${el.dataset.delay || 0}ms`;
        el.classList.add('is-revealed');
      }
      function revealVisibleNow() {
        const vh = window.innerHeight || document.documentElement.clientHeight || 800;
        reveals.forEach((el) => {
          if (el.classList.contains('is-revealed')) return;
          const r = el.getBoundingClientRect();
          if (r.top < vh + 100 && r.bottom > -60) {
            markRevealed(el);
          }
        });
      }
      if ('IntersectionObserver' in window) {
        const obs = new IntersectionObserver((entries, o) => {
          entries.forEach((e) => {
            if (e.isIntersecting) {
              markRevealed(e.target);
              o.unobserve(e.target);
            }
          });
        }, { threshold: 0.01, rootMargin: '0px 0px 90px 0px' });
        reveals.forEach((el) => obs.observe(el));
      } else {
        reveals.forEach(markRevealed);
      }
      window.addEventListener('scroll', revealVisibleNow, { passive: true });

      // Auto-close mobile offcanvas drawer when clicking any navigation link
      const offcanvasEl = document.getElementById('offcanvasNavbar');
      if (offcanvasEl) {
        offcanvasEl.querySelectorAll('a.nav-link').forEach((link) => {
          link.addEventListener('click', () => {
            const inst = window.bootstrap?.Offcanvas?.getInstance(offcanvasEl);
            if (inst) inst.hide();
          });
        });
      }

      // Character counter untuk ucapan doa
      const msgTextarea = document.getElementById('message');
      const msgCounter = document.getElementById('msgCharCounter');
      if (msgTextarea && msgCounter) {
        msgTextarea.addEventListener('input', () => {
          msgCounter.textContent = `${msgTextarea.value.length} / 400`;
        });
      }

      // Native Laravel RSVP AJAX + Anti-Spam Feedback
      const rsvpForm = document.getElementById('rsvpForm');
      if (rsvpForm) {
        rsvpForm.addEventListener('submit', async (e) => {
          e.preventDefault();
          const btn = document.getElementById('rsvpSubmitBtn');
          const fd = new FormData(rsvpForm);
          if (rsvpForm.dataset.isDemo === '1') {
            prependWish(fd.get('guest_name'), fd.get('attendance'), fd.get('guest_count'), fd.get('message'), 'baru saja');
            showToast('Mode Demo: Konfirmasi & ucapan ditambahkan (simulasi).');
            rsvpForm.reset();
            if (msgCounter) msgCounter.textContent = '0 / 400';
            return;
          }
          btn.disabled = true;
          btn.textContent = 'Mengirim...';
          try {
            const res = await fetch(rsvpForm.action, {
              method: 'POST',
              headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
              body: fd,
            });
            const data = await res.json();
            if (res.ok && data.ok) {
              if (data.rsvp) {
                prependWish(data.rsvp.guest_name, data.rsvp.attendance, data.rsvp.guest_count, data.rsvp.message, data.rsvp.created_at || 'baru saja');
              }
              showToast(data.message);
              rsvpForm.reset();
              if (msgCounter) msgCounter.textContent = '0 / 400';
            } else {
              showToast(data.message || 'Periksa kembali isian formulir Anda.');
            }
          } catch {
            showToast('Terjadi kesalahan jaringan.');
          } finally {
            btn.disabled = false;
            btn.textContent = 'Kirim Konfirmasi & Doa';
          }
        });
      }

      function prependWish(name, att, count, msg, timeLabel) {
        const empty = document.getElementById('emptyWishState');
        if (empty) empty.remove();

        const list = document.getElementById('wishesList');
        const scrollBox = document.getElementById('wishesScrollBox');
        const badgeCls = att === 'hadir' ? 'text-bg-success' : (att === 'ragu' ? 'text-bg-warning' : 'text-bg-secondary');
        const badgeTxt = att === 'hadir' ? `Hadir (${count})` : (att === 'ragu' ? 'Ragu' : 'Tidak Hadir');
        const card = document.createElement('div');
        card.className = 'wish-card';
        card.innerHTML = `<div class="d-flex align-items-center justify-content-between gap-2 mb-1"><strong class="small"></strong><span class="badge rounded-pill ${badgeCls}" style="font-size:0.7rem;">${badgeTxt}</span></div><p class="mb-0 small" style="color:var(--muted)"></p><div class="mt-1" style="font-size:0.7rem;color:var(--muted);opacity:0.75;"></div>`;
        card.querySelector('strong').textContent = name;
        card.querySelector('p').textContent = msg || '';
        card.querySelector('div:last-child').textContent = timeLabel || 'baru saja';
        list.prepend(card);
        if (scrollBox) scrollBox.scrollTo({ top: 0, behavior: 'smooth' });

        // Update live counter badges
        const bump = (id) => {
          const el = document.getElementById(id);
          if (el) el.textContent = Number(el.textContent || 0) + 1;
        };
        bump('totalWishesCount');
        if (att === 'hadir') bump('hadirWishesCount');
        else if (att === 'tidak_hadir') bump('tidakHadirWishesCount');
        else if (att === 'ragu') bump('raguWishesCount');
      }
    </script>
  </body>
</html>
