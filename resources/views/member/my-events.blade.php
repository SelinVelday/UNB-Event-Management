{{-- resources/views/member/my-events.blade.php --}}
@extends('layouts.kaiadmin')
@section('page-title', 'Event Saya & Tiket QR')
@section('content')
<div class="row g-4">
    @forelse($registrations as $reg)
    <div class="col-md-6">
        <div class="card card-round p-3">
            <div class="d-flex justify-content-between">
                <h6 class="fw-bold">{{ $reg->event->title }}</h6>
                <span class="badge bg-{{ $reg->payment_status === 'verified' ? 'success' : ($reg->payment_status === 'rejected' ? 'danger' : 'warning text-dark') }}">
                    {{ strtoupper($reg->payment_status) }}
                </span>
            </div>
            <small class="text-muted">Kode: {{ $reg->registration_code }}</small>

            @if($reg->payment_status === 'rejected')
                <div class="alert alert-danger py-2 mt-2 small">Alasan Penolakan: {{ $reg->rejection_reason }}</div>
            @endif

            @if($reg->payment_status === 'verified')
                <div class="my-3 text-center">
                    <div id="qrcode-{{ $reg->id }}" class="d-inline-block"></div>
                </div>
            @elseif(in_array($reg->payment_status, ['pending', 'rejected']))
                <form action="{{ route('member.upload-proof', $reg) }}" method="POST" enctype="multipart/form-data" class="mt-3">
                    @csrf
                    <div class="input-group input-group-sm">
                        <input type="file" name="payment_proof" class="form-control" required>
                        <button class="btn btn-primary">Unggah Bukti</button>
                    </div>
                </form>
            @endif

            @if(in_array($reg->payment_status, ['pending', 'waitlist']))
                <form action="{{ route('member.cancel', $reg) }}" method="POST" class="mt-2">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger">Batalkan Pendaftaran</button>
                </form>
            @endif
        </div>
    </div>
    @empty
    <div class="col-12"><div class="alert alert-info">Anda belum mendaftar di event aktif mana pun.</div></div>
    @endforelse
</div>
@endsection
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
@foreach($registrations as $reg)
    @if($reg->payment_status === 'verified')
        new QRCode(document.getElementById("qrcode-{{ $reg->id }}"), {
            text: "{{ $reg->registration_code }}",
            width: 150,
            height: 150
        });
    @endif
@endforeach
</script>
@endpush