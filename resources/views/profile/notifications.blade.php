@extends('layouts.app')

@section('title', 'Notifications — ToonLanka')

@section('content')
<div class="container py-4 py-lg-5" style="max-width: 760px;">
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3 flex-wrap">
        <h1 class="h4 fw-bold mb-0"><i class="bi bi-bell me-2 text-tl"></i>Notifications</h1>
        @if(Auth::user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button class="btn btn-light border btn-sm rounded-pill px-3"><i class="bi bi-check2-all me-1"></i>Mark all read</button>
            </form>
        @endif
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        @forelse($notifications as $n)
            <a href="{{ route('notifications.open', $n->id) }}" class="tl-bell-item tl-bell-item-lg {{ $n->read_at ? '' : 'unread' }}">
                <span class="tl-bell-icon"><i class="bi {{ ($n->data['kind'] ?? '') === 'chapter' ? 'bi-file-earmark-text' : 'bi-book' }}"></i></span>
                <span class="min-w-0">
                    <span class="d-block">{{ $textFor($n) }}</span>
                    <small class="text-muted">{{ $n->created_at->diffForHumans() }}</small>
                </span>
            </a>
        @empty
            <div class="text-center text-muted py-5 px-3">
                <i class="bi bi-bell-slash d-block fs-2 mb-2"></i>
                No notifications yet. Follow authors to hear when they publish new stories and chapters.
            </div>
        @endforelse
    </div>
    <div class="mt-3">{{ $notifications->links() }}</div>
</div>
@endsection
