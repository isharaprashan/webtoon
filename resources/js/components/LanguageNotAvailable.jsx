import { LANG_LABEL } from '../lib/story';

const COPY = {
    en: {
        heading: 'English version not found',
        text: "The author hasn't published this chapter in English yet.",
    },
    si: {
        heading: 'සිංහල පරිවර්තනය හමු නොවීය',
        text: 'කතුවරයා විසින් මෙම කොටස සිංහලෙන් පළ කර නොමැත.',
    },
};

/**
 * Friendly in-page notice shown when the reader switches to a language the chapter
 * was not published in, with a one-click switch to the language that does exist.
 */
export default function LanguageNotAvailable({ lang, available, onSwitch }) {
    const other = available.find((l) => l !== lang);
    const copy = COPY[lang];

    return (
        <div className="tl-lang-missing" role="status" lang={lang}>
            <span className="tl-lang-missing-icon" aria-hidden="true"><i className="bi bi-translate" /></span>
            <h2 className="tl-lang-missing-title">{copy.heading}</h2>
            <p className="tl-lang-missing-text">{copy.text}</p>
            {other && (
                <button type="button" className="btn btn-tl rounded-pill px-4" lang="en" onClick={() => onSwitch(other)}>
                    <i className="bi bi-book me-2" />Read in <span lang={other}>{LANG_LABEL[other]}</span>
                </button>
            )}
        </div>
    );
}
