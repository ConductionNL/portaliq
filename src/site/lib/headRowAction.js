/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

import { firstRowFor } from '../components/mijn/blockNotes.js'

/**
 * Where a page head button that names a row action (board
 * commonground/PtCredentials "Bekijk wat klaarstaat") opens it: the first
 * table block offering that row action, and the first of its rows that the
 * button's `fromRow` matches; null when no block offers it or no row matches.
 *
 * @param {{parts: Array<object>, rowsOf: function(object): (Array<object>|null)}} page The page's parts and how to read a table item's rows.
 * @param {{action: string, fromRow?: object}} button The head button.
 * @return {{item: object, action: object, row: object}|null} The block, its row action and the row.
 * @spec openspec/changes/head-button-opens-a-row-action/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-a-row-action-on-the-first-row-that-matches
 */
export function headRowActionTarget(page, button) {
	const name = rowActionName(button)
	const targets =
		name === ''
			? []
			: tableItems(page?.parts).map((item) =>
					targetIn(item, {
						name,
						matchingRow: () =>
							firstRowFor(
								{ fromRow: button.fromRow },
								page.rowsOf(item),
							),
					}),
				)
	return targets.find(Boolean) || null
}

/**
 * The row action a head button names, or '' when it names none or no `fromRow`.
 *
 * @param {{action?: string, fromRow?: object}|null} button The head button.
 * @return {string} The action's id.
 */
function rowActionName(button) {
	return button?.fromRow ? String(button.action || '') : ''
}

/**
 * The table blocks of the page's parts, in order.
 *
 * @param {Array<object>|undefined} parts The page's parts.
 * @return {Array<object>} The table items.
 */
function tableItems(parts) {
	return (Array.isArray(parts) ? parts : [])
		.flatMap((part) => part?.items || [])
		.filter((item) => item?.kind === 'table')
}

/**
 * The row action of that name on a table block and the row it opens on, or null.
 *
 * @param {object} item The table item.
 * @param {{name: string, matchingRow: function(): (object|null)}} wanted The row action's id and how to find the row.
 * @return {{item: object, action: object, row: object}|null} The target.
 */
function targetIn(item, wanted) {
	const action = (item.tableActions || []).find(
		(one) => String(one?.id || '') === wanted.name,
	)
	const row = action ? wanted.matchingRow() : null
	return row ? { item, action, row } : null
}
