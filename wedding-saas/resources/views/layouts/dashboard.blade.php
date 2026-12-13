<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'Qavya') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/qavya-mark.svg') }}" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <style>
      :root {
        --washi: #f5f2eb;
        --card: #ffffff;
        --clay: #9a5a42;
        --clay-dark: #7d4530;
        --clay-soft: #f2e6de;
        --ink: #24201d;
        --muted: #6f655b;
        --border: rgba(36, 32, 29, 0.1);
      }
      body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--washi); color: var(--ink); }
      .font-serif { font-family: 'Cormorant Garamond', Georgia, serif; }
      .dash-shell { min-height: 100vh; display: flex; }
      .dash-sidebar {
        width: 268px;
        background: #faf8f4;
        border-right: 1px solid var(--border);
        flex-shrink: 0;
        display: flex;
        flex-direction: column;
      }
      .dash-nav-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.7rem;
        padding: 0.7rem 0.95rem;
        border-radius: 12px;
        color: var(--muted);
        text-decoration: none;
        font-size: 0.88rem;
        font-weight: 500;
        transition: all 0.2s ease;
      }
      .dash-nav-link:hover { background: var(--clay-soft); color: var(--clay); }
      .dash-nav-link.is-active { background: var(--clay); color: #fff; }
      .dash-main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
      .dash-topbar { background: rgba(255,255,255,0.86); backdrop-filter: blur(10px); border-bottom: 1px solid var(--border); }
      .dash-card { background: var(--card); border: 1px solid var(--border); border-radius: 18px; }
      .btn-clay { background: var(--clay); color: #fff; border: 1px solid var(--clay); border-radius: 10px; font-weight: 500; }
      .btn-clay:hover { background: var(--clay-dark); color: #fff; }
      .btn-wa { background: #1e8e49; color: #fff; border: 1px solid #1e8e49; border-radius: 10px; font-weight: 500; }
      .btn-wa:hover { background: #167239; color: #fff; }
      .switcher-box {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: 0.65rem 0.75rem;
      }
      .toast-pill {
        position: fixed; bottom: 1.5rem; right: 1.5rem; z-index: 1090;
        background: #24201d; color: #faf6ee; padding: 0.65rem 1.2rem;
        border-radius: 999px; font-size: 0.84rem; opacity: 0; pointer-events: none;
        transition: opacity 0.25s ease;
      }
      .toast-pill.show { opacity: 1; }
      @media (max-width: 991.98px) {
        .dash-sidebar { display: none; }
      }
    </style>
  </head>
  <body>
    @php
      $allUserInvitations = auth()->user()->invitations()->get();
      $userInvitation = auth()->user()->activeInvitation();
    @endphp

    <div class="dash-shell">
      <!-- Desktop Sidebar -->
      <aside class="dash-sidebar p-3">
        <div class="px-2 py-2 mb-2">
          <a href="{{ route('landing') }}" class="text-decoration-none d-inline-block">
            @include('partials.qavya-brand', ['size' => 34, 'textClass' => 'fs-3'])
          </a>
          <div class="small text-muted mt-1">Workspace EO · WO · MUA</div>
        </div>

        <!-- Active Event Switcher -->
        <div class="switcher-box mb-3">
          <div class="text-muted text-uppercase fw-semibold mb-1" style="font-size:0.64rem; letter-spacing:0.12em;">
            Undangan Aktif
          </div>
          @if ($userInvitation)
            <div class="dropdown">
              <button class="btn btn-sm w-100 d-flex align-items-center justify-content-between text-start p-1 border-0 fw-semibold" type="button" data-bs-toggle="dropdown" style="color:var(--ink);">
                <span class="text-truncate">{{ $userInvitation->displayName() }}</span>
                <i class="bi bi-chevron-expand text-muted ms-1"></i>
              </button>
              <ul class="dropdown-menu w-100 shadow-sm rounded-3 p-1 small">
                @foreach ($allUserInvitations as $invItem)
                  <li>
                    <form method="POST" action="{{ route('dashboard.invitations.switch', $invItem) }}">
                      @csrf
                      <input type="hidden" name="redirect" value="{{ request()->routeIs('dashboard.guests*') ? 'guests' : (request()->routeIs('dashboard.content*') ? 'content' : (request()->routeIs('dashboard.rsvps*') ? 'rsvps' : 'index')) }}" />
                      <button type="submit" class="dropdown-item rounded-2 d-flex align-items-center justify-content-between {{ $userInvitation->id === $invItem->id ? 'active' : '' }}" style="{{ $userInvitation->id === $invItem->id ? 'background:var(--clay);' : '' }}">
                        <span class="text-truncate">{{ $invItem->displayName() }}</span>
                        @if ($userInvitation->id === $invItem->id)
                          <i class="bi bi-check2"></i>
                        @endif
                      </button>
                    </form>
                  </li>
                @endforeach
                <li><hr class="dropdown-divider my-1" /></li>
                <li>
                  <a class="dropdown-item rounded-2 fw-semibold" href="{{ route('dashboard.invitations') }}" style="color:var(--clay)">
                    <i class="bi bi-plus-circle me-1"></i> Buat Undangan Baru
                  </a>
                </li>
              </ul>
            </div>
          @else
            <a href="{{ route('dashboard.invitations') }}" class="btn btn-clay btn-sm w-100 mt-1">
              <i class="bi bi-plus-lg me-1"></i> Buat Undangan Baru
            </a>
          @endif
        </div>

        <nav class="d-flex flex-column gap-1 flex-grow-1">
          <a href="{{ route('dashboard.invitations') }}" class="dash-nav-link {{ request()->routeIs('dashboard.invitations*') ? 'is-active' : '' }}">
            <span><i class="bi bi-collection me-2"></i>Daftar Undangan</span>
            <span class="badge rounded-pill {{ request()->routeIs('dashboard.invitations*') ? 'bg-white text-dark' : 'text-bg-light border' }}">{{ $allUserInvitations->count() }}</span>
          </a>
          <a href="{{ route('dashboard.billing') }}" class="dash-nav-link {{ request()->routeIs('dashboard.billing*') ? 'is-active' : '' }}">
            <span><i class="bi bi-credit-card me-2"></i>Tagihan &amp; DOKU</span>
            @php $pendingCnt = $allUserInvitations->where('payment_status', 'pending')->count(); @endphp
            @if ($pendingCnt > 0)
              <span class="badge rounded-pill text-bg-warning">{{ $pendingCnt }}</span>
            @endif
          </a>
          <a href="{{ route('dashboard.affiliate') }}" class="dash-nav-link {{ request()->routeIs('dashboard.affiliate*') ? 'is-active' : '' }}">
            <span><i class="bi bi-gift me-2"></i>Affiliate (Komisi)</span>
          </a>

          @if (auth()->user()->is_superadmin)
            <a href="{{ route('admin.dashboard') }}" class="dash-nav-link mt-1" style="background:#1b1715; color:#f2dec5;">
              <span><i class="bi bi-shield-check me-2"></i>Panel Superadmin</span>
              <i class="bi bi-arrow-right-short"></i>
            </a>
          @endif

          @if ($userInvitation)
            <div class="px-2 pt-3 pb-1 text-muted text-uppercase fw-semibold text-truncate" style="font-size:0.65rem; letter-spacing:0.12em;">
              Kelola: {{ $userInvitation->displayName() }}
            </div>
            <a href="{{ route('dashboard.index') }}" class="dash-nav-link {{ request()->routeIs('dashboard.index') ? 'is-active' : '' }}">
              <span><i class="bi bi-grid me-2"></i>Ringkasan</span>
            </a>
            <a href="{{ route('dashboard.content') }}" class="dash-nav-link {{ request()->routeIs('dashboard.content*') ? 'is-active' : '' }}">
              <span><i class="bi bi-pencil-square me-2"></i>Konten Undangan</span>
            </a>
            <a href="{{ route('dashboard.guests') }}" class="dash-nav-link {{ request()->routeIs('dashboard.guests*') ? 'is-active' : '' }}">
              <span><i class="bi bi-people me-2"></i>{{ $userInvitation->hasFeature('wa_blast') ? 'Daftar Tamu & WA' : 'Daftar Tamu' }}</span>
            </a>
            <a href="{{ route('dashboard.rsvps') }}" class="dash-nav-link {{ request()->routeIs('dashboard.rsvps*') ? 'is-active' : '' }}">
              <span><i class="bi bi-chat-heart me-2"></i>RSVP &amp; Ucapan</span>
              @if (! $userInvitation->hasFeature('rsvp'))
                <i class="bi bi-lock-fill opacity-50" title="Tidak termasuk di paket aktif"></i>
              @endif
            </a>
          @endif

          <hr class="my-3" />

          @if ($userInvitation && ! $userInvitation->isPendingPayment())
            <a href="{{ route('invitation.show', $userInvitation->slug) }}" target="_blank" class="dash-nav-link">
              <span><i class="bi bi-box-arrow-up-right me-2"></i>Buka Undangan Live</span>
            </a>
          @endif
          <a href="{{ route('demo.show', $userInvitation->theme ?? 'japandi') }}" target="_blank" class="dash-nav-link">
            <span><i class="bi bi-eye me-2"></i>Preview Demo Tema</span>
          </a>
        </nav>

        <div class="pt-3 border-top">
          <div class="px-2 mb-2">
            <div class="small fw-semibold text-truncate">{{ auth()->user()->name }}</div>
            <div class="text-muted text-truncate" style="font-size:0.75rem">{{ auth()->user()->email }}</div>
          </div>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm w-100 rounded-3">
              <i class="bi bi-box-arrow-left me-1"></i> Keluar
            </button>
          </form>
        </div>
      </aside>

      <!-- Main Column -->
      <div class="dash-main">
        <!-- Topbar -->
        <header class="dash-topbar sticky-top px-3 px-lg-4 py-3 d-flex align-items-center justify-content-between gap-2">
          <div class="d-flex align-items-center gap-2">
            <button class="btn btn-outline-secondary btn-sm d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
              <i class="bi bi-list fs-5"></i>
            </button>
            <div>
              <h1 class="h5 mb-0 fw-semibold">@yield('heading', 'Dashboard')</h1>
              @if ($userInvitation && ! request()->routeIs('dashboard.invitations*'))
                <div class="text-muted" style="font-size:0.73rem;">
                  Undangan aktif: <strong>{{ $userInvitation->displayName() }}</strong>
                  <span class="badge rounded-pill text-bg-light border ms-1">{{ $userInvitation->eventTypeMeta()['short'] }}</span>
                  @if ($userInvitation->package_id)
                    <span class="badge rounded-pill ms-1" style="background:var(--clay-soft); color:var(--clay);">Paket {{ $userInvitation->packageName() }}</span>
                  @endif
                </div>
              @endif
            </div>
          </div>

          <div class="d-flex align-items-center gap-2">
            @if ($userInvitation && $userInvitation->isPendingPayment())
              <a href="{{ route('demo.show', $userInvitation->theme) }}" target="_blank" class="btn btn-outline-secondary btn-sm px-3">
                <i class="bi bi-eye me-1"></i> Preview Demo
              </a>
              <a href="{{ route('dashboard.billing.checkout', $userInvitation) }}" class="btn btn-warning btn-sm px-3 fw-semibold">
                <i class="bi bi-credit-card me-1"></i> Bayar Sekarang
              </a>
            @elseif ($userInvitation)
              <a href="{{ route('invitation.show', $userInvitation->slug) }}" target="_blank" class="btn btn-clay btn-sm px-3">
                <i class="bi bi-box-arrow-up-right me-1"></i> Lihat Undangan
              </a>
            @endif
          </div>
        </header>

        <!-- Page Content -->
        <main class="p-3 p-lg-4">
          @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm small" role="alert">
              <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          @endif

          @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm small" role="alert">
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

    <!-- Mobile Sidebar Drawer -->
    <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileSidebar" style="background:#faf8f4; width:280px;">
      <div class="offcanvas-header border-bottom">
        @include('partials.qavya-brand', ['size' => 28, 'textClass' => 'fs-4'])
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
      </div>
      <div class="offcanvas-body d-flex flex-column gap-1">
        <a href="{{ route('dashboard.invitations') }}" class="dash-nav-link {{ request()->routeIs('dashboard.invitations*') ? 'is-active' : '' }}">
          <span><i class="bi bi-collection me-2"></i>Daftar Undangan ({{ $allUserInvitations->count() }})</span>
        </a>
        <a href="{{ route('dashboard.billing') }}" class="dash-nav-link {{ request()->routeIs('dashboard.billing*') ? 'is-active' : '' }}">
          <span><i class="bi bi-credit-card me-2"></i>Tagihan &amp; DOKU</span>
        </a>
        <a href="{{ route('dashboard.affiliate') }}" class="dash-nav-link {{ request()->routeIs('dashboard.affiliate*') ? 'is-active' : '' }}">
          <span><i class="bi bi-gift me-2"></i>Affiliate &amp; Referral</span>
        </a>
        @if (auth()->user()->is_superadmin)
          <a href="{{ route('admin.dashboard') }}" class="dash-nav-link" style="background:#1b1715; color:#f2dec5;">
            <span><i class="bi bi-shield-check me-2"></i>Panel Superadmin</span>
          </a>
        @endif
        @if ($userInvitation)
          <div class="px-2 pt-2 pb-1 text-muted small">Aktif: <strong>{{ $userInvitation->displayName() }}</strong></div>
          <a href="{{ route('dashboard.index') }}" class="dash-nav-link {{ request()->routeIs('dashboard.index') ? 'is-active' : '' }}"><span><i class="bi bi-grid me-2"></i>Ringkasan</span></a>
          <a href="{{ route('dashboard.content') }}" class="dash-nav-link {{ request()->routeIs('dashboard.content*') ? 'is-active' : '' }}"><span><i class="bi bi-pencil-square me-2"></i>Konten Undangan</span></a>
          <a href="{{ route('dashboard.guests') }}" class="dash-nav-link {{ request()->routeIs('dashboard.guests*') ? 'is-active' : '' }}"><span><i class="bi bi-people me-2"></i>{{ $userInvitation->hasFeature('wa_blast') ? 'Daftar Tamu & WA' : 'Daftar Tamu' }}</span></a>
          <a href="{{ route('dashboard.rsvps') }}" class="dash-nav-link {{ request()->routeIs('dashboard.rsvps*') ? 'is-active' : '' }}">
            <span><i class="bi bi-chat-heart me-2"></i>RSVP &amp; Ucapan</span>
            @if (! $userInvitation->hasFeature('rsvp'))
              <i class="bi bi-lock-fill opacity-50"></i>
            @endif
          </a>
        @endif
        <form method="POST" action="{{ route('logout') }}" class="mt-auto pt-3 border-top">
          @csrf
          <button type="submit" class="btn btn-outline-secondary btn-sm w-100">Keluar</button>
        </form>
      </div>
    </div>

    <div id="dashToast" class="toast-pill">Tersalin!</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
      function dashToast(msg) {
        const el = document.getElementById('dashToast');
        el.textContent = msg;
        el.classList.add('show');
        clearTimeout(el._t);
        el._t = setTimeout(() => el.classList.remove('show'), 2200);
      }
      function copyToClipboard(text, msg) {
        if (navigator.clipboard) {
          navigator.clipboard.writeText(text).then(() => dashToast(msg || 'Berhasil disalin!'));
        } else {
          dashToast(msg || 'Tersalin!');
        }
      }
    </script>
    @stack('scripts')
  </body>
</html>
