// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// site-search-page.spec.mjs: the portal's own search page in the site
// renderer (portal-public-search task 5). The header's search box sends to
// the search route; a portal without a page there gets the shared search
// block over `/api/content/search`, and that block reads the content
// search's answer: its rail list, its routed rows and the attached file a
// row was found in.
//
// Usage: node --test tests/site-search-page.spec.mjs
//
// @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
// @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
// @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-reach-text-extracted-from-attached-files

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	buildRequestUrl,
	contentRoute,
	toBuckets,
	toResult,
} from '../src/site/lib/federatedSearch.js'
import {
	contentSearchEndpoint,
	generatedSearchProps,
	isSearchRoute,
	showsGeneratedSearch,
} from '../src/site/lib/siteSearch.js'

/** The content search answer for one page found through its attachment. */
const ANSWER = {
	results: [
		{
			id: 'p-9',
			kind: 'page',
			title: 'Afvalkalender',
			summary: 'De ophaaldagen',
			route: '/afval/kalender',
			matchedFile: 'afvalkalender-2027.pdf',
		},
	],
	total: 1,
	page: 1,
	pages: 1,
	limit: 10,
	facets: [
		{
			field: 'kind',
			title: 'kind',
			buckets: [{ value: 'page', label: 'page', count: 1 }],
		},
	],
}

test('the endpoint is the content search of the portal shown', () => {
	assert.equal(
		contentSearchEndpoint('/index.php/apps/portaliq/api/content', 'open-tilburg'),
		'/index.php/apps/portaliq/api/content/search?portal=open-tilburg',
	)
	assert.equal(contentSearchEndpoint('/api/content/', ''), '/api/content/search')
	assert.equal(
		contentSearchEndpoint('/api/content', 'a b&c'),
		'/api/content/search?portal=a+b%26c',
		'the slug is encoded, never spliced',
	)
})

test('the request keeps the portal and sends the kind as a plain parameter', () => {
	const url = new URL(
		buildRequestUrl({
			endpoint: contentSearchEndpoint('/api/content', 'open-tilburg'),
			origin: 'https://portaal.example',
			pageSize: 10,
			page: 2,
			query: 'afval',
			facetFields: ['kind'],
			facets: { kind: ['page'] },
			searchInsideDocuments: true,
		}),
	)
	assert.equal(url.pathname, '/api/content/search')
	assert.equal(url.searchParams.get('portal'), 'open-tilburg')
	assert.equal(url.searchParams.get('_search'), 'afval')
	assert.equal(url.searchParams.get('_page'), '2')
	assert.equal(url.searchParams.get('_limit'), '10')
	assert.deepEqual(url.searchParams.getAll('kind'), ['page'])
})

test('the rail list of the content search is read as buckets', () => {
	assert.deepEqual(toBuckets(ANSWER.facets, 'kind'), [
		{ value: 'page', label: 'page', count: 1 },
	])
	assert.deepEqual(toBuckets(ANSWER.facets, 'audience'), [])
	assert.deepEqual(toBuckets([null, { field: 'kind' }], 'kind'), [])
	// The two older dialects still read as before.
	assert.deepEqual(
		toBuckets({ kind: { buckets: [{ key: 'page', results: 2 }] } }, 'kind'),
		[{ value: 'page', label: 'page', count: 2 }],
	)
})

test('a content row is a page with its route and the file it was found in', () => {
	const result = toResult(ANSWER.results[0])
	assert.equal(result.title, 'Afvalkalender')
	assert.equal(result.summary, 'De ophaaldagen')
	assert.equal(result.route, '/afval/kalender')
	assert.equal(result.matchedFile, 'afvalkalender-2027.pdf')
	assert.equal(result.id, 'p-9')
})

