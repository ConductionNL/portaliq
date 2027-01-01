/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A new message from the inbox (board conduction/PtMessages "Nieuw bericht"):
 * the endpoint action a page-head button names, found in the contributions.
 */

/**
 * The endpoint action with this id and the app that declares it, or null.
 * Only an endpoint action counts: a create action writes a record, not a
 * message.
 *
 * @param {object|null} contributions The contributions aggregate.
 * @param {string} id The action id.
 * @return {{app: string, action: object}|null} The action and its app.
 * @spec openspec/changes/inbox-new-message/tasks.md#task-1
 */
export function endpointActionOf(contributions, id) {
	const list = Array.isArray(contributions?.contributions)
		? contributions.contributions
		: []
	for (const contribution of list) {
		const found = endpointActionIn(contribution, id)
		if (found) {
			return found
		}
	}
	return null
}

/**
 * The endpoint action with this id in one contribution, with its app, or null.
 *
 * @param {object} contribution One app's contribution.
 * @param {string} id The action id.
 * @return {{app: string, action: object}|null} The action and its app.
 * @spec openspec/changes/inbox-new-message/tasks.md#task-1
 */
function endpointActionIn(contribution, id) {
	const app = typeof contribution?.app === 'string' ? contribution.app : ''
	const actions = Array.isArray(contribution?.actions) ? contribution.actions : []
	const action = actions.find((one) => one?.id === id)
	return app !== '' && typeof action?.endpoint === 'string'
		? { app, action }
		: null
}

/**
 * An empty new message for a found endpoint action.
 *
 * @param {{app: string, action: object}} found The action and its app.
 * @return {object} The open new message.
 * @spec openspec/changes/inbox-new-message/tasks.md#task-1
 */
export function composeDraft(found) {
	return { ...found, subject: '', text: '', sending: false, error: '' }
}

/**
 * What the endpoint receives: the subject and the message, trimmed.
 *
 * @param {{subject: string, text: string}} compose The open new message.
 * @return {{subject: string, text: string}} The payload.
 * @spec openspec/changes/inbox-new-message/tasks.md#task-1
 */
export function composePayload(compose) {
	return { subject: compose.subject.trim(), text: compose.text.trim() }
}

/**
 * Why a new message cannot be sent yet: 'subject' or 'text' when that one
 * is empty, '' when it can.
 *
 * @param {{subject?: string, text?: string}} values The typed values.
 * @return {string} The first empty field, or ''.
 * @spec openspec/changes/inbox-new-message/tasks.md#task-1
 */
export function missingField(values) {
	for (const field of ['subject', 'text']) {
		if (String(values?.[field] ?? '').trim() === '') {
			return field
		}
	}
	return ''
}

/**
 * Whether a field is marked invalid: the last send failed and the field is empty.
 *
 * @param {{error?: string, subject?: string, text?: string}|null} compose The open new message.
 * @param {string} field `subject` or `text`.
 * @return {boolean} Whether to mark it aria-invalid.
 * @spec openspec/changes/inbox-new-message/tasks.md#task-1
 */
export function fieldInvalid(compose, field) {
	return Boolean(compose?.error) && String(compose?.[field] ?? '').trim() === ''
}

/**
 * Forward an open new message to the app that declares its action.
 *
 * @param {{forwardAction: Function}} api The shell's api.
 * @param {{app: string, action: object, subject: string, text: string}} compose The open new message.
 * @return {Promise<object|null>} The forward's result.
 * @spec openspec/changes/inbox-new-message/tasks.md#task-1
 */
export function forwardDraft(api, compose) {
	return api.forwardAction(compose.app, compose.action.id, composePayload(compose))
}
