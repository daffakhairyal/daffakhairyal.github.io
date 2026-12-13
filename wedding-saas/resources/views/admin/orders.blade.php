@extends('layouts.admin')

@section('title', 'Transaksi DOKU')
@section('heading', 'Semua Transaksi DOKU & Audit Trail')

@section('content')
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex flex-wrap gap-2">
      @foreach ([null => 'Semua', 'paid' => 'Lunas', 'pending' => 'Pending', 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal', 'cancelled' => 'Dibatalkan'] as $st => $label)
        <a href="{{ route('admin.orders', array_filter(['status' => $st, 'q' => $search])) }}"
           class="btn btn-sm rounded-pill {{ $status === $st ? 'btn-clay' : 'btn-outline-secondary' }}">
          {{ $label }}
        </a>
      @endforeach
    </div>

    <form method="GET" action="{{ route('admin.orders') }}" class="d-flex gap-1">
      @if ($status)
        <input type="hidden" name="status" value="{{ $status }}" />
      @endif
      <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" style="width:230px;" placeholder="Cari invoice / nama / email..." />
      <button type="submit" class="btn btn-clay btn-sm">Cari</button>
    </form>
  </div>

  <div class="adm-card p-4 mb-4">
    <div class="table-responsive">
      <table class="table table-sm align-middle small mb-0">
        <thead class="table-light">
          <tr>
            <th>Invoice</th>
            <th>Pembeli &amp; Undangan</th>
            <th>Paket</th>
            <th>Potongan</th>
            <th>Total Bayar</th>
            <th>Channel / Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($orders as $ord)
            <tr>
              <td>
                <div class="fw-bold font-monospace">{{ $ord->invoice_number }}</div>
                <div class="text-muted" style="font-size:0.72rem;">{{ $ord->created_at->format('d M Y H:i') }}</div>
              </td>
              <td>
                <div class="fw-semibold">
                  @if ($ord->user)
                    <a href="{{ route('admin.users.show', $ord->user) }}" class="text-decoration-none text-dark">{{ $ord->user->name }}</a>
                  @else
                    -
                  @endif
                </div>
                <div class="text-muted" style="font-size:0.72rem;">
                  {{ $ord->invitation ? $ord->invitation->displayName() : '-' }}
                </div>
              </td>
              <td>
                <div>{{ $ord->package?->name ?: '-' }}</div>
                <div class="text-muted" style="font-size:0.72rem;">Rp {{ number_format($ord->base_amount, 0, ',', '.') }}</div>
              </td>
              <td style="font-size:0.74rem;">
                @if ($ord->promo_discount_amount > 0)
                  <div class="text-success">Promo ({{ $ord->discount_code }}): -Rp {{ number_format($ord->promo_discount_amount, 0, ',', '.') }}</div>
                @endif
                @if ($ord->referral_discount_amount > 0)
                  <div class="text-primary">Referral: -Rp {{ number_format($ord->referral_discount_amount, 0, ',', '.') }}</div>
                @endif
                @if ($ord->promo_discount_amount === 0 && $ord->referral_discount_amount === 0)
                  <span class="text-muted">-</span>
                @endif
              </td>
              <td class="fw-bold">Rp {{ number_format($ord->final_amount, 0, ',', '.') }}</td>
              <td>
                <span class="badge rounded-pill {{ $ord->status === 'paid' ? 'text-bg-success' : ($ord->status === 'pending' ? 'text-bg-warning' : ($ord->status === 'failed' ? 'text-bg-danger' : 'text-bg-secondary')) }}">
                  {{ strtoupper($ord->status) }}
                </span>
                @if ($ord->payment_channel)
                  <div class="text-muted" style="font-size:0.7rem;">{{ $ord->payment_channel }}</div>
                @endif
                @if ($ord->failure_reason)
                  <div class="text-danger" style="font-size:0.68rem;">{{ \Illuminate\Support\Str::limit($ord->failure_reason, 48) }}</div>
                @endif
              </td>
              <td class="text-end">
                @if ($ord->status !== 'paid')
                  <div class="d-inline-flex gap-1">
                    @if ($ord->payment_gateway === 'doku' && $doku->isConfigured())
                      <form method="POST" action="{{ route('admin.orders.sync', $ord) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size:0.72rem;" title="Cek status real-time ke API DOKU">
                          <i class="bi bi-arrow-repeat"></i> Sync
                        </button>
                      </form>
                    @endif
                    <form method="POST" action="{{ route('admin.orders.mark-paid', $ord) }}" onsubmit="return confirm('Tandai invoice {{ $ord->invoice_number }} sebagai LUNAS dan aktifkan undangan?')">
                      @csrf
                      <button type="submit" class="btn btn-success btn-sm py-0 px-2" style="font-size:0.72rem;">
                        <i class="bi bi-check2-circle me-1"></i>Lunas
                      </button>
                    </form>
                  </div>
                @else
                  <span class="text-muted" style="font-size:0.72rem;">{{ $ord->paid_at?->format('d/m H:i') }}</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($orders->hasPages())
      <div class="mt-3 d-flex justify-content-end">
        {{ $orders->links('pagination::bootstrap-5') }}
      </div>
    @endif
  </div>

  <!-- Audit Log Payment Events -->
  <div class="adm-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h2 class="h6 fw-semibold mb-0"><i class="bi bi-shield-check me-1" style="color:var(--adm-clay)"></i> Log Audit Transaksi &amp; Webhook (20 Terbaru)</h2>
        <div class="text-muted" style="font-size:0.75rem;">Mencatat checkout, webhook DOKU, verifikasi signature, sinkronisasi status, dan deteksi anomali nominal.</div>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-sm align-middle small mb-0">
        <thead class="table-light">
          <tr>
            <th>Waktu</th>
            <th>Invoice</th>
            <th>Event</th>
            <th>Channel / Nominal</th>
            <th>Keterangan</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($recentEvents as $ev)
            @php
              $isAlert = in_array($ev->event_type, ['webhook_invalid_sig', 'webhook_amount_mismatch', 'sync_amount_mismatch', 'duplicate_paid_alert', 'checkout_failed'], true);
            @endphp
            <tr class="{{ $isAlert ? 'table-danger' : '' }}">
              <td class="text-muted text-nowrap" style="font-size:0.74rem;">{{ $ev->created_at?->format('d/m H:i:s') }}</td>
              <td class="font-monospace" style="font-size:0.74rem;">{{ $ev->invoice_number ?: '-' }}</td>
              <td>
                <span class="badge rounded-pill {{ $isAlert ? 'text-bg-danger' : ($ev->event_type === 'order_paid' || $ev->event_type === 'late_payment_recovered' ? 'text-bg-success' : 'text-bg-light border text-dark') }}" style="font-size:0.68rem;">
                  {{ $ev->event_type }}
                </span>
              </td>
              <td style="font-size:0.74rem;">
                {{ $ev->channel ?: '-' }}
                @if ($ev->amount !== null)
                  · <strong>Rp {{ number_format($ev->amount, 0, ',', '.') }}</strong>
                @endif
              </td>
              <td style="font-size:0.74rem;">
                {{ $ev->message }}
                @if ($ev->ip_address)
                  <span class="text-muted ms-1">({{ $ev->ip_address }})</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada log audit transaksi tercatat.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
