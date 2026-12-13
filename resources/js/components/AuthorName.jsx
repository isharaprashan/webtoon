import { useState } from 'react';
import { getImageUrl } from '../lib/images';

/** Author byline: name (linked to the author page when known) plus the verified ✓ badge. */
export function VerifiedBadge({ user, className = '' }) {
    if (!user?.is_verified) return null;
    return (
        <span className={`tl-verified ${className}`} title="Verified author" aria-label="Verified author">
            <i className="bi bi-patch-check-fill" />
        </span>
    );
}

/** Round profile picture, or the coloured initial when there is none. */
export function UserAvatar({ user, size = 'sm', className = '' }) {
    const [broken, setBroken] = useState(null);
    if (user?.avatar_url && broken !== user.avatar_url) {
        return <img src={getImageUrl(user.avatar_url)} alt="" className={`tl-avatar tl-avatar-img tl-avatar-${size} ${className}`} referrerPolicy="no-referrer" loading="lazy" onError={() => setBroken(user.avatar_url)} />;
    }
    return <span className={`tl-avatar tl-avatar-${size} ${className}`} aria-hidden="true">{user?.initial || '?'}</span>;
}

export default function AuthorName({ author, link = true }) {
    if (!author) return null;
    const name = link && author.url
        ? <a href={author.url} className="text-reset text-decoration-none tl-author-link">{author.name}</a>
        : author.name;
    return (
        <div className="fw-bold d-flex align-items-center gap-1 min-w-0">
            <span className="text-truncate">{name}</span>
            <VerifiedBadge user={author} />
        </div>
    );
}
