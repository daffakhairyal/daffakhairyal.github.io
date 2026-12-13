@extends('layouts.dashboard')

@section('title', 'Daftar Tamu & Kirim WA')
@section('heading', 'Daftar Tamu Undangan & WhatsApp')

@section('content')
  @php
    $isUnpaid = $invitation->isPendingPayment();
    $canPrivateMode = $invitation->hasFeature('private_mode');
    $canWaBlast = $invitation->hasFeature('wa_blast');
    $guestLimit = $invitation->guestLimit();
    $guestFull = $guestLimit !== null && $totalCount >= $guestLimit;
  @endphp

  @if ($isUnpaid)
    <div class="alert alert-warning rounded-4 border-0 shadow-sm p-3 p-lg-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
      <div>
        <div class="fw-semibold mb-1"><i class="bi bi-lock-fill me-1"></i> Tautan Undangan Tamu Terkunci (Menunggu Pembayaran)</div>
        <div class="small">
          Anda tetap bisa menyusun daftar tamu sekarang, namun <strong>generate link personal, kirim WhatsApp, dan Export CSV</strong> baru akan aktif otomatis setelah pembayaran lunas. Sementara itu, Anda dapat melihat <strong>Preview Demo Tema</strong>.
        </div>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('demo.show', $invitation->theme) }}" target="_blank" class="btn btn-outline-dark btn-sm rounded-pill px-3">
          <i class="bi bi-eye me-1"></i> Preview Demo Tema
        </a>
        <a href="{{ route('dashboard.billing.checkout', $invitation) }}" class="btn btn-clay btn-sm rounded-pill px-3">
          <i class="bi bi-credit-card me-1"></i> Bayar Sekarang
        </a>
      </div>
    </div>
  @endif

  <!-- Privacy / 1-Device Feature Toggle Card -->
  @if ($canPrivateMode)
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
  @else
    <div class="mb-4">
      @include('dashboard.partials.feature-locked', [
        'invitation' => $invitation,
        'compact' => true,
        'title' => 'Mode Privat (1 Undangan = 1 Perangkat) Tidak Aktif',
        'description' => "Fitur kunci 1 perangkat tidak termasuk dalam paket {$invitation->packageName()}. Tautan undangan berjalan dalam mode publik/rombongan.",
      ])
    </div>
  @endif

  <!-- Summary Bar -->
  <div class="row g-3 mb-4">
    <div class="col-4">
      <div class="dash-card p-3">
        <div class="small text-muted">Total Tamu</div>
        <div class="fs-3 fw-bold">
          {{ $totalCount }}@if ($guestLimit !== null)<span class="fs-6 fw-normal text-muted"> / {{ $guestLimit }}</span>@endif
        </div>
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
        @if ($canWaBlast)
          @if (! $isUnpaid)
            <button class="btn btn-wa btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#groupWaModal">
              <i class="bi bi-people-fill me-1"></i> Kirim ke Grup WA
            </button>
          @endif
          <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#bulkImportBox">
            <i class="bi bi-upload me-1"></i> Import Banyak Tamu
          </button>
          <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#waTemplateBox">
            <i class="bi bi-whatsapp me-1"></i> Edit Template Pesan WA
          </button>
        @else
          <span class="badge rounded-pill text-bg-light border px-3 py-2 text-muted">
            <i class="bi bi-lock-fill me-1"></i>Kirim WA &amp; Bulk Import tidak aktif di paket {{ $invitation->packageName() }}
          </span>
        @endif
        @if (! $isUnpaid)
          <a href="{{ route('dashboard.guests.export') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-download me-1"></i> Export CSV
          </a>
        @endif
      </div>
    </div>

    @if ($guestFull)
      <div class="alert alert-warning small py-2 rounded-3 mb-3">
        <i class="bi bi-exclamation-triangle me-1"></i> Batas maksimal <strong>{{ $guestLimit }} tamu</strong> pada paket <strong>{{ $invitation->packageName() }}</strong> sudah tercapai. Hapus tamu lama jika ingin menambah tamu baru.
      </div>
    @endif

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
          <input type="text" name="name" class="form-control" placeholder="Contoh: Daffa Khairy" required />
        </div>
        <div class="col-md-3 col-6">
          <label class="form-label small fw-medium">Nomor Telepon</label>
          <input type="text" name="phone" class="form-control" placeholder="081234567890" />
        </div>
        <div class="col-md-3 col-6">
          <label class="form-label small fw-medium">Nomor WhatsApp / ID Grup</label>
          <input type="text" name="whatsapp" class="form-control" placeholder="0812... atau 12036...@g.us" />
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
          @if ($canPrivateMode)
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" name="lock_one_device" value="1" id="lockOneDeviceAdd" checked />
              <label class="form-check-label small" for="lockOneDeviceAdd" title="Hapus centang untuk tamu rombongan / grup WA">
                Kunci 1 Device <span class="text-muted">(uncheck u/ Rombongan)</span>
              </label>
            </div>
          @endif
        </div>
        <div class="col-md-2 d-flex align-items-end d-grid">
          <button type="submit" class="btn btn-clay w-100" {{ $guestFull ? 'disabled' : '' }}><i class="bi bi-plus-lg me-1"></i> Tambah</button>
        </div>
      </div>
    </form>

    @if ($canWaBlast)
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
          @if ($canPrivateMode)
            <div class="col-md-4 d-flex align-items-center">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="default_lock_one_device" value="1" id="bulkLockDevice" checked />
                <label class="form-check-label small" for="bulkLockDevice">Kunci 1 Device (uncheck u/ rombongan)</label>
              </div>
            </div>
          @endif
        </div>
        <textarea name="bulk_lines" rows="4" class="form-control form-control-sm mb-2" placeholder="Daffa Khairy | 081234567890 | 081234567890 | Kantor&#10;Rina Permata | 081398765432 | | Sahabat" required></textarea>
        <button type="submit" class="btn btn-clay btn-sm px-3" {{ $guestFull ? 'disabled' : '' }}>Import Semua Baris</button>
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
    @endif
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

    @if (! $isUnpaid && $canWaBlast && $guests->count() > 0)
      <!-- Bulk Send WhatsApp Action Bar -->
      <div class="p-3 rounded-4 border mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background:#f4fbf6; border-color:rgba(30,142,73,0.28)!important;">
        <div class="d-flex flex-wrap align-items-center gap-2 small">
          <strong class="text-success"><i class="bi bi-whatsapp me-1"></i>Kirim Massal WA:</strong>
          <button type="button" class="btn btn-outline-success btn-sm rounded-pill py-0 px-2.5" id="btnSelectUnsent">
            Pilih Belum Dikirim
          </button>
          <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill py-0 px-2.5" id="btnSelectAll">
            Pilih Semua
          </button>
          <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill py-0 px-2.5 d-none" id="btnClearSelect">
            Batal Pilih
          </button>
          <span class="text-muted" id="bulkSelectedInfo">0 tamu dipilih</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
          <button type="button" class="btn btn-outline-secondary btn-sm d-none" id="btnBulkMarkSent">
            <i class="bi bi-check2-all me-1"></i> Tandai Terkirim
          </button>
          <button type="button" class="btn btn-wa btn-sm px-3" id="btnOpenBulkWa" disabled>
            <i class="bi bi-send-fill me-1"></i> Kirim Massal WA (<span id="bulkBtnCount">0</span>)
          </button>
        </div>
      </div>
    @endif

    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light small">
          <tr>
            @if (! $isUnpaid && $canWaBlast)
              <th style="width:36px;">
                <input type="checkbox" class="form-check-input" id="checkAllGuests" title="Pilih semua tamu di halaman ini" />
              </th>
            @endif
            <th>Tamu Undangan</th>
            <th>Telepon &amp; WhatsApp</th>
            <th>Status Kirim &amp; Perangkat</th>
            <th class="text-end">Aksi Kirim &amp; Kelola</th>
          </tr>
        </thead>
        <tbody class="small">
          @forelse ($guests as $guest)
            @php
              $guestLink = $isUnpaid ? null : $guest->invitationLink($invitation);
              $guestWaUrl = $isUnpaid ? null : $guest->whatsappUrl($invitation);
              $guestWaText = $isUnpaid ? null : $guest->whatsappMessage($invitation);
              $normalizedWa = \App\Models\Guest::normalizeWhatsapp($guest->whatsapp ?: $guest->phone);
            @endphp
            <tr data-guest-row="{{ $guest->id }}">
              @if (! $isUnpaid && $canWaBlast)
                <td>
                  <input
                    type="checkbox"
                    class="form-check-input guest-bulk-check"
                    value="{{ $guest->id }}"
                    data-id="{{ $guest->id }}"
                    data-name="{{ $guest->salutation }} {{ $guest->name }}"
                    data-phone="{{ $normalizedWa ?: '' }}"
                    data-sent="{{ $guest->is_sent ? '1' : '0' }}"
                    data-wa-url="{{ $guestWaUrl }}"
                    data-wa-text="{{ $guestWaText }}"
                  />
                </td>
              @endif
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
                <div class="text-success">
                  @if (\App\Models\Guest::isGroupJid($guest->whatsapp))
                    <i class="bi bi-people-fill me-1"></i><span class="font-monospace" style="font-size:0.74rem;">{{ $guest->whatsapp }}</span>
                  @else
                    <i class="bi bi-whatsapp me-1"></i>{{ $guest->whatsapp ?: '-' }}
                  @endif
                </div>
              </td>
              <td>
                @if ($canWaBlast)
                  <form method="POST" action="{{ route('dashboard.guests.toggle-sent', $guest) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="badge border-0 rounded-pill px-2.5 py-1 {{ $guest->is_sent ? 'text-bg-success' : 'text-bg-warning' }}" style="cursor:pointer">
                      {{ $guest->is_sent ? '✓ Sudah Dikirim' : 'Belum Dikirim' }}
                    </button>
                  </form>
                @else
                  <span class="badge rounded-pill text-bg-light border text-muted">Siap Dibagikan</span>
                @endif

                @if ($canPrivateMode && $invitation->is_private)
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
                @elseif ($canPrivateMode && ! $guest->lock_one_device)
                  <div class="text-muted mt-1" style="font-size:0.7rem">
                    <i class="bi bi-people me-1"></i>Rombongan (Multi-Device)
                  </div>
                @endif
              </td>
              <td class="text-end">
                <div class="d-inline-flex flex-wrap gap-1 justify-content-end align-items-center">
                  @if ($isUnpaid)
                    <a href="{{ route('dashboard.billing.checkout', $invitation) }}" class="badge rounded-pill text-bg-warning text-decoration-none px-2.5 py-1.5" title="Selesaikan pembayaran untuk mengaktifkan link tamu">
                      <i class="bi bi-lock-fill me-1"></i>Link terkunci · Bayar dulu
                    </a>
                  @else
                    @if ($canWaBlast)
                      <a href="{{ $guestWaUrl }}" target="_blank" rel="noopener" class="btn btn-wa btn-sm px-2.5">
                        <i class="bi bi-whatsapp me-1"></i> Kirim WA
                      </a>
                    @endif
                    <button type="button" class="btn btn-outline-secondary btn-sm" title="Salin Link Personal" onclick="copyToClipboard(@js($guestLink), 'Link personal {{ $guest->name }} tersalin!')">
                      <i class="bi bi-link-45deg"></i>{{ $canWaBlast ? '' : ' Salin Link' }}
                    </button>
                    @if ($canWaBlast)
                      <button type="button" class="btn btn-outline-secondary btn-sm" title="Salin Teks Undangan WA" onclick="copyToClipboard(@js($guestWaText), 'Teks pesan WA tersalin!')">
                        <i class="bi bi-chat-text"></i>
                      </button>
                    @endif
                  @endif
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
                          @if ($canPrivateMode)
                            <div class="form-check">
                              <input class="form-check-input" type="checkbox" name="lock_one_device" value="1" id="ld{{ $guest->id }}" {{ $guest->lock_one_device ? 'checked' : '' }} />
                              <label class="form-check-label small" for="ld{{ $guest->id }}">Kunci 1 Perangkat (hapus centang untuk Rombongan / Multi-Device)</label>
                            </div>
                          @endif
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
              <td colspan="{{ ($isUnpaid || ! $canWaBlast) ? 4 : 5 }}" class="text-center py-4 text-muted">Belum ada data tamu. Tambahkan tamu pertama Anda di formulir atas.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  @if (! $isUnpaid && $canWaBlast)
    <!-- Modal Kirim Cepat ke Grup WhatsApp (Multi-Device / Rombongan) -->
    <div class="modal fade" id="groupWaModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
          <div class="modal-header border-bottom">
            <div>
              <h5 class="modal-title fs-6 fw-bold mb-0"><i class="bi bi-people-fill text-success me-1"></i> Kirim Undangan ke Grup WhatsApp</h5>
              <div class="text-muted" style="font-size:0.75rem;">Otomatis mode Multi-Device (tidak terkunci 1 HP) agar semua anggota grup bisa membuka.</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            @if ($invitation->is_private)
              <div class="alert alert-info small py-2 mb-3" style="font-size:0.77rem;">
                <i class="bi bi-info-circle me-1"></i> <strong>Mode Privat (1 Device) sedang aktif.</strong> Agar tautan grup bisa dibuka semua anggota grup, tambahkan grup ke daftar tamu di bawah (otomatis ditandai <strong>Rombongan / Multi-Device</strong>), lalu klik tombol <strong>Kirim WA</strong> pada baris grup tersebut.
              </div>
              <form method="POST" action="{{ route('dashboard.guests.store') }}">
                @csrf
                <input type="hidden" name="salutation" value="Keluarga Besar / Rekan-rekan" />
                <input type="hidden" name="category" value="Grup WA" />
                <input type="hidden" name="with_partner" value="0" />
                <input type="hidden" name="lock_one_device" value="0" />
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Nama Grup WhatsApp <span class="text-danger">*</span></label>
                  <input type="text" name="name" class="form-control" placeholder="Contoh: Grup Alumni Kampus / Divisi IT" required />
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Group ID Fonnte (opsional — khusus Auto-Blast API)</label>
                  <input type="text" name="whatsapp" class="form-control font-monospace" placeholder="120363042188812345@g.us (kosongkan jika kirim via WA Web)" />
                  <div class="form-text">Jika kosong, tombol <strong>Kirim WA</strong> akan langsung membuka layar <em>Pilih Grup</em> di WhatsApp Anda.</div>
                </div>
                <button type="submit" class="btn btn-wa w-100 fw-semibold">
                  <i class="bi bi-plus-circle me-1"></i> Buat Tautan Grup (Multi-Device)
                </button>
              </form>
            @else
              @php
                $groupDefaultLink = route('invitation.show', $invitation->slug);
                $groupTemplate = $invitation->wa_message_template ?: \App\Models\Invitation::defaultWaTemplate($invitation->event_type ?: 'wedding');
              @endphp
              <div class="mb-2">
                <label class="form-label small fw-semibold">Nama Grup / Sapaan Tujuan</label>
                <input type="text" id="quickGroupName" class="form-control form-control-sm" value="Keluarga Besar & Rekan-rekan" placeholder="Contoh: Grup Alumni / Keluarga Besar" />
              </div>
              <div class="mb-3">
                <label class="form-label small fw-semibold">Preview Pesan Grup (Siap Teruskan ke Banyak Grup)</label>
                <textarea id="quickGroupPreview" rows="6" class="form-control form-control-sm"></textarea>
              </div>
              <div class="d-flex flex-wrap gap-2 mb-3">
                <a href="#" id="btnOpenGroupWaShare" target="_blank" rel="noopener" class="btn btn-wa btn-sm flex-fill fw-semibold">
                  <i class="bi bi-whatsapp me-1"></i> Pilih Grup di WhatsApp →
                </a>
                <button type="button" id="btnCopyGroupMsg" class="btn btn-outline-secondary btn-sm">
                  <i class="bi bi-clipboard me-1"></i> Salin Teks
                </button>
              </div>
              <div class="small text-muted border-top pt-2" style="font-size:0.74rem;">
                <i class="bi bi-robot me-1"></i><strong>Ingin Auto-Blast ke banyak grup via Fonnte?</strong> Tambahkan grup di form Daftar Tamu, isi kolom Nomor WA dengan <code>120363...@g.us</code> (ID Grup dari Fonnte), lalu pilih di <strong>Kirim Massal WA → Auto-Blast API</strong>.
              </div>
            @endif
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Bulk Send WhatsApp (Dual Mode: Smart Queue Gratis + API Gateway Otomatis) -->
    <div class="modal fade" id="bulkWaModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
          <div class="modal-header border-bottom">
            <div>
              <h5 class="modal-title fs-6 fw-bold mb-0"><i class="bi bi-whatsapp text-success me-1"></i> Kirim Massal WhatsApp (<span id="modalTotalSelected">0</span> Tamu)</h5>
              <div class="text-muted" style="font-size:0.75rem;" id="modalPhoneSummary">Siap mengirim undangan personal secara massal.</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <!-- Mode Tabs -->
            <ul class="nav nav-pills nav-fill gap-2 mb-3 p-1 rounded-3" style="background:#f5f2eb;" role="tablist">
              <li class="nav-item" role="presentation">
                <button class="nav-link active small fw-semibold rounded-3" data-bs-toggle="pill" data-bs-target="#paneWaQueue" type="button" role="tab">
                  <i class="bi bi-lightning-charge me-1"></i> Smart Queue WA Web (Gratis)
                </button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link small fw-semibold rounded-3" data-bs-toggle="pill" data-bs-target="#paneWaApi" type="button" role="tab">
                  <i class="bi bi-robot me-1"></i> Auto-Blast 100% Otomatis (API Fonnte / Gateway)
                </button>
              </li>
            </ul>

            <div class="tab-content">
              <!-- TAB 1: SMART QUEUE WA WEB (GRATIS) -->
              <div class="tab-pane fade show active" id="paneWaQueue" role="tabpanel">
                <div class="alert alert-light border small mb-3" style="font-size:0.78rem;">
                  <strong>Cara kerja Mode Gratis (WA Web/App):</strong> Demi keamanan WhatsApp, pesan tidak bisa terkirim sendiri tanpa API — tombol di bawah langsung membuka chat tamu dengan pesan terisi otomatis, Anda cukup tekan <strong>Enter / Kirim</strong> di WhatsApp, lalu kembali klik tombol berikutnya.<br />
                  <span class="text-success fw-semibold"><i class="bi bi-robot me-1"></i>Ingin 1-klik langsung terkirim semua TANPA buka chat satu-satu? Gunakan tab <em>Auto-Blast 100% Otomatis (API Fonnte)</em> di sebelah.</span>
                </div>

                <!-- Progress Bar -->
                <div class="d-flex justify-content-between small fw-semibold mb-1">
                  <span id="queueStatusLabel">Siap memulai antrean</span>
                  <span id="queueProgressText">0 / 0</span>
                </div>
                <div class="progress mb-3" style="height:10px; border-radius:999px;">
                  <div class="progress-bar bg-success" id="queueProgressBar" style="width:0%; transition:width 0.3s ease;"></div>
                </div>

                <!-- Current Guest Card -->
                <div class="p-3 rounded-4 border mb-3" style="background:#faf8f4;" id="queueCurrentCard">
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div>
                      <span class="badge rounded-pill text-bg-dark me-1" id="queueStepBadge">#1</span>
                      <strong id="queueGuestName">-</strong>
                    </div>
                    <span class="small text-success fw-semibold" id="queueGuestPhone">-</span>
                  </div>
                  <pre class="small text-muted mb-0 p-2 rounded-3 bg-white border" id="queueMsgPreview" style="white-space:pre-wrap; max-height:110px; overflow-y:auto; font-family:inherit;"></pre>
                </div>

                <!-- Popup Blocker Notice (Hidden unless triggered) -->
                <div class="alert alert-warning small py-2 d-none" id="popupBlockedAlert">
                  <i class="bi bi-exclamation-triangle me-1"></i> Browser memblokir pop-up otomatis (Auto-Timer). Klik ikon <strong>Pop-up blocked</strong> di address bar browser lalu pilih <em>Always allow</em>, atau gunakan tombol hijau <strong>Buka Chat &amp; Lanjut</strong> (selalu lancar tanpa blokir).
                </div>

                <!-- Action Controls -->
                <div class="row g-2 align-items-center mb-3">
                  <div class="col-md-6 d-flex flex-wrap align-items-center gap-2 small">
                    <select id="queueTargetApp" class="form-select form-select-sm" style="width:auto;" title="Pilih target pembukaan WhatsApp">
                      <option value="web" selected>WA Web Desktop (Langsung Chat)</option>
                      <option value="app">Aplikasi WA / HP (wa.me)</option>
                    </select>
                    <select id="queueDelaySec" class="form-select form-select-sm" style="width:auto;" title="Jeda Auto-Timer">
                      <option value="4">Jeda 4 dtk</option>
                      <option value="6" selected>Jeda 6 dtk</option>
                      <option value="10">Jeda 10 dtk</option>
                    </select>
                  </div>
                  <div class="col-md-6 d-flex flex-wrap justify-content-md-end gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnQueueSkip">
                      Lewati
                    </button>
                    <button type="button" class="btn btn-outline-success btn-sm" id="btnQueueAuto">
                      <i class="bi bi-play-fill me-1"></i> Auto-Timer
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-sm d-none" id="btnQueueStop">
                      <i class="bi bi-pause-fill me-1"></i> Stop Auto
                    </button>
                    <a href="#" target="_blank" rel="noopener" class="btn btn-wa btn-sm px-3 fw-semibold" id="btnQueueSendNext">
                      <i class="bi bi-whatsapp me-1"></i> <span id="btnQueueSendLabel">Buka Chat &amp; Lanjut →</span>
                    </a>
                  </div>
                </div>

                <!-- Visual Queue Checklist -->
                <div class="border rounded-3 p-2 small" style="max-height:145px; overflow-y:auto; background:#fff;" id="queueChecklist"></div>
              </div>

              <!-- TAB 2: AUTO-BLAST 100% OTOMATIS VIA API GATEWAY -->
              <div class="tab-pane fade" id="paneWaApi" role="tabpanel">
                <div class="alert alert-success border-0 small mb-3" style="font-size:0.78rem;">
                  <strong>100% Otomatis di Latar Belakang:</strong> 1 klik langsung mengirim pesan WA personal ke seluruh tamu terpilih tanpa membuka jendela browser — mendukung <strong>Fonnte</strong> atau <strong>Webhook WA Gateway</strong> (n8n / WAHA / Wablas).
                </div>

                <div class="row g-3 mb-3">
                  <div class="col-md-6">
                    <label class="form-label small fw-semibold">Provider Gateway</label>
                    <select id="apiProvider" class="form-select form-select-sm">
                      <option value="fonnte">Fonnte (api.fonnte.com)</option>
                      <option value="webhook">Custom Webhook (n8n / WAHA / Wablas)</option>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label small fw-semibold">Jeda Aman Anti-Ban (detik)</label>
                    <input type="number" id="apiDelaySec" class="form-control form-control-sm" min="2" max="15" value="4" />
                  </div>
                  <div class="col-12" id="apiTokenWrap">
                    <label class="form-label small fw-semibold">API Token Fonnte / Bearer Token</label>
                    <input type="password" id="apiTokenInput" class="form-control form-control-sm" placeholder="{{ ! empty($hasDefaultFonnte) ? 'Kosongkan untuk pakai FONNTE_TOKEN default server' : 'Tempel token device dari dashboard Fonnte Anda' }}" />
                    @if (! empty($hasDefaultFonnte))
                      <div class="form-text text-success"><i class="bi bi-check-circle me-1"></i>Server sudah memiliki <code>FONNTE_TOKEN</code> default.</div>
                    @endif
                  </div>
                  <div class="col-12 d-none" id="apiWebhookWrap">
                    <label class="form-label small fw-semibold">URL Webhook WA Gateway</label>
                    <input type="url" id="apiWebhookUrl" value="{{ $defaultWaWebhook ?? '' }}" class="form-control form-control-sm" placeholder="https://gateway-anda.com/send-wa" />
                  </div>
                </div>

                <div class="d-grid mb-3">
                  <button type="button" class="btn btn-wa fw-semibold" id="btnRunApiBlast">
                    <i class="bi bi-send-check-fill me-1"></i> Kirim Semua Otomatis Sekarang
                  </button>
                </div>

                <div id="apiBlastResult" class="d-none">
                  <div class="alert small py-2 mb-2" id="apiBlastSummary"></div>
                  <div class="border rounded-3 p-2 small" style="max-height:170px; overflow-y:auto; background:#faf8f4;" id="apiBlastLog"></div>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer border-top">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Tutup &amp; Segarkan Daftar</button>
          </div>
        </div>
      </div>
    </div>

    @push('scripts')
    <script>
      (function () {
        const csrfToken = @json(csrf_token());
        const bulkMarkUrl = @json(route('dashboard.guests.bulk-mark-sent'));
        const bulkApiUrl = @json(route('dashboard.guests.bulk-send-api'));

        // Quick Share to WA Group (when Mode Privat is OFF)
        const quickGroupInput = document.getElementById('quickGroupName');
        const quickGroupPreview = document.getElementById('quickGroupPreview');
        const btnOpenGroupWa = document.getElementById('btnOpenGroupWaShare');
        const btnCopyGroupMsg = document.getElementById('btnCopyGroupMsg');
        if (quickGroupInput && quickGroupPreview) {
          const baseGroupUrl = @json(route('invitation.show', $invitation->slug));
          const groupEventLabel = @json($invitation->displayName());
          const groupRawTpl = @json($invitation->wa_message_template ?: \App\Models\Invitation::defaultWaTemplate($invitation->event_type ?: 'wedding'));
          function syncQuickGroup() {
            const gName = quickGroupInput.value.trim() || 'Keluarga Besar & Rekan-rekan';
            const link = baseGroupUrl + '?p=' + encodeURIComponent('Yth.') + '&n=' + encodeURIComponent(gName) + '&partner=0';
            const msg = groupRawTpl
              .replaceAll('{sapaan}', 'Bapak/Ibu/Rekan-rekan')
              .replaceAll('{nama}', gName)
              .replaceAll('{mempelai}', groupEventLabel)
              .replaceAll('{acara}', groupEventLabel)
              .replaceAll('{link}', link);
            quickGroupPreview.value = msg;
            if (btnOpenGroupWa) btnOpenGroupWa.href = 'https://wa.me/?text=' + encodeURIComponent(msg);
          }
          quickGroupInput.addEventListener('input', syncQuickGroup);
          quickGroupPreview.addEventListener('input', () => {
            if (btnOpenGroupWa) btnOpenGroupWa.href = 'https://wa.me/?text=' + encodeURIComponent(quickGroupPreview.value);
          });
          btnCopyGroupMsg?.addEventListener('click', () => copyToClipboard(quickGroupPreview.value, 'Teks undangan grup tersalin!'));
          syncQuickGroup();
        }

        const checks = Array.from(document.querySelectorAll('.guest-bulk-check'));
        const checkAll = document.getElementById('checkAllGuests');
        const infoEl = document.getElementById('bulkSelectedInfo');
        const btnOpen = document.getElementById('btnOpenBulkWa');
        const btnCount = document.getElementById('bulkBtnCount');
        const btnClear = document.getElementById('btnClearSelect');
        const btnMark = document.getElementById('btnBulkMarkSent');

        let queue = [];
        let queueIdx = 0;
        let sentInSession = 0;
        let autoTimer = null;
        let waPopupWin = null;
        let didMutate = false;

        function getSelectedGuests() {
          return checks.filter((c) => c.checked).map((c) => ({
            id: Number(c.dataset.id),
            name: c.dataset.name || 'Tamu',
            phone: c.dataset.phone || '',
            sent: c.dataset.sent === '1',
            waUrl: c.dataset.waUrl || '',
            waText: c.dataset.waText || '',
          }));
        }

        function syncSelectionUI() {
          const sel = getSelectedGuests();
          const count = sel.length;
          if (infoEl) infoEl.textContent = count + ' tamu dipilih';
          if (btnCount) btnCount.textContent = String(count);
          if (btnOpen) btnOpen.disabled = count === 0;
          if (btnClear) btnClear.classList.toggle('d-none', count === 0);
          if (btnMark) btnMark.classList.toggle('d-none', count === 0);
          if (checkAll) checkAll.checked = count > 0 && count === checks.length;
        }

        checks.forEach((c) => c.addEventListener('change', syncSelectionUI));
        checkAll?.addEventListener('change', () => {
          checks.forEach((c) => { c.checked = checkAll.checked; });
          syncSelectionUI();
        });

        document.getElementById('btnSelectUnsent')?.addEventListener('click', () => {
          let matched = 0;
          checks.forEach((c) => {
            const pick = c.dataset.sent === '0' && c.dataset.phone !== '';
            c.checked = pick;
            if (pick) matched++;
          });
          if (matched === 0) {
            checks.forEach((c) => { c.checked = c.dataset.sent === '0'; });
          }
          syncSelectionUI();
        });

        document.getElementById('btnSelectAll')?.addEventListener('click', () => {
          checks.forEach((c) => { c.checked = true; });
          syncSelectionUI();
        });

        btnClear?.addEventListener('click', () => {
          checks.forEach((c) => { c.checked = false; });
          syncSelectionUI();
        });

        async function markGuestsSent(ids) {
          if (!ids.length) return;
          try {
            const res = await fetch(bulkMarkUrl, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
              },
              body: JSON.stringify({ guest_ids: ids }),
            });
            if (res.ok) {
              didMutate = true;
              ids.forEach((id) => {
                const cb = checks.find((c) => Number(c.dataset.id) === Number(id));
                if (cb) cb.dataset.sent = '1';
                const row = document.querySelector('[data-guest-row="' + id + '"]');
                const badge = row?.querySelector('button.badge');
                if (badge) {
                  badge.classList.remove('text-bg-warning');
                  badge.classList.add('text-bg-success');
                  badge.textContent = '✓ Sudah Dikirim';
                }
              });
            }
          } catch (e) { /* noop */ }
        }

        btnMark?.addEventListener('click', async () => {
          const ids = getSelectedGuests().map((g) => g.id);
          if (!ids.length) return;
          btnMark.disabled = true;
          await markGuestsSent(ids);
          btnMark.disabled = false;
          dashToast(ids.length + ' tamu ditandai sudah dikirim!');
        });

        function buildTargetWaUrl(guest) {
          const mode = document.getElementById('queueTargetApp')?.value || 'web';
          const isGroup = guest.phone && guest.phone.toLowerCase().endsWith('@g.us');
          if (mode === 'web' && guest.phone && !isGroup) {
            return 'https://web.whatsapp.com/send?phone=' + encodeURIComponent(guest.phone) + '&text=' + encodeURIComponent(guest.waText);
          }
          return guest.waUrl;
        }

        function stopAuto() {
          if (autoTimer) {
            clearTimeout(autoTimer);
            autoTimer = null;
          }
          document.getElementById('btnQueueAuto')?.classList.remove('d-none');
          document.getElementById('btnQueueStop')?.classList.add('d-none');
        }

        function renderChecklist() {
          const box = document.getElementById('queueChecklist');
          if (!box) return;
          box.innerHTML = '';
          queue.forEach((g, idx) => {
            const row = document.createElement('div');
            row.className = 'd-flex align-items-center justify-content-between py-1 px-2 rounded-2 ' + (idx === queueIdx ? 'bg-success-subtle fw-semibold' : '');
            const left = document.createElement('span');
            const prefix = g._done ? '✓ ' : (idx === queueIdx ? '→ ' : '');
            left.textContent = prefix + '#' + (idx + 1) + ' ' + g.name + (g.phone ? ' (' + g.phone + ')' : '');
            const link = document.createElement('a');
            link.href = buildTargetWaUrl(g);
            link.target = '_blank';
            link.rel = 'noopener';
            link.className = 'badge rounded-pill text-decoration-none ' + (g._done ? 'text-bg-success' : 'text-bg-light border text-dark');
            link.textContent = g._done ? 'Terkirim' : 'Buka WA';
            link.addEventListener('click', () => {
              g._done = true;
              markGuestsSent([g.id]);
              setTimeout(renderChecklist, 150);
            });
            row.append(left, link);
            box.appendChild(row);
          });
        }

        function renderQueueStep() {
          const total = queue.length;
          const pct = total > 0 ? Math.round((queueIdx / total) * 100) : 0;
          document.getElementById('queueProgressText').textContent = Math.min(queueIdx, total) + ' / ' + total;
          document.getElementById('queueProgressBar').style.width = pct + '%';

          const sendBtn = document.getElementById('btnQueueSendNext');
          const sendLabel = document.getElementById('btnQueueSendLabel');
          const skipBtn = document.getElementById('btnQueueSkip');
          const autoBtn = document.getElementById('btnQueueAuto');

          if (queueIdx >= total) {
            stopAuto();
            document.getElementById('queueStatusLabel').textContent = 'Antrean selesai! (' + sentInSession + ' dibuka & ditandai terkirim)';
            document.getElementById('queueStepBadge').textContent = '✓ SELESAI';
            document.getElementById('queueGuestName').textContent = 'Semua tamu terpilih telah diproses.';
            document.getElementById('queueGuestPhone').textContent = '';
            document.getElementById('queueMsgPreview').textContent = 'Anda dapat menutup jendela ini.';
            if (sendBtn) {
              sendBtn.classList.add('disabled');
              sendBtn.setAttribute('href', '#');
            }
            if (sendLabel) sendLabel.textContent = 'Selesai';
            if (skipBtn) skipBtn.disabled = true;
            if (autoBtn) autoBtn.disabled = true;
            renderChecklist();
            return;
          }

          const g = queue[queueIdx];
          document.getElementById('queueStatusLabel').textContent = 'Antrean aktif · Siap buka chat tamu #' + (queueIdx + 1) + ' dari ' + total;
          document.getElementById('queueStepBadge').textContent = '#' + (queueIdx + 1) + ' dari ' + total;
          document.getElementById('queueGuestName').textContent = g.name;
          document.getElementById('queueGuestPhone').textContent = g.phone ? (g.phone.endsWith('@g.us') ? g.phone : '+' + g.phone) : 'Tanpa nomor (pilih kontak/grup di WA)';
          document.getElementById('queueMsgPreview').textContent = g.waText;
          if (sendBtn) {
            sendBtn.classList.remove('disabled');
            sendBtn.setAttribute('href', buildTargetWaUrl(g));
          }
          if (sendLabel) sendLabel.textContent = 'Buka Chat #' + (queueIdx + 1) + ' & Lanjut →';
          if (skipBtn) skipBtn.disabled = false;
          if (autoBtn) autoBtn.disabled = false;
          renderChecklist();
        }

        function advanceCurrentGuest() {
          if (queueIdx >= queue.length) return;
          const g = queue[queueIdx];
          g._done = true;
          markGuestsSent([g.id]);
          sentInSession++;
          queueIdx++;
          renderQueueStep();
        }

        function runAutoStep() {
          if (queueIdx >= queue.length) {
            stopAuto();
            return;
          }
          const g = queue[queueIdx];
          const targetUrl = buildTargetWaUrl(g);
          const win = window.open(targetUrl, '_blank');
          if (!win) {
            document.getElementById('popupBlockedAlert')?.classList.remove('d-none');
            stopAuto();
            return;
          }
          document.getElementById('popupBlockedAlert')?.classList.add('d-none');
          advanceCurrentGuest();

          if (queueIdx < queue.length) {
            const delaySec = Math.max(4, Number(document.getElementById('queueDelaySec')?.value || 6));
            document.getElementById('queueStatusLabel').textContent = 'Auto-Timer aktif · Membuka tamu #' + (queueIdx + 1) + ' dalam ' + delaySec + ' detik...';
            autoTimer = setTimeout(runAutoStep, delaySec * 1000);
          } else {
            stopAuto();
          }
        }

        const modalEl = document.getElementById('bulkWaModal');
        const modalInst = modalEl ? new bootstrap.Modal(modalEl) : null;

        document.getElementById('queueTargetApp')?.addEventListener('change', renderQueueStep);

        btnOpen?.addEventListener('click', () => {
          const sel = getSelectedGuests().map((item) => ({ ...item, _done: false }));
          if (!sel.length) return;
          stopAuto();
          queue = sel;
          queueIdx = 0;
          sentInSession = 0;
          const withPhone = sel.filter((g) => g.phone !== '').length;
          document.getElementById('modalTotalSelected').textContent = String(sel.length);
          document.getElementById('modalPhoneSummary').textContent = withPhone + ' punya nomor WA · ' + (sel.length - withPhone) + ' tanpa nomor (tetap bisa pilih kontak/grup manual di WA).';
          document.getElementById('popupBlockedAlert')?.classList.add('d-none');
          document.getElementById('apiBlastResult')?.classList.add('d-none');
          renderQueueStep();
          modalInst?.show();
        });

        // Native <a target="_blank" rel="noopener"> click opens WA reliably without COOP blocking,
        // then advances queue immediately to the next guest!
        document.getElementById('btnQueueSendNext')?.addEventListener('click', (e) => {
          if (queueIdx >= queue.length) {
            e.preventDefault();
            return;
          }
          stopAuto();
          const btn = document.getElementById('btnQueueSendNext');
          btn.setAttribute('href', buildTargetWaUrl(queue[queueIdx]));
          // Advance on next tick so browser opens current href first before updating href to next guest
          setTimeout(advanceCurrentGuest, 80);
        });

        document.getElementById('btnQueueSkip')?.addEventListener('click', () => {
          if (queueIdx < queue.length) {
            queueIdx++;
            renderQueueStep();
          }
        });

        document.getElementById('btnQueueAuto')?.addEventListener('click', () => {
          document.getElementById('btnQueueAuto')?.classList.add('d-none');
          document.getElementById('btnQueueStop')?.classList.remove('d-none');
          runAutoStep();
        });

        document.getElementById('btnQueueStop')?.addEventListener('click', stopAuto);

        modalEl?.addEventListener('keydown', (e) => {
          if (e.key === 'Enter' && document.getElementById('paneWaQueue')?.classList.contains('active')) {
            if (document.activeElement && ['INPUT', 'TEXTAREA', 'SELECT', 'A', 'BUTTON'].includes(document.activeElement.tagName)) return;
            e.preventDefault();
            document.getElementById('btnQueueSendNext')?.click();
          }
        });

        modalEl?.addEventListener('hidden.bs.modal', () => {
          stopAuto();
          if (didMutate) window.location.reload();
        });

        // Mode 2: API Gateway Toggle & Execute
        const apiProvider = document.getElementById('apiProvider');
        const apiWebhookWrap = document.getElementById('apiWebhookWrap');
        apiProvider?.addEventListener('change', () => {
          apiWebhookWrap?.classList.toggle('d-none', apiProvider.value !== 'webhook');
        });

        const btnRunApi = document.getElementById('btnRunApiBlast');
        btnRunApi?.addEventListener('click', async () => {
          const ids = queue.map((g) => g.id);
          if (!ids.length) return;

          const origHtml = btnRunApi.innerHTML;
          btnRunApi.disabled = true;
          btnRunApi.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Mengirim ke ' + ids.length + ' tamu...';

          const resultBox = document.getElementById('apiBlastResult');
          const summaryEl = document.getElementById('apiBlastSummary');
          const logEl = document.getElementById('apiBlastLog');

          try {
            const res = await fetch(bulkApiUrl, {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
              },
              body: JSON.stringify({
                guest_ids: ids,
                provider: apiProvider?.value || 'fonnte',
                api_token: document.getElementById('apiTokenInput')?.value || '',
                webhook_url: document.getElementById('apiWebhookUrl')?.value || '',
                delay_seconds: Number(document.getElementById('apiDelaySec')?.value || 4),
              }),
            });
            const data = await res.json();
            resultBox?.classList.remove('d-none');
            summaryEl.className = 'alert small py-2 mb-2 ' + (res.ok && data.ok ? 'alert-success' : 'alert-warning');
            summaryEl.textContent = data.message || 'Proses selesai.';

            logEl.innerHTML = '';
            (data.results || []).forEach((item) => {
              const row = document.createElement('div');
              row.className = 'd-flex justify-content-between align-items-center py-1 border-bottom';
              const left = document.createElement('span');
              left.textContent = item.name;
              const right = document.createElement('span');
              right.className = item.status === 'sent' ? 'text-success fw-semibold' : (item.status === 'failed' ? 'text-danger' : 'text-muted');
              right.textContent = item.reason || item.status;
              row.append(left, right);
              logEl.appendChild(row);
              if (item.status === 'sent') didMutate = true;
            });
          } catch (err) {
            resultBox?.classList.remove('d-none');
            summaryEl.className = 'alert alert-danger small py-2 mb-2';
            summaryEl.textContent = 'Terjadi kesalahan jaringan saat menghubungi server.';
          } finally {
            btnRunApi.disabled = false;
            btnRunApi.innerHTML = origHtml;
          }
        });
      })();
    </script>
    @endpush
  @endif
@endsection
