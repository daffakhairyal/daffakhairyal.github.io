@extends('layouts.admin')

@section('title', 'Dashboard Bonus Gratis Pasangan')
@section('heading', 'Dashboard Fitur Bonus Gratis Pasangan')

@section('content')
  <!-- Master Control & Status Card -->
  <div class="adm-card p-4 mb-4" style="border-color: {{ $bonusEnabled ? '#198754' : 'rgba(36,32,29,0.18)' }};">
    <div class="row g-4 align-items-center">
      <div class="col-lg-7">
        <div class="d-flex align-items-center gap-2 mb-2">
          <span class="badge rounded-pill {{ $bonusEnabled ? 'text-bg-success' : 'text-bg-secondary' }} px-3 py-2">
            <i class="bi {{ $bonusEnabled ? 'bi-check-circle-fill' : 'bi-pause-circle-fill' }} me-1"></i>
            Fitur Promo: {{ $bonusEnabled ? 'AKTIF' : 'NONAKTIF' }}
          </span>
          @if ($bonusEnabled)
            <span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">
              Default: Gratis +{{ $defaultQuota }} Pasangan
            </span>
          @endif
        </div>
        <h2 class="h5 fw-semibold mb-1">Bonus Gratis Pasangan Setelah Transaksi Pertama</h2>
        <p class="small text-muted mb-0">
          Kontrol penuh fitur bonus untuk EO, WO, MUA &amp; pengguna baru. Saat fitur aktif, setiap user yang menyelesaikan <strong>transaksi berbayar pertamanya via DOKU</strong> otomatis mendapatkan kuota gratis pasangan sesuai jumlah di samping (juga bisa diatur berbeda per paket di menu <a href="{{ route('admin.packages') }}" style="color:var(--adm-clay)">Paket &amp; Harga</a>).
        </p>
      </div>

      <div class="col-lg-5">
        <form method="POST" action="{{ route('admin.bonus-promo.update') }}" class="p-3 rounded-4 bg-light border">
          @csrf
          @method('PUT')
          <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" name="first_order_bonus_enabled" value="1" id="masterBonusToggle" {{ $bonusEnabled ? 'checked' : '' }} />
            <label class="form-check-label small fw-semibold" for="masterBonusToggle">
              Aktifkan Fitur Bonus Transaksi Pertama
            </label>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-medium mb-1">Jumlah Gratis Pasangan Default</label>
            <div class="input-group input-group-sm">
              <span class="input-group-text">Gratis</span>
              <input type="number" name="free_couple_quota" value="{{ old('free_couple_quota', $defaultQuota) }}" min="0" max="100" class="form-control fw-bold" required />
              <span class="input-group-text">Pasangan</span>
            </div>
            <div class="form-text" style="font-size:0.72rem;">Langsung tampil di Landing Page, halaman Daftar &amp; Checkout.</div>
          </div>
          <button type="submit" class="btn btn-clay btn-sm w-100 py-2">
            <i class="bi bi-save me-1"></i> Simpan Pengaturan Fitur Bonus
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- KPI Summary -->
  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
      <div class="adm-card p-3 h-100">
        <div class="small text-muted">User Penerima Bonus</div>
        <div class="fs-3 fw-bold mt-1" style="color:var(--adm-clay)">{{ $kpi['granted_users'] }}</div>
        <div class="small text-muted">Akun sudah selesai transaksi ke-1</div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="adm-card p-3 h-100">
        <div class="small text-muted">Total Kuota Gratis Diberikan</div>
        <div class="fs-3 fw-bold mt-1">{{ $kpi['total_quota_granted'] }}</div>
        <div class="small text-muted">Slot pasangan gratis seluruh user</div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="adm-card p-3 h-100">
        <div class="small text-muted">Kuota Gratis Sudah Dipakai</div>
        <div class="fs-3 fw-bold mt-1 text-success">{{ $kpi['total_quota_used'] }}</div>
        <div class="small text-muted">Undangan dibuat dari kuota bonus</div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="adm-card p-3 h-100">
        <div class="small text-muted">Sisa Kuota Belum Dipakai</div>
        <div class="fs-3 fw-bold mt-1 text-primary">{{ $kpi['total_quota_remaining'] }}</div>
        <div class="small text-muted">Slot gratis aktif di tangan user</div>
      </div>
    </div>
  </div>

  <!-- Per-Package Bonus Breakdown -->
  <div class="adm-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <h2 class="h6 fw-semibold mb-0">Konfigurasi Bonus per Paket</h2>
      <a href="{{ route('admin.packages') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Ubah di Paket &amp; Harga →</a>
    </div>
    <div class="row g-3">
      @foreach ($packages as $pkg)
        @php $eff = $pkg->effectiveBonusCouples(); @endphp
        <div class="col-md-4">
          <div class="p-3 rounded-3 border bg-light h-100 d-flex justify-content-between align-items-center">
            <div>
              <div class="fw-semibold">{{ $pkg->name }}</div>
              <div class="small text-muted">{{ $pkg->formattedPrice() }}</div>
            </div>
            <div class="text-end">
              @if ($eff > 0)
                <span class="badge text-bg-success rounded-pill px-3 py-1">Gratis +{{ $eff }} Pasangan</span>
              @else
                <span class="badge text-bg-secondary rounded-pill px-3 py-1">Tidak Ada Bonus</span>
              @endif
              <div class="text-muted mt-1" style="font-size:0.7rem;">
                {{ $pkg->bonus_free_couples === null ? 'Ikut Default Global' : 'Override Paket' }}
              </div>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  </div>

  <!-- User Bonus Quota Monitoring & Manual Adjustment Table -->
  <div class="adm-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div class="d-flex flex-wrap gap-1">
        @foreach (['all' => 'Semua User', 'granted' => 'Sudah Dapat Bonus', 'remaining' => 'Punya Sisa Gratis', 'pending' => 'Belum Transaksi ke-1'] as $fKey => $fLbl)
          <a href="{{ route('admin.bonus-promo', ['filter' => $fKey, 'q' => $search]) }}"
             class="btn btn-sm rounded-pill {{ $filter === $fKey ? 'btn-clay' : 'btn-outline-secondary' }}">
            {{ $fLbl }}
          </a>
        @endforeach
      </div>

      <form method="GET" action="{{ route('admin.bonus-promo') }}" class="d-flex gap-1">
        <input type="hidden" name="filter" value="{{ $filter }}" />
        <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Cari nama / email..." style="width:210px;" />
        <button type="submit" class="btn btn-outline-secondary btn-sm">Cari</button>
      </form>
    </div>

    <div class="table-responsive">
      <table class="table table-sm align-middle small mb-0">
        <thead class="table-light">
          <tr>
            <th>User / Vendor</th>
            <th>Status Bonus</th>
            <th>Total Pasangan</th>
            <th>Kuota Gratis</th>
            <th>Sisa</th>
            <th class="text-end">Sesuaikan Kuota Manual</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($users as $u)
            <tr>
              <td>
                <div class="fw-semibold">{{ $u->name }}</div>
                <div class="text-muted" style="font-size:0.72rem;">{{ $u->email }}</div>
              </td>
              <td>
                @if ($u->hasReceivedBonusQuota())
                  <span class="badge rounded-pill text-bg-success">Sudah Dapat</span>
                  <div class="text-muted" style="font-size:0.7rem;">{{ $u->bonus_quota_granted_at->format('d M Y') }}</div>
                @elseif ($u->free_quota > 0)
                  <span class="badge rounded-pill text-bg-info">Kuota Khusus</span>
                @else
                  <span class="badge rounded-pill text-bg-light border text-dark">Menunggu Transaksi ke-1</span>
                @endif
              </td>
              <td>
                <strong>{{ $u->invitations_count }}</strong> pasangan
                <div class="text-muted" style="font-size:0.72rem;">{{ $u->paid_orders_count }} order lunas</div>
              </td>
              <td>{{ $u->free_used }} / {{ $u->free_quota }} terpakai</td>
              <td>
                <span class="badge rounded-pill {{ $u->remainingFreeQuota() > 0 ? 'text-bg-primary' : 'text-bg-secondary' }}">
                  Sisa {{ $u->remainingFreeQuota() }}
                </span>
              </td>
              <td class="text-end">
                <form method="POST" action="{{ route('admin.bonus-promo.user', $u) }}" class="d-inline-flex align-items-center gap-1">
                  @csrf
                  @method('PUT')
                  <input type="hidden" name="free_used" value="{{ $u->free_used }}" />
                  <span class="text-muted" style="font-size:0.72rem;">Total:</span>
                  <input type="number" name="free_quota" value="{{ $u->free_quota }}" min="0" max="500" class="form-control form-control-sm text-center" style="width:70px;" />
                  <button type="submit" class="btn btn-clay btn-sm py-0 px-2" style="font-size:0.74rem;">Simpan</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data user untuk filter ini.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
