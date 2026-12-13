{{-- Site logo + name from /admin/settings ($small for the footer). --}}
@php($small = $small ?? false)
@if($site->logo_url)
    <img src="{{ $site->logo_url }}" alt="" class="tl-brand-logo {{ $small ? 'tl-brand-logo-sm' : '' }}">
@else
    <span class="tl-brand-mark" @if($small) style="width:28px;height:28px;font-size:0.85rem;" @endif><i class="bi bi-book-half"></i></span>
@endif
@if($site->site_name === 'ToonLanka')
    <span class="{{ $small ? 'fw-bold' : 'fs-5' }} tracking-tight">Toon<span class="text-tl">Lanka</span></span>
@else
    <span class="{{ $small ? 'fw-bold' : 'fs-5' }} tracking-tight text-truncate">{{ $site->site_name }}</span>
@endif
