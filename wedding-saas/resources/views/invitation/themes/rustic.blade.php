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
    $vividScrim = 'background: linear-gradient(180deg, rgba(35,25,20,0.54) 0%, rgba(35,25,20,0.34) 50%, rgba(35,25,20,0.62) 100%);';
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
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sacramento&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="{{ asset('css/theme-rustic.css') }}?v={{ filemtime(public_path('css/theme-rustic.css')) }}" />
  </head>
  <body class="theme-rustic {{ $isDemo ? 'has-demo-bar' : '' }} scroll-locked">

    @if (! $isDemo && ! empty($isOwnerPreview) && $invitation->is_private)
      <div class="owner-preview-pill">
        <i class="bi bi-shield-lock me-1"></i> Mode Privat Aktif (1 Tamu = 1 Perangkat) · Preview Pemilik
      </div>
    @endif

    @if ($isDemo)
      @include('invitation.partials.demo-bar')
    @endif

    <!-- ================= RUSTIC BOHO COVER GATE ================= -->
    <section id="ruGate" class="ru-gate" aria-label="Buka Undangan Rustic Boho">
      @include('invitation.partials.bg-fader', ['urls' => $p['heroBgUrls'], 'interval' => 5500])
      <div class="ru-gate-scrim" aria-hidden="true"></div>
      <div class="ru-gate-card">
        <div class="ru-kicker mb-2" style="color:#f4dec8;">{{ $invitation->title }}</div>
        <h1 class="ru-serif fst-italic mb-2" style="font-size:clamp(2.5rem, 7vw, 3.8rem); color:#fbf7f2; line-height:1.05;">
          {{ $invitation->groom_nickname }} <span class="ru-script" style="color:#e6b89c;">&amp;</span> {{ $invitation->bride_nickname }}
        </h1>
        <div class="small text-uppercase" style="letter-spacing:.22em; color:rgba(244,222,200,.85); font-size:.7rem;">
          {{ $eventDate->format('d · m · Y') }} · {{ $invitation->event_city ?: 'Indonesia' }}
        </div>

        <div class="ru-guest-plate">
          <div class="ru-kicker mb-1" style="font-size:.6rem; color:#f4dec8;">Kepada Yth.</div>
          <div class="ru-serif fs-4 fw-semibold" style="color:#fbf7f2;">{{ rtrim($p['guestDisplay'], ',') }}</div>
        </div>

        <button type="button" class="ru-btn-clay" onclick="openRusticInvite()">
          <i class="bi bi-flower1"></i>
          <span>Buka Undangan</span>
        </button>
      </div>
    </section>

    <!-- ================= STICKY NAV ================= -->
    <header class="ru-nav">
      <div class="container d-flex align-items-center justify-content-between gap-3">
        <a href="#top" class="ru-serif fst-italic text-decoration-none fs-4 fw-semibold flex-shrink-0" style="color:var(--ru-bark);">
          {{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}
        </a>
        <nav class="ru-nav-links" aria-label="Navigasi Undangan">
          <a class="ru-nav-link" href="#mempelai">Mempelai</a>
          <a class="ru-nav-link" href="#acara">Acara</a>
          @if ($stories->count() && $invitation->hasFeature('story'))
            <a class="ru-nav-link" href="#kisah">Kisah</a>
          @endif
          @if ($galleries->count() && $invitation->hasFeature('gallery'))
            <a class="ru-nav-link" href="#galeri">Galeri</a>
          @endif
          @if ($invitation->hasFeature('rsvp'))
            <a class="ru-nav-link" href="#rsvp">RSVP</a>
          @endif
          @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
            <a class="ru-nav-link" href="#hadiah">Hadiah</a>
          @endif
        </nav>
      </div>
    </header>

    <!-- ================= HERO BANNER ================= -->
    <section id="top" class="ru-hero text-center">
      @include('invitation.partials.bg-fader', ['urls' => $p['heroBgUrls'], 'interval' => 5500, 'filter' => 'brightness(0.46) sepia(0.12)'])
      <div class="container position-relative z-2" data-reveal>
        <div class="ru-kicker mb-2" style="color:#f4dec8;">Rustic · Bohemian Celebration</div>
        <h2 class="ru-serif fst-italic mb-2" style="font-size:clamp(2.8rem, 7.5vw, 4.9rem); color:#fbf7f2; line-height:1.04;">
          {{ $invitation->groom_nickname }} <span class="ru-script" style="color:#e6b89c;">&amp;</span> {{ $invitation->bride_nickname }}
        </h2>
        <div class="small text-uppercase" style="letter-spacing:.22em; color:rgba(251,247,242,.85);">
          {{ $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y') }} · {{ $invitation->event_city ?: 'Indonesia' }}
        </div>
        <div class="ru-countdown">
          <div class="ru-cd-box"><div class="ru-cd-num" data-cd="days">00</div><div class="ru-cd-label">Hari</div></div>
          <div class="ru-cd-box"><div class="ru-cd-num" data-cd="hours">00</div><div class="ru-cd-label">Jam</div></div>
          <div class="ru-cd-box"><div class="ru-cd-num" data-cd="minutes">00</div><div class="ru-cd-label">Menit</div></div>
          <div class="ru-cd-box"><div class="ru-cd-num" data-cd="seconds">00</div><div class="ru-cd-label">Detik</div></div>
        </div>
      </div>
    </section>

    <!-- ================= AYAT & ROHANI ================= -->
    @if ($hasSpiritual)
      <section id="spiritual" class="ru-section ru-section-sand text-center {{ count($invitation->customSectionBgUrls('spiritual')) ? 'ru-has-photo-bg has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'spiritual', 'scrimStyle' => $vividScrim])
        <div class="container position-relative z-2" style="max-width:820px;" data-reveal>
          <div class="ru-card text-center">
            @if ($invitation->spiritual_title)
              <div class="fs-5 mb-2" style="color:var(--ru-clay); font-family:'Amiri', serif;">{{ $invitation->spiritual_title }}</div>
            @endif
            @if ($invitation->spiritual_script)
              <p class="fs-4 my-3" dir="{{ $invitation->spiritual_is_rtl ? 'rtl' : 'ltr' }}" style="font-family:'Amiri', serif; line-height:2.2;">{{ $invitation->spiritual_script }}</p>
            @endif
            @if ($invitation->spiritual_translation)
              <p class="ru-serif fst-italic fs-5 text-secondary mb-2">“{{ $invitation->spiritual_translation }}”</p>
            @endif
            @if ($invitation->spiritual_source)
              <div class="ru-kicker">— {{ $invitation->spiritual_source }} —</div>
            @endif
          </div>
        </div>
      </section>
    @endif

    <!-- ================= THE COUPLE & MEMPELAI ================= -->
    <section id="mempelai" class="ru-section {{ count($invitation->customSectionBgUrls('couple')) ? 'ru-has-photo-bg has-photo-bg' : '' }}">
      @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'couple', 'scrimStyle' => $vividScrim])
      <div class="container position-relative z-2">
        @include('invitation.partials.couple-prewed', ['invitation' => $invitation, 'variant' => 'classic'])

        <div class="text-center mx-auto mb-5" style="max-width:700px;" data-reveal>
          <div class="ru-kicker mb-2">Walimatul Ursy</div>
          <h2 class="ru-serif fst-italic display-5 mb-3">Mempelai Berbahagia</h2>
          <p class="small text-secondary ru-lead mb-0">{{ $invitation->opening_quote }}</p>
        </div>

        <div class="row g-4 justify-content-center">
          <div class="col-md-5" data-reveal>
            <div class="ru-card text-center h-100">
              <img src="{{ $p['groomPhotoUrl'] }}" alt="{{ $invitation->groom_full_name }}" class="ru-portrait mb-3" />
              <div class="ru-kicker mb-1">Mempelai Pria</div>
              <h3 class="ru-serif fs-2 mb-1">{{ $invitation->groom_full_name }}</h3>
              @if ($invitation->groomParentsLine())
                <div class="small fw-semibold mb-2" style="color:var(--ru-muted);">{{ $invitation->groomParentsLine() }}</div>
              @endif
              <p class="small text-secondary mb-0">{{ $invitation->groom_bio }}</p>
            </div>
          </div>
          <div class="col-md-5" data-reveal data-delay="90">
            <div class="ru-card text-center h-100">
              <img src="{{ $p['bridePhotoUrl'] }}" alt="{{ $invitation->bride_full_name }}" class="ru-portrait mb-3" />
              <div class="ru-kicker mb-1">Mempelai Wanita</div>
              <h3 class="ru-serif fs-2 mb-1">{{ $invitation->bride_full_name }}</h3>
              @if ($invitation->brideParentsLine())
                <div class="small fw-semibold mb-2" style="color:var(--ru-muted);">{{ $invitation->brideParentsLine() }}</div>
              @endif
              <p class="small text-secondary mb-0">{{ $invitation->bride_bio }}</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= ACARA, LOKASI & DRESSCODE ================= -->
    <section id="acara" class="ru-section ru-section-sand {{ count($invitation->customSectionBgUrls('info')) ? 'ru-has-photo-bg has-photo-bg' : '' }}">
      @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'info', 'scrimStyle' => $vividScrim])
      <div class="container position-relative z-2">
        <div class="text-center mb-5" data-reveal>
          <div class="ru-kicker mb-2">Save The Date</div>
          <h2 class="ru-serif fst-italic display-5">Rangkaian Acara &amp; Lokasi</h2>
        </div>

        <div class="row g-4 justify-content-center mb-4">
          <div class="col-md-5" data-reveal>
            <div class="ru-card text-center h-100">
              <div class="ru-kicker mb-2">01 · Sakral</div>
              <h3 class="ru-serif fs-2 mb-2">{{ $invitation->akad_title ?: 'Akad Nikah' }}</h3>
              <div class="fw-semibold small">{{ $invitation->akad_date }}</div>
              <div class="small fw-bold mb-3" style="color:var(--ru-clay);">{{ $invitation->akad_time }}</div>
              <p class="small text-secondary mb-0">{{ $invitation->akad_note }}</p>
            </div>
          </div>
          <div class="col-md-5" data-reveal data-delay="90">
            <div class="ru-card text-center h-100">
              <div class="ru-kicker mb-2">02 · Perayaan</div>
              <h3 class="ru-serif fs-2 mb-2">{{ $invitation->resepsi_title ?: 'Resepsi' }}</h3>
              <div class="fw-semibold small">{{ $invitation->resepsi_date ?: $invitation->akad_date }}</div>
              <div class="small fw-bold mb-3" style="color:var(--ru-clay);">{{ $invitation->resepsi_time }}</div>
              <p class="small text-secondary mb-0">{{ $invitation->resepsi_note }}</p>
            </div>
          </div>
        </div>

        <div class="row g-4 justify-content-center">
          @if ($invitation->hasFeature('maps') && ($invitation->maps_embed_url || $invitation->maps_url))
            <div class="col-lg-{{ $hasDresscode ? '6' : '10' }}" data-reveal>
              <div class="ru-card h-100 d-flex flex-column">
                <div class="ru-kicker mb-1">Venue</div>
                <h4 class="ru-serif fs-3 mb-2">Lokasi Pernikahan</h4>
                <p class="small text-secondary mb-3"><i class="bi bi-geo-alt me-1"></i>{{ $invitation->venue_address }}</p>
                @if ($invitation->maps_embed_url)
                  <div class="ratio ratio-16x9 rounded-4 overflow-hidden border mb-3">
                    <iframe src="{{ $invitation->maps_embed_url }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta Lokasi"></iframe>
                  </div>
                @endif
                @if ($invitation->maps_url)
                  <div class="mt-auto">
                    <a href="{{ $invitation->maps_url }}" target="_blank" rel="noopener" class="ru-btn-clay">Buka Google Maps</a>
                  </div>
                @endif
              </div>
            </div>
          @endif

          @if ($hasDresscode)
            <div class="col-lg-{{ $invitation->hasFeature('maps') ? '6' : '10' }}" data-reveal data-delay="80">
              <div class="ru-card h-100">
                <div class="ru-kicker mb-1">Boho Wardrobe</div>
                <h4 class="ru-serif fs-3 mb-2">{{ $invitation->dresscode_title ?: 'Dress Code' }}</h4>
                @if ($invitation->dresscode_note)
                  <p class="small text-secondary mb-3">{{ $invitation->dresscode_note }}</p>
                @endif
                @if ($dressColors->isNotEmpty())
                  <div class="d-flex flex-wrap gap-2 mb-3">
                    @foreach ($dressColors as $color)
                      <span class="ru-swatch"><span class="ru-swatch-dot" style="background:{{ $color['hex'] }}"></span><span>{{ $color['name'] ?? $color['hex'] }}</span></span>
                    @endforeach
                  </div>
                @endif
                @if ($dressPhotos->isNotEmpty())
                  <div class="row g-2">
                    @foreach ($dressPhotos as $ph)
                      <div class="col-4">
                        <a href="{{ Invitation::resolveAsset($ph['path']) }}" data-toggle="lightbox" data-gallery="ru-dresscode" data-caption="{{ $ph['caption'] ?? 'Dresscode' }}" class="d-block">
                          <img src="{{ Invitation::resolveAsset($ph['path']) }}" alt="{{ $ph['caption'] ?? 'Dresscode' }}" class="w-100 rounded-3" style="aspect-ratio:3/4; object-fit:cover;" />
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

    <!-- ================= OUR STORY ================= -->
    @if ($stories->count() && $invitation->hasFeature('story'))
      <section id="kisah" class="ru-section">
        <div class="container">
          <div class="text-center mb-5" data-reveal>
            <div class="ru-kicker mb-2">Our Journey</div>
            <h2 class="ru-serif fst-italic display-5">Kisah Cinta Kami</h2>
          </div>
          <div class="row g-4">
            @foreach ($stories as $idx => $st)
              <div class="col-md-6 col-lg-3" data-reveal data-delay="{{ ($idx % 4) * 60 }}">
                <div class="ru-card p-0 overflow-hidden h-100">
                  <img src="{{ $st['photo'] }}" alt="{{ $st['title'] }}" class="w-100" style="aspect-ratio:4/3; object-fit:cover;" />
                  <div class="p-3">
                    <div class="ru-kicker mb-1">{{ $st['date'] ?: 'Chapter ' . ($idx + 1) }}</div>
                    <h4 class="ru-serif fs-4 mb-2">{{ $st['title'] }}</h4>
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
      <section id="video" class="ru-section ru-section-sand">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="ru-kicker mb-2">Pre-Wedding Film</div>
            <h2 class="ru-serif fst-italic display-5">{{ $invitation->video_title ?: 'Our Moments in Motion' }}</h2>
          </div>
          <div class="ru-video-frame mx-auto" style="max-width:880px;" id="ruVideoFrame" data-youtube-id="{{ $invitation->video_youtube_id }}" data-reveal>
            <div class="ru-video-poster" id="ruVideoPoster">
              <img src="{{ $p['videoPosterUrl'] }}" alt="Video" />
              <button type="button" id="ruPlayVideoBtn" class="ru-btn-clay position-relative z-2"><i class="bi bi-play-fill"></i> Putar Film</button>
            </div>
            <div class="ru-video-mount" id="ruVideoMount"></div>
            <button type="button" id="ruCloseVideoBtn" class="btn btn-sm btn-dark position-absolute top-0 end-0 m-3 z-3 d-none">Tutup</button>
          </div>
        </div>
      </section>
    @endif

    <!-- ================= GALERI ================= -->
    @if ($galleries->count() && $invitation->hasFeature('gallery'))
      <section id="galeri" class="ru-section {{ count($invitation->customSectionBgUrls('gallery')) ? 'ru-has-photo-bg has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'gallery', 'scrimStyle' => $vividScrim])
        <div class="container position-relative z-2">
          <div class="text-center mb-4" data-reveal>
            <div class="ru-kicker mb-2">Moments</div>
            <h2 class="ru-serif fst-italic display-5">Galeri Foto</h2>
          </div>
          <div class="row g-3">
            @foreach ($galleries as $idx => $g)
              <div class="col-6 col-md-4" data-reveal data-delay="{{ ($idx % 3) * 60 }}">
                <a href="{{ $g['url'] }}" data-toggle="lightbox" data-gallery="ru-gallery" data-caption="{{ $g['caption'] }}" class="d-block rounded-4 overflow-hidden border bg-white p-1.5">
                  <img src="{{ $g['url'] }}" alt="{{ $g['caption'] }}" class="w-100 rounded-3" style="aspect-ratio:4/3; object-fit:cover;" />
                </a>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= RSVP ================= -->
    @if ($invitation->hasFeature('rsvp'))
      <section id="rsvp" class="ru-section ru-section-sand {{ count($invitation->customSectionBgUrls('rsvp')) ? 'ru-has-photo-bg has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'rsvp', 'scrimStyle' => $vividScrim])
        <div class="container position-relative z-2">
          <div class="text-center mb-4" data-reveal>
            <div class="ru-kicker mb-2">RSVP &amp; Guestbook</div>
            <h2 class="ru-serif fst-italic display-5">Konfirmasi Kehadiran &amp; Doa</h2>
          </div>
          <div class="row g-4">
            <div class="col-lg-6" data-reveal>
              <form class="ru-card h-100" id="rsvpForm" method="POST" action="{{ $isDemo ? '#' : route('invitation.rsvp', $invitation->slug) }}" data-is-demo="{{ $isDemo ? '1' : '0' }}">
                @csrf
                <input type="hidden" name="guest_token" value="{{ $guestToken ?? '' }}" />
                <div style="position:absolute;left:-9999px;opacity:0;pointer-events:none;" aria-hidden="true">
                  <input type="text" name="website" tabindex="-1" autocomplete="off" />
                </div>
                <div class="row g-3">
                  <div class="col-12">
                    <label class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" class="form-control" name="guest_name" value="{{ $guestName }}" maxlength="100" required />
                  </div>
                  <div class="col-5">
                    <label class="form-label small fw-semibold">Jumlah</label>
                    <input type="number" class="form-control" name="guest_count" min="1" max="10" value="1" required />
                  </div>
                  <div class="col-7">
                    <label class="form-label small fw-semibold">Kehadiran</label>
                    <select name="attendance" class="form-select" required>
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
                    <textarea class="form-control" name="message" rows="3" maxlength="400" placeholder="Tuliskan doa terbaik Anda..."></textarea>
                  </div>
                  <div class="col-12 text-end">
                    <button type="submit" class="ru-btn-clay">Kirim Ucapan</button>
                  </div>
                </div>
              </form>
            </div>
            <div class="col-lg-6" data-reveal data-delay="90">
              <div class="ru-card h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center pb-3 mb-2 border-bottom">
                  <strong class="small text-uppercase">Buku Tamu (<span id="totalWishesCount">{{ $invitation->rsvps->count() }}</span>)</strong>
                  <div class="d-flex gap-1 small">
                    <span class="badge text-bg-success">Hadir: <span id="hadirWishesCount">{{ $hadirTotal }}</span></span>
                    <span class="badge text-bg-warning">Ragu: <span id="raguWishesCount">{{ $raguTotal }}</span></span>
                    <span class="badge text-bg-secondary">Tidak: <span id="tidakHadirWishesCount">{{ $tidakHadirTotal }}</span></span>
                  </div>
                </div>
                <div class="ru-wishes-scroll flex-grow-1" id="wishesScrollBox">
                  <div id="wishesList">
                    @forelse ($invitation->rsvps as $rsvp)
                      <div class="ru-wish-item">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                          <strong class="small">{{ $rsvp->guest_name }}</strong>
                          <span class="badge rounded-pill text-bg-light border text-dark" style="font-size:.68rem;">{{ $rsvp->attendance === 'hadir' ? 'Hadir (' . $rsvp->guest_count . ')' : ($rsvp->attendance === 'ragu' ? 'Ragu' : 'Tidak Hadir') }}</span>
                        </div>
                        @if ($rsvp->message)<p class="small text-secondary mb-0">{{ $rsvp->message }}</p>@endif
                      </div>
                    @empty
                      <div id="emptyWishState" class="text-center text-secondary py-4 small">Jadilah yang pertama mengirimkan doa.</div>
                    @endforelse
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    @endif

    <!-- ================= HADIAH ================= -->
    @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
      <section id="hadiah" class="ru-section {{ count($invitation->customSectionBgUrls('gifts')) ? 'ru-has-photo-bg has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'gifts', 'scrimStyle' => $vividScrim])
        <div class="container position-relative z-2">
          <div class="text-center mb-4" data-reveal>
            <div class="ru-kicker mb-2">Wedding Gift</div>
            <h2 class="ru-serif fst-italic display-5">Tanda Kasih Digital</h2>
          </div>
          <div class="row g-3 justify-content-center">
            @foreach ($invitation->gifts as $gift)
              <div class="col-md-4" data-reveal>
                <div class="ru-card text-center h-100">
                  <div class="ru-kicker mb-2">{{ $gift->bank_name }}</div>
                  @if ($gift->account_number)<div class="ru-serif fs-3 fw-semibold my-2">{{ $gift->account_number }}</div>@endif
                  <div class="small text-secondary mb-3">{{ $gift->account_holder }}</div>
                  @if ($gift->qr_image_path)
                    <img src="{{ Invitation::resolveAsset($gift->qr_image_path) }}" alt="QR" class="img-fluid rounded-3 border mb-2" style="max-height:170px;" />
                  @endif
                  @if ($gift->account_number)
                    <button type="button" class="ru-btn-clay py-2 px-3 copy-account-btn" data-copy="{{ $gift->account_number }}" data-label="{{ $gift->bank_name }}">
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

    @include('invitation.partials.wedding-closing', [
      'invitation' => $invitation,
      'variant' => 'classic',
      'bgUrls' => $p['closingBgUrls'],
    ])

    <audio id="bgMusic" loop preload="none"><source src="{{ $p['musicUrl'] }}" type="audio/mpeg" /></audio>
    <button type="button" id="audioToggleBtn" class="ru-audio-fab d-none" aria-label="Putar/Jeda Musik"><i class="bi bi-music-note-beamed" id="audioToggleIcon"></i></button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bs5-lightbox@1.8.3/dist/index.bundle.min.js"></script>
    <script src="{{ asset('js/invitation-core.js') }}?v={{ filemtime(public_path('js/invitation-core.js')) }}"></script>
    <script>
      (function () {
        const audio = InvCore.createAudio(document.getElementById('bgMusic'), (playing) => {
          const icon = document.getElementById('audioToggleIcon');
          if (icon) icon.className = playing ? 'bi bi-pause-fill fs-5' : 'bi bi-music-note-beamed';
        });
        window.openRusticInvite = function () {
          document.getElementById('ruGate')?.classList.add('is-hidden');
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
          frame: document.getElementById('ruVideoFrame'),
          poster: document.getElementById('ruVideoPoster'),
          mount: document.getElementById('ruVideoMount'),
          playBtn: document.getElementById('ruPlayVideoBtn'),
          closeBtn: document.getElementById('ruCloseVideoBtn'),
          onPlay: () => audio.pause(),
        });
        InvCore.initRsvp({
          form: document.getElementById('rsvpForm'),
          counterEl: document.getElementById('msgCharCounter'),
          listEl: document.getElementById('wishesList'),
          scrollBox: document.getElementById('wishesScrollBox'),
          renderCard(d) {
            const div = document.createElement('div');
            div.className = 'ru-wish-item';
            div.innerHTML = '<div class="d-flex justify-content-between align-items-center mb-1"><strong class="small"></strong><span class="badge rounded-pill text-bg-light border text-dark" style="font-size:.68rem;"></span></div><p class="small text-secondary mb-0"></p>';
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
