/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The words of the breadcrumb (site-breadcrumb-follows-the-school-boards).
 *
 * Zuiddrecht's board Kop names a page by the header menu's words ("Home ›
 * Afval"). The school boards name the page on screen by its own title
 * ("Home › Nieuws en documenten", where the menu says "Nieuws"), and the
 * sign-in page as "Inloggen". The portal chooses with `breadcrumb`.
 */

/**
 * The words of one crumb.
 *
 * @param {object} words What names the route.
 * @param {string} words.fromRoute The route segment, humanised (or the page title for the last crumb).
 * @param {string} words.fromMenu The header menu's words for the route, or ''.
 * @param {boolean} words.isLast Whether this is the page on screen.
 * @param {string} words.pageTitle The page's own title, or ''.
 * @param {string} words.choice The portal's `breadcrumb`: `menu` or `page`.
 * @param {string} [words.fromPage] The title of the published page at a crumb above the page on screen, or ''.
 * @return {string}
 * @spec openspec/changes/archive/2026-11-29-site-breadcrumb-follows-the-school-boards/specs/site-look/spec.md#requirement-a-portal-chooses-the-words-of-the-last-crumb
 */
export function crumbLabel({
	fromRoute,
	fromMenu,
	isLast,
	pageTitle,
	choice,
	fromPage,
}) {
	const own = ownTitle(isLast, choice, pageTitle)
	if (own !== '') {
		return own
	}
	// A crumb above the page no menu names reads its own page's title
	// ("Home › Verhuizing doorgeven › Aanvragen"), never the bare slug.
	return fromMenu || trimmed(fromPage) || fromRoute
}

/**
 * @param {boolean} isLast Whether this is the page on screen.
 * @param {string} choice The portal's `breadcrumb`.
 * @param {string} pageTitle The page's own title.
 * @return {string} The title the last crumb takes, or ''.
 */
function ownTitle(isLast, choice, pageTitle) {
	return isLast && choice === 'page' ? trimmed(pageTitle) : ''
}

/**
 * @param {*} value Any value.
 * @return {string} It as trimmed text, '' when falsy.
 */
function trimmed(value) {
	return String(value || '').trim()
}

/**
 * The routes above the page on screen that no menu names: their crumbs
 * need the title of the page published there.
 *
 * @param {string} route The route on screen.
 * @param {function(string): string} labelFor The header menu's words for a route, or ''.
 * @return {Array<string>} The routes, outermost first.
 */
export function unnamedParentRoutes(route, labelFor) {
	const segments = String(route || '/')
		.split('/')
		.filter(Boolean)
	const routes = []
	for (let index = 1; index < segments.length; index++) {
		const parent = `/${segments.slice(0, index).join('/')}`
		if (!labelFor(parent)) {
			routes.push(parent)
		}
	}
	return routes
}

/**
 * The titles of the portal's published pages by route.
 *
 * @param {Array<{route: string, title: string}>} pages The page summaries.
 * @return {Object<string, string>}
 */
export function pageTitlesByRoute(pages) {
	const titles = {}
	for (const page of listOf(pages)) {
		const route = String(page?.route || '')
		const title = trimmed(page?.title)
		if (route !== '' && title !== '') {
			titles[route] = title
		}
	}
	return titles
}

/**
 * @param {*} value Any value.
 * @return {Array} The value when it is an array, else [].
 */
function listOf(value) {
	return Array.isArray(value) ? value : []
}

/**
 * The trail of the sign-in page: the own area shown to a visitor who is not
 * signed in IS the sign-in page, so its crumb says so.
 *
 * @param {string} route The route on screen.
 * @param {function(string): string} t The translator.
 * @param {function(string): string} hrefFor The address of a route.
 * @return {Array<{route: string, label: string, href: string}>}
 * @spec openspec/changes/archive/2026-11-29-site-breadcrumb-follows-the-school-boards/specs/site-look/spec.md#requirement-the-sign-in-page-is-named-sign-in-in-the-breadcrumb
 */
export function signInCrumbs(route, t, hrefFor) {
	return [
		{ route: '/', label: t('Home'), href: hrefFor('/') },
		{ route, label: t('Log in'), href: hrefFor(route) },
	]
}

/** The most crumbs a page may name above itself. */
export const MAX_TRAIL = 5

/**
 * The trail a page names above itself (`body.trail`, board
 * frankendesk/PtService: "Alle diensten / Wonen en verhuizen / Verhuizing
 * doorgeven"), followed by the page on screen. A service page need not sit
 * under its index in the route tree, so its place in the site is said, not
 * derived. Each crumb is `{label, route}`; one without words or without an
 * in-site route ('/...') is left out. Null when the page names no usable
 * trail, so the route's own trail stands.
 *
 * @param {object|null} body The page body.
 * @param {object} here The page on screen.
 * @param {string} here.route The route on screen.
 * @param {string} here.label The page's title.
 * @param {function(string): string} hrefFor The href of a route.
 * @return {Array<{route: string, label: string, href: string}>|null}
 * @spec openspec/specs/site-look/spec.md#requirement-a-page-may-name-its-own-trail
 */
export function authoredTrail(body, here, hrefFor) {
	const crumbs = rawTrail(body)
		.map((crumb) => ({
			route: textOf(crumb?.route),
			label: textOf(crumb?.label),
		}))
		.filter(isInSiteCrumb)
		.slice(0, MAX_TRAIL)
		.map((crumb) => ({ ...crumb, href: hrefFor(crumb.route) }))
	const label = textOf(here?.label)
	if (crumbs.length === 0 || label === '') {
		return null
	}
	return [...crumbs, { route: here.route, label, href: hrefFor(here.route) }]
}

/**
 * @param {object|null} body The page body.
 * @return {Array} The trail it names, or [].
 */
function rawTrail(body) {
	return body && typeof body === 'object' && Array.isArray(body.trail)
		? body.trail
		: []
}

/**
 * @param {*} value Any value.
 * @return {string} It as trimmed text, '' when null or undefined.
 */
function textOf(value) {
	return String(value ?? '').trim()
}

/**
 * @param {{route: string, label: string}} crumb A crumb.
 * @return {boolean} Whether it has words and an in-site route.
 */
function isInSiteCrumb(crumb) {
	return (
		crumb.label !== ''
		&& crumb.route.startsWith('/')
		&& !crumb.route.startsWith('//')
	)
}
