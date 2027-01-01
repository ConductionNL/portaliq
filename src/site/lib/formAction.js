// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Which action of a contribution a form block draws: a create action, or an
// endpoint action whose answers the portal forwards to the contributing app.
// Pure, so the choice is tested on its own (tests/form-action.spec.mjs).
//
// @spec openspec/changes/credential-rotate-page/specs/portal-contribution-contract/spec.md

import { isEndpointAction } from '../components/c/forms.js'

/**
 * Whether an action is one a form block can draw.
 *
 * @param {object} entry The action.
 * @param {string} actionId The wanted id.
 * @return {boolean} True for a create or endpoint action with that id.
 */
function isDrawable(entry, actionId) {
	if (entry?.id !== actionId) {
		return false
	}
	return entry.type === 'create' || isEndpointAction(entry)
}

/**
 * Find the action a form block names among the resident's contributions. An
 * `update` action is never drawn here: its transition has its own buttons.
 *
 * @param {Array<object>} contributions The resident's contributions.
 * @param {{app: string, action: string}} target The contributing app (any app when empty) and the action's id.
 * @return {object|null} The action, or null when none of the app carries it.
 */
export function findFormAction(contributions, target) {
	const { app, action: actionId } = target
	const list = Array.isArray(contributions) ? contributions : []
	const contribution = list.find((entry) => !app || entry?.app === app)
	const actions = contribution?.actions || []
	return actions.find((entry) => isDrawable(entry, actionId)) || null
}

/**
 * The value of one query parameter, or null when it is absent or empty.
 *
 * @param {URLSearchParams} params The parsed query.
 * @param {string} name The parameter name.
 * @return {string|null} The value.
 */
function paramValue(params, name) {
	const value = params.get(name)
	return value ? value : null
}

/**
 * The values a page address hands to a form: each field mapped to the query
 * parameter it reads, empty ones left out.
 *
 * @param {string} search The address query string, such as '?item=abc'.
 * @param {Record<string, string>} map The form field per query parameter name.
 * @return {Record<string, string>} The values by field.
 */
export function valuesFromQuery(search, map) {
	if (!map || typeof map !== 'object') {
		return {}
	}
	const params = new URLSearchParams(typeof search === 'string' ? search : '')
	const pairs = Object.entries(map)
		.filter(([, field]) => typeof field === 'string')
		.map(([param, field]) => [field, paramValue(params, param)])
		.filter(([, value]) => value !== null)
	return Object.fromEntries(pairs)
}
