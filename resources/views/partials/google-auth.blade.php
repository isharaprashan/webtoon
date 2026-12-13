{{-- "Continue with Google" + OR divider. $label: button text. --}}
@php($return = request('return'))
<div class="tl-oauth">
    <a href="{{ route('auth.google.redirect', array_filter(['return' => is_string($return) && str_starts_with($return, '/') && ! str_starts_with($return, '//') ? $return : null])) }}"
       class="btn btn-google btn-lg rounded-pill w-100" data-google-auth>
        <span class="btn-google-icon" aria-hidden="true">
            <svg viewBox="0 0 48 48" width="20" height="20" focusable="false">
                <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/>
                <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
                <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
                <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/>
            </svg>
        </span>
        <span class="spinner-border spinner-border-sm btn-google-spinner" role="status" aria-hidden="true"></span>
        <span class="btn-google-label">{{ $label ?? 'Continue with Google' }}</span>
    </a>
    <div class="tl-or-divider" role="separator"><span>OR</span></div>
</div>

@once
@push('scripts')
<script>
(function () {
    document.querySelectorAll('[data-google-auth]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            if (btn.classList.contains('is-loading')) { e.preventDefault(); return; }
            btn.classList.add('is-loading');
            btn.setAttribute('aria-busy', 'true');
            btn.querySelector('.btn-google-label').textContent = 'Connecting to Google…';
        });
    });
    // Coming back with the browser's Back button (after cancelling at Google) must not leave the button stuck.
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('[data-google-auth].is-loading').forEach(function (btn) {
            btn.classList.remove('is-loading');
            btn.removeAttribute('aria-busy');
            btn.querySelector('.btn-google-label').textContent = btn.dataset.label;
        });
    });
    document.querySelectorAll('[data-google-auth]').forEach(function (btn) {
        btn.dataset.label = btn.querySelector('.btn-google-label').textContent;
    });
})();
</script>
@endpush
@endonce
