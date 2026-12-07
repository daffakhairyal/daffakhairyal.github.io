@extends('layouts.dashboard')

@section('title', 'Program Affiliate & Referral')
@section('heading', 'Affiliate & Referral (Komisi ' . $commissionPercent . '%)')

@section('content')
  <!-- Share Referral Card -->
  <div class="dash-card p-4 mb-4" style="border-color:var(--clay);">
    <div class="row g-4 align-items-center">
      <div class="col-lg-7">
        <span class="badge rounded-pill mb-2" style="background:var(--clay-soft); color:var(--clay);">Program Partner EO · WO · MUA</span>
        <h2 class="h5 fw-semibold mb-1">Bagikan Kode Referral &amp; Dapatkan Komisi {{ $commissionPercent }}%</h2>
        <p class="small text-muted mb-3">
          Setiap teman / klien yang mendaftar menggunakan link atau kode referral Anda akan mendapat
          <strong>diskon {{ $referralDiscountPercent }}% pada transaksi berbayar pertamanya</strong>, dan Anda otomatis mendapat
          <strong>komisi {{ $commissionPercent }}%</strong> dari transaksi pertama tersebut!
        </p>

        <div class="row g-2">
          <div class="col-sm-4">
            <div class="input-group input-group-sm">
              <span class="input-group-text">Kode</span>
              <input type="text" class="form-control fw-bold font-monospace" value="{{ $code }}" readonly />
              <button type="button" class="btn btn-clay" onclick="copyToClipboard('{{ $code }}', 'Kode referral disalin!')">
                <i class="bi bi-copy"></i>
              </button>
            </div>
          </div>
          <div class="col-sm-8">
            <div class="input-group input-group-sm">
              <input type="text" class="form-control font-monospace" value="{{ $referralLink }}" readonly />
              <button type="button" class="btn btn-clay" onclick="copyToClipboard('{{ $referralLink }}', 'Link referral disalin!')">
                <i class="bi bi-link-45deg me-1"></i>Salin Link
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="row g-2">
          <div class="col-6">
            <div class="p-3 rounded-4 border bg-light">
              <div class="small text-muted">User Diajak</div>
              <div class="fs-4 fw-bold">{{ $summary['total_referrals'] }}</div>
            </div>
          </div>
          <div class="col-6">
            <div class="p-3 rounded-4 border bg-light">
              <div class="small text-muted">Total Komisi</div>
              <div class="fs-5 fw-bold text-success">Rp {{ number_format($summary['total_earned'], 0, ',', '.') }}</div>
            </div>
          </div>
          <div class="col-6">
            <div class="p-3 rounded-4 border bg-light">
              <div class="small text-muted">Siap Cair</div>
              <div class="fs-6 fw-bold text-warning">Rp {{ number_format($summary['pending_payout'], 0, ',', '.') }}</div>
            </div>
          </div>
          <div class="col-6">
            <div class="p-3 rounded-4 border bg-light">
              <div class="small text-muted">Sudah Ditransfer</div>
              <div class="fs-6 fw-bold text-primary">Rp {{ number_format($summary['paid_out'], 0, ',', '.') }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <!-- Bank Payout Details -->
    <div class="col-lg-4">
      <div class="dash-card p-4 h-100">
        <h3 class="h6 fw-semibold mb-2"><i class="bi bi-bank me-1" style="color:var(--clay)"></i> Rekening Pencairan Komisi</h3>
        <p class="small text-muted mb-3">Pilih bank tujuan (otomatis mengisi kode bank) atau ketik manual agar transfer komisi tepat sasaran.</p>
        <form method="POST" action="{{ route('dashboard.affiliate.payout') }}">
          @csrf
          @method('PUT')
          <div class="mb-2">
            <label class="form-label small fw-medium">Pilih Bank (Daftar Kode Bank Indonesia)</label>
            <select id="bankPresetSelect" class="form-select form-select-sm">
              <option value="">-- Pilih Bank / Isi Manual --</option>
              @foreach ($banks as $bCode => $bName)
                <option value="{{ $bCode }}" data-name="{{ $bName }}" {{ old('payout_bank_code', $user->payout_bank_code) === (string) $bCode ? 'selected' : '' }}>
                  [{{ $bCode }}] {{ $bName }}
                </option>
              @endforeach
            </select>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-4">
              <label class="form-label small fw-medium">Kode Bank *</label>
              <input type="text" name="payout_bank_code" id="payoutBankCode" value="{{ old('payout_bank_code', $user->payout_bank_code) }}" class="form-control form-control-sm font-monospace" placeholder="014" required />
            </div>
            <div class="col-8">
              <label class="form-label small fw-medium">Nama Bank *</label>
              <input type="text" name="payout_bank_name" id="payoutBankName" value="{{ old('payout_bank_name', $user->payout_bank_name) }}" class="form-control form-control-sm" placeholder="Bank Central Asia (BCA)" required />
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-medium">Nomor Rekening *</label>
            <input type="text" name="payout_account_number" value="{{ old('payout_account_number', $user->payout_account_number) }}" class="form-control form-control-sm font-monospace" placeholder="1234567890" required />
          </div>
          <div class="mb-3">
            <label class="form-label small fw-medium">Atas Nama *</label>
            <input type="text" name="payout_account_holder" value="{{ old('payout_account_holder', $user->payout_account_holder) }}" class="form-control form-control-sm" placeholder="Nama pemilik rekening" required />
          </div>
          <button type="submit" class="btn btn-clay btn-sm w-100 py-2">Simpan Rekening Pencairan</button>
        </form>
      </div>
    </div>

    <!-- Commissions & Referred Users -->
    <div class="col-lg-8">
      <div class="dash-card p-4 mb-4">
        <h3 class="h6 fw-semibold mb-3">Riwayat Komisi Affiliate ({{ $commissions->count() }})</h3>
        <div class="table-responsive">
          <table class="table table-sm align-middle small mb-0">
            <thead class="table-light">
              <tr>
                <th>Tanggal</th>
                <th>User Baru</th>
                <th>Order Pertama</th>
                <th>Komisi ({{ $commissionPercent }}%)</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($commissions as $com)
                <tr>
                  <td style="font-size:0.74rem;">{{ $com->created_at->format('d M Y') }}</td>
                  <td>{{ $com->referredUser?->name }}</td>
                  <td>Rp {{ number_format($com->order_amount, 0, ',', '.') }}</td>
                  <td class="fw-bold text-success">Rp {{ number_format($com->commission_amount, 0, ',', '.') }}</td>
                  <td>
                    <span class="badge rounded-pill {{ $com->status === 'paid_out' ? 'text-bg-success' : 'text-bg-warning' }}">
                      {{ $com->status === 'paid_out' ? 'Sudah Ditransfer' : 'Siap Cair' }}
                    </span>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-center text-muted py-3">Belum ada komisi. Ajak teman EO/WO/MUA mendaftar dengan link referral Anda!</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="dash-card p-4">
        <h3 class="h6 fw-semibold mb-3">Daftar User yang Mendaftar Lewat Referral Anda ({{ $referrals->count() }})</h3>
        <div class="table-responsive">
          <table class="table table-sm align-middle small mb-0">
            <thead class="table-light">
              <tr>
                <th>Nama User</th>
                <th>Tanggal Daftar</th>
                <th>Undangan Dibuat</th>
                <th>Status Transaksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($referrals as $ref)
                <tr>
                  <td class="fw-semibold">{{ $ref->name }}</td>
                  <td style="font-size:0.74rem;">{{ $ref->created_at->format('d M Y') }}</td>
                  <td>{{ $ref->invitations_count }} pasangan</td>
                  <td>
                    <span class="badge rounded-pill {{ $ref->paid_orders_count > 0 ? 'text-bg-success' : 'text-bg-light border text-dark' }}">
                      {{ $ref->paid_orders_count > 0 ? 'Sudah Transaksi' : 'Masih Kuota Gratis' }}
                    </span>
                  </td>
                </tr>
              @empty
                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada user yang mendaftar menggunakan kode referral Anda.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  (function () {
    const sel = document.getElementById('bankPresetSelect');
    const codeEl = document.getElementById('payoutBankCode');
    const nameEl = document.getElementById('payoutBankName');
    if (sel) {
      sel.addEventListener('change', () => {
        const opt = sel.options[sel.selectedIndex];
        if (sel.value) {
          codeEl.value = sel.value;
          nameEl.value = opt.dataset.name || '';
        }
      });
    }
  })();
</script>
@endpush
