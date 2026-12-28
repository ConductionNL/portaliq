// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The `where` a collection's sums and a record card's notes declare: count a
// row only when its `where.field` holds one of `where.values`. Imports
// nothing, so the node tests run it as is.

/**
 * Whether a row meets a declared `where`; a missing or malformed one is met.
 *
 * @param {object} row The row.
 * @param {{field: string, values: Array<string>}|undefined} where The condition.
 * @return {boolean} Whether the row counts.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-close-its-table-with-sums
 */
export function meetsWhere(row, where) {
	if (!where || typeof where.field !== 'string' || !Array.isArray(where.values)) {
		return true
	}
	return where.values.includes(String(row?.[where.field] ?? ''))
}
