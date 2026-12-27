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
