@php
  $photos = $invitation->couplePrewedPhotos();
  $count = count($photos);
  $variant = $variant ?? 'classic'; // classic | editorial | dark
  $galleryId = 'couple-prewed-' . $variant;
@endphp

@if ($count > 0)
  @once
    <style>
      .qtc-section {
        max-width: 740px;
        margin: 0 auto 5rem;
        padding-bottom: 3.75rem;
        border-bottom: 1px solid var(--qtc-rule, rgba(38, 35, 32, 0.14));
      }

      /* Full-Bleed Magazine-Cover Portrait Stage (zero bulky border, zero wireframe) */
      .qtc-stage {
        position: relative;
        width: 100%;
        max-width: 520px;
        margin: 0 auto;
        user-select: none;
        touch-action: pan-y;
      }

      @media (min-width: 1024px) {
        .qtc-stage {
          max-width: 580px;
        }
      }

      .qtc-canvas {
        position: relative;
        width: 100%;
        aspect-ratio: 3 / 4.15;
        border-radius: var(--qtc-radius, 20px);
        overflow: hidden;
        background: #14110f;
        box-shadow: 0 32px 76px -18px rgba(10, 8, 6, 0.48);
        border: 1px solid var(--qtc-edge, rgba(255, 255, 255, 0.18));
      }

      /* Subtle Hairline Inset Frame Inside Photo (pure glass hairline, zero opaque padding) */
      .qtc-canvas::after {
        content: '';
        position: absolute;
        inset: 12px;
        border-radius: calc(var(--qtc-radius, 20px) - 8px);
        border: 1px solid rgba(250, 246, 238, 0.2);
        pointer-events: none;
        z-index: 4;
      }

      /* Individual Portrait Slides: silky crossfade + subtle cinematic drift */
      .qtc-slide {
        position: absolute;
        inset: 0;
        opacity: 0;
        z-index: 1;
        pointer-events: none;
        transition: opacity 1.4s cubic-bezier(0.37, 0, 0.2, 1);
      }

      .qtc-slide.is-active {
        opacity: 1;
        z-index: 2;
        pointer-events: auto;
      }

      .qtc-slide img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center 20%;
        display: block;
        transform: scale(1.08);
        transition: transform 6.4s cubic-bezier(0.22, 1, 0.36, 1);
        will-change: transform;
      }

      .qtc-slide.is-active img {
        transform: scale(1);
      }

      /* Soft Top & Bottom Feathered Vignettes (center 60% of photo stays 100% untouched!) */
      .qtc-vignette-top {
        position: absolute;
        inset: 0 0 auto 0;
        height: 22%;
        background: linear-gradient(180deg, rgba(12, 9, 7, 0.56) 0%, transparent 100%);
        pointer-events: none;
        z-index: 3;
      }

      .qtc-vignette-bottom {
        position: absolute;
        inset: auto 0 0 0;
        height: 36%;
        background: linear-gradient(0deg, rgba(12, 9, 7, 0.82) 0%, rgba(12, 9, 7, 0.36) 55%, transparent 100%);
        pointer-events: none;
        z-index: 3;
      }

      /* Top Whispered Label: THE COUPLE + Slide Index */
      .qtc-top-bar {
        position: absolute;
        top: 24px;
        left: 26px;
        right: 26px;
        z-index: 5;
        display: flex;
        align-items: center;
        justify-content: space-between;
        pointer-events: none;
      }

      .qtc-eyebrow {
        font-size: 0.64rem;
        font-weight: 600;
        letter-spacing: 0.34em;
        text-transform: uppercase;
        color: rgba(250, 246, 238, 0.88);
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.45);
      }

      .qtc-counter {
        font-size: 0.64rem;
        font-weight: 500;
        letter-spacing: 0.22em;
        color: rgba(250, 246, 238, 0.78);
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.45);
      }

      /* Bottom Magazine Typography Overlay */
      .qtc-bottom-bar {
        position: absolute;
        left: 26px;
        right: 26px;
        bottom: 24px;
        z-index: 5;
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 0.85rem;
        pointer-events: none;
      }

      .qtc-title-block {
        min-width: 0;
      }

      .qtc-couple-name {
        font-family: 'Cormorant Garamond', Georgia, serif;
        font-size: clamp(2rem, 4.4vw, 3rem);
        font-weight: 500;
        line-height: 1.08;
        letter-spacing: 0.015em;
        color: #faf6ee;
        text-shadow: 0 3px 18px rgba(0, 0, 0, 0.55);
      }

      .qtc-couple-name span {
        font-style: italic;
        font-weight: 400;
        color: var(--qtc-soft-accent, #f2dec5);
      }

      .qtc-caption {
        margin-top: 0.3rem;
        font-family: 'Cormorant Garamond', Georgia, serif;
        font-style: italic;
        font-size: 0.98rem;
        color: rgba(250, 246, 238, 0.82);
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        min-height: 1.25em;
        transition: opacity 0.35s ease;
      }

      .qtc-zoom-btn {
        pointer-events: auto;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        border: 1px solid rgba(250, 246, 238, 0.38);
        background: rgba(16, 12, 9, 0.38);
        backdrop-filter: blur(8px);
        color: #faf6ee;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.76rem;
        text-decoration: none;
        flex-shrink: 0;
        transition: background 0.25s ease, color 0.25s ease, transform 0.25s ease;
      }

      .qtc-zoom-btn:hover {
        background: #faf6ee;
        color: #1c1815;
        transform: scale(1.06);
      }

      /* Invisible tap zones on left/right edges of portrait for effortless next/prev */
      .qtc-tap-prev,
      .qtc-tap-next {
        position: absolute;
        top: 0;
        bottom: 72px;
        width: 30%;
        z-index: 4;
        cursor: pointer;
        background: transparent;
        border: 0;
        padding: 0;
      }
      .qtc-tap-prev { left: 0; }
      .qtc-tap-next { right: 0; }

      /* SINGLE Sleek Loading Bar Below Portrait */
      .qtc-loader-wrap {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        max-width: 340px;
        margin: 1.5rem auto 0;
      }

      .qtc-loader-label {
        font-size: 0.64rem;
        font-weight: 600;
        letter-spacing: 0.2em;
        color: var(--qtc-muted, #746a60);
        flex-shrink: 0;
        font-variant-numeric: tabular-nums;
      }

      .qtc-loader-track {
        position: relative;
        flex: 1;
        height: 2px;
        border-radius: 99px;
        background: var(--qtc-track, rgba(38, 35, 32, 0.16));
        overflow: hidden;
      }

      .qtc-loader-fill {
        position: absolute;
        inset: 0;
        background: var(--qtc-accent, #9a5a42);
        transform-origin: left center;
        transform: scaleX(0);
      }

      .qtc-loader-fill.is-running {
        animation: qtcSingleLoad 4.8s linear forwards;
      }

      .qtc-stage.is-paused .qtc-loader-fill.is-running {
        animation-play-state: paused;
      }

      @keyframes qtcSingleLoad {
        from { transform: scaleX(0); }
        to { transform: scaleX(1); }
      }

      /* ================= THEME VARIANTS ================= */
      .qtc-variant-classic {
        --qtc-rule: var(--hairline, rgba(38, 35, 32, 0.14));
        --qtc-track: rgba(38, 35, 32, 0.18);
        --qtc-accent: var(--clay, #9a5a42);
        --qtc-soft-accent: var(--cream-accent, #f2dec5);
        --qtc-muted: var(--muted, #746a60);
        --qtc-radius: 22px;
        --qtc-edge: rgba(255, 255, 255, 0.22);
      }

      .has-photo-bg .qtc-variant-classic {
        --qtc-rule: rgba(250, 246, 238, 0.28);
        --qtc-track: rgba(250, 246, 238, 0.28);
        --qtc-accent: var(--cream-accent, #f2dec5);
        --qtc-muted: rgba(250, 246, 238, 0.82);
      }
      .has-photo-bg .qtc-variant-classic .qtc-loader-label {
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.45);
      }

      .qtc-variant-editorial {
        --qtc-rule: rgba(17, 17, 17, 0.14);
        --qtc-track: rgba(17, 17, 17, 0.18);
        --qtc-accent: #111111;
        --qtc-soft-accent: #dfd1be;
        --qtc-muted: #6b645c;
        --qtc-radius: 2px;
        --qtc-edge: rgba(17, 17, 17, 0.2);
      }
      .qtc-variant-editorial .qtc-couple-name {
        font-family: 'Bodoni Moda', Georgia, serif;
      }
      .qtc-variant-editorial .qtc-canvas::after {
        border-radius: 0;
      }
      .ed-has-photo-bg .qtc-variant-editorial {
        --qtc-rule: rgba(250, 249, 246, 0.28);
        --qtc-track: rgba(250, 249, 246, 0.28);
        --qtc-accent: #e4d5c3;
        --qtc-muted: rgba(250, 249, 246, 0.82);
      }

      .qtc-variant-dark {
        --qtc-rule: rgba(255, 255, 255, 0.12);
        --qtc-track: rgba(255, 255, 255, 0.2);
        --qtc-accent: #ffffff;
        --qtc-soft-accent: rgba(255, 255, 255, 0.85);
        --qtc-muted: rgba(255, 255, 255, 0.65);
        --qtc-radius: 18px;
        --qtc-edge: rgba(255, 255, 255, 0.16);
      }

      @media (max-width: 767.98px) {
        .qtc-section {
          margin-bottom: 3.4rem;
          padding-bottom: 2.6rem;
        }
        .qtc-stage {
          max-width: 340px;
        }
        .qtc-loader-wrap {
          max-width: 250px;
        }
        .qtc-top-bar {
          top: 20px;
          left: 22px;
          right: 22px;
        }
        .qtc-bottom-bar {
          left: 22px;
          right: 22px;
          bottom: 20px;
        }
      }
    </style>

    <script>
      (function () {
        function bootCoupleShowcases() {
          document.querySelectorAll('[data-couple-showcase]').forEach(function (stage) {
            if (stage.dataset.showcaseBooted === '1') return;
            stage.dataset.showcaseBooted = '1';

            const slides = Array.from(stage.querySelectorAll('.qtc-slide'));
            const loaderFill = stage.querySelector('[data-loader-fill]');
            const counterEl = stage.querySelector('[data-counter]');
            const labelCurEl = stage.querySelector('[data-cur-num]');
            const captionEl = stage.querySelector('[data-active-caption]');
            const zoomBtn = stage.querySelector('[data-active-zoom]');
            const prevBtn = stage.querySelector('[data-tap-prev]');
            const nextBtn = stage.querySelector('[data-tap-next]');
            const total = slides.length;
            if (total <= 1) return;

            const DURATION = 4800;
            let current = 0;
            let timer = null;

            function pad2(n) {
              return n < 10 ? '0' + n : String(n);
            }

            function restartBar() {
              if (!loaderFill) return;
              loaderFill.classList.remove('is-running');
              void loaderFill.offsetWidth;
              loaderFill.classList.add('is-running');
            }

            function activate(idx) {
              current = ((idx % total) + total) % total;

              slides.forEach(function (slide, i) {
                slide.classList.toggle('is-active', i === current);
              });

              const activeSlide = slides[current];
              if (counterEl) {
                counterEl.textContent = pad2(current + 1) + ' / ' + pad2(total);
              }
              if (labelCurEl) {
                labelCurEl.textContent = pad2(current + 1);
              }
              if (captionEl && activeSlide) {
                captionEl.textContent = activeSlide.dataset.caption || '';
              }
              if (zoomBtn && activeSlide) {
                zoomBtn.setAttribute('href', activeSlide.dataset.url || '#');
                zoomBtn.setAttribute('data-caption', activeSlide.dataset.caption || activeSlide.dataset.fallbackCaption || '');
              }

              restartBar();

              clearTimeout(timer);
              if (!stage.classList.contains('is-paused')) {
                timer = setTimeout(function () {
                  activate(current + 1);
                }, DURATION);
              }
            }

            if (prevBtn) {
              prevBtn.addEventListener('click', function () {
                activate(current - 1);
              });
            }
            if (nextBtn) {
              nextBtn.addEventListener('click', function () {
                activate(current + 1);
              });
            }

            // Swipe left/right on mobile
            let startX = null;
            stage.addEventListener('touchstart', function (e) {
              if (!e.touches.length) return;
              startX = e.touches[0].clientX;
            }, { passive: true });

            stage.addEventListener('touchend', function (e) {
              if (startX === null || !e.changedTouches.length) return;
              const dx = e.changedTouches[0].clientX - startX;
              startX = null;
              if (Math.abs(dx) > 36) {
                activate(dx < 0 ? current + 1 : current - 1);
              }
            }, { passive: true });

            stage.addEventListener('mouseenter', function () {
              stage.classList.add('is-paused');
              clearTimeout(timer);
            });

            stage.addEventListener('mouseleave', function () {
              stage.classList.remove('is-paused');
              activate(current);
            });

            activate(0);
          });
        }

        if (document.readyState === 'loading') {
          document.addEventListener('DOMContentLoaded', bootCoupleShowcases);
        } else {
          bootCoupleShowcases();
        }
      })();
    </script>
  @endonce

  @php
    $firstPhoto = $photos[0];
    $defaultCap = $invitation->groom_nickname . ' & ' . $invitation->bride_nickname;
  @endphp

  <div class="qtc-section qtc-variant-{{ $variant }}" data-reveal="fade-up">
    <div class="qtc-stage" data-couple-showcase>
      <div class="qtc-canvas">
        @foreach ($photos as $idx => $photo)
          <div
            class="qtc-slide {{ $idx === 0 ? 'is-active' : '' }}"
            data-url="{{ $photo['url'] }}"
            data-caption="{{ $photo['caption'] }}"
            data-fallback-caption="{{ $defaultCap }}"
          >
            <img
              src="{{ $photo['url'] }}"
              alt="{{ $photo['caption'] ?: $defaultCap }}"
              loading="{{ $idx === 0 ? 'eager' : 'lazy' }}"
            />
          </div>
        @endforeach

        <div class="qtc-vignette-top" aria-hidden="true"></div>
        <div class="qtc-vignette-bottom" aria-hidden="true"></div>

        <!-- Top Minimal Editorial Label -->
        <div class="qtc-top-bar">
          <span class="qtc-eyebrow">The Couple</span>
          @if ($count > 1)
          @endif
        </div>

        <!-- Tap Left/Right to Manually Switch -->
        @if ($count > 1)
          <button type="button" class="qtc-tap-prev" data-tap-prev aria-label="Foto sebelumnya"></button>
          <button type="button" class="qtc-tap-next" data-tap-next aria-label="Foto berikutnya"></button>
        @endif

        <!-- Bottom Integrated Magazine Typography -->
        <div class="qtc-bottom-bar">
          <div class="qtc-title-block">
            <div class="qtc-couple-name">
              {{ $invitation->groom_nickname }} <span>&amp;</span> {{ $invitation->bride_nickname }}
            </div>
            <div class="qtc-caption" data-active-caption>{{ $firstPhoto['caption'] }}</div>
          </div>
          <a
            href="{{ $firstPhoto['url'] }}"
            data-toggle="lightbox"
            data-gallery="{{ $galleryId }}"
            data-caption="{{ $firstPhoto['caption'] ?: $defaultCap }}"
            data-active-zoom
            class="qtc-zoom-link qtc-zoom-btn"
            title="Lihat ukuran penuh"
            aria-label="Perbesar foto"
          >
            <i class="bi bi-arrows-angle-expand"></i>
          </a>
        </div>
      </div>

      <!-- Hidden sibling lightbox anchors so full-screen lightbox can step through all 1-3 photos -->
      @foreach ($photos as $idx => $photo)
        @if ($idx > 0)
          <a
            href="{{ $photo['url'] }}"
            data-toggle="lightbox"
            data-gallery="{{ $galleryId }}"
            data-caption="{{ $photo['caption'] ?: $defaultCap }}"
            class="d-none"
            aria-hidden="true"
          ></a>
        @endif
      @endforeach

      @if ($count > 1)
        <div class="qtc-loader-wrap" aria-label="Progres perpindahan foto">
          <span class="qtc-loader-label" data-cur-num>01</span>
          <div class="qtc-loader-track">
            <div class="qtc-loader-fill is-running" data-loader-fill></div>
          </div>
          <span class="qtc-loader-label">{{ sprintf('%02d', $count) }}</span>
        </div>
      @endif
    </div>
  </div>
@endif
