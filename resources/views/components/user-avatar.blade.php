@props(['user', 'size' => 'sm'])
{{-- Round profile picture, or the coloured initial when the user has none. --}}
@php($url = $user?->avatar_url)
@if($url)
    <img src="{{ $url }}" alt="" {{ $attributes->merge(['class' => 'tl-avatar tl-avatar-img tl-avatar-'.$size]) }} referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='{{ asset('images/avatar-placeholder.svg') }}'" loading="lazy">
@else
    <span {{ $attributes->merge(['class' => 'tl-avatar tl-avatar-'.$size]) }} aria-hidden="true">{{ $user?->initial ?? '?' }}</span>
@endif
