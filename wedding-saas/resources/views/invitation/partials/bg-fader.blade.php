@php
  $bgUrls = array_values(array_filter($urls ?? [], fn ($u) => is_string($u) && trim($u) !== ''));
  $bgInterval = (int) ($interval ?? 5500);
  $bgFilter = $filter ?? '';
  $bgExtraClass = $class ?? '';
@endphp

@once
  <style>
    .qavya-bg-fader {
      position: absolute;
      inset: 0;
      z-index: 0;
      overflow: hidden;
      pointer-events: none;
    }
    .qavya-bg-slide {
      position: absolute;
      inset: -4%;
      background-size: cover;
      background-position: center;
      opacity: 0;
      transform: scale(1.06);
      transition: opacity 1.7s ease-in-out, transform 6.8s ease-out;
      will-change: opacity, transform;
    }
    .qavya-bg-slide.is-active {
      opacity: 1;
      transform: scale(1);
      z-index: 1;
    }
  </style>
  <script>
    (function () {
      function bootQavyaBgFaders() {
        document.querySelectorAll('.qavya-bg-fader[data-bg-fader]').forEach(function (wrap) {
          if (wrap.dataset.faderBooted === '1') return;
          wrap.dataset.faderBooted = '1';
          const slides = Array.from(wrap.querySelectorAll('.qavya-bg-slide'));
          if (slides.length <= 1) return;
          let current = 0;
          const interval = Math.max(2500, Number(wrap.dataset.interval || 5500));
          setInterval(function () {
            const next = (current + 1) % slides.length;
            slides[current].classList.remove('is-active');
            slides[next].classList.add('is-active');
            current = next;
          }, interval);
        });
      }
      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootQavyaBgFaders);
      } else {
        bootQavyaBgFaders();
      }
    })();
  </script>
@endonce

<div class="qavya-bg-fader {{ $bgExtraClass }}" data-bg-fader="1" data-interval="{{ $bgInterval }}" aria-hidden="true">
  @foreach ($bgUrls as $idx => $url)
    <div
      class="qavya-bg-slide {{ $idx === 0 ? 'is-active' : '' }}"
      style="background-image: url('{{ $url }}'); {{ $bgFilter !== '' ? 'filter: ' . $bgFilter . ';' : '' }}"
    ></div>
  @endforeach
</div>
