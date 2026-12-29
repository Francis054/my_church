// Money arrives from the API as text like "12.50" (Ghana cedis). Decimals such
// as 0.1 + 0.2 do not add up exactly as numbers, so every sum here is done in
// whole pesewas (100 pesewas = 1 cedi) and only turned back into text to show.

/** "12.50" -> 1250. Reads the digits; it never goes through a decimal number. */
export function toPesewas(amount) {
    const text = String(amount).trim();
    const [cedis, pesewas = ''] = text.replace('-', '').split('.');
    const total = Number(cedis || 0) * 100 + Number(pesewas.padEnd(2, '0').slice(0, 2));
    return text.startsWith('-') ? -total : total;
}

/** 123450 -> "GH₵1,234.50" */
export function formatMoney(pesewas) {
    const whole = Math.floor(Math.abs(pesewas) / 100).toLocaleString('en-GB');
    const part = String(Math.abs(pesewas) % 100).padStart(2, '0');
    return `${pesewas < 0 ? '-' : ''}GH₵${whole}.${part}`;
}

/** 1250 -> "12.50", the form the API and the amount boxes use. */
export const toAmount = (pesewas) => `${Math.floor(pesewas / 100)}.${String(pesewas % 100).padStart(2, '0')}`;

/** Adds amounts given as API text. Returns pesewas. */
export const sumMoney = (amounts) => amounts.reduce((total, amount) => total + toPesewas(amount), 0);

/** Shows one API amount: "12.5" -> "GH₵12.50" */
export const money = (amount) => formatMoney(toPesewas(amount));

/** Attributes for a text box that takes an amount. Text, so "20.50" is never rounded. */
export const AMOUNT_INPUT = {
    inputmode: 'decimal',
    pattern: '[0-9]+([.][0-9]{1,2})?',
    title: 'An amount like 20 or 20.50',
    placeholder: '0.00',
    autocomplete: 'off',
};
