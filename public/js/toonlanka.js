/**
 * ToonLanka site-wide helpers (no build step):
 *  - [data-tl-toggle] buttons: Save to Library / Follow Author (logged-in only; guests go to login)
 *  - Navbar notification bell: unread badge, dropdown list, polling, mark-all-read
 *  - window.tlToast(message) for small confirmations
 */
(function () {
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

    async function tlFetch(url, method = 'GET', body = null) {
        const res = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf(),
            },
            body: body ? JSON.stringify(body) : null,
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const err = new Error(data.message || 'Something went wrong. Please try again.');
            err.status = res.status;
            throw err;
        }
        return data;
    }
    window.tlFetch = tlFetch;

    function loginUrl() {
        const back = location.pathname + location.search;
        return `${window.TL_LOGIN_URL || '/login'}?return=${encodeURIComponent(back)}`;
    }
    window.tlLoginUrl = loginUrl;

    let toastTimer;
    window.tlToast = function (message, type = 'success') {
        let el = document.getElementById('tl-site-toast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'tl-site-toast';
            el.className = 'tl-site-toast';
            el.setAttribute('role', 'status');
            document.body.appendChild(el);
        }
        el.textContent = message;
        el.dataset.type = type;
        el.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.remove('show'), 3200);
    };

    // ---- Toggle buttons (favorite / follow) ----
    function paint(btn, active, count) {
        btn.classList.toggle('active', active);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        const label = btn.querySelector('[data-label]');
        const icon = btn.querySelector('i');
        if (label) label.textContent = active ? btn.dataset.activeLabel : btn.dataset.inactiveLabel;
        if (icon) icon.className = 'bi ' + (active ? btn.dataset.activeIcon : btn.dataset.inactiveIcon);
        if (count !== undefined && btn.dataset.countTarget) {
            document.querySelectorAll(btn.dataset.countTarget).forEach((el) => { el.textContent = Number(count).toLocaleString(); });
        }
    }

    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-tl-toggle]');
        if (!btn) return;
        e.preventDefault();
        if (!window.TL_USER) {
            location.href = loginUrl();
            return;
        }
        if (btn.disabled) return;
        btn.disabled = true;
        try {
            const data = await tlFetch(btn.dataset.url, 'POST');
            // Keep every button for the same target in sync (e.g. sidebar + header).
            document.querySelectorAll(`[data-tl-toggle][data-url="${btn.dataset.url}"]`).forEach((b) => paint(b, data.active, data.count));
            if (data.message) window.tlToast(data.message);
        } catch (err) {
            if (err.status === 401 || err.status === 419) location.href = loginUrl();
            else window.tlToast(err.message, 'error');
        } finally {
            btn.disabled = false;
        }
    });

    // ---- Notification bell ----
    const bells = () => document.querySelectorAll('[data-tl-bell]');
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function renderBell(data) {
        bells().forEach((bell) => {
            const badge = bell.querySelector('[data-tl-bell-count]');
            badge.textContent = data.unread > 9 ? '9+' : data.unread;
            badge.classList.toggle('d-none', !data.unread);
            const list = bell.querySelector('[data-tl-bell-list]');
            list.innerHTML = data.items.length
                ? data.items.map((n) => `
                    <a href="${esc(n.url)}" class="tl-bell-item ${n.read ? '' : 'unread'}">
                        <span class="tl-bell-icon"><i class="bi bi-book"></i></span>
                        <span class="min-w-0"><span class="d-block">${esc(n.text)}</span><small class="text-muted">${esc(n.time)}</small></span>
                    </a>`).join('')
                : '<div class="text-center text-muted small py-4 px-3"><i class="bi bi-bell-slash d-block fs-4 mb-1"></i>No notifications yet. Follow authors to hear about new chapters.</div>';
        });
    }

    async function refreshBell() {
        try { renderBell(await tlFetch('/api/notifications')); } catch { /* signed out or offline */ }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!window.TL_USER || !bells().length) return;
        refreshBell();
        setInterval(() => { if (!document.hidden) refreshBell(); }, 60000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) refreshBell(); });
        bells().forEach((bell) => bell.addEventListener('show.bs.dropdown', refreshBell));
        document.addEventListener('click', async (e) => {
            if (!e.target.closest('[data-tl-bell-readall]')) return;
            await tlFetch('/api/notifications/read-all', 'POST').catch(() => null);
            refreshBell();
        });
    });

    // ---- Live profile sync: Account Settings publishes "tl:user-updated" (and localStorage for other tabs) ----
    function avatarNode(me, big) {
        if (me.avatar_url) {
            const img = document.createElement('img');
            img.src = me.avatar_url;
            img.alt = '';
            img.referrerPolicy = 'no-referrer';
            img.className = big ? 'tl-author-avatar tl-avatar-img' : 'tl-nav-avatar';
            return img;
        }
        if (big) {
            const d = document.createElement('div');
            d.className = 'tl-author-avatar';
            d.textContent = me.initial || '?';
            return d;
        }
        const i = document.createElement('i');
        i.className = 'bi bi-person-circle me-1 text-tl';
        return i;
    }

    function applyMe(me) {
        if (!me || !window.TL_USER || me.id !== window.TL_USER.id) return;
        Object.assign(window.TL_USER, me);
        document.querySelectorAll('[data-tl-me="name"]').forEach((el) => { el.textContent = me.name; });
        document.querySelectorAll('[data-tl-me="username"]').forEach((el) => { el.textContent = me.username; });
        document.querySelectorAll('[data-tl-me="avatar"]').forEach((el) => el.replaceChildren(avatarNode(me, false)));
        document.querySelectorAll('[data-tl-me="avatar-lg"]').forEach((el) => el.replaceChildren(avatarNode(me, true)));
    }

    window.addEventListener('tl:user-updated', (e) => applyMe(e.detail));
    window.addEventListener('storage', (e) => {
        if (e.key !== 'tl_user' || !e.newValue) return;
        try { applyMe(JSON.parse(e.newValue)); } catch { /* ignore */ }
    });

    // ---- Broken uploaded pictures: show a placeholder instead of a broken-image icon ----
    document.addEventListener('error', (e) => {
        const img = e.target;
        if (!(img instanceof HTMLImageElement) || img.dataset.fallback === '1') return;
        if (!/\/(uploads|storage)\/|googleusercontent/.test(img.currentSrc || img.src)) return;
        img.dataset.fallback = '1';
        const isAvatar = img.matches('.tl-avatar, .tl-nav-avatar, .tl-author-avatar, .tl-avatar-img');
        img.src = isAvatar ? '/images/avatar-placeholder.svg' : '/images/placeholder.svg';
    }, true);
})();

