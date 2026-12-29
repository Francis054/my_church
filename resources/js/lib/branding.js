// Turns a church's choices into values for the design tokens. The result is
// set on <html> for the whole page, or on one element for the studio preview.
import { contrast, hoverShade, readableOn, rgba, textOn } from './color';

// The surfaces text can sit on, per theme: page, sidebar, card and input.
const SURFACES = {
    light: ['#fcf9f8', '#f8fafc', '#ffffff', '#f0eded'],
    dark: ['#111118', '#16161f', '#1c1c27', '#22222e'],
};

// How strongly the active sidebar item is tinted with the church's colour.
const WASH = 0.1;

const CORNERS = {
    square: {
        '--radius': '0px',
        '--radius-card': '0px',
        '--radius-chip': '0px',
        '--radius-badge': '0px',
        '--radius-btn': '0px',
    },
    soft: {
        '--radius': '4px',
        '--radius-card': '8px',
        '--radius-chip': '12px',
        '--radius-badge': '2px',
        '--radius-btn': '4px',
    },
    round: {
        '--radius': '10px',
        '--radius-card': '18px',
        '--radius-chip': '16px',
        '--radius-badge': '999px',
        '--radius-btn': '999px',
    },
};

const FONTS = { sans: 'var(--font-sans)', serif: 'var(--font-serif)' };

/**
 * A solid fill in the church's colour. A light page keeps the exact colour and
 * gains an outline if it is too pale to see (darkening yellow gives olive).
 * A dark page lifts a colour that is too dark, as dark themes usually do.
 */
function solid(color, mode, textShade) {
    const surfaces = SURFACES[mode];
    const fill = mode === 'dark' ? readableOn(color, surfaces, 3) : color;
    const visible = surfaces.every((surface) => contrast(fill, surface) >= 3);
    return { fill, text: textOn(fill), outline: visible ? 'transparent' : textShade };
}

/** @param {'light'|'dark'} mode the theme the colours will be shown in */
export function brandTokens(church, mode) {
    const surfaces = SURFACES[mode];
    // Shades that pass 4.5:1 as text or links on every surface of this theme.
    const primaryText = readableOn(church.primary_color, surfaces, 4.5, WASH);
    const accentText = readableOn(church.accent_color, surfaces);
    const primary = solid(church.primary_color, mode, primaryText);
    const accent = solid(church.accent_color, mode, accentText);

    return {
        '--color-brand': primaryText,
        '--color-brand-dark': primaryText,
        '--color-brand-indigo': primaryText,
        '--color-brand-active': primaryText,
        '--color-link': primaryText,
        '--color-brand-teal': accentText,
        '--color-btn-primary-bg': primary.fill,
        '--color-btn-primary-hover': hoverShade(primary.fill),
        '--color-btn-primary-text': primary.text,
        '--color-btn-primary-border': primary.outline,
        '--color-accent': accent.fill,
        '--color-on-accent': accent.text,
        '--color-accent-border': accent.outline,
        '--color-focus-ring': rgba(primaryText, 0.25),
        '--color-surface-active': rgba(primaryText, WASH),
        '--color-surface-hover': rgba(primaryText, WASH / 2),
        '--font-heading': FONTS[church.heading_font] ?? FONTS.sans,
        ...(CORNERS[church.corner_style] ?? CORNERS.soft),
    };
}
