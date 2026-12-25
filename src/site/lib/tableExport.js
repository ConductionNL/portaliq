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
	const quoted = [',', '"', '\r', '\n'].some((mark) => value.includes(mark))
	return quoted ? '"' + value.replaceAll('"', '""') + '"' : value
}

/**
 * A table as CSV: a header line of the column labels, then one line per row
 * with each cell as the table writes it. Lines end in CRLF and the text
 * starts with a byte order mark, so a spreadsheet opens accents as written.
 *
 * @param {Array<object>} rows The rows, in the order the table shows them.
 * @param {object} table The table's columns and how it writes a cell.
 * @param {Array<{field: string, label?: string}>} table.columns The columns the table draws.
 * @param {function(object, object): string} table.cellText A cell's text, as the table writes it.
 * @return {string} The CSV text.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-an-export-of-its-rows
 */
export function tableCsv(rows, { columns, cellText }) {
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-an-export-of-its-rows
 */
export function csvFileName(label) {
	const base = String(label || '')
		.replace(/[\\/:*?"<>|]+/g, ' ')
		.replace(/\s+/g, ' ')
		.trim()
	return `${base || 'export'}.csv`
}

/**
 * The call to action a page head names to export the page's table (board
 * conduction/PtTickets: 'Exporteren' beside 'Nieuw ticket' over the title).
 */
export const EXPORT_ACTION = 'export'

/**
 * The table a head's 'export' button downloads: the first table block that
 * offers an export, or null when the page has none.
 *
 * @param {Array<{items: Array<object>}>} parts The page's parts.
 * @return {object|null} The table item.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-an-export-of-its-rows
 */
export function exportableTable(parts) {
	const items = (parts || []).flatMap((part) => part?.items || [])
	return items.find(isExportableTable) || null
}

/**
 * Whether an item is a table block that offers an export.
 *
 * @param {object} item The item.
 * @return {boolean} Whether it exports.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-an-export-of-its-rows
 */
function isExportableTable(item) {
	return item?.kind === 'table' && Boolean(item.block?.export)
}

/**
 * Whether a table draws its own export button: not when the page head
 * already carries the 'export' button, so the page offers it once.
 *
 * @param {object} item The table item.
 * @param {Array<string>} headActions The actions of the page head's buttons.
 * @return {boolean} Whether the button stands over the table.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-an-export-of-its-rows
 */
export function exportOverTable(item, headActions) {
	if (!item?.block?.export) {
		return false
	}
	return !(headActions || []).includes(EXPORT_ACTION)
}
