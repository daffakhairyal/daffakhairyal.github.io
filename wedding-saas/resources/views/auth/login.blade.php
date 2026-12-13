<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Masuk Dashboard — {{ config('app.name', 'Qavya') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/qavya-mark.svg') }}" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet" />
    <style>
      body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f3efe7; color: #262320; min-height: 100vh; display: flex; align-items: center; }
      .auth-card { background: #faf8f4; border: 1px solid rgba(38,35,32,0.12); border-radius: 24px; padding: 2.5rem; box-shadow: 0 20px 50px rgba(38,35,32,0.08); }
      .btn-clay { background: #9a5a42; color: #fff; border-radius: 999px; padding: 0.7rem; font-weight: 500; }
      .btn-clay:hover { background: #7d4530; color: #fff; }
      .font-serif { font-family: 'Cormorant Garamond', Georgia, serif; }
    </style>
  </head>
  <body>
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
          <div class="text-center mb-4">
            <a href="{{ route('landing') }}" class="text-decoration-none d-inline-block">
              @include('partials.qavya-brand', ['size' => 38, 'textClass' => 'fs-2'])
            </a>
            <p class="small text-muted mt-1">Masuk untuk mengelola konten &amp; daftar tamu undanganmu</p>
          </div>

          <div class="auth-card">
            @if (session('status'))
              <div class="alert alert-success py-2 small rounded-3">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
              <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}">
              @csrf
              <div class="mb-3">
                <label class="form-label small fw-medium">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" class="form-control rounded-3" placeholder="nama@email.com" required autofocus />
              </div>
              <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center">
                  <label class="form-label small fw-medium mb-1">Password</label>
                  <a href="{{ route('password.request') }}" class="small text-decoration-none" style="color:#9a5a42; font-size:0.78rem;">Lupa password?</a>
                </div>
                <input type="password" name="password" class="form-control rounded-3" placeholder="••••••••" required />
              </div>
              <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" />
                <label class="form-check-label small text-muted" for="remember">Ingat saya</label>
              </div>
              <button type="submit" class="btn btn-clay w-100">Masuk Dashboard</button>
            </form>

            <div class="text-center small text-muted mt-4">
              Belum punya akun? <a href="{{ route('register') }}" class="fw-semibold text-decoration-none" style="color:#9a5a42">Daftar Gratis</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </body>
</html>
