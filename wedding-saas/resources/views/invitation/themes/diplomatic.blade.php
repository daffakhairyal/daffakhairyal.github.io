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
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="{{ asset('css/theme-diplomatic.css') }}?v={{ filemtime(public_path('css/theme-diplomatic.css')) }}" />
    <style>:root { --dp-hero-bg: url('{{ $p['heroUrl'] }}'); }</style>
  </head>
  <body class="theme-diplomatic {{ $isDemo ? 'has-demo-bar' : '' }} scroll-locked">

    @if (! $isDemo && ! empty($isOwnerPreview) && $invitation->is_private)
      <div class="owner-preview-pill">
        <i class="bi bi-shield-lock me-1"></i> Mode Privat Aktif (1 Tamu = 1 Perangkat) · Preview Pemilik
      </div>
    @endif

    @if ($isDemo)
      @include('invitation.partials.demo-bar')
    @endif

    <!-- ================= FORMAL CREST COVER GATE ================= -->
    <section id="dpGate" class="dp-gate" aria-label="Undangan Kehormatan">
      <div class="dp-folio">
        <div class="dp-crest"><i class="bi bi-bank2"></i></div>
        <div class="dp-kicker mb-2">Undangan Kehormatan · Formal Invitation</div>
        <h1 class="dp-serif fw-bold mb-1" style="font-size:clamp(1.85rem,4.2vw,2.6rem); color:var(--dp-emerald); line-height:1.15;">
          {{ $invitation->title }}
        </h1>
        @if ($invitation->host_name)
          <div class="small fw-semibold mb-3" style="color:var(--dp-muted);">{{ $invitation->host_name }}</div>
        @endif

        <div class="p-3 my-3 border" style="background:#ffffff; border-color:var(--dp-border)!important;">
          <div class="text-uppercase" style="font-size:.66rem; letter-spacing:.2em; color:var(--dp-muted);">Kepada Yang Terhormat</div>
          <div class="fs-5 fw-bold mt-1" style="color:var(--dp-emerald);">{{ $p['guestDisplay'] }}</div>
          <div class="small mt-1" style="color:var(--dp-muted);">
            {{ $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y') }} · {{ $invitation->event_city ?: 'Jakarta' }}
          </div>
        </div>

        <button type="button" class="dp-btn-emerald w-100" onclick="openDiplomaticFolio()">
          <i class="bi bi-envelope-open-fill"></i>
          <span>Buka Undangan Kehormatan</span>
        </button>
      </div>
    </section>

    <!-- ================= STICKY HEADER ================= -->
    <header class="dp-nav">
      <div class="container d-flex align-items-center justify-content-between gap-3">
        <a href="#top" class="text-decoration-none fw-bold d-flex align-items-center gap-2 flex-shrink-0" style="color:var(--dp-emerald);">
          <i class="bi bi-bank2"></i>
          <span class="small">{{ Str::limit($invitation->host_name ?: $invitation->title, 28) }}</span>
        </a>
        <nav class="dp-nav-links">
          <a class="dp-nav-link" href="#sambutan">Sambutan</a>
          <a class="dp-nav-link" href="#rundown">Susunan Acara</a>
          <a class="dp-nav-link" href="#lokasi">Lokasi &amp; Busana</a>
          @if ($galleries->count() && $invitation->hasFeature('gallery'))
            <a class="dp-nav-link" href="#galeri">Galeri</a>
          @endif
          @if ($invitation->hasFeature('rsvp'))
            <a class="dp-nav-link" href="#rsvp">Konfirmasi RSVP</a>
          @endif
        </nav>
      </div>
    </header>

    <!-- ================= HERO ================= -->
    <section id="top" class="dp-hero">
      <div class="container">
        <div class="row g-5 align-items-center">
          <div class="col-lg-6" data-reveal>
            <div class="dp-kicker mb-2">{{ $invitation->host_name ?: 'Acara Resmi' }}</div>
            <h1 class="dp-serif fw-bold mb-2" style="font-size:clamp(2.3rem,4.8vw,3.5rem); color:var(--dp-emerald); line-height:1.1;">
              {{ $invitation->title }}
            </h1>
            @if ($invitation->event_subtitle)
              <p class="text-secondary mb-3">{{ $invitation->event_subtitle }}</p>
            @endif
            <div class="d-flex flex-wrap gap-3 small fw-semibold" style="color:var(--dp-emerald);">
              <span><i class="bi bi-calendar-event me-1" style="color:var(--dp-gold);"></i>{{ $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y') }}</span>
              <span><i class="bi bi-clock me-1" style="color:var(--dp-gold);"></i>{{ $invitation->akad_time }}</span>
              <span><i class="bi bi-geo-alt me-1" style="color:var(--dp-gold);"></i>{{ $invitation->event_city }}</span>
            </div>
            <div class="dp-countdown">
              <div class="dp-cd-box"><div class="dp-cd-num" data-cd="days">00</div><div class="dp-cd-label">Hari</div></div>
              <div class="dp-cd-box"><div class="dp-cd-num" data-cd="hours">00</div><div class="dp-cd-label">Jam</div></div>
              <div class="dp-cd-box"><div class="dp-cd-num" data-cd="minutes">00</div><div class="dp-cd-label">Menit</div></div>
              <div class="dp-cd-box"><div class="dp-cd-num" data-cd="seconds">00</div><div class="dp-cd-label">Detik</div></div>
            </div>
          </div>
          <div class="col-lg-6" data-reveal data-delay="90">
            <img src="{{ $p['heroUrl'] }}" alt="{{ $invitation->title }}" class="dp-hero-photo" />
          </div>
        </div>
      </div>
    </section>

    <!-- ================= SAMBUTAN ================= -->
    <section id="sambutan" class="dp-section">
      <div class="container">
        <div class="dp-card mx-auto text-center" style="max-width:840px; border-top:3px solid var(--dp-gold);" data-reveal>
          <div class="dp-kicker mb-2">Kata Pengantar Protokoler</div>
          <h2 class="dp-serif fs-1 fw-bold mb-3" style="color:var(--dp-emerald);">Salam Kehormatan</h2>
          <p class="lh-lg text-secondary mb-4">{{ $invitation->opening_quote }}</p>
          <div class="fw-bold" style="color:var(--dp-emerald);">{{ $invitation->host_name }}</div>
          <div class="small text-secondary">{{ $invitation->host_role }}</div>
        </div>

        @if ($hasSpiritual)
          <div class="dp-card mx-auto mt-4 text-center" style="max-width:840px;" data-reveal>
            @if ($invitation->spiritual_title)
              <div class="dp-kicker mb-2">{{ $invitation->spiritual_title }}</div>
            @endif
            @if ($invitation->spiritual_script)
              <p class="fs-4 mb-2" dir="{{ $invitation->spiritual_is_rtl ? 'rtl' : 'ltr' }}" style="font-family:{{ $invitation->spiritual_is_rtl ? '\'Amiri\', serif' : '\'Cormorant Garamond\', serif' }}; line-height:2;">{{ $invitation->spiritual_script }}</p>
            @endif
            @if ($invitation->spiritual_translation)
              <p class="small text-secondary mb-2">“{{ $invitation->spiritual_translation }}”</p>
            @endif
            @if ($invitation->spiritual_source)
              <div class="small fw-bold" style="color:var(--dp-gold);">— {{ $invitation->spiritual_source }}</div>
            @endif
          </div>
        @endif
      </div>
    </section>

    <!-- ================= SUSUNAN ACARA & RUNDOWN ================= -->
    <section id="rundown" class="dp-section dp-section-emerald">
      <div class="container">
        <div class="text-center mb-5" data-reveal>
          <div class="dp-kicker mb-1">Official Programme</div>
          <h2 class="dp-serif display-5 text-white">Jadwal &amp; Susunan Acara</h2>
        </div>

        <div class="row g-4 mb-5">
          <div class="col-md-6" data-reveal>
            <div class="p-4 h-100 border" style="background:rgba(255,255,255,.05); border-color:rgba(184,146,74,.35)!important;">
              <div class="dp-kicker mb-2">Bagian I</div>
              <h3 class="dp-serif fs-2 text-white mb-2">{{ $invitation->akad_title ?: 'Prosesi Utama' }}</h3>
              <div class="small mb-2" style="color:#e8cfa0;">{{ $invitation->akad_date }} · {{ $invitation->akad_time }}</div>
              <p class="small mb-0" style="color:rgba(247,245,240,.78);">{{ $invitation->akad_note }}</p>
            </div>
          </div>
          <div class="col-md-6" data-reveal data-delay="90">
            <div class="p-4 h-100 border" style="background:rgba(255,255,255,.05); border-color:rgba(184,146,74,.35)!important;">
              <div class="dp-kicker mb-2">Bagian II</div>
              <h3 class="dp-serif fs-2 text-white mb-2">{{ $invitation->resepsi_title ?: 'Ramah Tamah' }}</h3>
              <div class="small mb-2" style="color:#e8cfa0;">{{ $invitation->resepsi_date ?: $invitation->akad_date }} · {{ $invitation->resepsi_time }}</div>
              <p class="small mb-0" style="color:rgba(247,245,240,.78);">{{ $invitation->resepsi_note }}</p>
            </div>
          </div>
        </div>

        @if ($agenda->isNotEmpty())
          <div class="d-flex flex-column gap-3 mx-auto" style="max-width:860px;">
            @foreach ($agenda as $idx => $item)
              <div class="dp-agenda-item" data-reveal data-delay="{{ ($idx % 4) * 60 }}">
                <div class="small fw-bold" style="color:#e8cfa0;">{{ $item['time'] ?? '' }}</div>
                <div>
                  <div class="fw-bold text-white">{{ $item['title'] ?? '' }}</div>
                  @if (! empty($item['speaker']))
                    <div class="small mt-1" style="color:#e8cfa0;">{{ $item['speaker'] }}</div>
                  @endif
                  @if (! empty($item['note']))
                    <div class="small mt-1" style="color:rgba(247,245,240,.75);">{{ $item['note'] }}</div>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </section>

    <!-- ================= LOKASI & BUSANA ================= -->
    <section id="lokasi" class="dp-section">
      <div class="container">
        <div class="row g-4">
          @if ($invitation->hasFeature('maps'))
            <div class="col-lg-{{ $hasDresscode ? '6' : '12' }}" data-reveal>
              <div class="dp-card h-100 d-flex flex-column">
                <div class="dp-kicker mb-1">Venue</div>
                <h3 class="dp-serif fs-2 fw-bold mb-2" style="color:var(--dp-emerald);">Tempat Penyelenggaraan</h3>
                <p class="small text-secondary mb-3"><i class="bi bi-geo-alt-fill me-1" style="color:var(--dp-gold);"></i>{{ $invitation->venue_address }}</p>
                @if ($invitation->maps_embed_url)
                  <div class="ratio ratio-16x9 border mb-3">
                    <iframe src="{{ $invitation->maps_embed_url }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta Lokasi"></iframe>
                  </div>
                @endif
                @if ($invitation->maps_url)
                  <div class="mt-auto">
                    <a href="{{ $invitation->maps_url }}" target="_blank" rel="noopener" class="dp-btn-emerald">Petunjuk Arah Maps</a>
                  </div>
                @endif
              </div>
            </div>
          @endif

          @if ($hasDresscode)
            <div class="col-lg-{{ $invitation->hasFeature('maps') ? '6' : '12' }}" data-reveal data-delay="90">
              <div class="dp-card h-100">
                <div class="dp-kicker mb-1">Protocol Attire</div>
                <h3 class="dp-serif fs-2 fw-bold mb-2" style="color:var(--dp-emerald);">{{ $invitation->dresscode_title ?: 'Ketentuan Busana' }}</h3>
                @if ($invitation->dresscode_note)
                  <p class="small text-secondary mb-3">{{ $invitation->dresscode_note }}</p>
                @endif
                @if ($dressColors->isNotEmpty())
                  <div class="d-flex flex-wrap gap-2 mb-4">
                    @foreach ($dressColors as $color)
                      <span class="dp-swatch">
                        <span class="dp-swatch-dot" style="background:{{ $color['hex'] }}"></span>
                        <span>{{ $color['name'] ?? $color['hex'] }}</span>
                      </span>
                    @endforeach
                  </div>
                @endif
                @if ($dressPhotos->isNotEmpty())
                  <div class="row g-2">
                    @foreach ($dressPhotos as $ph)
                      <div class="col-4">
                        <a href="{{ Invitation::resolveAsset($ph['path']) }}" data-toggle="lightbox" data-gallery="dp-dresscode" data-caption="{{ $ph['caption'] ?? 'Busana' }}" class="d-block text-decoration-none">
                          <img src="{{ Invitation::resolveAsset($ph['path']) }}" alt="{{ $ph['caption'] ?? 'Busana' }}" class="w-100" style="aspect-ratio:3/4; object-fit:cover;" />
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

    <!-- ================= SOROTAN, VIDEO & GALERI ================= -->
    @if ($stories->count() && $invitation->hasFeature('story'))
      <section class="dp-section pt-0">
        <div class="container">
          <div class="row g-4">
            @foreach ($stories as $idx => $st)
              <div class="col-md-4" data-reveal data-delay="{{ ($idx % 3) * 70 }}">
                <div class="dp-card p-0 h-100">
                  <img src="{{ $st['photo'] }}" alt="{{ $st['title'] }}" class="w-100" style="aspect-ratio:16/10; object-fit:cover;" />
                  <div class="p-4">
                    <div class="dp-kicker mb-1">{{ $st['date'] }}</div>
                    <h4 class="dp-serif fs-3 fw-bold mb-2" style="color:var(--dp-emerald);">{{ $st['title'] }}</h4>
                    <p class="small text-secondary mb-0">{{ $st['body'] }}</p>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    @if ($invitation->video_youtube_id && $invitation->hasFeature('video'))
      <section class="dp-section pt-0">
        <div class="container">
          <div class="dp-video-frame mx-auto" style="max-width:880px;" id="dpVideoFrame" data-youtube-id="{{ $invitation->video_youtube_id }}" data-reveal>
            <div class="dp-video-poster" id="dpVideoPoster">
              <img src="{{ $p['videoPosterUrl'] }}" alt="Video" />
              <div class="position-relative z-2 text-center px-3">
                <button type="button" id="dpPlayVideoBtn" class="dp-btn-emerald"><i class="bi bi-play-fill"></i> Putar Video Profil</button>
              </div>
            </div>
            <div class="dp-video-mount" id="dpVideoMount"></div>
            <button type="button" id="dpCloseVideoBtn" class="btn btn-sm btn-dark position-absolute top-0 end-0 m-3 z-3 d-none">Tutup</button>
          </div>
        </div>
      </section>
    @endif

    @if ($galleries->count() && $invitation->hasFeature('gallery'))
      <section id="galeri" class="dp-section pt-0">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="dp-kicker mb-1">Documentation</div>
            <h2 class="dp-serif display-5" style="color:var(--dp-emerald);">Galeri Dokumentasi</h2>
          </div>
          <div class="row g-3">
            @foreach ($galleries as $idx => $g)
              <div class="col-6 col-md-3" data-reveal data-delay="{{ ($idx % 4) * 60 }}">
                <a href="{{ $g['url'] }}" data-toggle="lightbox" data-gallery="dp-gallery" data-caption="{{ $g['caption'] }}" class="d-block border p-1 bg-white">
                  <img src="{{ $g['url'] }}" alt="{{ $g['caption'] }}" class="w-100" style="aspect-ratio:4/3; object-fit:cover;" />
                </a>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= RSVP DELEGASI ================= -->
    @if ($invitation->hasFeature('rsvp'))
      <section id="rsvp" class="dp-section pt-0">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="dp-kicker mb-1">Delegate Confirmation</div>
            <h2 class="dp-serif display-5" style="color:var(--dp-emerald);">Konfirmasi Kehadiran Tamu</h2>
          </div>
          <div class="row g-4">
            <div class="col-lg-6" data-reveal>
              <form class="dp-card h-100" id="rsvpForm" method="POST" action="{{ $isDemo ? '#' : route('invitation.rsvp', $invitation->slug) }}" data-is-demo="{{ $isDemo ? '1' : '0' }}">
                @csrf
                <input type="hidden" name="guest_token" value="{{ $guestToken ?? '' }}" />
                <div style="position:absolute;left:-9999px;opacity:0;pointer-events:none;" aria-hidden="true">
                  <input type="text" name="website" tabindex="-1" autocomplete="off" />
                </div>
                <div class="row g-3">
                  <div class="col-12">
                    <label class="form-label small fw-semibold">Nama Lengkap, Gelar &amp; Instansi</label>
                    <input type="text" class="form-control rounded-0" name="guest_name" value="{{ $guestName }}" maxlength="100" required />
                  </div>
                  <div class="col-5">
                    <label class="form-label small fw-semibold">Jumlah Hadir</label>
                    <input type="number" class="form-control rounded-0" name="guest_count" min="1" max="10" value="1" required />
                  </div>
                  <div class="col-7">
                    <label class="form-label small fw-semibold">Status Kehadiran</label>
                    <select name="attendance" class="form-select rounded-0" required>
                      <option value="hadir">Hadir</option>
                      <option value="tidak_hadir">Berhalangan Hadir</option>
                      <option value="ragu">Menunggu Konfirmasi</option>
                    </select>
                  </div>
                  <div class="col-12">
                    <div class="d-flex justify-content-between mb-1">
                      <label class="form-label small fw-semibold mb-0">Ucapan / Catatan Protokoler</label>
                      <span id="msgCharCounter" class="small text-secondary">0 / 400</span>
                    </div>
                    <textarea class="form-control rounded-0" name="message" rows="3" maxlength="400"></textarea>
                  </div>
                  <div class="col-12 d-flex justify-content-between align-items-center pt-1">
                    <span class="small text-secondary"><i class="bi bi-shield-check me-1"></i>Dilindungi anti-spam</span>
                    <button type="submit" class="dp-btn-emerald">Kirim Konfirmasi</button>
                  </div>
                </div>
              </form>
            </div>
            <div class="col-lg-6" data-reveal data-delay="90">
              <div class="dp-card h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                  <strong class="small" style="color:var(--dp-emerald);">Daftar Konfirmasi (<span id="totalWishesCount">{{ $invitation->rsvps->count() }}</span>)</strong>
                  <div class="d-flex gap-1 small">
                    <span class="badge text-bg-success">Hadir: <span id="hadirWishesCount">{{ $hadirTotal }}</span></span>
                    <span class="badge text-bg-secondary">Ragu: <span id="raguWishesCount">{{ $raguTotal }}</span></span>
                    <span class="badge text-bg-light border text-dark">Tidak: <span id="tidakHadirWishesCount">{{ $tidakHadirTotal }}</span></span>
                  </div>
                </div>
                <div class="dp-wishes-scroll flex-grow-1" id="wishesScrollBox">
                  <div id="wishesList">
                    @forelse ($invitation->rsvps as $rsvp)
                      <div class="dp-wish-item">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                          <strong class="small">{{ $rsvp->guest_name }}</strong>
                          <span class="badge rounded-pill text-bg-success">{{ $rsvp->attendance === 'hadir' ? 'Hadir (' . $rsvp->guest_count . ')' : ($rsvp->attendance === 'ragu' ? 'Ragu' : 'Tidak Hadir') }}</span>
                        </div>
                        @if ($rsvp->message)
                          <p class="small text-secondary mb-0">{{ $rsvp->message }}</p>
                        @endif
                      </div>
                    @empty
                      <div id="emptyWishState" class="text-center text-secondary py-4 small">Belum ada konfirmasi tercatat.</div>
                    @endforelse
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    @endif

    <footer class="dp-section-emerald py-5 text-center border-top" style="border-color:rgba(184,146,74,.35)!important;">
      <div class="container">
        <div class="dp-serif fs-3 text-white mb-1">{{ $invitation->title }}</div>
        <div class="small mb-2" style="color:#e8cfa0;">{{ $invitation->host_name }}</div>
        <div class="small" style="color:rgba(247,245,240,.55);">
          Undangan Digital Resmi oleh <a href="{{ route('landing') }}" class="text-decoration-none fw-semibold" style="color:#e8cfa0;">Qavya</a>
        </div>
      </div>
    </footer>

    <audio id="bgMusic" loop preload="none"><source src="{{ $p['musicUrl'] }}" type="audio/mpeg" /></audio>
    <button type="button" id="audioToggleBtn" class="dp-audio-fab d-none" aria-label="Putar/Jeda Musik"><i class="bi bi-music-note-beamed" id="audioToggleIcon"></i></button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bs5-lightbox@1.8.3/dist/index.bundle.min.js"></script>
    <script src="{{ asset('js/invitation-core.js') }}?v={{ filemtime(public_path('js/invitation-core.js')) }}"></script>
    <script>
      (function () {
        const audio = InvCore.createAudio(document.getElementById('bgMusic'), (playing) => {
          const icon = document.getElementById('audioToggleIcon');
          if (icon) icon.className = playing ? 'bi bi-pause-fill fs-5' : 'bi bi-music-note-beamed';
        });
        window.openDiplomaticFolio = function () {
          document.getElementById('dpGate')?.classList.add('is-hidden');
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
          frame: document.getElementById('dpVideoFrame'),
          poster: document.getElementById('dpVideoPoster'),
          mount: document.getElementById('dpVideoMount'),
          playBtn: document.getElementById('dpPlayVideoBtn'),
          closeBtn: document.getElementById('dpCloseVideoBtn'),
          onPlay: () => audio.pause(),
        });
        InvCore.initRsvp({
          form: document.getElementById('rsvpForm'),
          counterEl: document.getElementById('msgCharCounter'),
          listEl: document.getElementById('wishesList'),
          scrollBox: document.getElementById('wishesScrollBox'),
          renderCard(d) {
            const card = document.createElement('div');
            card.className = 'dp-wish-item';
            const head = document.createElement('div');
            head.className = 'd-flex justify-content-between align-items-center mb-1';
            const nm = document.createElement('strong');
            nm.className = 'small';
            nm.textContent = d.guest_name || 'Delegasi';
            const bd = document.createElement('span');
            bd.className = 'badge rounded-pill text-bg-success';
            bd.textContent = InvCore.attendanceLabel(d.attendance, d.guest_count);
            head.append(nm, bd);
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
