// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Where an unfinished form opens again (form-save-and-resume-dialogs).

import { ACCOUNT_ROUTE } from '../../../shared/portalNav.js'

/**
 * The route of an action's form in the own area: the contributed page of the
 * draft's app that carries the action's form (an `action` or `cta` block
 * naming it), else `/mijn/<app>/<action>`.
 *
 * The own area has no route of its own for an action, so without the page
 * "Formulier afmaken" opened Mijn zaken again instead of the form.
 *
 * @param {{app: string, action: string}} draft A live draft.
 * @param {object|Array<object>|null} [contributions] The contributions aggregate (or its list).
 * @return {string}
 * @spec openspec/changes/archive/2026-11-24-form-save-and-resume-dialogs/specs/site-forms/spec.md#requirement-the-own-area-lists-unfinished-forms-req-fsr-003
 * @spec openspec/specs/site-forms/spec.md#requirement-the-own-area-lists-unfinished-forms-req-fsr-003
 */
export function formRoute(draft, contributions = null) {
	const page = pageCarrying(draft, contributions)
	const last = page ? page.id : draft.action
	return `${ACCOUNT_ROUTE}/${encodeURIComponent(draft.app)}/${encodeURIComponent(last)}`
}

/**
 * The first page of the draft's app whose blocks open the draft's action.
 *
 * @param {{app: string, action: string}} draft A live draft.
 * @param {object|Array<object>|null} contributions The contributions aggregate (or its list).
 * @return {object|null} The page.
 */
function pageCarrying(draft, contributions) {
	const list = Array.isArray(contributions)
		? contributions
		: (contributions && contributions.contributions) || []
	for (const contribution of list) {
		if (!contribution || contribution.app !== draft.app) {
			continue
		}
		const pages = Array.isArray(contribution.pages) ? contribution.pages : []
		const page = pages.find(
			(candidate) =>
				candidate
				&& typeof candidate.id === 'string'
				&& candidate.id !== ''
				&& (Array.isArray(candidate.blocks) ? candidate.blocks : []).some(
					(block) =>
						block
						&& ['action', 'cta'].includes(block.type)
						&& block.action === draft.action,
				),
		)
		if (page) {
			return page
		}
	}
	return null
}
