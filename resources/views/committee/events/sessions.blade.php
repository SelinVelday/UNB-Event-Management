@extends('layouts.kaiadmin')
@section('page-title', 'Kelola Multi-Sesi - ' . $event->title)

@section('content')
<div class="mb-3">
    <a href="{{ route('committee.events.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i>Kembali ke Daftar Event
    </a>
    <a href="{{ route('committee.events.scanner', $event) }}" class="btn btn-sm btn-info text-white ms-1">
        <i class="fa-solid fa-qrcode me-1"></i>Buka Scanner QR
    </a>
</div>

<div class="row g-4">
    {{-- Form Tambah Sesi --}}
    <div class="col-md-4">
        <div class="card card-round p-4">
            <h6 class="fw-bold mb-3">Tambah Sesi Baru</h6>
            <form action="{{ route('committee.events.sessions.store', $event) }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Judul Sesi</label>
                    <input type="text" name="session_title" value="{{ old('session_title') }}" class="form-control" placeholder="Misal: Hari 2 - Workshop Praktik" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Tanggal & Waktu Sesi</label>
                    <input type="datetime-local" name="session_date" value="{{ old('session_date') }}" class="form-control" required>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="requires_checkout" value="1" id="requires_checkout" @checked(old('requires_checkout'))>
                    <label class="form-check-label" for="requires_checkout">
                        Wajib Check-Out (Presensi Pulang)
                    </label>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fa-solid fa-plus me-1"></i>Simpan Sesi
                </button>
            </form>
        </div>
    </div>

    {{-- Tabel Daftar Sesi --}}
    <div class="col-md-8">
        <div class="card card-round p-4">
            <h6 class="fw-bold mb-3">Daftar Sesi Event ({{ $sessions->count() }})</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Judul Sesi</th>
                            <th>Jadwal</th>
                            <th>Check-Out</th>
                            <th>Hadir</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sessions as $index => $session)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td class="fw-semibold">{{ $session->session_title }}</td>
                                <td>{{ $session->session_date->format('d M Y H:i') }}</td>
                                <td>
                                    @if($session->requires_checkout)
                                        <span class="badge bg-warning text-dark">Wajib</span>
                                    @else
                                        <span class="badge bg-secondary">Opsional</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-info">{{ $session->attendances_count }} peserta</span>
                                </td>
                                <td>
                                    <form action="{{ route('committee.events.sessions.destroy', [$event, $session]) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus sesi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" @disabled($session->attendances_count > 0 || $sessions->count() <= 1)>
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">Belum ada sesi untuk event ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <small class="text-muted">* Tombol hapus dinonaktifkan jika sesi sudah memiliki data presensi atau merupakan satu-satunya sesi pada event.</small>
        </div>
    </div>
</div>
@endsection