@extends('layouts.dashboard')

@section('title', 'Daftar Tamu & Kirim WA')
@section('heading', 'Daftar Tamu Undangan & WhatsApp')

@section('content')
  <!-- Privacy / 1-Device Feature Toggle Card -->
  <div class="dash-card p-3 p-lg-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3" style="{{ $invitation->is_private ? 'border-color: var(--clay); background: #fffaf6;' : '' }}">
    <div>
      <div class="d-flex align-items-center gap-2 mb-1">
        <i class="bi {{ $invitation->is_private ? 'bi-shield-lock-fill text-warning' : 'bi-globe text-secondary' }}"></i>
        <strong class="small">Fitur 1 Undangan = 1 Perangkat (Mode Privat)</strong>
        <span class="badge rounded-pill {{ $invitation->is_private ? 'text-bg-dark' : 'text-bg-light border' }}">
          {{ $invitation->is_private ? 'AKTIF' : 'NONAKTIF (Bebas / Rombongan)' }}
        </span>
      </div>
      <div class="text-muted" style="font-size:0.78rem; max-width:680px;">
        @if ($invitation->is_private)
          Tamu wajib membuka lewat tautan bertoken dari daftar ini dan terkunci 1 HP. Untuk tamu <strong>rombongan / grup</strong>, cukup hapus centang <em>Kunci 1 Perangkat</em> atau klik mode <strong>Rombongan</strong> pada baris tamunya.
        @else
          Saat ini mode privat <strong>nonaktif</strong> — tautan bebas dibuka di banyak perangkat (cocok untuk undangan rombongan/grup WA). Aktifkan fitur ini kapan saja jika acara bersifat privat.
        @endif
      </div>
    </div>
    <form method="POST" action="{{ route('dashboard.guests.toggle-privacy') }}">
      @csrf
      <button type="submit" class="btn btn-sm rounded-pill px-3 {{ $invitation->is_private ? 'btn-outline-dark' : 'btn-clay' }}">
        <i class="bi {{ $invitation->is_private ? 'bi-unlock' : 'bi-shield-lock' }} me-1"></i>
        {{ $invitation->is_private ? 'Nonaktifkan 1 Device' : 'Aktifkan 1 Device' }}
      </button>
    </form>
  </div>

  <!-- Summary Bar -->
  <div class="row g-3 mb-4">
    <div class="col-4">
      <div class="dash-card p-3">
        <div class="small text-muted">Total Tamu</div>
        <div class="fs-3 fw-bold">{{ $totalCount }}</div>
      </div>
    </div>
    <div class="col-4">
      <div class="dash-card p-3">
        <div class="small text-muted">Sudah Dikirim WA</div>
        <div class="fs-3 fw-bold text-success">{{ $sentCount }}</div>
      </div>
    </div>
    <div class="col-4">
      <div class="dash-card p-3">
        <div class="small text-muted">Belum Dikirim</div>
        <div class="fs-3 fw-bold text-warning">{{ $pendingCount }}</div>
      </div>
    </div>
  </div>

  <!-- Add Guest Card + Quick Actions -->
  <div class="dash-card p-4 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
      <h2 class="h6 fw-semibold mb-0">Tambah Tamu Undangan Baru</h2>
      <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#bulkImportBox">
          <i class="bi bi-upload me-1"></i> Import Banyak Tamu
        </button>
        <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#waTemplateBox">
          <i class="bi bi-whatsapp me-1"></i> Edit Template Pesan WA
        </button>
        <a href="{{ route('dashboard.guests.export') }}" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-download me-1"></i> Export CSV
        </a>
      </div>
    </div>

    <form method="POST" action="{{ route('dashboard.guests.store') }}">
      @csrf
      <div class="row g-3">
        <div class="col-md-2 col-5">
          <label class="form-label small fw-medium">Sapaan</label>
          <select name="salutation" class="form-select">
            @foreach (['Bapak', 'Ibu', 'Bapak/Ibu', 'Kak', 'Mas', 'Mbak', 'Saudara/i', 'Keluarga'] as $sal)
              <option value="{{ $sal }}">{{ $sal }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4 col-7">
          <label class="form-label small fw-medium">Nama Tamu <span class="text-danger">*</span></label>
          <input type="text" name="name" class="form-control" placeholder="Contoh: Budi Santoso" required />
        </div>
        <div class="col-md-3 col-6">
          <label class="form-label small fw-medium">Nomor Telepon</label>
          <input type="text" name="phone" class="form-control" placeholder="081234567890" />
        </div>
        <div class="col-md-3 col-6">
          <label class="form-label small fw-medium">Nomor WhatsApp</label>
          <input type="text" name="whatsapp" class="form-control" placeholder="0812... (sama dgn telp jika kosong)" />
        </div>
        <div class="col-md-3 col-6">
          <label class="form-label small fw-medium">Kategori / Grup</label>
          <input type="text" name="category" list="catSuggestions" class="form-control" placeholder="Keluarga / Kantor / Rombongan" value="Umum" />
          <datalist id="catSuggestions">
            <option value="Keluarga"></option>
            <option value="Rombongan"></option>
            <option value="Sahabat"></option>
            <option value="Teman Kantor"></option>
            <option value="VIP"></option>
            <option value="Tetangga"></option>
          </datalist>
        </div>
        <div class="col-md-2 col-6">
          <label class="form-label small fw-medium">Catatan</label>
          <input type="text" name="notes" class="form-control" placeholder="VIP / Grup" />
        </div>
        <div class="col-md-5 d-flex flex-wrap align-items-end gap-3">
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="with_partner" value="1" id="withPartnerAdd" checked />
            <label class="form-check-label small" for="withPartnerAdd">+ "dan Pasangan"</label>
          </div>
          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" name="lock_one_device" value="1" id="lockOneDeviceAdd" checked />
            <label class="form-check-label small" for="lockOneDeviceAdd" title="Hapus centang untuk tamu rombongan / grup WA">
              Kunci 1 Device <span class="text-muted">(uncheck u/ Rombongan)</span>
            </label>
          </div>
        </div>
        <div class="col-md-2 d-flex align-items-end d-grid">
          <button type="submit" class="btn btn-clay w-100"><i class="bi bi-plus-lg me-1"></i> Tambah</button>
        </div>
      </div>
    </form>

    <!-- Collapsible Bulk Import -->
    <div class="collapse mt-4 pt-3 border-top" id="bulkImportBox">
      <h3 class="small fw-bold mb-2">Import Cepat Banyak Tamu (1 baris per tamu)</h3>
      <p class="small text-muted mb-2">Format tiap baris: <code>Nama | Nomor Telepon | Nomor WA | Kategori</code> (telepon, WA &amp; kategori opsional).</p>
      <form method="POST" action="{{ route('dashboard.guests.bulk') }}">
        @csrf
        <div class="row g-2 mb-2">
          <div class="col-md-4">
            <select name="default_salutation" class="form-select form-select-sm">
              <option value="Bapak/Ibu">Sapaan default: Bapak/Ibu</option>
              <option value="Bapak">Sapaan default: Bapak</option>
              <option value="Ibu">Sapaan default: Ibu</option>
              <option value="Kak">Sapaan default: Kak</option>
            </select>
          </div>
          <div class="col-md-4">
            <input type="text" name="default_category" value="Umum" class="form-control form-control-sm" placeholder="Kategori default" />
          </div>
          <div class="col-md-4 d-flex align-items-center">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="default_lock_one_device" value="1" id="bulkLockDevice" checked />
              <label class="form-check-label small" for="bulkLockDevice">Kunci 1 Device (uncheck u/ rombongan)</label>
            </div>
          </div>
        </div>
        <textarea name="bulk_lines" rows="4" class="form-control form-control-sm mb-2" placeholder="Budi Santoso | 081234567890 | 081234567890 | Kantor&#10;Rina Permata | 081398765432 | | Sahabat" required></textarea>
        <button type="submit" class="btn btn-clay btn-sm px-3">Import Semua Baris</button>
      </form>
    </div>

    <!-- Collapsible WA Message Template -->
    <div class="collapse mt-4 pt-3 border-top" id="waTemplateBox">
      <h3 class="small fw-bold mb-1">Template Pesan WhatsApp Undangan</h3>
      <p class="small text-muted mb-2">Variabel otomatis yang bisa dipakai: <code>{sapaan}</code>, <code>{nama}</code>, <code>{mempelai}</code>, <code>{link}</code>.</p>
      <form method="POST" action="{{ route('dashboard.guests.wa-template') }}">
        @csrf
        @method('PUT')
        <textarea name="wa_message_template" rows="6" class="form-control form-control-sm mb-2" required>{{ $invitation->wa_message_template ?: \App\Models\Invitation::defaultWaTemplate() }}</textarea>
        <button type="submit" class="btn btn-clay btn-sm px-3">Simpan Template WA</button>
      </form>
    </div>
  </div>

  <!-- Search & Filter + Guest Table -->
  <div class="dash-card p-4">
    <form method="GET" action="{{ route('dashboard.guests') }}" class="row g-2 mb-3">
      <div class="col-md-5">
        <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Cari nama, nomor telepon, atau WhatsApp..." />
      </div>
      <div class="col-md-3">
        <select name="category" class="form-select form-select-sm">
          <option value="">Semua Kategori</option>
          @foreach ($categories as $cat)
            <option value="{{ $cat }}" {{ $activeCategory === $cat ? 'selected' : '' }}>{{ $cat }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <select name="status" class="form-select form-select-sm">
          <option value="">Semua Status</option>
          <option value="pending" {{ $activeStatus === 'pending' ? 'selected' : '' }}>Belum Dikirim</option>
          <option value="sent" {{ $activeStatus === 'sent' ? 'selected' : '' }}>Sudah Dikirim</option>
        </select>
      </div>
      <div class="col-md-2 d-grid">
        <button type="submit" class="btn btn-outline-secondary btn-sm">Filter</button>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light small">
          <tr>
            <th>Tamu Undangan</th>
            <th>Telepon &amp; WhatsApp</th>
            <th>Status Kirim &amp; Perangkat</th>
            <th class="text-end">Aksi Kirim &amp; Kelola</th>
          </tr>
        </thead>
        <tbody class="small">
          @forelse ($guests as $guest)
            @php
              $guestLink = $guest->invitationLink($invitation);
              $guestWaUrl = $guest->whatsappUrl($invitation);
              $guestWaText = $guest->whatsappMessage($invitation);
            @endphp
            <tr>
              <td>
                <div class="fw-semibold">{{ $guest->salutation }} {{ $guest->name }}</div>
                <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                  <span class="badge rounded-pill text-bg-light border">{{ $guest->category }}</span>
                  @if ($guest->with_partner)
                    <span class="text-muted" style="font-size:0.72rem">+ Pasangan</span>
                  @endif
                  @if ($guest->notes)
                    <span class="text-muted" style="font-size:0.72rem">· {{ $guest->notes }}</span>
                  @endif
                </div>
              </td>
              <td>
                <div><i class="bi bi-telephone text-muted me-1"></i>{{ $guest->phone ?: '-' }}</div>
                <div class="text-success"><i class="bi bi-whatsapp me-1"></i>{{ $guest->whatsapp ?: '-' }}</div>
              </td>
              <td>
                <form method="POST" action="{{ route('dashboard.guests.toggle-sent', $guest) }}">
                  @csrf
                  @method('PATCH')
                  <button type="submit" class="badge border-0 rounded-pill px-2.5 py-1 {{ $guest->is_sent ? 'text-bg-success' : 'text-bg-warning' }}" style="cursor:pointer">
                    {{ $guest->is_sent ? '✓ Sudah Dikirim' : 'Belum Dikirim' }}
                  </button>
                </form>

                @if ($invitation->is_private)
                  <div class="mt-1 d-flex flex-wrap align-items-center gap-1">
                    @if (! $guest->lock_one_device)
                      <form method="POST" action="{{ route('dashboard.guests.toggle-device-lock', $guest) }}" class="d-inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="badge border-0 rounded-pill text-bg-info" style="font-size:0.68rem; cursor:pointer;" title="Klik untuk ubah ke 1 Device">
                          <i class="bi bi-people-fill me-1"></i>Rombongan (Multi-Device)
                        </button>
                      </form>
                    @elseif ($guest->bound_device_token)
                      <span class="badge rounded-pill text-bg-dark" style="font-size:0.68rem" title="Dibuka {{ $guest->device_bound_at?->format('d M Y H:i') }}">
                        <i class="bi bi-phone-fill me-1"></i>Terkunci · {{ $guest->deviceSummary() }}
                      </span>
                      <form method="POST" action="{{ route('dashboard.guests.reset-device', $guest) }}" class="d-inline" onsubmit="return confirm('Reset kunci perangkat untuk {{ $guest->name }} agar bisa dibuka di HP baru?')">
                        @csrf
                        <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size:0.72rem; color:var(--clay);">Reset Device</button>
                      </form>
                    @else
                      <form method="POST" action="{{ route('dashboard.guests.toggle-device-lock', $guest) }}" class="d-inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="badge border rounded-pill text-bg-light text-muted" style="font-size:0.68rem; cursor:pointer;" title="Klik untuk ubah ke Rombongan (Multi-Device)">
                          <i class="bi bi-lock me-1"></i>1 Device · Belum dibuka
                        </button>
                      </form>
                    @endif
                  </div>
                @elseif (! $guest->lock_one_device)
                  <div class="text-muted mt-1" style="font-size:0.7rem">
                    <i class="bi bi-people me-1"></i>Rombongan (Multi-Device)
                  </div>
                @endif
              </td>
              <td class="text-end">
                <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                  <a href="{{ $guestWaUrl }}" target="_blank" rel="noopener" class="btn btn-wa btn-sm px-2.5">
                    <i class="bi bi-whatsapp me-1"></i> Kirim WA
                  </a>
                  <button type="button" class="btn btn-outline-secondary btn-sm" title="Salin Link Personal" onclick="copyToClipboard(@js($guestLink), 'Link personal {{ $guest->name }} tersalin!')">
                    <i class="bi bi-link-45deg"></i>
                  </button>
                  <button type="button" class="btn btn-outline-secondary btn-sm" title="Salin Teks Undangan WA" onclick="copyToClipboard(@js($guestWaText), 'Teks pesan WA tersalin!')">
                    <i class="bi bi-chat-text"></i>
                  </button>
                  <button type="button" class="btn btn-outline-primary btn-sm" title="Edit Tamu" data-bs-toggle="modal" data-bs-target="#editGuestModal{{ $guest->id }}">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <form method="POST" action="{{ route('dashboard.guests.destroy', $guest) }}" onsubmit="return confirm('Hapus {{ $guest->name }} dari daftar tamu?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus"><i class="bi bi-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>

            <!-- Edit Guest Modal -->
            <div class="modal fade" id="editGuestModal{{ $guest->id }}" tabindex="-1">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4">
                  <form method="POST" action="{{ route('dashboard.guests.update', $guest) }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                      <h5 class="modal-title fs-6 fw-semibold">Edit Data Tamu</h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                      <div class="row g-3">
                        <div class="col-4">
                          <label class="form-label small">Sapaan</label>
                          <input type="text" name="salutation" value="{{ $guest->salutation }}" class="form-control" required />
                        </div>
                        <div class="col-8">
                          <label class="form-label small">Nama Tamu</label>
                          <input type="text" name="name" value="{{ $guest->name }}" class="form-control" required />
                        </div>
                        <div class="col-6">
                          <label class="form-label small">Nomor Telepon</label>
                          <input type="text" name="phone" value="{{ $guest->phone }}" class="form-control" />
                        </div>
                        <div class="col-6">
                          <label class="form-label small">Nomor WhatsApp</label>
                          <input type="text" name="whatsapp" value="{{ $guest->whatsapp }}" class="form-control" />
                        </div>
                        <div class="col-6">
                          <label class="form-label small">Kategori</label>
                          <input type="text" name="category" value="{{ $guest->category }}" class="form-control" />
                        </div>
                        <div class="col-6">
                          <label class="form-label small">Catatan</label>
                          <input type="text" name="notes" value="{{ $guest->notes }}" class="form-control" />
                        </div>
                        <div class="col-12">
                          <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" name="with_partner" value="1" id="wp{{ $guest->id }}" {{ $guest->with_partner ? 'checked' : '' }} />
                            <label class="form-check-label small" for="wp{{ $guest->id }}">Tambahkan "dan Pasangan"</label>
                          </div>
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="lock_one_device" value="1" id="ld{{ $guest->id }}" {{ $guest->lock_one_device ? 'checked' : '' }} />
                            <label class="form-check-label small" for="ld{{ $guest->id }}">Kunci 1 Perangkat (hapus centang untuk Rombongan / Multi-Device)</label>
                          </div>
                        </div>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                      <button type="submit" class="btn btn-clay btn-sm px-3">Simpan Perubahan</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          @empty
            <tr>
              <td colspan="4" class="text-center py-4 text-muted">Belum ada data tamu. Tambahkan tamu pertama Anda di formulir atas.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
