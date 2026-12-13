@php($unread = Auth::user()->unreadNotifications()->count())
<div class="dropdown tl-bell" data-tl-bell>
    <button class="btn btn-light btn-sm rounded-circle border position-relative tl-bell-btn" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifications">
        <i class="bi bi-bell"></i>
        <span class="tl-bell-count {{ $unread ? '' : 'd-none' }}" data-tl-bell-count>{{ $unread > 9 ? '9+' : $unread }}</span>
    </button>
    <div class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4 p-0 mt-2 tl-bell-menu">
        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
            <strong class="small">Notifications</strong>
            <button type="button" class="btn btn-link btn-sm p-0 text-tl text-decoration-none small" data-tl-bell-readall>Mark all read</button>
        </div>
        <div class="tl-bell-list" data-tl-bell-list>
            <div class="text-center text-muted small py-4">Loading…</div>
        </div>
        <a href="{{ route('notifications.index') }}" class="d-block text-center small fw-semibold text-tl text-decoration-none py-2 border-top">See all notifications</a>
    </div>
</div>
