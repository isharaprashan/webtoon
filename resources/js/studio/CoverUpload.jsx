import { useRef, useState } from 'react';
import { checkImage, getImageUrl, onImageError } from '../lib/images';

/** Portrait (2:3) book cover: drag & drop or click to upload, with an instant preview. */
export default function CoverUpload({ url, onUpload, onChange, onError }) {
    const inputRef = useRef(null);
    const [dragging, setDragging] = useState(false);
    const [progress, setProgress] = useState(null);
    const [localPreview, setLocalPreview] = useState(null);

    const handle = async (file) => {
        if (!file) return;
        const problem = checkImage(file);
        if (problem) return onError(problem);

        const preview = URL.createObjectURL(file);
        setLocalPreview(preview);
        setProgress(0);
        try {
            const res = await onUpload(file, (p) => setProgress(p));
            onChange({ path: res.path, url: res.url });
        } catch (e) {
            onError(e.message || 'Cover upload failed.');
        } finally {
            URL.revokeObjectURL(preview);
            setLocalPreview(null);
            setProgress(null);
        }
    };

    const onDrop = (e) => {
        e.preventDefault();
        setDragging(false);
        handle(e.dataTransfer.files?.[0]);
    };

    const shown = localPreview || url;

    return (
        <div className="tl-book-upload">
            <div
                className={`tl-cover-drop tl-book-frame ${dragging ? 'dragging' : ''} ${shown ? 'has-image' : ''}`}
                role="button"
                tabIndex={0}
                aria-label={shown ? "Change cover image" : "Upload cover image"}
                onClick={() => progress === null && inputRef.current?.click()}
                onKeyDown={(e) => (e.key === 'Enter' || e.key === ' ') && inputRef.current?.click()}
                onDragOver={(e) => { e.preventDefault(); setDragging(true); }}
                onDragLeave={() => setDragging(false)}
                onDrop={onDrop}
            >
                {shown ? (
                    <>
                        <img src={getImageUrl(shown)} alt="Cover preview" onError={onImageError} />
                        {progress === null && <span className="tl-book-change"><i className="bi bi-camera me-1" />Change</span>}
                    </>
                ) : (
                    <div className="tl-cover-drop-empty tl-book-placeholder">
                        <span className="tl-book-placeholder-title" aria-hidden="true" />
                        <span className="tl-book-placeholder-line" aria-hidden="true" />
                        <i className="bi bi-image" />
                        <strong>Add a cover</strong>
                        <span>Drag &amp; drop or click</span>
                    </div>
                )}
                {progress !== null && (
                    <div className="tl-cover-progress">
                        <div className="progress w-75" role="progressbar" aria-valuenow={progress} aria-valuemin="0" aria-valuemax="100">
                            <div className="progress-bar" style={{ width: `${progress}%` }} />
                        </div>
                        <small>Uploading… {progress}%</small>
                    </div>
                )}
            </div>
            <p className="tl-book-hint">JPG, PNG, WEBP or GIF · up to 5 MB · portrait 2:3 (e.g. 800 × 1200 px)</p>
            {url && progress === null && (
                <div className="tl-book-actions">
                    <button type="button" className="btn btn-light border btn-sm rounded-pill flex-fill" onClick={() => inputRef.current?.click()}>
                        <i className="bi bi-arrow-repeat me-1" />Replace
                    </button>
                    <button type="button" className="btn btn-light border btn-sm rounded-pill flex-fill text-danger" onClick={() => onChange(null)}>
                        <i className="bi bi-trash me-1" />Remove
                    </button>
                </div>
            )}
            <input ref={inputRef} type="file" accept="image/png,image/jpeg,image/webp,image/gif" hidden
                onChange={(e) => { handle(e.target.files?.[0]); e.target.value = ''; }} />
        </div>
    );
}
