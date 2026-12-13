@php
  use App\Models\Invitation;
  $secMeta = Invitation::backgroundSections()[$section] ?? [
    'label' => 'Background Section',
    'desc' => 'Unggah 1 atau beberapa foto latar belakang.',
    'tab' => $returnTab ?? 'general',
  ];
  $bgMap = is_array($invitation->section_backgrounds) ? $invitation->section_backgrounds : [];
  $secPhotos = array_values(array_filter(is_array($bgMap[$section] ?? null) ? $bgMap[$section] : []));

  // Tampilkan juga foto legacy (upload tunggal lama) jika belum masuk ke section_backgrounds
  $legacyPhotoField = null;
  $legacyPhotoPath = null;
  if (count($secPhotos) === 0) {
    if ($section === 'hero' && $invitation->hero_photo && str_starts_with($invitation->hero_photo, 'uploads/')) {
      $legacyPhotoField = 'hero_photo';
      $legacyPhotoPath = $invitation->hero_photo;
    } elseif ($section === 'info' && $invitation->info_bg_photo && str_starts_with($invitation->info_bg_photo, 'uploads/')) {
      $legacyPhotoField = 'info_bg_photo';
      $legacyPhotoPath = $invitation->info_bg_photo;
    }
  }

  $secCount = count($secPhotos) + ($legacyPhotoPath ? 1 : 0);
  $targetTab = $returnTab ?? ($secMeta['tab'] ?? 'general');
@endphp

<div id="section-bg-{{ $section }}" class="dash-card p-4 mt-4">
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
      <h3 class="h6 fw-semibold mb-1">
        <i class="bi bi-layers-fill me-1" style="color:var(--clay)"></i>
        {{ $title ?? $secMeta['label'] }}
      </h3>
      <p class="small text-muted mb-0">
        {{ $desc ?? $secMeta['desc'] }} Unggah <strong>lebih dari 1 foto</strong> untuk mengaktifkan <strong>animasi fade berganti-ganti background</strong> otomatis.
      </p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
      @if ($secCount > 1)
        <span class="badge rounded-pill text-bg-success">
          <i class="bi bi-sparkles me-1"></i>Animasi Fade Aktif ({{ $secCount }} foto)
        </span>
      @elseif ($secCount === 1)
        <span class="badge rounded-pill text-bg-light border text-muted">1 Foto Aktif</span>
      @else
        <span class="badge rounded-pill text-bg-light border text-muted">Default Tema</span>
      @endif

      @if (count($secPhotos) > 0)
        <form method="POST" action="{{ route('dashboard.content.section-bg.clear', $section) }}" onsubmit="return confirm('Hapus semua foto background pada section ini dan kembali ke default tema?')">
          @csrf
          @method('DELETE')
          <input type="hidden" name="return_tab" value="{{ $targetTab }}" />
          <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3 py-0" style="font-size:0.74rem;">
            <i class="bi bi-trash me-1"></i>Hapus Semua
          </button>
        </form>
      @endif
    </div>
  </div>

  @if ($secCount > 0)
    <div class="row g-2 mb-3">
      @foreach ($secPhotos as $pIdx => $pPath)
        <div class="col-6 col-sm-4 col-md-3 col-lg-2">
          <div class="border rounded-3 overflow-hidden bg-white h-100 d-flex flex-column">
            <div class="position-relative bg-light">
              <img src="{{ Invitation::resolveAsset($pPath) }}" alt="BG {{ $pIdx + 1 }}" class="w-100" style="height:88px; object-fit:cover;" />
              <div class="position-absolute bottom-0 start-0 px-1.5 py-0.5 text-white" style="font-size:0.64rem; background:rgba(0,0,0,0.58); border-top-right-radius:6px;">
                #{{ $pIdx + 1 }}{{ str_starts_with((string) $pPath, 'uploads/') ? '' : ' · Default' }}
              </div>
            </div>
            <form method="POST" action="{{ route('dashboard.content.section-bg.destroy', ['section' => $section, 'index' => $pIdx]) }}" class="p-1.5 mt-auto" onsubmit="return confirm('Hapus foto background #{{ $pIdx + 1 }} ini?')">
              @csrf
              @method('DELETE')
              <input type="hidden" name="return_tab" value="{{ $targetTab }}" />
              <button type="submit" class="btn btn-outline-danger btn-sm w-100 py-0.5" style="font-size:0.72rem;">
                <i class="bi bi-trash me-1"></i>Hapus
              </button>
            </form>
          </div>
        </div>
      @endforeach

      @if ($legacyPhotoPath && $legacyPhotoField)
        <div class="col-6 col-sm-4 col-md-3 col-lg-2">
          <div class="border rounded-3 overflow-hidden bg-white h-100 d-flex flex-column">
            <div class="position-relative bg-light">
              <img src="{{ Invitation::resolveAsset($legacyPhotoPath) }}" alt="BG Aktif" class="w-100" style="height:88px; object-fit:cover;" />
              <div class="position-absolute bottom-0 start-0 px-1.5 py-0.5 text-white" style="font-size:0.64rem; background:rgba(0,0,0,0.58); border-top-right-radius:6px;">#1</div>
            </div>
            <form method="POST" action="{{ route('dashboard.content.photo.destroy', $legacyPhotoField) }}" class="p-1.5 mt-auto" onsubmit="return confirm('Hapus foto background ini?')">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-outline-danger btn-sm w-100 py-0.5" style="font-size:0.72rem;">
                <i class="bi bi-trash me-1"></i>Hapus
              </button>
            </form>
          </div>
        </div>
      @endif
    </div>
  @endif

  <form method="POST" action="{{ route('dashboard.content.section-bg.store', $section) }}" enctype="multipart/form-data">
    @csrf
    <input type="hidden" name="return_tab" value="{{ $targetTab }}" />
    <div class="row g-2 align-items-center">
      <div class="col-md-9">
        <input type="file" name="photos[]" accept="image/*" multiple class="form-control form-control-sm" required />
      </div>
      <div class="col-md-3 d-grid">
        <button type="submit" class="btn btn-clay btn-sm">
          <i class="bi bi-upload me-1"></i> Upload Foto Background
        </button>
      </div>
    </div>
    <div class="form-text" style="font-size:0.74rem;">
      Bisa pilih 1 atau banyak foto sekaligus (tahan Ctrl/Shift saat memilih file). Maks. 10 foto per section, 8MB per foto.
    </div>
  </form>
</div>
