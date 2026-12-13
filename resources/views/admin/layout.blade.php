<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') — {{ $site->site_name }} Admin</title>
    <link rel="icon" href="{{ $site->favicon_url }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+Sinhala:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/toonlanka.css') }}" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">
</head>
<body class="tl-admin">
@php
    $nav = [
        ['admin.dashboard', 'bi-speedometer2', 'Dashboard'],
        ['admin.users.index', 'bi-people', 'Users & Authors'],
        ['admin.stories.index', 'bi-journal-richtext', 'Stories'],
        ['admin.genres.index', 'bi-tags', 'Genres'],
        ['admin.comments.index', 'bi-chat-left-text', 'Comments'],
        ['admin.settings', 'bi-gear', 'Site Settings'],
    ];
    $admin = Auth::guard('admin')->user();
@endphp

<aside class="tl-admin-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarLabel">
    <div class="tl-admin-brand">
        <a href="{{ route('admin.dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none text-white min-w-0" id="adminSidebarLabel">
            @if($site->logo_url)
                <img src="{{ $site->logo_url }}" alt="" class="tl-brand-logo">
            @else
                <span class="tl-brand-mark"><i class="bi bi-book-half"></i></span>
            @endif
            <span class="min-w-0">
                <span class="d-block fw-bold text-truncate">{{ $site->site_name }}</span>
                <span class="d-block tl-admin-sub">Admin Panel</span>
            </span>
        </a>
        <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Close menu"></button>
    </div>
    <nav class="tl-admin-nav">
        @foreach($nav as [$route, $icon, $label])
            <a href="{{ route($route) }}" class="{{ request()->routeIs(substr_count($route, '.') >= 2 ? Str::beforeLast($route, '.').'.*' : $route.'*') ? 'active' : '' }}">
                <i class="bi {{ $icon }}"></i><span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>
    <div class="tl-admin-sidebar-foot">
        <a href="{{ route('home') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i><span>View public site</span></a>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit"><i class="bi bi-box-arrow-right"></i><span>Sign out</span></button>
        </form>
    </div>
</aside>

<div class="tl-admin-main">
    <header class="tl-admin-topbar">
        <button class="btn btn-light border d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Open menu">
            <i class="bi bi-list"></i>
        </button>
        <div class="min-w-0 flex-grow-1">
            <h1 class="h5 fw-bold mb-0 text-truncate">@yield('title', 'Dashboard')</h1>
            @hasSection('subtitle')<div class="small text-muted text-truncate">@yield('subtitle')</div>@endif
        </div>
        @if($site->maintenance)
            <a href="{{ route('admin.settings') }}#maintenance" class="badge text-bg-warning rounded-pill text-decoration-none d-none d-sm-inline-flex align-items-center gap-1"><i class="bi bi-cone-striped"></i>Maintenance on</a>
        @endif
        <div class="tl-admin-user">
            <span class="tl-avatar tl-avatar-sm">{{ $admin->initial }}</span>
            <span class="d-none d-md-inline small fw-semibold">{{ $admin->username }}</span>
        </div>
    </header>

    <main class="tl-admin-content">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if($errors->any() && ! $errors->hasBag('password'))
            <div class="alert alert-danger border-0 shadow-sm rounded-3" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script>
    // Confirm destructive admin actions: <form data-confirm="Delete this?">
    document.addEventListener('submit', (e) => {
        const msg = e.target.dataset.confirm;
        if (msg && !window.confirm(msg)) e.preventDefault();
    });
</script>
@stack('scripts')
</body>
</html>
