/**
 * Keeps the signed-in user's name / username / picture in step across the page and other tabs.
 * publishUser() updates window.TL_USER, localStorage and fires "tl:user-updated";
 * the navbar (public/js/toonlanka.js) and React islands listen with onUserUpdated().
 */
const KEY = 'tl_user';

export function publishUser(user) {
    if (!user) return;
    const detail = {
        id: user.id,
        name: user.name,
        username: user.username,
        initial: user.initial,
        avatar_url: user.avatar_url || null,
        is_author: !!user.is_author,
        ts: Date.now(),
    };
    window.TL_USER = { ...(window.TL_USER || {}), ...detail };
    try {
        localStorage.setItem(KEY, JSON.stringify(detail));
    } catch {
        /* private mode: same-tab event still works */
    }
    window.dispatchEvent(new CustomEvent('tl:user-updated', { detail }));
}

export function forgetUser() {
    try {
        localStorage.removeItem(KEY);
    } catch {
        /* ignore */
    }
}

/** Subscribe to changes for the current user (this tab and other tabs). Returns an unsubscribe function. */
export function onUserUpdated(callback) {
    const mine = (d) => d && window.TL_USER && d.id === window.TL_USER.id;
    const onEvent = (e) => mine(e.detail) && callback(e.detail);
    const onStorage = (e) => {
        if (e.key !== KEY || !e.newValue) return;
        try {
            const d = JSON.parse(e.newValue);
            if (mine(d)) callback(d);
        } catch {
            /* ignore */
        }
    };
    window.addEventListener('tl:user-updated', onEvent);
    window.addEventListener('storage', onStorage);
    return () => {
        window.removeEventListener('tl:user-updated', onEvent);
        window.removeEventListener('storage', onStorage);
    };
}
