import { useCallback, useEffect, useLayoutEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import LanguageSwitch from './LanguageSwitch';
import LanguageNotAvailable from './LanguageNotAvailable';
import { hasContent, readMinutes, store, stored } from '../lib/story';

const THEMES = [
    { id: 'light', label: 'Light', icon: 'bi-sun' },
    { id: 'sepia', label: 'Sepia', icon: 'bi-cup-hot' },
    { id: 'dark', label: 'Dark', icon: 'bi-moon-stars' },
];
const FONT_DEFAULT = 19;
const FONT_MIN = 15;
const FONT_MAX = 27;
const FONT_STEP = 2;

/**
 * Distraction-free reading overlay. Hides the site chrome (navbar, footer, sidebars)
 * and shows a floating control pill: progress, language, theme, font size, exit.
 */
export default function FocusMode({ story, lang, onLangChange, languages, onExit, kicker, next, endLabel = 'Back to story', showAllLanguages = false }) {
    const scrollRef = useRef(null);
    const pendingRatio = useRef(null);
    const exitRef = useRef(onExit);
    exitRef.current = onExit;
    const [progress, setProgress] = useState(0);
    const [theme, setTheme] = useState(() => stored('tl_focus_theme', 'sepia'));
    const [fontSize, setFontSize] = useState(() => stored('tl_focus_font', FONT_DEFAULT));

    const available = languages.includes(lang) && hasContent(story[`content_${lang}`]);
    const titleLang = story[`title_${lang}`] && available ? lang : (languages[0] || lang);
    const title = story[`title_${titleLang}`] || story.title_en || story.title_si;
    const summary = available ? story[`summary_${lang}`] : null;
    const content = available ? story[`content_${lang}`] : null;
    const minutes = readMinutes(content);
    const minutesLeft = Math.max(0, Math.ceil(minutes * (1 - progress / 100)));

    useEffect(() => store('tl_focus_theme', theme), [theme]);
    useEffect(() => store('tl_focus_font', fontSize), [fontSize]);

    const measure = useCallback(() => {
        const el = scrollRef.current;
        if (!el) return;
        const max = el.scrollHeight - el.clientHeight;
        setProgress(max <= 0 ? 100 : Math.min(100, Math.max(0, Math.round((el.scrollTop / max) * 100))));
    }, []);

    // Hide the site chrome and lock page scrolling while focus mode is open.
    useEffect(() => {
        document.body.classList.add('tl-focus-open');
        const onKey = (e) => {
            if (e.key === 'Escape') exitRef.current();
        };
        window.addEventListener('keydown', onKey);
        window.addEventListener('resize', measure);
        scrollRef.current?.focus({ preventScroll: true });
        return () => {
            document.body.classList.remove('tl-focus-open');
            window.removeEventListener('keydown', onKey);
            window.removeEventListener('resize', measure);
        };
    }, [measure]);

    // Keep the reader at the same relative position when language or font size changes.
    const keepPosition = (fn) => {
        const el = scrollRef.current;
        const max = el ? el.scrollHeight - el.clientHeight : 0;
        pendingRatio.current = max > 0 ? el.scrollTop / max : 0;
        fn();
    };

    useLayoutEffect(() => {
        const el = scrollRef.current;
        if (el && pendingRatio.current !== null) {
            el.scrollTop = pendingRatio.current * (el.scrollHeight - el.clientHeight);
            pendingRatio.current = null;
        }
        measure();
    }, [lang, fontSize, measure]);

    const changeFont = (next) => keepPosition(() => setFontSize(Math.min(FONT_MAX, Math.max(FONT_MIN, next))));

    return createPortal(
        <div className="tl-focus tl-reader-surface" data-theme={theme} role="dialog" aria-modal="true" aria-label="Focus reading mode">
            <div className="tl-focus-progress-line" style={{ width: `${progress}%` }} aria-hidden="true" />

            <div className="tl-focus-scroll" ref={scrollRef} onScroll={measure} tabIndex={-1}>
                <div className="tl-focus-bar-wrap">
                    <div className="tl-focus-bar">
                        <div className="tl-focus-progress" aria-live="polite">
                            <span className="tl-focus-ring" style={{ '--p': available ? progress : 0 }} aria-hidden="true" />
                            <span>
                                {available ? (
                                    <>
                                        <strong>{progress}%</strong>
                                        <span className="tl-focus-dot">•</span>
                                        {progress >= 100 ? 'Finished' : `${minutesLeft || '<1'} min left`}
                                    </>
                                ) : 'Not available'}
                            </span>
                        </div>

                        <div className="tl-focus-controls">
                            {(showAllLanguages || languages.length > 1) && (
                                <LanguageSwitch compact showAll={showAllLanguages} value={lang} available={languages}
                                    onChange={(l) => keepPosition(() => onLangChange(l))} />
                            )}

                            <div className="tl-segmented" role="group" aria-label="Reading theme">
                                {THEMES.map((t) => (
                                    <button key={t.id} type="button" className={theme === t.id ? 'active' : ''} aria-pressed={theme === t.id}
                                        title={`${t.label} theme`} onClick={() => setTheme(t.id)}>
                                        <i className={`bi ${t.icon}`} /><span className="tl-focus-label">{t.label}</span>
                                    </button>
                                ))}
                            </div>

                            <div className="tl-segmented" role="group" aria-label="Font size">
                                <button type="button" onClick={() => changeFont(fontSize - FONT_STEP)} disabled={fontSize <= FONT_MIN} aria-label="Decrease font size">A-</button>
                                <button type="button" onClick={() => changeFont(FONT_DEFAULT)} aria-label="Reset font size" className={fontSize === FONT_DEFAULT ? 'active' : ''}>A</button>
                                <button type="button" onClick={() => changeFont(fontSize + FONT_STEP)} disabled={fontSize >= FONT_MAX} aria-label="Increase font size">A+</button>
                            </div>
                        </div>

                        <button type="button" className="tl-focus-exit" onClick={onExit}>
                            <span aria-hidden="true">✕</span> Exit<span className="tl-focus-label"> Focus</span>
                        </button>
                    </div>
                </div>

                <article className="tl-focus-article" lang={lang} style={{ fontSize: `${fontSize}px` }}>
                    {kicker && <p className="tl-focus-kicker">{kicker}</p>}
                    <h1 className="tl-focus-title" lang={titleLang}>{title}</h1>
                    {summary && <p className="tl-focus-summary">{summary}</p>}
                    {available
                        ? <div className="tl-story-body" lang={lang} dangerouslySetInnerHTML={{ __html: content || '' }} />
                        : <LanguageNotAvailable lang={lang} available={languages} onSwitch={(l) => keepPosition(() => onLangChange(l))} />}
                    <div className="tl-focus-end">
                        <span>✦ ✦ ✦</span>
                        <div className="d-flex flex-wrap justify-content-center gap-2">
                            <button type="button" className="btn btn-outline-tl rounded-pill px-4" onClick={onExit}>{endLabel}</button>
                            {next && <a href={next.url} className="btn btn-tl rounded-pill px-4">{next.label} <i className="bi bi-arrow-right ms-1" /></a>}
                        </div>
                    </div>
                </article>
            </div>
        </div>,
        document.body,
    );
}
