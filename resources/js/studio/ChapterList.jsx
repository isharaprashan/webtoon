import { useState } from 'react';
import { formatCount, formatDate, languageBadge } from '../lib/story';

/** Chapter title in the given language, falling back to the other one. */
function titleOf(c, lang) {
    return c[`title_${lang}`] || c.title_en || c.title_si || `Chapter ${c.chapter_number}`;
}

/**
 * "Chapters / Table of Contents" on the Manage Story page: number, title, status,
 * views and Edit / View / Delete actions, plus the Add New Chapter button.
 */
export default function ChapterList({ chapters, lang, addUrl, storyPublished, onDelete }) {
    const [confirmId, setConfirmId] = useState(null);
    const [deleting, setDeleting] = useState(null);

    const remove = async (c) => {
        setDeleting(c.id);
        await onDelete(c);
        setDeleting(null);
        setConfirmId(null);
    };

    const published = chapters.filter((c) => c.status === 'published').length;

    return (
        <section className="card border-0 shadow-sm rounded-4 tl-toc" aria-labelledby="toc-heading">
            <div className="tl-section-head">
                <div className="min-w-0">
                    <h2 className="h5 fw-bold mb-0" id="toc-heading"><i className="bi bi-list-ol me-2 text-tl" />Chapters</h2>
                    <small className="text-muted">
                        {chapters.length
                            ? `${chapters.length} ${chapters.length === 1 ? 'chapter' : 'chapters'} · ${published} published`
                            : 'Table of contents'}
                    </small>
                </div>
                <a href={addUrl} className="btn btn-tl rounded-pill btn-sm flex-shrink-0">
                    <i className="bi bi-plus-lg me-1" />Add New Chapter
                </a>
            </div>

            {!storyPublished && published > 0 && (
                <div className="tl-toc-note">
                    <i className="bi bi-info-circle me-2" />Your story is still a draft. Publish it so readers can see its published chapters.
                </div>
            )}

            {chapters.length === 0 ? (
                <div className="tl-toc-empty">
                    <i className="bi bi-journal-plus" />
                    <p className="fw-bold mb-1">No chapters yet</p>
                    <p className="text-muted small mb-3">Chapters are where your story is told. Write the first one in English, Sinhala, or both.</p>
                    <a href={addUrl} className="btn btn-outline-tl rounded-pill px-4"><i className="bi bi-pencil-square me-1" />Write Chapter 1</a>
                </div>
            ) : (
                <ol className="tl-toc-list">
                    {chapters.map((c) => {
                        const t = titleOf(c, lang);
                        const tLang = c[`title_${lang}`] ? lang : (c.title_en ? 'en' : 'si');
                        const confirming = confirmId === c.id;
                        return (
                            <li key={c.id} className={`tl-toc-item ${confirming ? 'confirming' : ''}`}>
                                <span className="tl-toc-no" aria-hidden="true">{c.chapter_number}</span>
                                <div className="tl-toc-main min-w-0">
                                    <a href={c.urls.edit} className="tl-toc-title" lang={tLang}>
                                        <span className="visually-hidden">Chapter {c.chapter_number}: </span>{t}
                                    </a>
                                    <div className="tl-toc-meta">
                                        <span className={`badge rounded-pill ${c.status === 'published' ? 'bg-success' : 'bg-warning text-dark'}`}>
                                            {c.status === 'published' ? 'Published' : 'Draft'}
                                        </span>
                                        <span><i className="bi bi-eye" />{formatCount(c.views_count)}</span>
                                        {languageBadge(c.languages) && <span className="tl-lang-badge" title="Languages with a title and content">{languageBadge(c.languages)}</span>}
                                        <span className="d-none d-sm-inline">Updated {formatDate(c.updated_at)}</span>
                                    </div>
                                </div>

                                {confirming ? (
                                    <div className="tl-toc-actions" role="group" aria-label={`Confirm deleting chapter ${c.chapter_number}`}>
                                        <span className="small fw-semibold text-danger d-none d-sm-inline">Delete?</span>
                                        <button type="button" className="btn btn-danger btn-sm rounded-pill" disabled={deleting === c.id} onClick={() => remove(c)}>
                                            {deleting === c.id ? <span className="spinner-border spinner-border-sm" /> : 'Delete'}
                                        </button>
                                        <button type="button" className="btn btn-light border btn-sm rounded-pill" onClick={() => setConfirmId(null)}>Cancel</button>
                                    </div>
                                ) : (
                                    <div className="tl-toc-actions">
                                        <a href={c.urls.edit} className="btn btn-light border btn-sm rounded-pill" title="Edit chapter">
                                            <i className="bi bi-pencil" /><span className="d-none d-md-inline ms-1">Edit</span>
                                        </a>
                                        {c.status === 'published' && (
                                            <a href={c.urls.view} className="btn btn-light border btn-sm rounded-pill d-none d-sm-inline-flex" title="Read chapter">
                                                <i className="bi bi-book" />
                                            </a>
                                        )}
                                        <button type="button" className="btn btn-light border btn-sm rounded-pill tl-toc-delete" title="Delete chapter"
                                            aria-label={`Delete chapter ${c.chapter_number}`} onClick={() => setConfirmId(c.id)}>
                                            <i className="bi bi-trash" />
                                        </button>
                                    </div>
                                )}
                            </li>
                        );
                    })}
                </ol>
            )}
        </section>
    );
}
