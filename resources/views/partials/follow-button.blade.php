{{-- Follow / Following toggle for an author ($block = full width). Guests are sent to log in. --}}
<button type="button" class="btn tl-toggle-btn tl-follow-btn {{ ($block ?? false) ? 'w-100 justify-content-center' : '' }} {{ $isFollowing ? 'active' : '' }}"
        aria-pressed="{{ $isFollowing ? 'true' : 'false' }}"
        data-tl-toggle data-url="{{ url('/api/authors/'.$author->username.'/follow') }}"
        data-active-label="Following" data-inactive-label="Follow Author"
        data-active-icon="bi-person-check-fill" data-inactive-icon="bi-person-plus"
        data-count-target="[data-followers-count]">
    <i class="bi {{ $isFollowing ? 'bi-person-check-fill' : 'bi-person-plus' }}"></i>
    <span data-label>{{ $isFollowing ? 'Following' : 'Follow Author' }}</span>
</button>
