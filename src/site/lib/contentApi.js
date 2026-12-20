/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The site renderer's ONLY way to reach Portaliq.
 *
 * Every call goes to the public headless content API — the same endpoints a
 * Docusaurus build or any third-party front-end reads (ADR-086 §1). There is
 * deliberately no privileged path: if this renderer ever needed one, that
 * would be a gap in the API, not a shortcut to take here.
 *
 * No `requesttoken`, no `generateUrl`, no `OC*` global. The base URL comes
 * from runtime configuration, which is what lets the same bundle run inside
 * Nextcloud and at a public origin (ADR-084 `host: 'public'`).
 */

import { loadState } from '@nextcloud/initial-state'
import { withPagePortal } from '../../shared/pagePortal.js'
import { adoptSessionToken } from './authApi.js'

/**
 * The runtime configuration for this deployment.
 *
 * TWO sources, in this order, and the order is the whole point:
 *
 *   1. Nextcloud's initial-state channel, when running inside Nextcloud. This
 *      is the blessed, CSP-safe path (`loadState`), not a DOM data-attribute
 *      read.
 *   2. A plain `window` global, when running at a PUBLIC origin — where there
 *      is no initial-state channel, no `OC*`, and no Nextcloud at all.
 *
 * Everything else in this bundle is identical between the two hosts. That is
 * what `host: 'public'` means in practice: a boot-and-transport difference,
 * not a rendering one.
 *
 * @return {object} The runtime config, possibly empty.
 */
export function runtimeConfig() {
	// ORDER IS EXPLICIT, NOT EXCEPTION-DRIVEN.
	//
	// This used to be `try { loadState('portaliq', 'portalConfig', {}) } catch
	// { …fallbacks… }`, with a comment stating that `loadState` THROWS when the
	// initial-state element is absent and that the throw was the signal. It
	// does not throw when a FALLBACK is supplied — the `{}` third argument is
	// returned instead. So the catch was unreachable and every fallback below
	// it was dead code.
	//
	// MEASURED once the standalone shell shipped: `runtimeConfig()` returned
	// `{}`, `resolveApiBase()` fell through to its root-relative default, and
	// the portal requested `/api/content/menus` instead of
	// `/apps/portaliq/api/content/menus` — four 404s, an empty menu bar, and a
	// page that still looked half-alive because the shell itself rendered fine.
	//
	// So ask each channel directly, in the order they can exist; the third, a
	// plain global, is for a genuinely external host that sets one.
	return (
		shellConfig() ?? initialStateConfig() ?? (window.PORTALIQ_SITE_CONFIG || {})
	)
}

/**
 * The standalone shell's block. Present only when `templates/site.php`
 * rendered the whole document, so its presence IS the host signal. Outside a
 * browser document (server rendering, a test) there is none.
 *
 * @return {object|null} The configuration, or null without a readable block.
 */
function shellConfig() {
	const text = shellBlockText()
	if (!text) {
		return null
	}
	try {
		const parsed = JSON.parse(text)
		return parsed && typeof parsed === 'object' ? parsed : null
	} catch {
		// A malformed block must not take the portal down — fall through.
		return null
	}
}

/**
 * @return {string} The text of the shell's configuration block, or ''.
 */
function shellBlockText() {
	const el =
		typeof document === 'undefined'
			? null
			: document.getElementById('portaliq-site-config')
	return (el && el.textContent) || ''
}

/**
 * Nextcloud's initial-state channel, when some other route still renders
 * this bundle inside a Nextcloud layout.
 *
 * @return {object|null} The configuration, or null without one.
 */
function initialStateConfig() {
	try {
		const state = loadState('portaliq', 'portalConfig', null)
		return state && typeof state === 'object' ? state : null
	} catch {
		// No initial-state element at all: keep going.
		return null
	}
}

/**
 * Resolve the API base without reaching for a Nextcloud global.
 *
 * @return {string} The content API base, no trailing slash.
 */
export function resolveApiBase() {
	const configured = runtimeConfig().apiBase
	if (typeof configured === 'string' && configured !== '') {
		// The configured value points at the `/site` endpoint; the base is
		// everything before it.
		return configured.replace(/\/site\/?$/, '').replace(/\/$/, '')
	}

	// Fall back to a path relative to the document root. Deliberately NOT the
	// Nextcloud `index.php` prefix: at a public origin that path does not
	// exist, and hard-coding it here would make this bundle Nextcloud-only
	// again by the back door.
	return '/api/content'
}

/**
 * The address of a content API read; an empty query value is left off.
 *
 * @param {string} path  Endpoint path, e.g. '/menus'.
 * @param {object} query Query parameters.
 * @return {URL} The address.
 */
function contentUrl(path, query) {
	const url = new URL(resolveApiBase() + path, window.location.origin)
	for (const [key, value] of Object.entries(query)) {
		if (value !== undefined && value !== null && value !== '') {
			url.searchParams.set(key, value)
		}
	}
	return url
}

/**
 * The fetch options of a content API read.
 *
 * @param {{fresh?: boolean}} options `fresh` to go past the browser cache.
 * @return {object} The options.
 */
function contentInit(options) {
	// A portal that declares a sign-in mode answers its content only to a
	// session (ContentController), so the resident's bearer goes along when
	// this tab holds one. A public portal ignores it.
	const headers = { Accept: 'application/json' }
	const token = adoptSessionToken()
	if (token) {
		headers.Authorization = `Bearer ${token}`
	}
	withPagePortal(headers)

	const init = { headers }
	if (options.fresh === true) {
		init.cache = 'reload'
	}
	return init
}

