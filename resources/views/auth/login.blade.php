@extends('layouts.app')

@section('title', 'Log In — ToonLanka')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="tl-brand-mark mx-auto mb-3" style="width:48px;height:48px;font-size:1.35rem;">
                        <i class="bi bi-book-half"></i>
                    </div>
                    <h1 class="h3 fw-bold mb-1">Welcome back</h1>
                    <p class="text-muted small">Log in to keep reading, saving and writing stories.</p>
                </div>

                @include('partials.google-auth', ['label' => 'Continue with Google'])

                <form method="POST" action="{{ route('login.submit') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="login" class="form-label fw-semibold small">Email or Username</label>
                        <input id="login" type="text" name="login" value="{{ old('login') }}" class="form-control form-control-lg rounded-3 @error('login') is-invalid @enderror" placeholder="demowriter or you@example.com" required autofocus>
                        @error('login')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold small">Password</label>
                        <input id="password" type="password" name="password" class="form-control form-control-lg rounded-3 @error('password') is-invalid @enderror" placeholder="••••••••" required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
                        <label class="form-check-label small text-muted" for="remember">Keep me logged in</label>
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-tl btn-lg rounded-pill">Log In</button>
                    </div>
                </form>

                <p class="text-center small text-muted mb-0">
                    New to {{ $site->site_name }}? <a href="{{ route('register') }}" class="text-tl fw-semibold text-decoration-none">Create an account</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
