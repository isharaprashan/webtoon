@extends('layouts.app')

@section('title', 'Create Account — ToonLanka')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="tl-brand-mark mx-auto mb-3" style="width:48px;height:48px;font-size:1.35rem;">
                        <i class="bi bi-feather"></i>
                    </div>
                    <h1 class="h3 fw-bold mb-1">Join {{ $site->site_name }}</h1>
                    <p class="text-muted small">Create a free account to save stories, follow authors and write your own.</p>
                </div>

                @include('partials.google-auth', ['label' => 'Sign up with Google'])

                <form method="POST" action="{{ route('register.submit') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold small">Display Name</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control rounded-3 @error('name') is-invalid @enderror" placeholder="Your name or pen name" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="username" class="form-label fw-semibold small">Username</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light">@</span>
                            <input id="username" type="text" name="username" value="{{ old('username') }}" class="form-control @error('username') is-invalid @enderror" placeholder="pen_name" required>
                            @error('username')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold small">Email Address</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control rounded-3 @error('email') is-invalid @enderror" placeholder="you@example.com" required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <label for="password" class="form-label fw-semibold small">Password</label>
                            <input id="password" type="password" name="password" class="form-control rounded-3 @error('password') is-invalid @enderror" placeholder="Min. 8 chars" required>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-sm-6">
                            <label for="password_confirmation" class="form-label fw-semibold small">Confirm Password</label>
                            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control rounded-3" placeholder="Repeat password" required>
                        </div>
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-tl btn-lg rounded-pill">Create Account</button>
                    </div>
                </form>

                <p class="text-center small text-muted mb-0">
                    Already have an account? <a href="{{ route('login') }}" class="text-tl fw-semibold text-decoration-none">Log in</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
