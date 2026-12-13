@extends('layouts.app')

@section('title', ($story ? 'Manage: ' . $story->title : 'Create Story') . ' — Writer Studio — ToonLanka')

@section('content')
    {{-- Story details form + chapter list (resources/js/studio.jsx). Chapters are written in resources/js/chapter-editor.jsx. --}}
    <div id="studio-root" data-props="{{ json_encode($studioProps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
        <div class="container py-5 text-center text-muted">
            <div class="spinner-border text-tl mb-3" role="status"></div>
            <div>Loading Writer Studio…</div>
            <noscript><p class="mt-3">Writer Studio needs JavaScript enabled.</p></noscript>
        </div>
    </div>
@endsection

@push('scripts')
    @viteReactRefresh
    @vite('resources/js/studio.jsx')
@endpush
