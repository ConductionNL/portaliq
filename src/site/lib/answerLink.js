// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// An answer link: a path a contributing app mails to one person, whose
// segments say which record is asked about. The contributing app declares it
// on a member action (`answerLink: { path, params, read, show }`); the site holds no
// knowledge of any one app.
//
// @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md

/**
 * Find the answer link a route opens.
 *
 * The route is `/<path>/<value>/<value>...`, the values read in the order
 * of the action's `answerLink.params`. An action the session was not offered
 * is not in the contribution, so a link the person may not use is not found.
 *
 * @param {Array} contributions The contributions the site loaded.
 * @param {string} route The in-site route.
 * @return {{appId: string, action: object, readAction: object|null, values: object}|null} The match, or null.
 */
export function resolveAnswerLink(contributions, route) {
	const segments = String(route || '').split('?')[0].split('/').filter((part) => part !== '')
	if (segments.length < 2) {
		return null
	}

	for (const contribution of Array.isArray(contributions) ? contributions : []) {
		const actions = Array.isArray(contribution?.actions) ? contribution.actions : []
		for (const action of actions) {
			const link = action?.answerLink
			if (!link || typeof link.path !== 'string' || !Array.isArray(link.params)) {
				continue
			}
			if (link.path !== segments[0] || link.params.length !== segments.length - 1) {
				continue
			}
			const values = {}
			link.params.forEach((name, index) => {
				values[name] = decodeURIComponent(segments[index + 1])
			})
			const readAction = actions.find((candidate) => candidate?.id === link.read) || null

			return { appId: String(contribution.appId || contribution.id || ''), action, readAction, values }
		}
	}

	return null
}

/**
 * What the page shows for the answer of the read action.
 *
 * A refusal (403) or a closed record leaves no answer buttons; the person is
 * told in plain words. `show` lists the fields the contributing app wants
 * printed, in order, each a field name or `{ field, label }`.
 *
 * @param {{status: number, body?: object}} answer The read's status and body.
 * @param {object} action The answer action, whose `fieldConfigs.<field>.options` are the answers.
 * @return {{kind: string, rows: Array<{field: string, value: string}>, options: Array<string>, body: object}} The state.
 */
export function answerLinkState(answer, action) {
	const status = Number(answer?.status || 0)
	const body = answer?.body && typeof answer.body === 'object' ? answer.body : {}
	if (status === 403 || status === 401) {
		return { kind: 'refused', rows: [], options: [], body }
	}
	if (status < 200 || status >= 300) {
		return { kind: 'failed', rows: [], options: [], body }
	}

	const show = Array.isArray(action?.answerLink?.show) ? action.answerLink.show : []
	const rows = show
		.map((entry) => (typeof entry === 'string' ? { field: entry, label: entry } : { field: entry?.field, label: entry?.label || entry?.field }))
		.filter((entry) => entry.field && body[entry.field] !== undefined && body[entry.field] !== null && body[entry.field] !== '')
		.map((entry) => ({ field: entry.field, label: entry.label, value: String(body[entry.field]) }))
	const valueField = (action?.fields || []).find((field) => action?.fieldConfigs?.[field]?.options) || ''
	const labels = valueField ? action.fieldConfigs[valueField].optionLabels || {} : {}
	const options = valueField ? action.fieldConfigs[valueField].options.map((value) => ({ value, label: labels[value] || value })) : []
	const closed = body.open === false

	return { kind: closed ? 'closed' : 'open', rows, options: closed ? [] : options, body, valueField }
}
