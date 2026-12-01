// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The portal's own search page when the portal authored none
// (portal-public-search task 5). The header's search box sends every term to
// the portal's search route; a portal that placed a search block on a page
// there keeps that page, and a portal without one gets the generated search
// over its own published pages (`/api/content/search`) instead of "not
// found". The page is the shared search block, so it looks like every other
// search on the site; this file only says which endpoint it reads and which
// of the block's options apply to it. Framework-free, so it is tested as a
// plain node script.
//
// @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content

/** The facet field the content search reports a row's kind under. */
export const CONTENT_KIND_FIELD = 'kind'

/**
 * The content search endpoint of one portal.
 *
 * The portal rides on the address as on every content read, so a site that
 * is not on a portal's own host still searches the portal it shows.
 *
 * @param {string} apiBase The content API base, no trailing slash.
 * @param {string} portalSlug The portal shown, or '' when the host names it.
 * @return {string} The endpoint.
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
 */
export function contentSearchEndpoint(apiBase, portalSlug) {
	const base = `${String(apiBase || '').replace(/\/+$/, '')}/search`
	const slug = String(portalSlug || '').trim()
	if (slug === '') {
		return base
	}

	return `${base}?${new URLSearchParams({ portal: slug }).toString()}`
}

/**
 * Whether a route is the portal's search route.
 *
 * @param {string} route The in-portal route.
 * @param {string} searchRoute The route the header's search box sends to.
 * @return {boolean}
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
 */
export function isSearchRoute(route, searchRoute) {
	const trim = (value) => String(value || '').replace(/\/+$/, '')
	const target = trim(searchRoute)

	return target !== '' && trim(route) === target
}

/**
 * Whether the generated search shows: on the search route, once the read is
 * done, and only when the portal has no page there (the page read answered
 * 404). Any other failure stays the site's error, so a broken deployment
 * never reads as a search page.
 *
 * @param {string} route The in-portal route.
 * @param {{searchRoute: string, loading: boolean, error: (object|null)}} state The read's state.
 * @return {boolean}
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
 */
export function showsGeneratedSearch(route, { searchRoute, loading, error }) {
	return (
		isSearchRoute(route, searchRoute)
		&& loading !== true
		&& Boolean(error)
		&& error.status === 404
	)
}

/**
 * The shared search block's options for the generated search.
 *
 * The content search facets on `kind` (no `resultType`), answers in one
 * order (no order choice) and holds no period; the text inside attached
 * files is always searched there.
 *
 * @param {string} endpoint The content search endpoint.
 * @param {(key: string) => string} t The site's translator.
 * @return {object} The block's props.
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
 */
export function generatedSearchProps(endpoint, t) {
	const say = typeof t === 'function' ? t : (key) => key

	return {
		endpoint,
		facetFields: [CONTENT_KIND_FIELD, 'audience', 'year'],
		facetLabels: {
			[CONTENT_KIND_FIELD]: say('Kind'),
			audience: say('Audience'),
			year: say('Year'),
		},
		facetNames: {
			[CONTENT_KIND_FIELD]: {
				page: say('Page'),
				news: say('News'),
				document: say('Document'),
			},
		},
		hideKind: true,
		hidePeriod: true,
		hideSort: true,
		searchInsideDocuments: true,
		inputLabel: say('Search this site'),
		submitLabel: say('Search'),
		matchedFileLabel: say('Found in'),
		errorLabel: say(
			'Search is not available right now. Please try again later.',
		),
		emptyTitle: say('Nothing found'),
	}
}
