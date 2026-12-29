// Builds a CSV file in the browser and hands it to the person as a download.

// A spreadsheet runs a cell as a formula when it starts with one of these, so
// a member named "=HYPERLINK(...)" could do harm. A leading quote makes it text.
const FORMULA_START = /^[=+\-@\t\r]/;

function cell(value) {
    let text = String(value ?? '');
    if (FORMULA_START.test(text)) text = `'${text}`;
    return `"${text.replaceAll('"', '""')}"`;
}

/** @param columns [{ key, label }]  @param rows objects with those keys */
export function toCsv(columns, rows) {
    const lines = [
        columns.map((column) => cell(column.label)),
        ...rows.map((row) => columns.map((column) => cell(row[column.key]))),
    ];
    return lines.map((line) => line.join(',')).join('\r\n');
}

export function downloadCsv(filename, csv) {
    // The BOM tells Excel the file is UTF-8, so names with accents stay intact.
    const url = URL.createObjectURL(new Blob(['\uFEFF', csv], { type: 'text/csv;charset=utf-8' }));
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    link.click();
    URL.revokeObjectURL(url);
}
