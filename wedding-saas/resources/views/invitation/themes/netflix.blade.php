@php
    use App\Models\Invitation;
    use App\Support\InvitationPresenter;

    $p = InvitationPresenter::data($invitation, $guestSalutation ?? null, $guestName ?? null, $withPartner ?? true);
    $eventDate = $p['eventDate'];
    $stories = $p['stories'];
    $galleries = $p['galleries'];
    $hadirTotal = $invitation->rsvps->where('attendance', 'hadir')->count();
    $tidakHadirTotal = $invitation->rsvps->where('attendance', 'tidak_hadir')->count();
    $raguTotal = $invitation->rsvps->where('attendance', 'ragu')->count();
    $filmLeft = $galleries[1]['url'] ?? $p['heroUrl'];
    $filmRight = $galleries[2]['url'] ?? $p['videoPosterUrl'];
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
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Bebas+Neue&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="{{ asset('css/theme-netflix.css') }}?v={{ filemtime(public_path('css/theme-netflix.css')) }}" />
  </head>
  <body class="theme-netflix {{ $isDemo ? 'has-demo-bar' : '' }} scroll-locked">

    @if (! $isDemo && ! empty($isOwnerPreview) && $invitation->is_private)
      <div class="owner-preview-pill">
        <i class="bi bi-shield-lock me-1"></i> Mode Privat Aktif (1 Tamu = 1 Perangkat) · Preview Pemilik
      </div>
    @endif

    @if ($isDemo)
      @include('invitation.partials.demo-bar')
    @endif

    <!-- ================= STAGE 0: "SIAPA YANG MENONTON?" PROFILE GATE ================= -->
    <section id="nfGate" class="nf-gate" aria-label="Pilih Profil Tamu">
      <div class="nf-gate-brand">{{ strtoupper($invitation->groom_nickname) }} &amp; {{ strtoupper($invitation->bride_nickname) }}</div>
      <h1 class="nf-gate-heading">Siapa yang menonton?</h1>
      <p class="nf-gate-sub">Pilih profil tamu Anda untuk memutar undangan spesial pernikahan kami.</p>

      <div class="nf-profiles">
        <button type="button" class="nf-profile-btn is-primary" onclick="enterCinemaStage()">
          <div class="nf-avatar nf-avatar-guest">
            <div class="nf-avatar-smile">
              <div class="nf-avatar-eyes"><span></span><span></span></div>
              <div class="nf-avatar-curve"></div>
            </div>
            <span class="nf-avatar-badge">VIP</span>
          </div>
          <span class="nf-profile-name">{{ $p['guestDisplay'] }}</span>
        </button>

        <button type="button" class="nf-profile-btn" onclick="enterCinemaStage()">
          <div class="nf-avatar nf-avatar-couple">
            <img src="{{ $p['heroUrl'] }}" alt="{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}" />
            <span class="nf-avatar-badge">HOST</span>
          </div>
          <span class="nf-profile-name">{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}</span>
        </button>
      </div>

      <button type="button" class="nf-gate-cta" onclick="enterCinemaStage()">
        <i class="bi bi-play-fill fs-5"></i>
        <span>Buka Undangan</span>
      </button>

      <div class="nf-gate-meta">
        {{ $eventDate->format('d · m · Y') }} · {{ $invitation->event_city ?: 'Indonesia' }}
      </div>
    </section>

    <!-- ================= STAGE 1: LOCKED FULL-SCREEN CINEMA PARALLAX INTRO ================= -->
    <section id="nfCinemaStage" class="nf-cinema-stage" aria-label="Intro Sinematik Parallax">
      <img src="{{ $p['heroUrl'] }}" alt="" class="nf-stage-bg" id="nfStageBg" />
      <div class="nf-stage-vignette" aria-hidden="true"></div>
      <div class="nf-curtain-left" id="nfCurtainL" aria-hidden="true"></div>
      <div class="nf-curtain-right" id="nfCurtainR" aria-hidden="true"></div>

      <div class="nf-film-left" id="nfFilmL" aria-hidden="true">
        <img src="{{ $filmLeft }}" alt="" />
      </div>
      <div class="nf-film-right" id="nfFilmR" aria-hidden="true">
        <img src="{{ $filmRight }}" alt="" />
      </div>

      <div class="nf-stage-center" id="nfStageCenter">
        <div class="nf-stage-kicker">
          <strong>{{ mb_strtoupper(mb_substr($invitation->groom_nickname, 0, 1)) }}</strong>
          <span>ORIGINAL WEDDING</span>
        </div>
        <h2 class="nf-stage-title">
          {{ strtoupper($invitation->groom_nickname) }} <span>&amp;</span> {{ strtoupper($invitation->bride_nickname) }}
        </h2>
        <div class="nf-stage-tagline">{{ $invitation->akad_date ?: $eventDate->format('d F Y') }} · {{ $invitation->event_city ?: 'Indonesia' }}</div>
      </div>

      <div class="nf-stage-veil" id="nfStageVeil" aria-hidden="true"></div>

      <button type="button" class="nf-stage-hint" id="nfStageHint" onclick="autoPlayCinema()">
        <span>Scroll untuk Memutar Intro</span>
        <i class="bi bi-chevron-down"></i>
      </button>

      <div class="nf-progress-track" aria-hidden="true">
        <div class="nf-progress-bar" id="nfProgressBar"></div>
      </div>
    </section>

    <!-- ================= STAGE 2: NETFLIX STREAMING PAGE ================= -->
    <header class="nf-nav">
      <div class="container d-flex align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3 gap-md-4 min-w-0">
          <a href="#billboard" class="nf-nav-brand flex-shrink-0" onclick="event.preventDefault(); replayCinema();">
            {{ strtoupper($invitation->groom_nickname) }} &amp; {{ strtoupper($invitation->bride_nickname) }}
          </a>
          <nav class="nf-nav-links" aria-label="Navigasi Undangan">
            <a class="nf-nav-link" href="#billboard">Beranda</a>
            <a class="nf-nav-link" href="#cast">Pemeran</a>
            @if ($stories->count() && $invitation->hasFeature('story'))
              <a class="nf-nav-link" href="#episodes">Episode</a>
            @endif
            <a class="nf-nav-link" href="#schedule">Jadwal</a>
            @if ($galleries->count() && $invitation->hasFeature('gallery'))
              <a class="nf-nav-link" href="#gallery">Top {{ $galleries->count() }}</a>
            @endif
            @if ($invitation->hasFeature('rsvp'))
              <a class="nf-nav-link" href="#rsvp">RSVP</a>
            @endif
            @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
              <a class="nf-nav-link" href="#gifts">Hadiah</a>
            @endif
          </nav>
        </div>

        <button type="button" class="nf-nav-avatar flex-shrink-0" title="Putar ulang intro sinematik" onclick="replayCinema()">
          {{ $p['guestInitial'] }}
        </button>
      </div>
    </header>

    <!-- 1. HERO BILLBOARD -->
    <section id="billboard" class="nf-billboard">
      @include('invitation.partials.bg-fader', ['urls' => $p['heroBgUrls'], 'interval' => 5500, 'filter' => 'brightness(0.72)'])
      <div class="nf-billboard-scrim" aria-hidden="true"></div>

      <div class="container position-relative z-2">
        <div class="nf-series-badge">
          <span>{{ mb_strtoupper(mb_substr($invitation->groom_nickname, 0, 1)) }}</span>
          S E R I E S · {{ strtoupper($invitation->title) }}
        </div>
        <h1 class="nf-billboard-title">{{ strtoupper($invitation->groom_nickname) }} &amp; {{ strtoupper($invitation->bride_nickname) }}</h1>

        <div class="nf-top10-row">
          <span class="nf-top10-box">TOP<strong>10</strong></span>
          <span>#1 Acara Paling Dinanti Hari Ini</span>
        </div>

        <div class="nf-meta-row">
          <span class="nf-match">99% Cocok</span>
          <span>{{ $eventDate->format('Y') }}</span>
          <span class="nf-tag-box">SU</span>
          <span>1 Episode Spesial</span>
          <span class="nf-tag-box">4K HD</span>
          <span>Khusus untuk <strong>{{ $p['guestDisplay'] }}</strong></span>
        </div>

        <p class="nf-synopsis">{{ $invitation->opening_quote }}</p>

        <!-- Live Countdown -->
        <div class="nf-countdown-row" id="nfCountdown" aria-label="Hitung mundur acara">
          <div class="nf-cd-pill"><strong id="cdDays">00</strong><span>Hari</span></div>
          <div class="nf-cd-pill"><strong id="cdHours">00</strong><span>Jam</span></div>
          <div class="nf-cd-pill"><strong id="cdMins">00</strong><span>Menit</span></div>
          <div class="nf-cd-pill"><strong id="cdSecs">00</strong><span>Detik</span></div>
        </div>

        <div class="d-flex flex-wrap gap-2">
          <a href="{{ (filled($invitation->video_youtube_id) && $invitation->hasFeature('video')) ? '#trailer' : '#schedule' }}" class="nf-btn-play">
            <i class="bi bi-play-fill fs-5"></i>
            <span>{{ (filled($invitation->video_youtube_id) && $invitation->hasFeature('video')) ? 'Putar Trailer' : 'Lihat Jadwal' }}</span>
          </a>
          <a href="#rsvp" class="nf-btn-info">
            <i class="bi bi-check2-circle"></i>
            <span>Konfirmasi RSVP</span>
          </a>
        </div>
      </div>

      <div class="nf-maturity-pill">
        <i class="bi bi-heart-fill text-danger"></i>
        <span>{{ $invitation->event_city ?: 'Indonesia' }}</span>
      </div>
    </section>

    <!-- 1B. AYAT SUCI & ROHANI -->
    @if ($invitation->spiritual_enabled && ($invitation->spiritual_script || $invitation->spiritual_translation))
      <section id="spiritual" class="nf-section pb-2 position-relative overflow-hidden">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'spiritual', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(14,14,14,0.62) 0%, rgba(14,14,14,0.44) 50%, rgba(14,14,14,0.68) 100%);'])
        <div class="container position-relative z-2">
          <div class="nf-panel text-center p-4 p-md-5" style="border-left: 4px solid var(--nf-red);" data-reveal>
            @if ($invitation->spiritual_title)
              <div class="mb-2 fw-bold" style="color:var(--nf-red); font-family:'Amiri', serif; font-size:1.35rem;">{{ $invitation->spiritual_title }}</div>
            @endif
            @if ($invitation->spiritual_script)
              <p class="my-3" dir="{{ $invitation->spiritual_is_rtl ? 'rtl' : 'ltr' }}" style="font-family:'Amiri', serif; font-size:clamp(1.35rem, 3.4vw, 1.95rem); line-height:2.2; color:#fff;">
                {{ $invitation->spiritual_script }}
              </p>
            @endif
            @if ($invitation->spiritual_translation)
              <p class="small fst-italic mx-auto mb-2" style="color:var(--nf-muted); max-width:740px; line-height:1.8;">
                “{{ $invitation->spiritual_translation }}”
              </p>
            @endif
            @if ($invitation->spiritual_source)
              <div class="small fw-semibold text-uppercase" style="color:#e5e5e5; letter-spacing:0.16em;">— {{ $invitation->spiritual_source }} —</div>
            @endif
          </div>
        </div>
      </section>
    @endif

    <!-- 2. PEMERAN UTAMA (MEMPELAI) -->
    <section id="cast" class="nf-section position-relative overflow-hidden">
      @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'couple', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(14,14,14,0.62) 0%, rgba(14,14,14,0.44) 50%, rgba(14,14,14,0.68) 100%);'])
      <div class="container position-relative z-2">
        @include('invitation.partials.couple-prewed', ['invitation' => $invitation, 'variant' => 'dark'])

        <div class="nf-section-head" data-reveal>
          <div>
            <span class="nf-section-kicker">Starring</span>
            <h2 class="nf-section-title">Pemeran Utama</h2>
          </div>
          <span class="small" style="color:var(--nf-muted)">{{ $invitation->akad_date ?: $eventDate->format('d F Y') }}</span>
        </div>

        <div class="row g-4">
          <div class="col-lg-6" data-reveal data-delay="60">
            <div class="nf-cast-card">
              <img src="{{ $p['groomPhotoUrl'] }}" alt="{{ $invitation->groom_full_name }}" class="nf-cast-photo" />
              <div>
                <div class="nf-cast-role">Mempelai Pria · Lead Actor</div>
                <h3 class="nf-cast-name">{{ $invitation->groom_full_name }}</h3>
                <p class="small mb-2" style="color:var(--nf-muted)">{{ $invitation->groom_bio }}</p>
                <div class="small" style="color:#e5e5e5">
                  <span style="color:var(--nf-dim)">Putra dari:</span> {{ $invitation->groomParentsLine() }}
                </div>
              </div>
            </div>
          </div>

          <div class="col-lg-6" data-reveal data-delay="140">
            <div class="nf-cast-card">
              <img src="{{ $p['bridePhotoUrl'] }}" alt="{{ $invitation->bride_full_name }}" class="nf-cast-photo" />
              <div>
                <div class="nf-cast-role">Mempelai Wanita · Lead Actress</div>
                <h3 class="nf-cast-name">{{ $invitation->bride_full_name }}</h3>
                <p class="small mb-2" style="color:var(--nf-muted)">{{ $invitation->bride_bio }}</p>
                <div class="small" style="color:#e5e5e5">
                  <span style="color:var(--nf-dim)">Putri dari:</span> {{ $invitation->brideParentsLine() }}
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 3. EPISODE KISAH CINTA (OUR STORY) -->
    @if ($stories->count() && $invitation->hasFeature('story'))
      <section id="episodes" class="nf-section">
        <div class="container">
          <div class="nf-section-head" data-reveal>
            <div>
              <span class="nf-section-kicker">Season 1 · Kisah Cinta</span>
              <h2 class="nf-section-title">Episode Perjalanan Kami</h2>
            </div>
            <span class="badge rounded-pill" style="background:#262626; color:#e5e5e5; border:1px solid var(--nf-border); padding:.45rem .85rem;">
              {{ $stories->count() }} Episode
            </span>
          </div>

          <div class="nf-episode-list">
            @foreach ($stories as $idx => $st)
              <div class="nf-episode-row {{ $idx === 0 ? 'is-active' : '' }}" data-reveal data-delay="{{ $idx * 60 }}" onclick="selectEpisode(this)">
                <div class="nf-ep-num">{{ $st['index'] }}</div>
                <div class="nf-ep-thumb">
                  <img src="{{ $st['photo'] }}" alt="{{ $st['title'] }}" />
                  <div class="nf-ep-play-icon"><i class="bi bi-play-circle"></i></div>
                  <div class="nf-ep-bar"><span style="width: {{ min(100, ($idx + 1) * 25) }}%"></span></div>
                </div>
                <div>
                  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                    <h3 class="h6 fw-bold mb-0">E{{ $st['index'] }} · {{ $st['title'] }}</h3>
                    @if ($st['date'])
                      <span class="small" style="color:var(--nf-muted)">{{ $st['date'] }}</span>
                    @endif
                  </div>
                  <p class="small mb-0" style="color:var(--nf-muted)">{{ $st['body'] }}</p>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- 4. TRAILER PRE-WEDDING (VIDEO) -->
    @if ($invitation->video_youtube_id && $invitation->hasFeature('video'))
      <section id="trailer" class="nf-section">
        <div class="container">
          <div class="nf-section-head" data-reveal>
            <div>
              <span class="nf-section-kicker">Official Trailer</span>
              <h2 class="nf-section-title">{{ $invitation->video_title ?: 'Pre-Wedding Film' }}</h2>
            </div>
          </div>

          <div class="nf-video-frame" id="nfVideoFrame" data-youtube-id="{{ $invitation->video_youtube_id }}" data-reveal>
            <div class="nf-video-poster" id="nfVideoPoster">
              <img src="{{ $p['videoPosterUrl'] }}" alt="Pre-Wedding Trailer" />
              <div class="position-relative z-2 text-center px-3">
                <button type="button" id="nfPlayVideoBtn" class="nf-video-play" aria-label="Putar Trailer">
                  <i class="bi bi-play-fill ms-1"></i>
                </button>
                <div class="mt-3 fw-semibold">{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }} — Official Film</div>
                @if ($invitation->video_caption)
                  <div class="small mt-1" style="color:var(--nf-muted)">{{ $invitation->video_caption }}</div>
                @endif
              </div>
            </div>
            <div class="nf-video-mount" id="nfVideoMount"></div>
            <button type="button" id="nfCloseVideoBtn" class="nf-video-close d-none">
              <i class="bi bi-x-lg me-1"></i>Tutup
            </button>
          </div>
        </div>
      </section>
    @endif

    <!-- 5. JADWAL TAYANG & LOKASI (AKAD & RESEPSI) -->
    <section id="schedule" class="nf-section position-relative overflow-hidden">
      @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'info', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(14,14,14,0.6) 0%, rgba(14,14,14,0.42) 50%, rgba(14,14,14,0.66) 100%);'])
      <div class="container position-relative z-2">
        <div class="nf-section-head" data-reveal>
          <div>
            <span class="nf-section-kicker">Coming Soon · Save The Date</span>
            <h2 class="nf-section-title">Jadwal Tayang &amp; Lokasi</h2>
          </div>
        </div>

        <div class="row g-4">
          <div class="col-md-6" data-reveal data-delay="60">
            <div class="nf-event-card">
              <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge text-bg-danger">PART 01 · SAKRAL</span>
                <span class="small" style="color:var(--nf-green); font-weight:600">Live</span>
              </div>
              <h3 class="h4 fw-bold mb-3">{{ $invitation->akad_title ?: 'Akad Nikah' }}</h3>
              <div class="d-flex flex-column gap-2 small mb-3" style="color:#e5e5e5">
                <div><i class="bi bi-calendar-event text-danger me-2"></i>{{ $invitation->akad_date }}</div>
                <div><i class="bi bi-clock text-danger me-2"></i>{{ $invitation->akad_time }}</div>
              </div>
              <p class="small mb-0" style="color:var(--nf-muted)">{{ $invitation->akad_note }}</p>
            </div>
          </div>

          <div class="col-md-6" data-reveal data-delay="140">
            <div class="nf-event-card">
              <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="badge text-bg-danger">PART 02 · PERAYAAN</span>
                <span class="small" style="color:var(--nf-green); font-weight:600">Live</span>
              </div>
              <h3 class="h4 fw-bold mb-3">{{ $invitation->resepsi_title ?: 'Resepsi' }}</h3>
              <div class="d-flex flex-column gap-2 small mb-3" style="color:#e5e5e5">
                <div><i class="bi bi-calendar-event text-danger me-2"></i>{{ $invitation->resepsi_date }}</div>
                <div><i class="bi bi-clock text-danger me-2"></i>{{ $invitation->resepsi_time }}</div>
              </div>
              <p class="small mb-0" style="color:var(--nf-muted)">{{ $invitation->resepsi_note }}</p>
            </div>
          </div>
        </div>

        @if ($invitation->dresscode_enabled && (! empty($invitation->dresscode_colors) || ! empty($invitation->dresscode_photos)))
          <div class="nf-panel mt-4 text-center" data-reveal>
            <span class="nf-section-kicker">Wardrobe Guide</span>
            <h3 class="h4 fw-bold mb-2">{{ $invitation->dresscode_title ?: 'Dress Code Acara' }}</h3>
            @if ($invitation->dresscode_note)
              <p class="small mx-auto mb-3" style="color:var(--nf-muted); max-width:600px;">{{ $invitation->dresscode_note }}</p>
            @endif

            @if (! empty($invitation->dresscode_colors))
              <div class="d-flex flex-wrap justify-content-center gap-3 my-3">
                @foreach ($invitation->dresscode_colors as $c)
                  <div class="d-flex flex-column align-items-center gap-1" style="min-width:64px;">
                    <span class="rounded-circle d-inline-block" style="width:44px; height:44px; background:{{ $c['hex'] ?? '#E8DCCB' }}; border:2px solid rgba(255,255,255,0.45); box-shadow:0 8px 20px rgba(0,0,0,0.45);"></span>
                    <span style="font-size:0.72rem; color:var(--nf-muted);">{{ $c['name'] ?? ($c['hex'] ?? '') }}</span>
                  </div>
                @endforeach
              </div>
            @endif

            @if (! empty($invitation->dresscode_photos))
              <div class="row row-cols-2 row-cols-md-3 g-3 justify-content-center mt-2">
                @foreach ($invitation->dresscode_photos as $dcPhoto)
                  @php $dcUrl = Invitation::resolveAsset($dcPhoto['path'] ?? ''); @endphp
                  <div class="col">
                    <a href="{{ $dcUrl }}" data-toggle="lightbox" data-caption="{{ $dcPhoto['caption'] ?? 'Contoh Dresscode' }}" data-gallery="nf-dresscode" class="d-block position-relative rounded-3 overflow-hidden text-decoration-none" style="aspect-ratio:3/4; border:1px solid var(--nf-border);">
                      <img src="{{ $dcUrl }}" alt="{{ $dcPhoto['caption'] ?? 'Dresscode' }}" class="w-100 h-100 object-fit-cover" loading="lazy" />
                      @if (! empty($dcPhoto['caption']))
                        <span class="position-absolute start-0 end-0 bottom-0 px-2 pb-2 pt-4 text-white small fw-medium" style="background:linear-gradient(180deg, transparent, rgba(0,0,0,0.85)); font-size:0.72rem;">{{ $dcPhoto['caption'] }}</span>
                      @endif
                    </a>
                  </div>
                @endforeach
              </div>
            @endif
          </div>
        @endif

        @if ($invitation->hasFeature('maps') && ($invitation->maps_embed_url || $invitation->maps_url))
          <div class="nf-map-card mt-4" data-reveal>
            @if ($invitation->maps_embed_url)
              <iframe src="{{ $invitation->maps_embed_url }}" width="100%" height="260" style="border:0; filter:invert(90%) hue-rotate(180deg) contrast(0.95);" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Lokasi Acara"></iframe>
            @endif
            <div class="p-3 p-md-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
              <div class="small" style="color:var(--nf-muted)">
                <i class="bi bi-geo-alt-fill text-danger me-1"></i> {{ $invitation->venue_address }}
              </div>
              @if ($invitation->maps_url)
                <a href="{{ $invitation->maps_url }}" target="_blank" rel="noopener" class="nf-btn-red flex-shrink-0">
                  <i class="bi bi-map"></i> Buka Google Maps
                </a>
              @endif
            </div>
          </div>
        @endif
      </div>
    </section>

    <!-- 6. TOP 10 MOMEN PRE-WEDDING (GALLERY) -->
    @if ($galleries->count() && $invitation->hasFeature('gallery'))
      <section id="gallery" class="nf-section position-relative overflow-hidden">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'gallery', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(14,14,14,0.62) 0%, rgba(14,14,14,0.44) 50%, rgba(14,14,14,0.68) 100%);'])
        <div class="container position-relative z-2">
          <div class="nf-section-head" data-reveal>
            <div>
              <span class="nf-section-kicker">Trending Now</span>
              <h2 class="nf-section-title">Top {{ $galleries->count() }} Momen Pre-Wedding</h2>
            </div>
          </div>

          <div class="nf-top10-grid">
            @foreach ($galleries as $idx => $g)
              <a href="{{ $g['url'] }}" data-toggle="lightbox" data-caption="{{ $g['caption'] }}" data-gallery="nfgallery" class="nf-top10-item" data-reveal data-delay="{{ ($idx % 4) * 60 }}">
                <span class="nf-top10-rank">{{ $idx + 1 }}</span>
                <div class="nf-top10-poster">
                  <img src="{{ $g['url'] }}" alt="{{ $g['caption'] }}" />
                  <span class="nf-top10-cap">{{ $g['caption'] }}</span>
                </div>
              </a>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    @if ($invitation->hasFeature('rsvp'))
    <!-- 7. RSVP & ULASAN PENONTON (GUESTBOOK) -->
    <section id="rsvp" class="nf-section position-relative overflow-hidden">
      @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'rsvp', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(14,14,14,0.6) 0%, rgba(14,14,14,0.42) 50%, rgba(14,14,14,0.66) 100%);'])
      <div class="container position-relative z-2">
        <div class="nf-section-head" data-reveal>
          <div>
            <span class="nf-section-kicker">Audience Review &amp; Attendance</span>
            <h2 class="nf-section-title">Konfirmasi Kehadiran &amp; Ucapan</h2>
          </div>
        </div>

        <div class="row g-4">
          <div class="col-lg-6" data-reveal>
            <form
              class="nf-panel h-100"
              id="rsvpForm"
              method="POST"
              action="{{ $isDemo ? '#' : route('invitation.rsvp', $invitation->slug) }}"
              data-is-demo="{{ $isDemo ? '1' : '0' }}"
            >
              @csrf
              <input type="hidden" name="guest_token" value="{{ $guestToken ?? '' }}" />
              <div style="position:absolute;left:-9999px;opacity:0;pointer-events:none;" aria-hidden="true">
                <label for="website">Website</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off" />
              </div>

              <div class="row g-3">
                <div class="col-12">
                  <label for="guest_name" class="form-label small text-uppercase" style="color:var(--nf-muted)">Nama Lengkap</label>
                  <input type="text" class="form-control nf-input" id="guest_name" name="guest_name" value="{{ $guestName }}" maxlength="100" placeholder="Nama Anda" required />
                </div>
                <div class="col-5">
                  <label for="guest_count" class="form-label small text-uppercase" style="color:var(--nf-muted)">Jumlah</label>
                  <input type="number" class="form-control nf-input" id="guest_count" name="guest_count" min="1" max="10" value="1" required />
                </div>
                <div class="col-7">
                  <label for="attendance" class="form-label small text-uppercase" style="color:var(--nf-muted)">Kehadiran</label>
                  <select name="attendance" id="attendance" class="form-select nf-input" required>
                    <option value="hadir">Hadir</option>
                    <option value="tidak_hadir">Tidak Hadir</option>
                    <option value="ragu">Masih Ragu</option>
                  </select>
                </div>
                <div class="col-12">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <label for="message" class="form-label small text-uppercase mb-0" style="color:var(--nf-muted)">Ucapan &amp; Doa</label>
                    <span id="msgCharCounter" class="small" style="color:var(--nf-dim); font-size:0.74rem;">0 / 400</span>
                  </div>
                  <textarea class="form-control nf-input" id="message" name="message" rows="3" maxlength="400" placeholder="Tulis doa terbaik untuk kedua mempelai..."></textarea>
                </div>
                <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1">
                  <span class="small" style="color:var(--nf-dim); font-size:0.74rem;">
                    <i class="bi bi-shield-check me-1"></i>Dilindungi anti-spam
                  </span>
                  <button type="submit" class="nf-btn-red">
                    <i class="bi bi-send-fill"></i> Kirim Konfirmasi
                  </button>
                </div>
              </div>
            </form>
          </div>

          <div class="col-lg-6" data-reveal data-delay="100">
            <div class="nf-panel h-100 d-flex flex-column">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom" style="border-color:var(--nf-border)!important">
                <div class="fw-semibold small">
                  <i class="bi bi-chat-square-heart-fill text-danger me-1"></i>
                  Ucapan Penonton (<span id="totalWishesCount">{{ $invitation->rsvps->count() }}</span>)
                </div>
                <div class="d-flex flex-wrap gap-1" style="font-size:0.72rem;">
                  <span class="badge rounded-pill text-bg-success">Hadir: <span id="hadirWishesCount">{{ $hadirTotal }}</span></span>
                  <span class="badge rounded-pill text-bg-secondary">Tidak: <span id="tidakHadirWishesCount">{{ $tidakHadirTotal }}</span></span>
                  <span class="badge rounded-pill text-bg-warning">Ragu: <span id="raguWishesCount">{{ $raguTotal }}</span></span>
                </div>
              </div>

              <div class="nf-wishes-scroll flex-grow-1" id="wishesScrollBox">
                <div id="wishesList" class="d-flex flex-column gap-2">
                  @forelse ($invitation->rsvps as $wish)
                    <div class="nf-wish-card">
                      <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <strong class="small">{{ $wish->guest_name }}</strong>
                        <span class="badge rounded-pill {{ $wish->attendance === 'hadir' ? 'text-bg-success' : ($wish->attendance === 'ragu' ? 'text-bg-warning' : 'text-bg-secondary') }}" style="font-size:0.68rem;">
                          {{ $wish->attendance === 'hadir' ? 'Hadir (' . $wish->guest_count . ')' : ($wish->attendance === 'ragu' ? 'Ragu' : 'Tidak Hadir') }}
                        </span>
                      </div>
                      @if ($wish->message)
                        <p class="small mb-1" style="color:var(--nf-muted)">{{ $wish->message }}</p>
                      @endif
                      @if ($wish->created_at)
                        <div style="font-size:0.7rem; color:var(--nf-dim)">{{ $wish->created_at->diffForHumans() }}</div>
                      @endif
                    </div>
                  @empty
                    <div id="emptyWishState" class="text-center py-5 small" style="color:var(--nf-dim)">
                      Belum ada ucapan. Jadilah yang pertama mengirim doa!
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

    <!-- 8. KIRIM HADIAH (DIGITAL GIFTS) -->
    @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
      <section id="gifts" class="nf-section position-relative overflow-hidden">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'gifts', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(14,14,14,0.62) 0%, rgba(14,14,14,0.44) 50%, rgba(14,14,14,0.68) 100%);'])
        <div class="container position-relative z-2">
          <div class="nf-section-head" data-reveal>
            <div>
              <span class="nf-section-kicker">Special Support</span>
              <h2 class="nf-section-title">Kirim Tanda Kasih</h2>
            </div>
          </div>

          <div class="row g-4 justify-content-center">
            @foreach ($invitation->gifts as $idx => $gift)
              <div class="col-md-4 col-sm-6" data-reveal data-delay="{{ $idx * 70 }}">
                <div class="nf-gift-card">
                  <span class="nf-gift-badge">{{ $gift->bank_name }}</span>
                  @if ($gift->qr_image_path)
                    <img src="{{ Invitation::resolveAsset($gift->qr_image_path) }}" alt="{{ $gift->bank_name }}" class="nf-gift-qr my-2" />
                    <div class="small mt-2" style="color:var(--nf-muted)">{{ $gift->account_holder ?: 'Scan QR untuk mengirim hadiah' }}</div>
                  @else
                    <div class="nf-gift-num">{{ $gift->account_number }}</div>
                    <div class="small mb-3" style="color:var(--nf-muted)">a.n. {{ $gift->account_holder }}</div>
                    <button type="button" class="nf-btn-red py-2 px-3 copy-account-btn" data-copy="{{ $gift->account_number }}" data-label="{{ $gift->bank_name }}">
                      <i class="bi bi-copy"></i> Salin Rekening
                    </button>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- TERIMA KASIH & PENUTUP -->
    @include('invitation.partials.wedding-closing', [
      'invitation' => $invitation,
      'variant' => 'netflix',
      'bgUrls' => $p['closingBgUrls'],
    ])

    <!-- Audio -->
    <audio id="song" loop><source src="{{ $p['musicUrl'] }}" type="audio/mp3" /></audio>
    <button type="button" id="nfAudioBtn" class="nf-audio-btn" aria-label="Musik latar">
      <i class="bi bi-volume-up-fill"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bs5-lightbox@1.8.3/dist/index.bundle.min.js"></script>
    <script src="{{ asset('js/invitation-core.js') }}?v={{ filemtime(public_path('js/invitation-core.js')) }}"></script>
    <script>
      (function () {
        const gateEl = document.getElementById('nfGate');
        const stageEl = document.getElementById('nfCinemaStage');
        const bgEl = document.getElementById('nfStageBg');
        const curL = document.getElementById('nfCurtainL');
        const curR = document.getElementById('nfCurtainR');
        const filmL = document.getElementById('nfFilmL');
        const filmR = document.getElementById('nfFilmR');
        const centerEl = document.getElementById('nfStageCenter');
        const veilEl = document.getElementById('nfStageVeil');
        const hintEl = document.getElementById('nfStageHint');
        const barEl = document.getElementById('nfProgressBar');
        const audioBtn = document.getElementById('nfAudioBtn');
        const songEl = document.getElementById('song');
        let appStage = 'gate'; // gate | cinema | content
        let wasPlayingBeforeVideo = false;

        const audio = InvCore.createAudio(songEl, (playing) => {
          audioBtn.style.display = 'flex';
          audioBtn.classList.toggle('is-playing', playing);
          audioBtn.innerHTML = playing ? '<i class="bi bi-volume-up-fill"></i>' : '<i class="bi bi-volume-mute-fill"></i>';
        });
        audioBtn.addEventListener('click', () => audio.toggle());

        const cinemaController = InvCore.createLockedStage({
          el: stageEl,
          render(p, isMobile) {
            const ease = p * (2 - p);
            if (barEl) barEl.style.transform = `scaleX(${p.toFixed(4)})`;
            if (bgEl) bgEl.style.transform = `scale(${(1 + ease * 0.42).toFixed(4)})`;

            const spread = isMobile ? 115 : 105;
            if (curL) {
              curL.style.transform = `translate3d(${(-p * spread).toFixed(1)}%, 0, 0)`;
              curL.style.opacity = Math.max(0, 1 - p * 1.15).toFixed(3);
            }
            if (curR) {
              curR.style.transform = `translate3d(${(p * spread).toFixed(1)}%, 0, 0)`;
              curR.style.opacity = Math.max(0, 1 - p * 1.15).toFixed(3);
            }

            const filmSpread = isMobile ? 220 : 340;
            if (filmL) {
              filmL.style.transform = `translate3d(${(-p * filmSpread).toFixed(1)}px, ${(p * 60).toFixed(1)}px, 0) rotate(${(-5 - p * 10).toFixed(1)}deg) scale(${(1 + p * 0.65).toFixed(4)})`;
              filmL.style.opacity = Math.max(0, 1 - Math.max(0, p - 0.5) * 2.2).toFixed(3);
            }
            if (filmR) {
              filmR.style.transform = `translate3d(${(p * filmSpread).toFixed(1)}px, ${(p * 60).toFixed(1)}px, 0) rotate(${(5 + p * 10).toFixed(1)}deg) scale(${(1 + p * 0.65).toFixed(4)})`;
              filmR.style.opacity = Math.max(0, 1 - Math.max(0, p - 0.5) * 2.2).toFixed(3);
            }
            if (centerEl) {
              centerEl.style.transform = `scale(${(1 + ease * (isMobile ? 0.92 : 0.85)).toFixed(4)})`;
              centerEl.style.opacity = Math.max(0, 1 - Math.max(0, p - 0.72) * 3.5).toFixed(3);
            }
            if (veilEl) {
              veilEl.style.opacity = (Math.max(0, (p - 0.74) / 0.26) * 0.92).toFixed(3);
            }
            if (hintEl) {
              hintEl.style.opacity = Math.max(0, 1 - p * 4).toFixed(3);
              hintEl.style.pointerEvents = p > 0.25 ? 'none' : 'auto';
            }
          },
          onFinish() {
            appStage = 'content';
            InvCore.unlockScroll();
            stageEl.classList.add('is-completed');
            setTimeout(() => {
              if (appStage === 'content') stageEl.classList.add('is-dismissed');
            }, 720);
          },
        });

        window.enterCinemaStage = function () {
          if (appStage !== 'gate') return;
          appStage = 'cinema';
          audio.play();
          gateEl.classList.add('is-opening');
          stageEl.classList.remove('is-completed', 'is-dismissed');
          stageEl.classList.add('is-active');
          cinemaController.start();
          setTimeout(() => gateEl.classList.add('is-dismissed'), 780);
        };

        window.autoPlayCinema = function () {
          cinemaController.autoPlay();
        };

        window.replayCinema = function () {
          appStage = 'cinema';
          stageEl.classList.remove('is-dismissed', 'is-completed');
          stageEl.classList.add('is-active');
          cinemaController.start();
        };

        window.selectEpisode = function (row) {
          document.querySelectorAll('.nf-episode-row').forEach((r) => r.classList.remove('is-active'));
          row.classList.add('is-active');
        };

        // Countdown
        const pad = (n) => String(n).padStart(2, '0');
        InvCore.countdown({{ $p['eventTimestampMs'] }}, (c) => {
          document.getElementById('cdDays').textContent = pad(c.days);
          document.getElementById('cdHours').textContent = pad(c.hours);
          document.getElementById('cdMins').textContent = pad(c.minutes);
          document.getElementById('cdSecs').textContent = pad(c.seconds);
        });

        // Video Trailer
        InvCore.initVideo({
          frame: document.getElementById('nfVideoFrame'),
          playBtn: document.getElementById('nfPlayVideoBtn'),
          closeBtn: document.getElementById('nfCloseVideoBtn'),
          poster: document.getElementById('nfVideoPoster'),
          mount: document.getElementById('nfVideoMount'),
          onPlay() {
            wasPlayingBeforeVideo = audio.isPlaying();
            if (wasPlayingBeforeVideo) audio.pause();
          },
          onClose() {
            if (wasPlayingBeforeVideo) audio.play();
          },
        });

        // RSVP
        InvCore.initRsvp({
          form: document.getElementById('rsvpForm'),
          counterEl: document.getElementById('msgCharCounter'),
          listEl: document.getElementById('wishesList'),
          scrollBox: document.getElementById('wishesScrollBox'),
          renderCard(d) {
            const cls = d.attendance === 'hadir' ? 'text-bg-success' : (d.attendance === 'ragu' ? 'text-bg-warning' : 'text-bg-secondary');
            const card = document.createElement('div');
            card.className = 'nf-wish-card';
            card.innerHTML = `<div class="d-flex align-items-center justify-content-between gap-2 mb-1"><strong class="small"></strong><span class="badge rounded-pill ${cls}" style="font-size:0.68rem;">${InvCore.attendanceLabel(d.attendance, d.guest_count)}</span></div><p class="small mb-1" style="color:var(--nf-muted)"></p><div style="font-size:0.7rem;color:var(--nf-dim)"></div>`;
            card.querySelector('strong').textContent = d.guest_name || '';
            card.querySelector('p').textContent = d.message || '';
            card.querySelector('div:last-child').textContent = d.created_at || 'baru saja';
            return card;
          },
        });

        InvCore.initCopy('.copy-account-btn');
        InvCore.initReveal('[data-reveal]');
        InvCore.lockScroll();
      })();
    </script>
  </body>
</html>
