#!/usr/bin/env node
// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A case card on Mijn zaken links to the case itself: the address is the
// case's own route on the page that lists it, the shell finds that page for
// the route, and the page opens the case the route names. So a reload or a
// shared link reopens the case and not the list.
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-on-mijn-zaken-opens-on-its-own-address
//
// Usage:
//   node --test tests/case-opens-on-its-route.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { listedCollectionOf, navEntryForRoute, recordIdOfRoute } from '../src/shared/portalNav.js'

globalThis.window = {
	location: { hash: '', pathname: '/', search: '' },
	history: { replaceState() {} },
	sessionStorage: { getItem: () => null, setItem() {}, removeItem() {} },
	localStorage: { getItem: () => null, setItem() {}, removeItem() {} },
}

const { loadSfc } = await import('./support/render-sfc.mjs')

/** Dossiq's case page: a list of the resident's cases with the chosen case beside it. */
const CASES = {
	key: 'dossiq:zaken',
	label: 'Mijn zaken',
	contribution: { app: 'dossiq' },
	page: {
		id: 'zaken',
		blocks: [
			{ type: 'richText', markdown: 'x' },
			{ type: 'citizenCase', collection: 'mijnZaken' },
			{ type: 'collection', collection: 'mijnTaken' },
		],
	},
}

test('the case card links to the case on the page that lists it', async () => {
	const area = await loadSfc('src/site/components/AccountArea.vue')
	const vm = { nav: [CASES] }
	const route = area.methods.caseRoute.call(vm, { app: 'dossiq', collection: 'mijnZaken', id: 'Z 1' })
	assert.equal(route, '/mijn/dossiq/zaken/Z%201')
	assert.equal(area.methods.caseRoute.call(vm, { app: 'pipelinq', collection: 'x', id: '1' }), '', 'no page shows it')
})

test('the shell finds the page for the case route and the record it names', () => {
	assert.equal(navEntryForRoute([CASES], '/mijn/dossiq/zaken/Z%201'), CASES)
	assert.equal(recordIdOfRoute('/mijn/dossiq/zaken/Z%201'), 'Z 1')
	assert.equal(listedCollectionOf(CASES.page), 'mijnZaken', 'the case block before another list')
	assert.equal(listedCollectionOf({ blocks: [{ type: 'collection', collection: 'a' }] }), 'a')
	assert.equal(listedCollectionOf({ blocks: [{ type: 'richText' }] }), '')
	assert.equal(navEntryForRoute([{ ...CASES, page: { id: 'zaken', blocks: [] } }], '/mijn/dossiq/zaken/1'), null, 'a page that lists nothing opens no record')
})

test('opened from its route, the page chooses that case in the list it shows', async () => {
	const page = await loadSfc('src/site/pages/collections/ContributionPage.vue')
	const vm = {
		target: null,
		routeRecordId: 'Z 1',
		recordPage: null,
		currentPage: CASES.page,
		currentContribution: { app: 'dossiq' },
		api: {},
		store: {},
		loadPage() {},
		loadRegisteredAddress() {},
		startFollowing() {},
	}
	page.mounted.call(vm)
	assert.deepEqual(vm.target, { app: 'dossiq', collection: 'mijnZaken', id: 'Z 1', row: null })

	const kept = { app: 'dossiq', collection: 'mijnTaken', id: 'Z 1', row: { id: 'Z 1', _mandate: { label: 'Henk' } } }
	globalThis.window.sessionStorage = { getItem: () => JSON.stringify(kept), setItem() {}, removeItem() {} }
	const clicked = { ...vm, target: null }
	page.mounted.call(clicked)
	assert.equal(clicked.target.collection, 'mijnTaken', 'a click from Mijn zaken keeps the case\'s own collection')
	assert.deepEqual(clicked.target.row, kept.row, 'and its row, so a case read under a mandate opens')
})
