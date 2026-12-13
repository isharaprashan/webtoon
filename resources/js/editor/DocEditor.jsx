import { useRef, useState } from 'react';
import { EditorContent, useEditor, useEditorState } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import TextAlign from '@tiptap/extension-text-align';
import Highlight from '@tiptap/extension-highlight';
import { Color, FontFamily, FontSize, TextStyle } from '@tiptap/extension-text-style';
import { Placeholder } from '@tiptap/extensions';
import { ResizableImage } from './ResizableImage';
import ColorPicker from './ColorPicker';
import { FONT_FAMILIES, FONT_SIZES, HIGHLIGHT_COLORS, normalizeFont, TEXT_COLORS } from './formatting';
import { checkImage } from '../lib/images';

/**
 * Word / Google Docs style editor used by the chapter writing studio.
 * Renders a sticky formatting toolbar above a centred "page"; `header` (e.g. the
 * chapter title field) is placed at the top of that page. `onUpload(file)` resolves to
 * { url, width, height } from POST /api/upload-image (folder=chapters).
 */
export default function DocEditor({ value, onChange, onUpload, placeholder, lang, onError, title, header }) {
    const fileRef = useRef(null);
    const pageRef = useRef(null);
    const [uploading, setUploading] = useState(false);
    const [linkOpen, setLinkOpen] = useState(false);
    const [linkUrl, setLinkUrl] = useState('');
    const [moreOpen, setMoreOpen] = useState(false);
    const [dropY, setDropY] = useState(null);

    const insertFiles = async (ed, files, pos) => {
        const images = [...files].filter((f) => f.type.startsWith('image/'));
        if (!images.length) return false;
        for (const file of images) {
            const problem = checkImage(file);
            if (problem) {
                onError(problem);
                continue;
            }
            setUploading(true);
            try {
                const { url, width, height } = await onUpload(file);
                // Start at the image's own size, but never wider than the page.
                const pageWidth = ed.view.dom.clientWidth - 2;
                const w = width && pageWidth ? Math.min(width, pageWidth) : null;
                const node = {
                    type: 'image',
                    attrs: { src: url, alt: altFrom(file), width: w, height: w && width ? Math.round((w * height) / width) : null, align: 'center' },
                };
                const chain = ed.chain().focus();
                (typeof pos === 'number' ? chain.insertContentAt(pos, node) : chain.insertContent(node)).run();
            } catch (e) {
                onError(e.message || 'Image upload failed.');
            } finally {
                setUploading(false);
            }
        }
        return true;
    };

    const editor = useEditor({
        extensions: [
            StarterKit.configure({
                heading: { levels: [1, 2, 3] },
                code: false,
                codeBlock: false,
                link: { openOnClick: false, autolink: true, defaultProtocol: 'https' },
            }),
            TextStyle,
            FontFamily,
            FontSize,
            Color,
            Highlight.configure({ multicolor: true }),
            TextAlign.configure({ types: ['heading', 'paragraph'] }),
            ResizableImage,
            Placeholder.configure({ placeholder }),
        ],
        content: value || '',
        immediatelyRender: true,
        editorProps: {
            attributes: { class: 'tl-doc-content tl-story-body', lang, spellcheck: 'true', 'aria-label': `${title} content` },
            handlePaste: (view, event) => {
                const files = event.clipboardData?.files;
                if (files?.length && [...files].some((f) => f.type.startsWith('image/'))) {
                    insertRef.current(editorRef.current, files);
                    return true;
                }
                return false;
            },
            handleDrop: (view, event, _slice, moved) => {
                setDropY(null);
                const files = event.dataTransfer?.files;
                if (moved || !files?.length || ![...files].some((f) => f.type.startsWith('image/'))) return false;
                const pos = view.posAtCoords({ left: event.clientX, top: event.clientY })?.pos;
                event.preventDefault();
                insertRef.current(editorRef.current, files, pos);
                return true;
            },
            handleDOMEvents: {
                dragover: (view, event) => {
                    const isFileDrag = event.dataTransfer?.types?.includes('Files');
                    if (!view.dragging && !isFileDrag) return false;
                    const pageEl = pageRef.current;
                    const coords = view.posAtCoords({ left: event.clientX, top: event.clientY });
                    if (!pageEl || !coords) return false;

                    const $pos = view.state.doc.resolve(coords.pos);
                    const blockPos = $pos.depth >= 1 ? $pos.before(1) : Math.max(0, coords.pos - 1);
                    const dom = view.nodeDOM(blockPos);
                    const el = dom instanceof Element ? dom : dom?.parentElement;
                    if (!el) return false;

                    const rect = el.getBoundingClientRect();
                    const pageRect = pageEl.getBoundingClientRect();
                    const above = event.clientY < rect.top + rect.height / 2;
                    const lineY = (above ? rect.top - 2 : rect.bottom + 2) - pageRect.top;
                    setDropY(Math.max(0, Math.round(lineY)));
                    return false;
                },
                dragleave: (_view, event) => {
                    if (!pageRef.current?.contains(event.relatedTarget)) {
                        setDropY(null);
                    }
                    return false;
                },
                dragend: () => {
                    setDropY(null);
                    return false;
                },
            },
        },
        onUpdate: ({ editor: ed }) => onChange(ed.isEmpty ? '' : ed.getHTML()),
    });
    const editorRef = useRef(null);
    editorRef.current = editor;
    const insertRef = useRef(insertFiles);
    insertRef.current = insertFiles;

    const state = useEditorState({
        editor,
        selector: ({ editor: ed }) => {
            const style = ed.getAttributes('textStyle');
            return {
                canUndo: ed.can().undo(),
                canRedo: ed.can().redo(),
                block: [1, 2, 3].map((l) => (ed.isActive('heading', { level: l }) ? `h${l}` : null)).find(Boolean) || 'p',
                fontFamily: style.fontFamily || '',
                fontSize: style.fontSize || '',
                color: style.color || '',
                highlight: ed.getAttributes('highlight').color || '',
                bold: ed.isActive('bold'),
                italic: ed.isActive('italic'),
                underline: ed.isActive('underline'),
                strike: ed.isActive('strike'),
                quote: ed.isActive('blockquote'),
                bullet: ed.isActive('bulletList'),
                ordered: ed.isActive('orderedList'),
                link: ed.isActive('link'),
                align: ['center', 'right', 'justify'].find((a) => ed.isActive({ textAlign: a })) || 'left',
            };
        },
    });

    if (!editor || !state) return null;
    const run = (fn) => () => fn(editor.chain().focus()).run();

    const setBlock = (e) => {
        const v = e.target.value;
        const chain = editor.chain().focus();
        (v === 'p' ? chain.setParagraph() : chain.setHeading({ level: Number(v[1]) })).run();
    };

    const setFont = (e) => {
        const v = e.target.value;
        const chain = editor.chain().focus();
        (v ? chain.setFontFamily(v) : chain.unsetFontFamily()).run();
    };

    const setSize = (e) => {
        const v = e.target.value;
        const chain = editor.chain().focus();
        (v ? chain.setFontSize(v) : chain.unsetFontSize()).run();
    };

    const fontValue = FONT_FAMILIES.find((f) => f.value && normalizeFont(f.value) === normalizeFont(state.fontFamily))?.value ?? '';
    const sizeKnown = FONT_SIZES.some((s) => s.value === state.fontSize);

    const openLink = () => {
        setLinkUrl(editor.getAttributes('link').href || '');
        setLinkOpen((o) => !o);
    };

    const applyLink = (e) => {
        e.preventDefault();
        let url = linkUrl.trim();
        if (!url) {
            editor.chain().focus().extendMarkRange('link').unsetLink().run();
        } else {
            if (!/^(https?:\/\/|mailto:)/i.test(url)) url = `https://${url}`;
            const chain = editor.chain().focus().extendMarkRange('link');
            if (editor.state.selection.empty && !state.link) {
                chain.insertContent({ type: 'text', text: url, marks: [{ type: 'link', attrs: { href: url } }] });
            } else {
                chain.setLink({ href: url });
            }
            chain.run();
        }
        setLinkOpen(false);
    };

    return (
        <div className="tl-doc-editor">
            <div className={`tl-doc-toolbar ${moreOpen ? 'expanded' : ''}`} role="toolbar" aria-label={`${title} formatting`}>
                <div className="tl-tool-group">
                    <Btn icon="bi-arrow-counterclockwise" label="Undo" disabled={!state.canUndo} onClick={run((c) => c.undo())} />
                    <Btn icon="bi-arrow-clockwise" label="Redo" disabled={!state.canRedo} onClick={run((c) => c.redo())} className="tl-m-hide" />
                </div>

                <div className="tl-tool-group">
                    <select className="form-select form-select-sm tl-tool-select tl-select-block" value={state.block} onChange={setBlock} aria-label="Paragraph style">
                        <option value="p">Normal text</option>
                        <option value="h1">Heading 1</option>
                        <option value="h2">Heading 2</option>
                        <option value="h3">Heading 3</option>
                    </select>
                </div>

                <div className="tl-tool-group tl-tool-secondary">
                    <select className="form-select form-select-sm tl-tool-select tl-select-font" value={fontValue} onChange={setFont} aria-label="Font family">
                        {FONT_FAMILIES.map((f) => (
                            <option key={f.label} value={f.value} style={f.value ? { fontFamily: f.value } : undefined}>{f.label}</option>
                        ))}
                    </select>
                    <select className="form-select form-select-sm tl-tool-select tl-select-size" value={sizeKnown ? state.fontSize : ''} onChange={setSize} aria-label="Font size">
                        {FONT_SIZES.map((s) => <option key={s.label} value={s.value}>{s.label}</option>)}
                    </select>
                </div>

                <div className="tl-tool-group">
                    <Btn icon="bi-type-bold" label="Bold (Ctrl+B)" active={state.bold} onClick={run((c) => c.toggleBold())} />
                    <Btn icon="bi-type-italic" label="Italic (Ctrl+I)" active={state.italic} onClick={run((c) => c.toggleItalic())} />
                    <Btn icon="bi-type-underline" label="Underline (Ctrl+U)" active={state.underline} onClick={run((c) => c.toggleUnderline())} className="tl-m-hide" />
                    <Btn icon="bi-type-strikethrough" label="Strikethrough" active={state.strike} onClick={run((c) => c.toggleStrike())} className="tl-m-hide" />
                </div>

                <div className="tl-tool-group tl-tool-secondary">
                    <ColorPicker label="Text color" icon="bi-fonts" colors={TEXT_COLORS} value={state.color}
                        onPick={(c) => editor.chain().focus().setColor(c).run()}
                        onClear={() => editor.chain().focus().unsetColor().run()} />
                    <ColorPicker label="Highlight" icon="bi-highlighter" colors={HIGHLIGHT_COLORS} value={state.highlight} swatchStyle="fill"
                        clearLabel="No highlight"
                        onPick={(c) => editor.chain().focus().setHighlight({ color: c }).run()}
                        onClear={() => editor.chain().focus().unsetHighlight().run()} />
                </div>

                <div className="tl-tool-group tl-tool-secondary">
                    {['left', 'center', 'right', 'justify'].map((a) => (
                        <Btn key={a} icon={`bi-text-${a === 'justify' ? 'paragraph' : a}`} label={`Align ${a}`} active={state.align === a}
                            onClick={run((c) => c.setTextAlign(a))} />
                    ))}
                </div>

                <div className="tl-tool-group tl-tool-secondary">
                    <Btn icon="bi-list-ul" label="Bullet list" active={state.bullet} onClick={run((c) => c.toggleBulletList())} />
                    <Btn icon="bi-list-ol" label="Numbered list" active={state.ordered} onClick={run((c) => c.toggleOrderedList())} />
                    <Btn icon="bi-quote" label="Blockquote" active={state.quote} onClick={run((c) => c.toggleBlockquote())} />
                    <Btn icon="bi-hr" label="Horizontal divider" onClick={run((c) => c.setHorizontalRule())} />
                    <Btn icon="bi-link-45deg" label="Insert link" active={state.link || linkOpen} onClick={openLink} />
                </div>

                <button type="button" className="btn btn-sm tl-insert-image" disabled={uploading} title="Insert Image"
                    onMouseDown={(e) => e.preventDefault()} onClick={() => fileRef.current?.click()}>
                    {uploading
                        ? <><span className="spinner-border spinner-border-sm" /><span className="tl-insert-label ms-1">Uploading…</span></>
                        : <><i className="bi bi-image" /><span className="tl-insert-label ms-1">Insert Image</span></>}
                </button>
                <input ref={fileRef} type="file" accept="image/png,image/jpeg,image/webp,image/gif" hidden
                    onChange={(e) => { insertFiles(editor, e.target.files); e.target.value = ''; }} />

                <button type="button" className={`tl-tool tl-more-toggle ${moreOpen ? 'active' : ''}`} aria-expanded={moreOpen}
                    title={moreOpen ? 'Fewer tools' : 'More tools'} aria-label={moreOpen ? 'Fewer tools' : 'More tools'}
                    onMouseDown={(e) => e.preventDefault()} onClick={() => setMoreOpen((o) => !o)}>
                    <i className={`bi ${moreOpen ? 'bi-chevron-up' : 'bi-three-dots'}`} />
                </button>
            </div>

            {linkOpen && (
                <form className="tl-link-bar tl-doc-link-bar" onSubmit={applyLink}>
                    <i className="bi bi-link-45deg text-muted" />
                    <input autoFocus type="text" inputMode="url" className="form-control form-control-sm" placeholder="Paste or type a link (https://…)"
                        value={linkUrl} onChange={(e) => setLinkUrl(e.target.value)} />
                    <button className="btn btn-sm btn-tl rounded-pill px-3">Apply</button>
                    {state.link && (
                        <button type="button" className="btn btn-sm btn-light border rounded-pill"
                            onClick={() => { editor.chain().focus().extendMarkRange('link').unsetLink().run(); setLinkOpen(false); }}>
                            Remove
                        </button>
                    )}
                    <button type="button" className="btn btn-sm btn-link text-muted px-1" aria-label="Close link bar" onClick={() => setLinkOpen(false)}>
                        <i className="bi bi-x-lg" />
                    </button>
                </form>
            )}

            <div className="tl-doc-desk">
                <div className="tl-doc-page" ref={pageRef}>
                    {dropY !== null && <div className="tl-drop-indicator" style={{ top: `${dropY}px` }} aria-hidden="true" />}
                    {header}
                    <EditorContent editor={editor} />
                </div>
            </div>
        </div>
    );
}

function Btn({ icon, label, active, disabled, onClick, className = '' }) {
    return (
        <button type="button" className={`tl-tool ${active ? 'active' : ''} ${className}`} onClick={onClick} disabled={disabled}
            title={label} aria-label={label} aria-pressed={active ?? undefined} onMouseDown={(e) => e.preventDefault()}>
            <i className={`bi ${icon}`} />
        </button>
    );
}

function altFrom(file) {
    return file.name.replace(/\.[^.]+$/, '').replace(/[-_]+/g, ' ').slice(0, 120);
}
