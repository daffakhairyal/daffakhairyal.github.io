@extends('layouts.admin')

@section('title', 'Daftar User Terdaftar')
@section('heading', 'Daftar User Terdaftar')

@section('content')
  <!-- KPI Ringkasan User -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
      <div class="adm-card p-3 h-100">
        <div class="small text-muted">Total Akun Terdaftar</div>
        <div class="fs-4 fw-bold mt-1">{{ number_format($kpi['total']) }}</div>
        <div class="small text-muted">{{ number_format($kpi['regular']) }} user · {{ number_format($kpi['total'] - $kpi['regular']) }} admin</div>
      </div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="adm-card p-3 h-100">
        <div class="small text-muted">User Baru Bulan Ini</div>
        <div class="fs-4 fw-bold mt-1 text-primary">{{ number_format($kpi['new_this_month']) }}</div>
        <div class="small text-muted">Sejak {{ now()->startOfMonth()->format('d M Y') }}</div>
      </div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="adm-card p-3 h-100">
        <div class="small text-muted">Akun Terhubung Google</div>
        <div class="fs-4 fw-bold mt-1 text-danger">{{ number_format($kpi['google']) }}</div>
        <div class="small text-muted">Daftar / Login via Google OAuth</div>
      </div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="adm-card p-3 h-100">
        <div class="small text-muted">User Sudah Transaksi</div>
        <div class="fs-4 fw-bold mt-1 text-success">{{ number_format($kpi['paying']) }}</div>
        <div class="small text-muted">Minimal 1 invoice lunas</div>
      </div>
    </div>
  </div>

  <!-- Filter & Pencarian -->
  <div class="adm-card p-3 mb-4">
    <form method="GET" action="{{ route('admin.users') }}" class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label small fw-medium mb-1">Cari Nama / Email / Kode Referral</label>
        <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Ketik nama, email, atau kode referral..." />
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label small fw-medium mb-1">Metode Daftar</label>
        <select name="provider" class="form-select form-select-sm">
          <option value="all" {{ $provider === 'all' ? 'selected' : '' }}>Semua</option>
          <option value="google" {{ $provider === 'google' ? 'selected' : '' }}>Google</option>
          <option value="email" {{ $provider === 'email' ? 'selected' : '' }}>Email</option>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label small fw-medium mb-1">Status Transaksi</label>
        <select name="billing" class="form-select form-select-sm">
          <option value="all" {{ $billingFilter === 'all' ? 'selected' : '' }}>Semua</option>
          <option value="paid" {{ $billingFilter === 'paid' ? 'selected' : '' }}>Sudah Bayar</option>
          <option value="unpaid" {{ $billingFilter === 'unpaid' ? 'selected' : '' }}>Belum Bayar</option>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label small fw-medium mb-1">Role</label>
        <select name="role" class="form-select form-select-sm">
          <option value="all" {{ $role === 'all' ? 'selected' : '' }}>Semua</option>
          <option value="user" {{ $role === 'user' ? 'selected' : '' }}>User Biasa</option>
          <option value="superadmin" {{ $role === 'superadmin' ? 'selected' : '' }}>Superadmin</option>
        </select>
      </div>
      <div class="col-6 col-md-2 d-flex gap-1">
        <button type="submit" class="btn btn-clay btn-sm flex-fill">Filter</button>
        <a href="{{ route('admin.users') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
      </div>
    </form>
  </div>

  <!-- Tabel User -->
  <div class="adm-card p-4">
    <div class="table-responsive">
      <table class="table table-sm align-middle small mb-0">
        <thead class="table-light">
          <tr>
            <th>User</th>
            <th>Metode &amp; Referral</th>
            <th>Undangan</th>
            <th>Kuota Bonus</th>
            <th>Total Belanja</th>
            <th>Terdaftar</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($users as $u)
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  @if ($u->avatar_url)
                    <img src="{{ $u->avatar_url }}" alt="{{ $u->name }}" class="rounded-circle border flex-shrink-0" style="width:36px;height:36px;object-fit:cover;" />
                  @else
                    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width:36px;height:36px;background:#f2e6de;color:#7d4530;">
                      {{ strtoupper(mb_substr($u->name, 0, 1)) }}
                    </div>
                  @endif
                  <div class="min-w-0">
                    <div class="fw-semibold d-flex align-items-center gap-1 flex-wrap">
                      <span>{{ $u->name }}</span>
                      @if ($u->is_superadmin)
                        <span class="badge rounded-pill text-bg-dark" style="font-size:0.65rem;">Superadmin</span>
                      @endif
                    </div>
                    <div class="text-muted text-truncate" style="font-size:0.74rem;">{{ $u->email }}</div>
                  </div>
                </div>
              </td>
              <td>
                <div class="d-flex flex-wrap gap-1 mb-1">
                  @if ($u->hasGoogleAccount())
                    <span class="badge rounded-pill text-bg-light border text-dark" style="font-size:0.68rem;">
                      <i class="bi bi-google text-danger me-1"></i>Google
                    </span>
                  @else
                    <span class="badge rounded-pill text-bg-light border text-secondary" style="font-size:0.68rem;">
                      <i class="bi bi-envelope me-1"></i>Email
                    </span>
                  @endif
                  @if ($u->referral_code)
                    <span class="badge rounded-pill text-bg-light border font-monospace" style="font-size:0.66rem;">{{ $u->referral_code }}</span>
                  @endif
                </div>
                @if ($u->referrer)
                  <div class="text-muted" style="font-size:0.71rem;">Dari: <strong>{{ $u->referrer->name }}</strong></div>
                @endif
              </td>
              <td>
                <div class="fw-semibold">{{ $u->invitations_count }} undangan</div>
                <div class="text-muted" style="font-size:0.72rem;">{{ $u->referrals_count }} referral</div>
              </td>
              <td>
                <span class="badge rounded-pill {{ $u->remainingFreeQuota() > 0 ? 'text-bg-success' : 'text-bg-light border text-muted' }}">
                  Sisa {{ $u->remainingFreeQuota() }} / {{ $u->free_quota }}
                </span>
              </td>
              <td>
                <div class="fw-bold" style="color:var(--adm-clay)">Rp {{ number_format((int) ($u->total_spent ?? 0), 0, ',', '.') }}</div>
                <div class="text-muted" style="font-size:0.72rem;">{{ $u->paid_orders_count }} transaksi lunas</div>
              </td>
              <td>
                <div>{{ $u->created_at?->format('d M Y') }}</div>
                <div class="text-muted" style="font-size:0.72rem;">{{ $u->created_at?->format('H:i') }} WIB</div>
              </td>
              <td class="text-end">
                <a href="{{ route('admin.users.show', $u) }}" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:0.75rem;">
                  <i class="bi bi-eye me-1"></i>Detail
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center text-muted py-4">Tidak ada user yang sesuai filter.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @if ($users->hasPages())
      <div class="mt-3 d-flex justify-content-end">
        {{ $users->links('pagination::bootstrap-5') }}
      </div>
    @endif
  </div>
@endsection
