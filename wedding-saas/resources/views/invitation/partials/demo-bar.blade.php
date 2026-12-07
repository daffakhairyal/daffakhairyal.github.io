{{-- Shared floating demo theme switcher (self-contained styles so any layout can include it) --}}
<style>
  .demo-top-bar{position:fixed;top:0;left:0;right:0;z-index:1090;background:rgba(10,10,10,.92);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);color:#faf6ee;border-bottom:1px solid rgba(255,255,255,.12);padding:.45rem .75rem;font-size:.78rem;font-family:system-ui,-apple-system,'Segoe UI',sans-serif}
  .demo-top-bar .demo-bar-inner{display:flex;align-items:center;justify-content:space-between;gap:.5rem;flex-wrap:nowrap;max-width:1320px;margin:0 auto}
  .demo-top-bar .demo-pills-scroll{display:flex;align-items:center;gap:.4rem;overflow-x:auto;scrollbar-width:none;flex:1;min-width:0}
  .demo-top-bar .demo-pills-scroll::-webkit-scrollbar{display:none}
  .demo-top-bar .demo-back{color:#fff;text-decoration:none;font-weight:600;margin-right:.25rem}
  .demo-theme-pill{padding:.28rem .72rem;border-radius:999px;border:1px solid rgba(255,255,255,.24);color:rgba(255,255,255,.82);text-decoration:none;font-size:.74rem;white-space:nowrap;transition:all .2s ease}
  .demo-theme-pill:hover,.demo-theme-pill.is-active{background:#f2dec5;border-color:#f2dec5;color:#1c1815;font-weight:600}
  .demo-use-btn{flex-shrink:0;white-space:nowrap;background:#f2dec5;color:#1c1815;font-size:.72rem;font-weight:600;border-radius:999px;padding:.3rem .8rem;text-decoration:none}
</style>
<div class="demo-top-bar">
  <div class="demo-bar-inner">
    <div class="demo-pills-scroll">
      <a href="{{ route('landing') }}" class="demo-back">←</a>
      @foreach ($themes as $key => $meta)
        <a href="{{ route('demo.show', ['theme' => $key, 'p' => $guestSalutation, 'n' => $guestName]) }}"
           class="demo-theme-pill {{ $invitation->theme === $key ? 'is-active' : '' }}">
          {{ $meta['short'] ?? explode(' ', $meta['name'])[0] }}
        </a>
      @endforeach
    </div>
    <a href="{{ route('register', ['theme' => $invitation->theme]) }}" class="demo-use-btn">Pakai →</a>
  </div>
</div>
