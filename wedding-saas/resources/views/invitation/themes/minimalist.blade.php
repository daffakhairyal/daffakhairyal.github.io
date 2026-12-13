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
    $vividScrim = 'background: linear-gradient(180deg, rgba(16,16,16,0.54) 0%, rgba(16,16,16,0.34) 50%, rgba(16,16,16,0.62) 100%);';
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
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Cormorant+Garamond:ital,wght@0,500;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="{{ asset('css/theme-minimalist.css') }}?v={{ filemtime(public_path('css/theme-minimalist.css')) }}" />
  </head>
  <body class="theme-minimalist {{ $isDemo ? 'has-demo-bar' : '' }} scroll-locked">

    @if (! $isDemo && ! empty($isOwnerPreview) && $invitation->is_private)
      <div class="owner-preview-pill">
        <i class="bi bi-shield-lock me-1"></i> Mode Privat Aktif (1 Tamu = 1 Perangkat) · Preview Pemilik
      </div>
    @endif

    @if ($isDemo)
      @include('invitation.partials.demo-bar')
    @endif

    <!-- ================= ARCHITECTURAL SWISS GATE ================= -->
    <section id="mnGate" class="mn-gate" aria-label="Buka Undangan Minimalis Modern">
      @include('invitation.partials.bg-fader', ['urls' => $p['heroBgUrls'], 'interval' => 5500, 'filter' => 'grayscale(18%) brightness(0.75)'])
      <div class="mn-gate-scrim" aria-hidden="true"></div>
      <div class="mn-gate-card">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <span class="mn-mono">{{ $invitation->title }}</span>
          <span class="mn-mono">{{ $eventDate->format('d.m.Y') }}</span>
        </div>

        <h1 class="mn-grotesk fw-semibold mb-2" style="font-size:clamp(2.3rem, 7vw, 3.3rem); letter-spacing:-0.03em; line-height:1.02;">
          {{ $invitation->groom_nickname }} <span class="fw-light text-secondary">&amp;</span><br />{{ $invitation->bride_nickname }}
        </h1>
        <div class="mn-mono mt-2">{{ $invitation->event_city ?: 'Indonesia' }}</div>

        <div class="mn-guest-plate">
          <div class="mn-mono mb-1">Kepada Yth.</div>
          <div class="mn-grotesk fs-5 fw-medium">{{ rtrim($p['guestDisplay'], ',') }}</div>
        </div>

        <button type="button" class="mn-btn-ink w-100" onclick="openMinimalistInvite()">
          <span>Buka Undangan</span>
          <i class="bi bi-arrow-right"></i>
        </button>
      </div>
    </section>

    <!-- ================= STICKY SWISS NAV ================= -->
    <header class="mn-nav">
      <div class="container d-flex align-items-center justify-content-between gap-3">
        <a href="#top" class="mn-grotesk text-decoration-none text-dark fw-semibold flex-shrink-0" style="letter-spacing:-0.02em;">
          {{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}
        </a>
        <nav class="mn-nav-links" aria-label="Navigasi Undangan">
          <a class="mn-nav-link" href="#mempelai">01 Mempelai</a>
          <a class="mn-nav-link" href="#acara">02 Acara</a>
          @if ($stories->count() && $invitation->hasFeature('story'))
            <a class="mn-nav-link" href="#kisah">03 Kisah</a>
          @endif
          @if ($galleries->count() && $invitation->hasFeature('gallery'))
            <a class="mn-nav-link" href="#galeri">04 Galeri</a>
          @endif
          @if ($invitation->hasFeature('rsvp'))
            <a class="mn-nav-link" href="#rsvp">05 RSVP</a>
          @endif
          @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
            <a class="mn-nav-link" href="#hadiah">06 Hadiah</a>
          @endif
        </nav>
      </div>
    </header>

    <!-- ================= SWISS GALLERY HERO ================= -->
    <section id="top" class="mn-hero">
      <div class="container">
        <div class="row g-4 align-items-end mb-4" data-reveal>
          <div class="col-lg-8">
            <div class="mn-mono mb-2">{{ $invitation->title }} — {{ $invitation->event_city ?: 'Indonesia' }}</div>
            <h2 class="mn-grotesk fw-semibold mb-0" style="font-size:clamp(2.8rem, 7.5vw, 5.2rem); letter-spacing:-0.035em; line-height:0.98;">
              {{ $invitation->groom_nickname }} <span class="fw-light text-secondary">&amp;</span> {{ $invitation->bride_nickname }}
            </h2>
          </div>
          <div class="col-lg-4 text-lg-end">
            <div class="mn-mono mb-1">{{ $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y') }}</div>
            <div class="mn-countdown">
              <div class="mn-cd-box"><div class="mn-cd-num" data-cd="days">00</div><div class="mn-cd-label">D</div></div>
              <div class="mn-cd-box"><div class="mn-cd-num" data-cd="hours">00</div><div class="mn-cd-label">H</div></div>
              <div class="mn-cd-box"><div class="mn-cd-num" data-cd="minutes">00</div><div class="mn-cd-label">M</div></div>
              <div class="mn-cd-box"><div class="mn-cd-num" data-cd="seconds">00</div><div class="mn-cd-label">S</div></div>
            </div>
          </div>
        </div>
        <div class="mn-hero-frame" data-reveal data-delay="80">
          @include('invitation.partials.bg-fader', ['urls' => $p['heroBgUrls'], 'interval' => 5500])
        </div>
      </div>
    </section>

    <!-- ================= AYAT & ROHANI ================= -->
    @if ($hasSpiritual)
      <section id="spiritual" class="mn-section mn-section-stone {{ count($invitation->customSectionBgUrls('spiritual')) ? 'mn-has-photo-bg has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'spiritual', 'scrimStyle' => $vividScrim])
        <div class="container position-relative z-2" style="max-width:820px;" data-reveal>
          <div class="mn-card text-center">
            @if ($invitation->spiritual_title)
              <div class="mn-mono mb-3" style="font-family:{{ $invitation->spiritual_is_rtl ? "'Amiri', serif" : 'inherit' }}; font-size:{{ $invitation->spiritual_is_rtl ? '1.2rem' : '0.68rem' }};">{{ $invitation->spiritual_title }}</div>
            @endif
            @if ($invitation->spiritual_script)
              <p class="fs-4 my-3" dir="{{ $invitation->spiritual_is_rtl ? 'rtl' : 'ltr' }}" style="font-family:'Amiri', serif; line-height:2.2;">{{ $invitation->spiritual_script }}</p>
            @endif
            @if ($invitation->spiritual_translation)
              <p class="small text-secondary mb-3" style="line-height:1.9;">“{{ $invitation->spiritual_translation }}”</p>
            @endif
            @if ($invitation->spiritual_source)
              <div class="mn-mono">— {{ $invitation->spiritual_source }} —</div>
            @endif
          </div>
        </div>
      </section>
    @endif

    <!-- ================= THE COUPLE & MEMPELAI ================= -->
    <section id="mempelai" class="mn-section {{ count($invitation->customSectionBgUrls('couple')) ? 'mn-has-photo-bg has-photo-bg' : '' }}">
      @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'couple', 'scrimStyle' => $vividScrim])
      <div class="container position-relative z-2">
        @include('invitation.partials.couple-prewed', ['invitation' => $invitation, 'variant' => 'editorial'])

        <div class="row g-4 align-items-end mb-5" data-reveal>
          <div class="col-lg-6">
            <div class="mn-mono mb-2">01 · Walimatul Ursy</div>
            <h2 class="mn-grotesk fw-semibold display-5 mb-0" style="letter-spacing:-0.03em;">Mempelai Berbahagia</h2>
          </div>
          <div class="col-lg-6">
            <p class="small text-secondary mn-lead mb-0">{{ $invitation->opening_quote }}</p>
          </div>
        </div>

        <div class="row g-4">
          <div class="col-md-6" data-reveal>
            <div class="mn-card h-100">
              <div class="row g-4 align-items-center">
                <div class="col-sm-5">
                  <img src="{{ $p['groomPhotoUrl'] }}" alt="{{ $invitation->groom_full_name }}" class="mn-portrait" />
                </div>
                <div class="col-sm-7">
                  <div class="mn-mono mb-1">The Groom</div>
                  <h3 class="mn-grotesk fs-3 fw-semibold mb-1">{{ $invitation->groom_full_name }}</h3>
                  @if ($invitation->groomParentsLine())
                    <div class="small fw-semibold text-secondary mb-2">{{ $invitation->groomParentsLine() }}</div>
                  @endif
                  <p class="small text-secondary mb-0">{{ $invitation->groom_bio }}</p>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-6" data-reveal data-delay="90">
            <div class="mn-card h-100">
              <div class="row g-4 align-items-center">
                <div class="col-sm-5">
                  <img src="{{ $p['bridePhotoUrl'] }}" alt="{{ $invitation->bride_full_name }}" class="mn-portrait" />
                </div>
                <div class="col-sm-7">
                  <div class="mn-mono mb-1">The Bride</div>
                  <h3 class="mn-grotesk fs-3 fw-semibold mb-1">{{ $invitation->bride_full_name }}</h3>
                  @if ($invitation->brideParentsLine())
                    <div class="small fw-semibold text-secondary mb-2">{{ $invitation->brideParentsLine() }}</div>
                  @endif
                  <p class="small text-secondary mb-0">{{ $invitation->bride_bio }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= ACARA, LOKASI & DRESSCODE ================= -->
    <section id="acara" class="mn-section mn-section-stone {{ count($invitation->customSectionBgUrls('info')) ? 'mn-has-photo-bg has-photo-bg' : '' }}">
      @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'info', 'scrimStyle' => $vividScrim])
      <div class="container position-relative z-2">
        <div class="mb-5" data-reveal>
          <div class="mn-mono mb-2">02 · Schedule &amp; Venue</div>
          <h2 class="mn-grotesk fw-semibold display-5 mb-0" style="letter-spacing:-0.03em;">Rangkaian Acara &amp; Lokasi</h2>
        </div>

        <div class="row g-4 mb-4">
          <div class="col-md-6" data-reveal>
            <div class="mn-card h-100">
              <div class="mn-mono mb-2">Session 01</div>
              <h3 class="mn-grotesk fs-3 fw-semibold mb-2">{{ $invitation->akad_title ?: 'Akad Nikah' }}</h3>
              <div class="fw-semibold small">{{ $invitation->akad_date }}</div>
              <div class="mn-mono my-2">{{ $invitation->akad_time }}</div>
              <p class="small text-secondary mb-0">{{ $invitation->akad_note }}</p>
            </div>
          </div>
          <div class="col-md-6" data-reveal data-delay="90">
            <div class="mn-card h-100">
              <div class="mn-mono mb-2">Session 02</div>
              <h3 class="mn-grotesk fs-3 fw-semibold mb-2">{{ $invitation->resepsi_title ?: 'Resepsi' }}</h3>
              <div class="fw-semibold small">{{ $invitation->resepsi_date ?: $invitation->akad_date }}</div>
              <div class="mn-mono my-2">{{ $invitation->resepsi_time }}</div>
              <p class="small text-secondary mb-0">{{ $invitation->resepsi_note }}</p>
            </div>
          </div>
        </div>

        <div class="row g-4">
          @if ($invitation->hasFeature('maps') && ($invitation->maps_embed_url || $invitation->maps_url))
            <div class="col-lg-{{ $hasDresscode ? '6' : '12' }}" data-reveal>
              <div class="mn-card h-100 d-flex flex-column">
                <div class="mn-mono mb-1">Location</div>
                <h4 class="mn-grotesk fs-4 fw-semibold mb-2">Peta Lokasi</h4>
                <p class="small text-secondary mb-3"><i class="bi bi-geo-alt me-1"></i>{{ $invitation->venue_address }}</p>
                @if ($invitation->maps_embed_url)
                  <div class="ratio ratio-16x9 border mb-3">
                    <iframe src="{{ $invitation->maps_embed_url }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta Lokasi"></iframe>
                  </div>
                @endif
                @if ($invitation->maps_url)
                  <div class="mt-auto">
                    <a href="{{ $invitation->maps_url }}" target="_blank" rel="noopener" class="mn-btn-ink">Buka Google Maps</a>
                  </div>
                @endif
              </div>
            </div>
          @endif

          @if ($hasDresscode)
            <div class="col-lg-{{ $invitation->hasFeature('maps') ? '6' : '12' }}" data-reveal data-delay="80">
              <div class="mn-card h-100">
                <div class="mn-mono mb-1">Attire Guide</div>
                <h4 class="mn-grotesk fs-4 fw-semibold mb-2">{{ $invitation->dresscode_title ?: 'Dress Code' }}</h4>
                @if ($invitation->dresscode_note)
                  <p class="small text-secondary mb-3">{{ $invitation->dresscode_note }}</p>
                @endif
                @if ($dressColors->isNotEmpty())
                  <div class="d-flex flex-wrap gap-2 mb-3">
                    @foreach ($dressColors as $color)
                      <span class="mn-swatch"><span class="mn-swatch-dot" style="background:{{ $color['hex'] }}"></span><span>{{ $color['name'] ?? $color['hex'] }}</span></span>
                    @endforeach
                  </div>
                @endif
                @if ($dressPhotos->isNotEmpty())
                  <div class="row g-2">
                    @foreach ($dressPhotos as $ph)
                      <div class="col-4">
                        <a href="{{ Invitation::resolveAsset($ph['path']) }}" data-toggle="lightbox" data-gallery="mn-dresscode" data-caption="{{ $ph['caption'] ?? 'Dresscode' }}" class="d-block border">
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

    <!-- ================= OUR STORY ================= -->
    @if ($stories->count() && $invitation->hasFeature('story'))
      <section id="kisah" class="mn-section">
        <div class="container">
          <div class="mb-5" data-reveal>
            <div class="mn-mono mb-2">03 · Timeline</div>
            <h2 class="mn-grotesk fw-semibold display-5 mb-0" style="letter-spacing:-0.03em;">Kisah Perjalanan</h2>
          </div>
          <div class="row g-4">
            @foreach ($stories as $idx => $st)
              <div class="col-md-6 col-lg-3" data-reveal data-delay="{{ ($idx % 4) * 60 }}">
                <div class="mn-card p-0 h-100">
                  <img src="{{ $st['photo'] }}" alt="{{ $st['title'] }}" class="w-100 border-bottom" style="aspect-ratio:4/3; object-fit:cover;" />
                  <div class="p-3">
                    <div class="mn-mono mb-1">{{ sprintf('%02d', $idx + 1) }} · {{ $st['date'] ?: 'Chapter' }}</div>
                    <h4 class="mn-grotesk fs-5 fw-semibold mb-2">{{ $st['title'] }}</h4>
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
      <section id="video" class="mn-section mn-section-stone">
        <div class="container">
          <div class="mb-4" data-reveal>
            <div class="mn-mono mb-2">Motion Picture</div>
            <h2 class="mn-grotesk fw-semibold display-5 mb-0" style="letter-spacing:-0.03em;">{{ $invitation->video_title ?: 'Our Moments in Motion' }}</h2>
          </div>
          <div class="mn-video-frame" id="mnVideoFrame" data-youtube-id="{{ $invitation->video_youtube_id }}" data-reveal>
            <div class="mn-video-poster" id="mnVideoPoster">
              <img src="{{ $p['videoPosterUrl'] }}" alt="Video" />
              <button type="button" id="mnPlayVideoBtn" class="mn-btn-ink position-relative z-2" style="background:#fff; color:#141414; border-color:#fff;"><i class="bi bi-play-fill"></i> Putar Video</button>
            </div>
            <div class="mn-video-mount" id="mnVideoMount"></div>
            <button type="button" id="mnCloseVideoBtn" class="btn btn-sm btn-dark rounded-0 position-absolute top-0 end-0 m-3 z-3 d-none">Tutup</button>
          </div>
        </div>
      </section>
    @endif

    <!-- ================= GALERI ================= -->
    @if ($galleries->count() && $invitation->hasFeature('gallery'))
      <section id="galeri" class="mn-section {{ count($invitation->customSectionBgUrls('gallery')) ? 'mn-has-photo-bg has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'gallery', 'scrimStyle' => $vividScrim])
        <div class="container position-relative z-2">
          <div class="mb-4" data-reveal>
            <div class="mn-mono mb-2">04 · Archive</div>
            <h2 class="mn-grotesk fw-semibold display-5 mb-0" style="letter-spacing:-0.03em;">Galeri Foto</h2>
          </div>
          <div class="row g-3">
            @foreach ($galleries as $idx => $g)
              <div class="col-6 col-md-4" data-reveal data-delay="{{ ($idx % 3) * 60 }}">
                <a href="{{ $g['url'] }}" data-toggle="lightbox" data-gallery="mn-gallery" data-caption="{{ $g['caption'] }}" class="d-block border bg-white p-1.5">
                  <img src="{{ $g['url'] }}" alt="{{ $g['caption'] }}" class="w-100" style="aspect-ratio:4/3; object-fit:cover;" />
                </a>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= RSVP ================= -->
    @if ($invitation->hasFeature('rsvp'))
      <section id="rsvp" class="mn-section mn-section-stone {{ count($invitation->customSectionBgUrls('rsvp')) ? 'mn-has-photo-bg has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'rsvp', 'scrimStyle' => $vividScrim])
        <div class="container position-relative z-2">
          <div class="mb-4" data-reveal>
            <div class="mn-mono mb-2">05 · Attendance</div>
            <h2 class="mn-grotesk fw-semibold display-5 mb-0" style="letter-spacing:-0.03em;">Konfirmasi Kehadiran &amp; Doa</h2>
          </div>
          <div class="row g-4">
            <div class="col-lg-6" data-reveal>
              <form class="mn-card h-100" id="rsvpForm" method="POST" action="{{ $isDemo ? '#' : route('invitation.rsvp', $invitation->slug) }}" data-is-demo="{{ $isDemo ? '1' : '0' }}">
                @csrf
                <input type="hidden" name="guest_token" value="{{ $guestToken ?? '' }}" />
                <div style="position:absolute;left:-9999px;opacity:0;pointer-events:none;" aria-hidden="true">
                  <input type="text" name="website" tabindex="-1" autocomplete="off" />
                </div>
                <div class="row g-3">
                  <div class="col-12">
                    <label class="form-label mn-mono mb-1">Nama Lengkap</label>
                    <input type="text" class="form-control rounded-0" name="guest_name" value="{{ $guestName }}" maxlength="100" required />
                  </div>
                  <div class="col-5">
                    <label class="form-label mn-mono mb-1">Jumlah</label>
                    <input type="number" class="form-control rounded-0" name="guest_count" min="1" max="10" value="1" required />
                  </div>
                  <div class="col-7">
                    <label class="form-label mn-mono mb-1">Konfirmasi</label>
                    <select name="attendance" class="form-select rounded-0" required>
                      <option value="hadir">Hadir</option>
                      <option value="tidak_hadir">Tidak Hadir</option>
                      <option value="ragu">Masih Ragu</option>
                    </select>
                  </div>
                  <div class="col-12">
                    <div class="d-flex justify-content-between mb-1">
                      <label class="form-label mn-mono mb-0">Ucapan &amp; Doa</label>
                      <span id="msgCharCounter" class="mn-mono">0 / 400</span>
                    </div>
                    <textarea class="form-control rounded-0" name="message" rows="3" maxlength="400" placeholder="Tuliskan doa terbaik Anda..."></textarea>
                  </div>
                  <div class="col-12 text-end">
                    <button type="submit" class="mn-btn-ink">Kirim Konfirmasi</button>
                  </div>
                </div>
              </form>
            </div>
            <div class="col-lg-6" data-reveal data-delay="90">
              <div class="mn-card h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center pb-3 mb-2 border-bottom">
                  <span class="mn-mono">Guestbook (<span id="totalWishesCount">{{ $invitation->rsvps->count() }}</span>)</span>
                  <div class="d-flex gap-1 small">
                    <span class="badge text-bg-dark rounded-0">Hadir: <span id="hadirWishesCount">{{ $hadirTotal }}</span></span>
                    <span class="badge text-bg-secondary rounded-0">Ragu: <span id="raguWishesCount">{{ $raguTotal }}</span></span>
                    <span class="badge text-bg-light border text-dark rounded-0">Tidak: <span id="tidakHadirWishesCount">{{ $tidakHadirTotal }}</span></span>
                  </div>
                </div>
                <div class="mn-wishes-scroll flex-grow-1" id="wishesScrollBox">
                  <div id="wishesList">
                    @forelse ($invitation->rsvps as $rsvp)
                      <div class="mn-wish-item">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                          <strong class="small">{{ $rsvp->guest_name }}</strong>
                          <span class="mn-mono" style="font-size:.62rem;">{{ $rsvp->attendance === 'hadir' ? 'Hadir (' . $rsvp->guest_count . ')' : ($rsvp->attendance === 'ragu' ? 'Ragu' : 'Tidak Hadir') }}</span>
                        </div>
                        @if ($rsvp->message)<p class="small text-secondary mb-0">{{ $rsvp->message }}</p>@endif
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

    <!-- ================= HADIAH ================= -->
    @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
      <section id="hadiah" class="mn-section {{ count($invitation->customSectionBgUrls('gifts')) ? 'mn-has-photo-bg has-photo-bg' : '' }}">
        @include('invitation.partials.section-bg-overlay', ['invitation' => $invitation, 'section' => 'gifts', 'scrimStyle' => $vividScrim])
        <div class="container position-relative z-2">
          <div class="mb-4" data-reveal>
            <div class="mn-mono mb-2">06 · Wedding Gift</div>
            <h2 class="mn-grotesk fw-semibold display-5 mb-0" style="letter-spacing:-0.03em;">Tanda Kasih Digital</h2>
          </div>
          <div class="row g-3">
            @foreach ($invitation->gifts as $gift)
              <div class="col-md-4" data-reveal>
                <div class="mn-card h-100">
                  <div class="mn-mono mb-2">{{ $gift->bank_name }}</div>
                  @if ($gift->account_number)<div class="mn-grotesk fs-3 fw-semibold my-2">{{ $gift->account_number }}</div>@endif
                  <div class="small text-secondary mb-3">{{ $gift->account_holder }}</div>
                  @if ($gift->qr_image_path)
                    <img src="{{ Invitation::resolveAsset($gift->qr_image_path) }}" alt="QR" class="img-fluid border mb-2" style="max-height:170px;" />
                  @endif
                  @if ($gift->account_number)
                    <button type="button" class="mn-btn-ink py-2 px-3 copy-account-btn" data-copy="{{ $gift->account_number }}" data-label="{{ $gift->bank_name }}">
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
      'variant' => 'editorial',
      'bgUrls' => $p['closingBgUrls'],
    ])

    <audio id="bgMusic" loop preload="none"><source src="{{ $p['musicUrl'] }}" type="audio/mpeg" /></audio>
    <button type="button" id="audioToggleBtn" class="mn-audio-fab d-none" aria-label="Putar/Jeda Musik"><i class="bi bi-music-note-beamed" id="audioToggleIcon"></i></button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bs5-lightbox@1.8.3/dist/index.bundle.min.js"></script>
    <script src="{{ asset('js/invitation-core.js') }}?v={{ filemtime(public_path('js/invitation-core.js')) }}"></script>
    <script>
      (function () {
        const audio = InvCore.createAudio(document.getElementById('bgMusic'), (playing) => {
          const icon = document.getElementById('audioToggleIcon');
          if (icon) icon.className = playing ? 'bi bi-pause-fill fs-5' : 'bi bi-music-note-beamed';
        });
        window.openMinimalistInvite = function () {
          document.getElementById('mnGate')?.classList.add('is-hidden');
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
          frame: document.getElementById('mnVideoFrame'),
          poster: document.getElementById('mnVideoPoster'),
          mount: document.getElementById('mnVideoMount'),
          playBtn: document.getElementById('mnPlayVideoBtn'),
          closeBtn: document.getElementById('mnCloseVideoBtn'),
          onPlay: () => audio.pause(),
        });
        InvCore.initRsvp({
          form: document.getElementById('rsvpForm'),
          counterEl: document.getElementById('msgCharCounter'),
          listEl: document.getElementById('wishesList'),
          scrollBox: document.getElementById('wishesScrollBox'),
          renderCard(d) {
            const div = document.createElement('div');
            div.className = 'mn-wish-item';
            div.innerHTML = '<div class="d-flex justify-content-between align-items-center mb-1"><strong class="small"></strong><span class="mn-mono" style="font-size:.62rem;"></span></div><p class="small text-secondary mb-0"></p>';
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
