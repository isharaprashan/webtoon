import { useEffect, useRef, useState } from 'react';
import { mergeAttributes } from '@tiptap/core';
import Image from '@tiptap/extension-image';
import { NodeViewWrapper, ReactNodeViewRenderer } from '@tiptap/react';

const MIN_WIDTH = 48;
const HANDLES = ['nw', 'ne', 'sw', 'se', 'w', 'e'];
const VALID_ALIGNS = ['left', 'right', 'center', 'full'];

const ALIGN_OPTIONS = [
    ['left', 'bi-layout-text-sidebar-reverse', 'Float Left (Text Wrap Right)'],
    ['right', 'bi-layout-text-sidebar', 'Float Right (Text Wrap Left)'],
    ['center', 'bi-align-center', 'Center Block (No Wrap)'],
    ['full', 'bi-arrows-fullscreen', 'Full Width'],
];

/**
 * Image figure node with Word-style text wrapping, drag-and-drop repositioning,
 * corner resizing, and optional caption.
 *
 * Saved HTML:
 * <figure class="toon-figure toon-figure-{align}" data-align="{align}" style="width: Npx">
 *   <img src alt width height style="width: Npx; height: auto">
 *   <figcaption class="toon-figcaption">...</figcaption>
 * </figure>
 */
export const ResizableImage = Image.extend({
    draggable: true,

    addAttributes() {
        return {
            ...this.parent?.(),
            width: {
                default: null,
                parseHTML: (el) => {
                    const img = el.tagName === 'FIGURE' ? el.querySelector('img') : el;
                    return parseInt(img?.getAttribute('width') || img?.style?.width || el.style?.width, 10) || null;
                },
                renderHTML: (attrs) => (attrs.width ? { width: attrs.width } : {}),
            },
            height: {
                default: null,
                parseHTML: (el) => {
                    const img = el.tagName === 'FIGURE' ? el.querySelector('img') : el;
                    return parseInt(img?.getAttribute('height'), 10) || null;
                },
                renderHTML: (attrs) => (attrs.height ? { height: attrs.height } : {}),
            },
            align: {
                default: 'center',
                parseHTML: (el) => {
                    const raw = el.getAttribute('data-align')
                        || el.querySelector?.('img')?.getAttribute('data-align')
                        || (el.classList?.contains('toon-figure-left') ? 'left'
                            : el.classList?.contains('toon-figure-right') ? 'right'
                                : el.classList?.contains('toon-figure-full') ? 'full'
                                    : 'center');
                    return VALID_ALIGNS.includes(raw) ? raw : 'center';
                },
                renderHTML: (attrs) => ({ 'data-align': VALID_ALIGNS.includes(attrs.align) ? attrs.align : 'center' }),
            },
            caption: {
                default: null,
                parseHTML: (el) => {
                    if (el.tagName !== 'FIGURE') return null;
                    const text = el.querySelector('figcaption')?.textContent?.trim();
                    return text || null;
                },
                renderHTML: () => ({}),
            },
        };
    },

    parseHTML() {
        return [
            {
                tag: 'figure.toon-figure',
                getAttrs: (dom) => {
                    const img = dom.querySelector('img');
                    if (!img || !img.getAttribute('src')) return false;
                    return {};
                },
            },
            {
                tag: 'img[src]',
                getAttrs: (dom) => {
                    if (dom.closest('figure.toon-figure')) return false;
                    return {};
                },
            },
        ];
    },

    renderHTML({ node, HTMLAttributes }) {
        const align = VALID_ALIGNS.includes(node.attrs.align) ? node.attrs.align : 'center';
        const isFull = align === 'full';
        const width = !isFull && node.attrs.width ? node.attrs.width : null;

        const imgAttrs = mergeAttributes(
            this.options.HTMLAttributes,
            {
                src: node.attrs.src,
                alt: node.attrs.alt || '',
                ...(width ? { width, style: `width: ${width}px; height: auto` } : {}),
                ...(node.attrs.height && !isFull ? { height: node.attrs.height } : {}),
                'data-align': align,
            },
        );
        // Remove attributes not belonging on img if any
        delete imgAttrs.caption;

        const figureAttrs = {
            class: `toon-figure toon-figure-${align}`,
            'data-align': align,
            ...(width ? { style: `width: ${width}px` } : {}),
        };

        const caption = typeof node.attrs.caption === 'string' ? node.attrs.caption.trim() : '';
        if (caption) {
            return ['figure', figureAttrs, ['img', imgAttrs], ['figcaption', { class: 'toon-figcaption' }, caption]];
        }
        return ['figure', figureAttrs, ['img', imgAttrs]];
    },

    addNodeView() {
        return ReactNodeViewRenderer(ImageView);
    },
}).configure({ inline: false, allowBase64: false });

function ImageView({ node, updateAttributes, deleteNode, selected, editor }) {
    const { src, alt, width, align: rawAlign, caption } = node.attrs;
    const align = VALID_ALIGNS.includes(rawAlign) ? rawAlign : 'center';
    const isFull = align === 'full';

    const frameRef = useRef(null);
    const imgRef = useRef(null);
    const captionInputRef = useRef(null);
    const [liveWidth, setLiveWidth] = useState(null);
    const [editingCaption, setEditingCaption] = useState(false);
    const [captionDraft, setCaptionDraft] = useState(caption || '');

    useEffect(() => {
        setCaptionDraft(caption || '');
    }, [caption]);

    useEffect(() => {
        if (editingCaption) {
            captionInputRef.current?.focus();
            captionInputRef.current?.select();
        }
    }, [editingCaption]);

    const shownWidth = isFull ? null : (liveWidth ?? width);
    const editable = editor.isEditable;

    const startResize = (dir) => (e) => {
        if (e.button !== undefined && e.button !== 0) return;
        e.preventDefault();
        e.stopPropagation();

        const img = imgRef.current;
        const startWidth = img.getBoundingClientRect().width;
        const ratio = img.naturalWidth ? img.naturalHeight / img.naturalWidth : img.offsetHeight / img.offsetWidth;
        const editorEl = frameRef.current.closest('.ProseMirror') || frameRef.current.parentElement;
        const editorWidth = editorEl.getBoundingClientRect().width;
        const maxWidth = (align === 'left' || align === 'right') ? Math.round(editorWidth * 0.48) : editorWidth;
        const startX = e.clientX;
        const sign = dir.includes('w') ? -1 : 1;
        // A centred image grows on both sides, so mirror the pointer movement.
        const factor = align === 'center' ? 2 : 1;
        let latest = startWidth;

        const onMove = (ev) => {
            latest = Math.round(Math.min(maxWidth, Math.max(MIN_WIDTH, startWidth + sign * (ev.clientX - startX) * factor)));
            setLiveWidth(latest);
        };
        const onUp = () => {
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('pointerup', onUp);
            window.removeEventListener('pointercancel', onUp);
            document.body.classList.remove('tl-resizing');
            setLiveWidth(null);
            updateAttributes({
                ...(isFull ? { align: 'center' } : {}),
                width: latest,
                height: Math.round(latest * ratio),
            });
        };

        document.body.classList.add('tl-resizing');
        window.addEventListener('pointermove', onMove);
        window.addEventListener('pointerup', onUp);
        window.addEventListener('pointercancel', onUp);
    };

    const ratioHeight = () => {
        const img = imgRef.current;
        return img?.naturalWidth && shownWidth ? Math.round((shownWidth * img.naturalHeight) / img.naturalWidth) : null;
    };

    const commitCaption = () => {
        const next = captionDraft.trim();
        setEditingCaption(false);
        if (next !== (caption || '')) {
            updateAttributes({ caption: next || null });
        }
    };

    const handleCaptionKey = (e) => {
        e.stopPropagation();
        if (e.key === 'Enter') {
            e.preventDefault();
            commitCaption();
        } else if (e.key === 'Escape') {
            e.preventDefault();
            setCaptionDraft(caption || '');
            setEditingCaption(false);
        }
    };

    const wrapperStyle = shownWidth ? { width: `${shownWidth}px` } : undefined;

    return (
        <NodeViewWrapper
            as="figure"
            className={`tl-img-node toon-figure toon-figure-${align} ${selected && editable ? 'is-selected' : ''}`}
            data-align={align}
            style={wrapperStyle}
        >
            <div ref={frameRef} className={`tl-img-frame ${selected && editable ? 'selected' : ''}`}>
                <img ref={imgRef} src={src} alt={alt || ''} draggable={false} />

                {editable && (
                    <span
                        className="tl-img-drag-handle"
                        data-drag-handle=""
                        draggable="true"
                        contentEditable={false}
                        title="Drag to reposition image"
                        aria-label="Drag to reposition image"
                    >
                        <i className="bi bi-grip-vertical" />
                    </span>
                )}

                {selected && editable && (
                    <>
                        {HANDLES.map((h) => (
                            <span
                                key={h}
                                className={`tl-img-handle tl-img-handle-${h}`}
                                contentEditable={false}
                                onPointerDown={startResize(h)}
                                aria-hidden="true"
                            />
                        ))}

                        {liveWidth && (
                            <span className="tl-img-size" contentEditable={false}>
                                {liveWidth} × {ratioHeight() ?? '…'}
                            </span>
                        )}

                        <div
                            className={`tl-img-toolbar tl-img-toolbar-${align}`}
                            contentEditable={false}
                            onMouseDown={(e) => e.preventDefault()}
                        >
                            {ALIGN_OPTIONS.map(([a, icon, label]) => (
                                <button
                                    key={a}
                                    type="button"
                                    className={align === a ? 'active' : ''}
                                    title={label}
                                    aria-label={label}
                                    onClick={() => updateAttributes(a === 'full' ? { align: a, width: null, height: null } : { align: a })}
                                >
                                    <i className={`bi ${icon}`} />
                                </button>
                            ))}
                            <span className="tl-img-toolbar-sep" />
                            <button
                                type="button"
                                className={editingCaption || caption ? 'active' : ''}
                                title={caption ? 'Edit caption' : 'Add caption'}
                                aria-label={caption ? 'Edit caption' : 'Add caption'}
                                onClick={() => setEditingCaption((v) => !v)}
                            >
                                <i className="bi bi-card-text" />
                            </button>
                            <button
                                type="button"
                                title="Original size"
                                aria-label="Original size"
                                disabled={!width && !isFull}
                                onClick={() => updateAttributes({ width: null, height: null, ...(isFull ? { align: 'center' } : {}) })}
                            >
                                <i className="bi bi-aspect-ratio" />
                            </button>
                            <button
                                type="button"
                                className="danger"
                                title="Delete image"
                                aria-label="Delete image"
                                onClick={() => deleteNode()}
                            >
                                <i className="bi bi-trash" />
                            </button>
                        </div>
                    </>
                )}
            </div>

            {editable && editingCaption ? (
                <div className="tl-figcaption-edit" contentEditable={false} onMouseDown={(e) => e.stopPropagation()}>
                    <input
                        ref={captionInputRef}
                        type="text"
                        className="form-control form-control-sm tl-figcaption-input"
                        placeholder="Write a caption… (Enter to save)"
                        maxLength={240}
                        value={captionDraft}
                        onChange={(e) => setCaptionDraft(e.target.value)}
                        onBlur={commitCaption}
                        onKeyDown={handleCaptionKey}
                    />
                </div>
            ) : caption ? (
                <figcaption
                    className="tl-figcaption"
                    contentEditable={false}
                    title={editable ? 'Click to edit caption' : undefined}
                    onClick={() => editable && setEditingCaption(true)}
                >
                    {caption}
                </figcaption>
            ) : null}
        </NodeViewWrapper>
    );
}
