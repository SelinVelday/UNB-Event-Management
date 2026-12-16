@extends('layouts.kaiadmin')
@section('page-title', 'Katalog Event Aktif UNB')
@section('content')
<form class="row g-2 mb-4" method="GET">
    <div class="col-md-5"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari judul event..."></div>
    <div class="col-md-4">
        <select name="unit_id" class="form-select">
            <option value="">Semua Fakultas / Direktorat</option>
            @foreach($units as $u)
                <option value="{{ $u->id }}" @selected(request('unit_id') == $u->id)>{{ $u->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3"><button class="btn btn-primary w-100">Filter</button></div>
</form>

<div class="row g-4">
    @forelse($events as $event)
        <div class="col-md-4">
            <div class="card card-round h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="badge bg-info">{{ $event->unit_code ?? 'UNB' }}</span>
                        @if($event->remaining_quota > 0)
                            <span class="badge bg-success">Sisa Kuota: {{ $event->remaining_quota }}</span>
                        @else
                            <span class="badge bg-warning text-dark">Waiting List ({{ $event->waitlist_count }})</span>
                        @endif
                    </div>
                    <h5 class="fw-bold">{{ $event->title }}</h5>
                    <p class="text-muted small flex-grow-1">{{ Str::limit($event->description, 100) }}</p>
                    <div class="small mb-3">
                        <div><i class="fa-regular fa-calendar me-1"></i>{{ \Carbon\Carbon::parse($event->event_date)->format('d M Y H:i') }}</div>
                        <div><i class="fa-solid fa-location-dot me-1"></i>{{ $event->location }}</div>
                        <div class="fw-bold text-primary mt-1">{{ $event->price > 0 ? 'Rp ' . number_format($event->price, 0, ',', '.') : 'GRATIS' }}</div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('events.ics', $event->id) }}" class="btn btn-outline-secondary btn-sm">Add to Calendar (.ics)</a>
                        @auth
                            @if(auth()->user()->role_id == 4)
                                <form action="{{ route('member.register', $event->id) }}" method="POST" class="flex-grow-1">
                                    @csrf
                                    <button class="btn btn-primary btn-sm w-100">{{ $event->remaining_quota > 0 ? 'Daftar Sekarang' : 'Masuk Waiting List' }}</button>
                                </form>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="btn btn-primary btn-sm flex-grow-1">Login untuk Daftar</a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="alert alert-info">Belum ada event aktif saat ini.</div></div>
    @endforelse
</div>
@endsection