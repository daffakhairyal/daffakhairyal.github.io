@extends('layouts.admin')

@section('title', 'Affiliate & Komisi Referral')
@section('heading', 'Affiliate & Pencairan Komisi Referral (10%)')

@section('content')
  <!-- Top Affiliates Summary -->
  <div class="adm-card p-4 mb-4">
    <h2 class="h6 fw-semibold mb-3">Ringkasan Affiliate Aktif</h2>
    <div class="table-responsive">
      <table class="table table-sm align-middle small mb-0">
        <thead class="table-light">
          <tr>
            <th>Affiliate (Pemberi Kode)</th>
            <th>Kode Referral</th>
            <th>User Diajak</th>
            <th>Rekening Pencairan</th>
            <th>Total Komisi</th>
            <th>Belum Cair</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($topAffiliates as $aff)
            <tr>
              <td>
                <div class="fw-semibold">{{ $aff->name }}</div>
                <div class="text-muted" style="font-size:0.72rem;">{{ $aff->email }}</div>
              </td>
              <td><span class="badge text-bg-light border font-monospace">{{ $aff->referral_code }}</span></td>
              <td>{{ $aff->referrals_count }} akun</td>
              <td style="font-size:0.74rem;">
                @if ($aff->payout_account_number)
                  @if ($aff->payout_bank_code)
                    <span class="badge text-bg-dark font-monospace me-1">{{ $aff->payout_bank_code }}</span>
                  @endif
                  <strong>{{ $aff->payout_bank_name }}</strong> · <span class="font-monospace">{{ $aff->payout_account_number }}</span>
                  <div class="text-muted">a.n. {{ $aff->payout_account_holder }}</div>
                @else
                  <span class="text-muted">Belum diisi</span>
                @endif
              </td>
              <td class="fw-bold">Rp {{ number_format($aff->total_commission ?? 0, 0, ',', '.') }}</td>
              <td class="fw-bold text-warning">Rp {{ number_format($aff->unpaid_commission ?? 0, 0, ',', '.') }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada affiliate yang mengajak user baru.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- Individual Commission Records -->
  <div class="adm-card p-4">
    <h2 class="h6 fw-semibold mb-3">Riwayat Komisi (Transaksi Pertama User Baru)</h2>
    <div class="table-responsive">
      <table class="table table-sm align-middle small mb-0">
        <thead class="table-light">
          <tr>
            <th>Tanggal</th>
            <th>Pemilik Referral</th>
            <th>User Baru &amp; Invoice</th>
            <th>Nilai Order</th>
            <th>Komisi</th>
            <th>Status</th>
            <th class="text-end">Pencairan</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($commissions as $com)
            <tr>
              <td style="font-size:0.74rem;">{{ $com->created_at->format('d M Y H:i') }}</td>
              <td>
                <div class="fw-semibold">{{ $com->referrer?->name }}</div>
                <div class="text-muted" style="font-size:0.72rem;">
                  @if ($com->referrer?->payout_account_number)
                    {{ $com->referrer->formattedPayoutBank() }} · {{ $com->referrer->payout_account_number }}
                  @else
                    Rekening belum diisi
                  @endif
                </div>
              </td>
              <td>
                <div>{{ $com->referredUser?->name }}</div>
                <div class="text-muted font-monospace" style="font-size:0.72rem;">{{ $com->order?->invoice_number }}</div>
              </td>
              <td>Rp {{ number_format($com->order_amount, 0, ',', '.') }}</td>
              <td class="fw-bold text-success">
                Rp {{ number_format($com->commission_amount, 0, ',', '.') }}
                <span class="text-muted fw-normal">({{ $com->commission_rate }}%)</span>
              </td>
              <td>
                <span class="badge rounded-pill {{ $com->status === 'paid_out' ? 'text-bg-success' : 'text-bg-warning' }}">
                  {{ $com->status === 'paid_out' ? 'Sudah Ditransfer' : 'Siap Cair' }}
                </span>
              </td>
              <td class="text-end">
                @if ($com->status === 'approved')
                  <form method="POST" action="{{ route('admin.affiliates.pay-out', $com) }}" class="d-inline-flex gap-1">
                    @csrf
                    <input type="text" name="payout_note" class="form-control form-control-sm" style="width:140px; font-size:0.74rem;" placeholder="Catatan tf..." />
                    <button type="submit" class="btn btn-success btn-sm py-0 px-2" style="font-size:0.74rem;">Tandai Cair</button>
                  </form>
                @else
                  <div class="text-muted" style="font-size:0.72rem;">
                    {{ $com->paid_out_at?->format('d M Y') }}<br>{{ $com->payout_note }}
                  </div>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada komisi affiliate tercatat.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
