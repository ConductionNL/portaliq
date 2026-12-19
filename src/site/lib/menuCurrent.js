/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Which menu item marks the page on screen (site-page-layout).
 *
 * The item whose link IS the route is the current page (`aria-current="page"`).
 * An item whose link is a section the route sits in ("/praktisch" for
 * "/praktisch/afwezig-melden") is the current location
 * (`aria-current="true"`): the menu shows where the visitor is, and a screen
 * reader says so, without claiming the item opens this very page.
 */

/**
 * A route without its query, hash and trailing slash.
 *
 * @param {string} route The route.
 * @return {string} The path.
 */
function pathOf(route) {
	const path = String(route || '').split(/[?#]/)[0]
	return path.length > 1 ? path.replace(/\/+$/, '') : path
}

/**
 * The `aria-current` value for a menu link on a route.
 *
 * @param {string} link  The item's link.
 * @param {string} route The route on screen.
 * @return {'page'|'true'|undefined} `page` for the page itself, `true` for its
 *                                   section, else nothing.
 * @spec openspec/specs/site-look/spec.md#requirement-the-menu-must-mark-the-section-of-the-page-on-screen
 */
export function menuCurrent(link, route) {
	if (typeof link !== 'string' || link.startsWith('/') === false) {
		return undefined
	}

	return currentFor(pathOf(link), pathOf(route))
}

/**
 * @param {string} item The item's path.
 * @param {string} here The path on screen.
 * @return {'page'|'true'|undefined} `page` for the page itself, `true` for its section.
 */
function currentFor(item, here) {
	if (item === here) {
		return 'page'
	}

	return item !== '/' && here.startsWith(`${item}/`) ? 'true' : undefined
}
