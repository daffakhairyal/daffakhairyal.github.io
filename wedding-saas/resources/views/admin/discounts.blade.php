@extends('layouts.admin')

@section('title', 'Kelola Diskon & Voucher')
@section('heading', 'Diskon & Kode Promo')

@section('content')
  <div class="row g-4">
    <div class="col-lg-4">
      <div class="adm-card p-4">
        <h2 class="h6 fw-semibold mb-3"><i class="bi bi-ticket-perforated me-1" style="color:var(--adm-clay)"></i> Buat Kode Diskon Baru</h2>
        <form method="POST" action="{{ route('admin.discounts.store') }}">
          @csrf
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label small fw-medium">Kode Promo *</label>
              <input type="text" name="code" class="form-control form-control-sm text-uppercase" placeholder="Contoh: PROMO30" required />
            </div>
            <div class="col-12">
              <label class="form-label small fw-medium">Nama Promo *</label>
              <input type="text" name="name" class="form-control form-control-sm" placeholder="Diskon Akhir Tahun" required />
            </div>
            <div class="col-6">
              <label class="form-label small fw-medium">Tipe *</label>
              <select name="type" class="form-select form-select-sm">
                <option value="percent">Persen (%)</option>
                <option value="fixed">Nominal (Rp)</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-medium">Nilai *</label>
              <input type="number" name="value" min="1" class="form-control form-control-sm" placeholder="20" required />
            </div>
            <div class="col-6">
              <label class="form-label small fw-medium">Maks. Potongan (Rp)</label>
              <input type="number" name="max_discount" min="0" class="form-control form-control-sm" placeholder="Opsional" />
            </div>
            <div class="col-6">
              <label class="form-label small fw-medium">Min. Transaksi (Rp)</label>
              <input type="number" name="min_amount" min="0" value="0" class="form-control form-control-sm" />
            </div>
            <div class="col-12">
              <label class="form-label small fw-medium">Batas Kuota Pemakaian</label>
              <input type="number" name="max_uses" min="1" class="form-control form-control-sm" placeholder="Kosong = tanpa batas" />
            </div>
            <div class="col-6">
              <label class="form-label small fw-medium">Mulai Berlaku</label>
              <input type="datetime-local" name="starts_at" class="form-control form-control-sm" />
            </div>
            <div class="col-6">
              <label class="form-label small fw-medium">Berakhir</label>
              <input type="datetime-local" name="ends_at" class="form-control form-control-sm" />
            </div>
            <div class="col-12">
              <div class="form-check form-switch small">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="discAct" checked />
                <label class="form-check-label" for="discAct">Aktifkan kode promo</label>
              </div>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-clay btn-sm w-100 py-2">Simpan Kode Promo</button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="adm-card p-4">
        <h2 class="h6 fw-semibold mb-3">Daftar Kode Promo ({{ $discounts->count() }})</h2>
        <div class="table-responsive">
          <table class="table table-sm align-middle small mb-0">
            <thead class="table-light">
              <tr>
                <th>Kode &amp; Nama</th>
                <th>Potongan</th>
                <th>Pemakaian</th>
                <th>Masa Berlaku</th>
                <th>Status</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($discounts as $d)
                <tr>
                  <td>
                    <span class="fw-bold font-monospace">{{ $d->code }}</span>
                    <div class="text-muted" style="font-size:0.74rem;">{{ $d->name }}</div>
                  </td>
                  <td>
                    <span class="fw-semibold">{{ $d->formattedValue() }}</span>
                    @if ($d->max_discount)
                      <div class="text-muted" style="font-size:0.72rem;">Maks Rp {{ number_format($d->max_discount, 0, ',', '.') }}</div>
                    @endif
                  </td>
                  <td>{{ $d->used_count }} / {{ $d->max_uses ?: '∞' }}</td>
                  <td style="font-size:0.74rem;">
                    {{ $d->starts_at?->format('d M Y') ?: 'Sekarang' }} – {{ $d->ends_at?->format('d M Y') ?: 'Selamanya' }}
                  </td>
                  <td>
                    <form method="POST" action="{{ route('admin.discounts.update', $d) }}">
                      @csrf @method('PUT')
                      <input type="hidden" name="code" value="{{ $d->code }}" />
                      <input type="hidden" name="name" value="{{ $d->name }}" />
                      <input type="hidden" name="type" value="{{ $d->type }}" />
                      <input type="hidden" name="value" value="{{ $d->value }}" />
                      <input type="hidden" name="max_discount" value="{{ $d->max_discount }}" />
                      <input type="hidden" name="min_amount" value="{{ $d->min_amount }}" />
                      <input type="hidden" name="max_uses" value="{{ $d->max_uses }}" />
                      <input type="hidden" name="is_active" value="{{ $d->is_active ? '0' : '1' }}" />
                      <button type="submit" class="badge border-0 {{ $d->is_active ? 'text-bg-success' : 'text-bg-secondary' }}" style="cursor:pointer;">
                        {{ $d->is_active ? 'Aktif' : 'Nonaktif' }}
                      </button>
                    </form>
                  </td>
                  <td class="text-end">
                    <form method="POST" action="{{ route('admin.discounts.destroy', $d) }}" onsubmit="return confirm('Hapus voucher {{ $d->code }}?')">
                      @csrf @method('DELETE')
                      <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2"><i class="bi bi-trash"></i></button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada kode promo.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection
