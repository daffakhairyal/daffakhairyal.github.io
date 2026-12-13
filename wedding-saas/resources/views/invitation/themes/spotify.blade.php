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
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="{{ asset('css/theme-spotify.css') }}?v={{ filemtime(public_path('css/theme-spotify.css')) }}" />
    <style>:root { --sp-accent: {{ $p['accent'] }}; }</style>
  </head>
  <body class="theme-spotify {{ $isDemo ? 'has-demo-bar' : '' }} scroll-locked">

    @if (! $isDemo && ! empty($isOwnerPreview) && $invitation->is_private)
      <div class="owner-preview-pill">
        <i class="bi bi-shield-lock me-1"></i> Mode Privat Aktif (1 Tamu = 1 Perangkat) · Preview Pemilik
      </div>
    @endif

    @if ($isDemo)
      @include('invitation.partials.demo-bar')
    @endif

    <!-- ================= STAGE 0: SPOTIFY "NOW PLAYING" COVER GATE ================= -->
    <section id="spGate" class="sp-gate" aria-label="Buka Undangan Playlist">
      <div class="sp-gate-card">
        <div class="sp-gate-top">
          <i class="bi bi-spotify me-1" style="color:var(--sp-green-bright)"></i>
          PLAYING FROM WEDDING PLAYLIST
        </div>

        <div class="sp-gate-cover">
          <img src="{{ $p['heroUrl'] }}" alt="{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}" />
        </div>

        <h1 class="sp-gate-title">{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}</h1>
        <p class="sp-gate-guest">Dibuat khusus untuk <strong>{{ $p['guestDisplay'] }}</strong></p>

        <div class="sp-gate-bar"><span></span></div>
        <div class="sp-gate-times">
          <span>{{ $eventDate->format('d M Y') }}</span>
          <span>∞ Selamanya</span>
        </div>

        <button type="button" class="sp-gate-play-btn" onclick="enterVinylStage()">
          <i class="bi bi-play-fill fs-5"></i>
          <span>Putar Undangan</span>
        </button>
      </div>
    </section>

    <!-- ================= STAGE 1: LOCKED FULL-SCREEN SPINNING VINYL PARALLAX ================= -->
    <section id="spVinylStage" class="sp-vinyl-stage" aria-label="Intro Piringan Vinyl Parallax">
      <div class="sp-stage-glow" id="spStageGlow" aria-hidden="true"></div>

      <div class="sp-stage-head" id="spStageHead">
        <div class="sp-stage-badge">
          <i class="bi bi-vinyl-fill"></i>
          <span>NOW SPINNING · WEDDING EDITION</span>
        </div>
        <h2 class="sp-stage-title">{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}</h2>
        <div class="small" style="color:var(--sp-muted)">{{ $invitation->akad_date ?: $eventDate->format('d F Y') }} · {{ $invitation->event_city ?: 'Indonesia' }}</div>
      </div>

      <div class="sp-vinyl-rig" aria-hidden="true">
        <div class="sp-vinyl-disc-wrap" id="spVinylDisc">
          <div class="sp-vinyl-spinner">
            <img src="{{ asset('img/themes/vinyl-record.png') }}" alt="" class="sp-vinyl-disc-img" />
            <div class="sp-vinyl-label">
              <img src="{{ $p['heroUrl'] }}" alt="" />
            </div>
          </div>
        </div>
        <div class="sp-album-sleeve" id="spAlbumSleeve">
          <img src="{{ $p['heroUrl'] }}" alt="" />
        </div>
      </div>

      <div class="sp-stage-veil" id="spStageVeil" aria-hidden="true"></div>

      <button type="button" class="sp-stage-hint" id="spStageHint" onclick="autoPlayVinyl()">
        <span>Scroll untuk Putar Vinyl</span>
        <i class="bi bi-chevron-down"></i>
      </button>

      <div class="sp-progress-track" aria-hidden="true">
        <div class="sp-progress-bar" id="spProgressBar"></div>
      </div>
    </section>

    <!-- ================= STAGE 2: SPOTIFY PLAYLIST APP ================= -->
    <header class="sp-topbar">
      <div class="container d-flex align-items-center justify-content-between gap-3">
        <a href="#playlist" class="d-flex align-items-center gap-2 text-decoration-none text-white fw-bold flex-shrink-0" onclick="event.preventDefault(); replayVinyl();">
          <span class="sp-brand-dot"><i class="bi bi-music-note-beamed"></i></span>
          <span>{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}</span>
        </a>

        <nav class="sp-nav-pills" aria-label="Navigasi Undangan">
          <a class="sp-pill" href="#tracks">Jadwal</a>
          <a class="sp-pill" href="#artists">Mempelai</a>
          @if ($stories->count() && $invitation->hasFeature('story'))
            <a class="sp-pill" href="#lyrics">Kisah</a>
          @endif
          @if ($galleries->count() && $invitation->hasFeature('gallery'))
            <a class="sp-pill" href="#discography">Album</a>
          @endif
          @if ($invitation->hasFeature('rsvp'))
            <a class="sp-pill" href="#rsvp">RSVP</a>
          @endif
          @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
            <a class="sp-pill" href="#gifts">Hadiah</a>
          @endif
        </nav>
      </div>
    </header>

    <!-- 1. PLAYLIST HERO HEADER -->
    <section id="playlist" class="sp-hero position-relative overflow-hidden">
      @if (count($p['heroBgUrls']) > 1)
        @include('invitation.partials.bg-fader', ['urls' => $p['heroBgUrls'], 'interval' => 5500, 'filter' => 'brightness(0.28) blur(2px)'])
      @endif
      <div class="container position-relative z-2">
        <div class="d-flex flex-column flex-md-row align-items-center align-items-md-end gap-4 text-center text-md-start">
          <div class="sp-hero-cover">
            <img src="{{ $p['heroUrl'] }}" alt="{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}" />
          </div>
          <div class="flex-grow-1">
            <div class="sp-hero-type">Playlist Pernikahan · {{ $invitation->title }}</div>
            <h1 class="sp-hero-title">{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}</h1>
            <p class="small mb-2" style="color:rgba(255,255,255,.82); max-width:620px;">{{ $invitation->opening_quote }}</p>
            <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-md-start gap-2 small">
              <span class="badge rounded-pill" style="background:var(--sp-green); color:#000; font-weight:700;">
                <i class="bi bi-patch-check-fill me-1"></i>{{ $p['guestDisplay'] }}
              </span>
              <span style="color:var(--sp-muted)">• {{ $eventDate->format('d F Y') }} • {{ $invitation->event_city ?: 'Indonesia' }}</span>
            </div>

            <div class="sp-countdown-chips justify-content-center justify-content-md-start">
              <div class="sp-cd-chip"><strong id="cdDays">00</strong><span>Hari</span></div>
              <div class="sp-cd-chip"><strong id="cdHours">00</strong><span>Jam</span></div>
              <div class="sp-cd-chip"><strong id="cdMins">00</strong><span>Menit</span></div>
              <div class="sp-cd-chip"><strong id="cdSecs">00</strong><span>Detik</span></div>
            </div>
          </div>
        </div>

        <!-- Spotify Action Bar -->
        <div class="sp-action-bar justify-content-center justify-content-md-start">
          <button type="button" id="spBigPlayBtn" class="sp-play-circle" aria-label="Putar / Jeda Musik">
            <i class="bi bi-pause-fill"></i>
          </button>
          <button type="button" id="spLikeBtn" class="sp-icon-btn is-liked" title="Sukai & Konfirmasi Kehadiran" onclick="this.classList.toggle('is-liked'); document.getElementById('rsvp').scrollIntoView({behavior:'smooth'});">
            <i class="bi bi-heart-fill"></i>
          </button>
          <a href="#rsvp" class="sp-btn-outline">
            <i class="bi bi-check2-circle"></i> Konfirmasi Hadir
          </a>
          <button type="button" class="sp-btn-outline" onclick="replayVinyl()">
            <i class="bi bi-vinyl"></i> Putar Vinyl
          </button>
        </div>
      </div>
    </section>

    <!-- 1B. AYAT SUCI & ROHANI -->
    @if ($invitation->spiritual_enabled && ($invitation->spiritual_script || $invitation->spiritual_translation))
      <section id="spiritual" class="sp-section pb-2 position-relative overflow-hidden">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'spiritual', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(18,18,18,0.64) 0%, rgba(18,18,18,0.46) 50%, rgba(18,18,18,0.7) 100%);'])
        <div class="container position-relative z-2">
          <div class="sp-card text-center p-4 p-md-5" style="background: linear-gradient(155deg, rgba(29,185,84,0.14) 0%, #181818 65%); border-color: rgba(29,185,84,0.28);" data-reveal>
            @if ($invitation->spiritual_title)
              <div class="mb-2 fw-bold" style="color:var(--sp-green-bright); font-family:'Amiri', serif; font-size:1.35rem;">{{ $invitation->spiritual_title }}</div>
            @endif
            @if ($invitation->spiritual_script)
              <p class="my-3" dir="{{ $invitation->spiritual_is_rtl ? 'rtl' : 'ltr' }}" style="font-family:'Amiri', serif; font-size:clamp(1.35rem, 3.4vw, 1.95rem); line-height:2.2; color:#fff;">
                {{ $invitation->spiritual_script }}
              </p>
            @endif
            @if ($invitation->spiritual_translation)
              <p class="small fst-italic mx-auto mb-2" style="color:var(--sp-muted); max-width:740px; line-height:1.8;">
                “{{ $invitation->spiritual_translation }}”
              </p>
            @endif
            @if ($invitation->spiritual_source)
              <div class="small fw-semibold text-uppercase" style="color:var(--sp-green-bright); letter-spacing:0.16em;">— {{ $invitation->spiritual_source }} —</div>
            @endif
          </div>
        </div>
      </section>
    @endif

    <!-- 2. TRACKLIST JADWAL ACARA (AKAD & RESEPSI + MAPS) -->
    <section id="tracks" class="sp-section position-relative overflow-hidden">
      @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'info', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(18,18,18,0.62) 0%, rgba(18,18,18,0.44) 50%, rgba(18,18,18,0.68) 100%);'])
      <div class="container position-relative z-2">
        <h2 class="sp-section-title" data-reveal>Tracklist Acara</h2>

        <div class="sp-track-head">
          <div>#</div>
          <div>Judul Acara</div>
          <div>Lokasi</div>
          <div class="text-end"><i class="bi bi-clock"></i></div>
        </div>

        <div class="d-flex flex-column gap-1 mt-2" data-reveal>
          <div class="sp-track-row is-active" onclick="selectTrack(this)">
            <div class="sp-track-idx text-center">
              <span class="sp-eq"><span></span><span></span><span></span></span>
            </div>
            <div class="d-flex align-items-center gap-3 min-w-0">
              <img src="{{ $p['heroUrl'] }}" alt="" class="sp-track-thumb" />
              <div class="min-w-0">
                <div class="sp-track-name fw-semibold text-truncate">{{ $invitation->akad_title ?: 'Akad Nikah' }}</div>
                <div class="small text-truncate" style="color:var(--sp-muted)">{{ $invitation->akad_date }} · {{ $invitation->akad_time }}</div>
                <div class="small" style="color:var(--sp-dim)">{{ $invitation->akad_note }}</div>
              </div>
            </div>
            <div class="sp-track-loc small text-truncate" style="color:var(--sp-muted)">{{ $invitation->venue_address }}</div>
            <div class="sp-track-time small text-end" style="color:var(--sp-muted)">{{ $invitation->akad_time }}</div>
          </div>

          <div class="sp-track-row" onclick="selectTrack(this)">
            <div class="sp-track-idx text-center" style="color:var(--sp-muted)">2</div>
            <div class="d-flex align-items-center gap-3 min-w-0">
              <img src="{{ $p['videoPosterUrl'] }}" alt="" class="sp-track-thumb" />
              <div class="min-w-0">
                <div class="sp-track-name fw-semibold text-truncate">{{ $invitation->resepsi_title ?: 'Resepsi' }}</div>
                <div class="small text-truncate" style="color:var(--sp-muted)">{{ $invitation->resepsi_date }} · {{ $invitation->resepsi_time }}</div>
                <div class="small" style="color:var(--sp-dim)">{{ $invitation->resepsi_note }}</div>
              </div>
            </div>
            <div class="sp-track-loc small text-truncate" style="color:var(--sp-muted)">{{ $invitation->venue_address }}</div>
            <div class="sp-track-time small text-end" style="color:var(--sp-muted)">{{ $invitation->resepsi_time }}</div>
          </div>
        </div>

        @if ($invitation->dresscode_enabled && (! empty($invitation->dresscode_colors) || ! empty($invitation->dresscode_photos)))
          <div class="sp-card mt-4 text-center" data-reveal>
            <span class="badge rounded-pill mb-2 px-3 py-1" style="background:rgba(29,185,84,.16); color:var(--sp-green-bright); letter-spacing:0.12em;">DRESS CODE</span>
            <h3 class="h5 fw-bold mb-2">{{ $invitation->dresscode_title ?: 'Dress Code Acara' }}</h3>
            @if ($invitation->dresscode_note)
              <p class="small mx-auto mb-3" style="color:var(--sp-muted); max-width:600px;">{{ $invitation->dresscode_note }}</p>
            @endif

            @if (! empty($invitation->dresscode_colors))
              <div class="d-flex flex-wrap justify-content-center gap-3 my-3">
                @foreach ($invitation->dresscode_colors as $c)
                  <div class="d-flex flex-column align-items-center gap-1" style="min-width:64px;">
                    <span class="rounded-circle d-inline-block" style="width:44px; height:44px; background:{{ $c['hex'] ?? '#E8DCCB' }}; border:2px solid rgba(255,255,255,0.4); box-shadow:0 8px 20px rgba(0,0,0,0.45);"></span>
                    <span style="font-size:0.72rem; color:var(--sp-muted);">{{ $c['name'] ?? ($c['hex'] ?? '') }}</span>
                  </div>
                @endforeach
              </div>
            @endif

            @if (! empty($invitation->dresscode_photos))
              <div class="row row-cols-2 row-cols-md-3 g-3 justify-content-center mt-2">
                @foreach ($invitation->dresscode_photos as $dcPhoto)
                  @php $dcUrl = Invitation::resolveAsset($dcPhoto['path'] ?? ''); @endphp
                  <div class="col">
                    <a href="{{ $dcUrl }}" data-toggle="lightbox" data-caption="{{ $dcPhoto['caption'] ?? 'Contoh Dresscode' }}" data-gallery="sp-dresscode" class="d-block position-relative rounded-3 overflow-hidden text-decoration-none" style="aspect-ratio:3/4; border:1px solid var(--sp-border);">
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
          <div class="sp-card p-0 overflow-hidden mt-4" data-reveal>
            @if ($invitation->maps_embed_url)
              <iframe src="{{ $invitation->maps_embed_url }}" width="100%" height="250" style="border:0; filter:invert(90%) hue-rotate(180deg) contrast(0.95);" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Lokasi Acara"></iframe>
            @endif
            <div class="p-3 p-md-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
              <div class="small" style="color:var(--sp-muted)">
                <i class="bi bi-geo-alt-fill me-1" style="color:var(--sp-green-bright)"></i>{{ $invitation->venue_address }}
              </div>
              @if ($invitation->maps_url)
                <a href="{{ $invitation->maps_url }}" target="_blank" rel="noopener" class="sp-btn-green flex-shrink-0">
                  <i class="bi bi-map"></i> Petunjuk Arah
                </a>
              @endif
            </div>
          </div>
        @endif
      </div>
    </section>

    <!-- 3. TENTANG ARTIS (MEMPELAI) -->
    <section id="artists" class="sp-section position-relative overflow-hidden">
      @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'couple', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(18,18,18,0.64) 0%, rgba(18,18,18,0.46) 50%, rgba(18,18,18,0.7) 100%);'])
      <div class="container position-relative z-2">
        @include('invitation.partials.couple-prewed', ['invitation' => $invitation, 'variant' => 'dark'])

        <h2 class="sp-section-title" data-reveal>Tentang Mempelai</h2>

        <div class="row g-4">
          <div class="col-lg-6" data-reveal data-delay="60">
            <div class="sp-artist-card d-flex flex-column flex-sm-row align-items-center align-items-sm-start gap-3 text-center text-sm-start">
              <img src="{{ $p['groomPhotoUrl'] }}" alt="{{ $invitation->groom_full_name }}" class="sp-artist-avatar" />
              <div>
                <div class="small fw-semibold mb-1" style="color:#3d91f4;">
                  <i class="bi bi-patch-check-fill me-1"></i>Mempelai Pria · Verified
                </div>
                <h3 class="h5 fw-bold mb-2">{{ $invitation->groom_full_name }}</h3>
                <p class="small mb-2" style="color:var(--sp-muted)">{{ $invitation->groom_bio }}</p>
                <div class="small" style="color:#e5e5e5">
                  <span style="color:var(--sp-dim)">Putra dari:</span> {{ $invitation->groomParentsLine() }}
                </div>
              </div>
            </div>
          </div>

          <div class="col-lg-6" data-reveal data-delay="140">
            <div class="sp-artist-card d-flex flex-column flex-sm-row align-items-center align-items-sm-start gap-3 text-center text-sm-start">
              <img src="{{ $p['bridePhotoUrl'] }}" alt="{{ $invitation->bride_full_name }}" class="sp-artist-avatar" />
              <div>
                <div class="small fw-semibold mb-1" style="color:#3d91f4;">
                  <i class="bi bi-patch-check-fill me-1"></i>Mempelai Wanita · Verified
                </div>
                <h3 class="h5 fw-bold mb-2">{{ $invitation->bride_full_name }}</h3>
                <p class="small mb-2" style="color:var(--sp-muted)">{{ $invitation->bride_bio }}</p>
                <div class="small" style="color:#e5e5e5">
                  <span style="color:var(--sp-dim)">Putri dari:</span> {{ $invitation->brideParentsLine() }}
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 4. LIRIK KISAH CINTA (INTERACTIVE SPOTIFY LYRICS FOR OUR STORY) -->
    @if ($stories->count() && $invitation->hasFeature('story'))
      <section id="lyrics" class="sp-section">
        <div class="container">
          <h2 class="sp-section-title" data-reveal>Lirik Kisah Cinta</h2>

          <div class="sp-lyrics-box" data-reveal>
            <div class="row g-4 align-items-center">
              <div class="col-md-7">
                <div class="small fw-bold text-uppercase mb-2" style="letter-spacing:0.16em; opacity:0.75;">
                  <i class="bi bi-music-note-list me-1"></i>Ketuk bait kisah di bawah
                </div>
                @foreach ($stories as $idx => $st)
                  <button
                    type="button"
                    class="sp-lyric-line {{ $idx === 0 ? 'is-active' : '' }}"
                    data-photo="{{ $st['photo'] }}"
                    data-caption="{{ $st['title'] }}{{ $st['date'] ? ' · ' . $st['date'] : '' }}"
                    onclick="selectLyric(this)"
                  >
                    <div class="sp-lyric-title">{{ $st['title'] }} @if($st['date'])<span class="fw-normal fs-6 opacity-75">· {{ $st['date'] }}</span>@endif</div>
                    <p class="small mb-0 mt-1">{{ $st['body'] }}</p>
                  </button>
                @endforeach
              </div>

              <div class="col-md-5 text-center">
                <img id="spLyricPhoto" src="{{ $stories[0]['photo'] }}" alt="{{ $stories[0]['title'] }}" class="sp-lyric-photo" />
                <div id="spLyricCaption" class="small mt-2 fw-semibold" style="opacity:0.85;">
                  {{ $stories[0]['title'] }}{{ $stories[0]['date'] ? ' · ' . $stories[0]['date'] : '' }}
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    @endif

    <!-- 5. VIDEO PRE-WEDDING (MUSIC VIDEO / CANVAS) -->
    @if ($invitation->video_youtube_id && $invitation->hasFeature('video'))
      <section id="video" class="sp-section">
        <div class="container">
          <h2 class="sp-section-title" data-reveal>{{ $invitation->video_title ?: 'Music Video · Pre-Wedding' }}</h2>
          <div class="sp-video-frame" id="spVideoFrame" data-youtube-id="{{ $invitation->video_youtube_id }}" data-reveal>
            <div class="sp-video-poster" id="spVideoPoster">
              <img src="{{ $p['videoPosterUrl'] }}" alt="Pre-Wedding Video" />
              <div class="position-relative z-2 text-center px-3">
                <button type="button" id="spPlayVideoBtn" class="sp-play-circle" style="width:74px;height:74px;font-size:2.1rem;" aria-label="Putar Video">
                  <i class="bi bi-play-fill ms-1"></i>
                </button>
                <div class="mt-3 fw-bold">{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }} — Official Film</div>
                @if ($invitation->video_caption)
                  <div class="small mt-1" style="color:var(--sp-muted)">{{ $invitation->video_caption }}</div>
                @endif
              </div>
            </div>
            <div class="sp-video-mount" id="spVideoMount"></div>
            <button type="button" id="spCloseVideoBtn" class="sp-video-close d-none">
              <i class="bi bi-x-lg me-1"></i>Tutup
            </button>
          </div>
        </div>
      </section>
    @endif

    <!-- 6. DISKOGRAFI & ALBUM FOTO (GALLERY) -->
    @if ($galleries->count() && $invitation->hasFeature('gallery'))
      <section id="discography" class="sp-section position-relative overflow-hidden">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'gallery', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(18,18,18,0.64) 0%, rgba(18,18,18,0.46) 50%, rgba(18,18,18,0.7) 100%);'])
        <div class="container position-relative z-2">
          <h2 class="sp-section-title" data-reveal>Album &amp; Momen Pre-Wedding</h2>
          <div class="row row-cols-2 row-cols-md-3 g-3 g-md-4">
            @foreach ($galleries as $idx => $g)
              <div class="col" data-reveal data-delay="{{ ($idx % 3) * 60 }}">
                <a href="{{ $g['url'] }}" data-toggle="lightbox" data-caption="{{ $g['caption'] }}" data-gallery="spgallery" class="sp-album-card h-100">
                  <div class="sp-album-art">
                    <img src="{{ $g['url'] }}" alt="{{ $g['caption'] }}" />
                    <span class="sp-album-fab"><i class="bi bi-arrows-fullscreen" style="font-size:0.95rem;"></i></span>
                  </div>
                  <div class="fw-semibold small text-truncate">{{ $g['caption'] }}</div>
                  <div style="font-size:0.74rem; color:var(--sp-muted)">Single · {{ $eventDate->format('Y') }}</div>
                </a>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    @if ($invitation->hasFeature('rsvp'))
    <!-- 7. RSVP & UCAPAN PENDENGAR -->
    <section id="rsvp" class="sp-section position-relative overflow-hidden">
      @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'rsvp', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(18,18,18,0.62) 0%, rgba(18,18,18,0.44) 50%, rgba(18,18,18,0.68) 100%);'])
      <div class="container position-relative z-2">
        <h2 class="sp-section-title" data-reveal>Konfirmasi Kehadiran &amp; Doa</h2>

        <div class="row g-4">
          <div class="col-lg-6" data-reveal>
            <form
              class="sp-card h-100"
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
                  <label for="guest_name" class="form-label small fw-semibold" style="color:var(--sp-muted)">Nama Lengkap</label>
                  <input type="text" class="form-control sp-input" id="guest_name" name="guest_name" value="{{ $guestName }}" maxlength="100" placeholder="Nama Anda" required />
                </div>
                <div class="col-5">
                  <label for="guest_count" class="form-label small fw-semibold" style="color:var(--sp-muted)">Jumlah</label>
                  <input type="number" class="form-control sp-input" id="guest_count" name="guest_count" min="1" max="10" value="1" required />
                </div>
                <div class="col-7">
                  <label for="attendance" class="form-label small fw-semibold" style="color:var(--sp-muted)">Konfirmasi</label>
                  <select name="attendance" id="attendance" class="form-select sp-input" required>
                    <option value="hadir">Hadir</option>
                    <option value="tidak_hadir">Tidak Hadir</option>
                    <option value="ragu">Masih Ragu</option>
                  </select>
                </div>
                <div class="col-12">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <label for="message" class="form-label small fw-semibold mb-0" style="color:var(--sp-muted)">Ucapan &amp; Doa</label>
                    <span id="msgCharCounter" style="font-size:0.74rem; color:var(--sp-dim)">0 / 400</span>
                  </div>
                  <textarea class="form-control sp-input" id="message" name="message" rows="3" maxlength="400" placeholder="Tulis doa terbaik untuk kedua mempelai..."></textarea>
                </div>
                <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1">
                  <span style="font-size:0.74rem; color:var(--sp-dim)">
                    <i class="bi bi-shield-check me-1"></i>Dilindungi anti-spam
                  </span>
                  <button type="submit" class="sp-btn-green">
                    <i class="bi bi-send-fill"></i> Kirim Ucapan
                  </button>
                </div>
              </div>
            </form>
          </div>

          <div class="col-lg-6" data-reveal data-delay="100">
            <div class="sp-card h-100 d-flex flex-column">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom" style="border-color:var(--sp-border)!important">
                <div class="fw-bold small">
                  <i class="bi bi-chat-heart-fill me-1" style="color:var(--sp-green-bright)"></i>
                  Ucapan &amp; Kehadiran (<span id="totalWishesCount">{{ $invitation->rsvps->count() }}</span>)
                </div>
                <div class="d-flex flex-wrap gap-1" style="font-size:0.72rem;">
                  <span class="badge rounded-pill text-bg-success">Hadir: <span id="hadirWishesCount">{{ $hadirTotal }}</span></span>
                  <span class="badge rounded-pill text-bg-secondary">Tidak: <span id="tidakHadirWishesCount">{{ $tidakHadirTotal }}</span></span>
                  <span class="badge rounded-pill text-bg-warning">Ragu: <span id="raguWishesCount">{{ $raguTotal }}</span></span>
                </div>
              </div>

              <div class="sp-wishes-scroll flex-grow-1" id="wishesScrollBox">
                <div id="wishesList" class="d-flex flex-column gap-2">
                  @forelse ($invitation->rsvps as $wish)
                    <div class="sp-wish-card">
                      <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <strong class="small">{{ $wish->guest_name }}</strong>
                        <span class="badge rounded-pill {{ $wish->attendance === 'hadir' ? 'text-bg-success' : ($wish->attendance === 'ragu' ? 'text-bg-warning' : 'text-bg-secondary') }}" style="font-size:0.68rem;">
                          {{ $wish->attendance === 'hadir' ? 'Hadir (' . $wish->guest_count . ')' : ($wish->attendance === 'ragu' ? 'Ragu' : 'Tidak Hadir') }}
                        </span>
                      </div>
                      @if ($wish->message)
                        <p class="small mb-1" style="color:var(--sp-muted)">{{ $wish->message }}</p>
                      @endif
                      @if ($wish->created_at)
                        <div style="font-size:0.7rem; color:var(--sp-dim)">{{ $wish->created_at->diffForHumans() }}</div>
                      @endif
                    </div>
                  @empty
                    <div id="emptyWishState" class="text-center py-5 small" style="color:var(--sp-dim)">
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

    <!-- 8. DUKUNGAN ARTIS (KIRIM HADIAH) -->
    @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
      <section id="gifts" class="sp-section position-relative overflow-hidden">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'gifts', 'scrimStyle' => 'background: linear-gradient(180deg, rgba(18,18,18,0.64) 0%, rgba(18,18,18,0.46) 50%, rgba(18,18,18,0.7) 100%);'])
        <div class="container position-relative z-2">
          <h2 class="sp-section-title" data-reveal>Kirim Tanda Kasih</h2>
          <div class="row g-4 justify-content-center">
            @foreach ($invitation->gifts as $idx => $gift)
              <div class="col-md-4 col-sm-6" data-reveal data-delay="{{ $idx * 70 }}">
                <div class="sp-card text-center h-100 d-flex flex-column align-items-center justify-content-center">
                  <span class="badge rounded-pill mb-3 px-3 py-2" style="background:rgba(29,185,84,.16); color:var(--sp-green-bright); letter-spacing:0.12em;">
                    {{ $gift->bank_name }}
                  </span>
                  @if ($gift->qr_image_path)
                    <img src="{{ Invitation::resolveAsset($gift->qr_image_path) }}" alt="{{ $gift->bank_name }}" class="sp-gift-qr my-2" />
                    <div class="small mt-2" style="color:var(--sp-muted)">{{ $gift->account_holder ?: 'Scan QR untuk mengirim hadiah' }}</div>
                  @else
                    <div class="fs-4 fw-bold mb-1" style="letter-spacing:0.06em;">{{ $gift->account_number }}</div>
                    <div class="small mb-3" style="color:var(--sp-muted)">a.n. {{ $gift->account_holder }}</div>
                    <button type="button" class="sp-btn-green py-2 px-3 copy-account-btn" data-copy="{{ $gift->account_number }}" data-label="{{ $gift->bank_name }}">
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
      'variant' => 'spotify',
      'bgUrls' => $p['closingBgUrls'],
    ])

    <!-- PERSISTENT SPOTIFY BOTTOM NOW-PLAYING PLAYER BAR -->
    <div class="sp-player-bar" aria-label="Pemutar Musik Undangan">
      <div class="sp-player-inner">
        <div class="d-flex align-items-center gap-3 min-w-0">
          <img src="{{ $p['heroUrl'] }}" alt="" class="sp-mini-art" />
          <div class="min-w-0">
            <div class="small fw-bold text-truncate">{{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}</div>
            <div style="font-size:0.72rem; color:var(--sp-muted)" class="text-truncate">Wedding Soundtrack · {{ $eventDate->format('Y') }}</div>
          </div>
        </div>

        <div class="sp-player-center d-flex flex-column align-items-center gap-1">
          <button type="button" id="spMiniPlayBtn" class="sp-mini-play" aria-label="Putar / Jeda">
            <i class="bi bi-play-fill"></i>
          </button>
          <div class="d-flex align-items-center gap-2 w-100">
            <span id="spCurTime" style="font-size:0.68rem; color:var(--sp-muted); min-width:30px; text-align:right;">0:00</span>
            <div class="sp-seek-bar" id="spSeekBar"><div class="sp-seek-fill" id="spSeekFill"></div></div>
            <span id="spDurTime" style="font-size:0.68rem; color:var(--sp-muted); min-width:30px;">3:45</span>
          </div>
        </div>

        <div class="d-flex align-items-center justify-content-end gap-2">
          <button type="button" id="spMobilePlayBtn" class="sp-mini-play d-md-none" aria-label="Putar / Jeda">
            <i class="bi bi-play-fill"></i>
          </button>
          <a href="#rsvp" class="sp-btn-green py-1 px-3 sp-player-right-desktop" style="font-size:0.78rem;">RSVP</a>
        </div>
      </div>
    </div>

    <audio id="song" loop><source src="{{ $p['musicUrl'] }}" type="audio/mp3" /></audio>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bs5-lightbox@1.8.3/dist/index.bundle.min.js"></script>
    <script src="{{ asset('js/invitation-core.js') }}?v={{ filemtime(public_path('js/invitation-core.js')) }}"></script>
    <script>
      (function () {
        const gateEl = document.getElementById('spGate');
        const stageEl = document.getElementById('spVinylStage');
        const glowEl = document.getElementById('spStageGlow');
        const headEl = document.getElementById('spStageHead');
        const discEl = document.getElementById('spVinylDisc');
        const sleeveEl = document.getElementById('spAlbumSleeve');
        const veilEl = document.getElementById('spStageVeil');
        const hintEl = document.getElementById('spStageHint');
        const barEl = document.getElementById('spProgressBar');
        const songEl = document.getElementById('song');
        const bigPlayBtn = document.getElementById('spBigPlayBtn');
        const miniPlayBtn = document.getElementById('spMiniPlayBtn');
        const mobilePlayBtn = document.getElementById('spMobilePlayBtn');
        const seekBar = document.getElementById('spSeekBar');
        const seekFill = document.getElementById('spSeekFill');
        const curTimeEl = document.getElementById('spCurTime');
        const durTimeEl = document.getElementById('spDurTime');
        let appStage = 'gate';
        let wasPlayingBeforeVideo = false;

        function syncPlayIcons(playing) {
          const icon = playing ? '<i class="bi bi-pause-fill"></i>' : '<i class="bi bi-play-fill ms-1"></i>';
          if (bigPlayBtn) bigPlayBtn.innerHTML = icon;
          if (miniPlayBtn) miniPlayBtn.innerHTML = icon;
          if (mobilePlayBtn) mobilePlayBtn.innerHTML = icon;
        }

        const audio = InvCore.createAudio(songEl, syncPlayIcons);
        [bigPlayBtn, miniPlayBtn, mobilePlayBtn].forEach((b) => b && b.addEventListener('click', () => audio.toggle()));

        const fmtTime = (sec) => {
          if (!isFinite(sec) || sec < 0) return '0:00';
          const m = Math.floor(sec / 60);
          const s = Math.floor(sec % 60);
          return `${m}:${String(s).padStart(2, '0')}`;
        };
        songEl.addEventListener('timeupdate', () => {
          const cur = songEl.currentTime || 0;
          const dur = songEl.duration || 0;
          if (curTimeEl) curTimeEl.textContent = fmtTime(cur);
          if (dur > 0) {
            if (durTimeEl) durTimeEl.textContent = fmtTime(dur);
            if (seekFill) seekFill.style.width = `${Math.min(100, (cur / dur) * 100).toFixed(1)}%`;
          }
        });
        if (seekBar) {
          seekBar.addEventListener('click', (e) => {
            if (!songEl.duration) return;
            const rect = seekBar.getBoundingClientRect();
            const ratio = Math.min(1, Math.max(0, (e.clientX - rect.left) / rect.width));
            songEl.currentTime = ratio * songEl.duration;
          });
        }

        // Locked Full-Screen Spinning Vinyl Parallax Stage (0% -> 100%)
        const vinylController = InvCore.createLockedStage({
          el: stageEl,
          render(p, isMobile) {
            const ease = p * (2 - p);
            if (barEl) barEl.style.transform = `scaleX(${p.toFixed(4)})`;
            if (glowEl) {
              glowEl.style.transform = `translate(-50%, -50%) scale(${(1 + ease * 1.1).toFixed(4)})`;
              glowEl.style.opacity = Math.max(0.2, 1 - p * 0.5).toFixed(3);
            }
            if (headEl) {
              headEl.style.transform = `translate3d(0, ${(-p * 95).toFixed(1)}px, 0)`;
              headEl.style.opacity = Math.max(0, 1 - p * 1.9).toFixed(3);
            }
            // Sleeve slides smoothly left & fades as spinning vinyl pulls out & zooms closer!
            const sleeveSlide = isMobile ? 165 : 230;
            if (sleeveEl) {
              sleeveEl.style.transform = `translate3d(${(-p * sleeveSlide).toFixed(1)}px, ${(p * 24).toFixed(1)}px, 0) rotate(${(-p * 11).toFixed(1)}deg) scale(${(1 - p * 0.14).toFixed(4)})`;
              sleeveEl.style.opacity = Math.max(0, 1 - Math.max(0, p - 0.35) * 1.9).toFixed(3);
            }
            const discSlide = isMobile ? 42 : 76;
            if (discEl) {
              discEl.style.transform = `translate3d(${(Math.sin(p * Math.PI) * discSlide).toFixed(1)}px, 0, 0) scale(${(0.94 + ease * (isMobile ? 1.25 : 1.18)).toFixed(4)})`;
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

        window.enterVinylStage = function () {
          if (appStage !== 'gate') return;
          appStage = 'vinyl';
          audio.play();
          gateEl.classList.add('is-opening');
          stageEl.classList.remove('is-completed', 'is-dismissed');
          stageEl.classList.add('is-active');
          vinylController.start();
          setTimeout(() => gateEl.classList.add('is-dismissed'), 780);
        };

        window.autoPlayVinyl = function () {
          vinylController.autoPlay();
        };

        window.replayVinyl = function () {
          appStage = 'vinyl';
          stageEl.classList.remove('is-dismissed', 'is-completed');
          stageEl.classList.add('is-active');
          vinylController.start();
        };

        window.selectTrack = function (row) {
          document.querySelectorAll('.sp-track-row').forEach((r, i) => {
            r.classList.toggle('is-active', r === row);
            const idxEl = r.querySelector('.sp-track-idx');
            if (idxEl) {
              idxEl.innerHTML = r === row ? '<span class="sp-eq"><span></span><span></span><span></span></span>' : String(i + 1);
            }
          });
        };

        window.selectLyric = function (btn) {
          document.querySelectorAll('.sp-lyric-line').forEach((b) => b.classList.remove('is-active'));
          btn.classList.add('is-active');
          const photo = document.getElementById('spLyricPhoto');
          const cap = document.getElementById('spLyricCaption');
          if (photo && btn.dataset.photo) {
            photo.style.opacity = '0.25';
            setTimeout(() => {
              photo.src = btn.dataset.photo;
              if (cap) cap.textContent = btn.dataset.caption || '';
              photo.style.opacity = '1';
            }, 140);
          }
        };

        // Countdown
        const pad = (n) => String(n).padStart(2, '0');
        InvCore.countdown({{ $p['eventTimestampMs'] }}, (c) => {
          document.getElementById('cdDays').textContent = pad(c.days);
          document.getElementById('cdHours').textContent = pad(c.hours);
          document.getElementById('cdMins').textContent = pad(c.minutes);
          document.getElementById('cdSecs').textContent = pad(c.seconds);
        });

        // Video
        InvCore.initVideo({
          frame: document.getElementById('spVideoFrame'),
          playBtn: document.getElementById('spPlayVideoBtn'),
          closeBtn: document.getElementById('spCloseVideoBtn'),
          poster: document.getElementById('spVideoPoster'),
          mount: document.getElementById('spVideoMount'),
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
            card.className = 'sp-wish-card';
            card.innerHTML = `<div class="d-flex align-items-center justify-content-between gap-2 mb-1"><strong class="small"></strong><span class="badge rounded-pill ${cls}" style="font-size:0.68rem;">${InvCore.attendanceLabel(d.attendance, d.guest_count)}</span></div><p class="small mb-1" style="color:var(--sp-muted)"></p><div style="font-size:0.7rem;color:var(--sp-dim)"></div>`;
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
