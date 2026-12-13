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
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Cormorant+Garamond:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="{{ asset('css/theme-syukuran.css') }}?v={{ filemtime(public_path('css/theme-syukuran.css')) }}" />
    <style>:root { --sy-hero-bg: url('{{ $p['heroUrl'] }}'); }</style>
  </head>
  <body class="theme-syukuran {{ $isDemo ? 'has-demo-bar' : '' }} scroll-locked">

    @if (! $isDemo && ! empty($isOwnerPreview) && $invitation->is_private)
      <div class="owner-preview-pill">
        <i class="bi bi-shield-lock me-1"></i> Mode Privat Aktif (1 Tamu = 1 Perangkat) · Preview Pemilik
      </div>
    @endif

    @if ($isDemo)
      @include('invitation.partials.demo-bar')
    @endif

    <!-- ================= SERENE ARCHED COVER GATE ================= -->
    <section id="syGate" class="sy-gate" aria-label="Buka Undangan Tasyakuran">
      <div class="sy-gate-arch">
        <div class="mb-2" style="color:var(--sy-gold); font-size:1.5rem;">
          <i class="bi bi-moon-stars-fill"></i>
        </div>
        <div class="text-uppercase fw-bold small" style="letter-spacing:.2em; color:var(--sy-emerald);">
          {{ $invitation->title }}
        </div>
        <h1 class="sy-serif fw-bold mt-2 mb-1" style="font-size:clamp(2rem,4.6vw,2.85rem); color:var(--sy-emerald-deep); line-height:1.1;">
          {{ $invitation->host_name ?: $invitation->groom_full_name }}
        </h1>
        @if ($invitation->host_role)
          <div class="small mb-3" style="color:var(--sy-muted);">{{ $invitation->host_role }}</div>
        @endif

        <div class="p-3 rounded-4 my-3" style="background:var(--sy-surface); border:1px solid var(--sy-border);">
          <div class="text-uppercase" style="font-size:.66rem; letter-spacing:.18em; color:var(--sy-muted);">Kepada Yth. Bapak/Ibu/Saudara/i</div>
          <div class="fs-5 fw-bold mt-1" style="color:var(--sy-emerald-deep);">{{ $p['guestDisplay'] }}</div>
          <div class="small mt-1" style="color:var(--sy-muted);">
            {{ $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y') }}
          </div>
        </div>

        <button type="button" class="sy-btn-emerald" onclick="openSyukuranInvitation()">
          <i class="bi bi-envelope-open-heart-fill"></i>
          <span>Buka Undangan</span>
        </button>
      </div>
    </section>

    <!-- ================= STICKY HEADER ================= -->
    <header class="sy-nav">
      <div class="container d-flex align-items-center justify-content-between gap-3">
        <a href="#top" class="text-decoration-none fw-bold d-flex align-items-center gap-2 flex-shrink-0" style="color:var(--sy-emerald-deep);">
          <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:30px;height:30px;background:var(--sy-emerald);color:#fbf9f5;">
            <i class="bi bi-moon-stars-fill" style="font-size:.8rem;"></i>
          </span>
          <span class="small">{{ Str::limit($invitation->host_name ?: $invitation->title, 26) }}</span>
        </a>

        <nav class="sy-nav-links" aria-label="Navigasi Syukuran">
          @if ($hasSpiritual)
            <a class="sy-nav-link" href="#doa">Ayat &amp; Doa</a>
          @endif
          <a class="sy-nav-link" href="#profil">Profil</a>
          <a class="sy-nav-link" href="#jadwal">Jadwal</a>
          <a class="sy-nav-link" href="#lokasi">Lokasi</a>
          @if ($galleries->count() && $invitation->hasFeature('gallery'))
            <a class="sy-nav-link" href="#galeri">Galeri</a>
          @endif
          @if ($invitation->hasFeature('rsvp'))
            <a class="sy-nav-link" href="#rsvp">RSVP &amp; Doa</a>
          @endif
        </nav>
      </div>
    </header>

    <!-- ================= HERO ================= -->
    <section id="top" class="sy-hero">
      <div class="container">
        <div class="row g-5 align-items-center">
          <div class="col-lg-5 text-center" data-reveal>
            <img src="{{ $p['heroUrl'] }}" alt="{{ $invitation->title }}" class="sy-arch-photo" />
          </div>
          <div class="col-lg-7 text-center text-lg-start" data-reveal data-delay="90">
            <div class="small fw-bold text-uppercase mb-2" style="letter-spacing:.22em; color:var(--sy-gold);">
              {{ $invitation->title }}
            </div>
            <h1 class="sy-serif fw-bold mb-2" style="font-size:clamp(2.5rem,5.4vw,4rem); color:var(--sy-emerald-deep); line-height:1.08;">
              {{ $invitation->host_name ?: $invitation->groom_full_name }}
            </h1>
            @if ($invitation->host_role)
              <div class="fw-semibold mb-3" style="color:var(--sy-emerald);">{{ $invitation->host_role }}</div>
            @endif
            @if ($invitation->event_subtitle)
              <p class="mb-3" style="color:var(--sy-muted);">{{ $invitation->event_subtitle }}</p>
            @endif
            <div class="d-flex flex-wrap justify-content-center justify-content-lg-start gap-3 small fw-semibold" style="color:var(--sy-emerald-deep);">
              <span><i class="bi bi-calendar-event me-1" style="color:var(--sy-gold);"></i>{{ $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y') }}</span>
              <span><i class="bi bi-geo-alt me-1" style="color:var(--sy-gold);"></i>{{ $invitation->event_city ?: 'Indonesia' }}</span>
            </div>

            <div class="sy-countdown">
              <div class="sy-cd-box"><div class="sy-cd-num" data-cd="days">00</div><div class="sy-cd-label">Hari</div></div>
              <div class="sy-cd-box"><div class="sy-cd-num" data-cd="hours">00</div><div class="sy-cd-label">Jam</div></div>
              <div class="sy-cd-box"><div class="sy-cd-num" data-cd="minutes">00</div><div class="sy-cd-label">Menit</div></div>
              <div class="sy-cd-box"><div class="sy-cd-num" data-cd="seconds">00</div><div class="sy-cd-label">Detik</div></div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= AYAT SUCI & DOA KEBERKAHAN ================= -->
    @if ($hasSpiritual)
      <section id="doa" class="sy-section sy-section-emerald">
        <div class="container">
          <div class="sy-spiritual-card" data-reveal>
            @if ($invitation->spiritual_title)
              <div class="fs-4 mb-3 {{ $invitation->spiritual_is_rtl ? 'sy-arabic' : 'sy-serif' }}" style="color:var(--sy-gold-soft);">
                {{ $invitation->spiritual_title }}
              </div>
            @endif
            @if ($invitation->spiritual_script)
              <p class="fs-3 mb-3 {{ $invitation->spiritual_is_rtl ? 'sy-arabic' : 'sy-serif' }}" dir="{{ $invitation->spiritual_is_rtl ? 'rtl' : 'ltr' }}">
                {{ $invitation->spiritual_script }}
              </p>
            @endif
            @if ($invitation->spiritual_translation)
              <p class="mb-3 mx-auto" style="max-width:680px; color:rgba(251,249,245,.86); line-height:1.8;">
                “{{ $invitation->spiritual_translation }}”
              </p>
            @endif
            @if ($invitation->spiritual_source)
              <div class="small fw-bold text-uppercase" style="letter-spacing:.16em; color:var(--sy-gold-soft);">
                — {{ $invitation->spiritual_source }}
              </div>
            @endif
          </div>
        </div>
      </section>
    @endif

    <!-- ================= PROFIL ANANDA / TUAN RUMAH ================= -->
    <section id="profil" class="sy-section">
      <div class="container">
        <div class="sy-card mx-auto text-center" style="max-width:780px;" data-reveal>
          <div class="small fw-bold text-uppercase mb-2" style="letter-spacing:.2em; color:var(--sy-gold);">Assalamu’alaikum Wr. Wb.</div>
          <p class="lh-lg mb-4" style="color:var(--sy-muted);">{{ $invitation->opening_quote }}</p>
          <hr class="my-4" style="border-color:var(--sy-border);" />
          <h2 class="sy-serif fw-bold mb-1" style="font-size:clamp(2rem,4.5vw,3rem); color:var(--sy-emerald-deep);">
            {{ $invitation->host_name ?: $invitation->groom_full_name }}
          </h2>
          @if ($invitation->host_role)
            <div class="fw-semibold mb-2" style="color:var(--sy-emerald);">{{ $invitation->host_role }}</div>
          @elseif ($invitation->groomParentsLine())
            <div class="fw-semibold mb-2" style="color:var(--sy-emerald);">{{ $invitation->groomParentsLine() }}</div>
          @endif
          @if ($invitation->groom_bio)
            <p class="small mx-auto mb-0" style="max-width:580px; color:var(--sy-muted);">{{ $invitation->groom_bio }}</p>
          @endif
        </div>
      </div>
    </section>

    <!-- ================= JADWAL & SUSUNAN ACARA ================= -->
    <section id="jadwal" class="sy-section sy-section-tinted">
      <div class="container">
        <div class="text-center mb-5" data-reveal>
          <div class="small fw-bold text-uppercase" style="letter-spacing:.2em; color:var(--sy-gold);">Waktu &amp; Rangkaian</div>
          <h2 class="sy-serif fw-bold mt-1" style="font-size:clamp(2rem,4vw,2.9rem); color:var(--sy-emerald-deep);">Jadwal Tasyakuran</h2>
        </div>

        <div class="row g-4 mb-5">
          <div class="col-md-6" data-reveal>
            <div class="sy-card h-100 text-center">
              <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background:rgba(47,93,80,.1);color:var(--sy-emerald);">
                <i class="bi bi-book-half fs-4"></i>
              </div>
              <h3 class="sy-serif fs-2 fw-bold" style="color:var(--sy-emerald-deep);">{{ $invitation->akad_title ?: 'Pengajian & Doa' }}</h3>
              <div class="fw-semibold small mt-2" style="color:var(--sy-emerald);">{{ $invitation->akad_date }}</div>
              <div class="small mb-3" style="color:var(--sy-gold); font-weight:700;">{{ $invitation->akad_time }}</div>
              <p class="small mb-0" style="color:var(--sy-muted);">{{ $invitation->akad_note }}</p>
            </div>
          </div>
          <div class="col-md-6" data-reveal data-delay="90">
            <div class="sy-card h-100 text-center">
              <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:52px;height:52px;background:rgba(198,156,84,.16);color:#9a732a;">
                <i class="bi bi-cup-hot-fill fs-4"></i>
              </div>
              <h3 class="sy-serif fs-2 fw-bold" style="color:var(--sy-emerald-deep);">{{ $invitation->resepsi_title ?: 'Ramah Tamah' }}</h3>
              <div class="fw-semibold small mt-2" style="color:var(--sy-emerald);">{{ $invitation->resepsi_date ?: $invitation->akad_date }}</div>
              <div class="small mb-3" style="color:var(--sy-gold); font-weight:700;">{{ $invitation->resepsi_time }}</div>
              <p class="small mb-0" style="color:var(--sy-muted);">{{ $invitation->resepsi_note }}</p>
            </div>
          </div>
        </div>

        @if ($agenda->isNotEmpty())
          <div class="mx-auto" style="max-width:820px;">
            <div class="text-center small fw-bold text-uppercase mb-3" style="letter-spacing:.18em; color:var(--sy-emerald);">Susunan Acara</div>
            <div class="d-flex flex-column gap-3">
              @foreach ($agenda as $idx => $item)
                <div class="sy-agenda-row" data-reveal data-delay="{{ ($idx % 3) * 60 }}">
                  <div class="small fw-bold" style="color:var(--sy-emerald);">{{ $item['time'] ?? '' }}</div>
                  <div>
                    <div class="fw-bold" style="color:var(--sy-emerald-deep);">{{ $item['title'] ?? '' }}</div>
                    @if (! empty($item['speaker']))
                      <div class="small" style="color:var(--sy-gold); font-weight:600;">{{ $item['speaker'] }}</div>
                    @endif
                    @if (! empty($item['note']))
                      <div class="small mt-1" style="color:var(--sy-muted);">{{ $item['note'] }}</div>
                    @endif
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        @endif
      </div>
    </section>

    <!-- ================= LOKASI & DRESSCODE ================= -->
    <section id="lokasi" class="sy-section">
      <div class="container">
        <div class="row g-4">
          @if ($invitation->hasFeature('maps'))
            <div class="col-lg-{{ $hasDresscode ? '6' : '12' }}" data-reveal>
              <div class="sy-card h-100 d-flex flex-column">
                <div class="small fw-bold text-uppercase" style="letter-spacing:.18em; color:var(--sy-gold);">Lokasi Acara</div>
                <h3 class="sy-serif fs-2 fw-bold mt-1 mb-2" style="color:var(--sy-emerald-deep);">Peta &amp; Alamat</h3>
                <p class="small mb-3" style="color:var(--sy-muted);">
                  <i class="bi bi-geo-alt-fill me-1" style="color:var(--sy-emerald);"></i>{{ $invitation->venue_address }}
                </p>
                @if ($invitation->maps_embed_url)
                  <div class="ratio ratio-16x9 rounded-4 overflow-hidden border mb-3">
                    <iframe src="{{ $invitation->maps_embed_url }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta Lokasi Syukuran"></iframe>
                  </div>
                @endif
                @if ($invitation->maps_url)
                  <div class="mt-auto">
                    <a href="{{ $invitation->maps_url }}" target="_blank" rel="noopener" class="sy-btn-emerald">
                      <i class="bi bi-map-fill"></i> Petunjuk Arah Google Maps
                    </a>
                  </div>
                @endif
              </div>
            </div>
          @endif

          @if ($hasDresscode)
            <div class="col-lg-{{ $invitation->hasFeature('maps') ? '6' : '12' }}" data-reveal data-delay="90">
              <div class="sy-card h-100">
                <div class="small fw-bold text-uppercase" style="letter-spacing:.18em; color:var(--sy-gold);">Panduan Busana</div>
                <h3 class="sy-serif fs-2 fw-bold mt-1 mb-2" style="color:var(--sy-emerald-deep);">{{ $invitation->dresscode_title ?: 'Dresscode' }}</h3>
                @if ($invitation->dresscode_note)
                  <p class="small mb-3" style="color:var(--sy-muted);">{{ $invitation->dresscode_note }}</p>
                @endif
                @if ($dressColors->isNotEmpty())
                  <div class="d-flex flex-wrap gap-2 mb-4">
                    @foreach ($dressColors as $color)
                      <span class="sy-swatch">
                        <span class="sy-swatch-dot" style="background:{{ $color['hex'] }}"></span>
                        <span>{{ $color['name'] ?? $color['hex'] }}</span>
                      </span>
                    @endforeach
                  </div>
                @endif
                @if ($dressPhotos->isNotEmpty())
                  <div class="row g-2">
                    @foreach ($dressPhotos as $ph)
                      <div class="col-4">
                        <a href="{{ \App\Models\Invitation::resolveAsset($ph['path']) }}" data-toggle="lightbox" data-gallery="sy-dresscode" data-caption="{{ $ph['caption'] ?? 'Referensi Busana' }}" class="d-block text-decoration-none">
                          <img src="{{ \App\Models\Invitation::resolveAsset($ph['path']) }}" alt="{{ $ph['caption'] ?? 'Dresscode' }}" class="w-100 rounded-3" style="aspect-ratio:3/4; object-fit:cover;" />
                          @if (! empty($ph['caption']))
                            <div class="text-truncate mt-1" style="font-size:.72rem; color:var(--sy-muted);">{{ $ph['caption'] }}</div>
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

    <!-- ================= KISAH & MAKNA ================= -->
    @if ($stories->count() && $invitation->hasFeature('story'))
      <section class="sy-section pt-0">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="small fw-bold text-uppercase" style="letter-spacing:.18em; color:var(--sy-gold);">Untaian Cerita</div>
            <h2 class="sy-serif fw-bold mt-1" style="font-size:clamp(2rem,4vw,2.8rem); color:var(--sy-emerald-deep);">Kisah &amp; Harapan</h2>
          </div>
          <div class="row g-4 justify-content-center">
            @foreach ($stories as $idx => $st)
              <div class="col-md-5" data-reveal data-delay="{{ ($idx % 2) * 90 }}">
                <div class="sy-card h-100 p-0 overflow-hidden">
                  <img src="{{ $st['photo'] }}" alt="{{ $st['title'] }}" class="w-100" style="aspect-ratio:16/10; object-fit:cover;" />
                  <div class="p-4">
                    @if ($st['date'])
                      <div class="small fw-bold mb-1" style="color:var(--sy-gold);">{{ $st['date'] }}</div>
                    @endif
                    <h4 class="sy-serif fs-3 fw-bold mb-2" style="color:var(--sy-emerald-deep);">{{ $st['title'] }}</h4>
                    <p class="small mb-0" style="color:var(--sy-muted);">{{ $st['body'] }}</p>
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
      <section class="sy-section pt-0">
        <div class="container">
          <div class="sy-video-frame mx-auto" style="max-width:860px;" id="syVideoFrame" data-youtube-id="{{ $invitation->video_youtube_id }}" data-reveal>
            <div class="sy-video-poster" id="syVideoPoster">
              <img src="{{ $p['videoPosterUrl'] }}" alt="Video Keluarga" />
              <div class="position-relative z-2 text-center px-3 text-white">
                <button type="button" id="syPlayVideoBtn" class="sy-btn-emerald rounded-circle p-0" style="width:72px;height:72px;font-size:1.85rem;" aria-label="Putar Video">
                  <i class="bi bi-play-fill ms-1"></i>
                </button>
                <div class="fw-bold mt-3">{{ $invitation->video_title ?: 'Momen Hangat Keluarga' }}</div>
              </div>
            </div>
            <div class="sy-video-mount" id="syVideoMount"></div>
            <button type="button" id="syCloseVideoBtn" class="btn btn-sm btn-dark position-absolute top-0 end-0 m-3 z-3 d-none rounded-pill px-3">
              <i class="bi bi-x-lg me-1"></i>Tutup
            </button>
          </div>
        </div>
      </section>
    @endif

    @if ($galleries->count() && $invitation->hasFeature('gallery'))
      <section id="galeri" class="sy-section sy-section-tinted">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="small fw-bold text-uppercase" style="letter-spacing:.18em; color:var(--sy-gold);">Dokumentasi</div>
            <h2 class="sy-serif fw-bold mt-1" style="font-size:clamp(2rem,4vw,2.8rem); color:var(--sy-emerald-deep);">Galeri Keluarga</h2>
          </div>
          <div class="row g-3">
            @foreach ($galleries as $idx => $g)
              <div class="col-6 col-md-3" data-reveal data-delay="{{ ($idx % 4) * 60 }}">
                <a href="{{ $g['url'] }}" data-toggle="lightbox" data-gallery="sy-gallery" data-caption="{{ $g['caption'] }}" class="d-block text-decoration-none">
                  <img src="{{ $g['url'] }}" alt="{{ $g['caption'] }}" class="w-100 rounded-4" style="aspect-ratio:4/3; object-fit:cover;" />
                </a>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= RSVP & DOA RESTU ================= -->
    @if ($invitation->hasFeature('rsvp'))
      <section id="rsvp" class="sy-section">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="small fw-bold text-uppercase" style="letter-spacing:.18em; color:var(--sy-gold);">Konfirmasi &amp; Doa</div>
            <h2 class="sy-serif fw-bold mt-1" style="font-size:clamp(2rem,4vw,2.8rem); color:var(--sy-emerald-deep);">Kehadiran &amp; Doa Restu</h2>
          </div>

          <div class="row g-4">
            <div class="col-lg-6" data-reveal>
              <form
                class="sy-card h-100"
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
                    <label for="guest_name" class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" class="form-control" id="guest_name" name="guest_name" value="{{ $guestName }}" maxlength="100" placeholder="Nama Bapak/Ibu/Saudara/i" required />
                  </div>
                  <div class="col-5">
                    <label for="guest_count" class="form-label small fw-semibold">Jumlah Hadir</label>
                    <input type="number" class="form-control" id="guest_count" name="guest_count" min="1" max="10" value="1" required />
                  </div>
                  <div class="col-7">
                    <label for="attendance" class="form-label small fw-semibold">Konfirmasi</label>
                    <select name="attendance" id="attendance" class="form-select" required>
                      <option value="hadir">InsyaAllah Hadir</option>
                      <option value="tidak_hadir">Berhalangan Hadir</option>
                      <option value="ragu">Masih Ragu</option>
                    </select>
                  </div>
                  <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <label for="message" class="form-label small fw-semibold mb-0">Untaian Doa &amp; Ucapan</label>
                      <span id="msgCharCounter" class="small text-secondary">0 / 400</span>
                    </div>
                    <textarea class="form-control" id="message" name="message" rows="3" maxlength="400" placeholder="Tuliskan doa terbaik bagi keluarga & buah hati..."></textarea>
                  </div>
                  <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1">
                    <span class="small text-secondary"><i class="bi bi-shield-check me-1"></i>Dilindungi anti-spam</span>
                    <button type="submit" class="sy-btn-emerald">
                      <i class="bi bi-send-fill"></i> Kirim Doa &amp; RSVP
                    </button>
                  </div>
                </div>
              </form>
            </div>

            <div class="col-lg-6" data-reveal data-delay="90">
              <div class="sy-card h-100 d-flex flex-column">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                  <div class="fw-bold small" style="color:var(--sy-emerald-deep);">
                    <i class="bi bi-chat-heart-fill me-1" style="color:var(--sy-emerald);"></i>
                    Doa &amp; Ucapan (<span id="totalWishesCount">{{ $invitation->rsvps->count() }}</span>)
                  </div>
                  <div class="d-flex gap-2 small">
                    <span class="badge text-bg-success">Hadir: <span id="hadirWishesCount">{{ $hadirTotal }}</span></span>
                    <span class="badge text-bg-secondary">Ragu: <span id="raguWishesCount">{{ $raguTotal }}</span></span>
                    <span class="badge text-bg-light border text-dark">Tidak: <span id="tidakHadirWishesCount">{{ $tidakHadirTotal }}</span></span>
                  </div>
                </div>

                <div class="sy-wishes-scroll flex-grow-1" id="wishesScrollBox">
                  <div id="wishesList">
                    @forelse ($invitation->rsvps as $rsvp)
                      <div class="sy-wish-item">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                          <strong class="small">{{ $rsvp->guest_name }}</strong>
                          <span class="badge rounded-pill {{ $rsvp->attendance === 'hadir' ? 'text-bg-success' : ($rsvp->attendance === 'ragu' ? 'text-bg-warning' : 'text-bg-secondary') }}">
                            {{ $rsvp->attendance === 'hadir' ? 'Hadir (' . $rsvp->guest_count . ')' : ($rsvp->attendance === 'ragu' ? 'Ragu' : 'Tidak Hadir') }}
                          </span>
                        </div>
                        @if ($rsvp->message)
                          <p class="small text-secondary mb-0">{{ $rsvp->message }}</p>
                        @endif
                      </div>
                    @empty
                      <div id="emptyWishState" class="text-center text-secondary py-4 small">
                        Belum ada doa &amp; ucapan. Jadilah yang pertama mendoakan.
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

    <!-- ================= TANDA KASIH DIGITAL ================= -->
    @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
      <section class="sy-section sy-section-tinted">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="small fw-bold text-uppercase" style="letter-spacing:.18em; color:var(--sy-gold);">Tanda Kasih</div>
            <h2 class="sy-serif fw-bold mt-1" style="font-size:clamp(2rem,4vw,2.8rem); color:var(--sy-emerald-deep);">Amplop &amp; Kado Digital</h2>
          </div>
          <div class="row g-3 justify-content-center">
            @foreach ($invitation->gifts as $gift)
              <div class="col-md-4" data-reveal>
                <div class="sy-card text-center h-100">
                  <div class="small fw-bold text-uppercase" style="color:var(--sy-emerald);">{{ $gift->bank_name }}</div>
                  @if ($gift->account_number)
                    <div class="fs-5 fw-bold my-2" style="color:var(--sy-emerald-deep);">{{ $gift->account_number }}</div>
                  @endif
                  <div class="small text-secondary mb-3">{{ $gift->account_holder }}</div>
                  @if ($gift->qr_image_path)
                    <img src="{{ \App\Models\Invitation::resolveAsset($gift->qr_image_path) }}" alt="QRIS" class="rounded-3 border mb-2" style="max-width:150px;" />
                  @endif
                  @if ($gift->account_number)
                    <div>
                      <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 copy-account-btn" data-copy="{{ $gift->account_number }}" data-label="{{ $gift->bank_name }}">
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
    <footer class="sy-section-emerald py-5 text-center">
      <div class="container">
        <div class="small mb-2" style="color:var(--sy-gold-soft);">Wassalamu’alaikum Warahmatullahi Wabarakatuh</div>
        <div class="sy-serif fs-2 text-white mb-1">{{ $invitation->host_name ?: $invitation->title }}</div>
        <div class="small mb-3" style="color:rgba(251,249,245,.75);">{{ $invitation->host_role }}</div>
        <div class="small" style="color:rgba(251,249,245,.55);">
          Undangan Digital oleh <a href="{{ route('landing') }}" class="text-decoration-none fw-semibold" style="color:var(--sy-gold-soft);">Qavya</a>
        </div>
      </div>
    </footer>

    <audio id="bgMusic" loop preload="none">
      <source src="{{ $p['musicUrl'] }}" type="audio/mpeg" />
    </audio>
    <button type="button" id="audioToggleBtn" class="sy-audio-fab d-none" aria-label="Putar/Jeda Musik">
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

        window.openSyukuranInvitation = function () {
          const gate = document.getElementById('syGate');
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
          frame: document.getElementById('syVideoFrame'),
          poster: document.getElementById('syVideoPoster'),
          mount: document.getElementById('syVideoMount'),
          playBtn: document.getElementById('syPlayVideoBtn'),
          closeBtn: document.getElementById('syCloseVideoBtn'),
          onPlay: () => audio.pause(),
        });

        InvCore.initRsvp({
          form: document.getElementById('rsvpForm'),
          counterEl: document.getElementById('msgCharCounter'),
          listEl: document.getElementById('wishesList'),
          scrollBox: document.getElementById('wishesScrollBox'),
          renderCard(d) {
            const card = document.createElement('div');
            card.className = 'sy-wish-item';
            const badgeCls = d.attendance === 'hadir' ? 'text-bg-success' : (d.attendance === 'ragu' ? 'text-bg-warning' : 'text-bg-secondary');
            const head = document.createElement('div');
            head.className = 'd-flex justify-content-between align-items-center gap-2 mb-1';
            const nameEl = document.createElement('strong');
            nameEl.className = 'small';
            nameEl.textContent = d.guest_name || 'Tamu';
            const badge = document.createElement('span');
            badge.className = 'badge rounded-pill ' + badgeCls;
            badge.textContent = InvCore.attendanceLabel(d.attendance, d.guest_count);
            head.append(nameEl, badge);
            card.appendChild(head);
            if (d.message) {
              const msg = document.createElement('p');
              msg.className = 'small text-secondary mb-0';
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
