/* =========================================================
   UndanganKu Invitation Core (shared by app-inspired themes)
   - Scroll lock & fresh-load reset
   - Locked full-screen scroll-driven stage (wheel / touch / keys)
   - Countdown, audio, RSVP AJAX + anti-spam, copy, reveal, video
   ========================================================= */
(function (w, d) {
  'use strict';

  const root = d.documentElement;
  const Core = {};

  /* ---------- Scroll lock ---------- */
  Core.lockScroll = function () {
    root.style.scrollBehavior = 'auto';
    root.classList.add('scroll-locked');
    if (d.body) d.body.classList.add('scroll-locked');
    w.scrollTo(0, 0);
  };

  Core.unlockScroll = function () {
    root.classList.remove('scroll-locked');
    if (d.body) d.body.classList.remove('scroll-locked');
    w.scrollTo(0, 0);
    requestAnimationFrame(() => {
      root.style.scrollBehavior = 'smooth';
    });
  };

  Core.isMobile = function () {
    return (w.innerWidth || root.clientWidth) <= 768;
  };

  /* ---------- Toast ---------- */
  Core.toast = function (msg) {
    let t = d.getElementById('invToast');
    if (!t) {
      t = d.createElement('div');
      t.id = 'invToast';
      t.className = 'inv-toast';
      t.setAttribute('role', 'status');
      d.body.appendChild(t);
    }
    t.textContent = msg;
    t.classList.add('is-visible');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.remove('is-visible'), 2600);
  };

  /* ---------- Audio (auto-pause saat keluar browser / pindah tab / kunci layar) ---------- */
  Core.createAudio = function (audioEl, onState) {
    let playing = false;
    let pausedBySystem = false;

    const api = {
      play() {
        if (!audioEl) return;
        pausedBySystem = false;
        audioEl.volume = 0.2;
        const p = audioEl.play();
        if (p && typeof p.then === 'function') {
          p.then(() => {
            playing = true;
            onState && onState(true);
          }).catch(() => {
            playing = false;
            onState && onState(false);
          });
        } else {
          playing = true;
          onState && onState(true);
        }
      },
      pause() {
        pausedBySystem = false;
        if (!audioEl) return;
        audioEl.pause();
        playing = false;
        onState && onState(false);
      },
      toggle() {
        playing ? api.pause() : api.play();
      },
      isPlaying() {
        return playing;
      },
    };

    function handleLeave(permanent) {
      if (!audioEl) return;
      const wasActive = playing || !audioEl.paused;
      if (!wasActive) return;
      audioEl.pause();
      playing = false;
      pausedBySystem = !permanent;
      onState && onState(false);
    }

    function handleReturn() {
      if (!pausedBySystem || d.hidden) return;
      api.play();
    }

    d.addEventListener('visibilitychange', () => {
      if (d.hidden) handleLeave(false);
      else handleReturn();
    });

    w.addEventListener('pagehide', () => handleLeave(true));
    w.addEventListener('beforeunload', () => handleLeave(true));
    w.addEventListener('freeze', () => handleLeave(false));

    w.addEventListener('blur', () => {
      setTimeout(() => {
        const activeTag = d.activeElement ? d.activeElement.tagName : '';
        if (d.hidden || (!d.hasFocus() && activeTag !== 'IFRAME')) {
          handleLeave(false);
        }
      }, 120);
    });

    w.addEventListener('focus', () => {
      if (!d.hidden) handleReturn();
    });

    if (audioEl) {
      audioEl.addEventListener('pause', () => {
        if (!pausedBySystem && playing) {
          playing = false;
          onState && onState(false);
        }
      });
    }

    return api;
  };

  /* ---------- Countdown ---------- */
  Core.countdown = function (targetMs, onTick) {
    function tick() {
      const diff = Math.max(0, targetMs - Date.now());
      const s = Math.floor(diff / 1000);
      onTick({
        days: Math.floor(s / 86400),
        hours: Math.floor((s % 86400) / 3600),
        minutes: Math.floor((s % 3600) / 60),
        seconds: s % 60,
        done: diff <= 0,
      });
    }
    tick();
    return setInterval(tick, 1000);
  };

  /* ---------- Locked full-screen scroll-driven stage ----------
     Page scroll stays locked; wheel / touch / keyboard drive progress 0 -> 1.
     Only when progress reaches 100% does onFinish fire (next section opens). */
  Core.createLockedStage = function (opts) {
    const el = opts.el;
    const render = opts.render || function () {};
    const onFinish = opts.onFinish || function () {};
    const wheelDivisor = opts.wheelDivisor || 1100;
    const touchDivisor = opts.touchDivisor || 780;

    let state = 'idle'; // idle | active | done
    let current = 0;
    let target = 0;
    let rafId = null;
    let auto = false;
    let lastY = null;
    let velocity = 0;

    function draw() {
      render(Math.min(Math.max(current, 0), 1), Core.isMobile());
    }

    function finish() {
      if (state !== 'active') return;
      state = 'done';
      auto = false;
      if (rafId) cancelAnimationFrame(rafId);
      rafId = null;
      current = 1;
      draw();
      onFinish();
    }

    function loop() {
      rafId = null;
      if (state !== 'active') return;

      if (lastY === null && Math.abs(velocity) > 0.0005) {
        target = Math.min(1, Math.max(0, target + velocity));
        velocity *= 0.88;
      } else if (lastY === null) {
        velocity = 0;
      }

      if (auto) target = Math.min(1, target + 0.016);

      current += (target - current) * (auto ? 0.16 : 0.14);
      if (Math.abs(target - current) < 0.001) current = target;

      draw();

      if (current >= 0.992 && target >= 0.995) {
        finish();
        return;
      }

      if (auto || Math.abs(target - current) > 0.0008 || Math.abs(velocity) > 0.0005) {
        rafId = requestAnimationFrame(loop);
      }
    }

    function kick() {
      if (state === 'active' && !rafId) rafId = requestAnimationFrame(loop);
    }

    const ignore = (e) => e.target && e.target.closest && e.target.closest('.demo-top-bar');

    w.addEventListener('wheel', (e) => {
      if (state !== 'active' || ignore(e)) return;
      e.preventDefault();
      auto = false;
      const delta = Math.max(-130, Math.min(130, e.deltaY));
      target = Math.min(1, Math.max(0, target + delta / wheelDivisor));
      kick();
    }, { passive: false });

    w.addEventListener('touchstart', (e) => {
      if (state !== 'active' || ignore(e)) return;
      if (e.touches && e.touches.length) {
        lastY = e.touches[0].clientY;
        velocity = 0;
        auto = false;
      }
    }, { passive: true });

    w.addEventListener('touchmove', (e) => {
      if (state !== 'active' || ignore(e)) return;
      if (!e.touches || !e.touches.length) return;
      e.preventDefault();
      const y = e.touches[0].clientY;
      if (lastY === null) {
        lastY = y;
        return;
      }
      const dy = lastY - y;
      lastY = y;
      const step = Math.max(-0.075, Math.min(0.075, dy / touchDivisor));
      target = Math.min(1, Math.max(0, target + step));
      velocity = Math.max(-0.024, Math.min(0.024, step * 0.45));
      kick();
    }, { passive: false });

    w.addEventListener('touchend', () => {
      if (state !== 'active') return;
      lastY = null;
      kick();
    }, { passive: true });

    w.addEventListener('touchcancel', () => {
      lastY = null;
      velocity = 0;
    }, { passive: true });

    w.addEventListener('keydown', (e) => {
      if (state !== 'active') return;
      if (['ArrowDown', 'PageDown', ' ', 'Enter'].includes(e.key)) {
        e.preventDefault();
        auto = false;
        target = Math.min(1, target + 0.16);
        kick();
      } else if (['ArrowUp', 'PageUp'].includes(e.key)) {
        e.preventDefault();
        auto = false;
        target = Math.max(0, target - 0.16);
        kick();
      }
    });

    w.addEventListener('scroll', () => {
      if (state === 'active') w.scrollTo(0, 0);
    }, { passive: true });

    w.addEventListener('resize', () => {
      if (state === 'active') draw();
    }, { passive: true });

    return {
      start() {
        state = 'active';
        current = 0;
        target = 0;
        velocity = 0;
        auto = false;
        Core.lockScroll();
        draw();
      },
      autoPlay() {
        if (state !== 'active') return;
        auto = true;
        kick();
      },
      isActive() {
        return state === 'active';
      },
    };
  };

  /* ---------- Reveal on scroll ---------- */
  Core.initReveal = function (selector) {
    const items = d.querySelectorAll(selector || '[data-reveal]');
    if (!('IntersectionObserver' in w)) {
      items.forEach((el) => el.classList.add('is-revealed'));
      return;
    }
    const obs = new IntersectionObserver((entries, o) => {
      entries.forEach((e) => {
        if (e.isIntersecting) {
          e.target.style.transitionDelay = `${e.target.dataset.delay || 0}ms`;
          e.target.classList.add('is-revealed');
          o.unobserve(e.target);
        }
      });
    }, { threshold: 0.01, rootMargin: '0px 0px 90px 0px' });
    items.forEach((el) => obs.observe(el));
  };

  /* ---------- Copy account number ---------- */
  Core.initCopy = function (selector) {
    d.querySelectorAll(selector || '.copy-account-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const text = btn.dataset.copy || '';
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).catch(() => {});
        } else {
          const ta = d.createElement('textarea');
          ta.value = text;
          d.body.appendChild(ta);
          ta.select();
          try { d.execCommand('copy'); } catch (err) { /* noop */ }
          ta.remove();
        }
        Core.toast(`No. Rekening ${btn.dataset.label || ''} berhasil disalin!`);
      });
    });
  };

  /* ---------- YouTube video ---------- */
  Core.initVideo = function (o) {
    if (!o.frame || !o.playBtn) return;
    o.playBtn.addEventListener('click', () => {
      o.onPlay && o.onPlay();
      const yt = o.frame.dataset.youtubeId;
      o.mount.innerHTML = `<iframe src="https://www.youtube.com/embed/${encodeURIComponent(yt)}?autoplay=1&rel=0" allow="autoplay; encrypted-media" allowfullscreen title="Video"></iframe>`;
      o.poster && o.poster.classList.add('is-hidden');
      o.closeBtn && o.closeBtn.classList.remove('d-none');
    });
    o.closeBtn && o.closeBtn.addEventListener('click', () => {
      o.mount.innerHTML = '';
      o.poster && o.poster.classList.remove('is-hidden');
      o.closeBtn.classList.add('d-none');
      o.onClose && o.onClose();
    });
  };

  /* ---------- RSVP + Guestbook ---------- */
  Core.attendanceLabel = function (att, count) {
    if (att === 'hadir') return `Hadir (${count || 1})`;
    if (att === 'ragu') return 'Masih Ragu';
    return 'Tidak Hadir';
  };

  Core.initRsvp = function (o) {
    const form = o.form;
    if (!form) return;
    const counter = o.counterEl;
    const textarea = form.querySelector('[name="message"]');
    if (textarea && counter) {
      textarea.addEventListener('input', () => {
        counter.textContent = `${textarea.value.length} / 400`;
      });
    }

    function bump(id) {
      const el = d.getElementById(id);
      if (el) el.textContent = Number(el.textContent || 0) + 1;
    }

    function prepend(data) {
      const empty = d.getElementById('emptyWishState');
      if (empty) empty.remove();
      const card = o.renderCard(data);
      if (o.listEl && card) o.listEl.prepend(card);
      if (o.scrollBox) o.scrollBox.scrollTo({ top: 0, behavior: 'smooth' });
      bump('totalWishesCount');
      if (data.attendance === 'hadir') bump('hadirWishesCount');
      else if (data.attendance === 'tidak_hadir') bump('tidakHadirWishesCount');
      else if (data.attendance === 'ragu') bump('raguWishesCount');
    }

    function resetForm() {
      form.reset();
      if (counter) counter.textContent = '0 / 400';
      o.onReset && o.onReset();
    }

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = form.querySelector('[type="submit"]');
      const fd = new FormData(form);

      if (form.dataset.isDemo === '1') {
        prepend({
          guest_name: fd.get('guest_name'),
          attendance: fd.get('attendance'),
          guest_count: fd.get('guest_count'),
          message: fd.get('message'),
          created_at: 'baru saja',
        });
        Core.toast('Mode Demo: Konfirmasi & ucapan ditambahkan (simulasi).');
        resetForm();
        return;
      }

      const label = btn ? btn.innerHTML : '';
      if (btn) {
        btn.disabled = true;
        btn.textContent = 'Mengirim...';
      }
      try {
        const tokenMeta = d.querySelector('meta[name="csrf-token"]');
        const res = await fetch(form.action, {
          method: 'POST',
          headers: { Accept: 'application/json', 'X-CSRF-TOKEN': tokenMeta ? tokenMeta.content : '' },
          body: fd,
        });
        const data = await res.json();
        if (res.ok && data.ok) {
          if (data.rsvp) prepend({ ...data.rsvp, created_at: data.rsvp.created_at || 'baru saja' });
          Core.toast(data.message || 'Terima kasih!');
          resetForm();
        } else {
          Core.toast(data.message || 'Periksa kembali isian formulir Anda.');
        }
      } catch (err) {
        Core.toast('Terjadi kesalahan jaringan.');
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = label;
        }
      }
    });
  };

  /* ---------- Fresh load: always start at cover ---------- */
  if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
  if (w.location.hash) history.replaceState(null, '', w.location.pathname + w.location.search);

  w.InvCore = Core;
})(window, document);
