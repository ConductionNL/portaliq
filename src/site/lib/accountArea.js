/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The site's signed-in shell in plain functions: the "logged in as" line,
 * the breadcrumb of a signed-in page and which route to open. The resident's
 * own menu is lib/residentMenu.js. Imports only shared code, so
 * tests/site-signed-in-shell.spec.mjs runs it as node.
 *
 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
 */

import {
	ACCOUNT_ROUTE,
	defaultNavKey,
	isAccountRoute,
	navEntryForRoute,
	routeForNav,
} from '../../shared/portalNav.js'

/**
 * The "logged in as" line for a session.
 *
 * Names the person by the display name the session carries (the portal
 * account's, from provisioning or the broker). The subject reference is an
 * internal key and is never shown, and neither is a number (a BSN is no
 * name): without a name the line is a plain "Logged in"
 * (site-header-names-the-person, resident-sees-words-not-codes).
 *
 * @param {object|null} session The session.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @return {string} The line, or '' without a session.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-must-name-the-signed-in-person-never-their-reference
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-must-never-name-a-person-by-a-number
 */
export function loggedInAs(session, t) {
	if (!session) {
		return ''
	}
	const name = shownName(session)
	return name ? t('Logged in as {name}', { name }) : t('Logged in')
}

/**
 * The name the header may show for a session: '' for none, for the subject
 * reference, and for a number (a BSN is no name).
 *
 * @param {object} session The session.
 * @return {string} The name, or ''.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-must-never-name-a-person-by-a-number
 */
function shownName(session) {
	const name = String(session.displayName || session.name || '').trim()
	return isAName(name, session) ? name : ''
}

/**
 * Whether a value may stand as a name: not the subject reference, not a number.
 *
 * @param {string} name The value.
 * @param {object} session The session.
 * @return {boolean}
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-must-never-name-a-person-by-a-number
 */
function isAName(name, session) {
	return name !== String(session.subjectRef || '') && !/^\d+$/.test(name)
}

/**
 * The account pill's accessible name: "Ingelogd als {name}, naar {area}", or
 * "Ingelogd, naar {area}" without a name.
 *
 * @param {object|null} session The session.
 * @param {{t: (key: string, vars?: object) => string, area: string}} words The translator and the own area's name.
 * @return {string} The name, or '' without a session.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-must-name-the-signed-in-person-never-their-reference
 */
export function pillLabel(session, words) {
	if (!session) {
		return ''
	}
	const name = shownName(session)
	const area = words.area
	return name
		? words.t('Logged in as {name}, to {area}', { name, area })
		: words.t('Logged in, to {area}', { area })
}

/**
 * Whether an account route stays as it is: not an account route, no
 * navigation yet, the bare `/mijn` (it opens the resident's home and no
 * longer redirects, site-mijn-omgeving-components REQ-SMO-007, design D4), or
 * a page the navigation offers.
 *
 * @param {Array<object>} nav The navigation.
 * @param {string} route The route on screen.
 * @return {boolean}
 */
function staysOnRoute(nav, route) {
	return (
		!isAccountRoute(route)
		|| !Array.isArray(nav)
		|| nav.length === 0
		|| route === ACCOUNT_ROUTE
		|| Boolean(navEntryForRoute(nav, route))
	)
}

/**
 * Where an account route should go instead, or '' to stay: a page the
 * navigation does not offer opens the default entry, once the navigation has
 * loaded. The bare `/mijn` stays: it is the home.
 *
 * @param {Array<object>} nav The navigation.
 * @param {string} route The route on screen.
 * @return {string} The route to replace it with, or ''.
 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
 */
export function accountRedirect(nav, route) {
	if (staysOnRoute(nav, route)) {
		return ''
	}
	const key = defaultNavKey(nav)
	const entry = nav.find((candidate) => candidate.key === key)
	return entry ? routeForNav(entry) : ''
}

/**
 * The breadcrumb of a signed-in page: home, the overview, the page.
 *
 * On a page opened for one record from the menu (a `perRecord` page: one
 * child), the last crumb is that record's menu item, its name and link,
 * as board wilgenboom/Detail ends "Mijn Wilgenboom > Vera" and not on the
 * page's own label. One message opened from the inbox adds "Bericht" after
 * the inbox, as board MessageDetail ends "Berichten > Bericht".
 *
 * @param {object|null} entry The entry on screen, or null.
 * @param {(key: string) => string} t The translator.
 * @param {(route: string) => string} hrefFor A real address for a route.
 * @param {{route?: string, groups?: Array<{items?: Array<object>}>}} [here] The route on screen and the resident menu's groups.
 * @return {Array<{route: string, label: string, href: string}>} The crumbs.
 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
 * @spec openspec/changes/archive/2026-12-03-site-school-blocks/tasks.md#T12
 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/tasks.md#T11
 */
export function accountCrumbs(entry, t, hrefFor, here = {}) {
	const crumbs = [
		{ route: '/', label: t('Home'), href: hrefFor('/') },
		{
			route: ACCOUNT_ROUTE,
			label: t('My area'),
			href: hrefFor(ACCOUNT_ROUTE),
		},
	]
	// A record page under Mijn zaken passes through it
	// (zuiddrecht-resident-pages-match-the-boards).
	if (entry?.page?.record?.under === 'cases') {
		const route = routeForNav({ special: 'cases' })
		crumbs.push({ route, label: t('My cases'), href: hrefFor(route) })
	}
	if (entry) {
		crumbs.push(...entryCrumbs(entry, { t, hrefFor, here }))
	}
	return crumbs
}

/**
 * The crumbs of the entry itself: its page or record, and an open message.
 *
 * @param {object} entry The navigation entry.
 * @param {{t: Function, hrefFor: Function, here: object}} area The words, the href maker and the current place.
 * @return {Array<object>} The crumbs.
 */
