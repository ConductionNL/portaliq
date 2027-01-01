/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * HOW A SITE PAGE READS IN THE ADDRESS BAR.
 *
 * A page has two addresses. The long one works on every instance:
 * `/apps/portaliq/site?route=/afval`, or with the page in the path,
 * `/apps/portaliq/site/afval`. The short one, `/afval` on the portal's own
 * host, works where a proxy in front of Nextcloud rewrites it to the long
 * one. The server says whether this host has such a rule (`addressing.root`,
 * from the verified domain the request host matches), and which page the bare
 * address of the host opens (`addressing.landingRoute`).
 *
 * The browser decides one thing itself: a page opened on the long address
 * stays on long addresses, whatever the host declares. The long address is
 * never rewritten, so writing a short link from it would be a guess about a
 * proxy this page did not come through.
 *
 * Pure functions that import nothing, so the shell and a node test derive the
 * same address from the same input.
 *
 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/specs/portal-settings/spec.md#requirement-the-renderer-must-read-and-write-the-addresses-of-its-host-req-srh-004
 */

/** The long address of the site, with whatever follows it in the path. */
const LONG_ADDRESS = /^(.*\/apps\/portaliq\/site)(\/.*)?$/

/**
 * The addressing in effect for a browser location.
 *
 * @param {object} config The runtime config; `addressing` comes from the server.
 * @param {string} pathname The path in the address bar.
 * @return {{root: boolean, longBase: string, longRest: string, landingRoute: string}}
 *   `root` when links are short addresses, `longBase` the site route when the
 *   browser sits on the long address (else ''), `longRest` the path after it.
 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/specs/portal-settings/spec.md#requirement-the-renderer-must-read-and-write-the-addresses-of-its-host-req-srh-004
 */
export function addressingOf(config, pathname) {
	const declared = declaredAddressing(config)
	const long = LONG_ADDRESS.exec(String(pathname || ''))
	return {
		root: declared.root === true && !long,
		longBase: groupOf(long, 1),
		longRest: groupOf(long, 2),
		landingRoute: stringOf(declared.landingRoute),
	}
}

/**
 * @param {object} config The runtime config.
 * @return {object} The `addressing` the server declared, or {}.
 */
function declaredAddressing(config) {
	return (config && config.addressing) || {}
}

/**
 * @param {Array<string>|null} match A regular-expression match.
 * @param {number} index The group.
 * @return {string} The group, '' when there is no match or the group is empty.
 */
function groupOf(match, index) {
	return (match && match[index]) || ''
}

/**
 * @param {*} value Any value.
 * @return {string} The value when it is a string, else ''.
 */
function stringOf(value) {
	return typeof value === 'string' ? value : ''
}

/**
 * A path from the address bar as a site route: decoded, one leading slash, no
 * trailing slash.
 *
 * @param {string} path The path, or the part of it after the site route.
 * @return {string} The route; '/' for an empty path.
 */
function routeOfPath(path) {
	const parts = String(path || '')
		.split('/')
		.filter((part) => part !== '')
		.map((part) => {
			try {
				return decodeURIComponent(part)
			} catch {
				// A stray `%` is not an encoding. The page is then not found,
				// which is the truth.
				return part
			}
		})
	return `/${parts.join('/')}`
}

/**
 * A site route as a path for the address bar.
 *
 * @param {string} route The route.
 * @return {string} The path, each segment encoded.
 */
function pathOfRoute(route) {
	const parts = String(route || '')
		.split('/')
		.filter((part) => part !== '')
		.map((part) => encodeURIComponent(part))
	return `/${parts.join('/')}`
}

/**
 * The site route a browser location names.
 *
 * In order: `?route=`, the path (the whole path on a short address, the part
 * after the site route on a long one), the landing page of the host, home.
 *
 * @param {{pathname: string, search: string}} location The browser location.
 * @param {object} config The runtime config.
 * @return {string} The route, always with a leading slash.
 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/specs/portal-settings/spec.md#requirement-the-renderer-must-read-and-write-the-addresses-of-its-host-req-srh-004
 */
