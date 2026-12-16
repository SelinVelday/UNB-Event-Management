{{-- resources/views/admin/users/index.blade.php --}}
@extends('layouts.kaiadmin')
@section('page-title', 'Kelola Pengguna & Governance')
@section('content')
<form class="row g-2 mb-3" method="GET">
    <div class="col-md-3"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Nama / Email / NIM / NIP"></div>
    <div class="col-md-2">
        <select name="role_id" class="form-select">
            <option value="">Semua Role</option>
            <option value="none" @selected(request('role_id') === 'none')>Tanpa Peran</option>
            @foreach($roles as $r)<option value="{{ $r->id }}" @selected(request('role_id') == $r->id)>{{ $r->name }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="unit_id" class="form-select">
            <option value="">Semua Unit</option>
            @foreach($units as $u)<option value="{{ $u->id }}" @selected(request('unit_id') == $u->id)>{{ $u->code }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-2"><input type="text" name="fakultas" value="{{ request('fakultas') }}" class="form-control" placeholder="Fakultas"></div>
    <div class="col-md-2"><input type="text" name="prodi" value="{{ request('prodi') }}" class="form-control" placeholder="Prodi"></div>
    <div class="col-md-1"><button class="btn btn-primary w-100">Cari</button></div>
</form>

<div class="card card-round p-3">
    <table class="table table-hover align-middle">
        <thead><tr><th>Nama</th><th>NIM/NIP</th><th>Role</th><th>Unit</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
            @foreach($users as $u)
            <tr>
                <td>{{ $u->name }}<br><small class="text-muted">{{ $u->email }}</small></td>
                <td>{{ $u->nim_nip }}</td>
                <td><span class="badge bg-secondary">{{ $u->role->name ?? 'Tanpa Peran' }}</span></td>
                <td>{{ $u->unit->code ?? '-' }}</td>
                <td><span class="badge {{ $u->is_active ? 'bg-success' : 'bg-danger' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="d-flex gap-1">
                    <form action="{{ route('admin.users.toggle', $u) }}" method="POST">@csrf
                        <button class="btn btn-sm btn-warning">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </form>
                    <form action="{{ route('admin.users.revoke', $u) }}" method="POST" onsubmit="return confirm('Cabut peran user ini?')">@csrf
                        <button class="btn btn-sm btn-danger">Hapus Peran</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    {{ $users->links() }}
</div>
@endsection