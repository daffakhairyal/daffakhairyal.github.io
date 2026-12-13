@php
  $customUrls = $invitation->customSectionBgUrls($section);
  $scrimClass = $scrimClass ?? '';
  $scrimStyle = $scrimStyle ?? 'background: rgba(18, 15, 13, 0.72);';
  $interval = (int) ($interval ?? 6000);
  $filter = $filter ?? 'blur(4px)';
@endphp

@if (count($customUrls) > 0)
  @include('invitation.partials.bg-fader', [
    'urls' => $customUrls,
    'interval' => $interval,
    'filter' => $filter,
  ])
  @if ($scrimClass !== '')
    <div class="{{ $scrimClass }}" aria-hidden="true"></div>
  @else
    <div style="position:absolute; inset:0; z-index:1; pointer-events:none; {{ $scrimStyle }}" aria-hidden="true"></div>
  @endif
@endif
