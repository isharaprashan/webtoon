@extends('layouts.app')

@section('title', $author->name . ' — Author on ToonLanka')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 mb-4 tl-author-hero">
        <div class="d-flex flex-column flex-md-row align-items-center align-items-md-start gap-4 text-center text-md-start">
            @if($author->avatar_url)<img src="{{ $author->avatar_url }}" alt="{{ $author->name }}" class="tl-author-avatar tl-avatar-img" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='{{ asset('images/avatar-placeholder.svg') }}'">@else<div class="tl-author-avatar">{{ $author->initial }}</div>@endif
            <div class="flex-grow-1 min-w-0">
                <h1 class="h3 fw-bold mb-1 d-flex align-items-center justify-content-center justify-content-md-start gap-2 flex-wrap">
                    {{ $author->name }} <x-verified-badge :user="$author" size="lg" />
                </h1>
                <div class="text-muted mb-2">{{ '@'.$author->username }}
                    @if($author->is_verified) &middot; <span class="text-tl-verified fw-semibold">Verified author</span>@endif
                </div>
                @if($author->bio)
                    <p class="mb-3 tl-author-bio">{{ $author->bio }}</p>
                @endif
                <div class="d-flex flex-wrap justify-content-center justify-content-md-start gap-3 small text-muted mb-3">
                    <span><strong class="text-dark" data-followers-count>{{ number_format($followerCount) }}</strong> {{ Str::plural('follower', $followerCount) }}</span>
                    <span><strong class="text-dark">{{ $stories->count() }}</strong> {{ Str::plural('story', $stories->count()) }}</span>
                    <span><strong class="text-dark">{{ number_format($totalViews) }}</strong> reads</span>
                    @if($author->primary_language)
                        <span><i class="bi bi-translate me-1"></i>Writes in {{ \App\Models\User::LANGUAGE_LABELS[$author->primary_language] ?? $author->primary_language }}</span>
                    @endif
                    @if($author->author_since)
                        <span><i class="bi bi-feather me-1"></i>Author since {{ $author->author_since->format('M Y') }}</span>
                    @endif
                </div>
                <div class="d-flex flex-wrap justify-content-center justify-content-md-start gap-2">
                    @if(Auth::id() === $author->id)
                        <a href="{{ route('writer.dashboard') }}" class="btn btn-tl rounded-pill px-4"><i class="bi bi-journal-richtext me-1"></i>Writer Studio</a>
                    @else
                        @include('partials.follow-button', ['author' => $author, 'isFollowing' => $isFollowing])
                    @endif
                    @if($author->social_link)
                        <a href="{{ $author->social_link }}" class="btn btn-light border rounded-pill px-3" target="_blank" rel="noopener nofollow"><i class="bi bi-link-45deg me-1"></i>Website</a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <h2 class="h5 fw-bold mb-3">Stories by {{ $author->name }}</h2>
    @if($stories->isEmpty())
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">No published stories yet.</div>
    @else
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
            @foreach($stories as $story)
                <div class="col">@include('components.story-card', ['story' => $story])</div>
            @endforeach
        </div>
    @endif
</div>
@endsection
