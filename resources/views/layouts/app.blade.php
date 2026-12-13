<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{!! str_replace('ToonLanka', e($site->site_name), trim($__env->yieldContent('title', 'ToonLanka — Read &amp; Write Stories'))) !!}</title>
    <meta name="description" content="{{ $site->tagline }}">
    {{-- Favicon: admin-uploaded favicon, else the uploaded logo, else the built-in ToonLanka mark --}}
    <link rel="icon" href="{{ $site->favicon_url }}" id="tl-favicon">
    <link rel="apple-touch-icon" href="{{ $site->favicon_url }}">
    <meta name="theme-color" content="#ff5a36">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:ital,wght@0,400;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+Sinhala:wght@400;500;600;700&family=Noto+Serif+Sinhala:wght@400;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/toonlanka.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <nav class="navbar navbar-expand-lg sticky-top tl-navbar py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold min-w-0" href="{{ route('home') }}">
                @include('partials.brand')
            </a>

            {{-- Bell stays visible next to the toggler on mobile --}}
            @auth
                <div class="ms-auto me-2 d-lg-none">@include('partials.notification-bell', ['bellId' => 'm'])</div>
            @endauth

            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse gap-3" id="mainNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link fw-semibold {{ request()->routeIs('home') ? 'text-tl' : '' }}" href="{{ route('home') }}">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold {{ request()->routeIs('stories.browse') ? 'text-tl' : '' }}" href="{{ route('stories.browse') }}">Browse</a>
                    </li>
                    @auth
                        @if(Auth::user()->is_author)
                        <li class="nav-item">
                            <a class="nav-link fw-semibold {{ request()->routeIs('writer.*') ? 'text-tl' : '' }}" href="{{ route('writer.dashboard') }}">
                                <i class="bi bi-feather me-1"></i>Writer Studio
                            </a>
                        </li>
                        @else
                        <li class="nav-item">
                            <a class="nav-link fw-semibold" href="{{ route('profile', ['join' => 1]) }}">
                                <i class="bi bi-feather me-1"></i>Become an Author
                            </a>
                        </li>
                        @endif
                    @endauth
                </ul>

                <form class="d-flex position-relative flex-grow-1 flex-lg-grow-0" style="min-width: 240px;" action="{{ route('stories.browse') }}" method="GET">
                    <i class="bi bi-search position-absolute top-50 translate-middle-y ms-3 text-muted"></i>
                    <input class="form-control tl-search-input form-control-sm py-2 pe-3" type="search" name="q" value="{{ request('q') }}" placeholder="Search stories or authors..." aria-label="Search">
                </form>

                <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                    @auth
                        @php($me = Auth::user())
                        <div class="d-none d-lg-block">@include('partials.notification-bell', ['bellId' => 'd'])</div>
                        @if($me->is_author)
                            <a href="{{ route('writer.stories.create') }}" class="btn btn-tl btn-sm rounded-pill px-3">
                                <i class="bi bi-plus-lg me-1"></i>New Story
                            </a>
                        @endif
                        <div class="dropdown">
                            <button class="btn btn-light btn-sm rounded-pill px-3 dropdown-toggle fw-semibold border tl-user-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <span data-tl-me="avatar">@if($me->avatar_url)<img src="{{ $me->avatar_url }}" alt="" class="tl-nav-avatar" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='{{ asset('images/avatar-placeholder.svg') }}'">@else<i class="bi bi-person-circle me-1 text-tl"></i>@endif</span><span data-tl-me="username">{{ $me->username }}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-2">
                                <li class="px-3 py-2 border-bottom">
                                    <div class="fw-bold small d-flex align-items-center gap-1"><span data-tl-me="name">{{ $me->name }}</span> <x-verified-badge :user="$me" /></div>
                                    <div class="text-muted" style="font-size: 0.78rem;">{{ $me->is_author ? 'Author' : 'Reader' }} &middot; @<span data-tl-me="username">{{ $me->username }}</span></div>
                                </li>
                                <li><a class="dropdown-item py-2" href="{{ route('profile') }}"><i class="bi bi-person me-2"></i>My Profile</a></li>
                                <li><a class="dropdown-item py-2" href="{{ route('profile') }}#library"><i class="bi bi-bookmark-heart me-2"></i>My Library</a></li>
                                <li><a class="dropdown-item py-2" href="{{ route('notifications.index') }}"><i class="bi bi-bell me-2"></i>Notifications</a></li>
                                <li><a class="dropdown-item py-2" href="{{ route('profile.settings') }}"><i class="bi bi-gear me-2"></i>Account Settings</a></li>
                                <li><hr class="dropdown-divider"></li>
                                @if($me->is_author)
                                    <li><a class="dropdown-item py-2" href="{{ route('writer.dashboard') }}"><i class="bi bi-journal-richtext me-2"></i>My Stories</a></li>
                                    <li><a class="dropdown-item py-2" href="{{ route('writer.stories.create') }}"><i class="bi bi-plus-circle me-2"></i>Write New Story</a></li>
                                    <li><a class="dropdown-item py-2" href="{{ route('authors.show', $me) }}"><i class="bi bi-person-badge me-2"></i>Public Author Page</a></li>
                                @else
                                    <li><a class="dropdown-item py-2 text-tl fw-semibold" href="{{ route('profile', ['join' => 1]) }}"><i class="bi bi-feather me-2"></i>Join as an Author</a></li>
                                @endif
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item py-2 text-danger"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-link text-decoration-none text-dark fw-semibold btn-sm px-3">Log in</a>
                        <a href="{{ route('register') }}" class="btn btn-tl btn-sm rounded-pill px-3">Sign up free</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    @if(session('success') || session('error') || $errors->any())
    <div class="container mt-3">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 d-flex align-items-center" role="alert">
                <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                <div>{{ session('success') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 d-flex align-items-center" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                <div>{{ session('error') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
    </div>
    @endif

    <main>
        @yield('content')
    </main>

    <footer class="tl-footer py-4 mt-5">
        <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 text-center text-md-start">
            <div class="d-flex flex-column flex-sm-row align-items-center gap-2">
                <span class="d-flex align-items-center gap-2">
                    @include('partials.brand', ['small' => true])
                </span>
                @if($site->footer_text)
                    <span class="text-muted small ms-sm-2">{{ $site->footer_text }}</span>
                @endif
            </div>
            <div class="d-flex flex-wrap justify-content-center align-items-center gap-3 gap-md-4 small text-muted">
                <a href="{{ route('home') }}" class="text-decoration-none text-muted">Home</a>
                <a href="{{ route('stories.browse') }}" class="text-decoration-none text-muted">Browse Stories</a>
                @auth
                    @if(Auth::user()->is_author)
                        <a href="{{ route('writer.dashboard') }}" class="text-decoration-none text-muted">Writer Studio</a>
                    @else
                        <a href="{{ route('profile', ['join' => 1]) }}" class="text-decoration-none text-muted">Become an Author</a>
                    @endif
                @else
                    <a href="{{ route('register') }}" class="text-decoration-none text-muted">Become a Writer</a>
                @endauth
                @if($site->contact_email)
                    <a href="mailto:{{ $site->contact_email }}" class="text-decoration-none text-muted"><i class="bi bi-envelope me-1"></i>Contact</a>
                @endif
                @foreach($site->socials as $social)
                    <a href="{{ $social['url'] }}" class="text-muted fs-6" target="_blank" rel="noopener" aria-label="{{ $social['label'] }}" title="{{ $social['label'] }}"><i class="bi {{ $social['icon'] }}"></i></a>
                @endforeach
            </div>
        </div>
    </footer>

    <script>
        window.TL_SITE = {{ Js::from(['name' => $site->site_name, 'tagline' => $site->tagline, 'logo' => $site->logo_url, 'favicon' => $site->favicon_url]) }};
        window.TL_USER = {{ Js::from(Auth::check() ? ['id' => Auth::id(), 'name' => Auth::user()->name, 'username' => Auth::user()->username, 'initial' => Auth::user()->initial, 'avatar_url' => Auth::user()->avatar_url, 'is_author' => (bool) Auth::user()->is_author] : null) }};
        window.TL_LOGIN_URL = {{ Js::from(route('login')) }};
    </script>
    <script src="{{ asset('js/toonlanka.js') }}" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    @stack('scripts')
</body>
</html>
