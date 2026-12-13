@extends('layouts.app')

@section('title', 'Writer Studio — ToonLanka')

@section('content')
<div class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <span class="text-tl fw-bold small text-uppercase">Writer Studio</span>
            <h1 class="h2 fw-bold mb-0">My Stories</h1>
        </div>
        <a href="{{ route('writer.stories.create') }}" class="btn btn-tl rounded-pill px-4">
            <i class="bi bi-plus-lg me-1"></i>Create New Story
        </a>
    </div>

    {{-- Summary KPIs --}}
    <div class="row g-3 mb-5">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small mb-1"><i class="bi bi-journal-bookmark me-1 text-tl"></i>Total Stories</div>
                <div class="fs-3 fw-bold">{{ $summary['total_stories'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small mb-1"><i class="bi bi-globe2 me-1 text-success"></i>Published</div>
                <div class="fs-3 fw-bold">{{ $summary['published_stories'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small mb-1"><i class="bi bi-layers me-1 text-primary"></i>Total Chapters</div>
                <div class="fs-3 fw-bold">{{ $summary['total_chapters'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="text-muted small mb-1"><i class="bi bi-eye me-1 text-warning"></i>Total Reads</div>
                <div class="fs-3 fw-bold">{{ number_format($summary['total_views']) }}</div>
            </div>
        </div>
    </div>

    @if($stories->isEmpty())
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center">
            <i class="bi bi-feather fs-1 text-tl mb-3"></i>
            <h2 class="h4 fw-bold">Your writing desk is empty</h2>
            <p class="text-muted mb-4">Create your first story, upload a cover, and publish chapters at your own pace.</p>
            <div>
                <a href="{{ route('writer.stories.create') }}" class="btn btn-tl btn-lg rounded-pill px-4">Write Your First Story</a>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 py-3">Story</th>
                            <th>Genre</th>
                            <th>Status</th>
                            <th>Chapters</th>
                            <th>Reads</th>
                            <th>Updated</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stories as $story)
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-3 overflow-hidden flex-shrink-0" style="width: 46px; height: 64px; background: #1e293b;">
                                            @if($story->cover_url)
                                                <img src="{{ $story->cover_url }}" onerror="this.onerror=null;this.src='{{ asset('images/placeholder.svg') }}'" alt="{{ $story->title }}" class="w-100 h-100 object-fit-cover">
                                            @else
                                                <div class="w-100 h-100 d-flex align-items-center justify-content-center text-white fw-bold small" style="background: linear-gradient(145deg, #1f2937, #be185d);">
                                                    {{ strtoupper(substr($story->title, 0, 2)) }}
                                                </div>
                                            @endif
                                        </div>
                                        <div>
                                            <a href="{{ route('writer.stories.edit', $story) }}" class="fw-bold text-dark text-decoration-none d-block">{{ $story->title }}</a>
                                            <span class="small text-muted">{{ $story->language }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark border rounded-pill">{{ $story->genre }}</span></td>
                                <td>
                                    @if($story->status === 'published')
                                        <span class="badge bg-success-subtle text-success rounded-pill px-3">Published</span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3">Draft</span>
                                    @endif
                                    @if($story->is_completed)
                                        <span class="badge bg-primary-subtle text-primary rounded-pill ms-1">Completed</span>
                                    @endif
                                </td>
                                <td class="small">{{ $story->published_chapters_count }} / {{ $story->chapters_count }}</td>
                                <td class="small">{{ number_format($story->views_count) }}</td>
                                <td class="small text-muted">{{ $story->updated_at->diffForHumans() }}</td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('writer.chapters.create', $story) }}" class="btn btn-sm btn-tl rounded-pill px-3" title="Add Chapter">
                                            <i class="bi bi-plus-lg"></i> Chapter
                                        </a>
                                        <a href="{{ route('writer.stories.edit', $story) }}" class="btn btn-sm btn-outline-secondary rounded-pill" title="Edit Story">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="{{ route('stories.show', $story) }}" class="btn btn-sm btn-outline-dark rounded-pill" title="Preview">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <form method="POST" action="{{ route('writer.stories.destroy', $story) }}" onsubmit="return confirm('Delete this story and all its chapters?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
