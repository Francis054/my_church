// Light or dark, and whose colours. One rule decides the theme:
// the person's own choice (a cookie), else the church's setting, else the device.
// public/theme-init.js applies the same cookie before the first paint.
import { reactive, watchEffect } from 'vue';
import { brandTokens } from './branding';

const root = document.documentElement;
const device = window.matchMedia('(prefers-color-scheme: dark)');

function ownChoice() {
    return document.cookie.match(/(?:^|;\s*)appearance=(light|dark)/)?.[1] ?? null;
}

const state = reactive({
    choice: ownChoice(),
    deviceDark: device.matches,
    church: null,
});

device.addEventListener('change', (event) => (state.deviceDark = event.matches));

export function currentMode() {
    if (state.choice) return state.choice;
    const churchMode = state.church?.theme_mode;
    if (churchMode === 'light' || churchMode === 'dark') return churchMode;
    return state.deviceDark ? 'dark' : 'light';
}

let applied = [];

watchEffect(() => {
    const mode = currentMode();
    root.dataset.theme = mode;

    // Custom properties go through the CSSOM, which the Content Security Policy
    // allows; a style attribute written into HTML would be blocked.
    applied.forEach((name) => root.style.removeProperty(name));
    const tokens = state.church ? brandTokens(state.church, mode) : {};
    Object.entries(tokens).forEach(([name, value]) => root.style.setProperty(name, value));
    applied = Object.keys(tokens);
});

/** Whose colours style the page: a church, or null for the product's own. */
export function setBranding(church) {
    state.church = church;
}

export function toggleAppearance() {
    state.choice = currentMode() === 'dark' ? 'light' : 'dark';
    // Secure only on https, or the cookie is dropped on a plain http dev server.
    const secure = location.protocol === 'https:' ? ';Secure' : '';
    document.cookie = `appearance=${state.choice};path=/;max-age=31536000;SameSite=Lax${secure}`;
}
