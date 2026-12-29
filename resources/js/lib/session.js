// Who is signed in, and their church. A plain reactive object is enough here:
// one user, one church, a handful of functions.
import { reactive } from 'vue';
import { api } from './api';

export const session = reactive({ user: null, church: null, loaded: false });

/** What each role may do. Admins may do everything. */
const ROLES_FOR = {
    money: ['admin', 'treasurer'],
    records: ['admin', 'secretary'],
    settings: ['admin'],
};

export function can(ability) {
    return Boolean(session.user) && (!ability || ROLES_FOR[ability].includes(session.user.role));
}

// The session cookie is hidden from scripts, so this flag is how a new page
// load knows whether asking the server "who am I?" is worth a request.
const HINT = 'signed-in';

function remember(account) {
    session.user = account?.user ?? null;
    session.church = account?.church ?? null;
    session.loaded = true;
    if (session.user) localStorage.setItem(HINT, '1');
    else localStorage.removeItem(HINT);
}

/** Asks the server who we are, once. The route guards wait for this. */
export async function loadSession() {
    if (session.loaded) return;
    if (!localStorage.getItem(HINT)) return remember(null);
    try {
        // quiet: "nobody is signed in" is an answer here, not a reason to redirect
        remember(await api.get('auth/me', { quiet: true }));
    } catch {
        remember(null);
    }
}

export async function signIn(credentials) {
    remember(await api.post('login', credentials));
}

export async function register(details) {
    remember(await api.post('register', details));
}

export async function signOut() {
    try {
        await api.post('auth/logout');
    } catch (error) {
        // 401 means the session had already ended. Anything else means it is still
        // open, and saying otherwise would be unsafe on a shared computer.
        if (error.status !== 401) throw error;
    }
    remember(null);
}

export function forgetSession() {
    remember(null);
}

export function setChurch(church) {
    session.church = church;
}
