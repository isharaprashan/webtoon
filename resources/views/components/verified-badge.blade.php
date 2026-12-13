@props(['user' => null, 'size' => null])
@if($user?->is_verified)
    <span {{ $attributes->merge(['class' => 'tl-verified' . ($size ? " tl-verified-{$size}" : '')]) }} title="Verified author" aria-label="Verified author"><i class="bi bi-patch-check-fill"></i></span>
@endif
