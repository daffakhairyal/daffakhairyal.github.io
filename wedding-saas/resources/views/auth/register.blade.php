<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Daftar Akun — {{ config('app.name', 'Qavya') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/qavya-mark.svg') }}" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet" />
    <style>
      body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f3efe7; color: #262320; min-height: 100vh; display: flex; align-items: center; padding: 2rem 0; }
      .auth-card { background: #faf8f4; border: 1px solid rgba(38,35,32,0.12); border-radius: 24px; padding: 2.3rem; box-shadow: 0 20px 50px rgba(38,35,32,0.08); }
      .btn-clay { background: #9a5a42; color: #fff; border-radius: 999px; padding: 0.7rem; font-weight: 500; }
      .btn-clay:hover { background: #7d4530; color: #fff; }
      .font-serif { font-family: 'Cormorant Garamond', Georgia, serif; }
    </style>
  </head>
  <body>
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
          <div class="text-center mb-4">
            <a href="{{ route('landing') }}" class="text-decoration-none d-inline-block">
              @include('partials.qavya-brand', ['size' => 38, 'textClass' => 'fs-2'])
            </a>
            <p class="small text-muted mt-1">1 akun untuk EO, WO, MUA, maupun pribadi — bebas buat banyak undangan pasangan klien</p>
            @if (! empty($bonusEnabled) && ($freeQuota ?? 0) > 0)
              <div class="d-inline-block mt-1 px-3 py-1 rounded-pill small fw-semibold" style="background:#eadcd2; color:#7d4530;">
                Promo Akun Baru: Gratis {{ $freeQuota }} Pasangan Setelah Transaksi Pertama!
              </div>
            @endif
          </div>

          <div class="auth-card">
            @if (! empty($referrer))
              <div class="alert alert-success py-2 small rounded-3">
                Diundang oleh <strong>{{ $referrer->name }}</strong> — Anda mendapat <strong>diskon {{ $referralDiscountPercent ?? 10 }}%</strong> untuk transaksi berbayar pertama!
              </div>
            @endif
            @if ($errors->any())
              <div class="alert alert-danger py-2 small">
                <ul class="mb-0 ps-3">
                  @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                  @endforeach
                </ul>
              </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}">
              @csrf
              <input type="hidden" name="theme" value="{{ old('theme', $selectedTheme) }}" />

              <div class="mb-3">
                <label class="form-label small fw-medium">Nama Lengkap / Nama Usaha (EO, WO, MUA)</label>
                <input type="text" name="name" value="{{ old('name') }}" class="form-control rounded-3" placeholder="Contoh: Rina / Elegan Wedding Organizer" required autofocus />
                <div class="form-text">Nama pasangan klien akan diisi terpisah saat membuat undangan di dalam dashboard.</div>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-medium">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" class="form-control rounded-3" placeholder="nama@email.com" required />
              </div>
              <div class="row g-2 mb-3">
                <div class="col-6">
                  <label class="form-label small fw-medium">Password</label>
                  <input type="password" name="password" class="form-control rounded-3" placeholder="Min. 6 karakter" required />
                </div>
                <div class="col-6">
                  <label class="form-label small fw-medium">Konfirmasi Password</label>
                  <input type="password" name="password_confirmation" class="form-control rounded-3" placeholder="Ulangi password" required />
                </div>
              </div>
              <div class="mb-4">
                <label class="form-label small fw-medium">Kode Referral (Opsional)</label>
                <input type="text" name="referral_code" value="{{ old('referral_code', $refCode ?? '') }}" class="form-control rounded-3 text-uppercase" placeholder="Masukkan kode referral untuk dapat diskon {{ $referralDiscountPercent ?? 10 }}%" />
              </div>
              <button type="submit" class="btn btn-clay w-100">Daftar Akun Sekarang</button>
            </form>

            <div class="text-center small text-muted mt-4">
              Sudah punya akun? <a href="{{ route('login') }}" class="fw-semibold text-decoration-none" style="color:#9a5a42">Masuk di sini</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </body>
</html>
