<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'UNB Event') - Universitas Nusa Bangsa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f5f7fd;
            font-family: 'Public Sans', sans-serif;
            overflow-x: hidden;
        }
        .sidebar {
            width: 250px;
            min-height: 100vh;
            background: #1a2035;
            color: #fff;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1040;
            transition: transform 0.25s ease;
        }
        .sidebar a {
            color: #b9babf;
            text-decoration: none;
            display: block;
            padding: 12px 20px;
            border-radius: 6px;
            margin: 4px 10px;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #1572e8;
            color: #fff;
        }
        .main-panel {
            margin-left: 250px;
            padding: 24px;
            transition: margin-left 0.25s ease;
        }
        .card-round {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .06);
        }

        /* State saat sidebar ditutup */
        body.sidebar-collapsed .sidebar {
            transform: translateX(-250px);
        }
        body.sidebar-collapsed .main-panel {
            margin-left: 0;
        }

        /* Responsif untuk layar kecil */
        @media (max-width: 768px) {
            .main-panel {
                margin-left: 0;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
<div class="sidebar" id="appSidebar">
    <div class="p-3 border-bottom border-secondary">
        <h5 class="mb-0 fw-bold"><i class="fa-solid fa-graduation-cap me-2 text-primary"></i>UNB Event</h5>
        <small class="text-secondary">Universitas Nusa Bangsa</small>
    </div>
    <div class="mt-3">
        <a href="{{ route('events.catalog') }}" class="{{ request()->routeIs('events.catalog') ? 'active' : '' }}">
            <i class="fa-solid fa-calendar-days me-2"></i>Katalog Event
        </a>
        <a href="{{ route('certificate.verify') }}" class="{{ request()->routeIs('certificate.verify') ? 'active' : '' }}">
            <i class="fa-solid fa-certificate me-2"></i>Verifikasi Sertifikat
        </a>

        @auth
            @if(auth()->user()->role_id == 1)
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="fa-solid fa-chart-line me-2"></i>Dashboard Analitik
                </a>
                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-users-gear me-2"></i>Kelola Pengguna
                </a>
                <a href="{{ route('admin.transfer.form') }}" class="{{ request()->routeIs('admin.transfer.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-right-left me-2"></i>Transfer Event
                </a>
                <a href="{{ route('admin.audit-logs') }}" class="{{ request()->routeIs('admin.audit-logs') ? 'active' : '' }}">
                    <i class="fa-solid fa-shield-halved me-2"></i>Audit Log
                </a>
            @elseif(auth()->user()->role_id == 2)
                <a href="{{ route('finance.index') }}" class="{{ request()->routeIs('finance.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-money-check-dollar me-2"></i>Verifikasi &amp; Rekonsiliasi
                </a>
            @elseif(auth()->user()->role_id == 3)
                <a href="{{ route('committee.events.index') }}" class="{{ request()->routeIs('committee.events.index') ? 'active' : '' }}">
                    <i class="fa-solid fa-calendar-check me-2"></i>Event Unit Saya
                </a>
                <a href="{{ route('committee.events.create') }}" class="{{ request()->routeIs('committee.events.create') ? 'active' : '' }}">
                    <i class="fa-solid fa-plus-circle me-2"></i>Buat Event Baru
                </a>
            @elseif(auth()->user()->role_id == 4)
                <a href="{{ route('member.my-events') }}" class="{{ request()->routeIs('member.my-events') ? 'active' : '' }}">
                    <i class="fa-solid fa-ticket me-2"></i>Event Saya (QR)
                </a>
                <a href="{{ route('member.history') }}" class="{{ request()->routeIs('member.history') ? 'active' : '' }}">
                    <i class="fa-solid fa-clock-rotate-left me-2"></i>Riwayat &amp; Sertifikat
                </a>
            @endif
        @endauth
    </div>
</div>

<div class="main-panel">
    <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded shadow-sm">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleSidebar()" title="Buka / Tutup Sidebar">
                <i class="fa-solid fa-bars"></i>
            </button>
            <h5 class="mb-0 fw-bold">@yield('page-title', 'UNB Event')</h5>
        </div>
        <div>
            @auth
                <span class="me-3 text-muted"><i class="fa-solid fa-user-circle me-1"></i>{{ auth()->user()->name }} ({{ auth()->user()->role->name ?? '-' }})</span>
                <form action="{{ route('logout') }}" method="POST" class="d-inline">
                    @csrf
                    <button class="btn btn-sm btn-outline-danger">Logout</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-sm btn-primary">Login</a>
            @endauth
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
        </div>
    @endif

    @yield('content')
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleSidebar() {
        document.body.classList.toggle('sidebar-collapsed');
        const isCollapsed = document.body.classList.contains('sidebar-collapsed');
        localStorage.setItem('unb_sidebar_collapsed', isCollapsed ? '1' : '0');
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (localStorage.getItem('unb_sidebar_collapsed') === '1') {
            document.body.classList.add('sidebar-collapsed');
        }
    });
</script>
@stack('scripts')
</body>
</html>