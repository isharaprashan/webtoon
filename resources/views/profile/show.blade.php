@extends('layouts.app')

@section('title', 'My Profile — ToonLanka')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 text-center mb-4">
                <div class="mb-3" data-tl-me="avatar-lg">@if($user->avatar_url)<img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="tl-author-avatar tl-avatar-img" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='{{ asset('images/avatar-placeholder.svg') }}'">@else<div class="tl-author-avatar">{{ $user->initial }}</div>@endif</div>
                <h1 class="h4 fw-bold mb-1 d-flex align-items-center justify-content-center gap-2"><span data-tl-me="name">{{ $user->name }}</span> <x-verified-badge :user="$user" /></h1>
                <div class="text-muted small mb-3">@<span data-tl-me="username">{{ $user->username }}</span></div>
                <div class="mb-3">
                    @if($user->is_author)
                        <span class="badge rounded-pill bg-tl-soft px-3 py-2"><i class="bi bi-feather me-1"></i>Author</span>
                    @else
                        <span class="badge rounded-pill bg-light text-dark border px-3 py-2"><i class="bi bi-book me-1"></i>Reader</span>
                    @endif
                </div>
                <div class="d-flex justify-content-center gap-4 small text-muted border-top pt-3">
                    <div><strong class="d-block text-dark fs-5">{{ $library->count() }}</strong>Saved</div>
                    <div><strong class="d-block text-dark fs-5">{{ $following->count() }}</strong>Following</div>
                    @if($user->is_author)
                        <div><strong class="d-block text-dark fs-5">{{ $followerCount }}</strong>Followers</div>
                    @endif
                </div>
                @if($user->bio)
                    <p class="small text-muted mt-3 mb-0">{{ $user->bio }}</p>
                @endif
                <a href="{{ route('profile.settings') }}" class="btn btn-light border rounded-pill btn-sm mt-3"><i class="bi bi-gear me-1"></i>Edit Profile &amp; Settings</a>
            </div>

            @if($user->is_author)
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <h2 class="h6 fw-bold text-uppercase text-muted mb-3">Author Mode</h2>
                    <p class="small text-muted mb-3">You have {{ $storyCount }} {{ Str::plural('story', $storyCount) }} in your Writer Studio.</p>
                    <div class="d-grid gap-2">
                        <a href="{{ route('writer.dashboard') }}" class="btn btn-tl rounded-pill"><i class="bi bi-journal-richtext me-1"></i>Author Dashboard</a>
                        <a href="{{ route('writer.stories.create') }}" class="btn btn-outline-tl rounded-pill"><i class="bi bi-plus-lg me-1"></i>Create Story</a>
                        <a href="{{ route('authors.show', $user) }}" class="btn btn-light border rounded-pill"><i class="bi bi-person-badge me-1"></i>View public author page</a>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-8">
            @unless($user->is_author)
                {{-- Join as an Author --}}
                <div class="tl-join-card mb-4">
                    <div class="tl-join-icon"><i class="bi bi-feather"></i></div>
                    <div class="flex-grow-1">
                        <h2 class="h5 fw-bold mb-1">Have a story to tell?</h2>
                        <p class="mb-0 small">Join as an author to unlock the Writer Studio. Write in සිංහල, English or both, publish chapter by chapter, and build your following.</p>
                    </div>
                    <button type="button" class="btn btn-light rounded-pill px-4 fw-semibold flex-shrink-0" data-bs-toggle="modal" data-bs-target="#joinAuthorModal">
                        Join as an Author <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </div>
            @endunless

            <section id="library" class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4 tl-anchor">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 fw-bold mb-0"><i class="bi bi-bookmark-heart me-2 text-tl"></i>My Library</h2>
                    <span class="small text-muted">{{ $library->count() }} saved</span>
                </div>
                @if($library->isEmpty())
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-bookmark d-block fs-2 mb-2"></i>
                        Stories you save appear here. <a href="{{ route('stories.browse') }}" class="text-tl fw-semibold text-decoration-none">Browse stories</a>
                    </div>
                @else
                    <div class="row row-cols-2 row-cols-md-3 g-3">
                        @foreach($library as $story)
                            <div class="col">@include('components.story-card', ['story' => $story])</div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="card border-0 shadow-sm rounded-4 p-3 p-md-4">
                <h2 class="h5 fw-bold mb-3"><i class="bi bi-people me-2 text-tl"></i>Authors I Follow</h2>
                @if($following->isEmpty())
                    <p class="text-muted small mb-0">Follow authors from their story pages to get notified about new stories and chapters.</p>
                @else
                    <div class="list-group list-group-flush">
                        @foreach($following as $author)
                            <div class="list-group-item px-0 d-flex align-items-center gap-3">
                                <a href="{{ route('authors.show', $author) }}" class="d-flex align-items-center gap-3 text-decoration-none text-dark flex-grow-1 min-w-0">
                                    <x-user-avatar :user="$author" />
                                    <span class="min-w-0">
                                        <span class="fw-semibold d-flex align-items-center gap-1">{{ $author->name }} <x-verified-badge :user="$author" /></span>
                                        <span class="small text-muted">{{ $author->stories_count }} {{ Str::plural('story', $author->stories_count) }} &middot; {{ $author->followers_count }} {{ Str::plural('follower', $author->followers_count) }}</span>
                                    </span>
                                </a>
                                @include('partials.follow-button', ['author' => $author, 'isFollowing' => true])
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>

@unless($user->is_author)
{{-- Author onboarding modal --}}
<div class="modal fade" id="joinAuthorModal" tabindex="-1" aria-labelledby="joinAuthorTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form class="modal-content border-0 rounded-4" method="POST" action="{{ route('profile.become-author') }}">
            @csrf
            <div class="modal-header border-0 pb-0">
                <div>
                    <h2 class="modal-title h5 fw-bold" id="joinAuthorTitle"><i class="bi bi-feather text-tl me-2"></i>Join as an Author</h2>
                    <p class="small text-muted mb-0">A few details for your public author page. You can start writing right after.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="pen_name" class="form-label fw-semibold small">Pen Name / Display Name</label>
                    <input type="text" id="pen_name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" maxlength="100" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="author_bio" class="form-label fw-semibold small">Short Author Bio <span class="text-muted fw-normal">(optional)</span></label>
                    <textarea id="author_bio" name="bio" rows="3" maxlength="500" class="form-control @error('bio') is-invalid @enderror" placeholder="Tell readers a little about yourself…">{{ old('bio', $user->bio) }}</textarea>
                    @error('bio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <span class="form-label fw-semibold small d-block">Primary Writing Language</span>
                    <div class="tl-choice-group">
                        @foreach(\App\Models\User::LANGUAGE_LABELS as $value => $label)
                            <label class="tl-choice">
                                <input type="radio" name="primary_language" value="{{ $value }}" {{ old('primary_language', 'si') === $value ? 'checked' : '' }} required>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('primary_language')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="mb-1">
                    <label for="social_link" class="form-label fw-semibold small">Social Link <span class="text-muted fw-normal">(optional)</span></label>
                    <input type="url" id="social_link" name="social_link" class="form-control @error('social_link') is-invalid @enderror" value="{{ old('social_link', $user->social_link) }}" placeholder="https://facebook.com/yourpage">
                    @error('social_link')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Not now</button>
                <button type="submit" class="btn btn-tl rounded-pill px-4"><i class="bi bi-rocket-takeoff me-1"></i>Unlock Author Mode</button>
            </div>
        </form>
    </div>
</div>
@endunless
@endsection

@if($openJoin && ! $user->is_author)
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('joinAuthorModal')).show());
</script>
@endpush
@endif
