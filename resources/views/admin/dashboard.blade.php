@extends('admin.layout')

@section('title', 'Dashboard')
@section('subtitle', 'Live numbers from the database · ' . now()->format('l, M j, Y'))

@section('content')
@php
    $m = $metrics;
    $tiles = [
        ['Total Site Visits', $m['visits_total'], 'bi-graph-up-arrow', number_format($m['visitors_unique']).' unique '.Str::plural('visitor', $m['visitors_unique']).' · '.number_format($m['visits_today']).' today'],
        ['Story Views', $m['story_views'], 'bi-eye', 'Story overview pages'],
        ['Chapter Views', $m['chapter_views'], 'bi-book', 'Chapter reads'],
        ['Registered Users', $m['users'], 'bi-people', '+'.number_format($m['new_users_week']).' this week · '.number_format($m['banned']).' banned'],
        ['Authors', $m['authors'], 'bi-feather', number_format($m['verified_authors']).' verified'],
        ['Stories', $m['stories'], 'bi-journal-richtext', number_format($m['stories_published']).' published'],
        ['Chapters', $m['chapters'], 'bi-file-earmark-text', number_format($m['chapters_published']).' published'],
        ['Comments & Ratings', $m['comments'] + $m['ratings'], 'bi-chat-heart', number_format($m['comments']).' '.Str::plural('comment', $m['comments']).' · '.($m['ratings'] ? $m['average_rating'].' ★ avg' : 'no ratings')],
    ];
    $maxViews = max(1, max(array_column($daily, 'views')));
    $sumViews = array_sum(array_column($daily, 'views'));
    // Round the axis top up to a "nice" number so gridlines read cleanly.
    $step = $maxViews <= 5 ? 1 : 10 ** floor(log10($maxViews));
    $axisMax = max(1, ceil($maxViews / $step) * $step);
@endphp

