/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The one action a brand header may carry (board commonground/PtHeader:
 * "Omgeving aanvragen"), resolved to a link: a route of this site, or an
 * https address on another site.
 */

import { inLanguage } from '../../lib/inLanguage.js'

/**
 * A declared string, trimmed; anything else is empty.
 *
 * @param {unknown} value The declared value.
 * @return {string} The trimmed string.
 */
function trimmed(value) {
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * Whether the action draws nothing: no label, or a visitor's action (such
 * as requesting an environment) while signed in (board commonground/PtStart
 * draws none).
 *
 * @param {object|null} action The declared action.
 * @param {string} label The label in the page's language.
 * @param {unknown} session The signed-in session, if any.
 * @return {boolean} True when the action is hidden.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-may-carry-a-utility-bar-and-one-action-req-hub-001
 */
function actionHidden(action, label, session) {
	return label === '' || (action?.signedOutOnly === true && Boolean(session))
}

/**
 * Where the action goes: a route of this site, or only an https address on
 * another site, opened as an ordinary link.
 *
 * @param {object|null} action The declared action.
 * @param {(route: string) => string} hrefFor The site's href for a route.
 * @return {{route: string, href: string}|null} The target, or null.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-may-carry-a-utility-bar-and-one-action-req-hub-001
 */
function actionTarget(action, hrefFor) {
	const route = trimmed(action?.route)
	if (route.startsWith('/') && !route.startsWith('//')) {
		return { route, href: hrefFor(route) }
	}
	const href = trimmed(action?.href)
	return route === '' && /^https:\/\/[^/\s]+/.test(href)
		? { route: '', href }
		: null
}

/**
 * The action as a link: `{route, href, label, primary}`, or null when it
 * names no site route or https address, or no label.
 *
 * @param {object|null} action The declared action: `{route, href, label, appearance, signedOutOnly}`.
 * @param {object} ctx `{locale, session, hrefFor}`.
 * @return {object|null} The link.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-may-carry-a-utility-bar-and-one-action-req-hub-001
 */
export function brandActionLink(action, ctx) {
	const label = inLanguage(action?.label, ctx?.locale)
	if (actionHidden(action, label, ctx?.session)) {
		return null
	}
	const target = actionTarget(action, ctx.hrefFor)
	return target
		? { ...target, label, primary: action?.appearance === 'primary' }
		: null
}
