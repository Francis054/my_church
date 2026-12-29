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

function remember(account) {
    session.user = account?.user ?? null;
    session.church = account?.church ?? null;
    session.loaded = true;
}

/** Asks the server who we are, once. The route guards wait for this. */
export async function loadSession() {
    if (session.loaded) return;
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
    await api.post('auth/logout').catch(() => {});
    remember(null);
}

export function forgetSession() {
    remember(null);
}

export function setChurch(church) {
    session.church = church;
}
