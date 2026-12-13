@extends('layouts.app')

@section('title', ($chapter ? 'Edit Chapter ' . $chapter->chapter_number : 'New Chapter') . ' — ' . $story->title . ' — ToonLanka')

@push('styles')
    {{-- Full-focus writing page: no footer below the document. --}}
    <style>.tl-footer { display: none; }</style>
@endpush

@section('content')
    {{-- Document-style chapter writing studio (resources/js/chapter-editor.jsx) --}}
    <div id="chapter-editor-root" data-props="{{ json_encode($editorProps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
        <div class="container py-5 text-center text-muted">
            <div class="spinner-border text-tl mb-3" role="status"></div>
            <div>Loading chapter editor…</div>
            <noscript><p class="mt-3">The chapter editor needs JavaScript enabled.</p></noscript>
        </div>
    </div>
@endsection

@push('scripts')
    @viteReactRefresh
    @vite('resources/js/chapter-editor.jsx')
@endpush
