@extends('layouts.admin')

@section('title', 'Transaksi DOKU')
@section('heading', 'Semua Transaksi & Invoice DOKU')

@section('content')
  <div class="d-flex flex-wrap gap-2 mb-3">
    @foreach ([null => 'Semua', 'paid' => 'Lunas', 'pending' => 'Pending', 'failed' => 'Gagal', 'cancelled' => 'Dibatalkan'] as $st => $label)
      <a href="{{ route('admin.orders', $st ? ['status' => $st] : []) }}"
         class="btn btn-sm rounded-pill {{ $status === $st ? 'btn-clay' : 'btn-outline-secondary' }}">
        {{ $label }}
      </a>
    @endforeach
  </div>

  <div class="adm-card p-4">
    <div class="table-responsive">
      <table class="table table-sm align-middle small mb-0">
        <thead class="table-light">
          <tr>
            <th>Invoice</th>
            <th>Pembeli &amp; Pasangan</th>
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
                <div class="fw-semibold">{{ $ord->user?->name }}</div>
                <div class="text-muted" style="font-size:0.72rem;">
                  {{ $ord->invitation ? "{$ord->invitation->groom_nickname} & {$ord->invitation->bride_nickname}" : '-' }}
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
                <span class="badge rounded-pill {{ $ord->status === 'paid' ? 'text-bg-success' : ($ord->status === 'pending' ? 'text-bg-warning' : 'text-bg-secondary') }}">
                  {{ strtoupper($ord->status) }}
                </span>
                @if ($ord->payment_channel)
                  <div class="text-muted" style="font-size:0.7rem;">{{ $ord->payment_channel }}</div>
                @endif
              </td>
              <td class="text-end">
                @if ($ord->status !== 'paid')
                  <form method="POST" action="{{ route('admin.orders.mark-paid', $ord) }}" onsubmit="return confirm('Tandai invoice {{ $ord->invoice_number }} sebagai LUNAS dan aktifkan undangan?')">
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm py-0 px-2" style="font-size:0.74rem;">
                      <i class="bi bi-check2-circle me-1"></i>Tandai Lunas
                    </button>
                  </form>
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
  </div>
@endsection
