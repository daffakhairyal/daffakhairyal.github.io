@php
    use App\Models\Invitation;
    $heroUrl = Invitation::resolveAsset($invitation->hero_photo, 'img/japandi-hero.jpg');
@endphp
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Undangan Privat — {{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <link rel="stylesheet" href="{{ asset('css/invitation.css') }}" />
  </head>
  <body class="theme-{{ $invitation->theme }}">
    <section class="hero w-100 min-vh-100 p-3 mx-auto text-center d-flex flex-column justify-content-center align-items-center">
      <div class="hero-bg" style="background-image: url('{{ $heroUrl }}'); filter: blur(10px) brightness(0.65); animation: none; transform: scale(1.08);" aria-hidden="true"></div>
      <div class="hero-scrim" aria-hidden="true"></div>

      <main class="hero-arch-frame position-relative z-2" style="max-width: 520px;">
        <div class="mb-3">
          <span class="d-inline-flex align-items-center justify-content-center rounded-circle border" style="width:62px;height:62px;background:rgba(250,246,238,0.14);border-color:var(--hairline-light)!important;color:var(--cream-accent);font-size:1.5rem;">
            <i class="bi {{ $reason === 'device_locked' ? 'bi-phone-fill' : 'bi-shield-lock' }}"></i>
          </span>
        </div>

        <p class="hero-eyebrow mb-1">Undangan Bersifat Privat</p>
        <h1 class="hero-title" style="font-size: clamp(2.1rem, 5vw, 3.1rem);">
          {{ $invitation->groom_nickname }} <span>&amp;</span> {{ $invitation->bride_nickname }}
        </h1>

        @if ($reason === 'device_locked')
          <div class="p-3 rounded-4 mt-3 text-start" style="background: rgba(250, 246, 238, 0.12); border: 1px solid rgba(250, 246, 238, 0.25);">
            <div class="fw-semibold small mb-1" style="color: var(--cream-accent);">
              <i class="bi bi-lock-fill me-1"></i> Tautan Sudah Terkunci di Perangkat Lain
            </div>
            <p class="small mb-2 opacity-90" style="line-height: 1.7;">
              Karena undangan ini menerapkan kebijakan <strong>1 Undangan = 1 Perangkat</strong>, tautan atas nama
              <strong>{{ $guest->salutation }} {{ $guest->name }}</strong> sudah terikat pada perangkat pertama yang membukanya
              @if ($guest->device_bound_at)
                ({{ $guest->device_bound_at->format('d M Y, H:i') }} WIB)
              @endif.
            </p>
            <p class="small mb-0 opacity-75">
              Apabila Anda berganti HP atau browser, silakan hubungi mempelai agar tautan Anda dapat di-reset.
            </p>
          </div>
        @else
          <div class="p-3 rounded-4 mt-3" style="background: rgba(250, 246, 238, 0.12); border: 1px solid rgba(250, 246, 238, 0.25);">
            <p class="small mb-0 opacity-90" style="line-height: 1.7;">
              Akses undangan ini hanya tersedia melalui <strong>tautan personal resmi</strong> yang dikirimkan langsung oleh mempelai (1 tautan untuk 1 perangkat).
            </p>
          </div>
        @endif

        <div class="mt-4 small opacity-75">
          Terima kasih atas pengertian Anda.
        </div>
      </main>
    </section>
  </body>
</html>
