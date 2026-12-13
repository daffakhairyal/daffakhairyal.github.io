@php
    use App\Models\Invitation;
    use App\Support\InvitationPresenter;

    $p = InvitationPresenter::data($invitation, $guestSalutation ?? null, $guestName ?? null, $withPartner ?? true);
    $eventDate = $p['eventDate'];
    $stories = $p['stories'];
    $galleries = $p['galleries'];
    $agenda = collect($invitation->event_agenda ?? [])->filter(fn ($row) => ! empty($row['title']) || ! empty($row['time']))->values();
    $dressColors = collect($invitation->dresscode_colors ?? [])->filter(fn ($c) => ! empty($c['hex']))->values();
    $dressPhotos = collect($invitation->dresscode_photos ?? [])->filter(fn ($ph) => ! empty($ph['path']))->values();
    $hasDresscode = (bool) ($invitation->dresscode_enabled ?? false) && ($dressColors->isNotEmpty() || $dressPhotos->isNotEmpty() || filled($invitation->dresscode_title) || filled($invitation->dresscode_note));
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
    <title>{{ $invitation->title }} — {{ $invitation->host_name ?: config('app.name', 'Qavya') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/qavya-mark.svg') }}" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="{{ asset('css/theme-gatsby.css') }}?v={{ filemtime(public_path('css/theme-gatsby.css')) }}" />
    <style>:root { --gb-hero-bg: url('{{ $p['heroUrl'] }}'); }</style>
  </head>
  <body class="theme-gatsby {{ $isDemo ? 'has-demo-bar' : '' }} scroll-locked">

    @if (! $isDemo && ! empty($isOwnerPreview) && $invitation->is_private)
      <div class="owner-preview-pill">
        <i class="bi bi-shield-lock me-1"></i> Mode Privat Aktif (1 Tamu = 1 Perangkat) · Preview Pemilik
      </div>
    @endif

    @if ($isDemo)
      @include('invitation.partials.demo-bar')
    @endif

    <!-- ================= ART DECO COVER GATE ================= -->
    <section id="gbGate" class="gb-gate" aria-label="Buka Undangan Gatsby Gala">
      <div class="gb-frame">
        <div class="gb-kicker mb-2">A Night of Champagne &amp; Gold</div>
        <h1 class="gb-deco fw-bold mb-2" style="font-size:clamp(1.75rem,4.5vw,2.55rem); color:var(--gb-gold); line-height:1.18;">
          {{ $invitation->title }}
        </h1>
        @if ($invitation->host_name)
          <div class="small mb-3" style="color:var(--gb-muted);">Hosted by <strong class="text-white">{{ $invitation->host_name }}</strong></div>
        @endif

        <div class="py-3 my-3 border-top border-bottom" style="border-color:var(--gb-gold-dim)!important;">
          <div class="text-uppercase" style="font-size:.66rem; letter-spacing:.22em; color:var(--gb-muted);">Exclusive Invite For</div>
          <div class="fs-5 gb-deco text-white mt-1">{{ $p['guestDisplay'] }}</div>
          <div class="small mt-1" style="color:var(--gb-gold);">{{ $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y') }}</div>
        </div>

        <button type="button" class="gb-btn-gold w-100" onclick="openGatsbyGala()">
          <i class="bi bi-gem"></i>
          <span>Enter The Gala</span>
        </button>
      </div>
    </section>

    <!-- ================= STICKY ART DECO NAV ================= -->
    <header class="gb-nav">
      <div class="container d-flex align-items-center justify-content-between gap-3">
        <a href="#top" class="gb-deco text-decoration-none fw-bold small flex-shrink-0" style="color:var(--gb-gold); letter-spacing:.12em;">
          ✦ {{ Str::limit($invitation->host_name ?: $invitation->title, 24) }}
        </a>
        <nav class="gb-nav-links">
          <a class="gb-nav-link" href="#host">Host</a>
          <a class="gb-nav-link" href="#rundown">Gala Flow</a>
          <a class="gb-nav-link" href="#venue">Venue &amp; Dresscode</a>
          @if ($galleries->count() && $invitation->hasFeature('gallery'))
            <a class="gb-nav-link" href="#galeri">Gallery</a>
          @endif
          @if ($invitation->hasFeature('rsvp'))
            <a class="gb-nav-link" href="#rsvp">RSVP</a>
          @endif
          @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
            <a class="gb-nav-link" href="#gift">Wishlist</a>
          @endif
        </nav>
      </div>
    </header>

    <!-- ================= HERO ================= -->
    <section id="top" class="gb-hero">
      @include('invitation.partials.bg-fader', ['urls' => $p['heroBgUrls'], 'interval' => 5500, 'filter' => 'opacity(0.38)'])
      <div class="gb-hero-scrim"></div>
      <div class="container position-relative z-2 text-center">
        <div class="gb-kicker mb-3">{{ $invitation->host_role ?: 'The Golden Gala Night' }}</div>
        <h1 class="gb-deco fw-bold mx-auto" style="font-size:clamp(2.2rem,5.8vw,4.3rem); color:var(--gb-gold); max-width:880px; line-height:1.1;">
          {{ $invitation->title }}
        </h1>
        @if ($invitation->event_subtitle)
          <p class="lead mt-3 mx-auto" style="color:var(--gb-muted); max-width:650px;">{{ $invitation->event_subtitle }}</p>
        @endif
        <div class="d-flex flex-wrap justify-content-center gap-3 small mt-3" style="color:var(--gb-cream);">
          <span><i class="bi bi-calendar-event me-1" style="color:var(--gb-gold);"></i>{{ $invitation->akad_date }}</span>
          <span><i class="bi bi-clock me-1" style="color:var(--gb-gold);"></i>{{ $invitation->akad_time }}</span>
          <span><i class="bi bi-geo-alt me-1" style="color:var(--gb-gold);"></i>{{ $invitation->event_city }}</span>
        </div>

        <div class="gb-countdown">
          <div class="gb-cd-box"><div class="gb-cd-num" data-cd="days">00</div><div class="gb-cd-label">Hari</div></div>
          <div class="gb-cd-box"><div class="gb-cd-num" data-cd="hours">00</div><div class="gb-cd-label">Jam</div></div>
          <div class="gb-cd-box"><div class="gb-cd-num" data-cd="minutes">00</div><div class="gb-cd-label">Menit</div></div>
          <div class="gb-cd-box"><div class="gb-cd-num" data-cd="seconds">00</div><div class="gb-cd-label">Detik</div></div>
        </div>
      </div>
    </section>

    <!-- ================= HOST SPOTLIGHT ================= -->
    <section id="host" class="gb-section">
      <div class="container">
        <div class="gb-card mx-auto" style="max-width:900px;" data-reveal>
          <div class="row g-4 align-items-center">
            <div class="col-md-4 text-center">
              <img src="{{ $p['groomPhotoUrl'] }}" alt="{{ $invitation->host_name }}" class="w-100 border" style="max-width:230px; aspect-ratio:1/1; object-fit:cover; border-color:var(--gb-gold)!important; padding:6px;" />
            </div>
            <div class="col-md-8">
              <div class="gb-kicker mb-2">Celebrant &amp; Host</div>
              <h2 class="gb-deco fs-1 mb-1" style="color:var(--gb-gold);">{{ $invitation->host_name }}</h2>
              @if ($invitation->host_role)
                <div class="small mb-3" style="color:var(--gb-cream);">{{ $invitation->host_role }}</div>
              @endif
              <p class="mb-0 lh-lg" style="color:var(--gb-muted);">{{ $invitation->opening_quote }}</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= GALA RUNDOWN ================= -->
    <section id="rundown" class="gb-section pt-0">
      <div class="container">
        <div class="text-center mb-4" data-reveal>
          <div class="gb-kicker mb-1">Evening Programme</div>
          <h2 class="gb-deco fs-1" style="color:var(--gb-gold);">Gala Schedule &amp; Lineup</h2>
          <div class="gb-divider"></div>
        </div>

        <div class="row g-4 mb-4">
          <div class="col-md-6" data-reveal>
            <div class="gb-card h-100 text-center">
              <div class="gb-kicker mb-2">Act I</div>
              <h3 class="gb-deco fs-3 text-white mb-2">{{ $invitation->akad_title ?: 'Red Carpet & Opening' }}</h3>
              <div class="small mb-2" style="color:var(--gb-gold);">{{ $invitation->akad_date }} · {{ $invitation->akad_time }}</div>
              <p class="small mb-0" style="color:var(--gb-muted);">{{ $invitation->akad_note }}</p>
            </div>
          </div>
          <div class="col-md-6" data-reveal data-delay="90">
            <div class="gb-card h-100 text-center">
              <div class="gb-kicker mb-2">Act II</div>
              <h3 class="gb-deco fs-3 text-white mb-2">{{ $invitation->resepsi_title ?: 'Gala Dinner & After-Party' }}</h3>
              <div class="small mb-2" style="color:var(--gb-gold);">{{ $invitation->resepsi_date ?: $invitation->akad_date }} · {{ $invitation->resepsi_time }}</div>
              <p class="small mb-0" style="color:var(--gb-muted);">{{ $invitation->resepsi_note }}</p>
            </div>
          </div>
        </div>

        @if ($agenda->isNotEmpty())
          <div class="d-flex flex-column gap-3 mx-auto" style="max-width:860px;">
            @foreach ($agenda as $idx => $item)
              <div class="gb-agenda-row" data-reveal data-delay="{{ ($idx % 4) * 60 }}">
                <div class="small fw-bold" style="color:var(--gb-gold);">{{ $item['time'] ?? '' }}</div>
                <div>
                  <div class="fw-bold text-white">{{ $item['title'] ?? '' }}</div>
                  @if (! empty($item['speaker']))
                    <div class="small mt-1" style="color:var(--gb-gold);">{{ $item['speaker'] }}</div>
                  @endif
                  @if (! empty($item['note']))
                    <div class="small mt-1" style="color:var(--gb-muted);">{{ $item['note'] }}</div>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </section>

    <!-- ================= VENUE & DRESSCODE ================= -->
    <section id="venue" class="gb-section pt-0">
      <div class="container">
        <div class="row g-4">
          @if ($invitation->hasFeature('maps'))
            <div class="col-lg-{{ $hasDresscode ? '6' : '12' }}" data-reveal>
              <div class="gb-card h-100 d-flex flex-column">
                <div class="gb-kicker mb-1">Grand Ballroom</div>
                <h3 class="gb-deco fs-2 mb-2" style="color:var(--gb-gold);">Lokasi Pesta</h3>
                <p class="small mb-3" style="color:var(--gb-muted);">{{ $invitation->venue_address }}</p>
                @if ($invitation->maps_embed_url)
                  <div class="ratio ratio-16x9 border mb-3" style="border-color:var(--gb-gold-dim)!important;">
                    <iframe src="{{ $invitation->maps_embed_url }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta Lokasi"></iframe>
                  </div>
                @endif
                @if ($invitation->maps_url)
                  <div class="mt-auto">
                    <a href="{{ $invitation->maps_url }}" target="_blank" rel="noopener" class="gb-btn-gold">Buka Google Maps</a>
                  </div>
                @endif
              </div>
            </div>
          @endif

          @if ($hasDresscode)
            <div class="col-lg-{{ $invitation->hasFeature('maps') ? '6' : '12' }}" data-reveal data-delay="90">
              <div class="gb-card h-100">
                <div class="gb-kicker mb-1">Roaring 20s Attire</div>
                <h3 class="gb-deco fs-2 mb-2" style="color:var(--gb-gold);">{{ $invitation->dresscode_title ?: 'Dress Code' }}</h3>
                @if ($invitation->dresscode_note)
                  <p class="small mb-3" style="color:var(--gb-muted);">{{ $invitation->dresscode_note }}</p>
                @endif
                @if ($dressColors->isNotEmpty())
                  <div class="d-flex flex-wrap gap-2 mb-4">
                    @foreach ($dressColors as $color)
                      <span class="gb-swatch">
                        <span class="gb-swatch-dot" style="background:{{ $color['hex'] }}"></span>
                        <span>{{ $color['name'] ?? $color['hex'] }}</span>
                      </span>
                    @endforeach
                  </div>
                @endif
                @if ($dressPhotos->isNotEmpty())
                  <div class="row g-2">
                    @foreach ($dressPhotos as $ph)
                      <div class="col-4">
                        <a href="{{ Invitation::resolveAsset($ph['path']) }}" data-toggle="lightbox" data-gallery="gb-dresscode" data-caption="{{ $ph['caption'] ?? 'Attire' }}" class="d-block">
                          <img src="{{ Invitation::resolveAsset($ph['path']) }}" alt="{{ $ph['caption'] ?? 'Attire' }}" class="w-100 border" style="aspect-ratio:3/4; object-fit:cover; border-color:var(--gb-gold-dim)!important;" />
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

    <!-- ================= HIGHLIGHTS, VIDEO & GALLERY ================= -->
    @if ($stories->count() && $invitation->hasFeature('story'))
      <section class="gb-section pt-0">
        <div class="container">
          <div class="row g-4">
            @foreach ($stories as $idx => $st)
              <div class="col-md-4" data-reveal data-delay="{{ ($idx % 3) * 70 }}">
                <div class="gb-card p-0 h-100">
                  <img src="{{ $st['photo'] }}" alt="{{ $st['title'] }}" class="w-100" style="aspect-ratio:16/10; object-fit:cover;" />
                  <div class="p-4">
                    <div class="gb-kicker mb-1">{{ $st['date'] }}</div>
                    <h4 class="gb-deco fs-4 text-white mb-2">{{ $st['title'] }}</h4>
                    <p class="small mb-0" style="color:var(--gb-muted);">{{ $st['body'] }}</p>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    @if ($invitation->video_youtube_id && $invitation->hasFeature('video'))
      <section class="gb-section pt-0">
        <div class="container">
          <div class="gb-video-frame mx-auto" style="max-width:880px;" id="gbVideoFrame" data-youtube-id="{{ $invitation->video_youtube_id }}" data-reveal>
            <div class="gb-video-poster" id="gbVideoPoster">
              <img src="{{ $p['videoPosterUrl'] }}" alt="Teaser" />
              <div class="position-relative z-2 text-center px-3">
                <button type="button" id="gbPlayVideoBtn" class="gb-btn-gold"><i class="bi bi-play-fill"></i> Putar Video</button>
              </div>
            </div>
            <div class="gb-video-mount" id="gbVideoMount"></div>
            <button type="button" id="gbCloseVideoBtn" class="btn btn-sm btn-dark position-absolute top-0 end-0 m-3 z-3 d-none">Tutup</button>
          </div>
        </div>
      </section>
    @endif

    @if ($galleries->count() && $invitation->hasFeature('gallery'))
      <section id="galeri" class="gb-section pt-0">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="gb-kicker mb-1">Golden Moments</div>
            <h2 class="gb-deco fs-1" style="color:var(--gb-gold);">Photo Wall</h2>
            <div class="gb-divider"></div>
          </div>
          <div class="row g-3">
            @foreach ($galleries as $idx => $g)
              <div class="col-6 col-md-3" data-reveal data-delay="{{ ($idx % 4) * 60 }}">
                <a href="{{ $g['url'] }}" data-toggle="lightbox" data-gallery="gb-gallery" data-caption="{{ $g['caption'] }}" class="d-block border p-1" style="border-color:var(--gb-gold-dim)!important;">
                  <img src="{{ $g['url'] }}" alt="{{ $g['caption'] }}" class="w-100" style="aspect-ratio:4/3; object-fit:cover;" />
                </a>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= RSVP & WISHLIST ================= -->
    @if ($invitation->hasFeature('rsvp'))
      <section id="rsvp" class="gb-section pt-0">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="gb-kicker mb-1">Guest List</div>
            <h2 class="gb-deco fs-1" style="color:var(--gb-gold);">RSVP &amp; Wishes</h2>
            <div class="gb-divider"></div>
          </div>
          <div class="row g-4">
            <div class="col-lg-6" data-reveal>
              <form class="gb-card h-100" id="rsvpForm" method="POST" action="{{ $isDemo ? '#' : route('invitation.rsvp', $invitation->slug) }}" data-is-demo="{{ $isDemo ? '1' : '0' }}">
                @csrf
                <input type="hidden" name="guest_token" value="{{ $guestToken ?? '' }}" />
                <div style="position:absolute;left:-9999px;opacity:0;pointer-events:none;" aria-hidden="true">
                  <input type="text" name="website" tabindex="-1" autocomplete="off" />
                </div>
                <div class="row g-3">
                  <div class="col-12">
                    <label class="form-label small fw-semibold" style="color:var(--gb-muted);">Nama Tamu</label>
                    <input type="text" class="form-control gb-input" name="guest_name" value="{{ $guestName }}" maxlength="100" required />
                  </div>
                  <div class="col-5">
                    <label class="form-label small fw-semibold" style="color:var(--gb-muted);">Jumlah</label>
                    <input type="number" class="form-control gb-input" name="guest_count" min="1" max="10" value="1" required />
                  </div>
                  <div class="col-7">
                    <label class="form-label small fw-semibold" style="color:var(--gb-muted);">Kehadiran</label>
                    <select name="attendance" class="form-select gb-input" required>
                      <option value="hadir">Hadir ke Gala</option>
                      <option value="tidak_hadir">Berhalangan Hadir</option>
                      <option value="ragu">Masih Ragu</option>
                    </select>
                  </div>
                  <div class="col-12">
                    <div class="d-flex justify-content-between mb-1">
                      <label class="form-label small fw-semibold mb-0" style="color:var(--gb-muted);">Ucapan</label>
                      <span id="msgCharCounter" class="small" style="color:var(--gb-muted);">0 / 400</span>
                    </div>
                    <textarea class="form-control gb-input" name="message" rows="3" maxlength="400"></textarea>
                  </div>
                  <div class="col-12 d-flex justify-content-between align-items-center pt-1">
                    <span class="small" style="color:var(--gb-muted);"><i class="bi bi-shield-check me-1"></i>Anti-spam</span>
                    <button type="submit" class="gb-btn-gold">Kirim RSVP</button>
                  </div>
                </div>
              </form>
            </div>
            <div class="col-lg-6" data-reveal data-delay="90">
              <div class="gb-card h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center pb-3 mb-2 border-bottom" style="border-color:var(--gb-gold-dim)!important;">
                  <strong class="small" style="color:var(--gb-gold);">Wishes (<span id="totalWishesCount">{{ $invitation->rsvps->count() }}</span>)</strong>
                  <div class="d-flex gap-1 small">
                    <span class="badge text-bg-warning text-dark">Hadir: <span id="hadirWishesCount">{{ $hadirTotal }}</span></span>
                    <span class="badge text-bg-secondary">Ragu: <span id="raguWishesCount">{{ $raguTotal }}</span></span>
                    <span class="badge text-bg-dark border">Tidak: <span id="tidakHadirWishesCount">{{ $tidakHadirTotal }}</span></span>
                  </div>
                </div>
                <div class="gb-wishes-scroll flex-grow-1" id="wishesScrollBox">
                  <div id="wishesList">
                    @forelse ($invitation->rsvps as $rsvp)
                      <div class="gb-wish-item">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                          <strong class="small text-white">{{ $rsvp->guest_name }}</strong>
                          <span class="small" style="color:var(--gb-gold); font-size:.72rem;">{{ $rsvp->attendance === 'hadir' ? 'Hadir (' . $rsvp->guest_count . ')' : ($rsvp->attendance === 'ragu' ? 'Ragu' : 'Tidak Hadir') }}</span>
                        </div>
                        @if ($rsvp->message)
                          <p class="small mb-0" style="color:var(--gb-muted);">{{ $rsvp->message }}</p>
                        @endif
                      </div>
                    @empty
                      <div id="emptyWishState" class="text-center py-4 small" style="color:var(--gb-muted);">Jadilah yang pertama mengirim ucapan!</div>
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
      <section id="gift" class="gb-section pt-0">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="gb-kicker mb-1">Digital Gift</div>
            <h2 class="gb-deco fs-1" style="color:var(--gb-gold);">Kado &amp; Wishlist Digital</h2>
            <div class="gb-divider"></div>
          </div>
          <div class="row g-3 justify-content-center">
            @foreach ($invitation->gifts as $gift)
              <div class="col-md-4" data-reveal>
                <div class="gb-card text-center h-100">
                  <div class="gb-kicker mb-2">{{ $gift->bank_name }}</div>
                  @if ($gift->account_number)
                    <div class="gb-deco fs-4 text-white my-2">{{ $gift->account_number }}</div>
                  @endif
                  <div class="small mb-3" style="color:var(--gb-muted);">{{ $gift->account_holder }}</div>
                  @if ($gift->qr_image_path)
                    <img src="{{ Invitation::resolveAsset($gift->qr_image_path) }}" alt="QRIS" class="bg-white p-2 mb-2" style="max-width:150px;" />
                  @endif
                  @if ($gift->account_number)
                    <div>
                      <button type="button" class="gb-btn-gold py-2 px-3 copy-account-btn" data-copy="{{ $gift->account_number }}" data-label="{{ $gift->bank_name }}">Salin Nomor</button>
                    </div>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <footer class="py-5 text-center border-top" style="border-color:var(--gb-gold-dim)!important;">
      <div class="container">
        <div class="gb-deco fs-3 mb-1" style="color:var(--gb-gold);">{{ $invitation->title }}</div>
        <div class="small" style="color:rgba(246,239,224,.55);">
          Dibuat dengan <a href="{{ route('landing') }}" class="text-decoration-none fw-semibold" style="color:var(--gb-gold);">Qavya</a>
        </div>
      </div>
    </footer>

    <audio id="bgMusic" loop preload="none"><source src="{{ $p['musicUrl'] }}" type="audio/mpeg" /></audio>
    <button type="button" id="audioToggleBtn" class="gb-audio-fab d-none" aria-label="Putar/Jeda Musik"><i class="bi bi-music-note-beamed" id="audioToggleIcon"></i></button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bs5-lightbox@1.8.3/dist/index.bundle.min.js"></script>
    <script src="{{ asset('js/invitation-core.js') }}?v={{ filemtime(public_path('js/invitation-core.js')) }}"></script>
    <script>
      (function () {
        const audio = InvCore.createAudio(document.getElementById('bgMusic'), (playing) => {
          const icon = document.getElementById('audioToggleIcon');
          if (icon) icon.className = playing ? 'bi bi-pause-fill fs-5' : 'bi bi-music-note-beamed';
        });
        window.openGatsbyGala = function () {
          document.getElementById('gbGate')?.classList.add('is-hidden');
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
          frame: document.getElementById('gbVideoFrame'),
          poster: document.getElementById('gbVideoPoster'),
          mount: document.getElementById('gbVideoMount'),
          playBtn: document.getElementById('gbPlayVideoBtn'),
          closeBtn: document.getElementById('gbCloseVideoBtn'),
          onPlay: () => audio.pause(),
        });
        InvCore.initRsvp({
          form: document.getElementById('rsvpForm'),
          counterEl: document.getElementById('msgCharCounter'),
          listEl: document.getElementById('wishesList'),
          scrollBox: document.getElementById('wishesScrollBox'),
          renderCard(d) {
            const card = document.createElement('div');
            card.className = 'gb-wish-item';
            const head = document.createElement('div');
            head.className = 'd-flex justify-content-between align-items-center mb-1';
            const nm = document.createElement('strong');
            nm.className = 'small text-white';
            nm.textContent = d.guest_name || 'Guest';
            const st = document.createElement('span');
            st.className = 'small';
            st.style.color = '#dfb968';
            st.style.fontSize = '.72rem';
            st.textContent = InvCore.attendanceLabel(d.attendance, d.guest_count);
            head.append(nm, st);
            card.appendChild(head);
            if (d.message) {
              const p = document.createElement('p');
              p.className = 'small mb-0';
              p.style.color = 'rgba(246,239,224,.72)';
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
