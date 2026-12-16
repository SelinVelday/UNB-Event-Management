{{-- resources/views/admin/audit-logs.blade.php --}}
@extends('layouts.kaiadmin')
@section('page-title', 'Audit Log Aktivitas Sensitif')
@section('content')
<div class="card card-round p-3">
    <table class="table table-sm">
        <thead><tr><th>Waktu</th><th>Aktor</th><th>Aksi</th><th>Tabel / ID</th><th>Perubahan</th></tr></thead>
        <tbody>
            @foreach($logs as $log)
            <tr>
                <td>{{ $log->created_at }}</td>
                <td>{{ $log->user->name ?? 'System' }}</td>
                <td><span class="badge bg-dark">{{ $log->action }}</span></td>
                <td>{{ $log->table_name }} #{{ $log->record_id }}</td>
                <td><small>Old: {{ json_encode($log->old_values) }}<br>New: {{ json_encode($log->new_values) }}</small></td>
            </tr>
            @endforeach
        </tbody>
    </table>
    {{ $logs->links() }}
</div>
@endsection