test('a school news row carries its date and its audience in words', () => {
	const result = toResult({
		id: 'n1',
		kind: 'news',
		title: 'Zo werkt de ouderavond dit jaar',
		summary: 'Op 12 november',
		route: '/nieuws/n1',
		date: '2026-10-02T08:00:00+00:00',
		audience: 'Hele school',
	})
	assert.equal(result.route, '/nieuws/n1')
	assert.equal(result.date, '2 oktober 2026')
	assert.equal(result.type, 'Hele school', 'the audience shows in the type chip')

	const page = toResult(ANSWER.results[0])
	assert.equal(page.type, '', 'a page without an audience keeps no type')
})

test('a publication row carries no route and no matched file', () => {
	const result = toResult({ '@self': { id: 'pub-1', name: 'Besluit' }, name: 'Besluit' })
	assert.equal(Object.hasOwn(result, 'route'), false)
	assert.equal(Object.hasOwn(result, 'matchedFile'), false)
	assert.equal(result.title, 'Besluit', 'a publication keeps its own name')
})

test('only a path on this portal is a route', () => {
	assert.equal(contentRoute('/afval'), '/afval')
	assert.equal(contentRoute('  /afval '), '/afval')
	assert.equal(contentRoute('https://elders.example/x'), '')
	assert.equal(contentRoute('//elders.example/x'), '')
	assert.equal(contentRoute('/\\elders.example'), '')
	assert.equal(contentRoute('afval'), '')
	assert.equal(contentRoute(undefined), '')
	assert.equal(contentRoute({ route: '/x' }), '')
})

test('the search route is the header search route, trailing slash or not', () => {
	assert.equal(isSearchRoute('/zoeken', '/zoeken'), true)
	assert.equal(isSearchRoute('/zoeken/', '/zoeken'), true)
	assert.equal(isSearchRoute('/zoeken-oud', '/zoeken'), false)
	assert.equal(isSearchRoute('/', ''), false)
})

test('the generated search shows only where the portal authored no search page', () => {
	const notFound = { status: 404 }
	const at = (route, state) =>
		showsGeneratedSearch(route, { searchRoute: '/zoeken', ...state })

	assert.equal(at('/zoeken', { loading: false, error: notFound }), true)
	assert.equal(at('/zoeken', { loading: false, error: null }), false, 'an authored page stays')
	assert.equal(at('/zoeken', { loading: true, error: notFound }), false)
	assert.equal(
		at('/zoeken', { loading: false, error: { status: 500 } }),
		false,
		'a broken deployment is the site error, never a search page',
	)
	assert.equal(at('/afval', { loading: false, error: notFound }), false)
})

test('the generated search reads the content search in its one order', () => {
	const props = generatedSearchProps('/api/content/search', (key) => `«${key}»`)
	assert.equal(props.endpoint, '/api/content/search')
	assert.deepEqual(props.facetFields, ['kind', 'audience', 'year'])
	assert.equal(props.hideKind, true)
	assert.equal(props.hidePeriod, true)
	assert.equal(props.hideSort, true)
	assert.equal(props.searchInsideDocuments, true)
	assert.equal(props.facetLabels.kind, '«Kind»')
	assert.equal(props.facetNames.kind.page, '«Page»')
	assert.equal(props.facetNames.kind.news, '«News»')
	assert.equal(props.facetNames.kind.document, '«Document»')
	assert.equal(props.facetLabels.audience, '«Audience»')
	assert.equal(props.facetLabels.year, '«Year»')
	assert.equal(props.matchedFileLabel, '«Found in»')
	assert.notEqual(props.errorLabel, props.emptyTitle, 'unavailable and nothing found read differently')
})

test('every string of the generated search is in both dictionaries', () => {
	const en = JSON.parse(readFileSync('src/shared/i18n/en.json', 'utf8'))
	const nl = JSON.parse(readFileSync('src/shared/i18n/nl.json', 'utf8'))
	const used = []
	generatedSearchProps('/x', (key) => {
		used.push(key)
		return key
	})
	for (const key of [...used, 'Search']) {
		assert.ok(Object.hasOwn(en, key), `en has "${key}"`)
		assert.ok(Object.hasOwn(nl, key), `nl has "${key}"`)
	}
})
