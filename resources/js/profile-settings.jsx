import { useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { createApi, parseApiError, readProps } from './lib/api';
import { forgetUser, publishUser } from './lib/userSync';
import { checkImage, getImageUrl, uploadImage } from './lib/images';

const USERNAME_RE = /^[A-Za-z0-9_]{3,30}$/;
const AVATAR_MAX = 5 * 1024 * 1024;
const BIO_MAX = 500;

const toast = (message, type = 'success') => window.tlToast?.(message, type);

function FieldError({ children, id }) {
    if (!children) return null;
    return <div className="invalid-feedback d-block" id={id}>{children}</div>;
}

function PasswordInput({ id, label, value, onChange, error, autoComplete, hint }) {
    const [show, setShow] = useState(false);
    return (
        <div className="mb-3">
            <label htmlFor={id} className="form-label fw-semibold small">{label}</label>
            <div className="input-group tl-pass-group">
                <input
                    id={id}
                    type={show ? 'text' : 'password'}
                    className={`form-control ${error ? 'is-invalid' : ''}`}
                    value={value}
                    onChange={(e) => onChange(e.target.value)}
                    autoComplete={autoComplete}
                    aria-invalid={!!error}
                    aria-describedby={error ? `${id}-err` : undefined}
                />
                <button type="button" className="btn tl-pass-eye" onClick={() => setShow((s) => !s)} aria-label={show ? 'Hide password' : 'Show password'} aria-pressed={show}>
                    <i className={`bi ${show ? 'bi-eye-slash' : 'bi-eye'}`} />
                </button>
            </div>
            {error ? <FieldError id={`${id}-err`}>{error}</FieldError> : hint ? <div className="form-text">{hint}</div> : null}
        </div>
    );
}

/* ---------------- Section 1: profile information & picture ---------------- */
function ProfileCard({ api, user, onSaved }) {
    const [name, setName] = useState(user.name || '');
    const [username, setUsername] = useState(user.username || '');
    const [bio, setBio] = useState(user.bio || '');
    const [preview, setPreview] = useState(null); // blob: URL of the picked file
    const [uploaded, setUploaded] = useState(null); // { path, url } from /api/upload-image
    const [uploading, setUploading] = useState(false);
    const [removePhoto, setRemovePhoto] = useState(false);
    const [errors, setErrors] = useState({});
    const [busy, setBusy] = useState(false);
    const [check, setCheck] = useState({ state: 'idle', message: '' });
    const fileRef = useRef(null);

    // Release the blob preview when it is replaced.
    useEffect(() => () => { if (preview) URL.revokeObjectURL(preview); }, [preview]);

    // Live username check (debounced).
    useEffect(() => {
        const u = username.trim();
        if (u === user.username) return setCheck({ state: 'idle', message: '' });
        if (!USERNAME_RE.test(u)) {
            return setCheck({ state: 'invalid', message: u.length < 3 ? 'At least 3 characters.' : 'Use 3–30 letters, numbers or underscores (no spaces).' });
        }
        setCheck({ state: 'checking', message: 'Checking…' });
        const ctrl = new AbortController();
        const t = setTimeout(() => {
            api.get('/profile/username-check', { params: { username: u }, signal: ctrl.signal })
                .then(({ data }) => setCheck(data.available ? { state: 'ok', message: `@${u} is available` } : { state: 'taken', message: data.message }))
                .catch((e) => { if (e?.name !== 'CanceledError') setCheck({ state: 'idle', message: '' }); });
        }, 400);
        return () => { clearTimeout(t); ctrl.abort(); };
    }, [username, user.username, api]);

    const shownAvatar = preview || (removePhoto ? null : getImageUrl(user.avatar_url));
    const [brokenSrc, setBrokenSrc] = useState(null);
    const initial = (name.trim() || username || '?').charAt(0).toUpperCase();
    const dirty = name !== (user.name || '') || username !== user.username || bio !== (user.bio || '') || !!uploaded || removePhoto;
    const usernameError = errors.username || (['invalid', 'taken'].includes(check.state) ? check.message : '');

    // Step 1: upload the photo right away (POST /api/upload-image) and keep its path.
    const pickFile = async (e) => {
        const f = e.target.files?.[0];
        e.target.value = '';
        if (!f) return;
        const problem = checkImage(f, AVATAR_MAX);
        if (problem) return setErrors((x) => ({ ...x, avatar: problem }));
        setErrors((x) => ({ ...x, avatar: '' }));
        setRemovePhoto(false);
        setPreview(URL.createObjectURL(f));
        setUploaded(null);
        setUploading(true);
        try {
            const data = await uploadImage(api, f, 'avatars');
            setUploaded({ path: data.path, url: data.url });
        } catch (err) {
            setPreview(null);
            const { message } = parseApiError(err, 'Photo upload failed.');
            setErrors((x) => ({ ...x, avatar: message }));
        } finally {
            setUploading(false);
        }
    };

    const removeAvatar = () => {
        setPreview(null);
        setUploaded(null);
        setRemovePhoto(!!user.avatar_url);
        setErrors((x) => ({ ...x, avatar: '' }));
    };

    const submit = async (e) => {
        e.preventDefault();
        if (busy || uploading || ['invalid', 'taken', 'checking'].includes(check.state)) return;
        setBusy(true);
        setErrors({});
        // Step 2: plain JSON with the uploaded photo's path.
        const payload = { name: name.trim(), username: username.trim(), bio };
        if (uploaded) payload.avatar = uploaded.path;
        else if (removePhoto) payload.avatar = null;
        try {
            const { data } = await api.post('/profile/update', payload);
            setUploaded(null);
            setPreview(null);
            setRemovePhoto(false);
            setName(data.user.name);
            setUsername(data.user.username);
            setBio(data.user.bio || '');
            onSaved(data.user);
            toast('Profile saved! Your new details are live.');
        } catch (err) {
            const { message, fields } = parseApiError(err, 'Could not save your profile.');
            setErrors(Object.fromEntries(Object.entries(fields).map(([k, v]) => [k, [].concat(v)[0]])));
            toast(message, 'error');
        } finally {
            setBusy(false);
        }
    };

    return (
        <section className="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4" aria-labelledby="ps-profile-h">
            <h2 id="ps-profile-h" className="h5 fw-bold mb-1"><i className="bi bi-person-vcard me-2 text-tl" />Profile Information</h2>
            <p className="small text-muted mb-4">This is how readers see you on comments, your profile and author pages.</p>

            <form onSubmit={submit} noValidate>
                <div className="tl-ps-avatar-row mb-4">
                    <div className="tl-ps-avatar">
                        {shownAvatar && brokenSrc !== shownAvatar
                            ? <img src={shownAvatar} alt="" referrerPolicy="no-referrer" onError={() => setBrokenSrc(shownAvatar)} />
                            : <span aria-hidden="true">{initial}</span>}
                        {uploading && <span className="tl-ps-avatar-busy" role="status" aria-label="Uploading photo"><span className="spinner-border spinner-border-sm" /></span>}
                        <button type="button" className="tl-ps-avatar-cam" onClick={() => fileRef.current?.click()} aria-label="Change profile picture">
                            <i className="bi bi-camera-fill" />
                        </button>
                    </div>
                    <div className="min-w-0">
                        <div className="fw-semibold mb-1">Profile picture</div>
                        <div className="small text-muted mb-2">JPG, PNG, WEBP or GIF, up to 5 MB. A square picture looks best.</div>
                        <div className="d-flex flex-wrap gap-2">
                            <button type="button" className="btn btn-outline-tl btn-sm rounded-pill px-3" onClick={() => fileRef.current?.click()} disabled={uploading}>
                                <i className="bi bi-upload me-1" />{uploading ? 'Uploading…' : 'Change Photo'}
                            </button>
                            {shownAvatar && !uploading && (
                                <button type="button" className="btn btn-light border btn-sm rounded-pill px-3" onClick={removeAvatar}>
                                    <i className="bi bi-trash3 me-1" />Remove Photo
                                </button>
                            )}
                        </div>
                        {uploaded && <div className="small text-tl mt-2"><i className="bi bi-check-circle me-1" />Photo uploaded. Save to apply it.</div>}
                        {removePhoto && !uploaded && <div className="small text-muted mt-2"><i className="bi bi-info-circle me-1" />Photo will be removed when you save.</div>}
                        <FieldError>{errors.avatar}</FieldError>
                    </div>
                    <input ref={fileRef} type="file" accept="image/png,image/jpeg,image/webp,image/gif" className="d-none" onChange={pickFile} />
                </div>

                <div className="row g-3">
                    <div className="col-md-6">
                        <label htmlFor="ps-name" className="form-label fw-semibold small">Display Name</label>
                        <input id="ps-name" className={`form-control ${errors.name ? 'is-invalid' : ''}`} value={name} maxLength={100}
                            onChange={(e) => setName(e.target.value)} autoComplete="name" required />
                        <FieldError>{errors.name}</FieldError>
                    </div>
                    <div className="col-md-6">
                        <label htmlFor="ps-username" className="form-label fw-semibold small">Username</label>
                        <div className="input-group has-validation">
                            <span className="input-group-text bg-light">@</span>
                            <input id="ps-username" className={`form-control ${usernameError ? 'is-invalid' : check.state === 'ok' ? 'is-valid' : ''}`}
                                value={username} maxLength={30} autoComplete="username" spellCheck={false}
                                onChange={(e) => { setUsername(e.target.value.replace(/\s/g, '')); setErrors((x) => ({ ...x, username: '' })); }}
                                aria-describedby="ps-username-help" />
                        </div>
                        <div id="ps-username-help" className={`small mt-1 ${usernameError ? 'text-danger' : check.state === 'ok' ? 'text-success' : 'text-muted'}`} aria-live="polite">
                            {usernameError || (check.state === 'checking' || check.state === 'ok'
                                ? check.message
                                : <>Your handle: <strong className="text-dark">@{username || 'username'}</strong></>)}
                        </div>
                    </div>
                    <div className="col-12">
                        <label className="form-label fw-semibold small" htmlFor="ps-email">Email</label>
                        <div className="tl-ps-email">
                            <i className="bi bi-envelope text-muted" />
                            <span id="ps-email" className="text-truncate">{user.email}</span>
                            <span className="ms-auto d-flex flex-wrap gap-1 justify-content-end">
                                {user.google_linked && <span className="badge rounded-pill text-bg-light border"><i className="bi bi-google me-1" />Google</span>}
                                {user.email_verified
                                    ? <span className="badge rounded-pill bg-success-subtle text-success-emphasis"><i className="bi bi-check-circle-fill me-1" />Verified</span>
                                    : <span className="badge rounded-pill bg-warning-subtle text-warning-emphasis">Not verified</span>}
                            </span>
                        </div>
                        <div className="form-text">Your email can't be changed here and is never shown publicly.</div>
                    </div>
                    <div className="col-12">
                        <label htmlFor="ps-bio" className="form-label fw-semibold small">Short Bio</label>
                        <textarea id="ps-bio" rows="3" className={`form-control ${errors.bio ? 'is-invalid' : ''}`} maxLength={BIO_MAX}
                            placeholder="A line or two about you and the stories you love…" value={bio} onChange={(e) => setBio(e.target.value)} />
                        <div className="d-flex justify-content-between">
                            <FieldError>{errors.bio}</FieldError>
                            <span className="form-text ms-auto">{bio.length}/{BIO_MAX}</span>
                        </div>
                    </div>
                </div>

                <div className="d-flex flex-column flex-sm-row justify-content-end gap-2 mt-4">
                    <button type="submit" className="btn btn-tl rounded-pill px-4" disabled={busy || uploading || !dirty || ['invalid', 'taken', 'checking'].includes(check.state)}>
                        {busy ? <span className="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true" /> : <i className="bi bi-check2 me-1" />}
                        {busy ? 'Saving…' : 'Save Profile Changes'}
                    </button>
                </div>
            </form>
        </section>
    );
}

/* ---------------- Section 2: password ---------------- */
function PasswordCard({ api, user, onSaved }) {
    const [current, setCurrent] = useState('');
    const [next, setNext] = useState('');
    const [confirm, setConfirm] = useState('');
    const [errors, setErrors] = useState({});
    const [busy, setBusy] = useState(false);

    const mismatch = confirm.length > 0 && next !== confirm ? 'The new passwords do not match.' : '';
    const tooShort = next.length > 0 && next.length < 8 ? 'Use at least 8 characters.' : '';

    const submit = async (e) => {
        e.preventDefault();
        if (busy || mismatch || tooShort) return;
        setBusy(true);
        setErrors({});
        try {
            const { data } = await api.post('/profile/password', {
                current_password: user.has_password ? current : undefined,
                new_password: next,
                new_password_confirmation: confirm,
            });
            setCurrent(''); setNext(''); setConfirm('');
            onSaved(data.user);
            toast(data.message);
        } catch (err) {
            const { message, fields } = parseApiError(err, 'Could not update your password.');
            setErrors(Object.fromEntries(Object.entries(fields).map(([k, v]) => [k, [].concat(v)[0]])));
            toast(message, 'error');
        } finally {
            setBusy(false);
        }
    };

    const ready = next.length >= 8 && next === confirm && (!user.has_password || current.length > 0);

    return (
        <section className="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4" aria-labelledby="ps-pass-h">
            <h2 id="ps-pass-h" className="h5 fw-bold mb-1"><i className="bi bi-shield-lock me-2 text-tl" />Security &amp; Password</h2>
            {user.has_password ? (
                <p className="small text-muted mb-4">Changing your password signs you out on other devices.</p>
            ) : (
                <div className="alert alert-light border small mb-4 d-flex gap-2">
                    <i className="bi bi-google" />
                    <div>You sign in with Google and have no ToonLanka password yet. Set one to also log in with your email or username.</div>
                </div>
            )}
            <form onSubmit={submit} noValidate>
                {/* Hidden username helps password managers save the right account. */}
                <input type="text" name="username" autoComplete="username" value={user.username} readOnly hidden />
                {user.has_password && (
                    <PasswordInput id="ps-current" label="Current Password" value={current} onChange={setCurrent} error={errors.current_password} autoComplete="current-password" />
                )}
                <div className="row g-md-3">
                    <div className="col-md-6">
                        <PasswordInput id="ps-new" label="New Password" value={next} onChange={setNext} error={errors.new_password || tooShort} autoComplete="new-password" hint="At least 8 characters." />
                    </div>
                    <div className="col-md-6">
                        <PasswordInput id="ps-confirm" label="Confirm New Password" value={confirm} onChange={setConfirm} error={mismatch} autoComplete="new-password" />
                    </div>
                </div>
                <div className="d-flex flex-column flex-sm-row justify-content-end">
                    <button type="submit" className="btn btn-tl rounded-pill px-4" disabled={busy || !ready}>
                        {busy ? <span className="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true" /> : <i className="bi bi-key me-1" />}
                        {busy ? 'Saving…' : user.has_password ? 'Update Password' : 'Set Password'}
                    </button>
                </div>
            </form>
        </section>
    );
}

/* ---------------- Section 3: danger zone ---------------- */
function DeleteModal({ api, user, onClose }) {
    const [typed, setTyped] = useState('');
    const [password, setPassword] = useState('');
    const [errors, setErrors] = useState({});
    const [busy, setBusy] = useState(false);
    const inputRef = useRef(null);

    useEffect(() => {
        inputRef.current?.focus();
        const onKey = (e) => e.key === 'Escape' && !busy && onClose();
        document.addEventListener('keydown', onKey);
        document.body.classList.add('modal-open');
        return () => { document.removeEventListener('keydown', onKey); document.body.classList.remove('modal-open'); };
    }, [busy, onClose]);

    const ready = typed === 'DELETE' && (!user.has_password || password.length > 0);

    const submit = async (e) => {
        e.preventDefault();
        if (!ready || busy) return;
        setBusy(true);
        setErrors({});
        try {
            const { data } = await api.delete('/profile/delete', { data: { confirm: typed, password: user.has_password ? password : undefined } });
            forgetUser();
            window.location.assign(data.redirect || '/');
        } catch (err) {
            const { message, fields } = parseApiError(err, 'Could not delete your account.');
            setErrors({ ...Object.fromEntries(Object.entries(fields).map(([k, v]) => [k, [].concat(v)[0]])), general: Object.keys(fields).length ? '' : message });
            setBusy(false);
        }
    };

    return (
        <>
            <div className="modal fade show d-block" role="dialog" aria-modal="true" aria-labelledby="ps-del-title" tabIndex={-1}
                onMouseDown={(e) => e.target === e.currentTarget && !busy && onClose()}>
                <div className="modal-dialog modal-dialog-centered">
                    <form className="modal-content rounded-4 border-0 shadow" onSubmit={submit}>
                        <div className="modal-header border-0 pb-0">
                            <h2 className="modal-title h5 fw-bold text-danger" id="ps-del-title"><i className="bi bi-exclamation-octagon me-2" />Delete your account?</h2>
                            <button type="button" className="btn-close" aria-label="Close" onClick={onClose} disabled={busy} />
                        </div>
                        <div className="modal-body">
                            <p className="small mb-3">
                                This permanently deletes <strong>@{user.username}</strong>, your profile, library, follows, ratings and comments
                                {user.is_author ? <>, and <strong>all your stories and chapters</strong></> : null}. This cannot be undone.
                            </p>
                            <label htmlFor="ps-del-confirm" className="form-label small fw-semibold">Type <code className="text-danger">DELETE</code> to confirm</label>
                            <input id="ps-del-confirm" ref={inputRef} className={`form-control mb-3 ${errors.confirm ? 'is-invalid' : ''}`} value={typed}
                                onChange={(e) => setTyped(e.target.value)} autoComplete="off" spellCheck={false} placeholder="DELETE" />
                            <FieldError>{errors.confirm}</FieldError>
                            {user.has_password && (
                                <PasswordInput id="ps-del-pass" label="Your password" value={password} onChange={setPassword} error={errors.password} autoComplete="current-password" />
                            )}
                            {errors.general && <div className="alert alert-danger small py-2 mb-0">{errors.general}</div>}
                        </div>
                        <div className="modal-footer border-0 pt-0 flex-column-reverse flex-sm-row">
                            <button type="button" className="btn btn-light border rounded-pill px-4 w-100 w-sm-auto" onClick={onClose} disabled={busy}>Cancel</button>
                            <button type="submit" className="btn btn-danger rounded-pill px-4 w-100 w-sm-auto" disabled={!ready || busy}>
                                {busy && <span className="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true" />}
                                Permanently Delete Account
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <div className="modal-backdrop fade show" />
        </>
    );
}

function DangerZone({ api, user }) {
    const [open, setOpen] = useState(false);
    return (
        <section className="card rounded-4 p-3 p-md-4 tl-danger-zone" aria-labelledby="ps-danger-h">
            <h2 id="ps-danger-h" className="h5 fw-bold text-danger mb-1"><i className="bi bi-exclamation-triangle me-2" />Danger Zone</h2>
            <p className="small text-muted mb-3">
                Deleting your account permanently removes your profile, saved stories, follows, ratings and comments
                {user.is_author ? ', plus every story and chapter you have written' : ''}. There is no undo.
            </p>
            {user.is_admin ? (
                <div className="small text-muted"><i className="bi bi-lock me-1" />Admin accounts can't be deleted here. Ask another admin to remove it from the admin panel.</div>
            ) : (
                <div>
                    <button type="button" className="btn btn-outline-danger rounded-pill px-4" onClick={() => setOpen(true)}>
                        <i className="bi bi-trash3 me-1" />Delete My Account
                    </button>
                </div>
            )}
            {open && <DeleteModal api={api} user={user} onClose={() => setOpen(false)} />}
        </section>
    );
}

function ProfileSettings({ props }) {
    const api = useMemo(() => createApi(props.urls.api), [props.urls.api]);
    const [user, setUser] = useState(props.user);

    const saved = (u) => {
        setUser(u);
        publishUser(u);
    };

    return (
        <>
            <ProfileCard api={api} user={user} onSaved={saved} />
            <PasswordCard api={api} user={user} onSaved={saved} />
            <DangerZone api={api} user={user} />
        </>
    );
}

const el = document.getElementById('profile-settings-root');
if (el) {
    createRoot(el).render(<ProfileSettings props={readProps(el)} />);
}
