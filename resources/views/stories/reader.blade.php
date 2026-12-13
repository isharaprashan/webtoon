@extends('layouts.app')

@php
    $langs = $chapter->availableLanguages();
    // Sinhala is the default reading language; fall back to whichever language exists.
    $lang = in_array('si', $langs, true) ? 'si' : ($langs[0] ?? 'si');
    $displayTitle = $chapter->{"title_{$lang}"} ?: $chapter->title;
@endphp

@section('title', "Chapter {$chapter->chapter_number}: {$displayTitle} — {$story->title}")

@section('content')
<div class="tl-chapter-progress" aria-hidden="true"><div id="readProgressBar"></div></div>

<div class="tl-chapter-subbar">
    <div class="container d-flex align-items-center gap-2">
        <a href="{{ route('stories.show', $story) }}" class="btn btn-light btn-sm rounded-pill border flex-shrink-0" title="Back to story">
            <i class="bi bi-arrow-left"></i><span class="d-none d-sm-inline ms-1">Story</span>
        </a>
        <label for="chapterJump" class="visually-hidden">Jump to chapter</label>
        <select id="chapterJump" class="form-select form-select-sm rounded-pill tl-chapter-jump" onchange="if (this.value) window.location.href = this.value;">
            @foreach($readerProps['chapters'] as $item)
                <option value="{{ $item['url'] }}" data-number="{{ $item['chapter_number'] }}"
                        data-title-en="{{ $item['title_en'] }}" data-title-si="{{ $item['title_si'] }}"
                        @selected($item['id'] === $chapter->id)>
                    Chapter {{ $item['chapter_number'] }}: {{ Str::limit($item['title_si'] ?: $item['title_en'], 40) }}{{ $item['status'] === 'draft' ? ' (draft)' : '' }}
                </option>
            @endforeach
        </select>
        @if($readerProps['isOwner'])
            <a href="{{ route('writer.chapters.edit', [$story, $chapter]) }}" class="btn btn-outline-tl btn-sm rounded-pill flex-shrink-0" title="Edit chapter">
                <i class="bi bi-pencil"></i><span class="d-none d-md-inline ms-1">Edit</span>
            </a>
        @endif
    </div>
</div>

<div class="container py-4 py-md-5">
    <div class="row justify-content-center">
        <div class="col-lg-9 col-xl-8">
            <div class="card border-0 shadow-sm rounded-4 p-3 p-sm-4 p-md-5">
                {{-- React chapter reader (resources/js/chapter-reader.jsx); the markup inside is the no-JS fallback. --}}
                <div id="chapter-reader-root" data-props="{{ json_encode($readerProps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
                    <article class="tl-article tl-chapter-article">
                        <div class="tl-chapter-kicker">
                            <a href="{{ route('stories.show', $story) }}" class="tl-chapter-story"><i class="bi bi-book me-1"></i>{{ $story->title }}</a>
                            <span class="badge bg-tl-soft rounded-pill px-3 py-2">Chapter {{ $chapter->chapter_number }}</span>
                        </div>
                        <h1 class="tl-article-title" lang="{{ $lang }}">{{ $displayTitle }}</h1>
                        <p class="text-muted small">by {{ $story->author->name }} &middot; {{ number_format($chapter->views_count) }} views</p>
                        <div class="tl-story-body" lang="{{ $lang }}">{!! $chapter->{"content_{$lang}"} !!}</div>
                    </article>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @viteReactRefresh
    @vite('resources/js/chapter-reader.jsx')
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const bar = document.getElementById('readProgressBar');
        const nav = document.querySelector('.tl-navbar');
        const setNav = () => nav && document.documentElement.style.setProperty('--tl-nav-h', nav.offsetHeight + 'px');
        setNav();
        window.addEventListener('resize', setNav);

        const onScroll = () => {
            const max = document.documentElement.scrollHeight - window.innerHeight;
            bar.style.width = (max > 0 ? Math.min(100, Math.max(0, (window.scrollY / max) * 100)) : 0) + '%';
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();

        // Keep the chapter list in the reader's language.
        document.addEventListener('tl:language', (e) => {
            document.querySelectorAll('#chapterJump option').forEach((o) => {
                const t = (e.detail === 'si' ? o.dataset.titleSi : o.dataset.titleEn) || o.dataset.titleEn || o.dataset.titleSi;
                const draft = o.textContent.includes('(draft)') ? ' (draft)' : '';
                o.textContent = `Chapter ${o.dataset.number}: ${t.length > 40 ? t.slice(0, 39) + '…' : t}${draft}`;
            });
        });

        // ← / → keys move between chapters.
        document.addEventListener('keydown', (e) => {
            if (document.body.classList.contains('tl-focus-open')) return;
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) return;
            const selector = { ArrowLeft: '.tl-chapter-nav-link.prev', ArrowRight: '.tl-chapter-nav-link.next:not(.done)' }[e.key];
            const link = selector && document.querySelector(selector);
            if (link) window.location.href = link.href;
        });
    });
    </script>
@endpush