/**
 * Fetch JSON from the content API.
 *
 * A non-2xx is an ERROR, not an empty result. Returning `{}` on a 404 would
 * make "this site does not exist" render identically to "this site has no
 * content" — the caller could not tell a broken deployment from an empty one.
 *
 * A `fresh` read goes to the server even when the browser holds a cached
 * copy, and refreshes that copy (`cache: 'reload'`). The site asks for one
 * after an editor published or left edit mode: a page is served
 * `public, max-age=300` to a reader without a resident bearer, so an ordinary
 * read answered from the cache with the page as it was before.
 *
 * @param {string} path  Endpoint path, e.g. '/menus'.
 * @param {{query: object, options?: {fresh?: boolean}}} request The query parameters, and `options.fresh` to go past the browser cache.
 * @return {Promise<object>} The parsed body.
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-site-must-show-what-an-editor-published-not-a-cached-copy-req-ssp-001
 */
async function read(path, request) {
	const url = contentUrl(path, request.query)
	const init = contentInit(request.options || {})
	const response = await fetch(url.toString(), init)

	if (!response.ok) {
		const error = new Error(`content api ${response.status} for ${path}`)
		error.status = response.status
		throw error
	}

	return response.json()
}

/**
 * A plain content read: the endpoint and its query parameters.
 *
 * @param {string} path Endpoint path, e.g. '/menus'.
 * @param {object} [query] Query parameters.
 * @return {Promise<object>} The parsed body.
 */
const get = (path, query = {}) => read(path, { query })

// THE LANGUAGE GOES ALONG ON EVERY CONTENT READ. `locale` is the visitor's
// choice from the language switch (src/site/lib/languageNav.js). The content
// API checks it against the portal's own `locales` and falls back to the
// first one, so an empty or unknown value is safe to send; an empty one is
// simply left off the address.

/**
 * @param {string} [portal] Explicit portal slug.
 * @param {string} [locale] The language the visitor chose.
 * @return {Promise<object>} The resolved portal's presentation record.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-language-switch-offers-the-portals-locales-and-the-choice-reaches-the-content
 */
export const fetchSite = (portal, locale) => get('/site', { portal, locale })

/**
 * @param {string} [portal] Explicit portal slug.
 * @param {string} [locale] The language the visitor chose.
 * @return {Promise<object>} The portal's accessibility statement (`{statement}`).
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-each-portal-publishes-a-statement-in-the-national-model-req-sas-002
 */
export function fetchAccessibilityStatement(portal, locale) {
	return read('/accessibility', {
		query: { portal, locale },
		options: { fresh: true },
	})
}

/**
 * @param {string} [portal] Explicit portal slug.
 * @param {string} [locale] The language the visitor chose.
 * @return {Promise<Array>} The portal's menus.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-language-switch-offers-the-portals-locales-and-the-choice-reaches-the-content
 */
export async function fetchMenus(portal, locale) {
	const body = await get('/menus', { portal, locale })
	return body.menus || []
}

/**
 * @param {string} [portal] Explicit portal slug.
 * @param {string} [locale] The language the visitor chose.
 * @return {Promise<Array>} The portal's published page summaries.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-language-switch-offers-the-portals-locales-and-the-choice-reaches-the-content
 */
export async function fetchPages(portal, locale) {
	const body = await get('/pages', { portal, locale })
	return body.pages || []
}

/**
 * @param {string} [portal] Explicit portal slug.
 * @param {string} [locale] The language the visitor chose.
 * @return {Promise<Array>} The portal's glossary terms.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-language-switch-offers-the-portals-locales-and-the-choice-reaches-the-content
 */
export async function fetchGlossary(portal, locale) {
	const body = await get('/glossary', { portal, locale })
	return body.terms || []
}

/**
 * @param {string} route  The in-site route.
 * @param {string} [portal] Explicit portal slug.
 * @param {{fresh?: boolean, locale?: string}} [options] `fresh` to go past the browser cache; `locale`, the language the visitor chose.
 * @return {Promise<object>} One published page by route.
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-site-must-show-what-an-editor-published-not-a-cached-copy-req-ssp-001
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-language-switch-offers-the-portals-locales-and-the-choice-reaches-the-content
 */
export function fetchPage(route, portal, options = {}) {
	return read('/page', {
		query: { route, portal, locale: options.locale },
		options,
	})
}

/**
 * The leaf apps' contributed surfaces for this portal (ADR-046).
 *
 * Reached over the SAME public contract as everything else here. The renderer
 * runs inside Nextcloud and could call `PortalContributionRegistry` directly;
 * it does not, because a surface only this renderer can show is a surface a
 * Docusaurus build cannot, and that is the end of "headless".
 *
 * Anonymous only, by construction — the endpoint is publicly cacheable, and a
 * subject-scoped aggregate served from a cacheable slot is how one visitor's
 * inbox reaches another. A signed-in visitor's own surfaces come from
 * `/api/contributions`, which is a different endpoint with a different cache
 * policy.
 *
 * @param {string} [portal] Explicit portal slug.
 * @return {Promise<Array>} The contributions, or [] when none apply.
 */
export async function fetchContributions(portal) {
	const body = await get('/contributions', { portal })
	return body.contributions || []
}
