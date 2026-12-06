/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * THE NAME AND THE LINK OF THE RESIDENT'S OWN AREA.
 *
 * The two pieces of the resident menu every page needs, signed in or not: the
 * translator that calls the own area what the portal calls it, and the header
 * link to it. They sit apart from residentMenu.js (which re-exports them) so
 * the site's entry holds them without the menu itself; the shell loads that
 * once a resident is signed in (public-bundle-budget).
 *
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-header-must-hold-the-name-the-way-to-the-own-area-and-sign-out-req-srm-003
 */

import { ACCOUNT_ROUTE } from '../../shared/portalNav.js'

/**
 * A translator that calls the resident's own area what the portal calls it.
 *
 * A portal that names its account button ("Mijn Zuiddrecht") means that name
 * for the area behind it too: the breadcrumb, the menu and the link in the
 * header would otherwise read "Mijn omgeving" under a button that says
 * something else. Without a name the translator is handed back as it is.
 *
 * @param {(key: string, vars?: object) => string} t The translator.
 * @param {string} name The portal's `accountLabel`, possibly empty.
 * @return {(key: string, vars?: object) => string} The translator to use.
 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-the-own-area-must-carry-the-name-the-portal-gives-it
 */
export function withAreaName(t, name) {
	const own = String(name ?? '').trim()
	if (own === '') {
		return t
	}
	const translate = (key, vars) => (key === 'My area' ? own : t(key, vars))
	if (typeof t === 'function' && t.portalWords) {
		translate.portalWords = t.portalWords
	}
	return translate
}

/**
 * The top right link to the resident's own area, or null when signed out.
 *
 * @param {object|null} session The session, or null.
 * @param {(key: string) => string} t The translator.
 * @param {(route: string) => string} hrefFor A real address for a route.
 * @return {{route: string, href: string, label: string}|null} The link.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-header-must-hold-the-name-the-way-to-the-own-area-and-sign-out-req-srm-003
 */
export function ownAreaLink(session, t, hrefFor) {
	if (!session) {
		return null
	}
	return {
		route: ACCOUNT_ROUTE,
		href: hrefFor(ACCOUNT_ROUTE),
		label: t('My area'),
	}
}
