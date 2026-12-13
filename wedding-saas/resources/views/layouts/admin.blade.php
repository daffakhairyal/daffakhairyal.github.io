<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>@yield('title', 'Superadmin') — {{ config('app.name', 'Qavya') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/qavya-mark.svg') }}" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <style>
      :root {
        --adm-bg: #f3f1ec;
        --adm-sidebar: #1b1715;
        --adm-accent: #c88d55;
        --adm-clay: #9a5a42;
        --adm-clay-dark: #7d4530;
        --adm-border: rgba(36, 32, 29, 0.1);
      }
      body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--adm-bg); color: #24201d; }
      .font-serif { font-family: 'Cormorant Garamond', Georgia, serif; }
      .adm-shell { min-height: 100vh; display: flex; }
      .adm-sidebar { width: 264px; background: var(--adm-sidebar); color: #f6f1ea; flex-shrink: 0; display: flex; flex-direction: column; }
      .adm-nav-link {
        display: flex; align-items: center; justify-content: space-between; gap: 0.65rem;
        padding: 0.72rem 0.95rem; border-radius: 12px; color: rgba(246,241,234,0.74);
        text-decoration: none; font-size: 0.87rem; font-weight: 500; transition: all 0.2s ease;
      }
      .adm-nav-link:hover { background: rgba(255,255,255,0.08); color: #fff; }
      .adm-nav-link.is-active { background: var(--adm-clay); color: #fff; }
      .adm-main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
      .adm-topbar { background: rgba(255,255,255,0.9); backdrop-filter: blur(10px); border-bottom: 1px solid var(--adm-border); }
      .adm-card { background: #fff; border: 1px solid var(--adm-border); border-radius: 16px; }
      .btn-clay { background: var(--adm-clay); color: #fff; border: 1px solid var(--adm-clay); border-radius: 10px; font-weight: 500; }
      .btn-clay:hover { background: var(--adm-clay-dark); color: #fff; }
      @media (max-width: 991.98px) { .adm-sidebar { display: none; } }
    </style>
  </head>
  <body>
    <div class="adm-shell">
      <aside class="adm-sidebar p-3">
        <div class="px-2 py-2 mb-3 border-bottom" style="border-color:rgba(255,255,255,0.12)!important;">
          <a href="{{ route('admin.dashboard') }}" class="text-decoration-none d-inline-block mb-1">
            @include('partials.qavya-brand', ['variant' => 'dark', 'size' => 34, 'textClass' => 'fs-3'])
          </a>
          <div class="small" style="color:var(--adm-accent); font-size:0.72rem; letter-spacing:0.12em; text-transform:uppercase;">
            <i class="bi bi-shield-check me-1"></i>Superadmin Panel
          </div>
        </div>

        <nav class="d-flex flex-column gap-1 flex-grow-1">
          <a href="{{ route('admin.dashboard') }}" class="adm-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
            <span><i class="bi bi-speedometer2 me-2"></i>Ringkasan</span>
          </a>
          <a href="{{ route('admin.users') }}" class="adm-nav-link {{ request()->routeIs('admin.users*') ? 'is-active' : '' }}">
            <span><i class="bi bi-person-lines-fill me-2"></i>Daftar User</span>
          </a>
          <a href="{{ route('admin.packages') }}" class="adm-nav-link {{ request()->routeIs('admin.packages*') ? 'is-active' : '' }}">
            <span><i class="bi bi-box-seam me-2"></i>Paket &amp; Harga</span>
          </a>
          <a href="{{ route('admin.bonus-promo') }}" class="adm-nav-link {{ request()->routeIs('admin.bonus-promo*') ? 'is-active' : '' }}">
            <span><i class="bi bi-gift-fill me-2"></i>Bonus Gratis Pasangan</span>
          </a>
          <a href="{{ route('admin.discounts') }}" class="adm-nav-link {{ request()->routeIs('admin.discounts*') ? 'is-active' : '' }}">
            <span><i class="bi bi-ticket-perforated me-2"></i>Diskon &amp; Voucher</span>
          </a>
          <a href="{{ route('admin.orders') }}" class="adm-nav-link {{ request()->routeIs('admin.orders*') ? 'is-active' : '' }}">
            <span><i class="bi bi-receipt me-2"></i>Transaksi DOKU</span>
          </a>
          <a href="{{ route('admin.affiliates') }}" class="adm-nav-link {{ request()->routeIs('admin.affiliates*') ? 'is-active' : '' }}">
            <span><i class="bi bi-people-fill me-2"></i>Affiliate &amp; Komisi</span>
          </a>
          <a href="{{ route('admin.settings') }}" class="adm-nav-link {{ request()->routeIs('admin.settings*') ? 'is-active' : '' }}">
            <span><i class="bi bi-sliders me-2"></i>Pengaturan &amp; DOKU</span>
          </a>

          <hr style="border-color:rgba(255,255,255,0.14);" class="my-3" />

          <a href="{{ route('dashboard.invitations') }}" class="adm-nav-link">
            <span><i class="bi bi-collection me-2"></i>Workspace User</span>
          </a>
          <a href="{{ route('landing') }}" target="_blank" class="adm-nav-link">
            <span><i class="bi bi-globe me-2"></i>Lihat Landing Page</span>
          </a>
        </nav>

        <div class="pt-3 border-top" style="border-color:rgba(255,255,255,0.12)!important;">
          <div class="px-2 mb-2">
            <div class="small fw-semibold text-truncate">{{ auth()->user()->name }}</div>
            <div class="text-truncate" style="font-size:0.74rem; color:rgba(255,255,255,0.6);">{{ auth()->user()->email }}</div>
          </div>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-light btn-sm w-100 rounded-3">
              <i class="bi bi-box-arrow-left me-1"></i> Keluar
            </button>
          </form>
        </div>
      </aside>

      <div class="adm-main">
        <header class="adm-topbar sticky-top px-3 px-lg-4 py-3 d-flex align-items-center justify-content-between gap-2">
          <div class="d-flex align-items-center gap-2">
            <button class="btn btn-outline-secondary btn-sm d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#adminMobileDrawer">
              <i class="bi bi-list fs-5"></i>
            </button>
            <h1 class="h5 mb-0 fw-semibold">@yield('heading', 'Superadmin')</h1>
          </div>
          <a href="{{ route('dashboard.invitations') }}" class="btn btn-outline-secondary btn-sm rounded-3">
            <i class="bi bi-arrow-left-right me-1"></i> Ke Dashboard User
          </a>
        </header>

        <main class="p-3 p-lg-4">
          @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm small">
              <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          @endif

          @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm small">
              <strong>Mohon periksa kembali:</strong>
              <ul class="mb-0 mt-1 ps-3">
                @foreach ($errors->all() as $err)
                  <li>{{ $err }}</li>
                @endforeach
              </ul>
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          @endif

          @yield('content')
        </main>
      </div>
    </div>

    <div class="offcanvas offcanvas-start text-bg-dark" tabindex="-1" id="adminMobileDrawer" style="width:270px; background:#1b1715;">
      <div class="offcanvas-header border-bottom border-secondary">
        <span class="font-serif fst-italic fs-4">Superadmin</span>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
      </div>
      <div class="offcanvas-body d-flex flex-column gap-1">
        <a href="{{ route('admin.dashboard') }}" class="adm-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"><span><i class="bi bi-speedometer2 me-2"></i>Ringkasan</span></a>
        <a href="{{ route('admin.users') }}" class="adm-nav-link {{ request()->routeIs('admin.users*') ? 'is-active' : '' }}"><span><i class="bi bi-person-lines-fill me-2"></i>Daftar User</span></a>
        <a href="{{ route('admin.packages') }}" class="adm-nav-link {{ request()->routeIs('admin.packages*') ? 'is-active' : '' }}"><span><i class="bi bi-box-seam me-2"></i>Paket &amp; Harga</span></a>
        <a href="{{ route('admin.bonus-promo') }}" class="adm-nav-link {{ request()->routeIs('admin.bonus-promo*') ? 'is-active' : '' }}"><span><i class="bi bi-gift-fill me-2"></i>Bonus Gratis Pasangan</span></a>
        <a href="{{ route('admin.discounts') }}" class="adm-nav-link {{ request()->routeIs('admin.discounts*') ? 'is-active' : '' }}"><span><i class="bi bi-ticket-perforated me-2"></i>Diskon &amp; Voucher</span></a>
        <a href="{{ route('admin.orders') }}" class="adm-nav-link {{ request()->routeIs('admin.orders*') ? 'is-active' : '' }}"><span><i class="bi bi-receipt me-2"></i>Transaksi DOKU</span></a>
        <a href="{{ route('admin.affiliates') }}" class="adm-nav-link {{ request()->routeIs('admin.affiliates*') ? 'is-active' : '' }}"><span><i class="bi bi-people-fill me-2"></i>Affiliate &amp; Komisi</span></a>
        <a href="{{ route('admin.settings') }}" class="adm-nav-link {{ request()->routeIs('admin.settings*') ? 'is-active' : '' }}"><span><i class="bi bi-sliders me-2"></i>Pengaturan &amp; DOKU</span></a>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
  </body>
</html>
