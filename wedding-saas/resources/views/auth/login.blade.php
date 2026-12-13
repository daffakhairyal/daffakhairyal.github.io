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
      .btn-google { background: #fff; color: #262320; border: 1px solid rgba(38,35,32,0.18); border-radius: 999px; padding: 0.65rem 1rem; font-weight: 600; font-size: 0.9rem; display: inline-flex; align-items: center; justify-content: center; gap: 0.6rem; transition: all 0.2s ease; }
      .btn-google:hover { background: #f8f6f2; border-color: rgba(38,35,32,0.32); color: #262320; }
      .auth-divider { display: flex; align-items: center; gap: 0.75rem; color: #8c8277; font-size: 0.76rem; margin: 1.15rem 0; }
      .auth-divider::before, .auth-divider::after { content: ''; flex: 1; height: 1px; background: rgba(38,35,32,0.12); }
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

            <a href="{{ route('auth.google.redirect') }}" class="btn btn-google w-100 text-decoration-none">
              <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">
                <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
              </svg>
              <span>Masuk dengan Google</span>
            </a>

            <div class="auth-divider">atau masuk dengan email</div>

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
