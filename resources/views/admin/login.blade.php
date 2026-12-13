<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Sign In — {{ $site->site_name }}</title>
    <link rel="icon" href="{{ $site->favicon_url }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/toonlanka.css') }}" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">
</head>
<body class="tl-admin-login">
    <main class="tl-admin-login-card">
        <div class="text-center mb-4">
            @if($site->logo_url)
                <img src="{{ $site->logo_url }}" alt="" class="tl-brand-logo mb-3" style="width:56px;height:56px;">
            @else
                <span class="tl-brand-mark mb-3" style="width:56px;height:56px;font-size:1.5rem;"><i class="bi bi-shield-lock"></i></span>
            @endif
            <h1 class="h4 fw-bold mb-1">{{ $site->site_name }} Admin</h1>
            <p class="text-muted small mb-0">Sign in to manage the site.</p>
        </div>

        @if(session('success'))
            <div class="alert alert-success small py-2">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}" novalidate>
            @csrf
            <div class="mb-3">
                <label for="username" class="form-label small fw-semibold">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-person"></i></span>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" class="form-control @error('username') is-invalid @enderror" autocomplete="username" required autofocus>
                </div>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label small fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-key"></i></span>
                    <input type="password" id="password" name="password" class="form-control @error('username') is-invalid @enderror" autocomplete="current-password" required>
                </div>
                @error('username')<div class="text-danger small mt-2"><i class="bi bi-exclamation-circle me-1"></i>{{ $message }}</div>@enderror
                @error('password')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
            </div>
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label small" for="remember">Keep me signed in</label>
            </div>
            <button type="submit" class="btn btn-tl w-100 rounded-pill py-2 fw-semibold"><i class="bi bi-box-arrow-in-right me-1"></i>Sign in</button>
        </form>
        <div class="text-center mt-4">
            <a href="{{ route('home') }}" class="small text-muted text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to {{ $site->site_name }}</a>
        </div>
    </main>
</body>
</html>
