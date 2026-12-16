{{-- resources/views/admin/transfer.blade.php --}}
@extends('layouts.kaiadmin')
@section('page-title', 'Transfer Kepemilikan Event')
@section('content')
<div class="card card-round p-4">
    <form action="{{ route('admin.transfer.submit') }}" method="POST" class="row g-3">
        @csrf
        <div class="col-md-6">
            <label class="form-label">Pilih Event</label>
            <select name="event_id" class="form-select" required>
                @foreach($events as $e)
                    <option value="{{ $e->id }}">{{ $e->title }} (Pemilik: {{ $e->creator->name ?? '-' }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Panitia Event Baru (Aktif)</label>
            <select name="new_panitia_id" class="form-select" required>
                @foreach($committees as $c)
                    <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->email }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-12"><button class="btn btn-primary">Transfer Kepemilikan</button></div>
    </form>
</div>
@endsection