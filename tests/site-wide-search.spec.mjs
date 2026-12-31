// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The site-wide search's request building, merging and kind filter.
//
// @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	contentResult,
	filterByKind,
	kindCounts,
	mergeResults,
	movedWooSearch,
	publicationResult,
	sourceUrl,
	subjectResult,
	wooSearchLink,
} from '../src/site/lib/siteWideSearch.js'

const answers = {
	content: {
		results: [
			{ id: 'p1', kind: 'page', title: 'Afvalkalender', summary: 'Wanneer wordt uw afval opgehaald?', route: '/afval/kalender' },
			{ id: 'n1', kind: 'news', title: 'Nieuwe afvalpas', summary: 'Vanaf maart.', route: '/nieuws/afvalpas' },
			{ id: 'p2', kind: 'page', title: 'Grofvuil laten ophalen', summary: 'Maak een afspraak.', route: '/afval/grofvuil' },
			{ id: 'x', kind: 'page', title: 'Elders', route: 'https://evil.example/afval' },
		],
	},
	subjects: { results: [{ slug: 'afval', title: 'Afval', summary: 'Alles over afval.' }, { slug: '../x', title: 'Fout' }] },
	publications: { results: [{ '@self': { id: 'pub-7' }, name: 'Besluit afvalstoffenheffing', summary: 'Het tarief voor 2027.' }] },
}
const options = { productRoutes: ['/afval/grofvuil'], subjectRoute: '/onderwerp', detailRoute: '/publicatie' }

test('Scenario: The header search searches the whole site', () => {
	const results = mergeResults(answers, options)

	assert.deepEqual(results.map((row) => [row.kind, row.title, row.href]), [
		['page', 'Afvalkalender', '/afval/kalender'],
		['news', 'Nieuwe afvalpas', '/nieuws/afvalpas'],
		['product', 'Grofvuil laten ophalen', '/afval/grofvuil'],
		['subject', 'Afval', '/onderwerp/afval'],
		['publication', 'Besluit afvalstoffenheffing', '/publicatie/pub-7'],
	])
	assert.equal(results[0].text, 'Wanneer wordt uw afval opgehaald?')
})

test('a read that failed adds no rows and the others stay', () => {
	const results = mergeResults({ content: answers.content, subjects: undefined, publications: { message: 'unavailable' } }, options)

	assert.deepEqual(results.map((row) => row.kind), ['page', 'news', 'product'])
})

test('a row is listed once, even when a read answers it twice', () => {
	const twice = { content: { results: [answers.content.results[0], answers.content.results[0]] } }

	assert.equal(mergeResults(twice, options).length, 1)
})

test('Scenario: Only what the visitor may read: a row is never linked off the site', () => {
	assert.equal(contentResult({ id: 'x', route: 'https://evil.example/' }), null)
	assert.equal(contentResult({ id: 'x', route: '//evil.example/' }), null)
	assert.equal(subjectResult({ slug: '../etc' }), null)
	assert.equal(publicationResult({ '@self': { id: 'a/b' } }), null)
})

test('each source is read with the term, the limit and the portal', () => {
	assert.equal(sourceUrl({ endpoint: '/api/content/search', term: ' afval ', portal: 'zuiddrecht', limit: 5 }), '/api/content/search?_search=afval&_limit=5&portal=zuiddrecht')
	assert.equal(sourceUrl({ endpoint: '/portal/api/site/subjects?featured=0', term: 'afval' }), '/portal/api/site/subjects?featured=0&_search=afval&_limit=20')
	assert.equal(sourceUrl({ endpoint: '/api/content/search', term: '  ' }), '')
	assert.equal(sourceUrl({ endpoint: '', term: 'afval' }), '')
})

test('Scenario: Only what the visitor may read: an endpoint on another origin is not read', () => {
	assert.equal(sourceUrl({ endpoint: 'https://evil.example/search', term: 'afval' }), '')
	assert.equal(sourceUrl({ endpoint: '//evil.example/search', term: 'afval' }), '')
	assert.equal(sourceUrl({ endpoint: '/\\evil.example/search', term: 'afval' }), '')
	assert.equal(sourceUrl({ endpoint: 'relative/search', term: 'afval' }), '')
})

test('Scenario: Results can be narrowed by kind, with the count per kind kept', () => {
	const results = mergeResults(answers, options)

	assert.deepEqual(kindCounts(results), [
		{ kind: 'page', count: 1 },
		{ kind: 'news', count: 1 },
		{ kind: 'subject', count: 1 },
		{ kind: 'product', count: 1 },
		{ kind: 'publication', count: 1 },
	])
	assert.deepEqual(filterByKind(results, 'news').map((row) => row.title), ['Nieuwe afvalpas'])
	assert.equal(filterByKind(results, '').length, 5)
	assert.equal(filterByKind(results, 'unknown').length, 5)
	assert.deepEqual(kindCounts(filterByKind(results, 'news')), [{ kind: 'news', count: 1 }])
})

test('Scenario: No results says so: nothing merged is an empty list with no kinds', () => {
	assert.deepEqual(mergeResults({}, options), [])
	assert.deepEqual(kindCounts([]), [])
})

test('Scenario: A Woo publication in the site search links to the Woo search with the same term', () => {
	assert.equal(wooSearchLink('/woo-publicaties', 'afval'), '/woo-publicaties?_search=afval')
	assert.equal(wooSearchLink('/woo-publicaties/', ''), '/woo-publicaties')
})

test('Scenario: The Woo search is its own page: an old Woo search address with filters moves there', () => {
	const move = { from: '/zoeken', to: '/woo-publicaties' }

	assert.equal(movedWooSearch({ route: '/zoeken', search: '?_search=fietspad&category=besluit', ...move }), '/woo-publicaties?_search=fietspad&category=besluit')
	assert.equal(movedWooSearch({ route: '/zoeken', search: '?_search=afval', ...move }), '')
	assert.equal(movedWooSearch({ route: '/zoeken', search: '', ...move }), '')
	assert.equal(movedWooSearch({ route: '/nieuws', search: '?category=besluit', ...move }), '')
	// The address's own keys are not filters: a site search on the long
	// address, or with a portal or language on it, stays a site search.
	assert.equal(movedWooSearch({ route: '/zoeken', search: '?portal=zuiddrecht&route=%2Fzoeken&_search=afval', ...move }), '')
	assert.equal(movedWooSearch({ route: '/zoeken', search: '?lang=en&_search=afval', ...move }), '')
	assert.equal(movedWooSearch({ route: '/zoeken', search: '?portal=zuiddrecht&route=%2Fzoeken&category=besluit', ...move }), '/woo-publicaties?category=besluit')
})
