// Dates and times for people. The API sends the church's own clock time with
// no time zone ("2027-01-05T17:00"), so we read the parts as written instead
// of letting the browser shift them to its own zone.

function asUtc(text) {
    const [date, time = '00:00'] = text.split('T');
    const [year, month, day] = date.split('-').map(Number);
    const [hour, minute] = time.split(':').map(Number);
    return new Date(Date.UTC(year, month - 1, day, hour, minute));
}

const format = (options) => new Intl.DateTimeFormat('en-GB', { timeZone: 'UTC', ...options });
const DATE = format({ day: 'numeric', month: 'short', year: 'numeric' });
const LONG_DATE = format({ weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const TIME = format({ hour: 'numeric', minute: '2-digit', hour12: true });
const MONTH = format({ month: 'short' });

/** "2027-01-05" -> "5 Jan 2027" */
export const formatDate = (text) => DATE.format(asUtc(text));

/** "2027-01-05T17:00" -> "Tuesday 5 January 2027" */
export const formatLongDate = (text) => LONG_DATE.format(asUtc(text)).replace(',', '');

/** "17:00" or "2027-01-05T17:00" -> "5:00 pm" */
export const formatTime = (text) => TIME.format(asUtc(text.includes('T') ? text : `2000-01-01T${text}`));

/** "2027-01-05T17:00" -> { month: "Jan", day: 5 } for a calendar tile */
export function dayAndMonth(text) {
    const date = asUtc(text);
    return { month: MONTH.format(date), day: date.getUTCDate() };
}

/** Today in the browser's own zone, as "2027-01-05". */
export function today() {
    const now = new Date();
    return [now.getFullYear(), now.getMonth() + 1, now.getDate()].map((n) => String(n).padStart(2, '0')).join('-');
}
