@extends('layouts.dashboard')

@section('title', 'RSVP & Ucapan Doa')
@section('heading', 'Rekap RSVP & Ucapan Doa Tamu')

@section('content')
  @if (empty($rsvpEnabled))
    @include('dashboard.partials.feature-locked', [
      'invitation' => $invitation,
      'title' => 'Fitur RSVP & Buku Tamu Tidak Aktif',
      'description' => "Paket {$invitation->packageName()} tidak mengaktifkan fitur RSVP Konfirmasi Kehadiran & Ucapan Doa. Section RSVP juga otomatis disembunyikan di halaman undangan publik.",
    ])
  @else
    <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="dash-card p-3">
        <div class="small text-muted">Konfirmasi Hadir</div>
        <div class="fs-3 fw-bold text-success">{{ $hadirCount }} <span class="fs-6 fw-normal text-muted">({{ $hadirPax }} orang)</span></div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="dash-card p-3">
        <div class="small text-muted">Tidak Hadir</div>
        <div class="fs-3 fw-bold text-secondary">{{ $tidakHadirCount }}</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="dash-card p-3">
        <div class="small text-muted">Masih Ragu</div>
        <div class="fs-3 fw-bold text-warning">{{ $raguCount }}</div>
      </div>
    </div>
  </div>

  <div class="dash-card p-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
      <h2 class="h6 fw-semibold mb-0">Daftar Konfirmasi &amp; Buku Tamu</h2>
      <div class="d-flex gap-1">
        <a href="{{ route('dashboard.rsvps') }}" class="btn btn-sm rounded-pill {{ $filter === '' ? 'btn-clay' : 'btn-outline-secondary' }}">Semua</a>
        <a href="{{ route('dashboard.rsvps', ['attendance' => 'hadir']) }}" class="btn btn-sm rounded-pill {{ $filter === 'hadir' ? 'btn-clay' : 'btn-outline-secondary' }}">Hadir</a>
        <a href="{{ route('dashboard.rsvps', ['attendance' => 'tidak_hadir']) }}" class="btn btn-sm rounded-pill {{ $filter === 'tidak_hadir' ? 'btn-clay' : 'btn-outline-secondary' }}">Tidak Hadir</a>
        <a href="{{ route('dashboard.rsvps', ['attendance' => 'ragu']) }}" class="btn btn-sm rounded-pill {{ $filter === 'ragu' ? 'btn-clay' : 'btn-outline-secondary' }}">Ragu</a>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table align-middle mb-0 small">
        <thead class="table-light">
          <tr>
            <th>Nama Tamu</th>
            <th>Kehadiran</th>
            <th>Jumlah</th>
            <th>Ucapan &amp; Doa</th>
            <th>Waktu</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($rsvps as $rsvp)
            <tr>
              <td class="fw-semibold">{{ $rsvp->guest_name }}</td>
              <td>
                <span class="badge rounded-pill {{ $rsvp->attendance === 'hadir' ? 'text-bg-success' : ($rsvp->attendance === 'ragu' ? 'text-bg-warning' : 'text-bg-secondary') }}">
                  {{ $rsvp->attendance === 'hadir' ? 'Hadir' : ($rsvp->attendance === 'ragu' ? 'Ragu' : 'Tidak Hadir') }}
                </span>
              </td>
              <td>{{ $rsvp->guest_count }} org</td>
              <td style="max-width:340px">{{ $rsvp->message ?: '-' }}</td>
              <td class="text-muted text-nowrap">{{ $rsvp->created_at->format('d M Y H:i') }}</td>
              <td class="text-end">
                <form method="POST" action="{{ route('dashboard.rsvps.destroy', $rsvp) }}" onsubmit="return confirm('Hapus ucapan ini?')">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center py-4 text-muted">Belum ada konfirmasi RSVP yang masuk.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  @include('dashboard.partials.section-bg-manager', [
    'section' => 'rsvp',
    'invitation' => $invitation,
    'returnTab' => 'rsvp',
  ])
  @endif
@endsection
