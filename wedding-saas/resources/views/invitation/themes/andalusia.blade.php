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
    <link rel="stylesheet" href="{{ asset('css/theme-andalusia.css') }}?v={{ filemtime(public_path('css/theme-andalusia.css')) }}" />
    <style>:root { --an-hero-bg: url('{{ $p['heroUrl'] }}'); }</style>
  </head>
  <body class="theme-andalusia {{ $isDemo ? 'has-demo-bar' : '' }} scroll-locked">

    @if (! $isDemo && ! empty($isOwnerPreview) && $invitation->is_private)
      <div class="owner-preview-pill">
        <i class="bi bi-shield-lock me-1"></i> Mode Privat Aktif (1 Tamu = 1 Perangkat) · Preview Pemilik
      </div>
    @endif

    @if ($isDemo)
      @include('invitation.partials.demo-bar')
    @endif

    <!-- ================= MOORISH ARCH COVER GATE ================= -->
    <section id="anGate" class="an-gate" aria-label="Buka Undangan Tasyakuran Andalusia">
      <div class="an-gate-arch">
        <div class="mb-2" style="color:var(--an-terra); font-size:1.45rem;">
          <i class="bi bi-brightness-high-fill"></i>
        </div>
        <div class="text-uppercase fw-bold small" style="letter-spacing:.2em; color:var(--an-terra);">
          {{ $invitation->title }}
        </div>
        <h1 class="an-serif fw-bold mt-2 mb-1" style="font-size:clamp(2rem,4.6vw,2.85rem); color:var(--an-ink); line-height:1.1;">
          {{ $invitation->host_name ?: $invitation->groom_full_name }}
        </h1>
        @if ($invitation->host_role)
          <div class="small mb-3" style="color:var(--an-muted);">{{ $invitation->host_role }}</div>
        @endif

        <div class="p-3 rounded-4 my-3" style="background:var(--an-warm); border:1px solid var(--an-border);">
          <div class="text-uppercase" style="font-size:.66rem; letter-spacing:.18em; color:var(--an-muted);">Kepada Yth. Bapak/Ibu/Saudara/i</div>
          <div class="fs-5 fw-bold mt-1" style="color:var(--an-terra-deep);">{{ $p['guestDisplay'] }}</div>
          <div class="small mt-1" style="color:var(--an-muted);">{{ $invitation->akad_date ?: $eventDate->translatedFormat('l, d F Y') }}</div>
        </div>

        <button type="button" class="an-btn-terra" onclick="openAndalusiaGate()">
          <i class="bi bi-envelope-open-heart-fill"></i>
          <span>Buka Undangan</span>
        </button>
      </div>
    </section>

    <!-- ================= STICKY HEADER ================= -->
    <header class="an-nav">
      <div class="container d-flex align-items-center justify-content-between gap-3">
        <a href="#top" class="text-decoration-none fw-bold d-flex align-items-center gap-2 flex-shrink-0" style="color:var(--an-terra-deep);">
          <span class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width:30px;height:30px;background:var(--an-terra);color:#fffdf9;">
            <i class="bi bi-moon-stars-fill" style="font-size:.8rem;"></i>
          </span>
          <span class="small">{{ Str::limit($invitation->host_name ?: $invitation->title, 26) }}</span>
        </a>
        <nav class="an-nav-links">
          @if ($hasSpiritual)
            <a class="an-nav-link" href="#doa">Ayat &amp; Doa</a>
          @endif
          <a class="an-nav-link" href="#profil">Profil</a>
          <a class="an-nav-link" href="#jadwal">Jadwal</a>
          <a class="an-nav-link" href="#lokasi">Lokasi</a>
          @if ($galleries->count() && $invitation->hasFeature('gallery'))
            <a class="an-nav-link" href="#galeri">Galeri</a>
          @endif
          @if ($invitation->hasFeature('rsvp'))
            <a class="an-nav-link" href="#rsvp">RSVP &amp; Doa</a>
          @endif
        </nav>
      </div>
    </header>

    <!-- ================= HERO ================= -->
    <section id="top" class="an-hero">
      <div class="container">
        <div class="row g-5 align-items-center">
          <div class="col-lg-7 text-center text-lg-start order-2 order-lg-1" data-reveal>
            <div class="small fw-bold text-uppercase mb-2" style="letter-spacing:.22em; color:var(--an-terra);">{{ $invitation->title }}</div>
            <h1 class="an-serif fw-bold mb-2" style="font-size:clamp(2.5rem,5.4vw,4rem); color:var(--an-ink); line-height:1.08;">
              {{ $invitation->host_name ?: $invitation->groom_full_name }}
            </h1>
            @if ($invitation->host_role)
              <div class="fw-semibold mb-3" style="color:var(--an-olive);">{{ $invitation->host_role }}</div>
            @endif
            @if ($invitation->event_subtitle)
              <p class="mb-3" style="color:var(--an-muted);">{{ $invitation->event_subtitle }}</p>
            @endif
            <div class="d-flex flex-wrap justify-content-center justify-content-lg-start gap-3 small fw-semibold" style="color:var(--an-terra-deep);">
              <span><i class="bi bi-calendar-event me-1"></i>{{ $invitation->akad_date }}</span>
              <span><i class="bi bi-geo-alt me-1"></i>{{ $invitation->event_city }}</span>
            </div>
            <div class="an-countdown">
              <div class="an-cd-box"><div class="an-cd-num" data-cd="days">00</div><div class="an-cd-label">Hari</div></div>
              <div class="an-cd-box"><div class="an-cd-num" data-cd="hours">00</div><div class="an-cd-label">Jam</div></div>
              <div class="an-cd-box"><div class="an-cd-num" data-cd="minutes">00</div><div class="an-cd-label">Menit</div></div>
              <div class="an-cd-box"><div class="an-cd-num" data-cd="seconds">00</div><div class="an-cd-label">Detik</div></div>
            </div>
          </div>
          <div class="col-lg-5 text-center order-1 order-lg-2" data-reveal data-delay="90">
            <img src="{{ $p['heroUrl'] }}" alt="{{ $invitation->title }}" class="an-arch-img" />
          </div>
        </div>
      </div>
    </section>

    <!-- ================= AYAT SUCI & DOA ================= -->
    @if ($hasSpiritual)
      <section id="doa" class="an-section an-section-terra text-center">
        <div class="container" style="max-width:820px;" data-reveal>
          @if ($invitation->spiritual_title)
            <div class="fs-4 mb-3 {{ $invitation->spiritual_is_rtl ? 'an-arabic' : 'an-serif' }}" style="color:#f2d29b;">{{ $invitation->spiritual_title }}</div>
          @endif
          @if ($invitation->spiritual_script)
            <p class="fs-3 mb-3 {{ $invitation->spiritual_is_rtl ? 'an-arabic' : 'an-serif' }}" dir="{{ $invitation->spiritual_is_rtl ? 'rtl' : 'ltr' }}">{{ $invitation->spiritual_script }}</p>
          @endif
          @if ($invitation->spiritual_translation)
            <p class="mb-3" style="color:rgba(253,248,242,.86); line-height:1.85;">“{{ $invitation->spiritual_translation }}”</p>
          @endif
          @if ($invitation->spiritual_source)
            <div class="small fw-bold text-uppercase" style="letter-spacing:.18em; color:#f2d29b;">— {{ $invitation->spiritual_source }} —</div>
          @endif
        </div>
      </section>
    @endif

    <!-- ================= PROFIL ANANDA / TUAN RUMAH ================= -->
    <section id="profil" class="an-section">
      <div class="container">
        <div class="an-card mx-auto text-center" style="max-width:780px;" data-reveal>
          <div class="small fw-bold text-uppercase mb-2" style="letter-spacing:.2em; color:var(--an-terra);">Assalamu’alaikum Wr. Wb.</div>
          <p class="lh-lg mb-4" style="color:var(--an-muted);">{{ $invitation->opening_quote }}</p>
          <hr style="border-color:var(--an-border);" />
          <h2 class="an-serif fw-bold mt-4 mb-1" style="font-size:clamp(2rem,4.5vw,3rem); color:var(--an-terra-deep);">
            {{ $invitation->host_name ?: $invitation->groom_full_name }}
          </h2>
          @if ($invitation->host_role)
            <div class="fw-semibold mb-2" style="color:var(--an-olive);">{{ $invitation->host_role }}</div>
          @endif
          @if ($invitation->groom_bio)
            <p class="small mx-auto mb-0" style="max-width:580px; color:var(--an-muted);">{{ $invitation->groom_bio }}</p>
          @endif
        </div>
      </div>
    </section>

    <!-- ================= JADWAL & SUSUNAN ACARA ================= -->
    <section id="jadwal" class="an-section an-section-warm">
      <div class="container">
        <div class="text-center mb-5" data-reveal>
          <div class="small fw-bold text-uppercase" style="letter-spacing:.2em; color:var(--an-terra);">Rangkaian Tasyakuran</div>
          <h2 class="an-serif fw-bold mt-1" style="font-size:clamp(2rem,4vw,2.9rem);">Waktu &amp; Susunan Acara</h2>
        </div>

        <div class="row g-4 mb-5">
          <div class="col-md-6" data-reveal>
            <div class="an-card h-100 text-center">
              <h3 class="an-serif fs-2 fw-bold" style="color:var(--an-terra-deep);">{{ $invitation->akad_title ?: 'Pengajian & Doa' }}</h3>
              <div class="fw-semibold small mt-2" style="color:var(--an-olive);">{{ $invitation->akad_date }}</div>
              <div class="small fw-bold mb-3" style="color:var(--an-terra);">{{ $invitation->akad_time }}</div>
              <p class="small mb-0" style="color:var(--an-muted);">{{ $invitation->akad_note }}</p>
            </div>
          </div>
          <div class="col-md-6" data-reveal data-delay="90">
            <div class="an-card h-100 text-center">
              <h3 class="an-serif fs-2 fw-bold" style="color:var(--an-terra-deep);">{{ $invitation->resepsi_title ?: 'Ramah Tamah' }}</h3>
              <div class="fw-semibold small mt-2" style="color:var(--an-olive);">{{ $invitation->resepsi_date ?: $invitation->akad_date }}</div>
              <div class="small fw-bold mb-3" style="color:var(--an-terra);">{{ $invitation->resepsi_time }}</div>
              <p class="small mb-0" style="color:var(--an-muted);">{{ $invitation->resepsi_note }}</p>
            </div>
          </div>
        </div>

        @if ($agenda->isNotEmpty())
          <div class="d-flex flex-column gap-3 mx-auto" style="max-width:820px;">
            @foreach ($agenda as $idx => $item)
              <div class="an-agenda-row" data-reveal data-delay="{{ ($idx % 3) * 60 }}">
                <div class="small fw-bold" style="color:var(--an-terra);">{{ $item['time'] ?? '' }}</div>
                <div>
                  <div class="fw-bold">{{ $item['title'] ?? '' }}</div>
                  @if (! empty($item['speaker']))
                    <div class="small fw-semibold" style="color:var(--an-olive);">{{ $item['speaker'] }}</div>
                  @endif
                  @if (! empty($item['note']))
                    <div class="small mt-1" style="color:var(--an-muted);">{{ $item['note'] }}</div>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </section>

    <!-- ================= LOKASI & DRESSCODE ================= -->
    <section id="lokasi" class="an-section">
      <div class="container">
        <div class="row g-4">
          @if ($invitation->hasFeature('maps'))
            <div class="col-lg-{{ $hasDresscode ? '6' : '12' }}" data-reveal>
              <div class="an-card h-100 d-flex flex-column">
                <div class="small fw-bold text-uppercase" style="letter-spacing:.18em; color:var(--an-terra);">Peta Lokasi</div>
                <h3 class="an-serif fs-2 fw-bold mt-1 mb-2">Alamat Kediaman / Gedung</h3>
                <p class="small mb-3" style="color:var(--an-muted);"><i class="bi bi-geo-alt-fill me-1" style="color:var(--an-terra);"></i>{{ $invitation->venue_address }}</p>
                @if ($invitation->maps_embed_url)
                  <div class="ratio ratio-16x9 rounded-4 overflow-hidden border mb-3">
                    <iframe src="{{ $invitation->maps_embed_url }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta Lokasi"></iframe>
                  </div>
                @endif
                @if ($invitation->maps_url)
                  <div class="mt-auto">
                    <a href="{{ $invitation->maps_url }}" target="_blank" rel="noopener" class="an-btn-terra">Buka Google Maps</a>
                  </div>
                @endif
              </div>
            </div>
          @endif

          @if ($hasDresscode)
            <div class="col-lg-{{ $invitation->hasFeature('maps') ? '6' : '12' }}" data-reveal data-delay="90">
              <div class="an-card h-100">
                <div class="small fw-bold text-uppercase" style="letter-spacing:.18em; color:var(--an-terra);">Panduan Busana</div>
                <h3 class="an-serif fs-2 fw-bold mt-1 mb-2">{{ $invitation->dresscode_title ?: 'Dresscode' }}</h3>
                @if ($invitation->dresscode_note)
                  <p class="small mb-3" style="color:var(--an-muted);">{{ $invitation->dresscode_note }}</p>
                @endif
                @if ($dressColors->isNotEmpty())
                  <div class="d-flex flex-wrap gap-2 mb-4">
                    @foreach ($dressColors as $color)
                      <span class="an-swatch">
                        <span class="an-swatch-dot" style="background:{{ $color['hex'] }}"></span>
                        <span>{{ $color['name'] ?? $color['hex'] }}</span>
                      </span>
                    @endforeach
                  </div>
                @endif
                @if ($dressPhotos->isNotEmpty())
                  <div class="row g-2">
                    @foreach ($dressPhotos as $ph)
                      <div class="col-4">
                        <a href="{{ Invitation::resolveAsset($ph['path']) }}" data-toggle="lightbox" data-gallery="an-dresscode" data-caption="{{ $ph['caption'] ?? 'Busana' }}" class="d-block">
                          <img src="{{ Invitation::resolveAsset($ph['path']) }}" alt="{{ $ph['caption'] ?? 'Busana' }}" class="w-100 rounded-3" style="aspect-ratio:3/4; object-fit:cover;" />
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

    <!-- ================= KISAH, VIDEO & GALERI ================= -->
    @if ($stories->count() && $invitation->hasFeature('story'))
      <section class="an-section pt-0">
        <div class="container">
          <div class="row g-4 justify-content-center">
            @foreach ($stories as $idx => $st)
              <div class="col-md-5" data-reveal data-delay="{{ ($idx % 2) * 80 }}">
                <div class="an-card p-0 overflow-hidden h-100">
                  <img src="{{ $st['photo'] }}" alt="{{ $st['title'] }}" class="w-100" style="aspect-ratio:16/10; object-fit:cover;" />
                  <div class="p-4">
                    <div class="small fw-bold mb-1" style="color:var(--an-terra);">{{ $st['date'] }}</div>
                    <h4 class="an-serif fs-3 fw-bold mb-2">{{ $st['title'] }}</h4>
                    <p class="small mb-0" style="color:var(--an-muted);">{{ $st['body'] }}</p>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    @if ($invitation->video_youtube_id && $invitation->hasFeature('video'))
      <section class="an-section pt-0">
        <div class="container">
          <div class="an-video-frame mx-auto" style="max-width:860px;" id="anVideoFrame" data-youtube-id="{{ $invitation->video_youtube_id }}" data-reveal>
            <div class="an-video-poster" id="anVideoPoster">
              <img src="{{ $p['videoPosterUrl'] }}" alt="Video Keluarga" />
              <div class="position-relative z-2 text-center px-3">
                <button type="button" id="anPlayVideoBtn" class="an-btn-terra"><i class="bi bi-play-fill"></i> Putar Video</button>
              </div>
            </div>
            <div class="an-video-mount" id="anVideoMount"></div>
            <button type="button" id="anCloseVideoBtn" class="btn btn-sm btn-dark position-absolute top-0 end-0 m-3 z-3 d-none rounded-pill px-3">Tutup</button>
          </div>
        </div>
      </section>
    @endif

    @if ($galleries->count() && $invitation->hasFeature('gallery'))
      <section id="galeri" class="an-section an-section-warm">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="small fw-bold text-uppercase" style="letter-spacing:.18em; color:var(--an-terra);">Dokumentasi</div>
            <h2 class="an-serif fw-bold mt-1" style="font-size:clamp(2rem,4vw,2.8rem);">Galeri Keluarga</h2>
          </div>
          <div class="row g-3">
            @foreach ($galleries as $idx => $g)
              <div class="col-6 col-md-3" data-reveal data-delay="{{ ($idx % 4) * 60 }}">
                <a href="{{ $g['url'] }}" data-toggle="lightbox" data-gallery="an-gallery" data-caption="{{ $g['caption'] }}" class="d-block">
                  <img src="{{ $g['url'] }}" alt="{{ $g['caption'] }}" class="w-100 rounded-4" style="aspect-ratio:4/3; object-fit:cover;" />
                </a>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <!-- ================= RSVP & TANDA KASIH ================= -->
    @if ($invitation->hasFeature('rsvp'))
      <section id="rsvp" class="an-section">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="small fw-bold text-uppercase" style="letter-spacing:.18em; color:var(--an-terra);">Konfirmasi &amp; Doa</div>
            <h2 class="an-serif fw-bold mt-1" style="font-size:clamp(2rem,4vw,2.8rem);">Kehadiran &amp; Doa Restu</h2>
          </div>
          <div class="row g-4">
            <div class="col-lg-6" data-reveal>
              <form class="an-card h-100" id="rsvpForm" method="POST" action="{{ $isDemo ? '#' : route('invitation.rsvp', $invitation->slug) }}" data-is-demo="{{ $isDemo ? '1' : '0' }}">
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
                    <label class="form-label small fw-semibold">Jumlah Hadir</label>
                    <input type="number" class="form-control" name="guest_count" min="1" max="10" value="1" required />
                  </div>
                  <div class="col-7">
                    <label class="form-label small fw-semibold">Konfirmasi</label>
                    <select name="attendance" class="form-select" required>
                      <option value="hadir">InsyaAllah Hadir</option>
                      <option value="tidak_hadir">Berhalangan Hadir</option>
                      <option value="ragu">Masih Ragu</option>
                    </select>
                  </div>
                  <div class="col-12">
                    <div class="d-flex justify-content-between mb-1">
                      <label class="form-label small fw-semibold mb-0">Untaian Doa</label>
                      <span id="msgCharCounter" class="small text-secondary">0 / 400</span>
                    </div>
                    <textarea class="form-control" name="message" rows="3" maxlength="400"></textarea>
                  </div>
                  <div class="col-12 d-flex justify-content-between align-items-center pt-1">
                    <span class="small text-secondary"><i class="bi bi-shield-check me-1"></i>Anti-spam</span>
                    <button type="submit" class="an-btn-terra">Kirim Doa &amp; RSVP</button>
                  </div>
                </div>
              </form>
            </div>
            <div class="col-lg-6" data-reveal data-delay="90">
              <div class="an-card h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                  <strong class="small" style="color:var(--an-terra-deep);">Doa &amp; Ucapan (<span id="totalWishesCount">{{ $invitation->rsvps->count() }}</span>)</strong>
                  <div class="d-flex gap-1 small">
                    <span class="badge text-bg-success">Hadir: <span id="hadirWishesCount">{{ $hadirTotal }}</span></span>
                    <span class="badge text-bg-secondary">Ragu: <span id="raguWishesCount">{{ $raguTotal }}</span></span>
                    <span class="badge text-bg-light border text-dark">Tidak: <span id="tidakHadirWishesCount">{{ $tidakHadirTotal }}</span></span>
                  </div>
                </div>
                <div class="an-wishes-scroll flex-grow-1" id="wishesScrollBox">
                  <div id="wishesList">
                    @forelse ($invitation->rsvps as $rsvp)
                      <div class="an-wish-item">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                          <strong class="small">{{ $rsvp->guest_name }}</strong>
                          <span class="badge rounded-pill text-bg-success">{{ $rsvp->attendance === 'hadir' ? 'Hadir (' . $rsvp->guest_count . ')' : ($rsvp->attendance === 'ragu' ? 'Ragu' : 'Tidak Hadir') }}</span>
                        </div>
                        @if ($rsvp->message)
                          <p class="small text-secondary mb-0">{{ $rsvp->message }}</p>
                        @endif
                      </div>
                    @empty
                      <div id="emptyWishState" class="text-center text-secondary py-4 small">Belum ada doa tercatat.</div>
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
      <section class="an-section an-section-warm">
        <div class="container">
          <div class="text-center mb-4" data-reveal>
            <div class="small fw-bold text-uppercase" style="letter-spacing:.18em; color:var(--an-terra);">Tanda Kasih</div>
            <h2 class="an-serif fw-bold mt-1" style="font-size:clamp(2rem,4vw,2.8rem);">Amplop &amp; Kado Digital</h2>
          </div>
          <div class="row g-3 justify-content-center">
            @foreach ($invitation->gifts as $gift)
              <div class="col-md-4" data-reveal>
                <div class="an-card text-center h-100">
                  <div class="small fw-bold text-uppercase" style="color:var(--an-terra);">{{ $gift->bank_name }}</div>
                  @if ($gift->account_number)
                    <div class="fs-5 fw-bold my-2">{{ $gift->account_number }}</div>
                  @endif
                  <div class="small text-secondary mb-3">{{ $gift->account_holder }}</div>
                  @if ($gift->qr_image_path)
                    <img src="{{ Invitation::resolveAsset($gift->qr_image_path) }}" alt="QRIS" class="rounded-3 border mb-2" style="max-width:150px;" />
                  @endif
                  @if ($gift->account_number)
                    <div>
                      <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3 copy-account-btn" data-copy="{{ $gift->account_number }}" data-label="{{ $gift->bank_name }}">Salin Nomor</button>
                    </div>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    <footer class="an-section-terra py-5 text-center">
      <div class="container">
        <div class="small mb-1" style="color:#f2d29b;">Wassalamu’alaikum Warahmatullahi Wabarakatuh</div>
        <div class="an-serif fs-2 text-white mb-1">{{ $invitation->host_name ?: $invitation->title }}</div>
        <div class="small" style="color:rgba(253,248,242,.6);">
          Undangan Digital oleh <a href="{{ route('landing') }}" class="text-decoration-none fw-semibold" style="color:#f2d29b;">Qavya</a>
        </div>
      </div>
    </footer>

    <audio id="bgMusic" loop preload="none"><source src="{{ $p['musicUrl'] }}" type="audio/mpeg" /></audio>
    <button type="button" id="audioToggleBtn" class="an-audio-fab d-none" aria-label="Putar/Jeda Musik"><i class="bi bi-music-note-beamed" id="audioToggleIcon"></i></button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bs5-lightbox@1.8.3/dist/index.bundle.min.js"></script>
    <script src="{{ asset('js/invitation-core.js') }}?v={{ filemtime(public_path('js/invitation-core.js')) }}"></script>
    <script>
      (function () {
        const audio = InvCore.createAudio(document.getElementById('bgMusic'), (playing) => {
          const icon = document.getElementById('audioToggleIcon');
          if (icon) icon.className = playing ? 'bi bi-pause-fill fs-5' : 'bi bi-music-note-beamed';
        });
        window.openAndalusiaGate = function () {
          document.getElementById('anGate')?.classList.add('is-hidden');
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
          frame: document.getElementById('anVideoFrame'),
          poster: document.getElementById('anVideoPoster'),
          mount: document.getElementById('anVideoMount'),
          playBtn: document.getElementById('anPlayVideoBtn'),
          closeBtn: document.getElementById('anCloseVideoBtn'),
          onPlay: () => audio.pause(),
        });
        InvCore.initRsvp({
          form: document.getElementById('rsvpForm'),
          counterEl: document.getElementById('msgCharCounter'),
          listEl: document.getElementById('wishesList'),
          scrollBox: document.getElementById('wishesScrollBox'),
          renderCard(d) {
            const card = document.createElement('div');
            card.className = 'an-wish-item';
            const head = document.createElement('div');
            head.className = 'd-flex justify-content-between align-items-center mb-1';
            const nm = document.createElement('strong');
            nm.className = 'small';
            nm.textContent = d.guest_name || 'Tamu';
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
