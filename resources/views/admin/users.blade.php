@extends('admin.layout')

@section('title', 'Users & Authors')
@section('subtitle', 'Ban or reactivate accounts and grant the verified ✓ badge to trusted authors')

@section('content')
@php
    $filters = ['' => 'All', 'authors' => 'Authors', 'readers' => 'Readers', 'verified' => 'Verified', 'banned' => 'Banned', 'admins' => 'Admins'];
@endphp
<div class="tl-panel mb-3">
    <form class="tl-filter-bar" method="GET">
        <div class="tl-search">
            <i class="bi bi-search"></i>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, username or email…" aria-label="Search users">
        </div>
        <select name="role" class="form-select" aria-label="Filter by role" onchange="this.form.submit()">
            @foreach($filters as $value => $label)
                <option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-tl rounded-pill px-4">Search</button>
    </form>
</div>

<div class="tl-panel p-0">
    <table class="table tl-admin-table align-middle mb-0">
        <thead>
            <tr><th>User</th><th>Role</th><th class="text-center">Stories</th><th class="text-center">Followers</th><th>Joined</th><th class="text-end">Actions</th></tr>
        </thead>
        <tbody>
        @forelse($users as $u)
            <tr class="{{ $u->status === 'banned' ? 'tl-row-muted' : '' }}">
                <td data-label="User">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="tl-avatar tl-avatar-sm">{{ $u->initial }}</span>
                        <div class="min-w-0">
                            <div class="fw-semibold d-flex align-items-center gap-1">
                                @if($u->is_author)
                                    <a href="{{ route('authors.show', $u) }}" target="_blank" class="text-dark text-decoration-none text-truncate">{{ $u->name }}</a>
                                @else
                                    <span class="text-truncate">{{ $u->name }}</span>
                                @endif
                                <x-verified-badge :user="$u" />
                            </div>
                            <div class="small text-muted text-truncate">{{ '@'.$u->username }} · {{ $u->email }}</div>
                        </div>
                    </div>
                </td>
                <td data-label="Role">@include('admin.partials.role-badge', ['user' => $u])</td>
                <td data-label="Stories" class="text-md-center">{{ $u->stories_count }}</td>
                <td data-label="Followers" class="text-md-center">{{ $u->followers_count }}</td>
                <td data-label="Joined" class="small text-muted text-nowrap">{{ $u->created_at?->format('M j, Y') }}</td>
                <td data-label="Actions" class="text-md-end">
                    @unless($u->is_admin)
                        <div class="tl-actions">
                            @if($u->is_author)
                                <form method="POST" action="{{ route('admin.users.verify', $u) }}">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm rounded-pill {{ $u->is_verified ? 'btn-verified' : 'btn-outline-verified' }}" title="{{ $u->is_verified ? 'Remove verified badge' : 'Grant verified badge' }}">
                                        <i class="bi bi-patch-check{{ $u->is_verified ? '-fill' : '' }} me-1"></i>{{ $u->is_verified ? 'Verified' : 'Verify Author' }}
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.users.author', $u) }}" data-confirm="{{ $u->is_author ? 'Remove Author Mode from @'.$u->username.'? Their stories stay, but they lose access to the Writer Studio.' : 'Enable Author Mode for @'.$u->username.'?' }}">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm btn-light border rounded-pill" title="{{ $u->is_author ? 'Remove Author Mode' : 'Make author' }}">
                                    <i class="bi bi-feather me-1"></i>{{ $u->is_author ? 'Revoke author' : 'Make author' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.users.status', $u) }}" data-confirm="{{ $u->status === 'banned' ? 'Reactivate @'.$u->username.'?' : 'Ban @'.$u->username.'? They will be signed out and unable to log in.' }}">
                                @csrf @method('PATCH')
                                @if($u->status === 'banned')
                                    <button class="btn btn-sm btn-outline-success rounded-pill"><i class="bi bi-unlock me-1"></i>Activate</button>
                                @else
                                    <button class="btn btn-sm btn-outline-danger rounded-pill"><i class="bi bi-slash-circle me-1"></i>Ban</button>
                                @endif
                            </form>
                        </div>
                    @else
                        <span class="small text-muted">—</span>
                    @endunless
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-5">No users match.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