<div class="row row-cols-2 row-cols-xl-4 g-2 g-sm-3 mb-4">
    @foreach($tiles as [$label, $value, $icon, $hint])
        <div class="col">
            <div class="tl-stat">
                <div class="tl-stat-icon"><i class="bi {{ $icon }}"></i></div>
                <div class="min-w-0">
                    <div class="tl-stat-label">{{ $label }}</div>
                    <div class="tl-stat-value">{{ number_format($value) }}</div>
                    <div class="tl-stat-hint text-truncate" title="{{ $hint }}">{{ $hint }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-4">
    <div class="col-xl-8">
        <section class="tl-panel h-100">
            <div class="tl-panel-head">
                <div>
                    <h2>Page views · last 14 days</h2>
                    <div class="small text-muted">{{ number_format($sumViews) }} views. Hover a bar for unique visitors.</div>
                </div>
                <button type="button" class="btn btn-light border btn-sm rounded-pill" data-bs-toggle="collapse" data-bs-target="#visitsTable" aria-expanded="false" aria-controls="visitsTable">
                    <i class="bi bi-table me-1"></i>Table
                </button>
            </div>
            <div class="tl-chart" role="img" aria-label="Bar chart of daily page views for the last 14 days">
                <div class="tl-chart-grid">
                    @foreach([1, 0.5, 0] as $f)
                        <div class="tl-chart-gridline" style="bottom: {{ $f * 100 }}%"><span>{{ number_format($axisMax * $f) }}</span></div>
                    @endforeach
                </div>
                <div class="tl-chart-bars">
                    @foreach($daily as $i => $d)
                        <div class="tl-chart-col" tabindex="0" data-tip="{{ $d['label'] }}: {{ number_format($d['views']) }} views · {{ number_format($d['visitors']) }} unique">
                            <div class="tl-chart-bar {{ $d['views'] ? '' : 'empty' }}" style="height: {{ $d['views'] ? max(2, $d['views'] / $axisMax * 100) : 0 }}%"></div>
                            <span class="tl-chart-x {{ $i % 2 ? 'tl-chart-x-odd' : '' }}">{{ $d['short'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="tl-chart-tip" aria-hidden="true"></div>
            </div>
            <div class="collapse mt-3" id="visitsTable">
                <div class="table-responsive">
                    <table class="table table-sm small mb-0">
                        <thead><tr><th>Date</th><th class="text-end">Page views</th><th class="text-end">Unique visitors</th></tr></thead>
                        <tbody>
                            @foreach(array_reverse($daily) as $d)
                                <tr><td>{{ $d['label'] }}</td><td class="text-end">{{ number_format($d['views']) }}</td><td class="text-end">{{ number_format($d['visitors']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
    <div class="col-xl-4">
        <section class="tl-panel h-100">
            <div class="tl-panel-head"><h2>Top pages · 30 days</h2></div>
            @forelse($topPages as $p)
                <div class="tl-row">
                    <span class="text-truncate small" title="{{ $p->path }}"><i class="bi bi-link-45deg text-muted me-1"></i>{{ $p->path }}</span>
                    <strong class="small">{{ number_format($p->total) }}</strong>
                </div>
            @empty
                <p class="text-muted small mb-0">No visits recorded yet. Visits are logged as people browse the public site.</p>
            @endforelse
        </section>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <section class="tl-panel h-100">
            <div class="tl-panel-head"><h2>Most read stories</h2><a href="{{ route('admin.stories.index') }}" class="small text-tl text-decoration-none fw-semibold">All stories</a></div>
            @forelse($topStories as $s)
                <div class="tl-row">
                    <span class="min-w-0">
                        <a href="{{ route('stories.show', $s) }}" target="_blank" class="d-block text-truncate text-dark text-decoration-none fw-semibold small">{{ $s->title }}</a>
                        <span class="small text-muted">by {{ $s->author->name ?? '—' }} <x-verified-badge :user="$s->author" size="sm" /></span>
                    </span>
                    <span class="small text-muted text-nowrap"><i class="bi bi-eye me-1"></i>{{ number_format($s->views_count) }}</span>
                </div>
            @empty
                <p class="text-muted small mb-0">No published stories yet.</p>
            @endforelse
        </section>
    </div>
    <div class="col-lg-6">
        <section class="tl-panel h-100">
            <div class="tl-panel-head"><h2>New users</h2><a href="{{ route('admin.users.index') }}" class="small text-tl text-decoration-none fw-semibold">All users</a></div>
            @foreach($latestUsers as $u)
                <div class="tl-row">
                    <span class="d-flex align-items-center gap-2 min-w-0">
                        <span class="tl-avatar tl-avatar-sm">{{ $u->initial }}</span>
                        <span class="min-w-0">
                            <span class="d-block small fw-semibold text-truncate">{{ $u->name }} <x-verified-badge :user="$u" size="sm" /></span>
                            <span class="small text-muted">{{ '@'.$u->username }}</span>
                        </span>
                    </span>
                    <span class="d-flex align-items-center gap-2">
                        @include('admin.partials.role-badge', ['user' => $u])
                        <span class="small text-muted text-nowrap d-none d-sm-inline">{{ $u->created_at?->diffForHumans(short: true) }}</span>
                    </span>
                </div>
            @endforeach
        </section>
    </div>
    <div class="col-lg-6">
        <section class="tl-panel h-100">
            <div class="tl-panel-head"><h2>Recently created stories</h2></div>
            @forelse($latestStories as $s)
                <div class="tl-row">
                    <span class="min-w-0">
                        <span class="d-block text-truncate small fw-semibold">{{ $s->title }}</span>
                        <span class="small text-muted">by {{ $s->author->name ?? '—' }} · {{ $s->created_at?->diffForHumans() }}</span>
                    </span>
                    @include('admin.partials.status-badge', ['status' => $s->status])
                </div>
            @empty
                <p class="text-muted small mb-0">No stories yet.</p>
            @endforelse
        </section>
    </div>
    <div class="col-lg-6">
        <section class="tl-panel h-100">
            <div class="tl-panel-head"><h2>Latest comments</h2><a href="{{ route('admin.comments.index') }}" class="small text-tl text-decoration-none fw-semibold">Moderate</a></div>
            @forelse($latestComments as $c)
                <div class="tl-row align-items-start">
                    <span class="min-w-0">
                        <span class="d-block small"><strong>{{ $c->user->name ?? 'Deleted user' }}</strong> on <span class="text-muted">{{ Str::limit($c->story->title ?? '—', 30) }}</span></span>
                        <span class="d-block small text-muted text-truncate">{{ Str::limit($c->body, 90) }}</span>
                    </span>
                    <span class="small text-muted text-nowrap">{{ $c->created_at?->diffForHumans(short: true) }}</span>
                </div>
            @empty
                <p class="text-muted small mb-0">No comments yet.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Bar tooltip (hover / keyboard focus / tap)
    (() => {
        const chart = document.querySelector('.tl-chart');
        if (!chart) return;
        const tip = chart.querySelector('.tl-chart-tip');
        const show = (col) => {
            tip.textContent = col.dataset.tip;
            const c = chart.getBoundingClientRect();
            const r = col.getBoundingClientRect();
            const x = Math.min(Math.max(r.left + r.width / 2 - c.left, 70), c.width - 70);
            tip.style.left = x + 'px';
            tip.classList.add('show');
            chart.querySelectorAll('.tl-chart-col').forEach((el) => el.classList.toggle('hover', el === col));
        };
        const hide = () => {
            tip.classList.remove('show');
            chart.querySelectorAll('.tl-chart-col').forEach((el) => el.classList.remove('hover'));
        };
        chart.querySelectorAll('.tl-chart-col').forEach((col) => {
            col.addEventListener('mouseenter', () => show(col));
            col.addEventListener('focus', () => show(col));
            col.addEventListener('click', () => show(col));
        });
        chart.addEventListener('mouseleave', hide);
        chart.addEventListener('focusout', (e) => { if (!chart.contains(e.relatedTarget)) hide(); });
    })();
</script>
@endpush
