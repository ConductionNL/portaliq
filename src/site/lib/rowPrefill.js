// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The text a form starts from when it is written from one of the visitor's
// own rows (client-environment-status REQ-CES-010: the change request for the
// domain and sign-in settings carries the current settings). A template line
// names row fields in braces; a line whose field the row does not have is
// left out, so the ticket never states a setting nobody holds.

/**
 * One row value as plain text, '' when the row has none.
 *
 * @param {unknown} value The stored value.
 * @return {string} The text.
 */
function valueText(value) {
	if (Array.isArray(value)) {
		return value
			.map(valueText)
			.filter((part) => part !== '')
			.join(', ')
	}
	if (typeof value === 'string') {
		return value.trim()
	}
	if (typeof value === 'number' && Number.isFinite(value)) {
		return String(value)
	}
	return ''
}

/**
 * The template with each `{field}` filled from the row; a line with a field
 * the row does not hold is dropped, and so is an empty line at either end.
 *
 * @param {string} template The lines, one per `\n`.
 * @param {object|null} row The visitor's own row.
 * @return {string} The text, '' when the row is missing or no line holds a value.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
 */
export function prefillText(template, row) {
	if (typeof template !== 'string' || !row || typeof row !== 'object') {
		return ''
	}
	const lines = template
		.split('\n')
		.map((line) => filledLine(line, row))
		.filter((line) => line !== null)
	const text = lines.join('\n').trim()
	return hasValueLine(text) ? text : ''
}

/**
 * One template line with its `{field}` names filled from the row, the line
 * as it is when it names none, null when the row lacks one of its fields.
 *
 * @param {string} line The template line.
 * @param {object} row The visitor's own row.
 * @return {string|null} The line, or null to drop it.
 */
function filledLine(line, row) {
	const names = [...line.matchAll(/\{([A-Za-z0-9_]+)\}/g)].map((match) => match[1])
	if (names.length === 0) {
		return line
	}
	if (names.some((name) => valueText(row[name]) === '')) {
		return null
	}
	return line.replace(/\{([A-Za-z0-9_]+)\}/g, (_, name) => valueText(row[name]))
}

/**
 * Whether any line of the text states a value, as opposed to a heading alone.
 *
 * @param {string} text The filled text.
 * @return {boolean} Whether the text is more than its heading line.
 */
function hasValueLine(text) {
	return text.split('\n').filter((line) => line.trim() !== '').length > 1
}
