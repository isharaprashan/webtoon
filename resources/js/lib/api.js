import axios from 'axios';

/**
 * Axios client for the Laravel API. Pages are served by Laravel on the same site,
 * so requests carry the web session cookie and axios sends the XSRF-TOKEN header
 * automatically (Sanctum stateful API).
 */
export function createApi(baseURL) {
    return axios.create({
        baseURL,
        withCredentials: true,
        withXSRFToken: true,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });
}

/** Laravel error response -> { message, fields } */
export function parseApiError(err, fallback = 'Something went wrong. Please try again.') {
    const res = err?.response;
    if (!res) return { message: 'Network error. Check your connection and try again.', fields: {} };
    if (res.status === 401 || res.status === 419) {
        return { message: 'Your session has expired. Please log in again in another tab, then retry.', fields: {} };
    }
    const fields = res.data?.errors || {};
    const list = Object.values(fields).flat();
    return { message: list.length ? list.join(' ') : res.data?.message || fallback, fields };
}

/** Read JSON props that Blade printed into a data attribute. */
export function readProps(el) {
    try {
        return JSON.parse(el.dataset.props || '{}');
    } catch {
        return {};
    }
}
