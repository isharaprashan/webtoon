@extends('layouts.app')

@section('title', 'Account Settings — ToonLanka')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="row justify-content-center">
        <div class="col-lg-9 col-xl-8">
            <nav aria-label="breadcrumb" class="mb-2">
                <a href="{{ route('profile') }}" class="small text-decoration-none text-muted"><i class="bi bi-arrow-left me-1"></i>My Profile</a>
            </nav>
            <h1 class="h3 fw-bold mb-1">Account Settings</h1>
            <p class="text-muted mb-4">Update your public profile, password and account.</p>

            {{-- React: resources/js/profile-settings.jsx --}}
            <div id="profile-settings-root" data-props="{{ json_encode($props, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
                <div class="text-center text-muted py-5"><span class="spinner-border spinner-border-sm me-2"></span>Loading settings…</div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @viteReactRefresh
    @vite('resources/js/profile-settings.jsx')
@endpush
