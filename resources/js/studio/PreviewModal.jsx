import { useEffect, useMemo, useState } from 'react';
import { createPortal } from 'react-dom';
import StoryArticle from '../components/StoryArticle';
import FocusMode from '../components/FocusMode';
import { readableLanguages } from '../lib/story';

/**
 * Full reader preview of unsaved work, including Focus Mode. Used for stories (default)
 * and chapters: pass `renderArticle` and `focusProps` to show something other than a story.
 */
export default function PreviewModal({ story, initialLang, onClose, renderArticle, focusProps = {}, what = 'story' }) {
    const languages = useMemo(() => readableLanguages(story), [story]);
    const [lang, setLang] = useState(languages.includes(initialLang) ? initialLang : languages[0]);
    const [focus, setFocus] = useState(false);

    useEffect(() => {
        document.body.classList.add('modal-open');
        const onKey = (e) => e.key === 'Escape' && !focus && onClose();
        window.addEventListener('keydown', onKey);
        return () => {
            document.body.classList.remove('modal-open');
            window.removeEventListener('keydown', onKey);
        };
    }, [onClose, focus]);

    return createPortal(
        <>
            <div className="modal fade show d-block tl-preview-modal" role="dialog" aria-modal="true" aria-labelledby="tl-preview-title" onClick={onClose}>
                <div className="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-md-down" onClick={(e) => e.stopPropagation()}>
                    <div className="modal-content border-0 rounded-4">
                        <div className="modal-header">
                            <div className="min-w-0">
                                <h2 className="modal-title h6 fw-bold mb-0" id="tl-preview-title"><i className="bi bi-eye me-2 text-tl" />Reader preview</h2>
                                <small className="text-muted">This is how readers will see your {what}. Unsaved changes are included.</small>
                            </div>
                            <button type="button" className="btn-close" aria-label="Close preview" onClick={onClose} />
                        </div>
                        <div className="modal-body tl-preview-body">
                            {(renderArticle || defaultArticle)({ story, lang, onLangChange: setLang, languages, preview: true, onFocus: () => setFocus(true) })}
                        </div>
                    </div>
                </div>
            </div>
            <div className="modal-backdrop fade show" />
            {focus && <FocusMode story={story} lang={lang} onLangChange={setLang} languages={languages} onExit={() => setFocus(false)} {...focusProps} />}
        </>,
        document.body,
    );
}

const defaultArticle = (props) => <StoryArticle {...props} />;
