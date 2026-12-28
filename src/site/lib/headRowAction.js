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
 * @param {Array<object>} parts The page's parts, each with its items.
 * @param {{action: string, fromRow?: object}} button The head button.
 * @param {function(object): (Array<object>|null)} rowsOf The rows of a table item, or null when unknown.
 * @return {{item: object, action: object, row: object}|null} The block, its row action and the row.
 * @spec openspec/changes/head-button-opens-a-row-action/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-a-row-action-on-the-first-row-that-matches
 */
export function headRowActionTarget(parts, button, rowsOf) {
	const name = String(button?.action || '')
	if (name === '' || !button?.fromRow) {
		return null
	}
	const items = (Array.isArray(parts) ? parts : []).flatMap((part) => part?.items || [])
	for (const item of items) {
		if (item?.kind !== 'table') {
			continue
		}
		const action = (item.tableActions || []).find((one) => String(one?.id || '') === name)
		if (!action) {
			continue
		}
		const row = firstRowFor({ fromRow: button.fromRow }, rowsOf(item))
		if (row) {
			return { item, action, row }
		}
	}
	return null
}
