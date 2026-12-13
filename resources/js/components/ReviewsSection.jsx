import { useEffect, useState } from 'react';
import StarRating from './StarRating';
import { UserAvatar, VerifiedBadge } from './AuthorName';
import { onUserUpdated } from '../lib/userSync';
import { parseApiError } from '../lib/api';

const RATING_WORDS = ['', 'Not for me', 'It was okay', 'Liked it', 'Really liked it', 'Loved it!'];

function timeAgo(iso) {
    const s = Math.max(1, Math.round((Date.now() - new Date(iso).getTime()) / 1000));
    const steps = [[60, 'second'], [60, 'minute'], [24, 'hour'], [7, 'day'], [4.35, 'week'], [12, 'month'], [Infinity, 'year']];
    let v = s;
    for (const [div, unit] of steps) {
        if (v < div) {
            v = Math.floor(v);
            return `${v} ${unit}${v === 1 ? '' : 's'} ago`;
        }
        v /= div;
    }
    return '';
}

/**
 * Ratings & comments for a story. Everyone can read; logged-in readers can rate (1–5) and comment.
 * Guests who try are pointed to log in.
 */
export default function ReviewsSection({ api, props }) {
    const { canRate, isOwner, urls } = props;
    const [user, setUser] = useState(props.user);
    const [summary, setSummary] = useState(props.summary);
    const [myRating, setMyRating] = useState(props.myRating || 0);
    const [comments, setComments] = useState(props.comments);

    // Name or picture changed in Account Settings (this tab or another): update my comments in place.
    useEffect(() => onUserUpdated((me) => {
        setUser((u) => (u ? { ...u, name: me.name, initial: me.initial, avatar_url: me.avatar_url } : u));
        setComments((list) => list.map((c) => (c.user.id === me.id
            ? { ...c, user: { ...c.user, name: me.name, username: me.username, initial: me.initial, avatar_url: me.avatar_url } }
            : c)));
    }), []);
    const [total, setTotal] = useState(props.total);
    const [nextPage, setNextPage] = useState(props.nextPage);
    const [body, setBody] = useState('');
    const [pendingRating, setPendingRating] = useState(0);
    const [busy, setBusy] = useState(false);
    const [loadingMore, setLoadingMore] = useState(false);
    const [error, setError] = useState('');
    const [notice, setNotice] = useState('');

    const flash = (msg) => {
        setNotice(msg);
        setTimeout(() => setNotice(''), 3000);
    };

    async function rate(n) {
        if (!user) return (window.location.href = urls.login);
        const before = myRating;
        setMyRating(n);
        setError('');
        try {
            const { data } = await api.post('/rating', { rating: n });
            setSummary(data.summary);
            flash(data.message);
            setComments((list) => list.map((c) => (c.can_delete ? { ...c, rating: n } : c)));
        } catch (err) {
            setMyRating(before);
            setError(parseApiError(err).message);
        }
    }

    async function submit(e) {
        e.preventDefault();
        if (!user) return (window.location.href = urls.login);
        if (body.trim().length < 2) return setError('Write a little more before posting.');
        setBusy(true);
        setError('');
        try {
            const payload = { body };
            if (canRate && pendingRating && pendingRating !== myRating) payload.rating = pendingRating;
            const { data } = await api.post('/comments', payload);
            setComments((list) => [data.comment, ...list]);
            setTotal((t) => t + 1);
            setSummary(data.summary);
            if (data.my_rating) setMyRating(data.my_rating);
            setBody('');
            setPendingRating(0);
            flash(data.message);
        } catch (err) {
            setError(parseApiError(err).message);
        } finally {
            setBusy(false);
        }
    }

    async function remove(id) {
        if (!window.confirm('Delete your comment?')) return;
        try {
            await api.delete(`/comments/${id}`, { baseURL: '/api' });
            setComments((list) => list.filter((c) => c.id !== id));
            setTotal((t) => Math.max(0, t - 1));
        } catch (err) {
            setError(parseApiError(err).message);
        }
    }

    async function loadMore() {
        setLoadingMore(true);
        try {
            const { data } = await api.get('/comments', { params: { page: nextPage } });
            setComments((list) => [...list, ...data.data.filter((c) => !list.some((x) => x.id === c.id))]);
            setNextPage(data.next_page);
        } catch (err) {
            setError(parseApiError(err).message);
        } finally {
            setLoadingMore(false);
        }
    }

    const maxBar = Math.max(1, ...Object.values(summary.distribution));

    return (
        <section className="card border-0 shadow-sm rounded-4 p-3 p-md-4 tl-reviews" aria-labelledby="reviews-title">
            <div className="d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
                <h2 id="reviews-title" className="h5 fw-bold mb-0"><i className="bi bi-chat-heart me-2 text-tl" />Ratings &amp; Reviews</h2>
                <span className="text-muted small">{total} {total === 1 ? 'comment' : 'comments'}</span>
            </div>

            {/* Summary */}
            <div className="tl-rating-summary">
                <div className="tl-rating-score">
                    <div className="tl-rating-big">{summary.average ? summary.average.toFixed(1) : '–'}<span> ★</span></div>
                    <StarRating value={summary.average || 0} size="sm" />
                    <div className="small text-muted mt-1">{summary.count ? `${summary.count} ${summary.count === 1 ? 'rating' : 'ratings'}` : 'No ratings yet'}</div>
                </div>
                <div className="tl-rating-bars" aria-label="Rating distribution">
                    {[5, 4, 3, 2, 1].map((r) => (
                        <div className="tl-rating-row" key={r} title={`${summary.distribution[r]} × ${r} stars`}>
                            <span>{r}<i className="bi bi-star-fill" /></span>
                            <div className="tl-rating-track"><div style={{ width: `${(summary.distribution[r] / maxBar) * 100}%` }} /></div>
                            <span className="text-muted">{summary.distribution[r]}</span>
                        </div>
                    ))}
                </div>
                <div className="tl-rating-mine">
                    {isOwner ? (
                        <p className="small text-muted mb-0"><i className="bi bi-info-circle me-1" />Authors can't rate their own story, but you can reply in the comments.</p>
                    ) : user ? (
                        <>
                            <div className="small fw-semibold mb-1">{myRating ? 'Your rating' : 'Rate this story'}</div>
                            <StarRating value={myRating} onChange={rate} size="lg" label="Your rating" />
                            <div className="small text-muted mt-1">{RATING_WORDS[myRating] || 'Tap a star'}</div>
                        </>
                    ) : (
                        <>
                            <div className="small fw-semibold mb-1">Rate this story</div>
                            <a href={urls.login} className="tl-stars tl-stars-lg tl-stars-guest" aria-label="Log in to rate">
                                {[1, 2, 3, 4, 5].map((n) => <i key={n} className="bi bi-star" />)}
                            </a>
                            <div className="small text-muted mt-1"><a href={urls.login} className="text-tl fw-semibold text-decoration-none">Log in</a> to rate</div>
                        </>
                    )}
                </div>
            </div>

            {/* Comment form */}
            {user ? (
                <form className="tl-comment-form" onSubmit={submit}>
                    <UserAvatar user={user} />
                    <div className="flex-grow-1 min-w-0">
                        <textarea
                            className="form-control"
                            rows="3"
                            maxLength={2000}
                            placeholder="Share what you thought about this story…"
                            value={body}
                            onChange={(e) => setBody(e.target.value)}
                            aria-label="Your comment"
                        />
                        <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                            {canRate && !myRating ? (
                                <span className="d-flex align-items-center gap-2 small text-muted">
                                    Add stars: <StarRating value={pendingRating} onChange={setPendingRating} size="sm" label="Rating with your comment" />
                                </span>
                            ) : <span className="small text-muted">{body.length}/2000</span>}
                            <button type="submit" className="btn btn-tl btn-sm rounded-pill px-4" disabled={busy || body.trim().length < 2}>
                                {busy ? <span className="spinner-border spinner-border-sm me-1" /> : <i className="bi bi-send me-1" />}Post
                            </button>
                        </div>
                    </div>
                </form>
            ) : (
                <div className="tl-comment-guest">
                    <i className="bi bi-chat-dots fs-4 text-tl" />
                    <div className="flex-grow-1">
                        <div className="fw-semibold">Join the conversation</div>
                        <div className="small text-muted">Log in to rate this story and leave a comment.</div>
                    </div>
                    <div className="d-flex gap-2">
                        <a href={urls.login} className="btn btn-tl btn-sm rounded-pill px-3">Log in</a>
                        <a href={urls.register} className="btn btn-outline-tl btn-sm rounded-pill px-3">Sign up</a>
                    </div>
                </div>
            )}

            {(error || notice) && (
                <div className={`small mt-2 ${error ? 'text-danger' : 'text-success'}`} role="status">
                    <i className={`bi ${error ? 'bi-exclamation-circle' : 'bi-check-circle'} me-1`} />{error || notice}
                </div>
            )}

            {/* Comments */}
            <div className="tl-comments">
                {comments.length === 0 ? (
                    <div className="text-center text-muted small py-4">No comments yet. Be the first to share your thoughts!</div>
                ) : comments.map((c) => (
                    <article className="tl-comment" key={c.id}>
                        <UserAvatar user={c.user} />
                        <div className="min-w-0 flex-grow-1">
                            <div className="tl-comment-head">
                                <span className="fw-semibold d-inline-flex align-items-center gap-1 min-w-0">
                                    {c.user.url ? <a href={c.user.url} className="text-reset text-decoration-none text-truncate">{c.user.name}</a> : <span className="text-truncate">{c.user.name}</span>}
                                    <VerifiedBadge user={c.user} />
                                </span>
                                {c.rating ? <StarRating value={c.rating} size="xs" /> : null}
                                <time className="text-muted small" dateTime={c.created_at} title={new Date(c.created_at).toLocaleString()}>{timeAgo(c.created_at)}</time>
                                {c.can_delete && (
                                    <button type="button" className="btn btn-link btn-sm text-muted p-0 ms-auto" onClick={() => remove(c.id)} aria-label="Delete comment">
                                        <i className="bi bi-trash" />
                                    </button>
                                )}
                            </div>
                            <p className="tl-comment-body">{c.body}</p>
                        </div>
                    </article>
                ))}
            </div>

            {nextPage && (
                <div className="text-center mt-2">
                    <button type="button" className="btn btn-light border btn-sm rounded-pill px-4" onClick={loadMore} disabled={loadingMore}>
                        {loadingMore ? 'Loading…' : 'Show more comments'}
                    </button>
                </div>
            )}
        </section>
    );
}
