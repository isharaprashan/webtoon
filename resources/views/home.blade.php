@extends('layouts.app')

@section('title', 'ToonLanka — Discover & Write Serialized Stories')

@section('content')
{{-- Hero Section --}}
<section class="tl-hero py-5">
    <div class="container py-lg-3">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-7">
                <span class="badge bg-tl-soft rounded-pill px-3 py-2 mb-3 fw-semibold">
                    <i class="bi bi-stars me-1"></i> Serialized Fiction &amp; Web Stories
                </span>
                @php
                    // Hero copy from /admin/settings; the last three words get the brand colour.
                    $heroWords = preg_split('/\s+/u', trim($site->hero_headline ?: \App\Models\SiteSetting::DEFAULTS['hero_headline']));
                    $heroTail = implode(' ', array_slice($heroWords, -3));
                    $heroHead = implode(' ', array_slice($heroWords, 0, max(0, count($heroWords) - 3)));
                @endphp
                <h1 class="display-4 fw-extrabold lh-sm mb-3" style="font-weight: 800;">
                    {{ $heroHead }} <span class="text-tl">{{ $heroTail }}</span>
                </h1>
                @if($site->hero_subheadline)
                    <p class="lead text-muted mb-4">{{ $site->hero_subheadline }}</p>
                @endif
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="{{ route('stories.browse') }}" class="btn btn-tl btn-lg rounded-pill px-4">
                        <i class="bi bi-compass me-2"></i>Explore Stories
                    </a>
                    @auth
                        <a href="{{ Auth::user()->is_author ? route('writer.stories.create') : route('profile', ['join' => 1]) }}" class="btn btn-outline-dark btn-lg rounded-pill px-4 fw-semibold">
                            <i class="bi bi-pencil-square me-2"></i>Write a Story
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-outline-dark btn-lg rounded-pill px-4 fw-semibold">
                            <i class="bi bi-feather me-2"></i>Start Writing Free
                        </a>
                    @endauth
                </div>

                <div class="d-flex flex-wrap gap-4 pt-2 text-muted small">
                    <div><strong class="text-dark fs-5 d-block">{{ number_format($stats['stories']) }}</strong> Published Stories</div>
                    <div class="vr"></div>
                    <div><strong class="text-dark fs-5 d-block">{{ number_format($stats['chapters']) }}</strong> Chapters Ready</div>
                    <div class="vr"></div>
                    <div><strong class="text-dark fs-5 d-block">{{ number_format($stats['writers']) }}</strong> Active Writers</div>
                </div>
            </div>

            @if($featuredStory)
            <div class="col-lg-5">
                <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="row g-0 align-items-stretch">
                        <div class="col-5">
                            <div class="tl-cover-wrap h-100">
                                @if($featuredStory->cover_url)
                                    <img src="{{ $featuredStory->cover_url }}" onerror="this.onerror=null;this.src='{{ asset('images/placeholder.svg') }}'" alt="{{ $featuredStory->title }}">
                                @else
                                    <div class="tl-cover-fallback">
                                        <span class="badge bg-white bg-opacity-25 rounded-pill align-self-start">Featured</span>
                                        <div class="fw-bold fs-6">{{ $featuredStory->title }}</div>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="col-7 p-4 d-flex flex-column justify-content-between bg-white">
                            <div>
                                <span class="badge bg-tl-soft rounded-pill mb-2">
                                    <i class="bi {{ $featuredStory->is_featured ? 'bi-star-fill' : 'bi-fire' }} me-1"></i>{{ $featuredStory->is_featured ? 'Featured' : 'Spotlight' }}
                                </span>
                                <h2 class="h5 fw-bold mb-1">{{ $featuredStory->title }}</h2>
                                <p class="text-muted small mb-2">by {{ $featuredStory->author->name ?? 'Author' }} <x-verified-badge :user="$featuredStory->author" size="sm" /></p>
                                <p class="text-muted small line-clamp-2 mb-3">{{ Str::limit($featuredStory->description, 110) }}</p>
                            </div>
                            <div>
                                <div class="d-flex gap-3 small text-muted mb-3">
                                    <span><i class="bi bi-layers me-1 text-tl"></i>{{ $featuredStory->chapters_count }} chapters</span>
                                    <span><i class="bi bi-eye me-1"></i>{{ number_format($featuredStory->views_count) }}</span>
                                </div>
                                <a href="{{ route('stories.show', $featuredStory) }}" class="btn btn-dark btn-sm rounded-pill w-100 fw-semibold">
                                    Read Spotlight <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</section>

