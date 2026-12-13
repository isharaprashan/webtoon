<div class="tl-card h-100 d-flex flex-column">
    <a href="{{ route('stories.show', $story) }}" class="text-decoration-none">
        <div class="tl-cover-wrap">
            @if($story->cover_url)
                <img src="{{ $story->cover_url }}" onerror="this.onerror=null;this.src='{{ asset('images/placeholder.svg') }}'" alt="{{ $story->title }}" loading="lazy">
            @else
                <div class="tl-cover-fallback">
                    <span class="badge bg-white bg-opacity-25 text-white align-self-start rounded-pill">{{ $story->genre }}</span>
                    <div>
                        <div class="fw-bold fs-5 lh-sm">{{ Str::limit($story->title, 42) }}</div>
                        <div class="small opacity-75 mt-1">by {{ $story->author->name ?? 'Unknown' }}</div>
                    </div>
                </div>
            @endif

            <div class="position-absolute top-0 start-0 p-2 d-flex gap-1 flex-wrap">
                <span class="badge bg-dark bg-opacity-75 backdrop-blur rounded-pill fw-semibold">{{ $story->genre }}</span>
                @if($story->is_featured ?? false)
                    <span class="badge bg-warning text-dark rounded-pill fw-semibold"><i class="bi bi-star-fill me-1"></i>Featured</span>
                @endif
                @if($story->is_completed)
                    <span class="badge bg-success rounded-pill fw-semibold">Completed</span>
                @endif
            </div>
        </div>
    </a>

    <div class="p-3 d-flex flex-column flex-grow-1">
        <a href="{{ route('stories.show', $story) }}" class="text-decoration-none text-dark">
            <h3 class="h6 fw-bold mb-1 line-clamp-2">{{ $story->title }}</h3>
        </a>
        <div class="text-muted small mb-2">
            by <span class="fw-medium">{{ $story->author->name ?? 'Author' }}</span><x-verified-badge :user="$story->author" size="sm" class="ms-1" />
        </div>
        <p class="text-muted small line-clamp-2 mb-3 flex-grow-1">
            {{ Str::limit($story->description, 95) }}
        </p>
        <div class="d-flex justify-content-between align-items-center pt-2 border-top small text-muted">
            <span><i class="bi bi-layers me-1 text-tl"></i>{{ $story->chapters_count ?? $story->publishedChapters()->count() }} chapters</span>
            <span><i class="bi bi-eye me-1"></i>{{ number_format($story->views_count) }}</span>
        </div>
    </div>
</div>
