// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// An authored link, made safe and made to work wherever the site is served
// (site-school-blocks). A path inside the site (`/praktisch`) becomes the
// site's own address for that route, so it works on a portal at its own
// address and on one served through Nextcloud (`?route=/praktisch`); a click
// on it stays in the site. `http(s):`, `mailto:` and `tel:` pass as they are.
// A fragment (`#nl-own-team-invite`) jumps to that place on the page itself,
// the browser's own way (board conduction/PtTeam 'Nodig een collega uit').
// Anything else is no link at all.
//
// @spec openspec/specs/portaliq-cms/spec.md#requirement-a-task-list-shows-a-portals-most-asked-tasks-as-tiles

import { siteHref } from './siteHref.js'

/**
 * @param {string} value The authored address.
 * @return {{href: string, route: string}|null} The address and, for a path in the site, its route; null when it may not be a link.
 */
export function authoredLink(value) {
	const raw = String(value ?? '').trim()
	if (/^\/(?!\/)/.test(raw)) {
		return siteLink(raw)
	}
	return /^#[A-Za-z][\w-]*$/.test(raw) || /^(https?:\/\/|mailto:|tel:)/i.test(raw)
		? { href: raw, route: '' }
		: null
}

/**
 * A path inside the site as the site's own address for that route. A query
 * (`/zoeken?f.wooCategory=c1`) rides beside the route, so the page it opens
 * reads it from the address.
 *
 * @param {string} raw The authored path.
 * @return {{href: string, route: string}} The address and its route.
 */
function siteLink(raw) {
	const at = raw.indexOf('?')
	return at === -1
		? { href: siteHref(raw), route: raw }
		: {
				href: withQuery(siteHref(raw.slice(0, at)), raw.slice(at + 1)),
				route: raw,
			}
}

/**
 * Whether a history step is only a jump to a place on the page that is open:
 * the same route, with a fragment in the address (a fragment link fires
 * popstate too, and reloading the page for it would lose the jump).
 *
 * @param {string} next The route the address now names.
 * @param {{route: string, hash: string}} page The route on screen and the address's fragment (`#name` or '').
 * @return {boolean} True when the page should stay as it is.
 */
export function isJumpOnPage(next, page) {
	return Boolean(page.hash) && page.hash !== '#' && next === page.route
}

/**
 * Whether a click should stay in the site: a plain left click on a link to a
 * route. A click for a new tab or window is the browser's.
 *
 * @param {MouseEvent} event The click.
 * @param {{route: string}|null} link The link.
 * @return {boolean} True when the caller should navigate in place.
 */
export function staysInSite(event, link) {
	return Boolean(link && link.route && isPlainLeftClick(event))
}

/**
 * @param {MouseEvent} event The click.
 * @return {boolean} Whether it is a left click without a modifier key.
 */
function isPlainLeftClick(event) {
	return !hasModifier(event) && (event?.button ?? 0) === 0
}

/**
 * @param {MouseEvent} event The click.
 * @return {boolean} Whether a modifier key is held.
 */
function hasModifier(event) {
	return Boolean(
		event?.ctrlKey || event?.metaKey || event?.shiftKey || event?.altKey,
	)
}

/**
 * An address with a link's own query added to it.
 *
 * @param {string} href The address of the route.
 * @param {string} query The query, without `?`.
 * @return {string} The address.
 * @spec openspec/specs/site-navigation/spec.md#requirement-a-block-link-to-a-site-page-carries-the-sites-own-address
 */
function withQuery(href, query) {
	if (!query) {
		return href
	}
	try {
		const url = new URL(href)
		for (const [key, value] of new URLSearchParams(query)) {
			url.searchParams.append(key, value)
		}
		return url.toString()
	} catch {
		return `${href}?${query}`
	}
}
