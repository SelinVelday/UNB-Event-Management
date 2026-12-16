{{-- resources/views/committee/events/form.blade.php --}}
@extends('layouts.kaiadmin')
@section('page-title', isset($event) ? 'Edit Event' : 'Buat Event Baru')
@section('content')
<div class="card card-round p-4">
    <form action="{{ isset($event) ? route('committee.events.update', $event) : route('committee.events.store') }}" method="POST" enctype="multipart/form-data" class="row g-3">
        @csrf
        @if(isset($event)) @method('PUT') @endif
        <div class="col-md-6"><label class="form-label">Judul Event</label><input type="text" name="title" value="{{ old('title', $event->title ?? '') }}" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Pembicara</label><input type="text" name="speaker" value="{{ old('speaker', $event->speaker ?? '') }}" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label">Tanggal & Jam</label><input type="datetime-local" name="event_date" value="{{ old('event_date', isset($event) ? $event->event_date->format('Y-m-d\TH:i') : '') }}" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label">Lokasi</label><input type="text" name="location" value="{{ old('location', $event->location ?? '') }}" class="form-control" required></div>
        @if(!isset($event))
        <div class="col-md-4">
            <label class="form-label">Unit Penyelenggara</label>
            <select name="unit_id" class="form-select" required>
                @foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
            </select>
        </div>
        @else
        <div class="col-md-4">
            <label class="form-label">Status Event</label>
            <select name="status" class="form-select">
                @foreach(['open','closed','finished'] as $st)<option value="{{ $st }}" @selected($event->status === $st)>{{ strtoupper($st) }}</option>@endforeach
            </select>
        </div>
        @endif
        <div class="col-md-4"><label class="form-label">Harga Tiket (0 = Gratis)</label><input type="number" name="price" value="{{ old('price', $event->price ?? 0) }}" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label">Kuota Maksimal</label><input type="number" name="max_participants" value="{{ old('max_participants', $event->max_participants ?? 50) }}" class="form-control" required></div>
        <div class="col-md-4"><label class="form-label">Template Sertifikat (PNG/JPG)</label><input type="file" name="certificate_template" class="form-control"></div>
        <div class="col-12"><label class="form-label">Deskripsi</label><textarea name="description" rows="3" class="form-control" required>{{ old('description', $event->description ?? '') }}</textarea></div>
        <div class="col-12"><button class="btn btn-primary">Simpan Event</button></div>
    </form>
</div>
@endsection