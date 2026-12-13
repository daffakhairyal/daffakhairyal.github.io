@php
  $pkgLabel = isset($invitation) ? $invitation->packageName() : ($packageName ?? 'Paket Aktif');
  $isPending = isset($invitation) && $invitation->isPendingPayment();
  $compact = ! empty($compact);
@endphp
<div class="{{ $compact ? 'p-3 rounded-3 border bg-light' : 'dash-card p-4 text-center' }}" style="border-style:dashed !important; border-color:rgba(36,32,29,0.22) !important;">
  @if ($compact)
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
      <div class="d-flex align-items-start gap-2">
        <i class="bi bi-lock-fill text-muted mt-0.5"></i>
        <div class="small">
          <div class="fw-semibold text-dark">{{ $title ?? 'Fitur Terkunci' }}</div>
          <div class="text-muted" style="font-size:0.76rem;">
            {{ $description ?? "Fitur ini tidak termasuk dalam paket {$pkgLabel}." }}
          </div>
        </div>
      </div>
      @if ($isPending)
        <a href="{{ route('dashboard.billing.checkout', $invitation) }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3" style="font-size:0.74rem;">
          Ganti Paket
        </a>
      @endif
    </div>
  @else
    <div class="mx-auto mb-2 d-inline-flex align-items-center justify-content-center rounded-circle" style="width:48px;height:48px;background:var(--clay-soft);color:var(--clay);">
      <i class="bi bi-lock-fill fs-5"></i>
    </div>
    <h3 class="h6 fw-semibold mb-1">{{ $title ?? 'Fitur Tidak Tersedia di Paket Ini' }}</h3>
    <p class="small text-muted mx-auto mb-3" style="max-width:460px;">
      {{ $description ?? "Fitur ini tidak diaktifkan pada paket {$pkgLabel} sesuai pengaturan Harga & Paket." }}
    </p>
    @if ($isPending)
      <a href="{{ route('dashboard.billing.checkout', $invitation) }}" class="btn btn-clay btn-sm rounded-pill px-4">
        <i class="bi bi-arrow-up-circle me-1"></i> Pilih Paket Lain di Checkout
      </a>
    @else
      <span class="badge rounded-pill text-bg-light border px-3 py-2">Paket aktif: {{ $pkgLabel }}</span>
    @endif
  @endif
</div>
