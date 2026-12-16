{{-- resources/views/committee/events/index.blade.php --}}
@extends('layouts.kaiadmin')
@section('page-title', 'Event Unit Saya')
@section('content')
<div class="card card-round p-3">
    <table class="table align-middle">
        <thead><tr><th>Judul</th><th>Tanggal</th><th>Status</th><th>Pendaftar</th><th>Aksi</th></tr></thead>
        <tbody>
            @foreach($events as $e)
            <tr>
                <td>{{ $e->title }}</td>
                <td>{{ $e->event_date->format('d M Y H:i') }}</td>
                <td><span class="badge bg-primary">{{ strtoupper($e->status) }}</span></td>
                <td>{{ $e->registrations_count }} / {{ $e->max_participants }}</td>
                <td class="d-flex gap-1 flex-wrap">
                    <a href="{{ route('committee.events.edit', $e) }}" class="btn btn-sm btn-warning">Edit</a>
                    <a href="{{ route('committee.events.scanner', $e) }}" class="btn btn-sm btn-info text-white">Scan QR</a>
                    <a href="{{ route('committee.events.sessions.index', $e) }}" class="btn btn-sm btn-secondary">Kelola Sesi</a>
                    @if($e->status === 'finished')
                        <form action="{{ route('committee.events.certificates.generate', $e) }}" method="POST">@csrf
                            <button class="btn btn-sm btn-success">Generate Sertifikat</button>
                        </form>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection