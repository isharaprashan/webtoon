import { useEffect, useRef, useState } from 'react';

/**
 * Toolbar colour dropdown (text colour or highlight).
 * Opens to the left or right so it never runs off a phone screen.
 */
export default function ColorPicker({ label, icon, colors, value, onPick, onClear, clearLabel = 'Default', swatchStyle = 'text' }) {
    const [open, setOpen] = useState(false);
    const [alignRight, setAlignRight] = useState(false);
    const ref = useRef(null);

    useEffect(() => {
        if (!open) return undefined;
        const close = (e) => {
            if (!ref.current?.contains(e.target)) setOpen(false);
        };
        const esc = (e) => e.key === 'Escape' && setOpen(false);
        document.addEventListener('pointerdown', close);
        document.addEventListener('keydown', esc);
        return () => {
            document.removeEventListener('pointerdown', close);
            document.removeEventListener('keydown', esc);
        };
    }, [open]);

    const toggle = () => {
        const rect = ref.current?.getBoundingClientRect();
        setAlignRight(!!rect && rect.left + 210 > window.innerWidth);
        setOpen((o) => !o);
    };

    return (
        <div className="tl-color" ref={ref}>
            <button type="button" className={`tl-tool tl-tool-color ${open ? 'active' : ''}`} title={label} aria-label={label}
                aria-haspopup="true" aria-expanded={open} onMouseDown={(e) => e.preventDefault()} onClick={toggle}>
                <i className={`bi ${icon}`} />
                <span className="tl-color-bar" style={{ background: value || 'transparent' }} />
            </button>
            {open && (
                <div className={`tl-color-pop ${alignRight ? 'right' : ''}`} role="menu" onMouseDown={(e) => e.preventDefault()}>
                    <div className="tl-color-grid">
                        {colors.map((c) => (
                            <button key={c} type="button" className={`tl-swatch ${value?.toLowerCase() === c ? 'active' : ''}`}
                                title={c} aria-label={`${label} ${c}`}
                                style={swatchStyle === 'text' ? { color: c, background: '#fff' } : { background: c }}
                                onClick={() => { onPick(c); setOpen(false); }}>
                                {swatchStyle === 'text' ? 'A' : ''}
                            </button>
                        ))}
                    </div>
                    <button type="button" className="tl-color-clear" onClick={() => { onClear(); setOpen(false); }}>
                        <i className="bi bi-x-circle me-1" />{clearLabel}
                    </button>
                </div>
            )}
        </div>
    );
}
