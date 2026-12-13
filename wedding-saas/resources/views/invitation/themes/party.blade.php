@php
    use App\Support\InvitationPresenter;

    $p = InvitationPresenter::data($invitation, $guestSalutation ?? null, $guestName ?? null, $withPartner ?? true);
    $eventDate = $p['eventDate'];
    $stories = $p['stories'];
    $galleries = $p['galleries'];
    $agenda = collect($invitation->event_agenda ?? [])->filter(fn ($row) => ! empty($row['title']) || ! empty($row['time']))->values();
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
    <title>{{ $invitation->title }} — {{ $invitation->host_name ?: config('app.name', 'Qavya') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/qavya-mark.svg') }}" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="{{ asset('css/theme-party.css') }}?v={{ filemtime(public_path('css/theme-party.css')) }}" />
    <style>:root { --pt-hero-bg: url('{{ $p['heroUrl'] }}'); }</style>
  </head>
  <body class="theme-party {{ $isDemo ? 'has-demo-bar' : '' }} scroll-locked">

    @if (! $isDemo && ! empty($isOwnerPreview) && $invitation->is_private)
      <div class="owner-preview-pill">
        <i class="bi bi-shield-lock me-1"></i> Mode Privat Aktif (1 Tamu = 1 Perangkat) · Preview Pemilik
      </div>
    @endif

    @if ($isDemo)
      @include('invitation.partials.demo-bar')
    @endif

    <!-- ================= VIP PARTY PASS GATE ================= -->
    <section id="ptGate" class="pt-gate" aria-label="VIP Party Pass">
      <div class="pt-pass">
        <div class="pt-pass-badge">
          <i class="bi bi-stars"></i>
          <span>VIP ACCESS PASS</span>
        </div>

        <div class="pt-pass-thumb">
          <img src="{{ $p['heroUrl'] }}" alt="{{ $invitation->title }}" />
        </div>

        <h1 class="pt-display fs-3 fw-bold mb-1 pt-gradient-text">{{ $invitation->title }}</h1>
        @if ($invitation->host_name)
          <div class="small fw-semibold" style="color:#e9d5ff">Hosted by {{ $invitation->host_name }}</div>
        @endif

        <div class="pt-pass-cut"></div>

        <div class="text-uppercase" style="font-size:.68rem; letter-spacing:.18em; color:var(--pt-muted);">Special Invite For</div>
        <div class="fs-5 fw-bold text-white mt-1">{{ $p['guestDisplay'] }}</div>
        <div class="small mt-1 mb-3" style="color:var(--pt-muted);">
          {{ $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y') }} · {{ $invitation->event_city ?: 'Jakarta' }}
        </div>

        <button type="button" class="pt-btn-neon w-100" onclick="openPartyPass()">
          <i class="bi bi-ticket-perforated-fill"></i>
          <span>Claim VIP Pass &amp; Buka</span>
        </button>
      </div>
    </section>

    <!-- ================= STICKY GLASS NAV ================= -->
    <header class="pt-nav">
      <div class="container d-flex align-items-center justify-content-between gap-3">
        <a href="#top" class="text-decoration-none text-white fw-bold d-flex align-items-center gap-2 flex-shrink-0">
          <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:30px;height:30px;background:linear-gradient(135deg,var(--pt-pink),var(--pt-violet));">
            <i class="bi bi-stars" style="font-size:.85rem;"></i>
          </span>
          <span class="pt-display small">{{ Str::limit($invitation->host_name ?: $invitation->title, 24) }}</span>
        </a>

        <nav class="pt-nav-links" aria-label="Navigasi Pesta">
          <a class="pt-nav-link" href="#host">Host</a>
          <a class="pt-nav-link" href="#lineup">Lineup</a>
          <a class="pt-nav-link" href="#venue">Venue &amp; Dresscode</a>
          @if ($galleries->count() && $invitation->hasFeature('gallery'))
            <a class="pt-nav-link" href="#gallery">Photo Wall</a>
          @endif
          @if ($invitation->hasFeature('rsvp'))
            <a class="pt-nav-link" href="#rsvp">RSVP</a>
          @endif
          @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
            <a class="pt-nav-link" href="#gift">Wishlist</a>
          @endif
        </nav>
      </div>
    </header>

    <!-- ================= HERO SPOTLIGHT ================= -->
    <section id="top" class="pt-hero">
      @include('invitation.partials.bg-fader', ['urls' => $p['heroBgUrls'], 'interval' => 5500, 'filter' => 'opacity(0.36)'])
      <div class="pt-hero-scrim"></div>
      <div class="container position-relative z-2 text-center">
        <div class="pt-pass-badge mb-3">
          <i class="bi bi-vinyl-fill"></i>
          <span>{{ $invitation->host_role ?: 'Private Celebration' }}</span>
        </div>
        <h1 class="pt-display fw-bold pt-gradient-text mx-auto" style="font-size:clamp(2.4rem,6vw,4.5rem); max-width:900px; line-height:1.06;">
          {{ $invitation->title }}
        </h1>
        @if ($invitation->event_subtitle)
          <p class="lead mt-3 mx-auto" style="color:var(--pt-muted); max-width:660px;">{{ $invitation->event_subtitle }}</p>
        @endif

        <div class="d-flex flex-wrap justify-content-center gap-3 small mt-3" style="color:var(--pt-gold);">
          <span><i class="bi bi-calendar-event me-1"></i>{{ $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y') }}</span>
          <span><i class="bi bi-clock me-1"></i>{{ $invitation->akad_time ?: $eventDate->format('H.i') . ' WIB' }}</span>
          <span><i class="bi bi-geo-alt-fill me-1"></i>{{ $invitation->event_city ?: 'Jakarta' }}</span>
        </div>

        <div class="pt-countdown">
          <div class="pt-cd-box"><div class="pt-cd-num" data-cd="days">00</div><div class="pt-cd-label">Hari</div></div>
          <div class="pt-cd-box"><div class="pt-cd-num" data-cd="hours">00</div><div class="pt-cd-label">Jam</div></div>
          <div class="pt-cd-box"><div class="pt-cd-num" data-cd="minutes">00</div><div class="pt-cd-label">Menit</div></div>
          <div class="pt-cd-box"><div class="pt-cd-num" data-cd="seconds">00</div><div class="pt-cd-label">Detik</div></div>
        </div>

        <div class="mt-4 d-flex flex-wrap justify-content-center gap-2">
          @if ($invitation->hasFeature('rsvp'))
            <a href="#rsvp" class="pt-btn-neon"><i class="bi bi-check2-circle"></i> RSVP Sekarang</a>
          @endif
          <a href="#lineup" class="btn btn-outline-light rounded-pill px-4 py-2 fw-semibold">Lihat Party Lineup</a>
        </div>
      </div>
    </section>

    <!-- ================= HOST CARD ================= -->
    <section id="host" class="pt-section">
      <div class="container">
        <div class="pt-card mx-auto" style="max-width:920px;" data-reveal>
          <div class="row g-4 align-items-center">
            <div class="col-md-4 text-center">
              <img src="{{ $p['groomPhotoUrl'] }}" alt="{{ $invitation->host_name }}" class="rounded-4 w-100" style="max-width:240px; aspect-ratio:1/1; object-fit:cover; border:2px solid rgba(255,46,147,.5);" />
            </div>
            <div class="col-md-8">
              <span class="pt-pill-tag mb-2"><i class="bi bi-balloon-heart-fill"></i> Hosted By</span>
              <h2 class="pt-display fs-1 fw-bold mb-1">{{ $invitation->host_name ?: $invitation->groom_full_name }}</h2>
              @if ($invitation->host_role)
                <div class="small fw-semibold mb-3" style="color:var(--pt-gold);">{{ $invitation->host_role }}</div>
              @endif
              <p class="mb-0 lh-lg" style="color:var(--pt-muted);">{{ $invitation->opening_quote }}</p>
            </div>
          </div>
        </div>

        @if ($hasSpiritual)
          <div class="pt-card mx-auto mt-4 text-center" style="max-width:860px; border-color:rgba(255,209,102,.32);" data-reveal>
            @if ($invitation->spiritual_title)
              <div class="small fw-bold text-uppercase mb-2" style="letter-spacing:.18em; color:var(--pt-gold);">{{ $invitation->spiritual_title }}</div>
            @endif
            @if ($invitation->spiritual_script)
              <p class="fs-4 mb-2" dir="{{ $invitation->spiritual_is_rtl ? 'rtl' : 'ltr' }}" style="font-family:{{ $invitation->spiritual_is_rtl ? '\'Amiri\', serif' : 'inherit' }}; line-height:2;">{{ $invitation->spiritual_script }}</p>
            @endif
            @if ($invitation->spiritual_translation)
              <p class="mb-2" style="color:var(--pt-muted);">“{{ $invitation->spiritual_translation }}”</p>
            @endif
            @if ($invitation->spiritual_source)
              <div class="small fw-semibold" style="color:var(--pt-gold);">— {{ $invitation->spiritual_source }}</div>
            @endif
          </div>
        @endif
      </div>
    </section>

    <!-- ================= PARTY LINEUP & RUNDOWN ================= -->
    <section id="lineup" class="pt-section pt-0">
      <div class="container">
        <div class="text-center mb-4" data-reveal>
          <span class="pt-pill-tag mb-2"><i class="bi bi-music-note-list"></i> Schedule &amp; Lineup</span>
          <h2 class="pt-display fs-1 fw-bold">Rundown &amp; Party Flow</h2>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-md-6" data-reveal>
            <div class="pt-card h-100">
              <div class="small fw-bold text-uppercase mb-1" style="color:var(--pt-pink);">Part 01</div>
              <h3 class="pt-display fs-3 fw-bold mb-2">{{ $invitation->akad_title ?: 'Opening & Toast' }}</h3>
              <div class="small mb-2" style="color:var(--pt-gold);">
                <i class="bi bi-calendar3 me-1"></i>{{ $invitation->akad_date }} · <i class="bi bi-clock ms-1 me-1"></i>{{ $invitation->akad_time }}
              </div>
              <p class="small mb-0" style="color:var(--pt-muted);">{{ $invitation->akad_note }}</p>
            </div>
          </div>
          <div class="col-md-6" data-reveal data-delay="80">
            <div class="pt-card h-100">
              <div class="small fw-bold text-uppercase mb-1" style="color:#a78bfa;">Part 02</div>
              <h3 class="pt-display fs-3 fw-bold mb-2">{{ $invitation->resepsi_title ?: 'After Party & DJ Set' }}</h3>
              <div class="small mb-2" style="color:var(--pt-gold);">
                <i class="bi bi-calendar3 me-1"></i>{{ $invitation->resepsi_date ?: $invitation->akad_date }} · <i class="bi bi-clock ms-1 me-1"></i>{{ $invitation->resepsi_time }}
              </div>
              <p class="small mb-0" style="color:var(--pt-muted);">{{ $invitation->resepsi_note }}</p>
            </div>
          </div>
        </div>

        @if ($agenda->isNotEmpty())
          <div class="d-flex flex-column gap-3 mx-auto" style="max-width:860px;">
            @foreach ($agenda as $idx => $item)
              <div class="pt-lineup-item" data-reveal data-delay="{{ ($idx % 4) * 60 }}">
                <div class="fw-bold small" style="color:var(--pt-gold);">{{ $item['time'] ?? '' }}</div>
                <div>
                  <div class="fw-bold text-white">{{ $item['title'] ?? '' }}</div>
                  @if (! empty($item['speaker']))
                    <div class="small mt-1" style="color:#f472b6;"><i class="bi bi-geo-alt me-1"></i>{{ $item['speaker'] }}</div>
                  @endif
                  @if (! empty($item['note']))
                    <div class="small mt-1" style="color:var(--pt-muted);">{{ $item['note'] }}</div>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </section>

    <!-- ================= VENUE & DRESSCODE ================= -->
    <section id="venue" class="pt-section pt-0">
      <div class="container">
        <div class="row g-4">
          @if ($invitation->hasFeature('maps'))
            <div class="col-lg-{{ $hasDresscode ? '6' : '12' }}" data-reveal>
              <div class="pt-card h-100 d-flex flex-column">
                <span class="pt-pill-tag mb-2 align-self-start"><i class="bi bi-geo-alt-fill"></i> Party Venue</span>
                <h3 class="pt-display fs-2 fw-bold mb-2">Lokasi Acara</h3>
                <p class="small mb-3" style="color:var(--pt-muted);">{{ $invitation->venue_address }}</p>
                @if ($invitation->maps_embed_url)
                  <div class="ratio ratio-16x9 rounded-4 overflow-hidden mb-3 border" style="border-color:var(--pt-border)!important;">
                    <iframe src="{{ $invitation->maps_embed_url }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta Lokasi Pesta"></iframe>
                  </div>
                @endif
                @if ($invitation->maps_url)
                  <div class="mt-auto">
                    <a href="{{ $invitation->maps_url }}" target="_blank" rel="noopener" class="pt-btn-neon">
                      <i class="bi bi-cursor-fill"></i> Buka Google Maps
                    </a>
                  </div>
                @endif
              </div>
            </div>
          @endif

          @if ($hasDresscode)
            <div class="col-lg-{{ $invitation->hasFeature('maps') ? '6' : '12' }}" data-reveal data-delay="90">
              <div class="pt-card h-100">
                <span class="pt-pill-tag mb-2"><i class="bi bi-palette-fill"></i> Dress to Impress</span>
                <h3 class="pt-display fs-2 fw-bold mb-2">{{ $invitation->dresscode_title ?: 'Dresscode Pesta' }}</h3>
                @if ($invitation->dresscode_note)
                  <p class="small mb-3" style="color:var(--pt-muted);">{{ $invitation->dresscode_note }}</p>
                @endif
                @if ($dressColors->isNotEmpty())
                  <div class="d-flex flex-wrap gap-2 mb-4">
                    @foreach ($dressColors as $color)
                      <span class="pt-swatch">
                        <span class="pt-swatch-dot" style="background:{{ $color['hex'] }}"></span>
                        <span>{{ $color['name'] ?? $color['hex'] }}</span>
                      </span>
                    @endforeach
                  </div>
                @endif
                @if ($dressPhotos->isNotEmpty())
                  <div class="row g-2">
                    @foreach ($dressPhotos as $ph)
                      <div class="col-4">
                        <a href="{{ \App\Models\Invitation::resolveAsset($ph['path']) }}" data-toggle="lightbox" data-gallery="pt-dresscode" data-caption="{{ $ph['caption'] ?? 'Outfit Inspo' }}" class="d-block text-decoration-none">
                          <img src="{{ \App\Models\Invitation::resolveAsset($ph['path']) }}" alt="{{ $ph['caption'] ?? 'Dresscode' }}" class="w-100 rounded-3" style="aspect-ratio:3/4; object-fit:cover;" />
                          @if (! empty($ph['caption']))
                            <div class="text-truncate mt-1" style="font-size:.72rem; color:var(--pt-muted);">{{ $ph['caption'] }}</div>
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

    <!-- ================= PARTY HIGHLIGHTS & VIDEO ================= -->
    @if ($stories->count() && $invitation->hasFeature('story'))
      <section class="pt-section pt-0">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <span class="pt-pill-tag mb-2"><i class="bi bi-lightning-charge-fill"></i> What to Expect</span>
            <h2 class="pt-display fs-1 fw-bold">Keseruan Malam Ini</h2>
          </div>
          <div class="row g-4">
            @foreach ($stories as $idx => $st)
              <div class="col-md-4" data-reveal data-delay="{{ ($idx % 3) * 80 }}">
                <div class="pt-card h-100 p-0 overflow-hidden">
                  <img src="{{ $st['photo'] }}" alt="{{ $st['title'] }}" class="w-100" style="aspect-ratio:16/10; object-fit:cover;" />
                  <div class="p-4">
                    @if ($st['date'])
                      <div class="small fw-bold mb-1" style="color:var(--pt-gold);">{{ $st['date'] }}</div>
                    @endif
                    <h4 class="pt-display fs-4 fw-bold mb-2">{{ $st['title'] }}</h4>
                    <p class="small mb-0" style="color:var(--pt-muted);">{{ $st['body'] }}</p>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    @if ($invitation->video_youtube_id && $invitation->hasFeature('video'))
      <section class="pt-section pt-0">
        <div class="container">
          <div class="pt-video-frame mx-auto" style="max-width:900px;" id="ptVideoFrame" data-youtube-id="{{ $invitation->video_youtube_id }}" data-reveal>
            <div class="pt-video-poster" id="ptVideoPoster">
              <img src="{{ $p['videoPosterUrl'] }}" alt="Party Teaser" />
              <div class="position-relative z-2 text-center px-3">
                <button type="button" id="ptPlayVideoBtn" class="pt-btn-neon rounded-circle p-0" style="width:74px;height:74px;font-size:1.9rem;" aria-label="Putar Video">
                  <i class="bi bi-play-fill ms-1"></i>
                </button>
                <div class="fw-bold mt-3">{{ $invitation->video_title ?: 'Party Teaser' }}</div>
                @if ($invitation->video_caption)
                  <div class="small mt-1" style="color:var(--pt-muted);">{{ $invitation->video_caption }}</div>
                @endif
              </div>
            </div>
            <div class="pt-video-mount" id="ptVideoMount"></div>
            <button type="button" id="ptCloseVideoBtn" class="btn btn-sm btn-dark position-absolute top-0 end-0 m-3 z-3 d-none rounded-pill px-3">
              <i class="bi bi-x-lg me-1"></i>Tutup
            </button>
          </div>
        </div>
      </section>
    @endif

    <!-- ================= PHOTO WALL ================= -->
    @if ($galleries->count() && $invitation->hasFeature('gallery'))
      <section id="gallery" class="pt-section pt-0">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <span class="pt-pill-tag mb-2"><i class="bi bi-camera-fill"></i> Photo Wall</span>
            <h2 class="pt-display fs-1 fw-bold">Vibes &amp; Memories</h2>
          </div>
          <div class="row g-3">
            @foreach ($galleries as $idx => $g)
              <div class="col-6 col-md-3" data-reveal data-delay="{{ ($idx % 4) * 60 }}">
                <a href="{{ $g['url'] }}" data-toggle="lightbox" data-gallery="pt-gallery" data-caption="{{ $g['caption'] }}" class="d-block text-decoration-none">
                  <img src="{{ $g['url'] }}" alt="{{ $g['caption'] }}" class="w-100 rounded-4 border" style="aspect-ratio:4/3; object-fit:cover; border-color:var(--pt-border)!important;" />
                </a>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= RSVP & WISHES ================= -->
    @if ($invitation->hasFeature('rsvp'))
      <section id="rsvp" class="pt-section pt-0">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <span class="pt-pill-tag mb-2"><i class="bi bi-chat-heart-fill"></i> RSVP &amp; Wishes</span>
            <h2 class="pt-display fs-1 fw-bold">Are You Coming?</h2>
          </div>

          <div class="row g-4">
            <div class="col-lg-6" data-reveal>
              <form
                class="pt-card h-100"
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
                    <label for="guest_name" class="form-label small fw-semibold" style="color:var(--pt-muted);">Nama Kamu</label>
                    <input type="text" class="form-control pt-input" id="guest_name" name="guest_name" value="{{ $guestName }}" maxlength="100" placeholder="Nama lengkap / panggilan" required />
                  </div>
                  <div class="col-5">
                    <label for="guest_count" class="form-label small fw-semibold" style="color:var(--pt-muted);">Jumlah Tamu</label>
                    <input type="number" class="form-control pt-input" id="guest_count" name="guest_count" min="1" max="10" value="1" required />
                  </div>
                  <div class="col-7">
                    <label for="attendance" class="form-label small fw-semibold" style="color:var(--pt-muted);">Konfirmasi</label>
                    <select name="attendance" id="attendance" class="form-select pt-input" required>
                      <option value="hadir">Count me in! (Hadir)</option>
                      <option value="tidak_hadir">Maaf belum bisa hadir</option>
                      <option value="ragu">Masih Ragu</option>
                    </select>
                  </div>
                  <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <label for="message" class="form-label small fw-semibold mb-0" style="color:var(--pt-muted);">Ucapan &amp; Party Wishes</label>
                      <span id="msgCharCounter" class="small" style="color:var(--pt-muted);">0 / 400</span>
                    </div>
                    <textarea class="form-control pt-input" id="message" name="message" rows="3" maxlength="400" placeholder="Tulis ucapan seru atau request lagu..."></textarea>
                  </div>
                  <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1">
                    <span class="small" style="color:var(--pt-muted);"><i class="bi bi-shield-check me-1"></i>Dilindungi anti-spam</span>
                    <button type="submit" class="pt-btn-neon">
                      <i class="bi bi-send-fill"></i> Kirim RSVP
                    </button>
                  </div>
                </div>
              </form>
            </div>

            <div class="col-lg-6" data-reveal data-delay="90">
              <div class="pt-card h-100 d-flex flex-column">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom" style="border-color:var(--pt-border)!important;">
                  <div class="fw-bold small">
                    <i class="bi bi-stars me-1" style="color:var(--pt-gold);"></i>
                    Guest List &amp; Wishes (<span id="totalWishesCount">{{ $invitation->rsvps->count() }}</span>)
                  </div>
                  <div class="d-flex gap-2 small">
                    <span class="badge rounded-pill" style="background:rgba(255,46,147,.25);color:#ffd166;">Hadir: <span id="hadirWishesCount">{{ $hadirTotal }}</span></span>
                    <span class="badge rounded-pill bg-secondary">Ragu: <span id="raguWishesCount">{{ $raguTotal }}</span></span>
                    <span class="badge rounded-pill bg-dark border border-secondary">Tidak: <span id="tidakHadirWishesCount">{{ $tidakHadirTotal }}</span></span>
                  </div>
                </div>

                <div class="pt-wishes-scroll flex-grow-1" id="wishesScrollBox">
                  <div id="wishesList">
                    @forelse ($invitation->rsvps as $rsvp)
                      <div class="pt-wish-item">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                          <strong class="small text-white">{{ $rsvp->guest_name }}</strong>
                          <span class="badge rounded-pill" style="background:rgba(124,58,237,.35);color:#f8f7ff;">
                            {{ $rsvp->attendance === 'hadir' ? 'Hadir (' . $rsvp->guest_count . ')' : ($rsvp->attendance === 'ragu' ? 'Ragu' : 'Tidak Hadir') }}
                          </span>
                        </div>
                        @if ($rsvp->message)
                          <p class="small mb-0" style="color:var(--pt-muted);">{{ $rsvp->message }}</p>
                        @endif
                      </div>
                    @empty
                      <div id="emptyWishState" class="text-center py-4 small" style="color:var(--pt-muted);">
                        Jadilah yang pertama mengirim ucapan &amp; konfirmasi!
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

    <!-- ================= DIGITAL GIFT / WISHLIST ================= -->
    @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
      <section id="gift" class="pt-section pt-0">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <span class="pt-pill-tag mb-2"><i class="bi bi-gift-fill"></i> Digital Gift</span>
            <h2 class="pt-display fs-1 fw-bold">Kado &amp; Tanda Kasih Digital</h2>
          </div>
          <div class="row g-3 justify-content-center">
            @foreach ($invitation->gifts as $gift)
              <div class="col-md-4" data-reveal>
                <div class="pt-card text-center h-100">
                  <div class="small fw-bold text-uppercase" style="color:var(--pt-gold);">{{ $gift->bank_name }}</div>
                  @if ($gift->account_number)
                    <div class="fs-5 fw-bold my-2 text-white">{{ $gift->account_number }}</div>
                  @endif
                  <div class="small mb-3" style="color:var(--pt-muted);">{{ $gift->account_holder }}</div>
                  @if ($gift->qr_image_path)
                    <img src="{{ \App\Models\Invitation::resolveAsset($gift->qr_image_path) }}" alt="QRIS" class="rounded-3 bg-white p-2 mb-2" style="max-width:150px;" />
                  @endif
                  @if ($gift->account_number)
                    <div>
                      <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3 copy-account-btn" data-copy="{{ $gift->account_number }}" data-label="{{ $gift->bank_name }}">
                        <i class="bi bi-clipboard me-1"></i>Salin Nomor
                      </button>
                    </div>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= FOOTER ================= -->
    <footer class="py-5 text-center border-top" style="border-color:var(--pt-border)!important;">
      <div class="container">
        <div class="pt-display fs-3 fw-bold pt-gradient-text mb-1">{{ $invitation->title }}</div>
        <div class="small mb-3" style="color:var(--pt-muted);">See you on the dance floor!</div>
        <div class="small" style="color:rgba(248,247,255,.5);">
          Dibuat dengan <a href="{{ route('landing') }}" class="text-decoration-none fw-semibold" style="color:var(--pt-gold);">Qavya</a>
        </div>
      </div>
    </footer>

    <audio id="bgMusic" loop preload="none">
      <source src="{{ $p['musicUrl'] }}" type="audio/mpeg" />
    </audio>
    <button type="button" id="audioToggleBtn" class="pt-audio-fab d-none" aria-label="Putar/Jeda Musik">
      <i class="bi bi-music-note-beamed" id="audioToggleIcon"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bs5-lightbox@1.8.3/dist/index.bundle.min.js"></script>
    <script src="{{ asset('js/invitation-core.js') }}?v={{ filemtime(public_path('js/invitation-core.js')) }}"></script>
    <script>
      (function () {
        const audio = InvCore.createAudio(document.getElementById('bgMusic'), (playing) => {
          const icon = document.getElementById('audioToggleIcon');
          if (icon) icon.className = playing ? 'bi bi-pause-fill fs-5' : 'bi bi-music-note-beamed';
        });

        window.openPartyPass = function () {
          const gate = document.getElementById('ptGate');
          if (gate) gate.classList.add('is-hidden');
          InvCore.unlockScroll();
          const fab = document.getElementById('audioToggleBtn');
          if (fab) fab.classList.remove('d-none');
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
          frame: document.getElementById('ptVideoFrame'),
          poster: document.getElementById('ptVideoPoster'),
          mount: document.getElementById('ptVideoMount'),
          playBtn: document.getElementById('ptPlayVideoBtn'),
          closeBtn: document.getElementById('ptCloseVideoBtn'),
          onPlay: () => audio.pause(),
        });

        InvCore.initRsvp({
          form: document.getElementById('rsvpForm'),
          counterEl: document.getElementById('msgCharCounter'),
          listEl: document.getElementById('wishesList'),
          scrollBox: document.getElementById('wishesScrollBox'),
          renderCard(d) {
            const card = document.createElement('div');
            card.className = 'pt-wish-item';
            const head = document.createElement('div');
            head.className = 'd-flex justify-content-between align-items-center gap-2 mb-1';
            const nameEl = document.createElement('strong');
            nameEl.className = 'small text-white';
            nameEl.textContent = d.guest_name || 'Guest';
            const badge = document.createElement('span');
            badge.className = 'badge rounded-pill';
            badge.style.background = 'rgba(255,46,147,.32)';
            badge.style.color = '#ffffff';
            badge.textContent = InvCore.attendanceLabel(d.attendance, d.guest_count);
            head.append(nameEl, badge);
            card.appendChild(head);
            if (d.message) {
              const msg = document.createElement('p');
              msg.className = 'small mb-0';
              msg.style.color = 'rgba(248,247,255,.72)';
              msg.textContent = d.message;
              card.appendChild(msg);
            }
            return card;
          },
        });
      })();
    </script>
  </body>
</html>
