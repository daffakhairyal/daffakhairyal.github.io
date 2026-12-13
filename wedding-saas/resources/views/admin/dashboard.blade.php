@extends('layouts.admin')

@section('title', 'Ringkasan Superadmin')
@section('heading', 'Ringkasan Bisnis & Payment Gateway')

@section('content')
  <div class="alert {{ $doku->isConfigured() ? 'alert-success' : 'alert-warning' }} rounded-4 border-0 shadow-sm small d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
      <div>
        <i class="bi {{ $doku->isConfigured() ? 'bi-check-circle-fill' : 'bi-info-circle-fill' }} me-1"></i>
        <strong>DOKU Checkout:</strong> {{ $doku->modeLabel() }}
      </div>
      <div class="mt-1">
        <i class="bi bi-google me-1"></i>
        <strong>Google OAuth:</strong> {{ $google->isConfigured() ? 'Aktif (' . ($stats['google_users'] ?? 0) . ' akun terhubung)' : 'Belum dikonfigurasi (isi GOOGLE_CLIENT_ID & GOOGLE_CLIENT_SECRET di .env)' }}
      </div>
    </div>
    <a href="{{ route('admin.settings') }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">Pengaturan DOKU &amp; Promo</a>
  </div>

  <!-- KPI Cards -->
  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
      <div class="adm-card p-3 h-100">
        <div class="small text-muted">Total Omzet Lunas</div>
        <div class="fs-4 fw-bold mt-1" style="color:var(--adm-clay)">Rp {{ number_format($stats['revenue'], 0, ',', '.') }}</div>
        <div class="small text-muted mt-1">{{ $stats['paid_orders'] }} lunas · {{ $stats['pending_orders'] }} pending</div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="adm-card p-3 h-100">
        <div class="small text-muted">Komisi Affiliate Belum Cair</div>
        <div class="fs-4 fw-bold mt-1 text-warning">Rp {{ number_format($stats['affiliate_unpaid'], 0, ',', '.') }}</div>
        <div class="small text-muted mt-1">Sudah cair: Rp {{ number_format($stats['affiliate_paid'], 0, ',', '.') }}</div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <a href="{{ route('admin.users') }}" class="text-decoration-none text-reset">
        <div class="adm-card p-3 h-100">
          <div class="small text-muted d-flex justify-content-between">
            <span>Total User &amp; Undangan</span>
            <span style="color:var(--adm-clay)">Lihat →</span>
          </div>
          <div class="fs-4 fw-bold mt-1">{{ $stats['users'] }} User</div>
          <div class="small text-muted mt-1">{{ $stats['invitations'] }} undangan · {{ $stats['google_users'] ?? 0 }} via Google</div>
        </div>
      </a>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="adm-card p-3 h-100">
        <div class="small text-muted">Katalog Aktif</div>
        <div class="fs-4 fw-bold mt-1">{{ $stats['active_packages'] }} Paket</div>
        <div class="small text-muted mt-1">{{ $stats['active_discounts'] }} voucher diskon aktif</div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-7">
      <div class="adm-card p-4 h-100">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2 class="h6 fw-semibold mb-0">Transaksi DOKU Terbaru</h2>
          <a href="{{ route('admin.orders') }}" class="small text-decoration-none" style="color:var(--adm-clay)">Lihat semua →</a>
        </div>
        <div class="table-responsive">
          <table class="table table-sm align-middle small mb-0">
            <thead class="table-light">
              <tr>
                <th>Invoice</th>
                <th>User / Pasangan</th>
                <th>Total</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($recentOrders as $ord)
                <tr>
                  <td class="fw-semibold">{{ $ord->invoice_number }}</td>
                  <td>
                    <div>{{ $ord->user?->name }}</div>
                    <div class="text-muted" style="font-size:0.72rem;">
                      {{ $ord->invitation ? $ord->invitation->displayName() : '-' }} · {{ $ord->package?->name }}
                    </div>
                  </td>
                  <td class="fw-semibold">Rp {{ number_format($ord->final_amount, 0, ',', '.') }}</td>
                  <td>
                    <span class="badge rounded-pill {{ $ord->status === 'paid' ? 'text-bg-success' : ($ord->status === 'pending' ? 'text-bg-warning' : 'text-bg-secondary') }}">
                      {{ strtoupper($ord->status) }}
                    </span>
                  </td>
                </tr>
              @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="adm-card p-4 h-100">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2 class="h6 fw-semibold mb-0">Komisi Affiliate Terbaru (10%)</h2>
          <a href="{{ route('admin.affiliates') }}" class="small text-decoration-none" style="color:var(--adm-clay)">Kelola pencairan →</a>
        </div>
        <div class="d-flex flex-column gap-2">
          @forelse ($recentCommissions as $com)
            <div class="p-2.5 rounded-3 border d-flex justify-content-between align-items-center gap-2 small">
              <div>
                <div class="fw-semibold">{{ $com->referrer?->name }}</div>
                <div class="text-muted" style="font-size:0.74rem;">Dari: {{ $com->referredUser?->name }} ({{ $com->commission_rate }}%)</div>
              </div>
              <div class="text-end">
                <div class="fw-bold text-success">Rp {{ number_format($com->commission_amount, 0, ',', '.') }}</div>
                <span class="badge {{ $com->status === 'paid_out' ? 'text-bg-success' : 'text-bg-warning' }}" style="font-size:0.65rem;">
                  {{ $com->status === 'paid_out' ? 'Sudah Cair' : 'Belum Cair' }}
                </span>
              </div>
            </div>
          @empty
            <div class="text-center text-muted small py-4">Belum ada komisi affiliate tercatat.</div>
          @endforelse
        </div>
      </div>
    </div>
  </div>
@endsection
