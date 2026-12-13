@extends('layouts.app')

@section('title', 'Browse Stories — ToonLanka')

@section('content')
<div class="bg-white border-bottom py-4">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h1 class="h2 fw-bold mb-1">Explore Stories</h1>
                <p class="text-muted mb-0">Filter by genre, completion status, or search by title and author.</p>
            </div>
            <span class="badge bg-light text-dark border rounded-pill px-3 py-2 align-self-start">
                {{ $stories->total() }} {{ Str::plural('story', $stories->total()) }} found
            </span>
        </div>

        <form action="{{ route('stories.browse') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control bg-light border-start-0" placeholder="Search title, description, or author...">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select name="genre" class="form-select bg-light" onchange="this.form.submit()">
                    <option value="">All Genres</option>
                    @foreach($genres as $genre)
                        <option value="{{ $genre }}" @selected(request('genre') === $genre)>{{ $genre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="completion" class="form-select bg-light" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="ongoing" @selected(request('completion') === 'ongoing')>Ongoing</option>
                    <option value="completed" @selected(request('completion') === 'completed')>Completed</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="sort" class="form-select bg-light" onchange="this.form.submit()">
                    <option value="latest" @selected(request('sort', 'latest') === 'latest')>Recently Updated</option>
                    <option value="popular" @selected(request('sort') === 'popular')>Most Popular</option>
                    <option value="title" @selected(request('sort') === 'title')>Title (A–Z)</option>
                </select>
            </div>
            <div class="col-6 col-md-1 d-grid">
                <button type="submit" class="btn btn-tl">Go</button>
            </div>
        </form>

        @if(request()->anyFilled(['q', 'genre', 'completion']))
            <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                <span class="small text-muted">Active filters:</span>
                @if(request('q'))
                    <span class="badge bg-tl-soft rounded-pill px-3 py-2">Search: "{{ request('q') }}"</span>
                @endif
                @if(request('genre'))
                    <span class="badge bg-tl-soft rounded-pill px-3 py-2">Genre: {{ request('genre') }}</span>
                @endif
                @if(request('completion'))
                    <span class="badge bg-tl-soft rounded-pill px-3 py-2">Status: {{ ucfirst(request('completion')) }}</span>
                @endif
                <a href="{{ route('stories.browse') }}" class="small text-decoration-none text-danger fw-semibold ms-2">
                    <i class="bi bi-x-circle me-1"></i>Clear all
                </a>
            </div>
        @endif
    </div>
</div>

<div class="container py-5">
    @if($stories->isEmpty())
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center my-4">
            <i class="bi bi-search fs-1 text-muted mb-3"></i>
            <h2 class="h4 fw-bold">No stories matched your filters</h2>
            <p class="text-muted mb-4">Try clearing your search or choosing a different genre.</p>
            <div>
                <a href="{{ route('stories.browse') }}" class="btn btn-tl rounded-pill px-4">Reset Filters</a>
            </div>
        </div>
    @else
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
            @foreach($stories as $story)
                <div class="col">
                    @include('components.story-card', ['story' => $story])
                </div>
            @endforeach
        </div>

        <div class="mt-5 d-flex justify-content-center">
            {{ $stories->links() }}
        </div>
    @endif
</div>
@endsection
