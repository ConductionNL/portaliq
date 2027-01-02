// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// An answer link: a path a contributing app mails to one person, whose
// segments say which record is asked about. The contributing app declares it
// on a member action (`answerLink: { path, params, read, show }`); the site holds
// no knowledge of any one app.
//
// @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md


/**
 * The non-empty segments of a route, without its query.
 *
 * @param {string} route The in-site route.
 * @return {Array<string>} The segments.
 * @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
 */
function segmentsOf(route) {
	return String(route || '').split('?')[0].split('/').filter((part) => part !== '')
}

/**
 * Whether an action's declared link takes exactly these segments.
 *
 * @param {object} action The action.
 * @param {Array<string>} segments The route segments.
 * @return {boolean} True when the path and the number of values match.
 * @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
 */
function opensWith(action, segments) {
	const link = action?.answerLink
	const declared = link && typeof link.path === 'string' && Array.isArray(link.params)
	return Boolean(declared) && link.path === segments[0] && link.params.length === segments.length - 1
}

/**
 * The values of a link, read from the segments in the order of its params.
 *
 * @param {object} action The action.
 * @param {Array<string>} segments The route segments.
 * @return {object} Param name to decoded value.
 * @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
 */
function valuesOf(action, segments) {
	const values = {}
	action.answerLink.params.forEach((name, index) => {
		values[name] = decodeURIComponent(segments[index + 1])
	})
	return values
}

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
 * @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
 */
export function resolveAnswerLink(contributions, route) {
	const segments = segmentsOf(route)
	for (const contribution of Array.isArray(contributions) ? contributions : []) {
		const actions = Array.isArray(contribution?.actions) ? contribution.actions : []
		const action = segments.length < 2 ? undefined : actions.find((candidate) => opensWith(candidate, segments))
		if (action) {
			const readAction = actions.find((candidate) => candidate?.id === action.answerLink.read) || null
			return { appId: String(contribution.appId || contribution.id || ''), action, readAction, values: valuesOf(action, segments) }
		}
	}
	return null
}

/**
 * The rows the page prints, in the order the app declared them.
 *
 * @param {object} body The read's body.
 * @param {Array} show The declared fields: names, or `{ field, label }`.
 * @return {Array<{field: string, label: string, value: string}>} The rows with a value.
 * @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
 */
function rowsOf(body, show) {
	return show
		.map((entry) => (typeof entry === 'string' ? { field: entry, label: entry } : { field: entry?.field, label: entry?.label || entry?.field }))
		.filter((entry) => entry.field && body[entry.field] !== undefined && body[entry.field] !== null && body[entry.field] !== '')
		.map((entry) => ({ field: entry.field, label: entry.label, value: String(body[entry.field]) }))
}

/**
 * The answer field of an action and its options with their labels.
 *
 * @param {object} action The answer action.
 * @return {{valueField: string, options: Array<{value: string, label: string}>}} The field and options.
 * @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
 */
function optionsOf(action) {
	const valueField = (action?.fields || []).find((field) => action?.fieldConfigs?.[field]?.options) || ''
	const config = valueField ? action.fieldConfigs[valueField] : { options: [] }
	const labels = config.optionLabels || {}
	return { valueField, options: config.options.map((value) => ({ value, label: labels[value] || value })) }
}

/**
 * What the page shows for the answer of the read action.
 *
 * A refusal (403) or a closed record leaves no answer buttons; the person is
 * told in plain words.
 *
 * @param {{status: number, body?: object}} answer The read's status and body.
 * @param {object} action The answer action, whose `fieldConfigs.<field>.options` are the answers.
 * @return {{kind: string, rows: Array, options: Array, body: object, valueField?: string}} The state.
 * @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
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
	const { valueField, options } = optionsOf(action)
	const closed = body.open === false
	const show = Array.isArray(action?.answerLink?.show) ? action.answerLink.show : []
	return { kind: closed ? 'closed' : 'open', rows: rowsOf(body, show), options: closed ? [] : options, body, valueField }
}

