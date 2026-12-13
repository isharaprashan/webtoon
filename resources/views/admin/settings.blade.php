@extends('admin.layout')

@section('title', 'Site Settings')
@section('subtitle', 'Branding, home page and site status. Saved to the database and applied to the public site right away.')

@section('content')
@php($s = $settings)
<form method="POST" action="{{ route('admin.settings.update') }}" class="row g-3" data-settings-form>
    @csrf
    <div class="col-xl-8 d-flex flex-column gap-3">
        <section class="tl-panel">
            <div class="tl-panel-head"><h2><i class="bi bi-type me-2 text-tl"></i>Identity</h2></div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold" for="site_name">Site name</label>
                    <input id="site_name" name="site_name" class="form-control" maxlength="60" required value="{{ old('site_name', $s->site_name) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold" for="contact_email">Contact email</label>
                    <input id="contact_email" name="contact_email" type="email" class="form-control" value="{{ old('contact_email', $s->contact_email) }}" placeholder="hello@example.com">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold" for="tagline">Tagline <span class="text-muted fw-normal">(browser description)</span></label>
                    <input id="tagline" name="tagline" class="form-control" maxlength="160" value="{{ old('tagline', $s->tagline) }}">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold" for="footer_text">Footer text</label>
                    <input id="footer_text" name="footer_text" class="form-control" maxlength="300" value="{{ old('footer_text', $s->footer_text) }}">
                </div>
            </div>
        </section>

        <section class="tl-panel">
            <div class="tl-panel-head"><h2><i class="bi bi-image me-2 text-tl"></i>Logo &amp; favicon</h2></div>
            <div class="row g-3">
                @foreach(['logo' => ['Logo', $s->logo_url, 'JPG, PNG, WEBP or GIF · up to 5 MB · square works best', 'image/png,image/jpeg,image/webp,image/gif'],
                          'favicon' => ['Favicon', $s->favicon_path ? $s->favicon_url : null, 'PNG, ICO, JPG or WEBP · up to 5 MB · 64×64 or larger. Falls back to the logo.', 'image/png,image/x-icon,image/vnd.microsoft.icon,image/jpeg,image/webp,image/gif']] as $field => [$label, $url, $hint, $accept])
                    <div class="col-md-6">
                        <span class="form-label small fw-semibold d-block">{{ $label }}</span>
                        <div class="tl-brand-upload">
                            <div class="tl-brand-preview {{ $field === 'favicon' ? 'is-favicon' : '' }}" data-preview="{{ $field }}">
                                @if($url)
                                    <img src="{{ $url }}" alt="{{ $label }} preview">
                                @elseif($field === 'favicon')
                                    <img src="{{ $s->favicon_url }}" alt="Current favicon" class="opacity-75">
                                @else
                                    <span class="tl-brand-mark"><i class="bi bi-book-half"></i></span>
                                @endif
                            </div>
                            <div class="min-w-0 flex-grow-1">
                                {{-- Uploads right away to /api/upload-image; the form then saves only the path. --}}
                                <input type="file" accept="{{ $accept }}" class="form-control form-control-sm" data-site-upload="{{ $field }}" aria-label="Upload {{ $label }}">
                                <input type="hidden" name="{{ $field }}_upload" value="{{ old($field.'_upload') }}">
                                <div class="small mt-1" data-upload-status="{{ $field }}" aria-live="polite"></div>
                                <div class="small text-muted mt-1">{{ $hint }}</div>
                                @error($field)<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                                @if($url)
                                    <div class="form-check mt-1">
                                        <input class="form-check-input" type="checkbox" name="remove_{{ $field }}" value="1" id="remove_{{ $field }}">
                                        <label class="form-check-label small" for="remove_{{ $field }}">Remove and use the default</label>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="tl-panel">
            <div class="tl-panel-head"><h2><i class="bi bi-house me-2 text-tl"></i>Home page hero</h2></div>
            <div class="mb-3">
                <label class="form-label small fw-semibold" for="hero_headline">Headline <span class="text-muted fw-normal">(the last three words are highlighted)</span></label>
                <input id="hero_headline" name="hero_headline" class="form-control" maxlength="160" value="{{ old('hero_headline', $s->hero_headline) }}">
            </div>
            <div>
                <label class="form-label small fw-semibold" for="hero_subheadline">Subheadline</label>
                <textarea id="hero_subheadline" name="hero_subheadline" class="form-control" rows="2" maxlength="300">{{ old('hero_subheadline', $s->hero_subheadline) }}</textarea>
            </div>
        </section>

        <section class="tl-panel">
            <div class="tl-panel-head">
                <div>
                    <h2><i class="bi bi-star me-2 text-tl"></i>Featured stories</h2>
                    <div class="small text-muted">Shown in the home page spotlight and the "Featured Stories" row.</div>
                </div>
                <span class="small text-muted" data-featured-count></span>
            </div>
            @if($stories->isEmpty())
                <p class="text-muted small mb-0">No published stories yet.</p>
            @else
                <div class="tl-feature-list">
                    @foreach($stories as $story)
                        <label class="tl-feature-item">
                            <input type="checkbox" class="form-check-input" name="featured[]" value="{{ $story->id }}" @checked($story->is_featured)>
                            <span class="min-w-0">
                                <span class="d-block fw-semibold small text-truncate">{{ $story->title }}</span>
                                <span class="d-block small text-muted text-truncate">by {{ $story->author->name ?? '—' }} · {{ number_format($story->views_count) }} views</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <div class="col-xl-4 d-flex flex-column gap-3">
        <section class="tl-panel" id="maintenance">
            <div class="tl-panel-head"><h2><i class="bi bi-cone-striped me-2 text-tl"></i>Maintenance mode</h2></div>
            <div class="form-check form-switch d-flex align-items-center gap-2 ps-0">
                <input class="form-check-input ms-0 mt-0 tl-switch" type="checkbox" role="switch" id="maintenance_mode" name="maintenance_mode" value="1" @checked($s->maintenance)>
                <label class="form-check-label fw-semibold" for="maintenance_mode">Show the maintenance page to visitors</label>
            </div>
            <p class="small text-muted mt-2 mb-0">Readers and authors see a "back soon" page. You stay signed in here and can still browse the site.</p>
        </section>

        <section class="tl-panel">
            <div class="tl-panel-head"><h2><i class="bi bi-share me-2 text-tl"></i>Social links</h2></div>
            @foreach(\App\Models\SiteSetting::SOCIAL as $key => [$label, $icon])
                <div class="input-group mb-2">
                    <span class="input-group-text bg-white" title="{{ $label }}"><i class="bi {{ $icon }}"></i></span>
                    <input name="{{ $key }}" type="url" class="form-control" placeholder="{{ $label }} URL" aria-label="{{ $label }} URL" value="{{ old($key, $s->{$key}) }}">
                </div>
            @endforeach
        </section>

        <div class="tl-panel tl-save-panel">
            <button class="btn btn-tl rounded-pill w-100 py-2 fw-semibold"><i class="bi bi-check2-circle me-1"></i>Save settings</button>
        </div>
    </div>
