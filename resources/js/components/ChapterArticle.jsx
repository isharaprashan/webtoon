import { useState } from 'react';
import LanguageSwitch from './LanguageSwitch';
import AuthorName from './AuthorName';
import LanguageNotAvailable from './LanguageNotAvailable';
import { formatCount, formatDate, hasContent, initials, readMinutes } from '../lib/story';

/** Title of a chapter in the given language, falling back to the other one. */
export function chapterTitle(c, lang) {
    return (c && (c[`title_${lang}`] || c.title_en || c.title_si)) || `Chapter ${c?.chapter_number ?? ''}`.trim();
}

/** Title of a story in the given language, falling back to the other one. */
export function storyTitle(s, lang) {
    return (s && (s[`title_${lang}`] || s.title_en || s.title_si || s.title)) || '';
}

/**
 * Reader-facing chapter: story link, chapter number and title, author/meta bar,
 * language switch, Share, Focus Mode, body and previous/next navigation.
 * Shared by the public chapter page and the chapter editor's preview.
 */
export default function ChapterArticle({ chapter, story, author, lang, onLangChange, languages, prev, next, onFocus, urls = {}, preview = false }) {
    const [toast, setToast] = useState('');

    const available = languages.includes(lang) && hasContent(chapter[`content_${lang}`]);
    // When the chosen language is missing, keep the heading in a language that exists.
    const titleLang = chapter[`title_${lang}`] ? lang : (languages[0] || lang);
    const title = chapterTitle(chapter, titleLang);
    const content = available ? chapter[`content_${lang}`] : null;
    const minutes = readMinutes(content);
    const sTitle = storyTitle(story, lang);
    const navLang = (c) => (c?.[`title_${lang}`] ? lang : c?.title_en ? 'en' : 'si');

    const flash = (msg) => {
        setToast(msg);
        setTimeout(() => setToast(''), 2500);
    };

    const share = async () => {
        const url = new URL(window.location.href);
        url.searchParams.set('lang', lang);
        const data = { title: `${title} · ${sTitle}`, text: `${sTitle}: ${title}`, url: url.toString() };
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


    return (
        <article className="tl-article tl-chapter-article">
            <div className="tl-chapter-kicker">
                {story.url && !preview
                    ? <a href={story.url} className="tl-chapter-story" lang={lang}><i className="bi bi-book me-1" />{sTitle}</a>
                    : <span className="tl-chapter-story" lang={lang}><i className="bi bi-book me-1" />{sTitle}</span>}
                <span className="badge bg-tl-soft rounded-pill px-3 py-2">Chapter {chapter.chapter_number}</span>
                {chapter.status === 'draft' && (
                    <span className="badge bg-warning text-dark rounded-pill px-3 py-2"><i className="bi bi-lock me-1" />Draft</span>
                )}
            </div>

            <h1 className="tl-article-title" lang={titleLang}>{title}</h1>

            <div className="tl-meta-bar">
                <div className="tl-meta-author">
                    <span className="tl-avatar" aria-hidden="true">{initials(author?.name)}</span>
                    <div className="min-w-0">
                        <AuthorName author={author} />
                        <div className="tl-meta-items">
                            <span><i className="bi bi-calendar3" />{formatDate(chapter.published_at) || 'Not published yet'}</span>
                            {minutes > 0 && <span><i className="bi bi-clock" />{minutes} min read</span>}
                            {!preview && <span><i className="bi bi-eye" />{formatCount(chapter.views_count)} views</span>}
                        </div>
                    </div>
                </div>

                <div className="tl-meta-actions">
                    <LanguageSwitch showAll value={lang} onChange={onLangChange} available={languages} />
                    {!preview && (
                        <button type="button" className="btn btn-light border rounded-pill btn-sm px-3" onClick={share}>
                            <i className="bi bi-share me-1" />Share
                        </button>
                    )}
                    {languages.length > 0 && onFocus && (
                        <button type="button" className="btn btn-tl rounded-pill btn-sm px-3" onClick={onFocus}>
                            <i className="bi bi-arrows-fullscreen me-1" />Focus Mode
                        </button>
                    )}
                </div>
            </div>

            {available ? (
                <div className="tl-story-body" lang={lang} dangerouslySetInnerHTML={{ __html: content }} />
            ) : languages.some((l) => hasContent(chapter[`content_${l}`])) ? (
                <LanguageNotAvailable lang={lang} available={languages} onSwitch={onLangChange} />
            ) : (
                <div className="tl-article-empty">
                    <i className="bi bi-journal-text" />
                    <span>{preview ? 'Start writing to see your chapter here.' : 'This chapter has no content yet.'}</span>
                </div>
            )}

            {/* Next/previous open in the reader's saved language preference (see pickInitialLanguage). */}
            {!preview && (prev || next) && (
                <nav className="tl-chapter-nav" aria-label="Chapter navigation">
                    {prev ? (
                        <a href={prev.url} className="tl-chapter-nav-link prev">
                            <small><i className="bi bi-arrow-left me-1" />Previous · Chapter {prev.chapter_number}</small>
                            <span lang={navLang(prev)}>{chapterTitle(prev, lang)}</span>
                        </a>
                    ) : <span />}
                    {next ? (
                        <a href={next.url} className="tl-chapter-nav-link next">
                            <small>Next · Chapter {next.chapter_number}<i className="bi bi-arrow-right ms-1" /></small>
                            <span lang={navLang(next)}>{chapterTitle(next, lang)}</span>
                        </a>
                    ) : (
                        <a href={story.url} className="tl-chapter-nav-link next done">
                            <small>You're all caught up</small>
                            <span>Back to story</span>
                        </a>
                    )}
                </nav>
            )}

            {urls.edit && !preview && (
                <div className="text-center mt-3">
                    <a href={urls.edit} className="btn btn-sm btn-light border rounded-pill px-3"><i className="bi bi-pencil me-1" />Edit this chapter</a>
                </div>
            )}

            {toast && <div className="tl-toast" role="status">{toast}</div>}
        </article>
    );
}
