// A small wrapper around fetch for our own API. The browser sends the session
// cookie by itself; we add the CSRF token that Laravel expects on every write.

export class ApiError extends Error {
    constructor(status, payload) {
        const error = payload?.error;
        const fields = error && typeof error === 'object' ? error : {};
        super(
            typeof error === 'string' ? error : status === 422 ? 'Please check the marked fields.' : fallback(status),
        );
        this.status = status;
        // Laravel lists every message for a field; the first one is enough to show.
        this.fields = Object.fromEntries(Object.entries(fields).map(([name, messages]) => [name, messages[0]]));
    }
}

function fallback(status) {
    if (status === 429) return 'Too many tries. Please wait a minute and try again.';
    if (status === 403) return 'Your role does not allow this.';
    return 'Something went wrong. Please try again.';
}

let onSignedOut = () => {};

/** What to do when the server says the session has ended. Set once, at start-up. */
export function whenSignedOut(handler) {
    onSignedOut = handler;
}

function csrfToken() {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : null;
}

function refreshCsrfToken() {
    return fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' });
}

async function request(method, path, body, { retried = false, quiet = false } = {}) {
    const headers = { Accept: 'application/json' };
    const isFile = body instanceof FormData;
    if (method !== 'GET') {
        if (!csrfToken()) await refreshCsrfToken();
        headers['X-XSRF-TOKEN'] = csrfToken();
        if (body && !isFile) headers['Content-Type'] = 'application/json';
    }

    let response;
    try {
        response = await fetch('/api/' + path, {
            method,
            headers,
            credentials: 'same-origin',
            body: isFile ? body : body ? JSON.stringify(body) : undefined,
        });
    } catch {
        throw new ApiError(0, { error: 'Could not reach the server. Check your connection.' });
    }

    // 419: the CSRF token went stale. Get a new one and try once more.
    if (response.status === 419 && !retried) {
        await refreshCsrfToken();
        return request(method, path, body, { retried: true, quiet });
    }

    const payload = await response.json().catch(() => null);
    if (response.ok) return payload?.data ?? null;
    if (response.status === 401 && !quiet) onSignedOut();
    throw new ApiError(response.status, payload);
}

export const api = {
    get: (path, options) => request('GET', path, undefined, options),
    post: (path, body) => request('POST', path, body),
    put: (path, body) => request('PUT', path, body),
    delete: (path) => request('DELETE', path),
    upload(path, file) {
        const form = new FormData();
        form.append('file', file);
        return request('POST', path, form);
    },
};
