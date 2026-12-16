{{-- resources/views/finance/index.blade.php --}}
@extends('layouts.kaiadmin')
@section('page-title', 'Tim Keuangan - Verifikasi & Rekonsiliasi')
@section('content')
<div class="card card-round p-3 mb-4">
    <h6 class="fw-bold mb-3">Antrean Verifikasi Pembayaran Pending</h6>
    <table class="table table-bordered align-middle">
        <thead><tr><th>Kode</th><th>Peserta</th><th>Event / Unit</th><th>Nominal</th><th>Bukti</th><th>Aksi</th></tr></thead>
        <tbody>
            @forelse($pending as $p)
            <tr>
                <td>{{ $p->registration_code }}</td>
                <td>{{ $p->participant_name }} ({{ $p->nim_nip }})</td>
                <td>{{ $p->event_title }}<br><small class="text-muted">{{ $p->unit_name }}</small></td>
                <td>Rp {{ number_format($p->price, 0, ',', '.') }}</td>
                <td>
                    @if($p->payment_proof)
                        <a href="{{ asset('storage/' . $p->payment_proof) }}" target="_blank" class="btn btn-sm btn-outline-info">Lihat Bukti</a>
                    @else
                        <span class="text-muted">Belum diunggah</span>
                    @endif
                </td>
                <td>
                    <form action="{{ route('finance.verify', $p->registration_id) }}" method="POST" class="d-inline">
                        @csrf
                        <input type="hidden" name="status" value="verified">
                        <button class="btn btn-sm btn-success">Setujui</button>
                    </form>
                    <form action="{{ route('finance.verify', $p->registration_id) }}" method="POST" class="d-inline-flex gap-1 mt-1">
                        @csrf
                        <input type="hidden" name="status" value="rejected">
                        <input type="text" name="rejection_reason" class="form-control form-control-sm" placeholder="Alasan penolakan..." required>
                        <button class="btn btn-sm btn-danger">Tolak</button>
                    </form>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-center text-muted">Tidak ada antrean pending.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="card card-round p-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Rekonsiliasi & Laporan Pendapatan Terverifikasi</h6>
        <div>
            <a href="{{ route('finance.export.csv', request()->query()) }}" class="btn btn-sm btn-success">Export CSV</a>
            <a href="{{ route('finance.export.pdf', request()->query()) }}" class="btn btn-sm btn-danger">Print PDF</a>
        </div>
    </div>
    <table class="table table-striped">
        <thead><tr><th>Event</th><th>Unit</th><th>Peserta Lunas</th><th>Total Pendapatan</th><th>Verifikator</th></tr></thead>
        <tbody>
            @foreach($revenue as $r)
            <tr>
                <td>{{ $r->event_title }}</td>
                <td>{{ $r->unit_name }}</td>
                <td>{{ $r->total_verified }}</td>
                <td>Rp {{ number_format($r->total_revenue, 0, ',', '.') }}</td>
                <td>{{ $r->verifiers ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection