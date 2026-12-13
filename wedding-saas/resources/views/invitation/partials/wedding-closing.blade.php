@php
  $closing = $invitation->closingData();
  $variant = $variant ?? 'classic';
  $bgUrls = $bgUrls ?? $invitation->sectionBgUrls('closing', [$invitation->hero_photo, 'img/hands-sunset.jpg']);
  $accentColor = match ($variant) {
    'netflix' => '#e50914',
    'spotify' => '#1ed760',
    'editorial' => '#bfa582',
    default => 'var(--cream-accent, #f2dec5)',
  };
  $serifFont = match ($variant) {
    'netflix' => "'Bebas Neue', 'Cormorant Garamond', Georgia, serif",
    'spotify' => "'Plus Jakarta Sans', system-ui, sans-serif",
    'editorial' => "'Bodoni Moda', 'Cormorant Garamond', Georgia, serif",
    default => "'Cormorant Garamond', Georgia, serif",
  };
@endphp

@once
  <style>
    .qavya-closing {
      position: relative;
      z-index: 10;
      overflow: hidden;
      max-width: 100%;
      padding: 6rem 0 4.5rem;
      color: #faf6ee;
      background: #14110f;
      isolation: isolate;
    }
    .qavya-closing-scrim {
      position: absolute;
      inset: 0;
      z-index: 1;
      background: linear-gradient(
        180deg,
        rgba(14, 11, 9, 0.54) 0%,
        rgba(14, 11, 9, 0.62) 52%,
        rgba(10, 8, 7, 0.82) 100%
      );
      pointer-events: none;
    }
    .qavya-closing-inner {
      position: relative;
      z-index: 2;
      max-width: 860px;
      margin: 0 auto;
    }
    .qavya-closing-heading {
      font-size: clamp(2rem, 4.8vw, 3.3rem);
      font-weight: 600;
      line-height: 1.15;
      color: #ffffff;
      margin: 0 auto 1.25rem;
    }
    .qavya-closing-body {
      max-width: 650px;
      margin: 0 auto 2rem;
      font-size: 0.96rem;
      line-height: 1.85;
      color: rgba(250, 246, 238, 0.86);
    }
    .qavya-closing-sub {
      font-size: clamp(1.1rem, 2.5vw, 1.4rem);
      font-weight: 500;
      letter-spacing: 0.04em;
      margin-bottom: 0.65rem;
    }
    .qavya-closing-couple {
      font-size: clamp(2.4rem, 6vw, 4.1rem);
      font-weight: 600;
      font-style: italic;
      line-height: 1.08;
      color: #ffffff;
      margin-bottom: 2.5rem;
    }
    .qavya-closing-divider {
      width: 72px;
      height: 1px;
      margin: 0 auto 2rem;
      opacity: 0.55;
    }
    .qavya-family-card {
      background: rgba(250, 246, 238, 0.07);
      border: 1px solid rgba(250, 246, 238, 0.18);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      border-radius: 18px;
      padding: 1.35rem 1.25rem;
      height: 100%;
    }
    .qavya-family-kicker {
      font-size: 0.68rem;
      letter-spacing: 0.2em;
      text-transform: uppercase;
      opacity: 0.78;
      margin-bottom: 0.45rem;
    }
    .qavya-family-name {
      font-size: 1.02rem;
      font-weight: 600;
      color: #ffffff;
      line-height: 1.5;
    }
    .qavya-cohosts-box {
      margin-top: 2.2rem;
      padding-top: 1.8rem;
      border-top: 1px solid rgba(250, 246, 238, 0.16);
    }
    .qavya-cohosts-title {
      font-size: 0.72rem;
      letter-spacing: 0.24em;
      text-transform: uppercase;
      font-weight: 700;
      margin-bottom: 0.75rem;
    }
    .qavya-cohosts-list {
      display: flex;
      flex-direction: column;
      gap: 0.35rem;
      font-size: 0.94rem;
      color: rgba(250, 246, 238, 0.88);
    }
    .qavya-closing-credit {
      margin-top: 2.8rem;
      padding-top: 1.2rem;
      border-top: 1px solid rgba(250, 246, 238, 0.1);
      font-size: 0.78rem;
      color: rgba(250, 246, 238, 0.62);
    }
    .theme-spotify .qavya-closing {
      padding-bottom: 7.5rem;
    }
  </style>
@endonce

<footer id="closing" class="qavya-closing">
  @include('invitation.partials.bg-fader', [
    'urls' => $bgUrls,
    'interval' => 5500,
    'filter' => 'blur(3.5px) brightness(0.74)',
  ])
  <div class="qavya-closing-scrim" aria-hidden="true"></div>

  <div class="container">
    <div class="qavya-closing-inner text-center">
      @if ($closing['enabled'])
        <!-- Teks Besar -->
        <h2 class="qavya-closing-heading" style="font-family: {{ $serifFont }};" data-reveal="fade-up">
          {{ $closing['heading'] }}
        </h2>

        <div class="qavya-closing-divider" style="background: {{ $accentColor }};"></div>

        <!-- Kalimat Penutup -->
        @if ($closing['body'])
          <p class="qavya-closing-body" data-reveal="fade-up" data-delay="60">
            {{ $closing['body'] }}
          </p>
        @endif

        <!-- Teks Sedang -->
        @if ($closing['subheading'])
          <div class="qavya-closing-sub" style="color: {{ $accentColor }};" data-reveal="fade-up" data-delay="110">
            {{ $closing['subheading'] }}
          </div>
        @endif

        <!-- Teks Besar Nama Pasangan -->
        <div class="qavya-closing-couple" style="font-family: {{ $serifFont }};" data-reveal="fade-up" data-delay="150">
          {{ $closing['couple_label'] }}
        </div>

        <!-- Keluarga Besar Mempelai Pria & Wanita -->
        @if ($closing['groom_family'] || $closing['bride_family'])
          <div class="row g-3 justify-content-center" data-reveal="fade-up" data-delay="190">
            @if ($closing['groom_family'])
              <div class="col-md-5 col-11">
                <div class="qavya-family-card">
                  <div class="qavya-family-kicker" style="color: {{ $accentColor }};">Keluarga Besar Mempelai Pria</div>
                  <div class="qavya-family-name">{{ $closing['groom_family'] }}</div>
                </div>
              </div>
            @endif
            @if ($closing['bride_family'])
              <div class="col-md-5 col-11">
                <div class="qavya-family-card">
                  <div class="qavya-family-kicker" style="color: {{ $accentColor }};">Keluarga Besar Mempelai Wanita</div>
                  <div class="qavya-family-name">{{ $closing['bride_family'] }}</div>
                </div>
              </div>
            @endif
          </div>
        @endif

        <!-- Turut Mengundang -->
        @if (count($closing['cohosts_lines']) > 0)
          <div class="qavya-cohosts-box" data-reveal="fade-up" data-delay="230">
            <div class="qavya-cohosts-title" style="color: {{ $accentColor }};">
              {{ $closing['cohosts_title'] }}
            </div>
            <div class="qavya-cohosts-list">
              @foreach ($closing['cohosts_lines'] as $line)
                <div>{{ $line }}</div>
              @endforeach
            </div>
          </div>
        @endif
      @else
        <div class="qavya-closing-couple mb-2" style="font-family: {{ $serifFont }};">
          {{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}
        </div>
      @endif

      <div class="qavya-closing-credit">
        Dibuat dengan <a href="{{ route('landing') }}" class="text-decoration-none fw-semibold" style="color: {{ $accentColor }};">Qavya</a>
      </div>
    </div>
  </div>
</footer>

@include('invitation.partials.garden-game-launcher')
