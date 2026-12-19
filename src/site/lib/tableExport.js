/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

/**
 * One CSV field: quoted when it holds a separator, a quote or a line break,
 * with its quotes doubled (RFC 4180).
 *
 * @param {string} text The field's text.
 * @return {string} The field as written.
 */
function csvField(text) {
	const value = String(text ?? '')
	return /[",\r\n]/.test(value) ? `"${value.replace(/"/g, '""')}"` : value
}

/**
 * A table as CSV: a header line of the column labels, then one line per row
 * with each cell as the table writes it. Lines end in CRLF and the text
 * starts with a byte order mark, so a spreadsheet opens accents as written.
 *
 * @param {Array<object>} rows The rows, in the order the table shows them.
 * @param {Array<{field: string, label?: string}>} columns The columns the table draws.
 * @param {function(object, object): string} cellText A cell's text, as the table writes it.
 * @return {string} The CSV text.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-an-export-of-its-rows
 */
export function tableCsv(rows, columns, cellText) {
	const header = columns.map((column) => csvField(column.label || column.field))
	const lines = rows.map((row) =>
		columns.map((column) => csvField(cellText(row, column))).join(','),
	)
	return '\uFEFF' + [header.join(','), ...lines].join('\r\n') + '\r\n'
}

/**
 * A file name for an exported table: its label with anything a file system
 * may refuse taken out, and `.csv` after it.
 *
 * @param {string} label The table's label.
 * @return {string} The file name.
 */
export function csvFileName(label) {
	const base = String(label || '')
		.replace(/[\\/:*?"<>|]+/g, ' ')
		.replace(/\s+/g, ' ')
		.trim()
	return `${base || 'export'}.csv`
}
