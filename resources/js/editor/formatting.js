// Options offered by the chapter editor toolbar. Font families must match
// App\Support\HtmlSanitizer::FONT_FAMILIES or the server strips them.

export const FONT_FAMILIES = [
    { label: 'Default', value: '' },
    { label: 'Merriweather', value: 'Merriweather, Georgia, serif' },
    { label: 'Plus Jakarta Sans', value: 'Plus Jakarta Sans, sans-serif' },
    { label: 'Noto Serif Sinhala', value: 'Noto Serif Sinhala, serif' },
    { label: 'Noto Sans Sinhala', value: 'Noto Sans Sinhala, sans-serif' },
    { label: 'Georgia', value: 'Georgia, serif' },
    { label: 'Courier New', value: 'Courier New, monospace' },
];

// Sizes are stored in em so the reader's A- / A+ controls still scale them.
export const FONT_SIZES = [
    { label: '12', value: '0.75em' },
    { label: '14', value: '0.875em' },
    { label: '16', value: '' },
    { label: '18', value: '1.125em' },
    { label: '20', value: '1.25em' },
    { label: '24', value: '1.5em' },
    { label: '30', value: '1.875em' },
    { label: '36', value: '2.25em' },
];

// Mid-tone colours that stay readable on Light, Sepia and Dark reading themes.
export const TEXT_COLORS = [
    '#ff5a36', '#dc2626', '#ea580c', '#ca8a04', '#16a34a',
    '#0d9488', '#2563eb', '#7c3aed', '#db2777', '#6b7280',
];

export const HIGHLIGHT_COLORS = [
    '#fef08a', '#fed7aa', '#ffe4de', '#fbcfe8', '#e9d5ff',
    '#bfdbfe', '#bbf7d0', '#e5e7eb',
];

/** Normalise a CSS font-family string so it can be compared with the list above. */
export function normalizeFont(value = '') {
    return value.replace(/["']/g, '').replace(/\s*,\s*/g, ', ').trim().toLowerCase();
}
