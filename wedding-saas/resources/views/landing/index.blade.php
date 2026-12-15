<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="google-site-verification" content="googlee740d15b6cefc79f.html" />
    <title>Qavya — Platform Undangan Digital Multi-Acara Estetik</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/qavya-mark.svg') }}" />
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
      .theme-filter-btn {
        border: 1px solid var(--hairline);
        background: var(--card);
        color: var(--ink);
        border-radius: 999px;
        padding: 0.48rem 1.05rem;
        font-size: 0.82rem;
        font-weight: 600;
        transition: all 0.2s ease;
        cursor: pointer;
      }
      .theme-filter-btn:hover,
      .theme-filter-btn.is-active {
        background: var(--clay);
        border-color: var(--clay);
        color: #fff;
      }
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
        <a class="navbar-brand d-inline-flex align-items-center" href="{{ route('landing') }}">
          @include('partials.qavya-brand', ['size' => 34, 'textClass' => 'fs-3'])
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
            <span class="eyebrow d-inline-block mb-2">Platform Undangan Digital Multi-Acara · EO, WO, Korporat &amp; Personal</span>
            <h1 class="display-4 fw-semibold lh-sm mb-3">
              Satu Platform untuk <span class="fst-italic" style="color:var(--clay)">Segala Jenis Undangan</span> Digital
            </h1>
            <p class="mb-4" style="color:var(--muted); font-size:1.02rem; line-height:1.8;">
              Buat dan kelola undangan <strong>Pernikahan, Acara Resmi &amp; Korporat (Summit/Gala/Seminar), Pesta &amp; Ulang Tahun, hingga Aqiqah &amp; Syukuran</strong> dari 1 dashboard—lengkap dengan rundown acara, dresscode, daftar tamu WA 1-klik, mode privat 1 perangkat, dan RSVP real-time.
            </p>
            <div class="d-flex flex-wrap gap-3">
              <a href="{{ route('register') }}" class="btn btn-clay">Mulai Buat Sekarang — Gratis</a>
              <a href="#tema" class="btn btn-outline-clay">
                <i class="bi bi-grid me-1"></i> Jelajahi {{ count($themes) }} Live Demo
              </a>
            </div>
            <div class="d-flex flex-wrap gap-4 mt-4 pt-3 border-top" style="border-color:var(--hairline)!important">
              <div><strong class="fs-5 font-serif">4 Kategori</strong><div class="small" style="color:var(--muted)">Nikah · Resmi · Pesta · Syukuran</div></div>
              <div><strong class="fs-5 font-serif">{{ count($themes) }} Tema</strong><div class="small" style="color:var(--muted)">Siap Pakai &amp; Ganti 1-Klik</div></div>
              <div><strong class="fs-5 font-serif">Mode Privat</strong><div class="small" style="color:var(--muted)">Opsi 1 Device / Rombongan</div></div>
            </div>
          </div>

          <div class="col-lg-6 d-flex justify-content-center">
            <div class="hero-phone-frame">
              <img src="{{ asset('img/japandi-hero.jpg') }}" alt="Preview Japandi Wedding" />
              <div class="hero-phone-overlay">
                <span class="small text-uppercase" style="letter-spacing:0.22em; color:#f2dec5">Live Theme Preview</span>
                <h3 class="font-serif fst-italic fs-2 my-1">Fulan &amp; Fulanah</h3>
                <p class="small opacity-75 mb-3">Kepada Yth. Bapak Daffa Khairy dan Pasangan</p>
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
              ['bi-whatsapp', 'Daftar Tamu & Kirim WA Otomatis', 'Input nama, nomor telepon, dan WhatsApp tamu di dashboard. Kirim undangan personal dengan template sesuai jenis acara dalam 1 klik.'],
              ['bi-list-check', 'Rundown Acara & Our Story Dinamis', 'Tampilkan susunan acara detail (summit, gala, pesta, aqiqah) atau kisah cinta berlatar blur dinamis untuk undangan pernikahan.'],
              ['bi-stars', 'Dresscode, Video & Galeri HD', 'Lengkapi undangan dengan palet warna & foto contoh dresscode, video teaser YouTube, serta galeri foto Lightbox.'],
              ['bi-check2-circle', 'Buku Tamu & RSVP Real-time', 'Tamu bisa konfirmasi kehadiran, jumlah delegasi/pax, dan mengirim ucapan atau doa yang langsung terekap di dashboard.'],
              ['bi-gift', 'Amplop / Kado Digital & QRIS', 'Sertakan nomor rekening bank (BCA, Mandiri, BSI, dll.) dengan tombol salin cepat serta QRIS sesuai kebutuhan acara.'],
              ['bi-palette', count($themes) . ' Tema Multi-Acara Siap Pakai', 'Pilih berbagai tema Pernikahan (termasuk Islami, Rustic, Cat Air, Comic, Minimalis, Editorial, Netflix & Spotify), Resmi/Korporat, Pesta, hingga Syukuran.'],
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
    @php $eventTypes = \App\Models\Invitation::eventTypes(); @endphp
    <section id="tema" class="section-pad">
      <div class="container">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
          <div>
            <span class="eyebrow">Katalog {{ count($themes) }} Tema &amp; Live Demo</span>
            <h2 class="display-6 fst-italic mt-1 mb-0">Desain untuk Setiap Jenis Acara</h2>
          </div>
          <p class="small mb-0" style="color:var(--muted); max-width:440px">Pilih kategori acara di bawah dan klik <strong>Live Demo</strong> untuk mencoba pengalaman undangan secara langsung.</p>
        </div>

        <!-- Category Filter Pills -->
        <div class="d-flex flex-wrap gap-2 mb-4" id="themeFilterBar">
          <button type="button" class="theme-filter-btn is-active" data-filter="all">
            Semua Tema ({{ count($themes) }})
          </button>
          @foreach ($eventTypes as $etKey => $et)
            @php $catCount = collect($themes)->where('category', $etKey)->count(); @endphp
            <button type="button" class="theme-filter-btn" data-filter="{{ $etKey }}">
              <i class="bi {{ $et['icon'] }} me-1"></i>{{ $et['short'] }} ({{ $catCount }})
            </button>
          @endforeach
        </div>

        <div class="row g-4" id="themeCatalogGrid">
          @foreach ($themes as $key => $t)
            @php
              $cat = $t['category'] ?? 'wedding';
              $catMeta = $eventTypes[$cat] ?? $eventTypes['wedding'];
            @endphp
            <div class="col-md-6 col-lg-4 theme-catalog-item {{ $loop->index >= 5 ? 'd-none' : '' }}" data-category="{{ $cat }}">
              <div class="theme-card h-100 d-flex flex-column">
                <div class="theme-thumb">
                  <img src="{{ asset($t['preview_image']) }}" alt="{{ $t['name'] }}" loading="lazy" />
                  <span class="position-absolute top-0 start-0 m-3 badge rounded-pill" style="background:{{ $catMeta['color'] }}; color:#fff;">
                    <i class="bi {{ $catMeta['icon'] }} me-1"></i>{{ $catMeta['short'] }}
                  </span>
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

        <div class="text-center mt-5">
          <a href="{{ route('themes.index') }}" id="seeAllThemesBtn" class="btn btn-clay px-5 py-2.5">
            <i class="bi bi-grid-3x3-gap me-2"></i>Lihat Semua {{ count($themes) }} Tema &amp; Live Demo →
          </a>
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

    <!-- Paket & Harga Dinamis (Dikelola Superadmin + Pembayaran DOKU) -->
    <section id="harga" class="section-pad">
      <div class="container">
        <div class="text-center mb-5">
          <span class="eyebrow">Paket &amp; Penawaran per Pasangan</span>
          @if (! empty($bonusEnabled) && ($freeQuota ?? 0) > 0 && ! empty($bonusSummary['all_have_bonus']))
            <h2 class="display-6 fst-italic mt-1">Promo Gratis {{ $freeQuota }} Pasangan Setelah Transaksi Pertama</h2>
            <p class="small mx-auto" style="color:var(--muted); max-width:600px">
              Pilih paket di bawah &amp; bayar praktis per pasangan lewat <strong>DOKU Checkout</strong> (QRIS &amp; Virtual Account). Setelah transaksi pertama Anda lunas, otomatis dapat <strong>bonus gratis {{ $freeQuota }} undangan pasangan berikutnya</strong>! Daftar pakai kode referral dapat <strong>diskon {{ $referralDiscountPercent ?? 10 }}%</strong>, dan pemberi referral dapat <strong>komisi {{ $affiliateCommissionPercent ?? 10 }}%</strong>.
            </p>
          @elseif (! empty($bonusEnabled) && ($freeQuota ?? 0) > 0)
            <h2 class="display-6 fst-italic mt-1">Pilih Paket Sesuai Kebutuhan Acaramu</h2>
            <p class="small mx-auto" style="color:var(--muted); max-width:620px">
              Bayar praktis per pasangan lewat <strong>DOKU Checkout</strong> (QRIS &amp; Virtual Account). Khusus paket <strong>{{ $bonusSummary['eligible_label'] }}</strong>, otomatis dapat <strong>bonus gratis {{ $freeQuota }} undangan berikutnya</strong> setelah transaksi pertama lunas! Daftar pakai kode referral dapat <strong>diskon {{ $referralDiscountPercent ?? 10 }}%</strong>, dan pemberi referral dapat <strong>komisi {{ $affiliateCommissionPercent ?? 10 }}%</strong>.
            </p>
          @else
            <h2 class="display-6 fst-italic mt-1">Pilih Paket Sesuai Kebutuhan Acaramu</h2>
            <p class="small mx-auto" style="color:var(--muted); max-width:600px">
              Bayar praktis per pasangan lewat <strong>DOKU Checkout</strong> (QRIS &amp; Virtual Account). Daftar pakai kode referral dapat <strong>diskon {{ $referralDiscountPercent ?? 10 }}%</strong>, dan pemberi referral dapat <strong>komisi {{ $affiliateCommissionPercent ?? 10 }}%</strong>.
            </p>
          @endif
        </div>

        <div class="row g-4 justify-content-center">
          @foreach ($packages as $pkg)
            <div class="col-md-4">
              <div class="price-card {{ $pkg->is_featured ? 'price-featured' : '' }} p-4 h-100 d-flex flex-column position-relative">
                @if ($pkg->badge)
                  <span class="badge rounded-pill position-absolute top-0 end-0 m-3" style="background:var(--clay); color:#fff">{{ $pkg->badge }}</span>
                @endif
                <span class="eyebrow">{{ $pkg->name }}</span>
                <h3 class="display-6 fw-semibold my-2">{{ $pkg->formattedPrice() }}</h3>
                <div class="small text-muted mb-2">per pasangan · bayar 1x aktif selamanya</div>
                <p class="small" style="color:var(--muted)">{{ $pkg->description }}</p>
                <ul class="list-unstyled small d-flex flex-column gap-2 my-3 flex-grow-1">
                  @foreach ($pkg->displayFeatures() as $feat)
                    <li class="{{ $feat['enabled'] ? '' : 'text-muted text-decoration-line-through opacity-50' }}">
                      <i class="bi {{ $feat['enabled'] ? 'bi-check2 text-success' : 'bi-x text-muted' }} me-2"></i>{{ $feat['label'] }}
                    </li>
                  @endforeach
                </ul>
                @auth
                  <a href="{{ route('dashboard.invitations', ['package' => $pkg->slug]) }}" class="btn {{ $pkg->is_featured ? 'btn-clay' : 'btn-outline-clay' }} w-100">
                    Pilih Paket {{ $pkg->name }}
                  </a>
                @else
                  <a href="{{ route('register', ['package' => $pkg->slug]) }}" class="btn {{ $pkg->is_featured ? 'btn-clay' : 'btn-outline-clay' }} w-100">
                    Pilih Paket {{ $pkg->name }}
                  </a>
                @endauth
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </section>

    <!-- Footer -->
    <footer class="py-4 border-top text-center small" style="border-color:var(--hairline)!important; color:var(--muted)">
      <div class="container">
        <div class="mb-2">@include('partials.qavya-brand', ['size' => 28, 'textClass' => 'fs-4'])</div>
        <div>&copy; {{ date('Y') }} Qavya — Platform Undangan Digital Multi-Acara.</div>
      </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
      (function () {
        const btns = document.querySelectorAll('.theme-filter-btn');
        const items = document.querySelectorAll('.theme-catalog-item');
        const seeAllBtn = document.getElementById('seeAllThemesBtn');
        const baseThemesUrl = @json(route('themes.index'));
        const MAX_LANDING_THEMES = 5;

        function applyFilter(filter) {
          let shown = 0;
          items.forEach((card) => {
            const matches = filter === 'all' || card.dataset.category === filter;
            const visible = matches && shown < MAX_LANDING_THEMES;
            card.classList.toggle('d-none', !visible);
            if (visible) shown++;
          });
          if (seeAllBtn) {
            seeAllBtn.href = filter === 'all'
              ? baseThemesUrl
              : `${baseThemesUrl}?category=${encodeURIComponent(filter)}`;
          }
        }

        btns.forEach((btn) => {
          btn.addEventListener('click', () => {
            const filter = btn.dataset.filter || 'all';
            btns.forEach((b) => b.classList.toggle('is-active', b === btn));
            applyFilter(filter);
          });
        });

        applyFilter('all');
      })();
    </script>
  </body>
</html>