{{-- Genres --}}
<section class="py-4 bg-white border-bottom">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h2 class="h6 fw-bold text-uppercase text-muted mb-0 tracking-wider">Browse by Genre</h2>
            <a href="{{ route('stories.browse') }}" class="small fw-semibold text-tl text-decoration-none">View all <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @foreach($genres as $genre)
                <a href="{{ route('stories.browse', ['genre' => $genre]) }}" class="tl-genre-pill">
                    <span>{{ $genre }}</span>
                    @if(($genreCounts[$genre] ?? 0) > 0)
                        <span class="badge rounded-pill bg-light text-dark border">{{ $genreCounts[$genre] }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>
</section>

@if($featuredStories->count() > 1)
{{-- Featured Stories (picked in /admin) --}}
<section class="pt-5">
    <div class="container">
        <div class="mb-4">
            <span class="text-tl fw-bold small text-uppercase">Editor's Picks</span>
            <h2 class="h3 fw-bold mb-0">Featured Stories</h2>
        </div>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
            @foreach($featuredStories->take(4) as $story)
                <div class="col">@include('components.story-card', ['story' => $story])</div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Popular Stories --}}
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <span class="text-tl fw-bold small text-uppercase">Trending Now</span>
                <h2 class="h3 fw-bold mb-0">Popular Stories</h2>
            </div>
            <a href="{{ route('stories.browse', ['sort' => 'popular']) }}" class="btn btn-outline-dark btn-sm rounded-pill px-3">
                See More <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        @if($popularStories->isEmpty())
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
                <i class="bi bi-book fs-1 text-muted mb-2"></i>
                <h3 class="h5 fw-bold">No published stories yet</h3>
                <p class="text-muted mb-3">Be the first writer to publish a story on ToonLanka!</p>
                <div>
                    <a href="{{ auth()->check() ? route('writer.stories.create') : route('register') }}" class="btn btn-tl rounded-pill px-4">Create First Story</a>
                </div>
            </div>
        @else
            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3 g-md-4">
                @foreach($popularStories as $story)
                    <div class="col">
                        @include('components.story-card', ['story' => $story])
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- Recently Updated --}}
@if($latestStories->isNotEmpty())
<section class="pb-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <span class="text-tl fw-bold small text-uppercase">Fresh Chapters</span>
                <h2 class="h3 fw-bold mb-0">Recently Updated</h2>
            </div>
            <a href="{{ route('stories.browse', ['sort' => 'latest']) }}" class="btn btn-outline-dark btn-sm rounded-pill px-3">
                Browse All <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
            @foreach($latestStories as $story)
                <div class="col">
                    @include('components.story-card', ['story' => $story])
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Writer CTA Banner --}}
<section class="pb-4">
    <div class="container">
        <div class="rounded-4 p-4 p-md-5 text-white shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-4" style="background: linear-gradient(135deg, #111827 0%, #312e81 100%);">
            <div>
                <span class="badge bg-white bg-opacity-15 rounded-pill mb-2">ToonLanka Writer Studio</span>
                <h2 class="h3 fw-bold mb-2">Have a story waiting to be told?</h2>
                <p class="text-white-50 mb-0">Draft chapters privately, upload custom covers, and publish to readers anytime.</p>
            </div>
            <div class="flex-shrink-0">
                <a href="{{ auth()->check() ? route('writer.dashboard') : route('register') }}" class="btn btn-tl btn-lg rounded-pill px-4">
                    {{ auth()->check() ? 'Open Writer Studio' : 'Create Free Account' }}
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
