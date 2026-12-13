@extends('layouts.admin')

@section('title', 'Detail User: ' . $user->name)
@section('heading', 'Detail User Terdaftar')

@section('content')
  <div class="mb-3">
    <a href="{{ route('admin.users') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
      <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar User
    </a>
  </div>

  <div class="row g-4">
    <!-- Profil Akun -->
    <div class="col-lg-4">
      <div class="adm-card p-4 h-100">
        <div class="d-flex align-items-center gap-3 mb-3">
          @if ($user->avatar_url)
            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="rounded-circle border" style="width:58px;height:58px;object-fit:cover;" />
          @else
            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold fs-4" style="width:58px;height:58px;background:#f2e6de;color:#7d4530;">
              {{ strtoupper(mb_substr($user->name, 0, 1)) }}
            </div>
          @endif
          <div class="min-w-0">
            <h2 class="h6 fw-bold mb-0">{{ $user->name }}</h2>
            <div class="small text-muted text-truncate">{{ $user->email }}</div>
            <div class="mt-1 d-flex flex-wrap gap-1">
              @if ($user->is_superadmin)
                <span class="badge rounded-pill text-bg-dark">Superadmin</span>
              @else
                <span class="badge rounded-pill text-bg-light border text-dark">User</span>
              @endif
              @if ($user->hasGoogleAccount())
                <span class="badge rounded-pill text-bg-light border text-dark"><i class="bi bi-google text-danger me-1"></i>Google</span>
              @endif
            </div>
          </div>
        </div>

        <dl class="row small mb-3">
          <dt class="col-5 text-muted">Terdaftar</dt>
          <dd class="col-7">{{ $user->created_at?->format('d M Y H:i') }} WIB</dd>
          <dt class="col-5 text-muted">Kode Referral</dt>
          <dd class="col-7 font-monospace fw-semibold">{{ $user->referral_code ?: '-' }}</dd>
          <dt class="col-5 text-muted">Diundang Oleh</dt>
          <dd class="col-7">{{ $user->referrer ? $user->referrer->name : '-' }}</dd>
          <dt class="col-5 text-muted">Kuota Bonus</dt>
          <dd class="col-7">Sisa <strong>{{ $user->remainingFreeQuota() }}</strong> dari {{ $user->free_quota }} (terpakai {{ $user->free_used }})</dd>
          <dt class="col-5 text-muted">Rekening Komisi</dt>
          <dd class="col-7">
            @if ($user->payout_account_number)
              {{ $user->formattedPayoutBank() }}<br />
              <span class="font-monospace">{{ $user->payout_account_number }}</span> a.n {{ $user->payout_account_holder }}
            @else
              <span class="text-muted">Belum diisi</span>
            @endif
          </dd>
        </dl>

        @if ($user->id !== auth()->id())
          <form method="POST" action="{{ route('admin.users.toggle-admin', $user) }}" onsubmit="return confirm('Ubah status Superadmin untuk {{ addslashes($user->name) }}?')">
            @csrf
            <button type="submit" class="btn btn-sm {{ $user->is_superadmin ? 'btn-outline-danger' : 'btn-outline-dark' }} w-100 rounded-3">
              <i class="bi bi-shield-lock me-1"></i>
              {{ $user->is_superadmin ? 'Cabut Akses Superadmin' : 'Jadikan Superadmin' }}
            </button>
          </form>
        @endif
      </div>
    </div>

    <!-- Daftar Undangan & Transaksi -->
    <div class="col-lg-8 d-flex flex-column gap-4">
      <div class="adm-card p-4">
        <h3 class="h6 fw-semibold mb-3">Undangan Milik User ({{ $user->invitations->count() }})</h3>
        <div class="table-responsive">
          <table class="table table-sm align-middle small mb-0">
            <thead class="table-light">
              <tr>
                <th>Undangan</th>
                <th>Kategori &amp; Tema</th>
                <th>Status</th>
                <th>Tamu / RSVP</th>
                <th class="text-end">Link</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($user->invitations as $inv)
                <tr>
                  <td>
                    <div class="fw-semibold">{{ $inv->displayName() }}</div>
                    <div class="text-muted" style="font-size:0.72rem;">/{{ $inv->slug }}</div>
                  </td>
                  <td>
                    <span class="badge rounded-pill text-bg-light border">{{ $inv->eventTypeMeta()['short'] }}</span>
                    <span class="text-muted ms-1">{{ $inv->theme }}</span>
                  </td>
                  <td>
                    <span class="badge rounded-pill {{ $inv->payment_status === 'paid' ? 'text-bg-success' : ($inv->payment_status === 'free' ? 'text-bg-info' : 'text-bg-warning') }}">
                      {{ strtoupper($inv->payment_status) }}
                    </span>
                  </td>
                  <td>{{ $inv->guests_count }} tamu · {{ $inv->rsvps_count }} RSVP</td>
                  <td class="text-end">
                    <a href="{{ route('invitation.show', $inv->slug) }}" target="_blank" class="btn btn-outline-secondary btn-sm py-0 px-2">
                      <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-center text-muted py-3">Belum membuat undangan.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="adm-card p-4">
        <h3 class="h6 fw-semibold mb-3">Riwayat Transaksi DOKU ({{ $user->orders->count() }})</h3>
        <div class="table-responsive">
          <table class="table table-sm align-middle small mb-0">
            <thead class="table-light">
              <tr>
                <th>Invoice</th>
                <th>Undangan &amp; Paket</th>
                <th>Total</th>
                <th>Status</th>
                <th>Waktu</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($user->orders as $ord)
                <tr>
                  <td class="font-monospace fw-semibold">{{ $ord->invoice_number }}</td>
                  <td>
                    <div>{{ $ord->invitation ? $ord->invitation->displayName() : '-' }}</div>
                    <div class="text-muted" style="font-size:0.72rem;">{{ $ord->package?->name ?: '-' }}</div>
                  </td>
                  <td class="fw-bold">Rp {{ number_format($ord->final_amount, 0, ',', '.') }}</td>
                  <td>
                    <span class="badge rounded-pill {{ $ord->status === 'paid' ? 'text-bg-success' : ($ord->status === 'pending' ? 'text-bg-warning' : 'text-bg-secondary') }}">
                      {{ strtoupper($ord->status) }}
                    </span>
                  </td>
                  <td class="text-muted">{{ $ord->created_at?->format('d M Y H:i') }}</td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-center text-muted py-3">Belum ada transaksi.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection
