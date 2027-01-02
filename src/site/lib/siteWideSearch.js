// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The site-wide search: one term, every kind the portal can show. The header's
// search box sends a resident here, and the block reads the portal's own public
// reads side by side (the content search for pages, news and products, the
// subject and publication reads for subjects and Woo publications), so a result
// is only ever what those reads already show an anonymous visitor. This file
// builds the requests and turns the answers into one list with a kind per row;
// the block draws it. Framework-free, so it is tested as a plain node script.
//
// @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site

import { contentRoute, subjectSlug, toResult } from './federatedSearch.js'

/** The kinds the site search lists, in the order the kind filter shows them. */
export const KINDS = Object.freeze([
	'page',
	'news',
	'subject',
	'product',
	'publication',
])

/** The words a kind is shown with when a placement names none. */
export const KIND_LABELS = Object.freeze({
	page: 'Pagina',
	news: 'Nieuws',
	subject: 'Onderwerp',
	product: 'Product',
	publication: 'Woo-publicatie',
})

/** Query keys that belong to the site address, not to a search. */
const ADDRESS_KEYS = Object.freeze(['portal', 'lang', 'route'])

/** How many rows one source is asked for. */
export const DEFAULT_LIMIT = 20

/**
 * The address of one source's read for a term.
 *
 * @param {{endpoint: string, term: string, portal?: string, limit?: number}} read The source's same-origin endpoint, the visitor's term, the portal shown and the row limit.
 * @return {string} The address, '' for a missing endpoint, an endpoint on another origin, or an empty term.
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
 */
export function sourceUrl(read) {
	const { endpoint, term, portal, limit } = { limit: DEFAULT_LIMIT, ...read }
	const base = trimmed(endpoint)
	const words = trimmed(term)
	if (!sameOrigin(base) || words === '') {
		return ''
	}

	const params = new URLSearchParams({ _search: words, _limit: String(limit) })
	if (trimmed(portal) !== '') {
		params.set('portal', trimmed(portal))
	}

	return `${base}${base.includes('?') ? '&' : '?'}${params.toString()}`
}

/**
 * Whether an endpoint is a path on this origin. A placement can set the block's
 * endpoints, and the block promises to read only the portal's own reads, so an
 * absolute or protocol-relative address is not read at all.
 *
 * @param {string} endpoint The trimmed endpoint.
 * @return {boolean}
 */
function sameOrigin(endpoint) {
	return (
		endpoint.startsWith('/')
		&& !endpoint.startsWith('//')
		&& !endpoint.includes('\\')
	)
}

/**
 * A value as a trimmed string, '' for none.
 *
 * @param {unknown} value The value.
 * @return {string}
 */
function trimmed(value) {
	return value === undefined || value === null ? '' : String(value).trim()
}

/**
 * The first value that is a non-empty string, else the fallback.
 *
 * @param {Array<unknown>} values Candidates, in order of preference.
 * @param {string} fallback What to answer without one.
 * @return {string}
 */
function firstText(values, fallback) {
	const found = values.find(
		(value) => typeof value === 'string' && value.trim() !== '',
	)
	return found === undefined ? fallback : found
}

/**
 * Whether a route lies under one of the given route prefixes.
 *
 * @param {string} route The route.
 * @param {string[]} prefixes The prefixes, each starting with '/'.
 * @return {boolean}
 */
function under(route, prefixes) {
	return (prefixes || []).some((prefix) => {
		const head = String(prefix || '').replace(/\/+$/, '')
		return head !== '' && (route === head || route.startsWith(`${head}/`))
	})
}

/**
 * One row of the content search as a site search result.
 *
 * A content page is a product when its route lies under one of the
 * placement's product routes; the content search itself only knows pages,
 * news and documents.
 *
 * @param {object} row One row of `/api/content/search`.
 * @param {{productRoutes?: string[]}} options The placement's product routes.
 * @return {object|null} The result, or null for a row without a route on the site.
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
 */
export function contentResult(row, options = {}) {
	const source = row || {}
	const href = contentRoute(source.route)
	if (href === '') {
		return null
	}

	const kind =
		source.kind === 'news' ? 'news' : pageKind(href, options.productRoutes)
	return {
		kind,
		key: `${kind}:${firstText([source.id], href)}`,
		title: firstText([source.title], 'Zonder titel'),
		text: textOf(source.summary),
		href,
	}
}

/**
 * The kind of a content page: a product under a product route, else a page.
 *
 * @param {string} href The page's route.
 * @param {string[]|undefined} productRoutes The placement's product routes.
 * @return {string}
 */
function pageKind(href, productRoutes) {
	return under(href, productRoutes) ? 'product' : 'page'
}

/**
 * One row of the subject read as a site search result.
 *
 * @param {object} row One subject.
 * @param {{subjectRoute?: string}} options The route of a subject's own page.
 * @return {object|null} The result, or null for a subject without a usable slug.
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
 */
export function subjectResult(row, { subjectRoute = '/onderwerp' } = {}) {
	const slug = subjectSlug(row)
	if (slug === '') {
		return null
	}

	const source = row || {}
	return {
		kind: 'subject',
		key: `subject:${slug}`,
		title: firstText([source.title, source.name], slug),
		text: textOf(firstText([source.summary, source.description], '')),
		href: `${trimRoute(subjectRoute)}/${slug}`,
	}
}

/**
 * One row of the publication read as a site search result.
 *
 * @param {object} row One publication.
 * @param {{detailRoute?: string}} options The route of a publication's own page.
 * @return {object|null} The result, or null for a row without an id.
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-a-woo-publication-in-the-site-search-opens-its-publication-page
 */
export function publicationResult(row, { detailRoute = '/publicatie' } = {}) {
	const view = toResult(row)
	const id = String(view.id || '')
	if (!/^[A-Za-z0-9][A-Za-z0-9_-]{0,127}$/.test(id)) {
		return null
	}

	return {
		kind: 'publication',
		key: `publication:${id}`,
		title: view.title,
		text: textOf(view.summary),
		href: `${trimRoute(detailRoute)}/${id}`,
	}
}

/**
 * A short text: a string cut at 200 characters, else ''.
 *
 * @param {unknown} value The row's summary.
 * @return {string}
 */
function textOf(value) {
	return typeof value === 'string' ? value.trim().slice(0, 200) : ''
}

/**
 * A route without its trailing slashes.
 *
 * @param {string} route The route.
 * @return {string}
 */
function trimRoute(route) {
	return String(route || '').replace(/\/+$/, '')
}

/**
 * The rows of an answer: its `results`, else the answer itself when it is a list.
 *
 * @param {unknown} body The decoded answer.
 * @return {object[]}
 */
export function rowsOf(body) {
	if (Array.isArray(body)) {
		return body
	}

	return Array.isArray((body || {}).results) ? body.results : []
}

/**
 * The three answers as one list: content first, then subjects, then
 * publications, each in the order its read answered. A failed read adds no
 * rows; the block says that part of the site could not be searched.
 *
 * @param {{content?: unknown, subjects?: unknown, publications?: unknown}} answers The decoded answers, undefined for a read that failed.
 * @param {{productRoutes?: string[], subjectRoute?: string, detailRoute?: string}} options The placement's routes.
 * @return {object[]} The results, without duplicates.
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
 */
export function mergeResults(answers, options = {}) {
	const of = answers || {}
	const rows = [
		...rowsOf(of.content).map((row) => contentResult(row, options)),
		...rowsOf(of.subjects).map((row) => subjectResult(row, options)),
		...rowsOf(of.publications).map((row) => publicationResult(row, options)),
	]
	const seen = new Set()

	return rows.filter((row) => {
		if (row === null || seen.has(row.key)) {
			return false
		}
		seen.add(row.key)
		return true
	})
}

/**
 * How many results each kind has, in the order of KINDS, kinds without
 * results left out.
 *
 * @param {object[]} results The merged results.
 * @return {{kind: string, count: number}[]}
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-results-can-be-narrowed-by-kind
 */
export function kindCounts(results) {
	const counts = new Map()
	for (const row of results || []) {
		counts.set(row.kind, (counts.get(row.kind) || 0) + 1)
	}

	return KINDS.filter((kind) => counts.has(kind)).map((kind) => ({
		kind,
		count: counts.get(kind),
	}))
}

/**
 * The results of one kind, or all of them for no kind or a kind with no results.
 *
 * @param {object[]} results The merged results.
 * @param {string} kind The kind picked, '' for all.
 * @return {object[]}
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-results-can-be-narrowed-by-kind
 */
export function filterByKind(results, kind) {
	const all = results || []
	if (!KINDS.includes(kind)) {
		return all
	}

	return all.filter((row) => row.kind === kind)
}

/**
 * The link from a publication page to the Woo search with the same term.
 *
 * @param {string} wooRoute The Woo search page's route.
 * @param {string} term The term the visitor searched for.
 * @return {string} The link, the bare route without a term.
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-a-woo-publication-in-the-site-search-opens-its-publication-page
 */
export function wooSearchLink(wooRoute, term) {
	const route = trimRoute(wooRoute) || '/'
	const words = String(term || '').trim()
	if (words === '') {
		return route
	}

	return `${route}?${new URLSearchParams({ _search: words }).toString()}`
}

/**
 * Where an old Woo search address with filters goes now: the Woo search page
 * with the same query, or '' when the address is not the old one or carries
 * nothing but a term (a term alone on the old route is a site search now).
 *
 * @param {{route: string, search: string, from: string, to: string}} move The route asked for, the address's query string (with or without '?'), and the old and the new Woo search route.
 * @return {string} The address to go to, or ''.
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-woo-search-is-its-own-page
 */
export function movedWooSearch({ route, search, from, to }) {
	if (trimRoute(route) !== trimRoute(from) || trimRoute(to) === '') {
		return ''
	}

	const params = searchParams(search)
	return hasFilter(params) ? `${trimRoute(to)}?${params.toString()}` : ''
}

/**
 * The query of an address without the address's own keys: the portal, the
 * language and the long address's route say where the page is, not what to
 * search, and the host puts them back on the next address.
 *
 * @param {string} search The query string, with or without '?'.
 * @return {URLSearchParams}
 */
function searchParams(search) {
	const params = new URLSearchParams(trimmed(search).replace(/^\?/, ''))
	for (const key of ADDRESS_KEYS) {
		params.delete(key)
	}

	return params
}

/**
 * Whether a query names anything besides the term.
 *
 * @param {URLSearchParams} params The query.
 * @return {boolean}
 */
function hasFilter(params) {
	return [...params.keys()].some((key) => key !== '_search' && key !== 'q')
}
