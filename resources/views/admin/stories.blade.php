@extends('admin.layout')

@section('title', 'Stories')
@section('subtitle', 'Feature, unpublish or delete stories')

@section('content')
<div class="tl-panel mb-3">
    <form class="tl-filter-bar" method="GET">
        <div class="tl-search">
            <i class="bi bi-search"></i>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search title or author…" aria-label="Search stories">
        </div>
        <select name="filter" class="form-select" aria-label="Filter by status" onchange="this.form.submit()">
            @foreach(['' => 'All statuses', 'published' => 'Published', 'draft' => 'Drafts', 'featured' => 'Featured'] as $value => $label)
                <option value="{{ $value }}" @selected(request('filter') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="genre" class="form-select" aria-label="Filter by genre" onchange="this.form.submit()">
            <option value="">All genres</option>
            @foreach($categories as $c)
                <option value="{{ $c->id }}" @selected((string) request('genre') === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <button class="btn btn-tl rounded-pill px-4">Search</button>
    </form>
</div>

<div class="tl-panel p-0">
    <table class="table tl-admin-table align-middle mb-0">
        <thead>
            <tr><th>Story</th><th>Genre</th><th>Status</th><th class="text-center">Chapters</th><th class="text-center">Views</th><th class="text-center">Rating</th><th class="text-end">Actions</th></tr>
        </thead>
        <tbody>
        @forelse($stories as $s)
            <tr>
                <td data-label="Story">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <div class="tl-admin-thumb">
                            @if($s->cover_url)<img src="{{ $s->cover_url }}" onerror="this.onerror=null;this.src='{{ asset('images/placeholder.svg') }}'" alt="">@else<i class="bi bi-book"></i>@endif
                        </div>
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">
                                @if($s->status === 'published')
                                    <a href="{{ route('stories.show', $s) }}" target="_blank" class="text-dark text-decoration-none">{{ $s->title }}</a>
                                @else
                                    {{ $s->title }}
                                @endif
                                @if($s->is_featured)<i class="bi bi-star-fill text-warning ms-1" title="Featured"></i>@endif
                            </div>
                            <div class="small text-muted text-truncate">by {{ $s->author->name ?? '—' }} <x-verified-badge :user="$s->author" size="sm" /> · {{ $s->updated_at?->format('M j, Y') }}</div>
                        </div>
                    </div>
                </td>
                <td data-label="Genre" class="small">{{ $s->category->name ?? '—' }}</td>
                <td data-label="Status">@include('admin.partials.status-badge', ['status' => $s->status])</td>
                <td data-label="Chapters" class="text-md-center">{{ $s->chapters_count }}</td>
                <td data-label="Views" class="text-md-center">{{ number_format($s->views_count) }}</td>
                <td data-label="Rating" class="text-md-center small text-nowrap">
                    @if($s->ratings_count)<span>{{ number_format($s->ratings_avg_rating, 1) }} ★ <span class="text-muted">({{ $s->ratings_count }})</span></span>@else<span class="text-muted">—</span>@endif
                </td>
                <td data-label="Actions" class="text-md-end">
                    <div class="tl-actions">
                        @if($s->status === 'published' || $s->is_featured)
                            <form method="POST" action="{{ route('admin.stories.feature', $s) }}">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm rounded-pill {{ $s->is_featured ? 'btn-warning' : 'btn-outline-warning text-dark' }}">
                                    <i class="bi bi-star{{ $s->is_featured ? '-fill' : '' }} me-1"></i>{{ $s->is_featured ? 'Featured' : 'Feature' }}
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.stories.status', $s) }}" @if($s->status === 'published') data-confirm="Unpublish “{{ $s->title }}”? Readers will no longer see it." @endif>
                            @csrf @method('PATCH')
                            <button class="btn btn-sm btn-light border rounded-pill">
                                <i class="bi {{ $s->status === 'published' ? 'bi-eye-slash' : 'bi-send' }} me-1"></i>{{ $s->status === 'published' ? 'Unpublish' : 'Publish' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.stories.destroy', $s) }}" data-confirm="Permanently delete “{{ $s->title }}” and all its chapters, comments and ratings? This cannot be undone.">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger rounded-pill" aria-label="Delete story"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-5">No stories match.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $stories->links() }}</div>
@endsection
