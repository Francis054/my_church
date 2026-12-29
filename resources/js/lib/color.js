// Colour maths for church branding. A church may pick any hex colour, so
// nothing here trusts the colour to be readable: every use is derived.
// Contrast follows WCAG 2.1 (relative luminance, ratio from 1 to 21).

const BLACK = '#000000';
const WHITE = '#ffffff';

function hexToRgb(hex) {
    const n = parseInt(hex.slice(1), 16);
    return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
}

function rgbToHex(rgb) {
    return '#' + rgb.map((c) => Math.round(c).toString(16).padStart(2, '0')).join('');
}

function luminance(hex) {
    const [r, g, b] = hexToRgb(hex).map((c) => {
        const s = c / 255;
        return s <= 0.03928 ? s / 12.92 : ((s + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

export function contrast(a, b) {
    const [light, dark] = [luminance(a), luminance(b)].sort((x, y) => y - x);
    return (light + 0.05) / (dark + 0.05);
}

/** Blends `amount` (0 to 1) of colour b into colour a. */
function mix(a, b, amount) {
    const [x, y] = [hexToRgb(a), hexToRgb(b)];
    return rgbToHex(x.map((c, i) => c + (y[i] - c) * amount));
}

export function rgba(hex, alpha) {
    return `rgba(${hexToRgb(hex).join(', ')}, ${alpha})`;
}

/** Black or white, whichever reads better on the colour. Always at least 4.58:1. */
export function textOn(hex) {
    return contrast(hex, BLACK) >= contrast(hex, WHITE) ? BLACK : WHITE;
}

/** A hover shade: a step away from the text colour, so the label stays readable. */
export function hoverShade(hex) {
    const away = textOn(hex) === WHITE ? BLACK : WHITE;
    const shade = mix(hex, away, 0.16);
    // Pure black cannot get darker and pure white cannot get lighter.
    return shade === hex.toLowerCase() ? mix(hex, textOn(hex), 0.16) : shade;
}

function toHsl(hex) {
    const [r, g, b] = hexToRgb(hex).map((c) => c / 255);
    const max = Math.max(r, g, b);
    const min = Math.min(r, g, b);
    const l = (max + min) / 2;
    if (max === min) return [0, 0, l];
    const d = max - min;
    const s = d / (1 - Math.abs(2 * l - 1));
    let h = max === r ? ((g - b) / d) % 6 : max === g ? (b - r) / d + 2 : (r - g) / d + 4;
    return [(h * 60 + 360) % 360, s, l];
}

function fromHsl([h, s, l]) {
    const c = (1 - Math.abs(2 * l - 1)) * s;
    const x = c * (1 - Math.abs(((h / 60) % 2) - 1));
    const m = l - c / 2;
    const [r, g, b] = [
        [c, x, 0],
        [x, c, 0],
        [0, c, x],
        [0, x, c],
        [x, 0, c],
        [c, 0, x],
    ][Math.floor(h / 60) % 6];
    return rgbToHex([r, g, b].map((v) => (v + m) * 255));
}

/**
 * The closest shade of the colour that reaches `ratio` against every
 * background: darker on light backgrounds, lighter on dark ones. Only the
 * lightness moves, so yellow stays a yellow and navy stays a blue.
 * `wash` also checks the colour against a background tinted with itself, which
 * is how the active sidebar item is drawn.
 */
export function readableOn(hex, backgrounds, ratio = 4.5, wash = 0) {
    const passes = (c) => backgrounds.every((bg) => contrast(c, bg) >= ratio && contrast(c, mix(bg, c, wash)) >= ratio);
    if (passes(hex)) return hex;

    const [h, s, l] = toHsl(hex);
    const end = luminance(backgrounds[0]) > 0.5 ? 0 : 1;
    // Bisect between the colour's own lightness (fails) and black or white (passes).
    let [bad, good] = [l, end];
    for (let i = 0; i < 20; i++) {
        const middle = (bad + good) / 2;
        if (passes(fromHsl([h, s, middle]))) good = middle;
        else bad = middle;
    }
    return fromHsl([h, s, good]);
}
