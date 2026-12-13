<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Katalog Semua {{ count($themes) }} Tema — {{ config('app.name', 'Qavya') }}</title>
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
        background: rgba(243, 239, 231, 0.88);
        backdrop-filter: blur(12px);
        border-bottom: 1px solid var(--hairline);
      }
      .btn-clay {
        background: var(--clay);
        color: #faf6ee;
        border: 1px solid var(--clay);
        border-radius: 999px;
        padding: 0.65rem 1.5rem;
        font-weight: 500;
        transition: all 0.25s ease;
      }
      .btn-clay:hover { background: var(--clay-dark); color: #fff; transform: translateY(-2px); }
      .btn-outline-clay {
        background: transparent;
        color: var(--ink);
        border: 1px solid var(--hairline);
        border-radius: 999px;
        padding: 0.65rem 1.4rem;
        font-weight: 500;
      }
      .btn-outline-clay:hover { border-color: var(--clay); color: var(--clay); }
      .eyebrow {
        font-size: 0.72rem;
        letter-spacing: 0.22em;
        text-transform: uppercase;
        color: var(--clay);
        font-weight: 600;
      }
      .theme-card {
        background: var(--card);
        border: 1px solid var(--hairline);
        border-radius: 22px;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
      }
      .theme-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 18px 38px rgba(36, 32, 29, 0.08);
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
    </style>
  </head>
  <body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg sticky-top nav-glass py-3">
      <div class="container">
        <a class="navbar-brand d-inline-flex align-items-center" href="{{ route('landing') }}">
          @include('partials.qavya-brand', ['size' => 34, 'textClass' => 'fs-3'])
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#themesNav">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="themesNav">
          <ul class="navbar-nav mx-auto gap-lg-3 small fw-medium">
            <li class="nav-item"><a class="nav-link" href="{{ route('landing') }}">← Beranda</a></li>
            <li class="nav-item"><a class="nav-link" href="{{ route('landing') }}#fitur">Fitur</a></li>
            <li class="nav-item"><a class="nav-link active fw-semibold" style="color:var(--clay)" href="{{ route('themes.index') }}">Semua Tema ({{ count($themes) }})</a></li>
            <li class="nav-item"><a class="nav-link" href="{{ route('landing') }}#harga">Paket &amp; Harga</a></li>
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

    <!-- Catalog Header + Filter & Search -->
    <section class="py-5">
      <div class="container">
        <div class="row align-items-end g-3 mb-4">
          <div class="col-lg-7">
            <span class="eyebrow">Katalog Lengkap · {{ count($themes) }} Tema Siap Pakai</span>
            <h1 class="display-5 fst-italic mt-1 mb-2">Desain untuk Setiap Jenis Acara</h1>
            <p class="small mb-0" style="color:var(--muted); max-width:560px;">
              Jelajahi seluruh koleksi tema undangan digital Qavya. Klik <strong>Live Demo</strong> untuk merasakan langsung animasi &amp; tampilannya sebelum memilih.
            </p>
          </div>
          <div class="col-lg-5">
            <div class="input-group">
              <span class="input-group-text bg-white border-end-0 rounded-start-pill ps-3" style="border-color:var(--hairline)">
                <i class="bi bi-search text-muted"></i>
              </span>
              <input
                type="search"
                id="themeSearchInput"
                class="form-control border-start-0 rounded-end-pill py-2"
                style="border-color:var(--hairline)"
                placeholder="Cari tema... (contoh: Islami, Rustic, Marvel, Netflix)"
                aria-label="Cari tema undangan"
              />
            </div>
          </div>
        </div>

        <!-- Category Filter Pills -->
        <div class="d-flex flex-wrap gap-2 mb-4" id="themeFilterBar">
          <button type="button" class="theme-filter-btn {{ $initialCategory === 'all' ? 'is-active' : '' }}" data-filter="all">
            Semua Tema ({{ count($themes) }})
          </button>
          @foreach ($eventTypes as $etKey => $et)
            @php $catCount = collect($themes)->where('category', $etKey)->count(); @endphp
            <button type="button" class="theme-filter-btn {{ $initialCategory === $etKey ? 'is-active' : '' }}" data-filter="{{ $etKey }}">
              <i class="bi {{ $et['icon'] }} me-1"></i>{{ $et['short'] }} ({{ $catCount }})
            </button>
          @endforeach
        </div>

        <!-- All Themes Grid -->
        <div class="row g-4" id="themeCatalogGrid">
          @foreach ($themes as $key => $t)
            @php
              $cat = $t['category'] ?? 'wedding';
              $catMeta = $eventTypes[$cat] ?? $eventTypes['wedding'];
              $searchHaystack = strtolower($key . ' ' . $t['name'] . ' ' . $t['tagline'] . ' ' . $t['badge'] . ' ' . $catMeta['label']);
            @endphp
            <div
              class="col-md-6 col-lg-4 theme-catalog-item {{ ($initialCategory !== 'all' && $initialCategory !== $cat) ? 'd-none' : '' }}"
              data-category="{{ $cat }}"
              data-search="{{ $searchHaystack }}"
            >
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
                  <h2 class="fs-4 fw-semibold mb-1">{{ $t['name'] }}</h2>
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

        <div id="themeEmptyState" class="text-center py-5 d-none">
          <div class="fs-2 mb-2 text-muted"><i class="bi bi-search"></i></div>
          <p class="small text-muted mb-3">Tidak ada tema yang cocok dengan pencarian Anda.</p>
          <button type="button" class="btn btn-outline-clay btn-sm" id="resetThemeSearchBtn">Tampilkan Semua Tema</button>
        </div>
      </div>
    </section>

    <!-- Footer -->
    <footer class="py-4 border-top text-center small mt-4" style="border-color:var(--hairline)!important; color:var(--muted)">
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
        const searchInput = document.getElementById('themeSearchInput');
        const emptyState = document.getElementById('themeEmptyState');
        const resetBtn = document.getElementById('resetThemeSearchBtn');
        let currentFilter = @json($initialCategory);

        function updateGrid() {
          const q = (searchInput?.value || '').trim().toLowerCase();
          let visibleCount = 0;
          items.forEach((card) => {
            const matchCat = currentFilter === 'all' || card.dataset.category === currentFilter;
            const matchSearch = q === '' || (card.dataset.search || '').includes(q);
            const show = matchCat && matchSearch;
            card.classList.toggle('d-none', !show);
            if (show) visibleCount++;
          });
          if (emptyState) {
            emptyState.classList.toggle('d-none', visibleCount > 0);
          }
        }

        btns.forEach((btn) => {
          btn.addEventListener('click', () => {
            currentFilter = btn.dataset.filter || 'all';
            btns.forEach((b) => b.classList.toggle('is-active', b === btn));
            updateGrid();
          });
        });

        if (searchInput) {
          searchInput.addEventListener('input', updateGrid);
        }

        if (resetBtn) {
          resetBtn.addEventListener('click', () => {
            currentFilter = 'all';
            if (searchInput) searchInput.value = '';
            btns.forEach((b) => b.classList.toggle('is-active', b.dataset.filter === 'all'));
            updateGrid();
          });
        }

        updateGrid();
      })();
    </script>
  </body>
</html>
