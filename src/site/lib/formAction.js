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
 * Find the action a form block names among the resident's contributions. An
 * `update` action is never drawn here: its transition has its own buttons.
 *
 * @param {Array<object>} contributions The resident's contributions.
 * @param {string} app The contributing app; any app when empty.
 * @param {string} actionId The action's id.
 * @return {object|null} The action, or null when none of the app carries it.
 */
export function findFormAction(contributions, app, actionId) {
	const contribution = (Array.isArray(contributions) ? contributions : []).find(
		(entry) => !app || entry?.app === app,
	)
	const found = (contribution?.actions || []).find(
		(entry) =>
			entry?.id === actionId
			&& (entry?.type === 'create' || isEndpointAction(entry)),
	)
	return found || null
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
	const out = {}
	if (!map || typeof map !== 'object') {
		return out
	}
	const params = new URLSearchParams(typeof search === 'string' ? search : '')
	for (const [param, field] of Object.entries(map)) {
		const value = params.get(param)
		if (typeof field === 'string' && value !== null && value !== '') {
			out[field] = value
		}
	}
	return out
}