function entryCrumbs(entry, { t, hrefFor, here }) {
	const route = routeForNav(entry)
	const record = recordItemFor(route, here)
	const crumbs = [
		record
			? { route: record.link, label: record.name, href: hrefFor(record.link) }
			: { route, label: entry.crumb || entry.label, href: hrefFor(route) },
	]
	if (entry.special === 'inbox' && opensOneMessage(route, here)) {
		crumbs.push({
			route: here.route,
			label: t('Message'),
			href: hrefFor(here.route),
		})
	}
	return crumbs
}

/**
 * Whether the route on screen opens one message of the inbox page:
 * `<inbox route>/<source>/<id>`.
 *
 * @param {string} inboxRoute The inbox page's route.
 * @param {{route?: string}} here The route on screen.
 * @return {boolean}
 */
function opensOneMessage(inboxRoute, here) {
	const route = String(here?.route || '')
	if (!route.startsWith(`${inboxRoute}/`)) {
		return false
	}
	const parts = route.slice(inboxRoute.length + 1).split('/')
	return parts.length === 2 && parts.every((part) => part !== '')
}

/**
 * A value that should be a list, or none.
 *
 * @param {unknown} value The value.
 * @return {Array} The list.
 */
function listOf(value) {
	return Array.isArray(value) ? value : []
}

/**
 * Whether a route lies exactly one level under a page's own route.
 *
 * @param {string} route The route on screen.
 * @param {string} pageRoute The page's own route.
 * @return {boolean}
 */
function isOneLevelUnder(route, pageRoute) {
	return (
		route.startsWith(`${pageRoute}/`)
		&& !route.slice(pageRoute.length + 1).includes('/')
	)
}

/**
 * The resident menu's item for the record on screen: one that links to the
 * route itself, one level under the page's own route, with a name.
 *
 * @param {string} pageRoute The page's own route.
 * @param {{route?: string, groups?: Array<{items?: Array<object>}>}} here The route on screen and the menu's groups.
 * @return {{link: string, name: string}|null} The item, or null.
 */
function recordItemFor(pageRoute, here) {
	const route = String(here?.route || '')
	if (!isOneLevelUnder(route, pageRoute)) {
		return null
	}
	const items = listOf(here?.groups).flatMap((group) => listOf(group?.items))
	return namedItemAt(items, route)
}

/**
 * The item that links to a route and has a name.
 *
 * @param {Array<object>} items The menu's items.
 * @param {string} route The route on screen.
 * @return {{link: string, name: string}|null} The item, or null.
 */
function namedItemAt(items, route) {
	const item = items.find(
		(candidate) =>
			candidate?.link === route && String(candidate?.name || '').trim() !== '',
	)
	return item ? { link: route, name: String(item.name).trim() } : null
}

/**
 * Where the site's start should open instead, or '' to stay: a portal that
 * sets `startsInOwnArea` has no public start of its own, so `/` opens the own
 * area. Signed out that is the portal's sign-in page, signed in the overview
 * (board conduction/PtSignIn and PtHome both stand at the portal's root).
 *
 * @param {object|null} site The site shell.
 * @param {string} route The route on screen.
 * @return {string} The route to replace it with, or ''.
 * A closed portal (`closed`) has no public start either.
 *
 * @spec openspec/specs/site-navigation/spec.md#requirement-a-portal-may-start-in-its-own-area
 * @spec openspec/changes/closed-portal/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
 */
export function startRedirect(site, route) {
	if (site?.startsInOwnArea !== true && site?.closed !== true) {
		return ''
	}
	return route === '/' || route === '' ? ACCOUNT_ROUTE : ''
}

/**
 * Whether a route opens on the signed-in overview (`/mijn` itself), also
 * when it gets there through the start redirect of a portal without a public
 * start. The shell then loads the overview's module beside the account reads
 * instead of after them, so the first signed-in frame waits on one read tier
 * less.
 *
 * @param {object|null} site The site shell.
 * @param {string} route The route on screen.
 * @return {boolean} True when the route lands on the overview.
 *
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-must-open-on-what-the-resident-still-has-to-do-req-smo-007
 */
export function opensOnOverview(site, route) {
	return (startRedirect(site, route) || route) === ACCOUNT_ROUTE
}

/**
 * Whether the portal's declared overview places a live widget block, so the
 * shell also loads the widget module beside the account reads instead of
 * after the overview mounts. Anything but an array of blocks places none.
 *
 * @param {object|null} site The site shell.
 * @return {boolean} True when a block of the overview is a widget.
 *
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-widget-block-on-the-overview-mounts-a-live-widget
 */
export function overviewPlacesWidget(site) {
	const overview = site?.overview
	return (
		Array.isArray(overview) && overview.some((block) => block?.type === 'widget')
	)
}

/**
 * Whether a move to an own-area route keeps the bare address in the address
 * bar: a portal without a public start (`startsInOwnArea` or `closed`) shows
 * its sign-in, and once signed in its overview, at its root itself, so the
 * address stays `/` instead of taking `?route=/mijn` (Ruben, 20 Dec 2026). A
 * route outside the own area, or an address that already names a route,
 * moves as always.
 *
 * @param {object|null} site The site shell.
 * @param {{bareAddress: boolean, route: string}} move Whether the address bar names no route (no `?route=`, no page path), and the route the shell moves to.
 * @return {boolean} True to change the route on screen only.
 *
 * @spec openspec/changes/closed-portal/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
 */
export function keepsStartAddress(site, { bareAddress, route }) {
	return (
		bareAddress === true
		&& startRedirect(site, '/') !== ''
		&& isAccountRoute(route)
	)
}
