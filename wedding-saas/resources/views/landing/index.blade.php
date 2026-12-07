<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ config('app.name', 'UndanganKu') }} — Platform Undangan Pernikahan Digital Estetik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,400;1,500&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <style>
      :root {
        --washi: #f3efe7;
        --sand: #e8e0d2;
        --card: #faf8f4;
        --clay: #9a5a42;
        --clay-dark: #7d4530;
        --clay-soft: #eadcd2;
        --ink: #24201d;
        --muted: #6f655b;
        --hairline: rgba(36, 32, 29, 0.12);
      }
      body {
        font-family: 'Plus Jakarta Sans', sans-serif;
        background: var(--washi);
        color: var(--ink);
      }
      h1, h2, h3, .font-serif { font-family: 'Cormorant Garamond', Georgia, serif; }
      .nav-glass {
        background: rgba(243, 239, 231, 0.86);
        backdrop-filter: blur(12px);
        border-bottom: 1px solid var(--hairline);
      }
      .btn-clay {
        background: var(--clay);
        color: #faf6ee;
        border: 1px solid var(--clay);
        border-radius: 999px;
        padding: 0.7rem 1.6rem;
        font-weight: 500;
        transition: all 0.25s ease;
      }
      .btn-clay:hover { background: var(--clay-dark); color: #fff; transform: translateY(-2px); }
      .btn-outline-clay {
        background: transparent;
        color: var(--ink);
        border: 1px solid var(--hairline);
        border-radius: 999px;
        padding: 0.7rem 1.5rem;
        font-weight: 500;
      }
      .btn-outline-clay:hover { border-color: var(--clay); color: var(--clay); }
      .hero-lp {
        padding: 5.5rem 0 4.5rem;
        position: relative;
        overflow: hidden;
      }
      .hero-phone-frame {
        max-width: 340px;
        border-radius: 190px 190px 26px 26px;
        overflow: hidden;
        border: 8px solid var(--card);
        box-shadow: 0 24px 60px rgba(36, 32, 29, 0.18);
        position: relative;
      }
      .hero-phone-frame img {
        width: 100%;
        height: 450px;
        object-fit: cover;
      }
      .hero-phone-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(24,18,14,0.2), rgba(24,18,14,0.78));
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        padding: 1.8rem;
        color: #faf6ee;
        text-align: center;
      }
      .feature-card, .theme-card, .price-card {
        background: var(--card);
        border: 1px solid var(--hairline);
        border-radius: 22px;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
      }
      .feature-card:hover, .theme-card:hover, .price-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 18px 38px rgba(36, 32, 29, 0.08);
      }
      .feature-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        background: var(--clay-soft);
        color: var(--clay);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
      }
      .theme-thumb {
        height: 230px;
        overflow: hidden;
        border-radius: 20px 20px 0 0;
        position: relative;
      }
      .theme-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.6s ease;
      }
      .theme-card:hover .theme-thumb img { transform: scale(1.06); }
      .eyebrow {
        font-size: 0.72rem;
        letter-spacing: 0.22em;
        text-transform: uppercase;
        color: var(--clay);
        font-weight: 600;
      }
      .section-pad { padding: 5rem 0; }
      .price-featured {
        border: 2px solid var(--clay);
        background: #fffdf9;
      }
    </style>
  </head>
  <body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg sticky-top nav-glass py-3">
      <div class="container">
        <a class="navbar-brand font-serif fst-italic fs-3 fw-semibold" href="{{ route('landing') }}" style="color:var(--ink)">
          Undangan<span style="color:var(--clay)">Ku</span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#lpNav">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="lpNav">
          <ul class="navbar-nav mx-auto gap-lg-3 small fw-medium">
            <li class="nav-item"><a class="nav-link" href="#fitur">Fitur</a></li>
            <li class="nav-item"><a class="nav-link" href="#tema">Katalog Tema</a></li>
            <li class="nav-item"><a class="nav-link" href="#cara-kerja">Cara Kerja</a></li>
            <li class="nav-item"><a class="nav-link" href="#harga">Paket</a></li>
          </ul>
          <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0">
            @auth
              <a href="{{ route('dashboard.index') }}" class="btn btn-clay btn-sm px-4">Masuk Dashboard →</a>
            @else
              <a href="{{ route('login') }}" class="btn btn-outline-clay btn-sm px-3">Masuk</a>
              <a href="{{ route('register') }}" class="btn btn-clay btn-sm px-4">Buat Undangan</a>
            @endauth
          </div>
        </div>
      </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-lp">
      <div class="container">
        <div class="row align-items-center g-5">
          <div class="col-lg-6">
            <span class="eyebrow d-inline-block mb-2">Platform Undangan Digital · Untuk WO, EO, MUA &amp; Pasangan</span>
            <h1 class="display-4 fw-semibold lh-sm mb-3">
              Kelola Banyak Undangan <span class="fst-italic" style="color:var(--clay)">Estetik &amp; Interaktif</span> dari 1 Dashboard
            </h1>
            <p class="mb-4" style="color:var(--muted); font-size:1.02rem; line-height:1.8;">
              Dirancang khusus untuk <strong>Wedding Organizer (WO), EO, MUA, Vendor</strong>, maupun pasangan. Satu akun bisa membuat dan mengelola banyak undangan klien—lengkap dengan daftar tamu WA otomatis, mode privat 1 perangkat, video prewed, Our Story berlatar blur, dan rekap RSVP.
            </p>
            <div class="d-flex flex-wrap gap-3">
              <a href="{{ route('register') }}" class="btn btn-clay">Mulai Buat Sekarang — Gratis</a>
              <a href="{{ route('demo.show', 'japandi') }}" class="btn btn-outline-clay">
                <i class="bi bi-play-circle me-1"></i> Lihat Live Demo
              </a>
            </div>
            <div class="d-flex flex-wrap gap-4 mt-4 pt-3 border-top" style="border-color:var(--hairline)!important">
              <div><strong class="fs-5 font-serif">Multi-Klien</strong><div class="small" style="color:var(--muted)">1 Akun Banyak Pasangan</div></div>
              <div><strong class="fs-5 font-serif">{{ count($themes) }} Tema</strong><div class="small" style="color:var(--muted)">Siap Pakai &amp; Ganti 1-Klik</div></div>
              <div><strong class="fs-5 font-serif">Mode Privat</strong><div class="small" style="color:var(--muted)">Opsi 1 Device / Rombongan</div></div>
            </div>
          </div>

          <div class="col-lg-6 d-flex justify-content-center">
            <div class="hero-phone-frame">
              <img src="{{ asset('img/japandi-hero.jpg') }}" alt="Preview Japandi Wedding" />
              <div class="hero-phone-overlay">
                <span class="small text-uppercase" style="letter-spacing:0.22em; color:#f2dec5">Live Theme Preview</span>
                <h3 class="font-serif fst-italic fs-2 my-1">Daffa &amp; Diva</h3>
                <p class="small opacity-75 mb-3">Kepada Yth. Bapak Budi Santoso dan Pasangan</p>
                <a href="{{ route('demo.show', 'japandi') }}" class="btn btn-sm rounded-pill px-4 fw-semibold mx-auto" style="background:#faf6ee; color:#24201d;">
                  Buka Live Demo →
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Fitur Unggulan -->
    <section id="fitur" class="section-pad" style="background:var(--sand)">
      <div class="container">
        <div class="text-center mb-5">
          <span class="eyebrow">Semua yang Kamu Butuhkan</span>
          <h2 class="display-6 fst-italic mt-1">Fitur Lengkap Siap Pakai</h2>
        </div>

        <div class="row g-4">
          @php
            $features = [
              ['bi-whatsapp', 'Daftar Tamu & Kirim WA Otomatis', 'Input nama, nomor telepon, dan WhatsApp tamu di dashboard. Kirim undangan personal dengan nama tamu otomatis dalam 1 klik.'],
              ['bi-images', 'Our Story Berlatar Blur Dinamis', 'Ceritakan kisah cinta dari pertama bertemu hingga lamaran dengan efek pergantian foto background blur yang romantis.'],
              ['bi-film', 'Video Pre-Wedding & Galeri Lightbox', 'Sematkan film pre-wedding YouTube (musik latar otomatis jeda saat diputar) serta galeri foto berbingkai lengkung.'],
              ['bi-check2-circle', 'Buku Tamu & RSVP Real-time', 'Tamu bisa konfirmasi hadir/tidak hadir, jumlah tamu, dan mengirim doa langsung masuk ke rekap dashboard Anda.'],
              ['bi-gift', 'Amplop Digital & Salin Rekening', 'Sertakan nomor rekening bank (BCA, Mandiri, dll.) dengan tombol salin cepat serta QRIS / Saweria.'],
              ['bi-palette', 'Ganti Tema Kapan Saja', 'Pilih 7 tema premium (Japandi, Royal Javanese, Botanical Sage, Bali Sunset, Celestial, ala Netflix & ala Spotify) tanpa mengisi ulang data.'],
            ];
          @endphp
          @foreach ($features as [$icon, $title, $desc])
            <div class="col-md-6 col-lg-4">
              <div class="feature-card p-4 h-100">
                <div class="feature-icon mb-3"><i class="bi {{ $icon }}"></i></div>
                <h3 class="fs-4 fw-semibold mb-2">{{ $title }}</h3>
                <p class="small mb-0" style="color:var(--muted); line-height:1.7">{{ $desc }}</p>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </section>

    <!-- Katalog Tema & Preview Demo -->
    <section id="tema" class="section-pad">
      <div class="container">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-5">
          <div>
            <span class="eyebrow">Katalog Tema &amp; Live Demo</span>
            <h2 class="display-6 fst-italic mt-1 mb-0">Coba Langsung Desain Favoritmu</h2>
          </div>
          <p class="small mb-0" style="color:var(--muted); max-width:420px">Klik <strong>Live Demo</strong> untuk merasakan animasi, musik latar, video, dan pergantian background Our Story secara langsung.</p>
        </div>

        <div class="row g-4">
          @foreach ($themes as $key => $t)
            <div class="col-md-6 col-lg-4">
              <div class="theme-card h-100 d-flex flex-column">
                <div class="theme-thumb">
                  <img src="{{ asset($t['preview_image']) }}" alt="{{ $t['name'] }}" />
                  <span class="position-absolute top-0 end-0 m-3 badge rounded-pill" style="background:rgba(24,18,14,0.78); color:#f2dec5;">{{ $t['badge'] }}</span>
                </div>
                <div class="p-4 flex-grow-1 d-flex flex-column">
                  <div class="d-flex align-items-center gap-1 mb-2">
                    @foreach ($t['swatches'] as $hex)
                      <span class="rounded-circle border" style="width:14px;height:14px;display:inline-block;background:{{ $hex }}"></span>
                    @endforeach
                  </div>
                  <h3 class="fs-4 fw-semibold mb-1">{{ $t['name'] }}</h3>
                  <p class="small flex-grow-1 mb-3" style="color:var(--muted)">{{ $t['tagline'] }}</p>
                  <div class="d-flex gap-2">
                    <a href="{{ route('demo.show', $key) }}" class="btn btn-outline-clay btn-sm flex-fill">Live Demo</a>
                    <a href="{{ route('register', ['theme' => $key]) }}" class="btn btn-clay btn-sm flex-fill">Pilih Tema</a>
                  </div>
                </div>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </section>

    <!-- Cara Kerja -->
    <section id="cara-kerja" class="section-pad" style="background:var(--sand)">
      <div class="container">
        <div class="text-center mb-5">
          <span class="eyebrow">Mudah &amp; Cepat</span>
          <h2 class="display-6 fst-italic mt-1">3 Langkah Membuat Undanganmu</h2>
        </div>
        <div class="row g-4 text-center">
          <div class="col-md-4">
            <div class="feature-card p-4 h-100">
              <div class="font-serif fst-italic display-5" style="color:var(--clay)">01</div>
              <h3 class="fs-4 mt-2">Daftar &amp; Pilih Tema</h3>
              <p class="small mb-0" style="color:var(--muted)">Buat akun gratis dalam 30 detik. Template undangan awal langsung disiapkan otomatis untuk Anda.</p>
            </div>
          </div>
          <div class="col-md-4">
            <div class="feature-card p-4 h-100">
              <div class="font-serif fst-italic display-5" style="color:var(--clay)">02</div>
              <h3 class="fs-4 mt-2">Isi Konten &amp; Daftar Tamu</h3>
              <p class="small mb-0" style="color:var(--muted)">Lengkapi biodata mempelai, jadwal akad &amp; resepsi, foto prewed, video, hingga list nama &amp; nomor WA tamu.</p>
            </div>
          </div>
          <div class="col-md-4">
            <div class="feature-card p-4 h-100">
              <div class="font-serif fst-italic display-5" style="color:var(--clay)">03</div>
              <h3 class="fs-4 mt-2">Sebarkan &amp; Pantau RSVP</h3>
              <p class="small mb-0" style="color:var(--muted)">Kirim link personal via WhatsApp 1-klik dan pantau rekap kehadiran serta doa tamu di dashboard.</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Paket Komersial (Tanpa Payment Gateway) -->
    <section id="harga" class="section-pad">
      <div class="container">
        <div class="text-center mb-5">
          <span class="eyebrow">Paket &amp; Penawaran</span>
          <h2 class="display-6 fst-italic mt-1">Pilih Paket Sesuai Kebutuhan Acaramu</h2>
          <p class="small mx-auto" style="color:var(--muted); max-width:520px">Semua fitur dapat langsung dicoba melalui dashboard. Aktivasi paket atau custom domain dapat dilakukan langsung bersama tim kami.</p>
        </div>

        <div class="row g-4 justify-content-center">
          <div class="col-md-4">
            <div class="price-card p-4 h-100 d-flex flex-column">
              <span class="eyebrow">Starter</span>
              <h3 class="display-6 fw-semibold my-2">Gratis</h3>
              <p class="small" style="color:var(--muted)">Cocok untuk mencoba membuat &amp; meninjau undangan digitalmu.</p>
              <ul class="list-unstyled small d-flex flex-column gap-2 my-3 flex-grow-1">
                <li><i class="bi bi-check2 text-success me-2"></i>Akses Dashboard Editor Lengkap</li>
                <li><i class="bi bi-check2 text-success me-2"></i>5 Pilihan Tema Premium</li>
                <li><i class="bi bi-check2 text-success me-2"></i>Daftar Tamu &amp; Kirim WA Personal</li>
                <li><i class="bi bi-check2 text-success me-2"></i>Buku Tamu &amp; Rekap RSVP</li>
              </ul>
              <a href="{{ route('register') }}" class="btn btn-outline-clay w-100">Coba Sekarang</a>
            </div>
          </div>

          <div class="col-md-4">
            <div class="price-card price-featured p-4 h-100 d-flex flex-column position-relative">
              <span class="badge rounded-pill position-absolute top-0 end-0 m-3" style="background:var(--clay); color:#fff">Paling Diminati</span>
              <span class="eyebrow">Signature</span>
              <h3 class="display-6 fw-semibold my-2">Rp 149rb</h3>
              <p class="small" style="color:var(--muted)">Paket lengkap untuk hari pernikahan tanpa batas tamu.</p>
              <ul class="list-unstyled small d-flex flex-column gap-2 my-3 flex-grow-1">
                <li><i class="bi bi-check2 text-success me-2"></i>Semua Fitur Starter</li>
                <li><i class="bi bi-check2 text-success me-2"></i>Unlimited Tamu &amp; Import Massal</li>
                <li><i class="bi bi-check2 text-success me-2"></i>Video Pre-Wedding &amp; Galeri HD</li>
                <li><i class="bi bi-check2 text-success me-2"></i>Custom Musik MP3 &amp; Amplop Digital</li>
              </ul>
              <a href="{{ route('register') }}" class="btn btn-clay w-100">Mulai Paket Signature</a>
            </div>
          </div>

          <div class="col-md-4">
            <div class="price-card p-4 h-100 d-flex flex-column">
              <span class="eyebrow">Exclusive</span>
              <h3 class="display-6 fw-semibold my-2">Rp 299rb</h3>
              <p class="small" style="color:var(--muted)">Terima beres dibantu setup penuh &amp; custom domain sendiri.</p>
              <ul class="list-unstyled small d-flex flex-column gap-2 my-3 flex-grow-1">
                <li><i class="bi bi-check2 text-success me-2"></i>Semua Fitur Signature</li>
                <li><i class="bi bi-check2 text-success me-2"></i>Bantuan Input Data &amp; Foto Penuh</li>
                <li><i class="bi bi-check2 text-success me-2"></i>Prioritas Custom Warna / Font</li>
                <li><i class="bi bi-check2 text-success me-2"></i>Dukungan Teknis Hingga Hari H</li>
              </ul>
              <a href="{{ route('register') }}" class="btn btn-outline-clay w-100">Daftar &amp; Konsultasi</a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Footer -->
    <footer class="py-4 border-top text-center small" style="border-color:var(--hairline)!important; color:var(--muted)">
      <div class="container">
        <div class="font-serif fst-italic fs-4 mb-1" style="color:var(--ink)">Undangan<span style="color:var(--clay)">Ku</span></div>
        <div>&copy; {{ date('Y') }} Platform Undangan Pernikahan Digital.</div>
      </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>
