{{-- resources/views/committee/scanner.blade.php --}}
@extends('layouts.kaiadmin')
@section('page-title', 'Scanner Presensi QR - ' . $event->title)
@section('content')
<div class="row g-4">
    <div class="col-md-5">
        <div class="card card-round p-3">
            <div class="mb-2">
                <label class="form-label">Sesi Event</label>
                <select id="session_id" class="form-select">
                    @foreach($sessions as $s)<option value="{{ $s->id }}">{{ $s->session_title }}</option>@endforeach
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Mode Presensi</label>
                <select id="scan_type" class="form-select">
                    <option value="checkin">Check-In</option>
                    <option value="checkout">Check-Out</option>
                </select>
            </div>
            <div id="qr-reader" style="width:100%"></div>
            <div class="input-group mt-3">
                <input type="text" id="manual_code" class="form-control" placeholder="Input manual kode registrasi...">
                <button class="btn btn-primary" onclick="submitScan(document.getElementById('manual_code').value)">Submit</button>
            </div>
            <div id="scan-result" class="mt-3"></div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card card-round p-3">
            <h6 class="fw-bold">Daftar Kehadiran</h6>
            <table class="table table-sm">
                <thead><tr><th>Kode</th><th>Nama</th><th>Sesi</th><th>Check-In</th><th>Check-Out</th></tr></thead>
                <tbody>
                    @foreach($attendances as $a)
                    <tr><td>{{ $a->registration_code }}</td><td>{{ $a->participant_name }}</td><td>{{ $a->session_title }}</td><td>{{ $a->checked_in_at }}</td><td>{{ $a->checked_out_at ?? '-' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
const beepSuccess = new Audio('data:audio/wav;base64,UklGRl9vT19XQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YU');
let isProcessing = false;

function submitScan(code) {
    code = (code || '').trim();
    const box = document.getElementById('scan-result');

    if (!code) {
        box.innerHTML = `<div class="alert alert-warning">Masukkan atau pindai kode registrasi terlebih dahulu.</div>`;
        return;
    }

    if (isProcessing) return;
    isProcessing = true;
    box.innerHTML = `<div class="alert alert-info">Memproses presensi untuk <strong>${code}</strong>...</div>`;

    fetch("{{ route('committee.events.scan.process', $event) }}", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
        },
        body: JSON.stringify({
            registration_code: code,
            session_id: document.getElementById('session_id').value,
            scan_type: document.getElementById('scan_type').value
        })
    })
    .then(async (r) => {
        const data = await r.json().catch(() => ({
            success: false,
            message: `HTTP ${r.status}: Respons server bukan JSON.`
        }));
        return data;
    })
    .then(data => {
        box.innerHTML = `<div class="alert ${data.success ? 'alert-success' : 'alert-danger'}">${data.message}</div>`;
        if (data.success) {
            beepSuccess.play().catch(() => {});
            document.getElementById('manual_code').value = '';
            setTimeout(() => window.location.reload(), 1200);
        }
    })
    .catch(err => {
        box.innerHTML = `<div class="alert alert-danger">Koneksi gagal: ${err.message}</div>`;
    })
    .finally(() => {
        setTimeout(() => { isProcessing = false; }, 2500);
    });
}

const scanner = new Html5QrcodeScanner("qr-reader", { fps: 10, qrbox: 220 });
scanner.render((decodedText) => {
    document.getElementById('manual_code').value = decodedText;
    submitScan(decodedText);
});
</script>
@endpush