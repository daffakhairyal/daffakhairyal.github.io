@extends('layouts.dashboard')

@section('title', 'Tagihan & Pembayaran')
@section('heading', 'Tagihan & Pembayaran DOKU')

@section('content')
  <!-- Quota & Promo Status -->
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="dash-card p-3 h-100">
        <div class="small text-muted">Bonus Kuota Gratis (Setelah Transaksi ke-1)</div>
        @if ($user->free_quota > 0)
          <div class="fs-3 fw-bold mt-1" style="color:var(--clay)">
            {{ $user->remainingFreeQuota() }} <span class="fs-6 fw-normal text-muted">/ {{ $user->free_quota }} pasangan</span>
          </div>
          <div class="small text-muted">Terpakai: {{ $user->free_used }} pasangan gratis</div>
        @elseif ($user->hasReceivedBonusQuota())
          <div class="fs-6 fw-semibold text-muted mt-1">Tidak Ada Kuota Gratis</div>
          <div class="small text-muted">Transaksi berbayar pertama Anda sudah selesai — pembayaran berikutnya dilakukan per undangan</div>
        @elseif (! empty($selectedPackage))
          @php $pkgBonus = $selectedPackage->effectiveBonusCouples(); @endphp
          @if ($pkgBonus > 0)
            <div class="fs-5 fw-bold text-primary mt-1">Gratis {{ $pkgBonus }} Pasangan</div>
            <div class="small text-muted">Otomatis aktif setelah transaksi pertama paket <strong>{{ $selectedPackage->name }}</strong> lunas</div>
          @else
            <div class="fs-6 fw-semibold text-muted mt-1">Tidak Ada Kuota Gratis</div>
            <div class="small text-muted">Paket <strong>{{ $selectedPackage->name }}</strong> tidak menyertakan bonus gratis transaksi pertama</div>
          @endif
        @else
          @if (($bonusSummary['max'] ?? 0) > 0)
            <div class="fs-5 fw-bold text-primary mt-1">Gratis {{ $bonusSummary['max'] }} Pasangan</div>
            <div class="small text-muted">
              @if (! empty($bonusSummary['all_have_bonus']))
                Otomatis aktif setelah transaksi berbayar pertama Anda lunas
              @else
                Khusus transaksi pertama paket <strong>{{ $bonusSummary['eligible_label'] }}</strong>
              @endif
            </div>
          @else
            <div class="fs-6 fw-semibold text-muted mt-1">Tidak Ada Kuota Gratis</div>
            <div class="small text-muted">Pembayaran dilakukan per undangan sesuai paket yang dipilih</div>
          @endif
        @endif
      </div>
    </div>
    <div class="col-md-4">
      <div class="dash-card p-3 h-100">
        <div class="small text-muted">Diskon Referral Anda</div>
        @if ($user->canUseReferralDiscount())
          <div class="fs-5 fw-bold text-success mt-1">Aktif {{ $referralPercent }}% OFF</div>
          <div class="small text-muted">Otomatis terpakai di transaksi berbayar pertama</div>
        @elseif ($user->referred_by)
          <div class="fs-6 fw-semibold text-muted mt-1">Sudah Digunakan</div>
          <div class="small text-muted">Diskon referral berlaku untuk transaksi pertama saja</div>
        @else
          <div class="fs-6 fw-semibold text-muted mt-1">Tidak Ada</div>
          <div class="small text-muted">Ajak teman lewat <a href="{{ route('dashboard.affiliate') }}">Affiliate</a> untuk komisi!</div>
        @endif
      </div>
    </div>
    <div class="col-md-4">
      <div class="dash-card p-3 h-100">
        <div class="small text-muted">Payment Gateway</div>
        <div class="fs-6 fw-bold mt-1"><i class="bi bi-shield-check text-success me-1"></i>DOKU Checkout</div>
        <div class="small text-muted">QRIS, Virtual Account (BCA, Mandiri, BNI, BRI, BSI) &amp; E-Wallet</div>
      </div>
    </div>
  </div>

  <!-- Pending Invitations needing Payment -->
  @if ($pendingInvitations->isNotEmpty())
    <div class="dash-card p-4 mb-4" style="border-color:#d97706;">
      <h2 class="h6 fw-semibold mb-3 text-warning-emphasis">
        <i class="bi bi-hourglass-split me-1"></i> Undangan Menunggu Pembayaran ({{ $pendingInvitations->count() }})
      </h2>
      <div class="d-flex flex-column gap-2">
        @foreach ($pendingInvitations as $inv)
          <div class="p-3 rounded-3 bg-warning-subtle d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
              <div class="fw-semibold">{{ $inv->groom_nickname }} &amp; {{ $inv->bride_nickname }}</div>
              <div class="small text-muted">Slug: <code>/u/{{ $inv->slug }}</code> · Belum aktif untuk tamu sampai pembayaran lunas</div>
            </div>
            <a href="{{ route('dashboard.billing.checkout', $inv) }}" class="btn btn-clay btn-sm px-3">
              <i class="bi bi-credit-card me-1"></i> Bayar Sekarang
            </a>
          </div>
        @endforeach
      </div>
    </div>
  @endif

  <!-- Orders / Invoice History -->
  <div class="dash-card p-4">
    <h2 class="h6 fw-semibold mb-3">Riwayat Invoice Pembayaran</h2>
    <div class="table-responsive">
      <table class="table table-sm align-middle small mb-0">
        <thead class="table-light">
          <tr>
            <th>No. Invoice</th>
            <th>Pasangan &amp; Paket</th>
            <th>Potongan</th>
            <th>Total</th>
            <th>Status</th>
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
                <div class="fw-semibold">{{ $ord->invitation ? "{$ord->invitation->groom_nickname} & {$ord->invitation->bride_nickname}" : '-' }}</div>
                <div class="text-muted" style="font-size:0.72rem;">{{ $ord->package?->name ?: '-' }}</div>
              </td>
              <td style="font-size:0.74rem;">
                @if ($ord->promo_discount_amount > 0)
                  <div class="text-success">Promo: -Rp {{ number_format($ord->promo_discount_amount, 0, ',', '.') }}</div>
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
              </td>
              <td class="text-end">
                @if ($ord->status === 'pending' && $ord->payment_url)
                  <a href="{{ $ord->payment_url }}" class="btn btn-clay btn-sm py-0 px-2" style="font-size:0.75rem;">Bayar</a>
                @endif
                <a href="{{ route('dashboard.billing.show', $ord->invoice_number) }}" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:0.75rem;">Detail</a>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat tagihan berbayar.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
