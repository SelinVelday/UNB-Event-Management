{{-- resources/views/admin/dashboard.blade.php --}}
@extends('layouts.kaiadmin')
@section('page-title', 'Dashboard Analitik Administrator')
@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card card-round p-3"><h6>Peserta Terverifikasi</h6><h3>{{ $totalVerified }}</h3></div></div>
    <div class="col-md-4"><div class="card card-round p-3"><h6>Total Kehadiran</h6><h3>{{ $totalAttended }}</h3></div></div>
    <div class="col-md-4"><div class="card card-round p-3"><h6>Rasio Kehadiran</h6><h3>{{ $attendanceRatio }}%</h3></div></div>
</div>
<div class="card card-round p-4">
    <h6 class="fw-bold mb-3">Tren Peserta per Unit / Fakultas</h6>
    <canvas id="unitChart" height="100"></canvas>
</div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('unitChart'), {
    type: 'bar',
    data: {
        labels: @json($unitStats->pluck('code')),
        datasets: [{ label: 'Peserta Lunas', data: @json($unitStats->pluck('total_participants')), backgroundColor: '#1572e8' }]
    }
});
</script>
@endpush