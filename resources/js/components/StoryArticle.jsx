import { getImageUrl, onImageError } from '../lib/images';
import { useState } from 'react';
import LanguageSwitch from './LanguageSwitch';
import AuthorName from './AuthorName';
import { formatCount, formatDate, initials } from '../lib/story';

/**
 * The story overview: breadcrumb, category, title, description, author/meta bar,
 * language switch, Share, cover and a Start Reading button. The story itself is
 * read chapter by chapter (see ChapterArticle / Focus Mode on the chapter page).
 */
export default function StoryArticle({ story, lang, onLangChange, languages, urls = {}, chapterCount = 0, preview = false }) {
    const [toast, setToast] = useState('');

    const title = story[`title_${lang}`] || story.title_en || story.title_si || 'Untitled story';
    const summary = story[`summary_${lang}`];
    const category = story.category;
    const categoryName = category ? (lang === 'si' && category.name_si ? category.name_si : category.name) : null;

    const share = async () => {
        const url = new URL(window.location.href);
        url.searchParams.set('lang', lang);
        const data = { title, text: summary || title, url: url.toString() };
        try {
            if (navigator.share) {
                await navigator.share(data);
                return;
            }
            await navigator.clipboard.writeText(data.url);
            flash('Link copied to clipboard');
        } catch (e) {
            if (e?.name !== 'AbortError') flash('Could not share. Copy the address bar link instead.');
        }
    };

    const flash = (msg) => {
        setToast(msg);
        setTimeout(() => setToast(''), 2500);
    };

    return (
        <article className="tl-article">
            {!preview && (
                <nav aria-label="breadcrumb" className="tl-breadcrumb">
                    <ol className="breadcrumb mb-0">
                        <li className="breadcrumb-item"><a href={urls.home}>Home</a></li>
                        <li className="breadcrumb-item"><a href={urls.browse}>Stories</a></li>
                        {category && (
                            <li className="breadcrumb-item">
                                <a href={`${urls.browse}?genre=${encodeURIComponent(category.name)}`}>{categoryName}</a>
                            </li>
                        )}
                        <li className="breadcrumb-item active text-truncate" aria-current="page" lang={lang}>{title}</li>
                    </ol>
                </nav>
            )}

            <div className={`tl-story-hero ${story.cover_url ? 'has-cover' : ''}`}>
                {story.cover_url && (
                    <figure className="tl-book-cover">
                        <img src={getImageUrl(story.cover_url)} alt={title} onError={onImageError} />
                    </figure>
                )}
                <div className="tl-story-hero-text min-w-0">
                    <div className="d-flex flex-wrap align-items-center gap-2 mb-3">
                        {category && <span className="badge bg-tl-soft rounded-pill px-3 py-2" lang={lang}>{categoryName}</span>}
                        {story.status === 'draft' && (
                            <span className="badge bg-warning text-dark rounded-pill px-3 py-2"><i className="bi bi-lock me-1" />Draft</span>
                        )}
                        {story.is_completed && (
                            <span className="badge bg-success rounded-pill px-3 py-2"><i className="bi bi-check2-circle me-1" />Completed</span>
                        )}
                    </div>

                    <h1 className="tl-article-title" lang={lang}>{title}</h1>

                    {summary && <p className="tl-article-summary" lang={lang}>{summary}</p>}
                </div>
            </div>

            <div className="tl-meta-bar">
                <div className="tl-meta-author">
                    <span className="tl-avatar" aria-hidden="true">{initials(story.author?.name)}</span>
                    <div className="min-w-0">
                        <AuthorName author={story.author} link={!preview} />
                        <div className="tl-meta-items">
                            <span><i className="bi bi-calendar3" />{formatDate(story.published_at || story.updated_at) || 'Not published yet'}</span>
                            <span><i className="bi bi-list-ol" />{chapterCount} {chapterCount === 1 ? 'chapter' : 'chapters'}</span>
                            {!preview && <span><i className="bi bi-eye" />{formatCount(story.views_count)} views</span>}
                            {!preview && story.rating?.count > 0 && (
                                <a href="#reviews" className="tl-meta-rating" title={`${story.rating.count} ratings`}>
                                    <i className="bi bi-star-fill" />{story.rating.average.toFixed(1)} <span className="text-muted">({formatCount(story.rating.count)})</span>
                                </a>
                            )}
                        </div>
                    </div>
                </div>

                <div className="tl-meta-actions">
                    <LanguageSwitch value={lang} onChange={onLangChange} available={languages} />
                    {!preview && (
                        <button type="button" className="btn btn-light border rounded-pill btn-sm px-3" onClick={share}>
                            <i className="bi bi-share me-1" />Share
                        </button>
                    )}
                </div>
            </div>


            {urls.firstChapter ? (
                <div className="tl-start-reading">
                    <a href={languages.length > 1 ? `${urls.firstChapter}?lang=${lang}` : urls.firstChapter} className="btn btn-tl rounded-pill px-4">
                        <i className="bi bi-book me-2" />Start Reading
                    </a>
                    <span className="text-muted small">Begin with Chapter 1</span>
                </div>
            ) : (
                <div className="tl-article-empty">
                    <i className="bi bi-journal-text" />
                    <span>No chapters have been published yet. Check back soon!</span>
                </div>
            )}

            {story.tags?.length > 0 && (
                <div className="tl-tags">
                    {story.tags.map((t) => (
                        <a key={t} href={urls.browse ? `${urls.browse}?q=${encodeURIComponent(t)}` : undefined} className="tl-tag">#{t}</a>
                    ))}
                </div>
            )}

            {toast && <div className="tl-toast" role="status">{toast}</div>}
        </article>
    );
}
