import { StrictMode, useEffect, useMemo, useState } from 'react';
import { createRoot } from 'react-dom/client';
import ChapterArticle, { chapterTitle, storyTitle } from './components/ChapterArticle';
import FocusMode from './components/FocusMode';
import useFocusMode from './components/useFocusMode';
import { pickInitialLanguage, readableLanguages, rememberLanguage } from './lib/story';
import { readProps } from './lib/api';

function ChapterReader({ chapter, story, author, prev, next, urls }) {
    const languages = useMemo(() => readableLanguages(chapter), [chapter]);
    const [lang, setLangState] = useState(() => pickInitialLanguage(languages));
    // A language the reader picks by hand becomes their preference (Sinhala by default).
    const setLang = (l) => {
        rememberLanguage(l);
        setLangState(l);
    };
    const [focusOpen, enterFocus, exitFocus] = useFocusMode();

    // Switch language without reloading; keep ?lang= so links and shares keep it.
    // Re-run when Focus Mode closes (leaving it goes Back one history entry).
    useEffect(() => {
        const url = new URL(window.location.href);
        url.searchParams.set('lang', lang);
        history.replaceState(history.state, '', url);

        const titleLang = chapter[`title_${lang}`] ? lang : languages[0];
        document.title = `Chapter ${chapter.chapter_number}: ${chapterTitle(chapter, titleLang)} — ${storyTitle(story, lang)} — ${window.TL_SITE?.name || "ToonLanka"}`;
        document.dispatchEvent(new CustomEvent('tl:language', { detail: lang }));
    }, [lang, languages, chapter, story, focusOpen]);

    const focusDoc = { ...chapter, title_en: chapterTitle(chapter, 'en'), title_si: chapterTitle(chapter, 'si') };
    const nextLink = next ? { url: next.url, label: `Chapter ${next.chapter_number}` } : null;

    return (
        <>
            <ChapterArticle chapter={chapter} story={story} author={author} lang={lang} onLangChange={setLang} languages={languages}
                prev={prev} next={next} urls={urls} onFocus={enterFocus} />
            {focusOpen && (
                <FocusMode story={focusDoc} lang={lang} onLangChange={setLang} languages={languages} onExit={exitFocus}
                    kicker={`Chapter ${chapter.chapter_number} · ${storyTitle(story, lang)}`}
                    endLabel="Exit Focus" next={nextLink} showAllLanguages />
            )}
        </>
    );
}

const el = document.getElementById('chapter-reader-root');
if (el) {
    const props = readProps(el);
    createRoot(el).render(
        <StrictMode>
            <ChapterReader {...props} />
        </StrictMode>,
    );
}