</form>

<section class="tl-panel mt-3" style="max-width: 760px;">
    <div class="tl-panel-head"><h2><i class="bi bi-shield-lock me-2 text-tl"></i>Admin password</h2></div>
    <form method="POST" action="{{ route('admin.settings.password') }}" class="row g-2 align-items-end">
        @csrf @method('PUT')
        <div class="col-md-4">
            <label class="form-label small fw-semibold" for="current_password">Current password</label>
            <input id="current_password" name="current_password" type="password" class="form-control @error('current_password', 'password') is-invalid @enderror" autocomplete="current-password" required>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold" for="new_password">New password</label>
            <input id="new_password" name="password" type="password" class="form-control @error('password', 'password') is-invalid @enderror" autocomplete="new-password" minlength="8" required>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold" for="password_confirmation">Confirm</label>
            <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required>
        </div>
        @if($errors->password->any())
            <div class="col-12 text-danger small">{{ $errors->password->first() }}</div>
        @endif
        <div class="col-12"><button class="btn btn-dark rounded-pill px-4 btn-sm">Change password</button></div>
    </form>
</section>
@endsection

@push('scripts')
<script>
    // Logo / favicon: upload immediately to /api/upload-image (folder=site), preview, keep the path.
    (function () {
        const form = document.querySelector('[data-settings-form]');
        const token = form.querySelector('input[name="_token"]').value;
        const submit = form.querySelector('button:not([type="button"])');
        let busy = 0;
        const setBusy = (d) => { busy += d; if (submit) submit.disabled = busy > 0; };

        document.querySelectorAll('[data-site-upload]').forEach((input) => {
            const field = input.dataset.siteUpload;
            const hidden = form.querySelector(`input[name="${field}_upload"]`);
            const status = document.querySelector(`[data-upload-status="${field}"]`);
            const box = document.querySelector(`[data-preview="${field}"]`);
            const say = (text, cls) => { status.className = `small mt-1 ${cls}`; status.textContent = text; };

            input.addEventListener('change', async () => {
                const file = input.files[0];
                if (!file) return;
                if (file.size > 5 * 1024 * 1024) { input.value = ''; return say('This image is larger than 5 MB.', 'text-danger'); }

                box.innerHTML = '';
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.alt = 'New upload preview';
                box.appendChild(img);

                const body = new FormData();
                body.append('image', file);
                body.append('folder', 'site');
                say('Uploading…', 'text-muted');
                setBusy(1);
                try {
                    const res = await fetch('/api/upload-image', {
                        method: 'POST', body, credentials: 'same-origin',
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Upload failed.');
                    hidden.value = data.path;
                    const remove = document.getElementById(`remove_${field}`);
                    if (remove) remove.checked = false;
                    say('Uploaded. Click “Save settings” to apply it.', 'text-success');
                } catch (e) {
                    hidden.value = '';
                    input.value = '';
                    say(e.message, 'text-danger');
                } finally {
                    setBusy(-1);
                }
            });
        });
    })();
    // Featured count
    const boxes = document.querySelectorAll('input[name="featured[]"]');
    const counter = document.querySelector('[data-featured-count]');
    const count = () => { if (counter) counter.textContent = `${[...boxes].filter((b) => b.checked).length} selected`; };
    boxes.forEach((b) => b.addEventListener('change', count));
    count();
</script>
@endpush
