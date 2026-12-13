@php
  $variant = $variant ?? 'light';
  $size = $size ?? 34;
  $textClass = $textClass ?? 'fs-3';
@endphp
<span class="d-inline-flex align-items-center gap-2">
  <img src="{{ asset('img/qavya-mark.svg') }}" alt="Qavya" style="width:{{ $size }}px; height:{{ $size }}px; object-fit:contain;" />
  <span class="font-serif fst-italic {{ $textClass }} fw-semibold lh-1" style="color: {{ $variant === 'dark' ? '#faf6ee' : 'var(--ink, #262320)' }};">
    Qav<span style="color: {{ $variant === 'dark' ? '#dfb887' : 'var(--clay, #9a5a42)' }};">ya</span>
  </span>
</span>
