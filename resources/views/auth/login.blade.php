<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login - UNB Event | Universitas Nusa Bangsa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1a2035 0%, #1572e8 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Public Sans', system-ui, -apple-system, sans-serif;
            padding: 20px;
        }
        .login-card {
            width: 100%;
            max-width: 430px;
            border: none;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.25);
            overflow: hidden;
        }
        .login-header {
            background-color: #1a2035;
            color: #ffffff;
            padding: 28px 24px;
            text-align: center;
        }
        .login-body {
            background-color: #ffffff;
            padding: 32px 28px;
        }
        .btn-primary {
            background-color: #1572e8;
            border-color: #1572e8;
            padding: 10px;
            font-weight: 600;
        }
        .btn-primary:hover {
            background-color: #1260c4;
            border-color: #1260c4;
        }
    </style>
</head>
<body>

<div class="card login-card">
    <div class="login-header">
        <div class="mb-2">
            <i class="fa-solid fa-graduation-cap fa-2x text-primary"></i>
        </div>
        <h4 class="fw-bold mb-1">UNB Event</h4>
        <small class="text-white-50">Sistem Informasi Manajemen Event Kampus<br>Universitas Nusa Bangsa</small>
    </div>

    <div class="login-body">
        @if (session('status'))
            <div class="alert alert-success small">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger small">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="mb-3">
                <label for="email" class="form-label fw-semibold small">Email Kampus</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fa-regular fa-envelope text-muted"></i></span>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="form-control @error('email') is-invalid @enderror"
                        placeholder="nama@unb.ac.id"
                        required
                        autofocus
                        autocomplete="username"
                    >
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label fw-semibold small">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fa-solid fa-lock text-muted"></i></span>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Masukkan password"
                        required
                        autocomplete="current-password"
                    >
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember_me">
                    <label class="form-check-label small text-muted" for="remember_me">Ingat saya</label>
                </div>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="small text-decoration-none">Lupa password?</a>
                @endif
            </div>

            <button type="submit" class="btn btn-primary w-100 mb-3">
                <i class="fa-solid fa-right-to-bracket me-1"></i> Masuk
            </button>

            <div class="text-center small text-muted">
                @if (Route::has('register'))
                    Belum punya akun? <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">Daftar Member</a>
                    <span class="mx-1">•</span>
                @endif
                <a href="{{ route('events.catalog') }}" class="text-decoration-none">Kembali ke Katalog</a>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>