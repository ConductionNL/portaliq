// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.

/**
 * A create action's follow-up (create-action-follow-up): the row action the
 * form runs on the record it has just written, and the second button that
 * writes the record only.
 *
 * The follow-up is the ordinary row-action forward: the server reads the new
 * record under the collection's scope and checks the action's `rowWhen` on
 * it, so nothing here widens what the resident may do.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-run-a-row-action-on-the-record-it-wrote
 */

/**
 * The action's follow-up, or null when it declares none (or a broken one).
 *
 * @param {object} action The normalised action.
 * @return {{action: string, collection: string, skipLabel: string, note?: string}|null} The follow-up.
 */
export function followUpOf(action) {
	const followUp = action && action.followUp
	if (!followUp || action.type !== 'create') {
		return null
	}
	return isComplete(followUp) ? followUp : null
}

/**
 * @param {*} value A value.
 * @return {boolean} Whether it is text with something in it.
 */
function isFilled(value) {
	return typeof value === 'string' && value.trim() !== ''
}

/**
 * Whether a follow-up names its action, collection and skip label. The
 * action and collection are taken as they are, not trimmed.
 *
 * @param {object} followUp The follow-up.
 * @return {boolean}
 */
function isComplete(followUp) {
	return (
		typeof followUp.action === 'string'
		&& followUp.action !== ''
		&& typeof followUp.collection === 'string'
		&& followUp.collection !== ''
		&& isFilled(followUp.skipLabel)
	)
}

/**
 * Run the follow-up on the record the create wrote.
 *
 * @param {object} api The portal api (`forwardRowAction`).
 * @param {object} action The create action (its `register` and `schema` are the record's).
 * @param {string} id The new record's id.
 * @return {Promise<{ok: boolean, status: number}>} Whether the follow-up went through.
 */
export async function runFollowUp(api, action, id) {
	const followUp = followUpOf(action)
	if (!followUp || !id || typeof api?.forwardRowAction !== 'function') {
		return { ok: false, status: 0 }
	}
	const collection = {
		id: followUp.collection,
		register: action.register,
		schema: action.schema,
	}
	const result = await api.forwardRowAction(collection, id, followUp.action, {})
	return {
		ok: Boolean(result && result.ok),
		status: (result && result.status) || 0,
	}
}
