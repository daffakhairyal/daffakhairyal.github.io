{{-- Floating Harvest Moon Garden RPG Launcher for Wedding Themes with game_mode feature (or Demo) --}}
@if ($invitation->isWedding() && ! in_array($invitation->theme, \App\Models\Invitation::GAME_THEMES, true) && (($isDemo ?? false) || $invitation->hasFeature('game_mode')))
  @php
    $gardenGamePayload = \App\Support\InvitationPresenter::gamePayload(
      $invitation,
      $guestSalutation ?? null,
      $guestName ?? null,
      $withPartner ?? true,
      (bool) ($isDemo ?? false),
      $guestToken ?? null
    );
  @endphp

  @once
    <link rel="stylesheet" href="{{ asset('css/wedding-garden-game.css') }}?v={{ filemtime(public_path('css/wedding-garden-game.css')) }}" />
    <script src="{{ asset('js/wedding-garden-game.js') }}?v={{ filemtime(public_path('js/wedding-garden-game.js')) }}" defer></script>
  @endonce

  <button
    type="button"
    id="hmFloatingLauncher"
    class="hm-floating-launcher"
    aria-label="Mainkan Mode Game Taman Pernikahan ala Harvest Moon"
  >
    <span class="hm-dot-ping" aria-hidden="true"></span>
    <i class="bi {{ ! empty($gardenGamePayload['initialBoothCode']) ? 'bi-camera-fill' : 'bi-controller' }} fs-6"></i>
    <span>
      {{ ! empty($gardenGamePayload['initialBoothCode']) ? 'Undangan Photobooth (#' . $gardenGamePayload['initialBoothCode'] . ')' : 'Jelajahi Taman (Game)' }}
    </span>
  </button>

  <div id="hmOverlayRoot" class="hm-game-root is-hidden" aria-hidden="true"></div>

  <script>
    (function () {
      const payload = @json($gardenGamePayload);
      const btn = document.getElementById('hmFloatingLauncher');
      const root = document.getElementById('hmOverlayRoot');
      if (!btn || !root) return;

      let gameInstance = null;
      let prevOverflow = '';
      let wasSongPlaying = false;

      function getSong() {
        return document.getElementById('song');
      }

      function openOverlay() {
        if (!window.WeddingGardenGame) {
          setTimeout(openOverlay, 120);
          return;
        }
        prevOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        root.classList.remove('is-hidden');
        root.setAttribute('aria-hidden', 'false');

        if (!gameInstance) {
          gameInstance = window.WeddingGardenGame.mount(root, payload, {
            mode: 'overlay',
            avatar: 'male',
            onClose: closeOverlay,
            onPauseMusic: () => {
              const s = getSong();
              if (s && !s.paused) {
                wasSongPlaying = true;
                s.pause();
              }
            },
            onResumeMusic: () => {
              const s = getSong();
              if (s && wasSongPlaying) {
                wasSongPlaying = false;
                s.play().catch(() => {});
              }
            },
          });
        }
        gameInstance.start();
      }

      function closeOverlay() {
        if (gameInstance) gameInstance.pause();
        root.classList.add('is-hidden');
        root.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = prevOverflow || '';
      }

      btn.addEventListener('click', openOverlay);
    })();
  </script>
@endif
