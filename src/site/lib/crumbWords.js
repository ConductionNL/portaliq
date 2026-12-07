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
export function crumbLabel({ fromRoute, fromMenu, isLast, pageTitle, choice, fromPage = '' }) {
	if (isLast && choice === 'page' && String(pageTitle || '').trim() !== '') {
		return String(pageTitle).trim()
	}
	if (fromMenu) {
		return fromMenu
	}
	// A crumb above the page no menu names reads its own page's title
	// ("Home › Verhuizing doorgeven › Aanvragen"), never the bare slug.
	const titled = String(fromPage || '').trim()
	return titled !== '' ? titled : fromRoute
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
	const segments = String(route || '/').split('/').filter(Boolean)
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
	for (const page of Array.isArray(pages) ? pages : []) {
		const route = String(page?.route || '')
		const title = String(page?.title || '').trim()
		if (route !== '' && title !== '') {
			titles[route] = title
		}
	}
	return titles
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
