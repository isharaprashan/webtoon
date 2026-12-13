import { useRef, useState } from 'react';

const MAX_MB = 10;

/**
 * Compact "Import from Word (.docx)" bar for the chapter editor:
 * pick or drop a .docx, download the ToonLanka template, and a short how-to note.
 */
export default function ImportWordBar({ langLabel, busy, onFile, onError, templateUrl }) {
    const inputRef = useRef(null);
    const [dragging, setDragging] = useState(false);
    const [helpOpen, setHelpOpen] = useState(false);

    const pick = (file) => {
        if (!file) return;
        if (!/\.docx$/i.test(file.name)) {
            onError(/\.doc$/i.test(file.name)
                ? 'Older .doc files are not supported. In Word, use File → Save As → Word Document (.docx).'
                : 'Choose a Word document (.docx).');
            return;
        }
        if (file.size > MAX_MB * 1024 * 1024) {
            onError(`Word files must be ${MAX_MB} MB or smaller.`);
            return;
        }
        onFile(file);
    };

    return (
        <div
            className={`tl-import-bar ${dragging ? 'dragging' : ''} ${busy ? 'busy' : ''}`}
            onDragOver={(e) => {
                if ([...e.dataTransfer.types].includes('Files')) {
                    e.preventDefault();
                    setDragging(true);
                }
            }}
            onDragLeave={(e) => { if (!e.currentTarget.contains(e.relatedTarget)) setDragging(false); }}
            onDrop={(e) => {
                e.preventDefault();
                setDragging(false);
                if (!busy) pick(e.dataTransfer.files[0]);
            }}
        >
            <div className="tl-import-main">
                <span className="tl-import-icon" aria-hidden="true"><i className="bi bi-file-earmark-word" /></span>
                <div className="tl-import-text min-w-0">
                    <strong>{dragging ? 'Drop your .docx here' : 'Write in Word?'}</strong>
                    <span>
                        {busy ? 'Reading your document…' : <>Import a .docx into the <b lang={langLabel.lang}>{langLabel.text}</b> tab (drag &amp; drop works too).</>}
                    </span>
                </div>
            </div>
            <div className="tl-import-actions">
                <button type="button" className="btn btn-tl btn-sm rounded-pill" disabled={busy} onClick={() => inputRef.current?.click()}>
                    {busy ? <span className="spinner-border spinner-border-sm me-1" /> : <i className="bi bi-upload me-1" />}
                    {busy ? 'Importing…' : <>Import<span className="d-none d-sm-inline"> from Word</span> (.docx)</>}
                </button>
                <a href={templateUrl} className="btn btn-light border btn-sm rounded-pill" download title="Download ToonLanka_Chapter_Template.docx">
                    <i className="bi bi-download me-1" />Template<span className="d-none d-md-inline"> (.docx)</span>
                </a>
                <button type="button" className={`btn btn-link btn-sm tl-import-help-btn ${helpOpen ? 'active' : ''}`} aria-expanded={helpOpen}
                    aria-controls="tl-import-help" title="How to format your Word document" onClick={() => setHelpOpen((v) => !v)}>
                    <i className="bi bi-question-circle" /><span className="visually-hidden">How to format your Word document</span>
                </button>
            </div>
            <input ref={inputRef} type="file" hidden
                accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                onChange={(e) => { pick(e.target.files[0]); e.target.value = ''; }} />

            {helpOpen && (
                <div className="tl-import-help" id="tl-import-help">
                    <ul>
                        <li><b>Heading 1</b> on the first line becomes the <b>chapter title</b>.</li>
                        <li>Write the story in <b>Normal</b> paragraphs; use <b>Heading 2/3</b> for section headings.</li>
                        <li><b>Bold</b>, <i>italic</i>, <u>underline</u>, colours, highlights, lists and links are kept.</li>
                        <li>Pictures (Insert → Pictures) are uploaded and can be resized here afterwards.</li>
                        <li>One language per document: import it while the matching tab is open.</li>
                    </ul>
                    <a href={templateUrl} download className="fw-semibold text-tl text-decoration-none">
                        <i className="bi bi-download me-1" />Download ToonLanka_Chapter_Template.docx
                    </a>
                </div>
            )}
        </div>
    );
}
