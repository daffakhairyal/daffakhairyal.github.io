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
    <link rel="stylesheet" href="{{ asset('css/theme-corporate.css') }}?v={{ filemtime(public_path('css/theme-corporate.css')) }}" />
    <style>:root { --corp-hero-bg: url('{{ $p['heroUrl'] }}'); }</style>
  </head>
  <body class="theme-corporate {{ $isDemo ? 'has-demo-bar' : '' }} scroll-locked">

    @if (! $isDemo && ! empty($isOwnerPreview) && $invitation->is_private)
      <div class="owner-preview-pill">
        <i class="bi bi-shield-lock me-1"></i> Mode Privat Aktif (1 Tamu = 1 Perangkat) · Preview Pemilik
      </div>
    @endif

    @if ($isDemo)
      @include('invitation.partials.demo-bar')
    @endif

    <!-- ================= COVER GATE: OFFICIAL EXECUTIVE INVITATION ================= -->
    <section id="corpGate" class="corp-gate" aria-label="Buka Undangan Resmi">
      <div class="corp-gate-card">
        <div class="corp-seal">
          <i class="bi bi-award-fill"></i>
        </div>
        <div class="corp-kicker">Official Invitation · Undangan Resmi</div>
        <h1 class="corp-gate-title">{{ $invitation->title }}</h1>
        @if ($invitation->host_name)
          <div class="small fw-semibold" style="color:var(--corp-gold-soft)">{{ $invitation->host_name }}</div>
        @endif
        @if ($invitation->event_subtitle)
          <p class="small mb-0 mt-2" style="color:rgba(248,247,244,.75)">{{ $invitation->event_subtitle }}</p>
        @endif

        <div class="corp-guest-box">
          <div class="text-uppercase" style="font-size:.66rem; letter-spacing:.18em; color:rgba(248,247,244,.65)">Kepada Yth.</div>
          <div class="fs-5 fw-bold mt-1 text-white">{{ $p['guestDisplay'] }}</div>
          <div class="small mt-1" style="color:rgba(248,247,244,.65)">
            {{ $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y') }} · {{ $invitation->event_city ?: 'Indonesia' }}
          </div>
        </div>

        <button type="button" class="corp-btn-gold" onclick="openOfficialInvitation()">
          <i class="bi bi-envelope-open-fill"></i>
          <span>Buka Undangan Resmi</span>
        </button>
      </div>
    </section>

    <!-- ================= STICKY HEADER ================= -->
    <header class="corp-nav">
      <div class="container d-flex align-items-center justify-content-between gap-3">
        <a href="#top" class="text-decoration-none text-white fw-bold d-flex align-items-center gap-2 flex-shrink-0">
          <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:30px;height:30px;background:rgba(200,162,83,.2);border:1px solid rgba(200,162,83,.5);color:var(--corp-gold-soft);">
            <i class="bi bi-briefcase-fill" style="font-size:.82rem;"></i>
          </span>
          <span class="small">{{ Str::limit($invitation->host_name ?: $invitation->title, 28) }}</span>
        </a>

        <nav class="corp-nav-links" aria-label="Navigasi Undangan">
          <a class="corp-nav-link" href="#sambutan">Sambutan</a>
          <a class="corp-nav-link" href="#rundown">Rundown</a>
          <a class="corp-nav-link" href="#lokasi">Lokasi &amp; Dresscode</a>
          @if ($stories->count() && $invitation->hasFeature('story'))
            <a class="corp-nav-link" href="#highlights">Highlight</a>
          @endif
          @if ($galleries->count() && $invitation->hasFeature('gallery'))
            <a class="corp-nav-link" href="#galeri">Galeri</a>
          @endif
          @if ($invitation->hasFeature('rsvp'))
            <a class="corp-nav-link" href="#rsvp">RSVP</a>
          @endif
        </nav>
      </div>
    </header>

    <!-- ================= HERO BANNER ================= -->
    <section id="top" class="corp-hero">
      @include('invitation.partials.bg-fader', ['urls' => $p['heroBgUrls'], 'interval' => 5500, 'filter' => 'opacity(0.36)'])
      <div class="corp-hero-scrim"></div>
      <div class="container corp-hero-content">
        <div class="row align-items-center">
          <div class="col-lg-9">
            <div class="corp-kicker">{{ $invitation->host_name ?: 'Official Event' }}</div>
            <h1 class="corp-hero-title">{{ $invitation->title }}</h1>
            @if ($invitation->event_subtitle)
              <p class="lead mb-3" style="color:rgba(248,247,244,.82); max-width:680px;">{{ $invitation->event_subtitle }}</p>
            @endif
            <div class="d-flex flex-wrap gap-3 small" style="color:var(--corp-gold-soft)">
              <span><i class="bi bi-calendar-event me-1"></i>{{ $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y') }}</span>
              <span><i class="bi bi-clock me-1"></i>{{ $invitation->akad_time ?: $eventDate->format('H.i') . ' WIB' }}</span>
              <span><i class="bi bi-geo-alt me-1"></i>{{ $invitation->event_city ?: 'Jakarta, Indonesia' }}</span>
            </div>

            <div class="corp-countdown" id="corpCountdown">
              <div class="corp-cd-box"><div class="corp-cd-num" data-cd="days">00</div><div class="corp-cd-label">Hari</div></div>
              <div class="corp-cd-box"><div class="corp-cd-num" data-cd="hours">00</div><div class="corp-cd-label">Jam</div></div>
              <div class="corp-cd-box"><div class="corp-cd-num" data-cd="minutes">00</div><div class="corp-cd-label">Menit</div></div>
              <div class="corp-cd-box"><div class="corp-cd-num" data-cd="seconds">00</div><div class="corp-cd-label">Detik</div></div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-4">
              @if ($invitation->hasFeature('rsvp'))
                <a href="#rsvp" class="corp-btn-gold">
                  <i class="bi bi-check2-circle"></i> Konfirmasi Kehadiran
                </a>
              @endif
              <a href="#rundown" class="btn btn-outline-light rounded-pill px-4 py-2 fw-semibold">
                Lihat Susunan Acara
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================= SAMBUTAN PENYELENGGARA ================= -->
    <section id="sambutan" class="corp-section">
      <div class="container">
        <div class="row g-4 align-items-center">
          <div class="col-lg-7" data-reveal>
            <div class="corp-kicker" style="color:#9a752a;">Executive Invitation Note</div>
            <h2 class="corp-section-heading mt-1">Sambutan Penyelenggara</h2>
            <div class="corp-divider"></div>
            <p class="fs-6 lh-lg text-secondary mb-4">{{ $invitation->opening_quote }}</p>
            <div class="corp-card d-inline-flex align-items-center gap-3 py-3 px-4">
              <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px;background:var(--corp-navy);color:var(--corp-gold-soft);">
                <i class="bi bi-building-check fs-5"></i>
              </div>
              <div>
                <div class="fw-bold">{{ $invitation->host_name ?: $invitation->groom_full_name }}</div>
                <div class="small text-secondary">{{ $invitation->host_role ?: 'Panitia Penyelenggara Resmi' }}</div>
              </div>
            </div>
          </div>
          <div class="col-lg-5" data-reveal data-delay="120">
            <div class="corp-card p-2">
              <img src="{{ $p['heroUrl'] }}" alt="{{ $invitation->title }}" class="w-100 rounded-3" style="aspect-ratio:4/3; object-fit:cover;" />
            </div>
          </div>
        </div>

        @if ($hasSpiritual)
          <div class="corp-card mt-5 text-center" style="border-color:rgba(200,162,83,.38);" data-reveal>
            @if ($invitation->spiritual_title)
              <div class="corp-kicker mb-2" style="color:#9a752a;">{{ $invitation->spiritual_title }}</div>
            @endif
            @if ($invitation->spiritual_script)
              <p class="fs-4 mb-3 {{ $invitation->spiritual_is_rtl ? 'text-center' : '' }}" dir="{{ $invitation->spiritual_is_rtl ? 'rtl' : 'ltr' }}" style="font-family:{{ $invitation->spiritual_is_rtl ? '\'Amiri\', serif' : '\'Cormorant Garamond\', serif' }}; line-height:2;">
                {{ $invitation->spiritual_script }}
              </p>
            @endif
            @if ($invitation->spiritual_translation)
              <p class="text-secondary mb-2 mx-auto" style="max-width:740px;">“{{ $invitation->spiritual_translation }}”</p>
            @endif
            @if ($invitation->spiritual_source)
              <div class="small fw-bold" style="color:#9a752a;">— {{ $invitation->spiritual_source }}</div>
            @endif
          </div>
        @endif
      </div>
    </section>

    <!-- ================= JADWAL & RUNDOWN ACARA ================= -->
    <section id="rundown" class="corp-section corp-section-dark">
      <div class="container">
        <div class="text-center mb-5" data-reveal>
          <div class="corp-kicker">Schedule &amp; Agenda</div>
          <h2 class="corp-section-heading text-white mt-1">Jadwal &amp; Susunan Acara</h2>
          <div class="corp-divider-center"></div>
        </div>

        <div class="row g-4 mb-5">
          <div class="col-md-6" data-reveal>
            <div class="corp-card-dark h-100">
              <div class="corp-kicker mb-2">Sesi 01</div>
              <h3 class="corp-serif fs-2 text-white mb-2">{{ $invitation->akad_title ?: 'Sesi Pembukaan & Keynote' }}</h3>
              <div class="d-flex flex-column gap-1 small mb-3" style="color:var(--corp-gold-soft)">
                <span><i class="bi bi-calendar3 me-2"></i>{{ $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y') }}</span>
                <span><i class="bi bi-clock me-2"></i>{{ $invitation->akad_time ?: '09.00 – 12.00 WIB' }}</span>
              </div>
              @if ($invitation->akad_note)
                <p class="small mb-0" style="color:rgba(248,247,244,.76)">{{ $invitation->akad_note }}</p>
              @endif
            </div>
          </div>
          <div class="col-md-6" data-reveal data-delay="90">
            <div class="corp-card-dark h-100">
              <div class="corp-kicker mb-2">Sesi 02</div>
              <h3 class="corp-serif fs-2 text-white mb-2">{{ $invitation->resepsi_title ?: 'Gala Dinner & Networking' }}</h3>
              <div class="d-flex flex-column gap-1 small mb-3" style="color:var(--corp-gold-soft)">
                <span><i class="bi bi-calendar3 me-2"></i>{{ $invitation->resepsi_date ?: $invitation->akad_date }}</span>
                <span><i class="bi bi-clock me-2"></i>{{ $invitation->resepsi_time ?: '19.00 – 22.00 WIB' }}</span>
              </div>
              @if ($invitation->resepsi_note)
                <p class="small mb-0" style="color:rgba(248,247,244,.76)">{{ $invitation->resepsi_note }}</p>
              @endif
            </div>
          </div>
        </div>

        @if ($agenda->isNotEmpty())
          <div class="mx-auto" style="max-width:860px;">
            <div class="small text-uppercase fw-bold mb-3" style="letter-spacing:.18em; color:var(--corp-gold-soft);">
              <i class="bi bi-list-check me-2"></i>Rundown Detail
            </div>
            <div class="d-flex flex-column gap-3">
              @foreach ($agenda as $idx => $item)
                <div class="corp-agenda-item" data-reveal data-delay="{{ ($idx % 4) * 60 }}">
                  <div class="corp-agenda-time">{{ $item['time'] ?? '' }}</div>
                  <div>
                    <div class="fw-bold text-white">{{ $item['title'] ?? '' }}</div>
                    @if (! empty($item['speaker']))
                      <div class="small mt-1" style="color:var(--corp-gold-soft)">
                        <i class="bi bi-person-badge me-1"></i>{{ $item['speaker'] }}
                      </div>
                    @endif
                    @if (! empty($item['note']))
                      <div class="small mt-1" style="color:rgba(248,247,244,.7)">{{ $item['note'] }}</div>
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
    <section id="lokasi" class="corp-section">
      <div class="container">
        <div class="row g-4">
          @if ($invitation->hasFeature('maps'))
            <div class="col-lg-{{ $hasDresscode ? '6' : '12' }}" data-reveal>
              <div class="corp-card h-100 d-flex flex-column">
                <div class="corp-kicker" style="color:#9a752a;">Venue &amp; Navigation</div>
                <h3 class="corp-serif fs-2 mt-1 mb-2">Lokasi Penyelenggaraan</h3>
                <p class="text-secondary small mb-3">
                  <i class="bi bi-geo-alt-fill me-1" style="color:#9a752a;"></i>{{ $invitation->venue_address }}
                </p>
                @if ($invitation->maps_embed_url)
                  <div class="ratio ratio-16x9 rounded-3 overflow-hidden border mb-3">
                    <iframe src="{{ $invitation->maps_embed_url }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta Lokasi"></iframe>
                  </div>
                @endif
                @if ($invitation->maps_url)
                  <div class="mt-auto">
                    <a href="{{ $invitation->maps_url }}" target="_blank" rel="noopener" class="corp-btn-outline">
                      <i class="bi bi-map"></i> Buka Petunjuk Arah Google Maps
                    </a>
                  </div>
                @endif
              </div>
            </div>
          @endif

          @if ($hasDresscode)
            <div class="col-lg-{{ $invitation->hasFeature('maps') ? '6' : '12' }}" data-reveal data-delay="90">
              <div class="corp-card h-100">
                <div class="corp-kicker" style="color:#9a752a;">Attire Guide</div>
                <h3 class="corp-serif fs-2 mt-1 mb-2">{{ $invitation->dresscode_title ?: 'Panduan Dresscode' }}</h3>
                @if ($invitation->dresscode_note)
                  <p class="small text-secondary mb-3">{{ $invitation->dresscode_note }}</p>
                @endif
                @if ($dressColors->isNotEmpty())
                  <div class="d-flex flex-wrap gap-2 mb-4">
                    @foreach ($dressColors as $color)
                      <span class="corp-swatch">
                        <span class="corp-swatch-dot" style="background:{{ $color['hex'] }}"></span>
                        <span>{{ $color['name'] ?? $color['hex'] }}</span>
                      </span>
                    @endforeach
                  </div>
                @endif
                @if ($dressPhotos->isNotEmpty())
                  <div class="row g-2">
                    @foreach ($dressPhotos as $ph)
                      <div class="col-4">
                        <a href="{{ \App\Models\Invitation::resolveAsset($ph['path']) }}" data-toggle="lightbox" data-gallery="corp-dresscode" data-caption="{{ $ph['caption'] ?? 'Referensi Dresscode' }}" class="d-block text-decoration-none">
                          <img src="{{ \App\Models\Invitation::resolveAsset($ph['path']) }}" alt="{{ $ph['caption'] ?? 'Dresscode' }}" class="corp-lookbook-img" />
                          @if (! empty($ph['caption']))
                            <div class="text-truncate text-secondary mt-1" style="font-size:.72rem;">{{ $ph['caption'] }}</div>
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

    <!-- ================= EVENT HIGHLIGHTS ================= -->
    @if ($stories->count() && $invitation->hasFeature('story'))
      <section id="highlights" class="corp-section pt-0">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="corp-kicker" style="color:#9a752a;">Key Highlights</div>
            <h2 class="corp-section-heading mt-1">Sorotan Program Utama</h2>
            <div class="corp-divider-center"></div>
          </div>
          <div class="row g-4">
            @foreach ($stories as $idx => $st)
              <div class="col-md-4" data-reveal data-delay="{{ ($idx % 3) * 80 }}">
                <div class="corp-card h-100 p-0 overflow-hidden">
                  <img src="{{ $st['photo'] }}" alt="{{ $st['title'] }}" class="w-100" style="aspect-ratio:16/10; object-fit:cover;" />
                  <div class="p-4">
                    @if ($st['date'])
                      <div class="small fw-bold mb-1" style="color:#9a752a;">{{ $st['date'] }}</div>
                    @endif
                    <h4 class="corp-serif fs-3 mb-2">{{ $st['title'] }}</h4>
                    <p class="small text-secondary mb-0">{{ $st['body'] }}</p>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= VIDEO TEASER ================= -->
    @if ($invitation->video_youtube_id && $invitation->hasFeature('video'))
      <section id="video" class="corp-section corp-section-dark">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="corp-kicker">Official Teaser</div>
            <h2 class="corp-section-heading text-white mt-1">{{ $invitation->video_title ?: 'Event Teaser' }}</h2>
            <div class="corp-divider-center"></div>
          </div>
          <div class="corp-video-frame mx-auto" style="max-width:920px;" id="corpVideoFrame" data-youtube-id="{{ $invitation->video_youtube_id }}" data-reveal>
            <div class="corp-video-poster" id="corpVideoPoster">
              <img src="{{ $p['videoPosterUrl'] }}" alt="Video Teaser" />
              <div class="position-relative z-2 text-center px-3">
                <button type="button" id="corpPlayVideoBtn" class="corp-btn-gold rounded-circle p-0" style="width:74px;height:74px;font-size:1.85rem;" aria-label="Putar Video">
                  <i class="bi bi-play-fill ms-1"></i>
                </button>
                @if ($invitation->video_caption)
                  <div class="small mt-3 text-white-50">{{ $invitation->video_caption }}</div>
                @endif
              </div>
            </div>
            <div class="corp-video-mount" id="corpVideoMount"></div>
            <button type="button" id="corpCloseVideoBtn" class="btn btn-sm btn-dark position-absolute top-0 end-0 m-3 z-3 d-none rounded-pill px-3">
              <i class="bi bi-x-lg me-1"></i>Tutup
            </button>
          </div>
        </div>
      </section>
    @endif

    <!-- ================= GALERI ================= -->
    @if ($galleries->count() && $invitation->hasFeature('gallery'))
      <section id="galeri" class="corp-section">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="corp-kicker" style="color:#9a752a;">Gallery &amp; Venue Preview</div>
            <h2 class="corp-section-heading mt-1">Dokumentasi &amp; Suasana</h2>
            <div class="corp-divider-center"></div>
          </div>
          <div class="row g-3">
            @foreach ($galleries as $idx => $g)
              <div class="col-6 col-md-3" data-reveal data-delay="{{ ($idx % 4) * 60 }}">
                <a href="{{ $g['url'] }}" data-toggle="lightbox" data-gallery="corp-gallery" data-caption="{{ $g['caption'] }}" class="corp-gallery-card d-block text-decoration-none">
                  <div class="overflow-hidden rounded-3">
                    <img src="{{ $g['url'] }}" alt="{{ $g['caption'] }}" class="corp-gallery-img" />
                  </div>
                  @if ($g['caption'])
                    <div class="small text-secondary mt-2 text-truncate">{{ $g['caption'] }}</div>
                  @endif
                </a>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= RSVP EXECUTIVE ================= -->
    @if ($invitation->hasFeature('rsvp'))
      <section id="rsvp" class="corp-section pt-0">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="corp-kicker" style="color:#9a752a;">Attendance Confirmation</div>
            <h2 class="corp-section-heading mt-1">Konfirmasi Kehadiran (RSVP)</h2>
            <div class="corp-divider-center"></div>
          </div>

          <div class="row g-4">
            <div class="col-lg-6" data-reveal>
              <form
                class="corp-card h-100"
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
                    <label for="guest_name" class="form-label small fw-semibold">Nama Lengkap &amp; Instansi</label>
                    <input type="text" class="form-control" id="guest_name" name="guest_name" value="{{ $guestName }}" maxlength="100" placeholder="Contoh: Dr. Hendra Wijaya (PT Nusantara)" required />
                  </div>
                  <div class="col-5">
                    <label for="guest_count" class="form-label small fw-semibold">Jumlah Delegasi</label>
                    <input type="number" class="form-control" id="guest_count" name="guest_count" min="1" max="10" value="1" required />
                  </div>
                  <div class="col-7">
                    <label for="attendance" class="form-label small fw-semibold">Status Kehadiran</label>
                    <select name="attendance" id="attendance" class="form-select" required>
                      <option value="hadir">Hadir</option>
                      <option value="tidak_hadir">Berhalangan Hadir</option>
                      <option value="ragu">Menunggu Konfirmasi</option>
                    </select>
                  </div>
                  <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <label for="message" class="form-label small fw-semibold mb-0">Catatan / Ucapan</label>
                      <span id="msgCharCounter" class="small text-secondary">0 / 400</span>
                    </div>
                    <textarea class="form-control" id="message" name="message" rows="3" maxlength="400" placeholder="Tulis pesan, ucapan, atau kebutuhan khusus (mis. diet/akses)..."></textarea>
                  </div>
                  <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1">
                    <span class="small text-secondary"><i class="bi bi-shield-check me-1"></i>Dilindungi anti-spam</span>
                    <button type="submit" class="corp-btn-gold">
                      <i class="bi bi-send-fill"></i> Kirim Konfirmasi
                    </button>
                  </div>
                </div>
              </form>
            </div>

            <div class="col-lg-6" data-reveal data-delay="100">
              <div class="corp-card h-100 d-flex flex-column">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                  <div class="fw-bold small">
                    <i class="bi bi-people-fill me-1" style="color:#9a752a;"></i>
                    Daftar Konfirmasi (<span id="totalWishesCount">{{ $invitation->rsvps->count() }}</span>)
                  </div>
                  <div class="d-flex gap-2 small">
                    <span class="badge text-bg-success">Hadir: <span id="hadirWishesCount">{{ $hadirTotal }}</span></span>
                    <span class="badge text-bg-secondary">Ragu: <span id="raguWishesCount">{{ $raguTotal }}</span></span>
                    <span class="badge text-bg-light border text-dark">Tidak: <span id="tidakHadirWishesCount">{{ $tidakHadirTotal }}</span></span>
                  </div>
                </div>

                <div class="corp-wishes-scroll flex-grow-1" id="wishesScrollBox">
                  <div id="wishesList">
                    @forelse ($invitation->rsvps as $rsvp)
                      <div class="corp-wish-item">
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
                        Belum ada konfirmasi. Jadilah yang pertama mengonfirmasi kehadiran.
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

    <!-- ================= OPTIONAL DIGITAL CONTRIBUTION / SPONSOR ================= -->
    @if ($invitation->gifts->count() && $invitation->hasFeature('gifts'))
      <section class="corp-section pt-0">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="corp-kicker" style="color:#9a752a;">Digital Contribution</div>
            <h2 class="corp-section-heading mt-1">Informasi Rekening &amp; QRIS</h2>
            <div class="corp-divider-center"></div>
          </div>
          <div class="row g-3 justify-content-center">
            @foreach ($invitation->gifts as $gift)
              <div class="col-md-4" data-reveal>
                <div class="corp-card text-center h-100">
                  <div class="small fw-bold text-uppercase" style="color:#9a752a;">{{ $gift->bank_name }}</div>
                  @if ($gift->account_number)
                    <div class="fs-5 fw-bold my-2">{{ $gift->account_number }}</div>
                  @endif
                  <div class="small text-secondary mb-3">{{ $gift->account_holder }}</div>
                  @if ($gift->qr_image_path)
                    <img src="{{ \App\Models\Invitation::resolveAsset($gift->qr_image_path) }}" alt="QRIS" class="rounded-3 border mb-2" style="max-width:150px;" />
                  @endif
                  @if ($gift->account_number)
                    <div>
                      <button type="button" class="corp-btn-outline copy-account-btn" data-copy="{{ $gift->account_number }}" data-label="{{ $gift->bank_name }}">
                        <i class="bi bi-clipboard"></i> Salin Nomor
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
    <footer class="corp-section-dark py-5 text-center border-top" style="border-color:rgba(200,162,83,.22)!important;">
      <div class="container">
        <div class="corp-serif fs-3 text-white mb-1">{{ $invitation->title }}</div>
        <div class="small mb-3" style="color:var(--corp-gold-soft)">{{ $invitation->host_name }}</div>
        <div class="small" style="color:rgba(248,247,244,.55)">
          Undangan Digital Resmi oleh <a href="{{ route('landing') }}" class="text-decoration-none fw-semibold" style="color:var(--corp-gold-soft)">Qavya</a>
        </div>
      </div>
    </footer>

    <!-- Audio -->
    <audio id="bgMusic" loop preload="none">
      <source src="{{ $p['musicUrl'] }}" type="audio/mpeg" />
    </audio>
    <button type="button" id="audioToggleBtn" class="corp-audio-fab d-none" aria-label="Putar/Jeda Musik">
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

        window.openOfficialInvitation = function () {
          const gate = document.getElementById('corpGate');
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
          frame: document.getElementById('corpVideoFrame'),
          poster: document.getElementById('corpVideoPoster'),
          mount: document.getElementById('corpVideoMount'),
          playBtn: document.getElementById('corpPlayVideoBtn'),
          closeBtn: document.getElementById('corpCloseVideoBtn'),
          onPlay: () => audio.pause(),
        });

        InvCore.initRsvp({
          form: document.getElementById('rsvpForm'),
          counterEl: document.getElementById('msgCharCounter'),
          listEl: document.getElementById('wishesList'),
          scrollBox: document.getElementById('wishesScrollBox'),
          renderCard(d) {
            const card = document.createElement('div');
            card.className = 'corp-wish-item';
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
