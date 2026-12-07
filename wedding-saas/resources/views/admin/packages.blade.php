@extends('layouts.admin')

@section('title', 'Kelola Paket & Harga')
@section('heading', 'Paket, Harga & Kontrol Fitur per Pasangan')

@section('content')
  <div class="row g-4">
    <!-- Create New Package -->
    <div class="col-xl-5">
      <div class="adm-card p-4">
        <h2 class="h6 fw-semibold mb-3"><i class="bi bi-plus-circle me-1" style="color:var(--adm-clay)"></i> Tambah Paket Baru</h2>
        <form method="POST" action="{{ route('admin.packages.store') }}" class="pkg-form" data-form-id="new">
          @csrf
          <div class="row g-3">
            <div class="col-md-7">
              <label class="form-label small fw-medium">Nama Paket *</label>
              <input type="text" name="name" class="form-control form-control-sm" placeholder="Contoh: Signature" required />
            </div>
            <div class="col-md-5">
              <label class="form-label small fw-medium">Harga (Rp) *</label>
              <input type="number" name="price" class="form-control form-control-sm" min="0" step="1000" placeholder="149000" required />
            </div>
            <div class="col-md-5">
              <label class="form-label small fw-medium">Slug (opsional)</label>
              <input type="text" name="slug" class="form-control form-control-sm" placeholder="otomatis" />
            </div>
            <div class="col-md-5">
              <label class="form-label small fw-medium">Badge</label>
              <input type="text" name="badge" class="form-control form-control-sm" placeholder="Paling Diminati" />
            </div>
            <div class="col-md-2">
              <label class="form-label small fw-medium">Urut</label>
              <input type="number" name="sort_order" value="1" min="0" class="form-control form-control-sm" />
            </div>
            <div class="col-12">
              <label class="form-label small fw-medium">Deskripsi Singkat</label>
              <input type="text" name="description" class="form-control form-control-sm" placeholder="Deskripsi paket untuk landing page & checkout..." />
            </div>

            <!-- Feature Toggles + Bulk Buttons -->
            <div class="col-12">
              <div class="p-3 rounded-3 bg-light border">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                  <span class="small fw-semibold"><i class="bi bi-toggles me-1" style="color:var(--adm-clay)"></i>Kontrol Fitur Aktif</span>
                  <div class="d-flex gap-1">
                    <button type="button" class="btn btn-outline-success btn-sm py-0 px-2" style="font-size:0.72rem;" onclick="toggleAllFeatures('new', true)">
                      <i class="bi bi-check-all"></i> Aktifkan Semua
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:0.72rem;" onclick="toggleAllFeatures('new', false)">
                      Nonaktifkan Semua
                    </button>
                  </div>
                </div>
                <div class="row g-2">
                  @foreach ($featureCatalog as $fKey => $fMeta)
                    <div class="col-12 col-sm-6">
                      <div class="form-check form-switch small mb-0">
                        <input class="form-check-input feat-toggle-new" type="checkbox" name="feature_flags[{{ $fKey }}]" value="1" id="new_f_{{ $fKey }}" checked />
                        <label class="form-check-label" for="new_f_{{ $fKey }}" style="font-size:0.76rem;">
                          <i class="bi {{ $fMeta['icon'] }} me-1 text-muted"></i>{{ $fMeta['short'] }}
                        </label>
                      </div>
                    </div>
                  @endforeach
                </div>
              </div>
            </div>

            <!-- Optional Numeric Limits & Bonus -->
            <div class="col-4">
              <label class="form-label small fw-medium">Maks. Tamu</label>
              <input type="number" name="max_guests" min="1" class="form-control form-control-sm" placeholder="Unlimited" />
            </div>
            <div class="col-4">
              <label class="form-label small fw-medium">Maks. Galeri</label>
              <input type="number" name="max_galleries" min="1" class="form-control form-control-sm" placeholder="Unlimited" />
            </div>
            <div class="col-4">
              <label class="form-label small fw-medium">Bonus Gratis</label>
              <input type="number" name="bonus_free_couples" min="0" max="100" class="form-control form-control-sm" placeholder="Default ({{ \App\Models\Setting::int('free_couple_quota', 3) }})" />
            </div>

            <div class="col-12">
              <label class="form-label small fw-medium">Benefit Tambahan Opsional (1 per baris)</label>
              <textarea name="features_text" rows="2" class="form-control form-control-sm" placeholder="Contoh: Bantuan Input Data & Foto Penuh&#10;Dukungan Teknis Prioritas Hingga Hari H"></textarea>
            </div>
            <div class="col-6">
              <div class="form-check form-switch small">
                <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="newPkgFeatured" />
                <label class="form-check-label" for="newPkgFeatured">Sorot (Featured)</label>
              </div>
            </div>
            <div class="col-6">
              <div class="form-check form-switch small">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="newPkgActive" checked />
                <label class="form-check-label" for="newPkgActive">Aktif</label>
              </div>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-clay btn-sm w-100 py-2">Simpan Paket Baru</button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Existing Packages -->
    <div class="col-xl-7">
      <div class="d-flex flex-column gap-3">
        @foreach ($packages as $pkg)
          @php
            $flags = $pkg->resolvedFlags();
            $enabledCount = count(array_filter($flags));
            $totalCount = count($featureCatalog);
          @endphp
          <div class="adm-card p-4">
            <form method="POST" action="{{ route('admin.packages.update', $pkg) }}">
              @csrf
              @method('PUT')
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-2">
                  <span class="fw-bold fs-6">{{ $pkg->name }}</span>
                  <span class="badge {{ $pkg->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $pkg->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                  <span class="badge text-bg-light border text-dark">{{ $enabledCount }}/{{ $totalCount }} Fitur</span>
                  @if ($pkg->is_featured)
                    <span class="badge" style="background:var(--adm-clay)">Featured</span>
                  @endif
                </div>
                <span class="small text-muted">{{ $pkg->orders_count }} transaksi</span>
              </div>

              <div class="row g-2 mb-3">
                <div class="col-md-5">
                  <label class="form-label small text-muted mb-1">Nama</label>
                  <input type="text" name="name" value="{{ $pkg->name }}" class="form-control form-control-sm" required />
                </div>
                <div class="col-md-4">
                  <label class="form-label small text-muted mb-1">Harga (Rp)</label>
                  <input type="number" name="price" value="{{ $pkg->price }}" min="0" step="1000" class="form-control form-control-sm" required />
                </div>
                <div class="col-md-3">
                  <label class="form-label small text-muted mb-1">Slug</label>
                  <input type="text" name="slug" value="{{ $pkg->slug }}" class="form-control form-control-sm" required />
                </div>
                <div class="col-md-5">
                  <label class="form-label small text-muted mb-1">Badge</label>
                  <input type="text" name="badge" value="{{ $pkg->badge }}" class="form-control form-control-sm" />
                </div>
                <div class="col-md-2">
                  <label class="form-label small text-muted mb-1">Urutan</label>
                  <input type="number" name="sort_order" value="{{ $pkg->sort_order }}" class="form-control form-control-sm" />
                </div>
                <div class="col-md-5 d-flex align-items-end gap-3 pb-1">
                  <div class="form-check form-switch small">
                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="feat{{ $pkg->id }}" {{ $pkg->is_featured ? 'checked' : '' }} />
                    <label class="form-check-label" for="feat{{ $pkg->id }}">Featured</label>
                  </div>
                  <div class="form-check form-switch small">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="act{{ $pkg->id }}" {{ $pkg->is_active ? 'checked' : '' }} />
                    <label class="form-check-label" for="act{{ $pkg->id }}">Aktif</label>
                  </div>
                </div>
                <div class="col-12">
                  <label class="form-label small text-muted mb-1">Deskripsi</label>
                  <input type="text" name="description" value="{{ $pkg->description }}" class="form-control form-control-sm" />
                </div>
              </div>

              <!-- Real Feature Switches per Package -->
              <div class="p-3 rounded-3 bg-light border mb-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                  <span class="small fw-semibold"><i class="bi bi-toggles me-1" style="color:var(--adm-clay)"></i>Fitur yang Diaktifkan di Paket {{ $pkg->name }}</span>
                  <div class="d-flex gap-1">
                    <button type="button" class="btn btn-outline-success btn-sm py-0 px-2" style="font-size:0.72rem;" onclick="toggleAllFeatures('pkg{{ $pkg->id }}', true)">
                      <i class="bi bi-check-all"></i> Aktifkan Semua
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:0.72rem;" onclick="toggleAllFeatures('pkg{{ $pkg->id }}', false)">
                      Nonaktifkan Semua
                    </button>
                  </div>
                </div>
                <div class="row g-2">
                  @foreach ($featureCatalog as $fKey => $fMeta)
                    <div class="col-sm-6">
                      <div class="form-check form-switch small mb-0">
                        <input
                          class="form-check-input feat-toggle-pkg{{ $pkg->id }}"
                          type="checkbox"
                          name="feature_flags[{{ $fKey }}]"
                          value="1"
                          id="p{{ $pkg->id }}_{{ $fKey }}"
                          {{ ! empty($flags[$fKey]) ? 'checked' : '' }}
                        />
                        <label class="form-check-label" for="p{{ $pkg->id }}_{{ $fKey }}" style="font-size:0.78rem;">
                          <i class="bi {{ $fMeta['icon'] }} me-1 text-muted"></i>{{ $fMeta['short'] }}
                        </label>
                      </div>
                    </div>
                  @endforeach
                </div>

                <div class="row g-2 mt-2 pt-2 border-top">
                  <div class="col-sm-4">
                    <label class="form-label small text-muted mb-1" style="font-size:0.74rem;">Maks. Tamu</label>
                    <input type="number" name="max_guests" value="{{ $pkg->max_guests }}" min="1" class="form-control form-control-sm" placeholder="Unlimited" />
                  </div>
                  <div class="col-sm-4">
                    <label class="form-label small text-muted mb-1" style="font-size:0.74rem;">Maks. Foto Galeri</label>
                    <input type="number" name="max_galleries" value="{{ $pkg->max_galleries }}" min="1" class="form-control form-control-sm" placeholder="Unlimited" />
                  </div>
                  <div class="col-sm-4">
                    <label class="form-label small text-muted mb-1" style="font-size:0.74rem;">Bonus Gratis Transaksi ke-1</label>
                    <input type="number" name="bonus_free_couples" value="{{ $pkg->bonus_free_couples }}" min="0" max="100" class="form-control form-control-sm" placeholder="Default ({{ \App\Models\Setting::int('free_couple_quota', 3) }})" />
                  </div>
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label small text-muted mb-1">Benefit Tambahan Opsional (1 per baris)</label>
                <textarea name="features_text" rows="2" class="form-control form-control-sm">{{ implode("\n", $pkg->features ?? []) }}</textarea>
              </div>

              <div class="d-flex justify-content-between align-items-center">
                <button type="submit" class="btn btn-clay btn-sm px-3">Simpan Perubahan</button>
                <button type="button" class="btn btn-outline-danger btn-sm" onclick="if(confirm('Hapus paket {{ $pkg->name }}?')) document.getElementById('delPkg{{ $pkg->id }}').submit();">
                  <i class="bi bi-trash"></i> Hapus
                </button>
              </div>
            </form>
            <form id="delPkg{{ $pkg->id }}" method="POST" action="{{ route('admin.packages.destroy', $pkg) }}" class="d-none">
              @csrf
              @method('DELETE')
            </form>
          </div>
        @endforeach
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  function toggleAllFeatures(groupKey, state) {
    document.querySelectorAll('.feat-toggle-' + groupKey).forEach((el) => {
      el.checked = !!state;
    });
  }
</script>
@endpush
