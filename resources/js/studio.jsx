import { StrictMode, useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import CoverUpload from './studio/CoverUpload';
import ChapterList from './studio/ChapterList';
import { createApi, parseApiError, readProps } from './lib/api';
import { uploadImage } from './lib/images';
import { LANGS } from './lib/story';

const TABS = {
    en: { label: 'English', titlePh: 'Give your story a title', summaryPh: 'What is your story about? This appears on story cards and the story page…' },
    si: { label: 'සිංහල', titlePh: 'ඔබේ කතාවට මාතෘකාවක් දෙන්න', summaryPh: 'ඔබේ කතාව ගැන කෙටි හැඳින්වීමක්…' },
};
const SUMMARY_MAX = 1000;

function fromStory(story) {
    return {
        title_en: story?.title_en || '',
        title_si: story?.title_si || '',
        summary_en: story?.summary_en || '',
        summary_si: story?.summary_si || '',
        category_id: story?.category_id || '',
        tags: (story?.tags || []).join(', '),
        cover_image: story?.cover_image || null,
        cover_url: story?.cover_url || null,
        is_completed: !!story?.is_completed,
    };
}

/**
 * Step 1 (create) and step 2 (manage) of the publishing workflow:
 * story details on top, the chapter table of contents below.
 */
function Studio({ story: initialStory, chapters: initialChapters = [], categories, urls }) {
    const api = useMemo(() => createApi(urls.api), [urls.api]);
    const [story, setStory] = useState(initialStory);
    const [form, setForm] = useState(() => fromStory(initialStory));
    // Sinhala first, unless an existing story only has English.
    const [tab, setTab] = useState(() => (initialStory?.title_en && !initialStory?.title_si ? 'en' : 'si'));
    const [saving, setSaving] = useState(null); // 'draft' | 'published' | null
    const [errors, setErrors] = useState({ message: '', fields: {} });
    const [toast, setToast] = useState(null);
    const [dirty, setDirty] = useState(false);
    const [savedAt, setSavedAt] = useState(initialStory?.updated_at ? new Date(initialStory.updated_at) : null);
    const [chapters, setChapters] = useState(initialChapters);
    const toastTimer = useRef(null);
    const dirtyRef = useRef(false);
    dirtyRef.current = dirty;

    const isNew = !story;
    const status = story?.status || 'draft';
    const isPublished = status === 'published';
    const publishedChapters = chapters.filter((c) => c.status === 'published').length;

    const update = (patch) => {
        setForm((f) => ({ ...f, ...patch }));
        setDirty(true);
    };
    const field = (name) => (e) => update({ [name]: e.target.value });

    const flash = useCallback((message, type = 'success', link = null) => {
        clearTimeout(toastTimer.current);
        setToast({ message, type, link });
        toastTimer.current = setTimeout(() => setToast(null), 5000);
    }, []);
    const showError = useCallback((message) => flash(message, 'danger'), [flash]);

    // Step 1 of 2: the cover goes to POST /api/upload-image; Save then sends only its path as JSON.
    const upload = useCallback(async (file, onProgress) => {
        try {
            return await uploadImage(api, file, 'covers', onProgress);
        } catch (err) {
            throw new Error(parseApiError(err, 'Image upload failed.').message);
        }
    }, [api]);

    // Sticky action bar sits just below the site navbar.
    useEffect(() => {
        const nav = document.querySelector('.tl-navbar');
        const setH = () => nav && document.documentElement.style.setProperty('--tl-nav-h', `${nav.offsetHeight}px`);
        setH();
        window.addEventListener('resize', setH);
        return () => window.removeEventListener('resize', setH);
    }, []);

    // Arrived here right after creating the story.
    useEffect(() => {
        const url = new URL(window.location.href);
        if (url.searchParams.get('created')) {
            flash('Story created! Now add your first chapter.');
            url.searchParams.delete('created');
            history.replaceState(history.state, '', url);
        }
    }, [flash]);

    useEffect(() => {
        const handler = (e) => {
            if (!dirtyRef.current) return;
            e.preventDefault();
            e.returnValue = '';
        };
        window.addEventListener('beforeunload', handler);
        return () => window.removeEventListener('beforeunload', handler);
    }, []);

    /** Client-side mirror of the API rules. */
    const validate = (target) => {
        const fields = {};
        if (!form.title_en.trim() && !form.title_si.trim()) fields.title = ['Give your story a title (English or Sinhala).'];
        LANGS.forEach((l) => {
            if (form[`summary_${l}`].trim() && !form[`title_${l}`].trim()) {
                const name = l === 'en' ? 'English' : 'Sinhala';
                fields[`title_${l}`] = [`Add a ${name} title to go with the ${name} description.`];
            }
        });
        if (target === 'published' && !form.category_id) fields.category_id = ['Choose a genre before publishing.'];
        return fields;
    };

    const save = async (target) => {
        const fields = validate(target);
        if (Object.keys(fields).length) {
            setErrors({ message: Object.values(fields).flat().join(' '), fields });
            const badLang = LANGS.find((l) => fields[`title_${l}`]);
            if (badLang) setTab(badLang);
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }

        setSaving(target);
        setErrors({ message: '', fields: {} });
        const payload = {
            title_en: form.title_en, title_si: form.title_si,
            summary_en: form.summary_en, summary_si: form.summary_si,
            category_id: form.category_id || null,
            tags: form.tags,
            cover_image: form.cover_image,
            is_completed: form.is_completed,
            status: target,
        };

        try {
            const { data } = story
                ? await api.put(`/stories/${story.slug}`, payload)
                : await api.post('/stories', payload);

            setDirty(false);
            dirtyRef.current = false;

            // Step 1 done: continue on the Manage Story page, where chapters are added.
            if (!story) {
                window.location.assign(`${data.urls.edit}?created=1`);
                return;
            }

            setStory(data.story);
            setSavedAt(new Date());
            if (target === 'published' && !isPublished) {
                flash(publishedChapters ? 'Story published! 🎉' : 'Story published. Publish a chapter so readers have something to read.', 'success', data.urls.view);
            } else if (target === 'draft' && isPublished) {
                flash('Story unpublished. It is now a draft only you can see.');
            } else {
                flash('Story details saved.');
            }
        } catch (err) {
            setErrors(parseApiError(err));
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } finally {
            setSaving(null);
        }
    };

    // Ctrl/Cmd + S saves without changing the publish status.
    useEffect(() => {
        const onKey = (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                e.preventDefault();
                if (!saving) save(status);
            }
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    });

    const deleteChapter = async (chapter) => {
        try {
            await api.delete(`/stories/${story.slug}/chapters/${chapter.id}`);
            setChapters((list) => list.filter((c) => c.id !== chapter.id).map((c, i) => ({ ...c, chapter_number: i + 1 })));
            flash(`Chapter ${chapter.chapter_number} deleted.`);
        } catch (err) {
            showError(parseApiError(err, 'Could not delete the chapter.').message);
        }
    };

    const fe = errors.fields;
    const tagList = form.tags.split(',').map((t) => t.trim()).filter(Boolean);

    return (
        <div className="tl-studio">
            {/* Top action bar */}
            <div className="tl-studio-bar">
                <div className="container tl-studio-bar-inner">
                    <a href={urls.dashboard} className="tl-studio-back" title="Back to Dashboard">
                        <i className="bi bi-arrow-left" /><span className="d-none d-lg-inline">Dashboard</span>
                    </a>
                    <div className="tl-chapter-indicator min-w-0">
                        <div className="tl-chapter-indicator-story text-truncate">{isNew ? 'Create Story' : 'Manage Story'}</div>
                        <div className="tl-chapter-indicator-meta">
                            {isNew
                                ? <span>Step 1 of 2 · Story details</span>
                                : <span className={`tl-dot-status ${isPublished ? 'published' : ''}`}>{isPublished ? 'Published' : 'Draft'}</span>}
                            {!isNew && (
                                <span className="d-none d-md-inline">
                                    {dirty ? 'Unsaved changes' : savedAt ? `Saved ${savedAt.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}` : ''}
                                </span>
                            )}
                        </div>
                    </div>
                    <div className="tl-studio-actions">
                        {isNew ? (
                            <button type="button" className="btn btn-tl rounded-pill btn-sm" disabled={!!saving} onClick={() => save('draft')}>
                                {saving ? <span className="spinner-border spinner-border-sm" /> : <i className="bi bi-check2" />}
                                <span className="ms-1">Create Story</span>
                            </button>
                        ) : (
                            <>
                                {isPublished && urls.view && (
                                    <a href={urls.view} className="btn btn-light border rounded-pill btn-sm" title="View story">
                                        <i className="bi bi-box-arrow-up-right" /><span className="d-none d-md-inline ms-1">View</span>
                                    </a>
                                )}
                                <button type="button" className="btn btn-outline-tl rounded-pill btn-sm" disabled={!!saving} onClick={() => save(status)} title="Save story details">
                                    {saving === status ? <span className="spinner-border spinner-border-sm" /> : <i className="bi bi-save" />}
                                    <span className="ms-1">Save</span>
                                </button>
                                {isPublished ? (
                                    <button type="button" className="btn btn-light border rounded-pill btn-sm" disabled={!!saving} onClick={() => save('draft')} title="Unpublish (make a draft)">
                                        {saving === 'draft' ? <span className="spinner-border spinner-border-sm" /> : <i className="bi bi-eye-slash" />}
                                        <span className="ms-1">Unpublish</span>
                                    </button>
                                ) : (
                                    <button type="button" className="btn btn-tl rounded-pill btn-sm" disabled={!!saving} onClick={() => save('published')}>
                                        {saving === 'published' ? <span className="spinner-border spinner-border-sm" /> : <i className="bi bi-send" />}
                                        <span className="ms-1">Publish<span className="d-none d-md-inline"> Story</span></span>
                                    </button>
                                )}
                            </>
                        )}
                    </div>
                </div>
            </div>

            <div className="container tl-manage py-4">
                {errors.message && (
                    <div className="alert alert-danger border-0 shadow-sm rounded-3 d-flex gap-2" role="alert">
                        <i className="bi bi-exclamation-triangle-fill" />
                        <div>{errors.message}</div>
                    </div>
                )}

                {/* ---- Story details ---- */}
                <section className="card border-0 shadow-sm rounded-4 tl-studio-card mb-4" aria-labelledby="details-heading">
                    <div className="tl-section-head">
                        <div className="min-w-0">
                            <h1 className="h5 fw-bold mb-0" id="details-heading">
                                <i className="bi bi-journal-richtext me-2 text-tl" />Story Details
                            </h1>
                            <small className="text-muted">
                                {isNew ? 'Start with the basics. You will add chapters on the next step.' : 'Everything readers see before they open a chapter.'}
                            </small>
                        </div>
                    </div>

                    <div className="row g-0">
                        <div className="col-lg-7 tl-details-main">
                            <div className="tl-lang-tabs tl-lang-tabs-inline" role="tablist" aria-label="Details language">
                                {LANGS.map((l) => (
                                    <button key={l} type="button" role="tab" lang={l} aria-selected={tab === l}
                                        className={`tl-lang-tab ${tab === l ? 'active' : ''} ${fe[`title_${l}`] ? 'has-error' : ''}`}
                                        onClick={() => setTab(l)}>
                                        {TABS[l].label}
                                        {form[`title_${l}`].trim() && <i className="bi bi-check-circle-fill text-success ms-2" title="Has a title" />}
                                    </button>
                                ))}
                            </div>
                            <div className="p-3 p-md-4">
                                <p className="tl-studio-tip p-0 mb-3"><i className="bi bi-lightbulb me-1" />Write the title and description in English, Sinhala, or both.</p>
                                {LANGS.map((l) => (
                                    <div key={l} className={tab === l ? '' : 'd-none'} role="tabpanel">
                                        <label className="form-label fw-semibold small" htmlFor={`title_${l}`}>Story Title</label>
                                        <input id={`title_${l}`} lang={l}
                                            className={`form-control tl-studio-title ${(fe.title && !form.title_en && !form.title_si) || fe[`title_${l}`] ? 'is-invalid' : ''}`}
                                            maxLength={200} placeholder={TABS[l].titlePh} value={form[`title_${l}`]} onChange={field(`title_${l}`)} />

                                        <div className="d-flex justify-content-between align-items-end mt-3">
                                            <label className="form-label fw-semibold small mb-1" htmlFor={`summary_${l}`}>Description / Synopsis</label>
                                            <small className="text-muted">{form[`summary_${l}`].length}/{SUMMARY_MAX}</small>
                                        </div>
                                        <textarea id={`summary_${l}`} lang={l} className="form-control" rows={5} maxLength={SUMMARY_MAX}
                                            placeholder={TABS[l].summaryPh} value={form[`summary_${l}`]} onChange={field(`summary_${l}`)} />
                                    </div>
                                ))}

                                <div className="row g-3 mt-1">
                                    <div className="col-sm-6">
                                        <label className="form-label small fw-semibold" htmlFor="category">Genre / Category</label>
                                        <select id="category" className={`form-select ${fe.category_id ? 'is-invalid' : ''}`} value={form.category_id} onChange={field('category_id')}>
                                            <option value="">Choose a genre…</option>
                                            {categories.map((c) => (
                                                <option key={c.id} value={c.id}>{c.name}{c.name_si ? ` · ${c.name_si}` : ''}</option>
                                            ))}
                                        </select>
                                    </div>
                                    <div className="col-sm-6">
                                        <span className="form-label small fw-semibold d-block" id="status-label">Story Status</span>
                                        <div className="tl-segmented tl-status-toggle" role="radiogroup" aria-labelledby="status-label">
                                            <button type="button" role="radio" aria-checked={!form.is_completed} className={!form.is_completed ? 'active' : ''}
                                                onClick={() => update({ is_completed: false })}>
                                                <i className="bi bi-hourglass-split me-1" />Ongoing
                                            </button>
                                            <button type="button" role="radio" aria-checked={form.is_completed} className={form.is_completed ? 'active' : ''}
                                                onClick={() => update({ is_completed: true })}>
                                                <i className="bi bi-check2-circle me-1" />Completed
                                            </button>
                                        </div>
                                    </div>
                                    <div className="col-12">
                                        <label className="form-label small fw-semibold" htmlFor="tags">Tags</label>
                                        <input id="tags" className="form-control" placeholder="love, colombo, mystery" value={form.tags} onChange={field('tags')} />
                                        <div className="form-text">Separate tags with commas (up to 10).</div>
                                        {tagList.length > 0 && (
                                            <div className="tl-tags mt-2">
                                                {tagList.slice(0, 10).map((t, i) => <span key={`${t}-${i}`} className="tl-tag">#{t}</span>)}
                                            </div>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="col-lg-5 tl-details-side p-3 p-md-4">
                            <span className="form-label small fw-semibold d-block">Cover Image</span>
                            <CoverUpload
                                url={form.cover_url}
                                onUpload={upload}
                                onError={showError}
                                onChange={(c) => update({ cover_image: c?.path || null, cover_url: c?.url || null })}
                            />
                            {isNew && (
                                <div className="tl-next-step mt-3">
                                    <i className="bi bi-signpost-split" />
                                    <div>
                                        <strong>Next: chapters</strong>
                                        <span>After you create the story, you will add and write its chapters on the Manage Story page.</span>
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>
                </section>

                {/* ---- Chapters / table of contents ---- */}
                {isNew ? (
                    <section className="card border-0 shadow-sm rounded-4 tl-toc tl-toc-locked" aria-label="Chapters">
                        <div className="tl-section-head">
                            <div className="min-w-0">
                                <h2 className="h5 fw-bold mb-0"><i className="bi bi-list-ol me-2 text-tl" />Chapters</h2>
                                <small className="text-muted">Create the story first, then add chapters here.</small>
                            </div>
                            <button type="button" className="btn btn-tl rounded-pill btn-sm" disabled>
                                <i className="bi bi-plus-lg me-1" />Add New Chapter
                            </button>
                        </div>
                    </section>
                ) : (
                    <ChapterList chapters={chapters} lang={tab} addUrl={urls.addChapter}
                        storyPublished={isPublished} onDelete={deleteChapter} />
                )}
            </div>

            {toast && (
                <div className={`tl-toast tl-toast-${toast.type}`} role="status">
                    <i className={`bi ${toast.type === 'danger' ? 'bi-exclamation-circle' : 'bi-check-circle'} me-2`} />
                    {toast.message}
                    {toast.link && <a href={toast.link} className="ms-2 fw-bold">View story →</a>}
                </div>
            )}
        </div>
    );
}

const el = document.getElementById('studio-root');
if (el) {
    const props = readProps(el);
    createRoot(el).render(
        <StrictMode>
            <Studio {...props} />
        </StrictMode>,
    );
}
