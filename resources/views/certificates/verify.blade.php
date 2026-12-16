{{-- resources/views/certificates/verify.blade.php --}}
@extends('layouts.kaiadmin')
@section('page-title', 'Verifikasi Keaslian Sertifikat Digital UNB')
@section('content')
<div class="card card-round p-4">
    <form method="GET" action="{{ route('certificate.verify') }}" class="input-group mb-4">
        <input type="text" name="certificate_number" value="{{ $number }}" class="form-control" placeholder="Masukkan Nomor Sertifikat (misal: UNB-CERT-...)" required>
        <button class="btn btn-primary">Cek Keaslian</button>
    </form>

    @if($number)
        @if($certificate)
            <div class="alert alert-success">
                <h5 class="fw-bold"><i class="fa-solid fa-circle-check me-2"></i>Sertifikat Valid & Terdaftar</h5>
                <hr>
                <p class="mb-1"><strong>Nomor Sertifikat:</strong> {{ $certificate->certificate_number }}</p>
                <p class="mb-1"><strong>Nama Peserta:</strong> {{ $certificate->participant_name }} ({{ $certificate->nim_nip }})</p>
                <p class="mb-1"><strong>Nama Event:</strong> {{ $certificate->event_title }}</p>
                <p class="mb-1"><strong>Penyelenggara:</strong> {{ $certificate->organizer_unit }}</p>
                <p class="mb-0"><strong>Tanggal Terbit:</strong> {{ $certificate->issued_at }}</p>
            </div>
        @else
            <div class="alert alert-danger">Sertifikat dengan nomor <strong>{{ $number }}</strong> tidak ditemukan dalam sistem Universitas Nusa Bangsa.</div>
        @endif
    @endif
</div>
@endsection