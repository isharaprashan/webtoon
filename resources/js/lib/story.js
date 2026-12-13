export const LANGS = ['en', 'si'];

export const LANG_LABEL = { en: 'English', si: 'සිංහල' };
export const LANG_SHORT = { en: 'EN', si: 'සිං' };

export const WORDS_PER_MINUTE = 200;

/** Plain text of an HTML string (no scripts run: DOMParser documents are inert). */
export function htmlToText(html) {
    if (!html) return '';
    const doc = new DOMParser().parseFromString(html, 'text/html');
    return (doc.body.textContent || '').replace(/[\s ​-‍]+/g, ' ').trim();
}

export function hasContent(html) {
    if (!html) return false;
    if (/<img\b/i.test(html)) return true;
    return htmlToText(html) !== '';
}

export function wordCount(html) {
    const text = htmlToText(html);
    return text ? text.split(' ').length : 0;
}

export function readMinutes(html) {
    const words = wordCount(html);
    return words ? Math.max(1, Math.ceil(words / WORDS_PER_MINUTE)) : 0;
}

/** Languages with both a title and readable content. */
export function completeLanguages(story) {
    return LANGS.filter((l) => (story[`title_${l}`] || '').trim() && hasContent(story[`content_${l}`]));
}

/**
 * Languages a reader can switch between. Falls back to languages that only have a
 * title (older stories told in chapters have no body content).
 */
export function readableLanguages(story) {
    const complete = completeLanguages(story);
    if (complete.length) return complete;
    const titled = LANGS.filter((l) => (story[`title_${l}`] || '').trim());
    return titled.length ? titled : ['en'];
}

/** Sinhala is ToonLanka's default reading language. */
export const DEFAULT_LANG = 'si';
/** Order the language switch is shown in: සිංහල | English. */
export const SWITCH_ORDER = ['si', 'en'];
const PREF_KEY = 'tl_read_lang';

/** The reader's language preference: ?lang= in the URL, then a saved manual choice, then Sinhala. */
export function preferredLanguage() {
    const fromUrl = new URLSearchParams(window.location.search).get('lang');
    if (LANGS.includes(fromUrl)) return fromUrl;
    try {
        const saved = localStorage.getItem(PREF_KEY);
        if (LANGS.includes(saved)) return saved;
    } catch { /* private mode */ }
    return DEFAULT_LANG;
}

/** Remember a language the reader picked by hand (automatic fallbacks are not saved). */
export function rememberLanguage(lang) {
    try { localStorage.setItem(PREF_KEY, lang); } catch { /* private mode */ }
}

/**
 * First language to show: the preference when it has content, otherwise the
 * language that does exist, so a reader never lands on an empty page.
 */
export function pickInitialLanguage(available) {
    const pref = preferredLanguage();
    if (available.includes(pref)) return pref;
    return available[0] ?? pref;
}

/** Short availability label for lists: සිංහල, EN or සිං | EN. */
export function languageBadge(langs = []) {
    if (langs.includes('si') && langs.includes('en')) return 'සිං | EN';
    if (langs.includes('si')) return 'සිංහල';
    if (langs.includes('en')) return 'EN';
    return '';
}

export function formatDate(iso) {
    if (!iso) return '';
    return new Date(iso).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
}

export function formatCount(n = 0) {
    if (n >= 1_000_000) return `${(n / 1_000_000).toFixed(1).replace(/\.0$/, '')}M`;
    if (n >= 1_000) return `${(n / 1_000).toFixed(1).replace(/\.0$/, '')}K`;
    return String(n);
}

export function initials(name = '') {
    return name.trim().split(/\s+/).slice(0, 2).map((w) => w[0]?.toUpperCase() || '').join('') || '?';
}

/** Read/write a small value in localStorage without crashing in private mode. */
export function stored(key, fallback) {
    try {
        const v = localStorage.getItem(key);
        return v === null ? fallback : JSON.parse(v);
    } catch {
        return fallback;
    }
}

export function store(key, value) {
    try {
        localStorage.setItem(key, JSON.stringify(value));
    } catch {
        /* ignore */
    }
}
