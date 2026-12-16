{{-- resources/views/member/history.blade.php --}}
@extends('layouts.kaiadmin')
@section('page-title', 'Riwayat Event & Unduh Sertifikat')
@section('content')
<div class="card card-round p-3">
    <table class="table align-middle">
        <thead><tr><th>Event</th><th>Tanggal</th><th>Evaluasi</th><th>Sertifikat</th></tr></thead>
        <tbody>
            @forelse($historyEvents as $reg)
            <tr>
                <td>{{ $reg->event->title }}</td>
                <td>{{ $reg->event->event_date->format('d M Y') }}</td>
                <td>
                    @if($reg->feedback)
                        <span class="badge bg-success">Sudah Diisi ({{ $reg->feedback->rating }}/5)</span>
                    @else
                        <form action="{{ route('member.feedback', $reg) }}" method="POST" class="d-flex gap-1">
                            @csrf
                            <select name="rating" class="form-select form-select-sm" style="width:70px" required>
                                @for($i=5;$i>=1;$i--)<option value="{{ $i }}">{{ $i }}</option>@endfor
                            </select>
                            <input type="text" name="comments" class="form-control form-control-sm" placeholder="Komentar evaluasi..." required>
                            <button class="btn btn-sm btn-primary">Kirim</button>
                        </form>
                    @endif
                </td>
                <td>
                    @if($reg->feedback && $reg->certificate)
                        <a href="{{ route('member.certificate.download', $reg) }}" class="btn btn-sm btn-success">Unduh Sertifikat</a>
                    @elseif(!$reg->feedback)
                        <button class="btn btn-sm btn-secondary" disabled>Isi Evaluasi Dulu</button>
                    @else
                        <span class="text-muted small">Belum diterbitkan</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="4" class="text-center text-muted">Belum ada riwayat event selesai.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection