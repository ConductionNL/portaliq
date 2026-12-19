// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The sums a collection declares under its table (`sums`): each a label and
// the total of one amount field over the rows the table shows, optionally only
// the rows whose `where.field` holds one of `where.values`. Board
// zuidwaard/PtInvoices closes "Al je facturen" with "Betaald tot nu toe
// € 6.560,00" under the list.
//
// Imports plain modules only, so tests/collection-sums.spec.mjs runs it as node.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-close-its-table-with-sums

import { formatCell } from './cells.js'

/**
 * Whether a row counts for a sum's `where`.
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
 * One sum's total over the rows it counts, in whole cents.
 *
 * @param {object} sum The sum definition.
 * @param {Array<object>} rows The rows.
 * @return {number} The total.
 */
function totalOf(sum, rows) {
	const total = rows
		.filter((row) => counts(row, sum.where))
		.map((row) => Number(row?.[sum.field]))
		.filter((n) => Number.isFinite(n))
		.reduce((a, n) => a + n, 0)
	// Cents, so 0.1 + 0.2 never reads € 0,30000000000000004.
	return Math.round(total * 100) / 100
}

/**
 * The sums a collection declares that name a field and a label.
 *
 * @param {object} collection The collection.
 * @return {Array<object>} The usable sums.
 */
function declaredSums(collection) {
	const sums = Array.isArray(collection?.sums) ? collection.sums : []
	return sums.filter(
		(sum) =>
			sum && typeof sum.field === 'string' && typeof sum.label === 'string',
	)
}

/**
 * The sums under a collection's table, written as amounts in euros. A sum
 * over rows that hold no number reads € 0,00; nothing is shown without rows.
 *
 * @param {object} collection The collection.
 * @param {Array<object>} rows The rows the table shows.
 * @param {{locale: string, t: (key: string) => string}} context How to write it.
 * @return {Array<{label: string, text: string}>}
 */
export function collectionSums(collection, rows, context) {
	if (!Array.isArray(rows) || rows.length === 0) {
		return []
	}
	return declaredSums(collection).map((sum) => ({
		label: sum.label,
		text: formatCell(totalOf(sum, rows), 'currency', context),
	}))
}
