import { StrictMode, useEffect, useMemo, useState } from 'react';
import { createRoot } from 'react-dom/client';
import StoryArticle from './components/StoryArticle';
import { pickInitialLanguage, readableLanguages, rememberLanguage } from './lib/story';
import { readProps } from './lib/api';

function StoryReader({ story, urls, chapterCount }) {
    const languages = useMemo(() => readableLanguages(story), [story]);
    const [lang, setLangState] = useState(() => pickInitialLanguage(languages));
    // A language the reader picks by hand becomes their preference (Sinhala by default).
    const setLang = (l) => {
        rememberLanguage(l);
        setLangState(l);
    };

    // Switch language without reloading: keep ?lang= in the URL so links/share keep it.
    useEffect(() => {
        const url = new URL(window.location.href);
        if (languages.length > 1) url.searchParams.set('lang', lang);
        else url.searchParams.delete('lang');
        history.replaceState(history.state, '', url);

        const title = story[`title_${lang}`] || story.title_en || story.title_si;
        document.title = `${title} — ${window.TL_SITE?.name || "ToonLanka"}`;
        document.dispatchEvent(new CustomEvent('tl:language', { detail: lang }));
    }, [lang, languages, story]);

    return (
        <StoryArticle story={story} lang={lang} onLangChange={setLang} languages={languages} urls={urls} chapterCount={chapterCount} />
    );
}

const el = document.getElementById('story-reader-root');
if (el) {
    const props = readProps(el);
    createRoot(el).render(
        <StrictMode>
            <StoryReader {...props} />
        </StrictMode>,
    );
}
