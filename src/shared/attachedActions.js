// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * Another app's action on a collection's detail (woo-journey-entry-points
 * D3): pipelinq's question and dossiq's Woo request on opencatalogi's dossier.
 *
 * The server lists them on the collection as `attachedActions`; the forward
 * goes through the row-action route with `actionApp`, which proves the row
 * through the collection's own scope before the action's app hears of it.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-action-must-be-able-to-attach-to-another-apps-collection-req-wje-004
 */

import { outcomeKey } from './rowAction.js'

/**
 * Whether an attached action applies to a row: always without `rowWhen`,
 * else only when the row's field holds one of the listed values. A malformed
 * `rowWhen` applies to no row. The server checks the same on the row it read
 * (attach-to-own-collection REQ-ATO-002); this keeps the screen honest.
 *
 * @param {object} entry The attached action.
 * @param {object} row   The row on screen.
 * @return {boolean}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-attached-action-must-carry-its-rowwhen-to-the-renderer-req-ato-002
 */
function appliesTo(entry, row) {
	if (!entry.rowWhen) {
		return true
	}
	const { field, in: allowed } = entry.rowWhen
	if (typeof field !== 'string' || !Array.isArray(allowed)) {
		return false
	}
	return allowed.includes(row[field])
}

/**
 * The well-formed attached actions of a collection, and with a row, only the
 * ones that apply to it.
 *
 * @param {object} collection The manifest collection.
 * @param {object} [row]      The row on screen; without it nothing is left out.
 * @return {Array<object>} Entries with string `app` and `id`.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-attached-action-must-carry-its-rowwhen-to-the-renderer-req-ato-002
 */
export function attachedActionsOf(collection, row) {
	const listed =
		collection && Array.isArray(collection.attachedActions)
			? collection.attachedActions
			: []
	return listed.filter(
		(entry) => isWellFormed(entry) && (!row || appliesTo(entry, row)),
	)
}

/**
 * @param {object|null} entry An attached action.
 * @return {boolean} Whether it carries a string `app` and `id`.
 */
function isWellFormed(entry) {
	return Boolean(
		entry && typeof entry.app === 'string' && typeof entry.id === 'string',
	)
}

/**
 * The forwarded body: the declared fields only, trimmed. A field answered with
 * several choices stays a list, so the app reads each choice rather than one
 * comma-joined string it does not know.
 *
 * @param {object} action The attached action.
 * @param {object} values What the resident typed.
 * @return {object} The body.
 * @spec openspec/specs/site-forms/spec.md#requirement-a-form-attached-to-a-record-asks-and-sends-what-its-action-declares-req-eaf-002
 */
export function attachedBody(action, values) {
	const body = {}
	const fields = Array.isArray(action.fields) ? action.fields : []
	for (const field of fields.filter((name) => typeof name === 'string')) {
		body[field] = trimmed((values || {})[field])
	}
	return body
}

/**
 * @param {*} value What the resident typed.
 * @return {string|string[]} The text trimmed; a list of choices keeps its non-empty items trimmed.
 */
function trimmed(value) {
	return Array.isArray(value)
		? value
				.map((item) => String(item ?? '').trim())
				.filter((item) => item !== '')
		: String(value ?? '').trim()
}

/**
 * The label of one field.
 *
 * @param {object} action The attached action.
 * @param {string} field  The field.
 * @return {string} The label.
 */
export function fieldLabel(action, field) {
	const config = (action.fieldConfigs || {})[field] || {}
	return typeof config.label === 'string' && config.label !== ''
		? config.label
		: field
}

/**
 * Forward the attached action for one row.
 *
 * @param {object} api The portal api.
 * @param {object} run What to run.
 * @param {object} run.collection The target collection.
 * @param {object} run.row The row on screen.
 * @param {object} run.action The attached action.
 * @param {object} run.values What the resident typed.
 * @param {{submissionKey?: string}} [run.options] The form's submission key (REQ-AFS-001).
 * @return {Promise<object>} `{ok, body, messageKey}`.
 */
export async function runAttachedAction(
	api,
	{ collection, row, action, values, options = {} },
) {
	const rowId = row && (row.id || row['@self']?.id)
	if (![api, rowId].every(Boolean)) {
		return {
			ok: false,
			body: {},
			messageKey: outcomeKey({ ok: false, status: 0, body: {} }),
		}
	}
	const result = await api.forwardRowAction(
		collection,
		rowId,
		action.id,
		attachedBody(action, values),
		action.app,
		null,
		options,
	)
	return attachedOutcome(result)
}

/**
 * @param {object} result The forward's answer.
 * @return {{ok: boolean, status: number, body: object, messageKey: string}} The outcome.
 */
function attachedOutcome(result) {
	return {
		ok: result.ok === true,
		// The status travels with the answer, so a form tells a refused
		// answer (400) from a failure on the way (site-action-forms).
		status: result.status || 0,
		body: result.body || {},
		messageKey: outcomeKey(result),
	}
}
