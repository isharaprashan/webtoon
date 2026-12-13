@extends('admin.layout')

@section('title', 'Comments')
@section('subtitle', 'Moderate reader comments across all stories')

@section('content')
<div class="tl-panel mb-3">
    <form class="tl-filter-bar" method="GET">
        <div class="tl-search">
            <i class="bi bi-search"></i>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search text, user or story…" aria-label="Search comments">
        </div>
        <button class="btn btn-tl rounded-pill px-4">Search</button>
    </form>
</div>

<div class="d-flex flex-column gap-2">
    @forelse($comments as $c)
        <article class="tl-panel tl-mod-comment">
            <span class="tl-avatar tl-avatar-sm">{{ $c->user->initial ?? '?' }}</span>
            <div class="min-w-0 flex-grow-1">
                <div class="small mb-1">
                    <strong>{{ $c->user->name ?? 'Deleted user' }}</strong>
                    <span class="text-muted">{{ $c->user ? '@'.$c->user->username : '' }}</span>
                    @if(($c->user->status ?? null) === 'banned')<span class="badge text-bg-danger rounded-pill ms-1">Banned</span>@endif
                    <span class="text-muted">· on</span>
                    @if($c->story)
                        <a href="{{ route('stories.show', $c->story) }}#reviews" target="_blank" class="text-tl text-decoration-none">{{ Str::limit($c->story->title, 40) }}</a>
                    @endif
                    <span class="text-muted">· {{ $c->created_at?->diffForHumans() }}</span>
                </div>
                <p class="mb-0 tl-mod-body">{{ $c->body }}</p>
            </div>
            <form method="POST" action="{{ route('admin.comments.destroy', $c) }}" data-confirm="Delete this comment? This cannot be undone.">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger rounded-pill"><i class="bi bi-trash me-1"></i><span class="d-none d-sm-inline">Delete</span></button>
            </form>
        </article>
    @empty
        <div class="tl-panel text-center text-muted py-5">No comments{{ request('q') ? ' match your search' : ' yet' }}.</div>
    @endforelse
</div>
<div class="mt-3">{{ $comments->links() }}</div>
@endsection
