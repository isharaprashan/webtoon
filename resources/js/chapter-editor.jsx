import { StrictMode, useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import DocEditor from './editor/DocEditor';
import ImportWordBar from './editor/ImportWordBar';
import PreviewModal from './studio/PreviewModal';
import ChapterArticle, { storyTitle } from './components/ChapterArticle';
import { createApi, parseApiError, readProps } from './lib/api';
import { uploadImage } from './lib/images';
import { completeLanguages, hasContent, LANGS, readMinutes, wordCount } from './lib/story';

const TABS = {
    en: { label: 'English Content', short: 'English', titlePh: 'Chapter title', bodyPh: 'Start writing your chapter…' },
    si: { label: 'සිංහල අන්තර්ගතය', short: 'සිංහල', titlePh: 'පරිච්ඡේදයේ මාතෘකාව', bodyPh: 'ඔබේ පරිච්ඡේදය මෙතැනින් ලියන්න…' },
};

function fromChapter(c) {
    return {
        title_en: c?.title_en || '',
        title_si: c?.title_si || '',
        content_en: c?.content_en || '',
        content_si: c?.content_si || '',
    };
}

function ChapterEditor({ chapter: initialChapter, story, nextNumber, author, urls: initialUrls }) {
    const api = useMemo(() => createApi(initialUrls.api), [initialUrls.api]);
    const [chapter, setChapter] = useState(initialChapter);
    const [form, setForm] = useState(() => fromChapter(initialChapter));
    // Sinhala first, unless an existing chapter only has English.
    const [tab, setTab] = useState(() => (initialChapter?.title_en && !initialChapter?.title_si ? 'en' : 'si'));
    const [saving, setSaving] = useState(null);
    const [errors, setErrors] = useState({ message: '', fields: {} });
    const [toast, setToast] = useState(null);
    const [dirty, setDirty] = useState(false);
    const [savedAt, setSavedAt] = useState(initialChapter?.updated_at ? new Date(initialChapter.updated_at) : null);
    const [previewOpen, setPreviewOpen] = useState(false);
    const [urls, setUrls] = useState(initialUrls);
    const toastTimer = useRef(null);
    // Word import: remount a tab's editor (new key) to load imported HTML; `pendingImport` awaits confirmation.
    const [editorKeys, setEditorKeys] = useState({ en: 0, si: 0 });
    const [importing, setImporting] = useState(false);
    const [pendingImport, setPendingImport] = useState(null);

    const number = chapter?.chapter_number ?? nextNumber;
    const isPublished = chapter?.status === 'published';
    const complete = completeLanguages(form);

    const update = (patch) => {
        setForm((f) => ({ ...f, ...patch }));
        setDirty(true);
    };

    const flash = useCallback((message, type = 'success', link = null) => {
        clearTimeout(toastTimer.current);
        setToast({ message, type, link });
        toastTimer.current = setTimeout(() => setToast(null), 4500);
    }, []);
    const showError = useCallback((message) => flash(message, 'danger'), [flash]);

    // Inline pictures: POST /api/upload-image (folder=chapters) -> saved in public/uploads/chapters/
    const upload = useCallback(async (file) => {
        try {
            return await uploadImage(api, file, 'chapters');
        } catch (err) {
            throw new Error(parseApiError(err, 'Image upload failed.').message);
        }
    }, [api]);

    const applyImport = (lang, result, replaceTitle) => {
        const patch = { [`content_${lang}`]: result.content_html };
        if (result.title && (replaceTitle || !form[`title_${lang}`].trim())) patch[`title_${lang}`] = result.title;
        update(patch);
        setEditorKeys((k) => ({ ...k, [lang]: k[lang] + 1 }));
        setPendingImport(null);
        const skipped = result.skipped_images
            ? ` ${result.skipped_images} picture${result.skipped_images > 1 ? 's' : ''} could not be imported (use PNG or JPG).`
            : '';
        flash(`Word document imported! You can now review and edit your chapter below.${skipped}`);
        requestAnimationFrame(() => document.querySelectorAll('.tl-doc-title').forEach((t) => autoGrow({ target: t })));
    };

    const importDocx = async (file) => {
        const lang = tab;
        setImporting(true);
        try {
            const body = new FormData();
            body.append('file', file);
            const { data } = await api.post('/chapters/import-docx', body);
            const hasText = hasContent(form[`content_${lang}`]);
            const currentTitle = form[`title_${lang}`].trim();
            const titleDiffers = !!data.title && !!currentTitle && currentTitle !== data.title;
            if (hasText) {
                setPendingImport({ lang, result: data, fileName: file.name, titleDiffers, replaceTitle: true });
            } else {
                applyImport(lang, data, false); // title is filled only if this tab has none yet
            }
        } catch (err) {
            showError(parseApiError(err, 'The Word document could not be imported.').message);
        } finally {
            setImporting(false);
        }
    };

    // The action bar sticks below the site navbar; the toolbar sticks below the action bar.
    useEffect(() => {
        const nav = document.querySelector('.tl-navbar');
        const bar = document.querySelector('.tl-studio-bar');
        const setH = () => {
            const root = document.documentElement.style;
            if (nav) root.setProperty('--tl-nav-h', `${nav.offsetHeight}px`);
            if (bar) root.setProperty('--tl-bar-h', `${bar.offsetHeight}px`);
        };
        setH();
        const ro = new ResizeObserver(setH);
        if (bar) ro.observe(bar);
        window.addEventListener('resize', setH);
        return () => {
            ro.disconnect();
            window.removeEventListener('resize', setH);
        };
    }, []);

    // Title fields grow with their text; re-measure when a hidden tab becomes visible.
    useEffect(() => {
        const growAll = () => document.querySelectorAll('.tl-doc-title').forEach((t) => autoGrow({ target: t }));
        growAll();
        window.addEventListener('resize', growAll);
        return () => window.removeEventListener('resize', growAll);
    }, [tab]);

    useEffect(() => {
        const handler = (e) => {
            if (!dirty) return;
            e.preventDefault();
            e.returnValue = '';
        };
        window.addEventListener('beforeunload', handler);
        return () => window.removeEventListener('beforeunload', handler);
    }, [dirty]);

    /** Client-side mirror of the API rules. */
    const validate = (target) => {
        const fields = {};
        if (!form.title_en.trim() && !form.title_si.trim()) fields.title = ['Give this chapter a title (English or Sinhala).'];
        if (target === 'published') {
            if (!complete.length) fields.content = ['To publish, add a title and chapter content in English, Sinhala, or both.'];
            LANGS.forEach((l) => {
                const t = !!form[`title_${l}`].trim();
                const c = hasContent(form[`content_${l}`]);
                if (complete.length && t !== c) {
                    fields[`content_${l}`] = [`The ${l === 'en' ? 'English' : 'Sinhala'} version needs both a title and content, or leave both empty.`];
                }
            });
        }
        return fields;
    };

    const save = async (target) => {
        const fields = validate(target);
        if (Object.keys(fields).length) {
            setErrors({ message: Object.values(fields).flat().join(' '), fields });
            const firstLang = LANGS.find((l) => fields[`content_${l}`]);
            if (firstLang) setTab(firstLang);
            window.scrollTo({ top: 0, behavior: 'smooth' });
            return;
        }

        setSaving(target);
        setErrors({ message: '', fields: {} });
        const payload = { ...form, status: target };

        try {
            const { data } = chapter
                ? await api.put(`/stories/${story.slug}/chapters/${chapter.id}`, payload)
                : await api.post(`/stories/${story.slug}/chapters`, payload);

            setChapter(data.chapter);
            setUrls((u) => ({ ...u, view: data.urls.view }));
            setDirty(false);
            setSavedAt(new Date());
            if (!chapter) history.replaceState(null, '', data.urls.edit);
            const storyDraft = story.status !== 'published';
            flash(
                target === 'published'
                    ? (storyDraft
                        ? 'Chapter published. Readers will see it once you publish the story on Manage Story.'
                        : (isPublished ? 'Chapter updated.' : 'Chapter published! 🎉'))
                    : 'Draft saved.',
                'success',
                target === 'published' && !storyDraft ? data.urls.view : null,
            );
        } catch (err) {
            setErrors(parseApiError(err));
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } finally {
            setSaving(null);
        }
    };

    // Ctrl/Cmd + S saves (keeps a published chapter published).
    useEffect(() => {
        const onKey = (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                e.preventDefault();
                if (!saving) save(isPublished ? 'published' : 'draft');
            }
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    });

    const previewChapter = {
        ...chapter,
        ...form,
        chapter_number: number,
        status: chapter?.status || 'draft',
        published_at: chapter?.published_at || null,
    };

    const fe = errors.fields;
    const words = wordCount(form[`content_${tab}`]);
    const sTitle = storyTitle(story, tab);

    return (
        <div className="tl-studio tl-chapter-studio">
            {/* Top action bar */}
            <div className="tl-studio-bar">
                <div className="container-xl tl-studio-bar-inner">
                    <a href={urls.back} className="tl-studio-back" title="Back to Manage Story">
                        <i className="bi bi-arrow-left" /><span className="d-none d-lg-inline">Manage Story</span>
                    </a>
                    <div className="tl-chapter-indicator min-w-0">
                        <div className="tl-chapter-indicator-story text-truncate" lang={story[`title_${tab}`] ? tab : undefined}>{sTitle}</div>
                        <div className="tl-chapter-indicator-meta">
                            <span>Chapter {number}</span>
                            <span className={`tl-dot-status ${isPublished ? 'published' : ''}`}>{isPublished ? 'Published' : 'Draft'}</span>
                            <span className="d-none d-md-inline text-muted">
                                {dirty ? 'Unsaved changes' : savedAt ? `Saved ${savedAt.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}` : 'Not saved yet'}
                            </span>
                        </div>
                    </div>
                    <div className="tl-studio-actions">
                        <button type="button" className="btn btn-light border rounded-pill btn-sm" onClick={() => setPreviewOpen(true)} title="Preview">
                            <i className="bi bi-eye" /><span className="d-none d-md-inline ms-1">Preview</span>
                        </button>
                        <button type="button" className="btn btn-outline-tl rounded-pill btn-sm" disabled={!!saving} onClick={() => save('draft')}
                            title={isPublished ? 'Unpublish and keep as a draft' : 'Save Draft'}>
                            {saving === 'draft' ? <span className="spinner-border spinner-border-sm" /> : <i className="bi bi-save" />}
                            <span className="ms-1">{isPublished ? <><span className="d-none d-md-inline">Revert to </span>Draft</> : <>Save<span className="d-none d-md-inline"> Draft</span></>}</span>
                        </button>
                        <button type="button" className="btn btn-tl rounded-pill btn-sm" disabled={!!saving} onClick={() => save('published')}>
                            {saving === 'published' ? <span className="spinner-border spinner-border-sm" /> : <i className="bi bi-send" />}
                            <span className="ms-1">{isPublished ? 'Update' : <>Publish<span className="d-none d-md-inline"> Chapter</span></>}</span>
                        </button>
                    </div>
                </div>
            </div>

            <div className="tl-doc-workspace">
                <div className="tl-doc-column">
                    {errors.message && (
                        <div className="alert alert-danger border-0 shadow-sm rounded-3 d-flex gap-2 mb-3" role="alert">
                            <i className="bi bi-exclamation-triangle-fill" />
                            <div>{errors.message}</div>
                        </div>
                    )}

                    <div className="tl-doc-tabs-wrap">
                        <div className="tl-lang-tabs tl-doc-tabs" role="tablist" aria-label="Chapter language">
                            {LANGS.map((l) => (
                                <button key={l} type="button" role="tab" lang={l} aria-selected={tab === l}
                                    className={`tl-lang-tab ${tab === l ? 'active' : ''} ${fe[`content_${l}`] ? 'has-error' : ''}`}
                                    onClick={() => setTab(l)}>
                                    <span className="d-none d-sm-inline">{TABS[l].label}</span>
                                    <span className="d-sm-none">{TABS[l].short}</span>
                                    {complete.includes(l) && <i className="bi bi-check-circle-fill text-success ms-2" title="Ready to publish" />}
                                </button>
                            ))}
                        </div>
                        <p className="tl-studio-tip mb-0"><i className="bi bi-lightbulb me-1" />You can publish this chapter in English, Sinhala, or both.</p>
                        <ImportWordBar
                            langLabel={{ lang: tab, text: TABS[tab].short }}
                            busy={importing}
                            onFile={importDocx}
                            onError={showError}
                            templateUrl={`${initialUrls.api}/chapters/docx-template`}
                        />
                    </div>

                    {LANGS.map((l) => (
                        <div key={l} className={tab === l ? '' : 'd-none'} role="tabpanel">
                            <DocEditor
                                key={`${l}-${editorKeys[l]}`}
                                lang={l}
                                title={TABS[l].short}
                                value={form[`content_${l}`]}
                                placeholder={TABS[l].bodyPh}
                                onChange={(html) => update({ [`content_${l}`]: html })}
                                onUpload={upload}
                                onError={showError}
                                header={(
                                    <div className="tl-doc-header">
                                        <div className="tl-doc-chapter-no">Chapter {number}</div>
                                        <textarea
                                            lang={l}
                                            rows={1}
                                            className={`tl-doc-title ${fe.title && !form.title_en && !form.title_si ? 'is-invalid' : ''}`}
                                            maxLength={200}
                                            placeholder={TABS[l].titlePh}
                                            aria-label={`${TABS[l].short} chapter title`}
                                            value={form[`title_${l}`]}
                                            onChange={(e) => update({ [`title_${l}`]: e.target.value.replace(/\n/g, ' ') })}
                                            onInput={autoGrow}
                                            ref={autoGrowRef}
                                        />
                                    </div>
                                )}
                            />
                        </div>
                    ))}

                    <div className="tl-doc-status">
                        <span>{words.toLocaleString()} words · {words ? readMinutes(form[`content_${tab}`]) : 0} min read</span>
                        <span className="d-none d-sm-inline">Ctrl + S to save</span>
                    </div>
                </div>
            </div>

            {toast && (
                <div className={`tl-toast tl-toast-${toast.type}`} role="status">
                    <i className={`bi ${toast.type === 'danger' ? 'bi-exclamation-circle' : 'bi-check-circle'} me-2`} />
                    {toast.message}
                    {toast.link && <a href={toast.link} className="ms-2 fw-bold">Read chapter →</a>}
                </div>
            )}

            {pendingImport && (
                <div className="tl-confirm-backdrop" role="presentation" onClick={() => setPendingImport(null)}>
                    <div className="tl-confirm" role="alertdialog" aria-modal="true" aria-labelledby="tl-import-confirm-title" onClick={(e) => e.stopPropagation()}>
                        <div className="tl-confirm-icon"><i className="bi bi-file-earmark-word" /></div>
                        <h2 id="tl-import-confirm-title">
                            Replace existing content in this tab with the uploaded Word document?
                        </h2>
                        <p className="small text-muted mb-2">
                            <b>{pendingImport.fileName}</b> · {pendingImport.result.words.toLocaleString()} words
                            {pendingImport.result.images ? ` · ${pendingImport.result.images} picture${pendingImport.result.images > 1 ? 's' : ''}` : ''}
                            {' '}→ <b lang={pendingImport.lang}>{TABS[pendingImport.lang].short}</b> tab
                        </p>
                        <p className="small mb-2">The current text in this tab will be replaced. Other language tabs are not changed.</p>
                        {pendingImport.titleDiffers && (
                            <label className="form-check tl-confirm-check">
                                <input type="checkbox" className="form-check-input" checked={pendingImport.replaceTitle}
                                    onChange={(e) => setPendingImport((p) => ({ ...p, replaceTitle: e.target.checked }))} />
                                <span className="form-check-label small">
                                    Also change the title to <b lang={pendingImport.lang}>“{pendingImport.result.title}”</b>
                                </span>
                            </label>
                        )}
                        <div className="tl-confirm-actions">
                            <button type="button" className="btn btn-light border rounded-pill px-3" onClick={() => setPendingImport(null)} autoFocus>Cancel</button>
                            <button type="button" className="btn btn-tl rounded-pill px-3"
                                onClick={() => applyImport(pendingImport.lang, pendingImport.result, pendingImport.replaceTitle)}>
                                Replace content
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {previewOpen && (
                <PreviewModal
                    what="chapter"
                    story={previewChapter}
                    initialLang={tab}
                    onClose={() => setPreviewOpen(false)}
                    focusProps={{ kicker: `Chapter ${number} · ${sTitle}`, endLabel: 'Back to preview', showAllLanguages: true }}
                    renderArticle={(p) => (
                        <ChapterArticle chapter={p.story} story={story} author={author} lang={p.lang} onLangChange={p.onLangChange}
                            languages={p.languages} onFocus={p.onFocus} preview />
                    )}
                />
            )}
        </div>
    );
}

function autoGrow(e) {
    const el = e.target;
    el.style.height = 'auto';
    el.style.height = `${el.scrollHeight}px`;
}

function autoGrowRef(el) {
    if (el) requestAnimationFrame(() => autoGrow({ target: el }));
}

const el = document.getElementById('chapter-editor-root');
if (el) {
    const props = readProps(el);
    createRoot(el).render(
        <StrictMode>
            <ChapterEditor {...props} />
        </StrictMode>,
    );
}

