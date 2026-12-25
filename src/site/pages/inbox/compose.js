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
		const app = typeof contribution?.app === 'string' ? contribution.app : ''
		const actions = Array.isArray(contribution?.actions)
			? contribution.actions
			: []
		const action = actions.find((one) => one?.id === id)
		if (app !== '' && action && typeof action.endpoint === 'string') {
			return { app, action }
		}
	}
	return null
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
