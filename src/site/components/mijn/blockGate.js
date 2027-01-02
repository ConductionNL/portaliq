// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A declared overview block may carry `shownWhen`: a collection of the
// visitor's own rows and a `{field, in}` condition. The block is drawn only
// when one of those rows meets it, so one overview serves a client whose
// Nextcloud the operator runs and a client who hosts it themselves (board
// conduction/PtHomeMkb: no hosting or back-up block). While the rows are
// being read the block waits; when they cannot be read, or no app
// contributes the collection, the block shows as it did before.
// Plain functions, so node tests them.
//
// @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
import { sourceKey } from '../../widgets/nlOwnFacts/facts.js'
import { matchingRows } from './figures.js'

export { sourceKey }

/**
 * A block's gate, or null when it has none or it is not well formed.
 *
 * @param {object} block A declared overview block.
 * @return {{app: string, collection: string, where: {field: string, in: Array<string>}}|null} The gate.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
 */
export function gateOf(block) {
	const gate = block?.shownWhen
	if (!isGate(gate)) {
		return null
	}
	return {
		app: gate.app,
		collection: gate.collection,
		where: { field: gate.where.field, in: gate.where.in.map(String) },
	}
}

/**
 * @param {unknown} value A declared name.
 * @return {boolean} Whether it is a non-empty string.
 */
function isName(value) {
	return typeof value === 'string' && value !== ''
}

/**
 * @param {*} gate A declared `shownWhen`.
 * @return {boolean} Whether it names an app, a collection and a condition.
 */
function isGate(gate) {
	return (
		Boolean(gate)
		&& isName(gate.app)
		&& isName(gate.collection)
		&& isCondition(gate.where)
	)
}

/**
 * @param {*} where A declared `{field, in}` condition.
 * @return {boolean} Whether it names a field and at least one value.
 */
function isCondition(where) {
	return isName(where?.field) && Array.isArray(where.in) && where.in.length > 0
}

/**
 * The collections the gates of a resolved overview read, once each.
 *
 * @param {Array<{block: object}>|null} items The resolved overview.
 * @return {Array<{app: string, collection: string}>} The sources.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
 */
export function gateSources(items) {
	const seen = new Map()
	for (const item of Array.isArray(items) ? items : []) {
		const gate = gateOf(item?.block)
		if (gate) {
			seen.set(sourceKey(gate), { app: gate.app, collection: gate.collection })
		}
	}
	return [...seen.values()]
}

/**
 * Whether a block is drawn: always without a gate; with one, not while its
 * rows are unknown, yes when they could not be read, else only when a row
 * meets the condition.
 *
 * @param {object} block A declared overview block.
 * @param {object} rowsBySource Rows per `app:collection`, or 'failed'.
 * @return {boolean} Whether the block shows.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
 */
export function blockShown(block, rowsBySource) {
	const gate = gateOf(block)
	if (!gate) {
		return true
	}
	const rows = (rowsBySource || {})[sourceKey(gate)]
	if (rows === undefined) {
		return false
	}
	if (!Array.isArray(rows)) {
		return true
	}
	return matchingRows(gate, rows).length > 0
}

/**
 * The resolved overview without the blocks whose gate keeps them out;
 * anything but an array is handed back as it is.
 *
 * @param {Array<{block: object}>|null} items The resolved overview.
 * @param {object} rowsBySource Rows per `app:collection`, or 'failed'.
 * @return {Array<object>|null} The blocks drawn.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
 */
export function shownBlocks(items, rowsBySource) {
	return Array.isArray(items)
		? items.filter((item) => blockShown(item?.block, rowsBySource))
		: items
}