export function routeOfLocation(location, config) {
	const explicit = explicitRoute(location.search)
	if (explicit) {
		return explicit
	}

	const addressing = addressingOf(config, location.pathname)
	const fromPath = routeOfPath(
		addressing.root ? location.pathname : addressing.longRest,
	)
	if (fromPath !== '/') {
		return fromPath
	}

	return addressing.landingRoute || '/'
}

/**
 * Whether a browser location names no route of its own: no `?route=` and no
 * page path, the bare address of the site. A host's landing page does not
 * count: it is what the bare address opens, not something the address names.
 *
 * @param {{pathname: string, search: string}} location The browser location.
 * @param {object} config The runtime config.
 * @return {boolean} True on the bare address.
 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
 */
export function namesNoRoute(location, config) {
	if (explicitRoute(location.search)) {
		return false
	}
	const addressing = addressingOf(config, location.pathname)
	return (
		routeOfPath(addressing.root ? location.pathname : addressing.longRest)
		=== '/'
	)
}

/**
 * @param {string} search The query string of the location.
 * @return {string} The route `?route=` names, with a leading slash, or ''.
 */
function explicitRoute(search) {
	const explicit = new URLSearchParams(search || '').get('route')
	if (!explicit) {
		return ''
	}
	return explicit.startsWith('/') ? explicit : `/${explicit}`
}

/**
 * @param {string} route The route.
 * @param {boolean} always Whether home is written too.
 * @return {boolean} Whether the route goes in `?route=`.
 */
function wantsRouteParam(route, always) {
	return Boolean(always || (route && route !== '/'))
}

/**
 * Put a route on a URL, in the addressing of the page it is written from.
 *
 * @param {URL} url The URL to change, already holding the parameters to keep.
 * @param {string} route The route.
 * @param {object} config The runtime config.
 * @param {boolean} always Whether home is written as `?route=/` on a long address.
 * @return {URL} The same URL.
 */
function withRoute(url, route, config, always) {
	const addressing = addressingOf(config, url.pathname)
	url.searchParams.delete('route')
	if (addressing.root) {
		url.pathname = pathOfRoute(route)
		return url
	}

	// On `/site/afval` the path names a page too. A link from there starts
	// at the site route again, or every link would open the page it is on.
	if (addressing.longBase) {
		url.pathname = addressing.longBase
	}
	if (wantsRouteParam(route, always)) {
		url.searchParams.set('route', route)
	}

	return url
}

/**
 * A shareable address for a site route: the portal the page is served as
 * (`?portal=`) and the chosen language (`?lang=`) stay, nothing else does.
 *
 * @param {string} route The route.
 * @param {string} href The address in the address bar.
 * @param {object} config The runtime config.
 * @return {URL} The address.
 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/specs/portal-settings/spec.md#requirement-the-renderer-must-read-and-write-the-addresses-of-its-host-req-srh-004
 */
export function addressOfRoute(route, href, config) {
	const url = new URL(href)
	// The portal the page is served as stays on the address: on an instance
	// with several portals, an address without it opens another portal, or
	// none, after a reload or in a new tab.
	const portal = url.searchParams.get('portal')
	// The chosen language stays as well (`?lang=`), so the next page opens in
	// the language the visitor picked.
	const lang = url.searchParams.get('lang')
	url.search = ''
	url.hash = ''
	if (portal) {
		url.searchParams.set('portal', portal)
	}
	if (lang) {
		url.searchParams.set('lang', lang)
	}

	return withRoute(url, route, config, false)
}

/**
 * A shareable address for one record shown on the page it is listed on: the
 * page's route, the portal and the language stay, so the link opens the same
 * portal on a host that serves several. On a host that serves the site at its
 * root the record is the last segment of the path (`/bestuur/besluiten/<id>`);
 * elsewhere, and under the home page, it is `?record=<id>`.
 *
 * @param {string} id The record id.
 * @param {string} href The address in the address bar.
 * @param {object} config The runtime config.
 * @param {string} [segment] The record segment the address bar already holds, or ''.
 * @return {URL} The address.
 * @spec openspec/specs/site-navigation/spec.md#requirement-a-link-to-a-record-or-a-search-result-keeps-the-portal-and-the-route-req-rsl-001
 * @spec openspec/changes/short-paths-for-pages-and-records/specs/portal-settings/spec.md#requirement-a-record-must-open-on-a-path-of-its-page-req-srh-006
 */
