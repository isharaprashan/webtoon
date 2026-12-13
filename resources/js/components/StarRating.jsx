import { useState } from 'react';

/** Read-only stars (supports halves) or a 1–5 picker when onChange is given. */
export default function StarRating({ value = 0, onChange, size = 'md', label = 'Rating' }) {
    const [hover, setHover] = useState(0);

    if (!onChange) {
        return (
            <span className={`tl-stars tl-stars-${size}`} role="img" aria-label={`${value || 0} out of 5 stars`}>
                {[1, 2, 3, 4, 5].map((n) => (
                    <i key={n} className={`bi ${value >= n ? 'bi-star-fill' : value >= n - 0.5 ? 'bi-star-half' : 'bi-star'}`} />
                ))}
            </span>
        );
    }

    const shown = hover || value;
    return (
        <span className={`tl-stars tl-stars-${size} tl-stars-input`} role="radiogroup" aria-label={label} onMouseLeave={() => setHover(0)}>
            {[1, 2, 3, 4, 5].map((n) => (
                <button
                    key={n}
                    type="button"
                    role="radio"
                    aria-checked={value === n}
                    aria-label={`${n} star${n > 1 ? 's' : ''}`}
                    className={shown >= n ? 'on' : ''}
                    onMouseEnter={() => setHover(n)}
                    onFocus={() => setHover(n)}
                    onBlur={() => setHover(0)}
                    onClick={() => onChange(n)}
                >
                    <i className={`bi ${shown >= n ? 'bi-star-fill' : 'bi-star'}`} />
                </button>
            ))}
        </span>
    );
}
