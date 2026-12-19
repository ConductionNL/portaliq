// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The address of an in-site route. No Vue, so the specs run it as node.
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004

/**
 * A real address for an in-site route, so a link opens in a new tab and works
 * without the bundle; the route itself outside a browser.
 *
 * @param {string} route The in-site route.
 * @return {string}
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
 */
export function siteHref(route) {
	if (!route) {
		return ''
	}
	try {
		return addressOf(route)
	} catch {
		return route
	}
}

/**
 * The current page's address pointing at a route.
 *
 * @param {string} route The in-site route.
 * @return {string} The address.
 */
function addressOf(route) {
	const url = new URL(window.location.href)
	// As App.vue's hrefForRoute: the portal the page is served as stays
	// on the address, or a new tab opens another portal.
	const portal = url.searchParams.get('portal')
	url.search = ''
	url.hash = ''
	if (portal) {
		url.searchParams.set('portal', portal)
	}
	url.searchParams.set('route', route)
	return url.toString()
}
