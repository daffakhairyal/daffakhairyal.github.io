@extends('layouts.dashboard')

@section('title', 'Detail Invoice')
@section('heading', 'Invoice ' . $order->invoice_number)

@section('content')
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <div class="dash-card p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 pb-3 mb-3 border-bottom">
          <div>
            <div class="small text-muted">Nomor Invoice</div>
            <h2 class="h5 fw-bold font-monospace mb-0">{{ $order->invoice_number }}</h2>
          </div>
          <span class="badge rounded-pill px-3 py-2 {{ $order->status === 'paid' ? 'text-bg-success' : ($order->status === 'pending' ? 'text-bg-warning' : 'text-bg-secondary') }}">
            {{ $order->status === 'paid' ? 'LUNAS' : strtoupper($order->status) }}
          </span>
        </div>

        <dl class="row small mb-4">
          <dt class="col-sm-4 text-muted">Undangan</dt>
          <dd class="col-sm-8 fw-semibold">{{ $order->invitation ? $order->invitation->displayName() : '-' }}</dd>
          <dt class="col-sm-4 text-muted">Paket</dt>
          <dd class="col-sm-8">{{ $order->package?->name ?: '-' }}</dd>
          <dt class="col-sm-4 text-muted">Harga Paket</dt>
          <dd class="col-sm-8">Rp {{ number_format($order->base_amount, 0, ',', '.') }}</dd>
          @if ($order->promo_discount_amount > 0)
            <dt class="col-sm-4 text-muted">Diskon Promo ({{ $order->discount_code }})</dt>
            <dd class="col-sm-8 text-success">-Rp {{ number_format($order->promo_discount_amount, 0, ',', '.') }}</dd>
          @endif
          @if ($order->referral_discount_amount > 0)
            <dt class="col-sm-4 text-muted">Diskon Referral</dt>
            <dd class="col-sm-8 text-primary">-Rp {{ number_format($order->referral_discount_amount, 0, ',', '.') }}</dd>
          @endif
          <dt class="col-sm-4 text-muted">Total Dibayar</dt>
          <dd class="col-sm-8 fs-5 fw-bold" style="color:var(--clay)">Rp {{ number_format($order->final_amount, 0, ',', '.') }}</dd>
          <dt class="col-sm-4 text-muted">Channel</dt>
          <dd class="col-sm-8">{{ $order->payment_channel ?: strtoupper($order->payment_gateway) }}</dd>
          @if ($order->paid_at)
            <dt class="col-sm-4 text-muted">Waktu Lunas</dt>
            <dd class="col-sm-8">{{ $order->paid_at->format('d M Y H:i') }} WIB</dd>
          @elseif ($order->status === 'pending' && $order->expires_at)
            <dt class="col-sm-4 text-muted">Batas Pembayaran</dt>
            <dd class="col-sm-8 text-warning-emphasis fw-semibold">{{ $order->expires_at->format('d M Y H:i') }} WIB</dd>
          @endif
          @if ($order->failure_reason)
            <dt class="col-sm-4 text-muted">Keterangan</dt>
            <dd class="col-sm-8 text-danger">{{ $order->failure_reason }}</dd>
          @endif
        </dl>

        <div class="d-flex flex-wrap gap-2">
          @if ($order->status === 'paid' && $order->invitation)
            <a href="{{ route('dashboard.content') }}" class="btn btn-clay px-4">
              <i class="bi bi-pencil-square me-1"></i> Kelola Konten Undangan
            </a>
            <a href="{{ route('invitation.show', $order->invitation->slug) }}" target="_blank" class="btn btn-outline-secondary">
              <i class="bi bi-box-arrow-up-right me-1"></i> Buka Undangan Live
            </a>
          @elseif ($order->status === 'pending' && $order->payment_url)
            <a href="{{ $order->payment_url }}" class="btn btn-clay px-4">
              <i class="bi bi-credit-card me-1"></i> Lanjutkan Pembayaran DOKU
            </a>
            @if ($order->payment_gateway === 'doku' && ! empty($doku) && $doku->isConfigured())
              <form method="POST" action="{{ route('dashboard.billing.sync', $order->invoice_number) }}">
                @csrf
                <button type="submit" class="btn btn-outline-success">
                  <i class="bi bi-arrow-repeat me-1"></i> Cek Status Pembayaran
                </button>
              </form>
            @endif
          @elseif ($order->invitation && $order->invitation->payment_status === 'pending')
            <a href="{{ route('dashboard.billing.checkout', $order->invitation) }}" class="btn btn-clay px-4">
              Ulangi Pembayaran
            </a>
          @endif
          <a href="{{ route('dashboard.billing') }}" class="btn btn-outline-secondary ms-auto">Semua Tagihan</a>
        </div>
      </div>
    </div>
  </div>
@endsection