export function addressOfRecord(id, href, config, segment = '') {
	const route = pageRouteOf(routeOfLocation(new URL(href), config), segment)
	const url = addressOfRoute(route, href, config)
	if (addressingOf(config, url.pathname).root && route !== '/') {
		url.pathname = `${pathOfRoute(route)}/${encodeURIComponent(String(id))}`
		return url
	}
	url.searchParams.set('record', id)

	return url
}

/**
 * The route of the page a record path sits under: the route without the
 * record segment at its end (`/bestuur/besluiten/abc`, segment `abc` →
 * `/bestuur/besluiten`). A route that does not end in the segment stays.
 *
 * @param {string} route The route read from the address.
 * @param {string} segment The record segment, or ''.
 * @return {string} The page's route.
 * @spec openspec/changes/short-paths-for-pages-and-records/specs/portal-settings/spec.md#requirement-a-record-must-open-on-a-path-of-its-page-req-srh-006
 */
export function pageRouteOf(route, segment) {
	const text = String(route || '/')
	const tail = `/${String(segment || '')}`
	if (tail === '/' || !text.endsWith(tail) || text === tail) {
		return text
	}

	return text.slice(0, -tail.length)
}

/**
 * The address the address bar takes when the shell moves to a route in place:
 * everything on the current address stays, only the route changes.
 *
 * @param {string} route The route.
 * @param {string} href The address in the address bar.
 * @param {object} config The runtime config.
 * @return {URL} The address.
 * @spec openspec/changes/archive/2026-12-02-site-at-the-root-of-a-portal-host/specs/portal-settings/spec.md#requirement-the-renderer-must-read-and-write-the-addresses-of-its-host-req-srh-004
 */
export function addressAfterMove(route, href, config) {
	const { path, query } = splitRoute(route)
	const url = withRoute(new URL(href), path, config, true)
	// A lookup form opens a page with its answers in the address
	// (`/stand-van-je-klus?reference=...`): those go on the address as
	// parameters of their own, never inside the route.
	for (const [name, value] of query) {
		if (name !== 'route' && name !== 'portal') {
			url.searchParams.set(name, value)
		}
	}
	return url
}

/**
 * A site link split into its route and its query: `/a?b=1` is route `/a`
 * with `b=1`.
 *
 * @param {string} link The link.
 * @return {{path: string, query: URLSearchParams}} The route and the query.
 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-3
 */
export function splitRoute(link) {
	const text = String(link ?? '')
	const at = text.indexOf('?')
	if (at === -1) {
		return { path: text, query: new URLSearchParams() }
	}
	return {
		path: text.slice(0, at) || '/',
		query: new URLSearchParams(text.slice(at + 1)),
	}
}

/**
 * A short path split into the page it names and the record segment after it
 * (`/bestuur/besluiten/vaststelling-2027` → page `/bestuur/besluiten`,
 * segment `vaststelling-2027`). A path that is itself a page has no segment.
 * Only the last path segment can name a record, and only under a page that
 * exists, so a mistyped page never reads as a record of its parent's parent.
 *
 * @param {string} path The route read from the address, with a leading slash.
 * @param {string[]} pageRoutes The routes of the site's pages.
 * @return {{route: string, segment: string}} The page route and the segment, or '' for none.
 * @spec openspec/changes/short-paths-for-pages-and-records/specs/portal-settings/spec.md#requirement-a-record-must-open-on-a-path-of-its-page-req-srh-006
 */
export function recordPathOf(path, pageRoutes) {
	const routes = new Set(
		(pageRoutes || []).map(
			(route) => '/' + String(route).replace(/^\/+|\/+$/g, ''),
		),
	)
	const clean = '/' + String(path || '').replace(/^\/+|\/+$/g, '')
	if (routes.has(clean) || clean === '/') {
		return { route: clean, segment: '' }
	}

	const cut = clean.lastIndexOf('/')
	const parent = cut > 0 ? clean.slice(0, cut) : ''
	if (parent !== '' && routes.has(parent)) {
		let segment = clean.slice(cut + 1)
		try {
			segment = decodeURIComponent(segment)
		} catch {
			// A malformed escape stays as written: it finds no record.
		}

		return { route: parent, segment }
	}

	return { route: clean, segment: '' }
}
