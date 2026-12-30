// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A collection row as label and value pairs (`display: pairs`, board
// conduction/PtEnvironment: the environment's address, package, Nextcloud
// version, users and status as key/value lines instead of a one-row table).
// The columns and cell words are the table's own, so the pairs read exactly
// what the table would; an open column (a button, not data) and an empty
// cell are left out. Plain functions without Vue, so node tests them.
//
// @spec openspec/changes/collection-row-pairs/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-row-as-label-and-value-pairs

/**
 * The columns that hold data: every column but the one that opens the row.
 *
 * @param {unknown} columns The table's columns.
 * @return {Array<{label: string, render: string}>} The data columns.
 * @spec openspec/changes/collection-row-pairs/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-row-as-label-and-value-pairs
 */
function dataColumns(columns) {
	return (Array.isArray(columns) ? columns : []).filter(
		(column) => column?.render !== 'open',
	)
}

/**
 * One row's pairs, in column order.
 *
 * @param {object} row The row.
 * @param {{columns: Array<{label: string, render: string}>, cellText: (row: object, column: object) => string}} table The table's columns and its words for a cell.
 * @return {Array<{label: string, value: string}>} The pairs.
 * @spec openspec/changes/collection-row-pairs/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-row-as-label-and-value-pairs
 */
export function rowPairs(row, { columns, cellText }) {
	return dataColumns(columns)
		.map((column) => ({
			label: String(column.label || ''),
			value: String(cellText(row, column) ?? '').trim(),
		}))
		.filter((pair) => pair.value !== '')
}
