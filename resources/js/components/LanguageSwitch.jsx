import { LANG_LABEL, LANG_SHORT, SWITCH_ORDER } from '../lib/story';

/**
 * "Read in: සිංහල | English" segmented toggle.
 * - default: hidden when only one language is available (story overview).
 * - showAll: both buttons always shown; a language that is not published is dimmed
 *   but still clickable, so the reader gets the "not available" notice (chapters).
 */
export default function LanguageSwitch({ value, onChange, available, compact = false, showAll = false, label = 'Read in:' }) {
    if (!showAll && available.length < 2) return null;

    return (
        <div className={`tl-lang-switch ${compact ? 'tl-lang-switch-compact' : ''}`} role="group" aria-label="Reading language">
            {!compact && <span className="tl-lang-switch-label">{label}</span>}
            <div className="tl-segmented">
                {SWITCH_ORDER.map((l) => {
                    const missing = !available.includes(l);
                    return (
                        <button
                            key={l}
                            type="button"
                            lang={l}
                            className={`${value === l ? 'active' : ''} ${missing ? 'unavailable' : ''}`}
                            aria-pressed={value === l}
                            disabled={missing && !showAll}
                            title={missing ? `Not published in ${l === 'si' ? 'Sinhala' : 'English'} yet` : undefined}
                            onClick={() => onChange(l)}
                        >
                            {compact ? LANG_SHORT[l] : LANG_LABEL[l]}
                        </button>
                    );
                })}
            </div>
        </div>
    );
}
