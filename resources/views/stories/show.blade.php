@extends('layouts.app')

@section('title', $story->title . ' — ToonLanka')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 tl-article-card mb-4">
                {{-- React story overview with language switch (resources/js/story-reader.jsx); chapters have Focus Mode.
                     The markup inside is a server-rendered fallback shown until React loads. --}}
                <div id="story-reader-root" data-props="{{ json_encode($readerProps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
                    <article class="tl-article">
                        @if($story->category)
                            <span class="badge bg-tl-soft rounded-pill px-3 py-2 mb-3">{{ $story->category->name }}</span>
                        @endif
                        <h1 class="tl-article-title">{{ $story->title }}</h1>
                        @if($story->description)
                            <p class="tl-article-summary">{{ $story->description }}</p>
                        @endif
                        <p class="text-muted">by {{ $story->author->name }}</p>
                    </article>
                </div>
            </div>

            {{-- Reader actions: library + follow (logged-in; guests are sent to log in) --}}
            <div class="tl-story-actions mb-4">
                <button type="button" class="btn tl-toggle-btn {{ $isFavorited ? 'active' : '' }}" aria-pressed="{{ $isFavorited ? 'true' : 'false' }}"
                        data-tl-toggle data-url="{{ url('/api/stories/'.$story->slug.'/favorite') }}"
                        data-active-label="Saved to Library" data-inactive-label="Save to Favorites"
                        data-active-icon="bi-bookmark-heart-fill" data-inactive-icon="bi-bookmark-heart"
                        data-count-target="[data-favorites-count]">
                    <i class="bi {{ $isFavorited ? 'bi-bookmark-heart-fill' : 'bi-bookmark-heart' }}"></i>
                    <span data-label>{{ $isFavorited ? 'Saved to Library' : 'Save to Favorites' }}</span>
                    <span class="tl-toggle-count" data-favorites-count>{{ number_format($favoritesCount) }}</span>
                </button>
                @unless($isOwner)
                    @include('partials.follow-button', ['author' => $story->author, 'isFollowing' => $isFollowing])
                @endunless
                @if($reviewsProps['summary']['count'])
                    <a href="#reviews" class="tl-story-rating ms-sm-auto">
                        <i class="bi bi-star-fill"></i> {{ number_format($reviewsProps['summary']['average'], 1) }}
                        <span class="text-muted">({{ number_format($reviewsProps['summary']['count']) }})</span>
                    </a>
                @endif
            </div>

            @if($chapters->isNotEmpty() || $isOwner)
            <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 fw-bold mb-0">Chapters</h2>
                    <span class="text-muted small">{{ $chapters->count() }} {{ Str::plural('chapter', $chapters->count()) }}</span>
                </div>

                @if($chapters->isEmpty())
                    <div class="text-center py-3 text-muted small">
                        No chapters yet.
                    </div>
                @else
                    <div class="list-group list-group-flush">
                        @foreach($chapters as $chapter)
                            <a href="{{ route('chapters.show', [$story, $chapter]) }}" data-chapter-link class="list-group-item list-group-item-action py-3 px-2 d-flex justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2 flex-shrink-0">Chapter {{ $chapter->chapter_number }}</span>
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-dark text-truncate">
                                            <span class="tl-chapter-name" data-title-en="{{ $chapter->title_en }}" data-title-si="{{ $chapter->title_si }}"
                                                  lang="{{ $chapter->title_si ? 'si' : 'en' }}">{{ $chapter->title_si ?: $chapter->title_en }}</span>
                                            @if($chapter->status === 'draft')
                                                <span class="badge bg-warning text-dark ms-1">Draft</span>
                                            @endif
                                        </div>
                                        <div class="small text-muted">
                                            {{ ($chapter->published_at ?? $chapter->updated_at)->format('M d, Y') }}
                                            &middot; {{ number_format($chapter->views_count) }} reads
                                            @if($chapter->language_badge)
                                                <span class="tl-lang-badge ms-1" title="Available languages">{{ $chapter->language_badge }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <i class="bi bi-chevron-right text-muted"></i>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
            @endif

            {{-- Ratings & comments (React: resources/js/story-reviews.jsx) --}}
            <div id="reviews" class="tl-anchor">
                <div id="story-reviews-root" data-props="{{ json_encode($reviewsProps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
                    <div class="card border-0 shadow-sm rounded-4 p-4 text-muted small">Loading reviews…</div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            @if($isOwner)
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <h3 class="h6 fw-bold text-uppercase text-muted mb-3">Your Story</h3>
                    <div class="d-grid gap-2">
                        <a href="{{ route('writer.stories.edit', $story) }}" class="btn btn-tl rounded-pill"><i class="bi bi-sliders me-1"></i>Manage Story</a>
                        <a href="{{ route('writer.chapters.create', $story) }}" class="btn btn-outline-tl rounded-pill"><i class="bi bi-plus-lg me-1"></i>Add New Chapter</a>
                    </div>
                </div>
            @endif

            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <h3 class="h6 fw-bold text-uppercase text-muted mb-3">About the Author</h3>
                <a href="{{ route('authors.show', $story->author) }}" class="d-flex align-items-center gap-3 mb-2 text-decoration-none text-dark">
                    <x-user-avatar :user="$story->author" size="md" />
                    <div class="min-w-0">
                        <div class="fw-bold d-flex align-items-center gap-1">{{ $story->author->name }} <x-verified-badge :user="$story->author" /></div>
                        <div class="small text-muted">{{ '@' . $story->author->username }} &middot; <span data-followers-count>{{ number_format($followerCount) }}</span> {{ Str::plural('follower', $followerCount) }}</div>
                    </div>
                </a>
                @if($story->author->bio)
                    <p class="small text-muted mb-0 mt-2">{{ $story->author->bio }}</p>
                @endif
                @unless($isOwner)
                    <div class="mt-3">@include('partials.follow-button', ['author' => $story->author, 'isFollowing' => $isFollowing, 'block' => true])</div>
                @endunless
            </div>

            @if($relatedStories->isNotEmpty())
                <h3 class="h6 fw-bold text-uppercase text-muted mb-3">More in {{ $story->genre }}</h3>
                <div class="d-flex flex-column gap-3">
                    @foreach($relatedStories as $rel)
                        <a href="{{ route('stories.show', $rel) }}" class="card border-0 shadow-sm rounded-4 p-2 text-decoration-none text-dark tl-card">
                            <div class="d-flex gap-3 align-items-center">
                                <div class="rounded-3 overflow-hidden flex-shrink-0" style="width: 64px; height: 90px; background: #1e293b;">
                                    @if($rel->cover_url)
                                        <img src="{{ $rel->cover_url }}" onerror="this.onerror=null;this.src='{{ asset('images/placeholder.svg') }}'" alt="{{ $rel->title }}" class="w-100 h-100 object-fit-cover">
                                    @else
                                        <div class="w-100 h-100 d-flex align-items-center justify-content-center text-white small fw-bold p-1 text-center" style="background: linear-gradient(145deg, #1f2937, #be185d);">
                                            {{ Str::limit($rel->title, 14) }}
                                        </div>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <div class="fw-bold small text-truncate">{{ $rel->title }}</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">by {{ $rel->author->name ?? 'Author' }} <x-verified-badge :user="$rel->author" size="sm" /></div>
                                    <div class="text-muted mt-1" style="font-size: 0.75rem;">
                                        <i class="bi bi-eye me-1 text-tl"></i>{{ number_format($rel->views_count) }} views
                                        &middot; {{ $rel->language }}
                                    </div>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script>
    // Show chapter titles (and links) in the language picked on the story overview.
    document.addEventListener('tl:language', (e) => {
        const lang = e.detail;
        document.querySelectorAll('.tl-chapter-name').forEach((el) => {
            const own = lang === 'si' ? el.dataset.titleSi : el.dataset.titleEn;
            el.textContent = own || el.dataset.titleEn || el.dataset.titleSi;
            el.lang = own ? lang : (el.dataset.titleEn ? 'en' : 'si');
        });
        document.querySelectorAll('[data-chapter-link]').forEach((a) => {
            const url = new URL(a.href);
            url.searchParams.set('lang', lang);
            a.href = url.toString();
        });
    });
    </script>
    @viteReactRefresh
    @vite(['resources/js/story-reader.jsx', 'resources/js/story-reviews.jsx'])
@endpush
