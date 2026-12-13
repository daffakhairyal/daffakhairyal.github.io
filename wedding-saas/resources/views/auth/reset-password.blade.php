<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Buat Password Baru — {{ config('app.name', 'Qavya') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/qavya-mark.svg') }}" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet" />
    <style>
      body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f3efe7; color: #262320; min-height: 100vh; display: flex; align-items: center; }
      .auth-card { background: #faf8f4; border: 1px solid rgba(38,35,32,0.12); border-radius: 24px; padding: 2.3rem; box-shadow: 0 20px 50px rgba(38,35,32,0.08); }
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
            <p class="small text-muted mt-1">Masukkan password baru untuk akun Anda</p>
          </div>

          <div class="auth-card">
            @if ($errors->any())
              <div class="alert alert-danger py-2 small rounded-3">
                <ul class="mb-0 ps-3">
                  @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                  @endforeach
                </ul>
              </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}">
              @csrf
              <input type="hidden" name="token" value="{{ $token }}" />

              <div class="mb-3">
                <label class="form-label small fw-medium">Email</label>
                <input type="email" name="email" value="{{ old('email', $email) }}" class="form-control rounded-3" required />
              </div>
              <div class="mb-3">
                <label class="form-label small fw-medium">Password Baru</label>
                <input type="password" name="password" class="form-control rounded-3" placeholder="Min. 6 karakter" required autofocus />
              </div>
              <div class="mb-4">
                <label class="form-label small fw-medium">Konfirmasi Password Baru</label>
                <input type="password" name="password_confirmation" class="form-control rounded-3" placeholder="Ulangi password baru" required />
              </div>
              <button type="submit" class="btn btn-clay w-100">Simpan Password Baru</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </body>
</html>
