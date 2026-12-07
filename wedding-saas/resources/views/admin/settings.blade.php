@extends('layouts.admin')

@section('title', 'Pengaturan Promo, Referral & DOKU')
@section('heading', 'Pengaturan Global & Integrasi DOKU')

@section('content')
  <div class="row g-4">
    <div class="col-lg-6">
      <div class="adm-card p-4 h-100">
        <h2 class="h6 fw-semibold mb-3"><i class="bi bi-sliders me-1" style="color:var(--adm-clay)"></i> Aturan Promo &amp; Affiliate</h2>
        <form method="POST" action="{{ route('admin.settings.update') }}">
          @csrf
          @method('PUT')
          <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" name="first_order_bonus_enabled" value="1" id="settingsBonusEnabled" {{ old('first_order_bonus_enabled', $settings['first_order_bonus_enabled']) ? 'checked' : '' }} />
            <label class="form-check-label small fw-semibold" for="settingsBonusEnabled">Aktifkan Fitur Bonus Gratis Pasangan Setelah Transaksi Pertama</label>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-medium">Bonus Kuota Gratis Setelah Transaksi Pertama</label>
            <input type="number" name="free_couple_quota" value="{{ old('free_couple_quota', $settings['free_couple_quota']) }}" min="0" max="100" class="form-control" required />
            <div class="form-text">Default: <strong>3 pasangan gratis</strong>. Kelola detail &amp; kuota per user di <a href="{{ route('admin.bonus-promo') }}">Dashboard Bonus Gratis Pasangan</a>.</div>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-medium">Diskon Referral untuk User Baru (%)</label>
            <input type="number" name="referral_discount_percent" value="{{ old('referral_discount_percent', $settings['referral_discount_percent']) }}" min="0" max="100" step="0.5" class="form-control" required />
            <div class="form-text">Otomatis memotong harga pada <strong>transaksi berbayar pertama</strong> user yang mendaftar menggunakan kode referral.</div>
          </div>

          <div class="mb-4">
            <label class="form-label small fw-medium">Komisi Affiliate untuk Pemberi Kode Referral (%)</label>
            <input type="number" name="affiliate_commission_percent" value="{{ old('affiliate_commission_percent', $settings['affiliate_commission_percent']) }}" min="0" max="100" step="0.5" class="form-control" required />
            <div class="form-text">Default: <strong>10%</strong> dari nilai transaksi berbayar pertama user baru yang diajak.</div>
          </div>

          <button type="submit" class="btn btn-clay px-4">Simpan Pengaturan</button>
        </form>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="adm-card p-4 h-100">
        <h2 class="h6 fw-semibold mb-3"><i class="bi bi-credit-card-2-front me-1" style="color:var(--adm-clay)"></i> Status Konfigurasi DOKU Checkout</h2>

        <div class="p-3 rounded-3 mb-3 {{ $doku->isConfigured() ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' }} small">
          <strong>Mode Aktif:</strong> {{ $doku->modeLabel() }}
        </div>

        <dl class="row small mb-3">
          <dt class="col-sm-4 text-muted">Base URL API</dt>
          <dd class="col-sm-8 font-monospace">{{ $doku->baseUrl() }}</dd>
          <dt class="col-sm-4 text-muted">DOKU_CLIENT_ID</dt>
          <dd class="col-sm-8 font-monospace">{{ $doku->clientId() ? substr($doku->clientId(), 0, 8) . '••••' : '(Belum diisi — mode Simulator aktif)' }}</dd>
          <dt class="col-sm-4 text-muted">Webhook URL</dt>
          <dd class="col-sm-8 font-monospace text-break">{{ route('webhooks.doku') }}</dd>
        </dl>

        <div class="p-3 rounded-3 bg-light border small">
          <div class="fw-semibold mb-1">Cara Mengaktifkan DOKU Live / Sandbox Asli:</div>
          <ol class="mb-0 ps-3 text-muted">
            <li>Login ke DOKU Dashboard (Jokul) → menu <strong>Developers → API Keys</strong>.</li>
            <li>Salin <code>Client-Id</code> dan <code>Secret Key</code> ke file <code>.env</code> pada <code>DOKU_CLIENT_ID</code> &amp; <code>DOKU_SECRET_KEY</code>.</li>
            <li>Daftarkan Notification / Webhook URL: <code>{{ route('webhooks.doku') }}</code> di DOKU Dashboard.</li>
            <li>Ubah <code>DOKU_IS_PRODUCTION=true</code> saat siap menerima pembayaran asli.</li>
          </ol>
        </div>
      </div>
    </div>
  </div>
@endsection
