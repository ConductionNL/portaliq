// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The sentence a collection declares above its table (`lead`): about the rows
// the table shows whose `where.field` holds one of `where.values` (every row
// without a `where`). `one` is filled from the single such row as a note is,
// `many` names their `{count}`; nothing is said when no row matches. Board
// zuidwaard/PtInvoices opens Facturen with "Eén factuur staat open: € 185 ...,
// te betalen voor 12 december."
//
// Imports plain modules only, so tests/collection-lead.spec.mjs runs it as node.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-lead-its-table-with-a-sentence

import { filled } from './detailNotes.js'

/**
 * Whether a row counts for the lead's `where`.
 *
 * @param {object} row The row.
 * @param {{field: string, values: Array<string>}|undefined} where The condition.
 * @return {boolean}
 */
function counts(row, where) {
	if (!where || typeof where.field !== 'string' || !Array.isArray(where.values)) {
		return true
	}
	return where.values.includes(String(row?.[where.field] ?? ''))
}

/**
 * Whether a value is an object.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for a non-null object.
 */
function isObject(value) {
	return Boolean(value) && typeof value === 'object'
}

/**
 * The sentence above a collection's table, or ''.
 *
 * @param {object} collection The collection.
 * @param {Array<object>} rows The rows the table shows.
 * @param {{locale: string, t: (key: string) => string}} context How to write it.
 * @return {string}
 */
export function collectionLead(collection, rows, context) {
	const lead = collection?.lead
	if (!isObject(lead) || !Array.isArray(rows)) {
		return ''
	}
	const matching = rows.filter((row) => counts(row, lead.where))
	if (matching.length === 1 && typeof lead.one === 'string') {
		return filled(lead.one, matching[0], context)
	}
	if (matching.length > 1 && typeof lead.many === 'string') {
		return lead.many.replace(/\{count\}/g, String(matching.length))
	}
	return ''
}
