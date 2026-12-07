@extends('layouts.dashboard')

@section('title', 'Pembayaran Undangan')
@section('heading', 'Checkout Pembayaran via DOKU')

@section('content')
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="dash-card p-4 mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
          <div>
            <span class="badge text-bg-warning mb-1">Menunggu Pembayaran</span>
            <h2 class="h5 fw-semibold mb-0">
              Aktivasi Undangan: {{ $invitation->groom_nickname }} &amp; {{ $invitation->bride_nickname }}
            </h2>
            <div class="small text-muted">
              {{ $invitation->groom_full_name }} &amp; {{ $invitation->bride_full_name }} · <code>/u/{{ $invitation->slug }}</code>
            </div>
          </div>
          <a href="{{ route('dashboard.invitations') }}" class="btn btn-outline-secondary btn-sm">← Kembali</a>
        </div>

        <form method="POST" action="{{ route('dashboard.billing.pay', $invitation) }}" id="checkoutForm">
          @csrf

          <label class="form-label small fw-semibold mb-2">1. Pilih Paket Undangan untuk Pasangan Ini</label>
          <div class="row g-3 mb-4">
            @foreach ($packages as $pkg)
              @php $checked = (old('package_id', $selectedPackage?->id) == $pkg->id); @endphp
              <div class="col-md-4">
                <label class="d-block border rounded-4 p-3 h-100 pkg-option {{ $checked ? 'border-2' : '' }}" style="cursor:pointer; {{ $checked ? 'border-color:var(--clay)!important; background:var(--clay-soft);' : 'background:#fff;' }}">
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <div class="d-flex align-items-center gap-2">
                      <input type="radio" name="package_id" value="{{ $pkg->id }}" {{ $checked ? 'checked' : '' }} class="pkg-radio" />
                      <strong class="small">{{ $pkg->name }}</strong>
                    </div>
                    @if ($pkg->badge)
                      <span class="badge rounded-pill" style="background:var(--clay); font-size:0.62rem;">{{ $pkg->badge }}</span>
                    @endif
                  </div>
                  <div class="fs-5 fw-bold my-1" style="color:var(--ink)">{{ $pkg->formattedPrice() }}</div>
                  <p class="text-muted mb-2" style="font-size:0.75rem;">{{ $pkg->description }}</p>
                  <ul class="list-unstyled mb-0" style="font-size:0.73rem;">
                    @foreach ($pkg->displayFeatures() as $feat)
                      <li class="mb-1 {{ $feat['enabled'] ? '' : 'text-muted text-decoration-line-through opacity-50' }}">
                        <i class="bi {{ $feat['enabled'] ? 'bi-check2 text-success' : 'bi-x text-muted' }} me-1"></i>{{ $feat['label'] }}
                      </li>
                    @endforeach
                  </ul>
                </label>
              </div>
            @endforeach
          </div>

          <div class="mb-4">
            <label class="form-label small fw-semibold">2. Punya Kode Promo / Diskon? (Opsional)</label>
            <div class="input-group" style="max-width:420px;">
              <input type="text" name="discount_code" id="discountCodeInput" value="{{ old('discount_code') }}" class="form-control text-uppercase" placeholder="Contoh: HEMAT20" />
              <button type="button" id="applyPromoBtn" class="btn btn-outline-secondary">Terapkan</button>
            </div>
            <div id="promoFeedback" class="small mt-1"></div>
          </div>

          @if ($pricing && $pricing['referral_eligible'])
            <div class="alert alert-success rounded-3 border-0 small py-2 mb-4">
              <i class="bi bi-gift-fill me-1"></i>
              <strong>Diskon Referral {{ $pricing['referral_percent'] }}% Aktif!</strong> Karena Anda mendaftar dengan kode referral, potongan harga otomatis diterapkan pada transaksi berbayar pertama Anda.
            </div>
          @endif

          <div class="p-3 rounded-3 bg-light border small mb-4">
            <div class="fw-semibold mb-1"><i class="bi bi-shield-lock text-success me-1"></i> Pembayaran Aman via DOKU Checkout</div>
            <div class="text-muted">Mendukung QRIS, Virtual Account (BCA, Mandiri, BNI, BRI, BSI, Permata), E-Wallet, dan Kartu Kredit. Setelah pembayaran sukses, undangan langsung aktif otomatis.</div>
          </div>

          <button type="submit" class="btn btn-clay px-4 py-2 fw-semibold">
            <i class="bi bi-credit-card-2-front me-1"></i> Bayar Sekarang via DOKU
          </button>
        </form>
      </div>
    </div>

    <!-- Live Order Summary -->
    <div class="col-lg-4">
      <div class="dash-card p-4 sticky-top" style="top:86px;">
        <h3 class="h6 fw-semibold mb-3">Ringkasan Pembayaran</h3>
        <div class="d-flex justify-content-between small mb-2">
          <span class="text-muted">Harga Paket</span>
          <strong id="sumBase">Rp {{ number_format($pricing['base_amount'] ?? 0, 0, ',', '.') }}</strong>
        </div>
        <div class="d-flex justify-content-between small mb-2 text-success {{ ($pricing['promo_discount_amount'] ?? 0) > 0 ? '' : 'd-none' }}" id="rowPromo">
          <span>Diskon Kode Promo</span>
          <strong id="sumPromo">-Rp {{ number_format($pricing['promo_discount_amount'] ?? 0, 0, ',', '.') }}</strong>
        </div>
        <div class="d-flex justify-content-between small mb-2 text-primary {{ ($pricing['referral_discount_amount'] ?? 0) > 0 ? '' : 'd-none' }}" id="rowRef">
          <span>Diskon Referral ({{ $pricing['referral_percent'] ?? 0 }}%)</span>
          <strong id="sumRef">-Rp {{ number_format($pricing['referral_discount_amount'] ?? 0, 0, ',', '.') }}</strong>
        </div>
        <hr />
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="fw-semibold">Total Bayar</span>
          <span class="fs-4 fw-bold" style="color:var(--clay)" id="sumFinal">Rp {{ number_format($pricing['final_amount'] ?? 0, 0, ',', '.') }}</span>
        </div>
        <div class="small text-muted">
          Mode gateway: <span class="fw-medium">{{ $doku->isConfigured() ? ($doku->isProduction() ? 'DOKU Live' : 'DOKU Sandbox') : 'DOKU Sandbox Simulator' }}</span>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  (function () {
    const fmt = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    const radios = document.querySelectorAll('.pkg-radio');
    const codeInput = document.getElementById('discountCodeInput');
    const applyBtn = document.getElementById('applyPromoBtn');
    const fb = document.getElementById('promoFeedback');

    async function refreshSummary() {
      const checked = document.querySelector('.pkg-radio:checked');
      if (!checked) return;

      document.querySelectorAll('.pkg-option').forEach((card) => {
        const isSel = card.querySelector('.pkg-radio')?.checked;
        card.classList.toggle('border-2', isSel);
        card.style.borderColor = isSel ? 'var(--clay)' : '';
        card.style.background = isSel ? 'var(--clay-soft)' : '#fff';
      });

      try {
        const res = await fetch('{{ route('dashboard.billing.preview') }}', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
          },
          body: JSON.stringify({
            package_id: checked.value,
            discount_code: codeInput.value.trim(),
          }),
        });
        const data = await res.json();
        document.getElementById('sumBase').textContent = fmt(data.base_amount);
        document.getElementById('sumFinal').textContent = fmt(data.final_amount);

        const rowPromo = document.getElementById('rowPromo');
        if (data.promo_discount_amount > 0) {
          rowPromo.classList.remove('d-none');
          document.getElementById('sumPromo').textContent = '-' + fmt(data.promo_discount_amount);
        } else {
          rowPromo.classList.add('d-none');
        }

        const rowRef = document.getElementById('rowRef');
        if (data.referral_discount_amount > 0) {
          rowRef.classList.remove('d-none');
          document.getElementById('sumRef').textContent = '-' + fmt(data.referral_discount_amount);
        } else {
          rowRef.classList.add('d-none');
        }

        if (codeInput.value.trim() === '') {
          fb.textContent = '';
          fb.className = 'small mt-1';
        } else if (data.promo_error) {
          fb.textContent = data.promo_error;
          fb.className = 'small mt-1 text-danger';
        } else {
          fb.textContent = `Kode ${data.discount_code} berhasil diterapkan (-${fmt(data.promo_discount_amount)})!`;
          fb.className = 'small mt-1 text-success fw-medium';
        }
      } catch (e) {}
    }

    radios.forEach((r) => r.addEventListener('change', refreshSummary));
    applyBtn.addEventListener('click', refreshSummary);
  })();
</script>
@endpush
