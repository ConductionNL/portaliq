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
 * The contributions as a list, whichever shape they arrive in.
 *
 * @param {object|Array<object>|null} contributions The aggregate (or its list).
 * @return {Array<object>} The list.
 */
function contributionList(contributions) {
	if (Array.isArray(contributions)) {
		return contributions
	}
	return (contributions && contributions.contributions) || []
}

/**
 * Whether a block opens the action.
 *
 * @param {object|null} block A page block.
 * @param {string} action The draft's action.
 * @return {boolean} True when it is an action or cta block for it.
 */
function opensAction(block, action) {
	return (
		Boolean(block)
		&& ['action', 'cta'].includes(block.type)
		&& block.action === action
	)
}

/**
 * Whether a page has an id and a block opening the action.
 *
 * @param {object|null} page A candidate page.
 * @param {string} action The draft's action.
 * @return {boolean} True when it carries the action.
 */
function carriesAction(page, action) {
	if (!page || typeof page.id !== 'string' || page.id === '') {
		return false
	}
	const blocks = Array.isArray(page.blocks) ? page.blocks : []
	return blocks.some((block) => opensAction(block, action))
}

/**
 * The page of one contribution that opens the draft's action.
 *
 * @param {object|null} contribution One contribution.
 * @param {{app: string, action: string}} draft A live draft.
 * @return {object|undefined} The page, if any.
 */
function pageOf(contribution, draft) {
	if (!contribution || contribution.app !== draft.app) {
		return undefined
	}
	const pages = Array.isArray(contribution.pages) ? contribution.pages : []
	return pages.find((candidate) => carriesAction(candidate, draft.action))
}

/**
 * The first page of the draft's app whose blocks open the draft's action.
 *
 * @param {{app: string, action: string}} draft A live draft.
 * @param {object|Array<object>|null} contributions The contributions aggregate (or its list).
 * @return {object|null} The page.
 */
function pageCarrying(draft, contributions) {
	for (const contribution of contributionList(contributions)) {
		const page = pageOf(contribution, draft)
		if (page) {
			return page
		}
	}
	return null
}
