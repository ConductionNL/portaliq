#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// life-domain-themes.spec.mjs: a theme page gathers what contributions tagged
// with it, shows the products a resident holds with their validity, offers the
// actions whose rule holds, and writes an update through the contribution
// (life-domain-theme-pages REQ-LDT-001 to REQ-LDT-004).
//
// Usage:
//   node --test tests/life-domain-themes.spec.mjs
//
// @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/specs/life-domain-themes/spec.md

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	buildNav,
	isThemeProductsRoute,
	navEntryForRoute,
	shellSections,
	themeProductsRoute,
} from '../src/shared/portalNav.js'
import { accountRedirect } from '../src/site/lib/accountArea.js'
import { loadPerRecordRows, residentMenuGroups } from '../src/site/lib/residentMenu.js'
import { dayInYear } from '../src/site/pages/e/format.js'
import {
	actionRoute,
	countLine,
	gather,
	offeredActions,
	offerTarget,
	plateWithDashes,
	productState,
	productView,
	recordRoute,
	rowActions,
	runningCases,
	shownValue,
	sortedProducts,
	startsFirst,
	taskFields,
	taskView,
	themeCaseCollections,
	themeCaseCounts,
	themeCasesHeading,
	themeCaseSteps,
	themeCaseViews,
	themePortalTasks,
	themesToList,
	themeYourTurn,
	whenHolds,
} from '../src/site/pages/e/themes.js'
import { sitePageLoader } from '../src/site/pages/registry.js'
import { mountSfc } from './support/mount-sfc.mjs'
import { loadSfc, renderSfc } from './support/render-sfc.mjs'

// As @nextcloud/l10n: a placeholder without a value stays as it is.
const t = (key, vars = {}) => key.replace(/\{(\w+)\}/g, (whole, name) => (name in vars ? String(vars[name]) : whole))
const TODAY = '2026-10-08'
const PERMITS = {
	id: 'permits', register: 'dossiq', schema: 'permit', kind: 'products', theme: 'parkeren',
	titleField: 'name', validFromField: 'start', validUntilField: 'end', metaFields: ['plate', 'street'],
	countLabel: { singular: 'vergunning', plural: 'vergunningen' },
	fieldConfigs: { plate: { label: 'Kenteken' } },
}
const CONTRIBUTIONS = [
	{
		app: 'dossiq',
		collections: [
			PERMITS,
			{ id: 'parkingTasks', register: 'dossiq', schema: 'task', kind: 'tasks', theme: 'parkeren', dueField: 'due' },
			{ id: 'taxes', register: 'dossiq', schema: 'tax', theme: 'belasting' },
			{ id: 'plain', register: 'dossiq', schema: 'plain' },
		],
		actions: [
			{ id: 'plate', type: 'update', register: 'dossiq', schema: 'permit', theme: 'parkeren', fields: ['plate'], label: 'Kenteken wijzigen' },
			{ id: 'visitor', type: 'create', register: 'dossiq', schema: 'permit', theme: 'parkeren', label: 'Bezoekersuren kopen', when: { field: 'type', op: 'eq', value: 'bezoekers' } },
			{ id: 'unrelated', type: 'create', register: 'dossiq', schema: 'x' },
		],
	},
	{ app: 'wegiq', collections: [], actions: [{ id: 'report', type: 'create', register: 'wegiq', schema: 'r', theme: 'parkeren', label: 'Melding doen' }] },
]
const ROWS = [
	{ id: 'p1', name: 'Bewonersvergunning binnenstad', plate: 'GZ-482-K', street: 'Lindelaan 12', start: '2026-01-01', end: '2026-12-31', type: 'bewoners' },
	{ id: 'p2', name: 'Oude vergunning', plate: 'GZ-001-A', start: '2025-01-01', end: '2026-09-30', type: 'bewoners' },
	{ id: 'p3', name: 'Volgende vergunning', plate: 'GZ-777-B', start: '2026-11-01', end: '2027-10-31', type: 'bewoners' },
]

test('a theme gathers the collections and actions of every contribution tagged with it', () => {
	const parkeren = gather('parkeren', CONTRIBUTIONS)
	assert.deepEqual(parkeren.products.map((p) => [p.app, p.collection.id]), [['dossiq', 'permits']])
	assert.deepEqual(parkeren.tasks.map((p) => p.collection.id), ['parkingTasks'])
	assert.deepEqual(parkeren.actions.map((a) => [a.app, a.action.id]), [['dossiq', 'plate'], ['dossiq', 'visitor'], ['wegiq', 'report']], 'two apps on one page')
	assert.deepEqual(parkeren.cases, [], 'no cases collection is tagged')
	assert.deepEqual(gather('inkomen', CONTRIBUTIONS), { tasks: [], products: [], cases: [], actions: [] })
	assert.deepEqual(gather('parkeren', null), { tasks: [], products: [], cases: [], actions: [] })
})

test('a product is valid, expired or not yet in effect by its dates', () => {
	assert.equal(productState(ROWS[0], PERMITS, TODAY), 'valid')
	assert.equal(productState(ROWS[1], PERMITS, TODAY), 'expired')
	assert.equal(productState(ROWS[2], PERMITS, TODAY), 'upcoming')
	assert.equal(productState({ name: 'x' }, PERMITS, TODAY), 'valid', 'no dates: valid')
	assert.equal(productState({ end: '2026-10-08' }, PERMITS, TODAY), 'valid', 'valid on its last day')
	assert.equal(productState({ end: '2026-10-08' }, { validUntilField: 'end' }, TODAY), 'valid')
	assert.equal(productState({ end: '2026-10-07' }, { validUntilField: 'end' }, '2026-10-08'), 'expired')
})

test('a product row reads as the board draws it', () => {
	const view = productView(ROWS[0], { collection: PERMITS, today: TODAY, format: (d) => `<${d}>`, t })
	assert.deepEqual(view, {
		id: 'p1',
		title: 'Bewonersvergunning binnenstad',
		state: 'valid',
		tag: 'Valid',
		meta: 'Kenteken GZ-482-K · Lindelaan 12 · in effect since <2026-01-01>',
		validUntil: 'Valid until <2026-12-31>',
		validUntilDay: '<2026-12-31>',
	})
	const expired = productView(ROWS[1], { collection: PERMITS, today: TODAY, format: (d) => d, t })
	assert.equal(expired.tag, 'Expired')
	const upcoming = productView(ROWS[2], { collection: PERMITS, today: TODAY, format: (d) => d, t })
	assert.equal(upcoming.tag, 'Starts on 2026-11-01')
	assert.equal(upcoming.meta.includes('in effect since'), false, 'not in effect yet')
	assert.equal(productView({ name: 'x' }, { collection: PERMITS, today: TODAY, format: (d) => d, t }).validUntil, '', 'no last day: left out')
})

test('the valid products come first, expired ones last, and the count line uses the collection\'s words', () => {
	assert.deepEqual(sortedProducts([ROWS[1], ROWS[2], ROWS[0]], PERMITS, TODAY).map((r) => r.id), ['p1', 'p3', 'p2'])
	assert.equal(countLine(1, PERMITS, t), '1 vergunning')
	assert.equal(countLine(2, PERMITS, t), '2 vergunningen')
	assert.equal(countLine(2, {}, t), '2 in total')
	assert.deepEqual(sortedProducts(null, PERMITS, TODAY), [])
})

test('what you can arrange follows rules on the products you hold', () => {
	const gathered = gather('parkeren', CONTRIBUTIONS)
	const held = [{ app: 'dossiq', collection: PERMITS, rows: [ROWS[0]] }]
	const offered = offeredActions(gathered.actions, held).map((a) => a.action.id)
	assert.deepEqual(offered, ['plate', 'report'], 'visitor hours need a visitor permit')
	const withVisitor = [{ app: 'dossiq', collection: PERMITS, rows: [ROWS[0], { id: 'v', type: 'bezoekers' }] }]
	assert.deepEqual(offeredActions(gathered.actions, withVisitor).map((a) => a.action.id), ['plate', 'visitor', 'report'])
	assert.deepEqual(offeredActions(gathered.actions, []).map((a) => a.action.id), ['plate', 'report'], 'a condition with no product does not hold')
	assert.equal(whenHolds(undefined, {}), true)
	assert.equal(whenHolds({ field: 'type', op: 'neq', value: 'a' }, { type: 'b' }), true)
	assert.equal(whenHolds({ field: 'type', op: 'in', value: ['a', 'b'] }, { type: 'b' }), true)
	assert.equal(whenHolds({ field: 'type', op: 'in', value: ['a'] }, { type: 'b' }), false)
	assert.equal(whenHolds({ field: 'type', op: 'like', value: 'a' }, { type: 'a' }), false, 'an operator nobody knows does not hold')
})

test('a product row offers the update actions of its own collection whose condition holds', () => {
	const gathered = gather('parkeren', CONTRIBUTIONS)
	const product = { app: 'dossiq', collection: PERMITS }
	assert.deepEqual(rowActions(ROWS[0], product, gathered.actions).map((a) => a.id), ['plate'])
	assert.deepEqual(rowActions(ROWS[0], { app: 'wegiq', collection: PERMITS }, gathered.actions), [], 'another app\'s actions are not offered')
})

// dossiq's own shape (CitizenManifest): the plate change is an endpoint row
// action the permit collection names in `rowActions`, not a `type: update`,
// and the collection lists its first day among its meta fields.
const ENDPOINT_PERMITS = {
	...PERMITS,
	metaFields: ['plate', 'street', 'start'],
	rowActions: ['changePermitPlate'],
}
const ENDPOINT_PLATE = {
	id: 'changePermitPlate', label: 'Kenteken wijzigen', summary: 'Rijdt u in een andere auto?',
	endpoint: '/index.php/apps/dossiq/api/portal/vergunning/kenteken', method: 'POST', rowField: 'permitId',
	theme: 'parkeren', when: { field: 'type', op: 'eq', value: 'bewoners' },
}

test('a product collection\'s own endpoint row action is offered on its rows and under what you can arrange', () => {
	const product = { app: 'dossiq', collection: ENDPOINT_PERMITS, rows: [ROWS[0]] }
	const actions = [{ app: 'dossiq', action: ENDPOINT_PLATE }]
	assert.deepEqual(rowActions(ROWS[0], product, actions).map((a) => a.id), ['changePermitPlate'])
	assert.deepEqual(rowActions({ ...ROWS[0], type: 'bezoekers' }, product, actions), [], 'its condition still holds per row')
	assert.deepEqual(rowActions(ROWS[0], { app: 'wegiq', collection: ENDPOINT_PERMITS }, actions), [], 'only the collection\'s own app')
	assert.deepEqual(offeredActions(actions, [product]).map((a) => a.action.id), ['changePermitPlate'])
	assert.deepEqual(offeredActions(actions, [{ ...product, rows: [{ ...ROWS[0], type: 'bezoekers' }] }]), [], 'no held product meets its condition')
})

test('the meta line leaves the first and last day to the page, which writes them in words', () => {
	const view = productView(ROWS[0], { collection: ENDPOINT_PERMITS, today: TODAY, format: (d) => `<${d}>`, t })
	assert.equal(view.meta, 'Kenteken GZ-482-K · Lindelaan 12 · in effect since <2026-01-01>')
})

test('the menu lists a theme only when the server announced it, in a group of its own', () => {
	const themes = [{ slug: 'parkeren', title: 'Parkeren', intro: 'Uw vergunningen.', productsLabel: 'parkeervergunningen' }]
	const session = { subjectRef: 'a' }
	const off = shellSections({ session, contributions: { contributions: [] }, threads: [], news: [] })
	assert.deepEqual(off.themes, [])
	assert.equal(buildNav([], t, off).some((e) => e.theme), false, 'an empty theme stays out of the menu')

	const on = shellSections({ session, contributions: { contributions: [], themes }, threads: [], news: [] })
	const nav = buildNav([], t, on)
	const entry = nav.find((e) => e.theme)
	assert.equal(entry.label, 'Parkeren')
	assert.equal(entry.special, 'thema/parkeren', 'the page lives at /mijn/thema/parkeren')

	const groups = residentMenuGroups(nav, { t, unread: 0, hrefFor: (route) => route })
	const group = groups.find((g) => g.key === 'themes')
	assert.equal(group.title, 'Themes')
	assert.deepEqual(group.items.map((i) => [i.name, i.link]), [['Parkeren', '/mijn/thema/parkeren']])
	assert.equal(residentMenuGroups(buildNav([], t, off), { t, unread: 0, hrefFor: (r) => r }).some((g) => g.key === 'themes'), false)
	assert.deepEqual(themesToList(themes), [{ slug: 'parkeren', title: 'Parkeren' }])
	assert.deepEqual(themesToList(null), [])
	assert.equal(typeof sitePageLoader(entry), 'function', 'the theme entry opens the theme page')
})

test('the page lists its blocks and says so when a theme has nothing for the resident', async () => {
	const page = await loadSfc('src/site/pages/e/ThemePage.vue')
	const calls = []
	const api = {
		fetchCollection: async (collection) => {
			calls.push(collection.id)
			return collection.id === 'permits' ? ROWS : []
		},
	}
	const theme = { slug: 'parkeren', title: 'Parkeren', intro: 'Uw vergunningen.', productsLabel: 'parkeervergunningen' }
	const vm = {
		entry: { theme },
		contributions: { contributions: CONTRIBUTIONS },
		api,
		today: TODAY,
		rows: {},
		loading: true,
	}
	vm.theme = page.computed.theme.call(vm)
	vm.gathered = page.computed.gathered.call(vm)
	vm.keyOf = page.methods.keyOf
	await page.methods.load.call(vm)
	assert.deepEqual(calls.sort(), ['parkingTasks', 'permits'])
	assert.equal(vm.loading, false)
	vm.products = page.computed.products.call(vm)
	assert.equal(vm.products.length, 1)
	vm.locale = 'nl'
	vm.dateOf = page.methods.dateOf
	vm.tasks = page.computed.tasks.call(vm)
	assert.deepEqual(vm.tasks, [], 'tasks with no rows list nothing')
	vm.offered = page.computed.offered.call(vm)
	assert.deepEqual(vm.offered.map((a) => a.action.id), ['plate', 'report'])
	vm.cases = page.computed.cases.call(vm)
	assert.deepEqual(vm.cases, [], 'no cases collection is tagged')
	assert.equal(page.computed.isEmpty.call({ tasks: [], cases: [], offered: [], products: [] }), true)
	assert.equal(page.computed.isEmpty.call(vm), false)

	vm.t = t
	vm.day = TODAY
	vm.allProducts = false
	const shown = page.methods.shownProducts.call(vm, vm.products[0])
	assert.deepEqual(shown.map((s) => s.view.id), ['p1', 'p3', 'p2'])
	assert.deepEqual(shown[0].actions.map((a) => a.id), ['plate'])
	assert.deepEqual(shown.map((s) => s.route), ['', '', ''], 'no page reads one permit, so the titles stay text')
	// dossiq's mijnVergunning: a record page on the permits makes each title a link (board ThemeOverview).
	const withPage = { ...vm, contributions: { contributions: [{ ...CONTRIBUTIONS[0], pages: [{ id: 'mijnVergunning', record: { collection: 'permits' }, blocks: [] }] }, CONTRIBUTIONS[1]] } }
	assert.deepEqual(
		page.methods.shownProducts.call(withPage, vm.products[0]).map((s) => s.route),
		['/mijn/dossiq/mijnVergunning/p1', '/mijn/dossiq/mijnVergunning/p3', '/mijn/dossiq/mijnVergunning/p2'],
	)
	vm.allProducts = true
	assert.deepEqual(
		page.methods.shownProducts.call(vm, vm.products[0]).map((s) => s.view.id),
		['p1', 'p3', 'p2'],
		'the full list holds every product, the expired one last',
	)
	assert.equal(page.methods.hasMore.call(vm, vm.products[0]), true, 'an expired product makes the full list worth a link')
	assert.equal(page.methods.countLine.call(vm, vm.products[0]), '3 vergunningen')

	const html = await renderSfc('src/site/pages/e/ThemePage.vue', { entry: { theme }, contributions: { contributions: [] }, api, t })
	assert.match(html, /Uw vergunningen\./)
})

test('an update writes through the contribution and the products are read again', async () => {
	const form = await loadSfc('src/site/pages/e/ProductUpdateForm.vue')
	const sent = []
	const emitted = []
	const action = CONTRIBUTIONS[0].actions[0]
	const vm = {
		action,
		row: ROWS[0],
		fields: ['plate'],
		values: { plate: 'GZ-519-T' },
		problem: '',
		busy: false,
		api: { updateObject: async (...args) => { sent.push(args); return { ok: true, object: { ...ROWS[0], plate: 'GZ-519-T' } } } },
		$emit: (...a) => emitted.push(a),
	}
	await form.methods.save.call(vm)
	assert.deepEqual(sent, [[action, 'p1', { plate: 'GZ-519-T' }]])
	assert.equal(emitted[0][0], 'saved')
	vm.api.updateObject = async () => ({ ok: false })
	await form.methods.save.call(vm)
	assert.equal(vm.problem, 'That did not work. Try again later.')
	assert.equal(form.methods.labelOf.call({ action: { fieldConfigs: { plate: { label: 'Kenteken' } } } }, 'plate'), 'Kenteken')

	const page = await loadSfc('src/site/pages/e/ThemePage.vue')
	const product = { app: 'dossiq', collection: PERMITS }
	const pageVm = { editing: { id: 'p1' }, notice: '', rows: { 'dossiq:permits': [ROWS[0]] }, keyOf: page.methods.keyOf, api: { fetchCollection: async () => [{ ...ROWS[0], plate: 'GZ-519-T' }] } }
	await page.methods.saved.call(pageVm, product)
	assert.equal(pageVm.editing, null)
	assert.equal(pageVm.rows['dossiq:permits'][0].plate, 'GZ-519-T', 'the row shows the new value')
	assert.equal(pageVm.notice, 'Your change is saved.')
})

// T05b: the full list of a theme's products is its own route.
const THEME = { slug: 'parkeren', title: 'Parkeren', intro: 'Uw vergunningen.', productsLabel: 'parkeervergunningen' }

/**
 * The navigation of a resident for whom the server announced Parkeren.
 *
 * @return {Array<object>} The navigation.
 */
function navWithTheme() {
	const sections = shellSections({ session: { subjectRef: 'a' }, contributions: { contributions: [], themes: [THEME] }, threads: [], news: [] })
	return buildNav([], t, sections)
}

test('the full product list of a theme has its own route, which opens the theme page', () => {
	const nav = navWithTheme()
	const entry = nav.find((e) => e.theme)

	assert.equal(themeProductsRoute(entry), '/mijn/thema/parkeren/producten')
	assert.equal(themeProductsRoute(nav.find((e) => !e.theme)), '', 'only a theme has one')
	assert.equal(themeProductsRoute(null), '')
	assert.ok(navEntryForRoute(nav, '/mijn/thema/parkeren/producten') === entry)
	assert.ok(navEntryForRoute(nav, '/mijn/thema/parkeren') === entry)
	assert.equal(navEntryForRoute(nav, '/mijn/thema/wonen/producten'), null, 'a theme the server did not announce has no list')
	assert.equal(navEntryForRoute(nav, '/mijn/thema/parkeren/anders'), null)
	assert.equal(isThemeProductsRoute(entry, '/mijn/thema/parkeren'), false)
	assert.equal(accountRedirect(nav, '/mijn/thema/parkeren/producten'), '', 'the route stays, it is not sent to the home')
})

/**
 * Mount the theme page on a route, with four permits of which one has expired.
 *
 * @param {string} currentRoute The route on screen.
 * @param {Array<object>} rows The permits the resident holds.
 * @return {Promise<{page: object, went: Array<string>}>} The page and where it navigated.
 */
async function mountTheme(currentRoute, rows) {
	const went = []
	const entry = navWithTheme().find((e) => e.theme)
	const page = await mountSfc('src/site/pages/e/ThemePage.vue', {
		entry,
		contributions: { contributions: CONTRIBUTIONS },
		api: { fetchCollection: async (collection) => (collection.id === 'permits' ? rows : collection.id === 'parkingTasks' ? [{ id: 't1', title: 'Kenteken doorgeven', due: '2026-10-18' }] : []) },
		t,
		locale: 'nl',
		today: TODAY,
		currentRoute,
		navigate: (target) => went.push(target),
	})
	for (let i = 0; i < 5; i++) {
		await new Promise((resolve) => setTimeout(resolve, 10))
		await page.flush()
	}
	return { page, went }
}

const FOUR = [...ROWS, { id: 'p4', name: 'Bezoekersvergunning', plate: '', start: '2026-01-01', end: '2026-12-31', type: 'bezoekers' }]

test('the theme page shows three products and links to the full list', async () => {
	const { page, went } = await mountTheme('/mijn/thema/parkeren', FOUR)

	assert.equal(page.findAll((n) => n.props?.['data-testid'] === 'theme-product').length, 3)
	assert.notEqual(page.find('theme-tasks'), null)
	assert.equal(page.find('theme-back'), null)
	assert.match(page.textOf(page.find('theme-all-products')), /View all parkeervergunningen/)

	await page.fire(page.find('theme-all-products'), 'click')
	assert.deepEqual(went, ['/mijn/thema/parkeren/producten'])
})

test('the full list shows every product, the expired one last, and nothing else of the theme', async () => {
	const { page, went } = await mountTheme('/mijn/thema/parkeren/producten', FOUR)

	const rows = page.findAll((n) => n.props?.['data-testid'] === 'theme-product')
	assert.equal(rows.length, 4)
	assert.match(page.textOf(rows[3]), /Oude vergunning/, 'the expired permit comes last')
	assert.match(page.textOf(rows[3]), /Expired/)
	assert.equal(page.find('theme-tasks'), null, 'tasks stay on the theme page')
	assert.equal(page.find('theme-actions'), null)
	assert.equal(page.find('theme-all-products'), null)

	await page.fire(page.find('theme-back'), 'click')
	assert.deepEqual(went, ['/mijn/thema/parkeren'])
})

test('the full list of a resident without products says so with the same empty text', async () => {
	const { page } = await mountTheme('/mijn/thema/parkeren/producten', [])

	assert.match(page.textOf(page.find('theme-empty')), /Nothing for you at Parkeren right now\./)
	assert.equal(page.find('theme-tasks'), null)
})

// T10 (REQ-LDT-005): the running cases of a cases collection tagged with the theme.
const PERMIT_REQUESTS = {
	id: 'permitRequests', register: 'dossiq', schema: 'zaak', kind: 'cases', theme: 'parkeren', closedField: 'closedAt',
}
const CASE_CONTRIBUTIONS = [
	{
		app: 'dossiq',
		collections: [
			PERMIT_REQUESTS,
			{ id: 'otherCases', register: 'dossiq', schema: 'zaak', kind: 'cases' },
			{ id: 'taxCases', register: 'dossiq', schema: 'zaak', kind: 'cases', theme: 'belasting' },
		],
		actions: [],
	},
]
const CASE_ROWS = [
	{ id: 'z1', title: 'Aanvraag bewonersvergunning', statusLabel: 'In behandeling' },
	{ id: 'z2', title: 'Aanvraag bezoekersvergunning', closedAt: '2026-09-01', status: 'afgerond' },
	{ id: 'z3', title: 'Ontheffing laden en lossen', _closed: false, status: '3f2b8c1e-1d2a-4b5c-9d8e-0a1b2c3d4e5f' },
]

test('a theme gathers its cases collections apart from its tasks, and lists only running cases', () => {
	const parkeren = gather('parkeren', CASE_CONTRIBUTIONS)
	assert.deepEqual(parkeren.cases.map((c) => [c.app, c.collection.id]), [['dossiq', 'permitRequests']])
	assert.deepEqual(parkeren.tasks, [], 'a cases collection never lists as tasks')
	assert.deepEqual(runningCases(CASE_ROWS, PERMIT_REQUESTS), [
		{ id: 'z1', title: 'Aanvraag bewonersvergunning', status: 'In behandeling' },
		{ id: 'z3', title: 'Ontheffing laden en lossen', status: '' },
	], 'the closed request stays out, a status code reads as no status')
	assert.deepEqual(runningCases(null, PERMIT_REQUESTS), [])
})

test('the running cases of a theme are counted for the menu, per theme', () => {
	assert.deepEqual(
		themeCaseCollections(CASE_CONTRIBUTIONS).map((c) => [c.key, c.slug]),
		[['dossiq:permitRequests', 'parkeren'], ['dossiq:taxCases', 'belasting']],
		'an untagged cases collection is not a theme\'s',
	)
	const rows = { 'dossiq:permitRequests': CASE_ROWS, 'dossiq:taxCases': [{ id: 't1', closedAt: '' }], 'dossiq:otherCases': [{ id: 'o1' }] }
	assert.deepEqual(themeCaseCounts(CASE_CONTRIBUTIONS, rows), { parkeren: 2, belasting: 1 })
	assert.deepEqual(themeCaseCounts(CASE_CONTRIBUTIONS, {}), {}, 'unread collections count nothing')
	assert.deepEqual(themeCaseCounts(null, rows), {})
})

test('the shell reads the theme\'s cases collections and the menu shows the count beside the theme', async () => {
	const read = []
	const known = await loadPerRecordRows(CASE_CONTRIBUTIONS, {
		fetchCollection: async (collection) => {
			read.push(collection.id)
			return collection.id === 'permitRequests' ? CASE_ROWS : null
		},
	})
	assert.deepEqual(read.sort(), ['permitRequests', 'taxCases'])
	assert.deepEqual(Object.keys(known), ['dossiq:permitRequests'], 'a collection that cannot be read is left out')

	const themes = [{ slug: 'parkeren', title: 'Parkeren', intro: '', productsLabel: '' }]
	const nav = buildNav([], t, shellSections({ session: { subjectRef: 'a' }, contributions: { contributions: [], themes }, threads: [], news: [] }))
	const menu = (themeCases) => residentMenuGroups(nav, { t, unread: 0, hrefFor: (r) => r, themeCases })
		.find((g) => g.key === 'themes').items[0]
	const counted = menu(themeCaseCounts(CASE_CONTRIBUTIONS, known))
	assert.equal(counted.badge, '2')
	assert.equal(counted.badgeLabel, '2 running')
	assert.equal(menu({}).badge, undefined, 'no running case, no count')
})

test('the theme page lists the running cases and is not empty with only a case', async () => {
	const page = await loadSfc('src/site/pages/e/ThemePage.vue')
	const calls = []
	const vm = {
		entry: { theme: { slug: 'parkeren', title: 'Parkeren', intro: '', productsLabel: '' } },
		contributions: { contributions: CASE_CONTRIBUTIONS },
		api: { fetchCollection: async (collection) => (calls.push(collection.id), collection.id === 'permitRequests' ? CASE_ROWS : []) },
		rows: {},
		loading: true,
	}
	vm.theme = page.computed.theme.call(vm)
	vm.gathered = page.computed.gathered.call(vm)
	vm.keyOf = page.methods.keyOf
	await page.methods.load.call(vm)
	assert.deepEqual(calls, ['permitRequests'])
	vm.cases = page.computed.cases.call(vm)
	assert.deepEqual(vm.cases.map((c) => [c.key, c.title]), [
		['dossiq:permitRequests:z1', 'Aanvraag bewonersvergunning'],
		['dossiq:permitRequests:z3', 'Ontheffing laden en lossen'],
	])
	assert.equal(page.computed.isEmpty.call({ allProducts: false, tasks: [], cases: vm.cases, offered: [], products: [] }), false)
	assert.equal(page.computed.isEmpty.call({ allProducts: false, tasks: [], cases: [], offered: [], products: [] }), true)
})

// T09: the blocks draw as the ThemeOverview board draws them.
test('a running case reads as the board card: number and turn on one line, the due day apart', () => {
	const collection = {
		...PERMIT_REQUESTS,
		dueField: 'dueDate',
		turnField: 'turn',
		fieldConfigs: { turn: { valueLabels: { resident: 'wij wachten op een document' } } },
	}
	const rows = [
		{ id: 'z1', title: 'Parkeervergunning binnenstad', reference: '2026-0061', statusLabel: 'Wacht op u', turn: 'resident', dueDate: '2026-11-14' },
		{ id: 'z2', title: 'Klaar', closedAt: '2026-09-01' },
		{ id: 'z3', title: 'Ontheffing laden en lossen' },
	]
	const views = themeCaseViews(rows, collection, { tr: t, locale: 'nl', today: new Date('2026-10-08T12:00:00') })
	assert.deepEqual(views, [
		{ id: 'z1', title: 'Parkeervergunning binnenstad', number: '2026-0061', status: 'Wacht op u', tone: 'info', line: 'Case number 2026-0061 · wij wachten op een document', dueDay: '14 november' },
		{ id: 'z3', title: 'Ontheffing laden en lossen', number: '', status: '', tone: 'info', line: '', dueDay: '' },
	], 'the closed case stays out; a case without number, turn or due day has an empty line and no day')
	assert.deepEqual(themeCaseViews(null, collection, { tr: t, locale: 'nl', today: new Date() }), [])
})

test('a case that waits on the resident carries the turn words as its amber tag, not its status', () => {
	const collection = {
		...PERMIT_REQUESTS,
		turnField: 'portalTurn',
		fieldConfigs: { portalTurn: { valueLabels: { applicant: 'Wacht op u', us: 'In behandeling' } } },
	}
	const rows = [
		{ id: 'z1', title: 'Parkeervergunning Lindelaan', reference: '2026-4885', statusLabel: 'In behandeling', portalTurn: 'applicant' },
		{ id: 'z2', title: 'Ontheffing laden en lossen', reference: '2026-4886', statusLabel: 'In behandeling', portalTurn: 'us' },
	]
	const reading = { tr: t, locale: 'nl', today: new Date('2026-12-03T12:00:00'), yourTurn: ['applicant'] }
	assert.deepEqual(themeCaseViews(rows, collection, reading).map((v) => [v.status, v.tone, v.line]), [
		['Wacht op u', 'warning', 'Case number 2026-4885'],
		['In behandeling', 'info', 'Case number 2026-4886 · In behandeling'],
	], 'the turn words move from the line into the tag only when it is the resident\'s turn')
	assert.deepEqual(
		themeCaseViews(rows, collection, { ...reading, yourTurn: [] }).map((v) => [v.status, v.tone]),
		[['In behandeling', 'info'], ['In behandeling', 'info']],
		'without turn values the tag stays the status',
	)
})

test('a theme collection takes its turn values from the app\'s cases block over the same data', () => {
	const contributions = [
		{
			app: 'dossiq',
			collections: [
				{ id: 'mijnZaken', register: 'dossiq', schema: 'case' },
				{ id: 'mijnVergunningen', register: 'dossiq', schema: 'permit' },
			],
			pages: [
				{ id: 'overzicht', blocks: [{ type: 'cases', collection: 'mijnZaken', yourTurn: ['applicant'] }, { type: 'cases', collection: 'mijnVergunningen', yourTurn: ['other'] }] },
				{ id: 'zaken', blocks: [{ type: 'cases', collection: 'mijnZaken' }] },
			],
		},
		{ app: 'pipelinq', collections: [{ id: 'mijnZaken', register: 'dossiq', schema: 'case' }], pages: [{ id: 'x', blocks: [{ type: 'cases', collection: 'mijnZaken', yourTurn: ['elsewhere'] }] }] },
	]
	const entry = { app: 'dossiq', collection: { id: 'parkerenZaken', register: 'dossiq', schema: 'case' } }
	assert.deepEqual(themeYourTurn(entry, contributions), ['applicant'])
	assert.deepEqual(themeYourTurn({ app: 'dossiq', collection: { register: 'dossiq', schema: 'task' } }, contributions), [], 'other data names no turn')
	assert.deepEqual(themeYourTurn(entry, null), [])
})

test('the theme page draws the board: task rows with a due tag, product cards with their last day on the right', async () => {
	const { page, went } = await mountTheme('/mijn/thema/parkeren', FOUR)

	const task = page.find('theme-task')
	assert.equal(task.tag, 'li', 'a task is a row of the list')
	assert.match(page.textOf(task), /Kenteken doorgeven/)
	assert.match(page.textOf(task), /Due 18 oktober(?! 2026)/, 'its due day as a tag, without the year in this year (board ThemeOverview: "Voor 18 oktober")')
	const control = page.findAll((n) => n.tag === 'button' && n.parent === task)[0]
	assert.ok(control, 'the row is one control')
	await page.fire(control, 'click')
	assert.deepEqual(went, ['__tasks__'], 'the row opens my tasks')

	const product = page.findAll((n) => n.props?.['data-testid'] === 'theme-product')[0]
	assert.match(page.textOf(product), /Bewonersvergunning binnenstad/)
	assert.match(page.textOf(product), /Valid/)
	const until = page.findAll((n) => n.props?.['data-testid'] === 'theme-product-until')[0]
	assert.match(page.textOf(until), /^Valid until 31 december 2026$/, 'the label over the day, on the right')
	assert.doesNotMatch(page.textOf(product), /Valid until 31 december 2026.*Valid until/, 'the last day is said once')

	const head = page.find('theme-products-count')
	assert.equal(head.parent.props.class, 'pq-theme__head', 'the count stands beside the heading')
	assert.equal(page.find('theme-actions').children.find((n) => n.tag === 'ul').props.class, 'pq-theme__cards')

	const order = page.findAll((n) => ['theme-tasks', 'theme-actions', 'theme-products'].includes(n.props?.['data-testid'])).map((n) => n.props['data-testid'])
	assert.deepEqual(order, ['theme-tasks', 'theme-actions', 'theme-products'], 'the board\'s order')
})

test('the theme page draws a running case as a card with its due day on the right', async () => {
	const collection = { ...PERMIT_REQUESTS, dueField: 'dueDate' }
	const page = await mountSfc('src/site/pages/e/ThemePage.vue', {
		entry: { theme: { slug: 'parkeren', title: 'Parkeren', intro: '', productsLabel: '' } },
		contributions: { contributions: [{ app: 'dossiq', collections: [collection], actions: [] }] },
		api: { fetchCollection: async () => [{ id: 'z1', title: 'Parkeervergunning binnenstad', reference: '2026-0061', statusLabel: 'In behandeling', dueDate: '2026-11-14' }] },
		t,
		locale: 'nl',
		today: TODAY,
	})
	for (let i = 0; i < 5; i++) {
		await new Promise((resolve) => setTimeout(resolve, 10))
		await page.flush()
	}
	const card = page.find('theme-case')
	assert.match(page.textOf(card), /Parkeervergunning binnenstad In behandeling/)
	assert.match(page.textOf(card), /Zaaknummer 2026-0061/)
	assert.equal(page.textOf(page.find('theme-case-due')), 'Due by 14 november')
})

test('a meta field the app gives an empty label stands without one, not after the schema title', () => {
	const collection = {
		...PERMITS,
		columns: [{ field: 'street', label: 'Address' }, { field: 'plate', label: 'Plate' }],
		fieldConfigs: { plate: { label: 'Kenteken' }, street: { label: '' } },
	}
	const view = productView(ROWS[0], { collection, today: TODAY, format: (d) => d, t })
	assert.equal(view.meta, 'Kenteken GZ-482-K · Lindelaan 12 · in effect since 2026-01-01')
	const undeclared = productView(ROWS[0], { collection: { ...collection, fieldConfigs: { plate: { label: 'Kenteken' } } }, today: TODAY, format: (d) => d, t })
	assert.equal(undeclared.meta, 'Kenteken GZ-482-K · Address Lindelaan 12 · in effect since 2026-01-01', 'no declared label: the column label')
})

test('a plate reads with its dashes and a template writes the value in its own words', () => {
	const collection = {
		...PERMITS,
		fields: ['name', 'plate', 'hours'],
		metaFields: ['plate', 'hours'],
		fieldConfigs: { plate: { label: 'Kenteken', format: 'nl-licence-plate' }, hours: { label: 'Uren', template: 'Nog {value} bezoekersuren over' } },
	}
	const view = productView({ ...ROWS[0], plate: 'GZ482K', hours: 26 }, { collection, today: TODAY, format: (d) => d, t })
	assert.equal(view.meta, 'Kenteken GZ-482-K · Nog 26 bezoekersuren over · in effect since 2026-01-01')
	const none = productView({ ...ROWS[0], plate: 'GZ482K' }, { collection, today: TODAY, format: (d) => d, t })
	assert.equal(none.meta, 'Kenteken GZ-482-K · in effect since 2026-01-01', 'no hours: the template is left out')
	assert.equal(plateWithDashes('GZ482K'), 'GZ-482-K', 'side code 9 splits where letters and digits meet')
	assert.equal(plateWithDashes('AB1234'), 'AB-12-34', 'side code 1 reads in pairs')
	assert.equal(plateWithDashes('12ABC3'), '12-ABC-3')
	assert.equal(plateWithDashes('gz-482-k'), 'GZ-482-K')
	assert.equal(plateWithDashes('not a plate'), 'not a plate', 'no plate: as it was')
})

test('the cases block is headed by the label its collections share', () => {
	const entry = (label) => ({ app: 'dossiq', collection: { id: 'c', kind: 'cases', label } })
	assert.equal(themeCasesHeading([entry('Mijn zaken over parkeren')]), 'Mijn zaken over parkeren')
	assert.equal(themeCasesHeading([entry('Mijn zaken over parkeren'), entry('Mijn zaken over parkeren')]), 'Mijn zaken over parkeren')
	assert.equal(themeCasesHeading([entry('A'), entry('B')]), '', 'labels differ: the page\'s own heading')
	assert.equal(themeCasesHeading([entry('')]), '', 'no label')
	assert.equal(themeCasesHeading([]), '')
})

// @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
test('a task row takes its title and day from the columns when the collection names neither', () => {
	// dossiq's parkerenTaken as the aggregate serves it: no titleFields, and
	// no dueField (kept on cases collections only), but its columns.
	const collection = {
		id: 'parkerenTaken',
		columns: [
			{ field: 'summary', label: 'Wat wij nodig hebben', render: 'text' },
			{ field: 'hersteltermijn', label: 'Graag voor', render: 'date' },
			{ field: 'requestedAt', label: 'Gevraagd op', render: 'date' },
		],
	}
	assert.deepEqual(taskFields(collection), { title: 'summary', due: 'hersteltermijn' })
	assert.deepEqual(
		taskView({ summary: 'Betaal de leges', hersteltermijn: '2026-12-10', requestedAt: '2026-11-27' }, collection),
		{ title: 'Betaal de leges', sub: '', due: '2026-12-10' },
	)
	// Declared fields win over the columns.
	assert.deepEqual(taskFields({ ...collection, titleFields: ['caseTitle'], dueField: 'requestedAt' }), { title: 'caseTitle', due: 'requestedAt' })
	// Neither: the title or name, no day.
	assert.deepEqual(taskView({ name: 'Vraag' }, {}), { title: 'Vraag', sub: '', due: '' })
})

// @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
test('a task row names its case under its title when the collection says which field holds it', () => {
	// dossiq's parkerenTaken as the aggregate served it live on 3 Dec 2026.
	const collection = { id: 'parkerenTaken', titleFields: ['summary'], subtitleFields: ['caseTitle', 'caseNumber'], dueField: 'hersteltermijn' }
	assert.deepEqual(
		taskView({ summary: 'Betaal de leges', caseTitle: 'Parkeervergunning Lindelaan', caseNumber: null, hersteltermijn: '2026-12-11' }, collection),
		{ title: 'Betaal de leges', sub: 'Parkeervergunning Lindelaan', due: '2026-12-11' },
		'an empty field leaves no stray comma',
	)
	assert.equal(
		taskView({ summary: 'x', caseTitle: 'Parkeervergunning binnenstad', caseNumber: 'zaak 2026-0061' }, collection).sub,
		'Parkeervergunning binnenstad, zaak 2026-0061',
	)
})

// @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
test('a task line writes a field inside its template, as dossiq declares the case number', () => {
	const collection = {
		subtitleFields: ['caseTitle', 'caseIdentifier'],
		fieldConfigs: { caseIdentifier: { label: 'Zaak', template: 'zaak {value}' } },
	}
	assert.equal(
		taskView({ summary: 'Betaal de leges', caseTitle: 'Parkeervergunning Lindelaan', caseIdentifier: ' 2026-0061 ' }, collection).sub,
		'Parkeervergunning Lindelaan, zaak 2026-0061',
	)
	// No number: no template words either.
	assert.equal(taskView({ caseTitle: 'Parkeervergunning Lindelaan', caseIdentifier: '' }, collection).sub, 'Parkeervergunning Lindelaan')
})

// @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
test('a payment task writes its amount in euros after the case, as dossiq declares it', () => {
	// dossiq's parkerenTaken with amountDue (aanvullingsverzoek 1.7.0).
	const collection = {
		subtitleFields: ['caseTitle', 'caseIdentifier', 'amountDue'],
		fieldConfigs: {
			caseIdentifier: { label: 'Zaak', template: 'zaak {value}' },
			amountDue: { label: 'Te betalen', format: 'eur' },
		},
	}
	const row = { summary: 'Betaal de leges', caseTitle: 'Parkeervergunning binnenstad', caseIdentifier: '2026-0061', amountDue: 38.5 }
	assert.equal(taskView(row, collection).sub.replace(/\u00a0/g, ' '), 'Parkeervergunning binnenstad, zaak 2026-0061, € 38,50')
	assert.equal(taskView(row, collection, 'en').sub, 'Parkeervergunning binnenstad, zaak 2026-0061, €38.50')
	// A request that asks no payment keeps its line as it was.
	assert.equal(taskView({ ...row, amountDue: null }, collection).sub, 'Parkeervergunning binnenstad, zaak 2026-0061')
	// Not a number: written as it is, never as "€ NaN".
	assert.equal(shownValue('gratis', { format: 'eur' }), 'gratis')
})

// @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
test('a running case names its step after its number when its steps were read', () => {
	const collection = {
		...PERMIT_REQUESTS,
		turnField: 'portalTurn',
		fieldConfigs: { portalTurn: { valueLabels: { applicant: 'Wacht op u' } } },
		steps: { label: 'Waar staat uw aanvraag?', provider: 'caseSteps' },
	}
	const rows = [
		{ id: 'z1', title: 'Parkeervergunning Lindelaan', reference: '2026-4885', statusLabel: 'In behandeling', portalTurn: 'applicant' },
		{ id: 'z2', title: 'Ontheffing laden en lossen', reference: '2026-4886' },
	]
	const steps = {
		z1: [
			{ label: 'Ontvangen', state: 'done' },
			{ label: 'In behandeling', state: 'current' },
			{ label: 'Besluit', state: 'todo' },
			{ label: 'Afgehandeld', state: 'todo' },
		],
		z2: null,
	}
	const reading = { tr: t, locale: 'nl', today: new Date('2026-12-03T12:00:00'), yourTurn: ['applicant'], steps }
	assert.deepEqual(themeCaseViews(rows, collection, reading).map((view) => view.line), [
		'Case number 2026-4885 · step 2 of 4',
		'Case number 2026-4886',
	], 'a case whose steps could not be read keeps its line without a step')
	assert.deepEqual(
		themeCaseViews(rows, collection, { ...reading, steps: undefined }).map((view) => view.line),
		['Case number 2026-4885', 'Case number 2026-4886'],
	)
})

// @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
test('the theme page reads the steps of its running cases only, from the collection\'s provider', async () => {
	const asked = []
	const api = { fetchSteps: async (collection, id) => { asked.push([collection.id, id]); return id === 'bad' ? null : { steps: [{ label: 'A', state: 'current' }] } } }
	const steps = await themeCaseSteps(api, [
		{ collection: { id: 'parkerenZaken', steps: { provider: 'caseSteps' } }, rows: [{ id: 'open' }, { id: 'bad' }, { id: 'dicht', _closed: true }] },
		{ collection: { id: 'zonderStappen' }, rows: [{ id: 'x' }] },
	])
	assert.deepEqual(asked, [['parkerenZaken', 'open'], ['parkerenZaken', 'bad']], 'a closed case and a collection without a provider are not asked')
	assert.deepEqual(steps, { open: [{ label: 'A', state: 'current' }], bad: null })
	assert.deepEqual(await themeCaseSteps({}, [{ collection: { steps: {} }, rows: [{ id: 'open' }] }]), {}, 'an api without fetchSteps reads none')
})

// @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
test('an offered action links to the page that starts it; an endpoint action has none', () => {
	const contributions = [
		{ app: 'dossiq', pages: [
			{ id: 'mijnZaken', blocks: [{ type: 'list', collection: 'mijnZaken' }] },
			{ id: 'startParkeervergunningBewoners', blocks: [{ type: 'action', action: 'startParkeervergunningBewoners' }] },
		] },
		{ app: 'pipelinq', pages: [{ id: 'startKenteken', blocks: [{ type: 'action', action: 'kentekenWijzigen' }] }] },
	]
	assert.equal(
		actionRoute({ app: 'dossiq', action: { id: 'startParkeervergunningBewoners' } }, contributions),
		'/mijn/dossiq/startParkeervergunningBewoners',
	)
	assert.equal(actionRoute({ app: 'dossiq', action: { id: 'kentekenWijzigen' } }, contributions), '', 'another app\'s page does not count')
	assert.equal(actionRoute({ app: 'dossiq', action: { id: '' } }, contributions), '')
	assert.equal(actionRoute({ app: 'dossiq', action: { id: 'x' } }, null), '')
})

// @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
test('a task day reads without the year in this year, with it otherwise', () => {
	const today = new Date('2026-12-02T12:00:00')
	assert.equal(dayInYear('2026-12-08', 'nl', today), '8 december')
	assert.equal(dayInYear('2027-01-21', 'nl', today), '21 januari 2027')
	assert.equal(dayInYear('', 'nl', today), '')
})

// @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
test('a theme case opens on the app\'s case page for the same data', () => {
	const contributions = [
		{ app: 'dossiq', collections: [
			{ id: 'mijnZaken', register: 'dossiq', schema: 'case' },
			{ id: 'parkerenZaken', register: 'dossiq', schema: 'case', theme: 'parkeren' },
			{ id: 'mijnVergunningen', register: 'dossiq', schema: 'permit' },
		], pages: [
			{ id: 'overzicht', blocks: [] },
			{ id: 'mijnZaken', record: { collection: 'mijnZaken' } },
		] },
	]
	const cases = { app: 'dossiq', collection: { id: 'parkerenZaken', register: 'dossiq', schema: 'case' } }
	assert.equal(recordRoute(cases, 'ea97 96', contributions), '/mijn/dossiq/mijnZaken/ea97%2096')
	assert.equal(recordRoute({ app: 'dossiq', collection: { id: 'mijnVergunningen', register: 'dossiq', schema: 'permit' } }, 'p1', contributions), '', 'no page reads permits')
	assert.equal(recordRoute(cases, '', contributions), '')
	assert.equal(recordRoute({ ...cases, app: 'pipelinq' }, 'x', contributions), '', 'another app has no such page')
})

// @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
test('an action on what the resident holds opens the one product it applies to, and starts come first', () => {
	const contributions = [
		{ app: 'dossiq', pages: [
			{ id: 'startParkeervergunningBewoners', blocks: [{ type: 'action', action: 'startParkeervergunningBewoners' }] },
			{ id: 'bezoekersuren', blocks: [{ type: 'action', action: 'bezoekersurenKopen' }] },
		] },
	]
	const permits = {
		app: 'dossiq',
		collection: { id: 'mijnVergunningen', register: 'dossiq', schema: 'permit', rowActions: ['changePermitPlate'] },
		rows: [{ id: 'p1', soort: 'parkeren-bewoner' }, { id: 'p2', soort: 'parkeren-bezoeker' }],
	}
	const endpoint = { id: 'changePermitPlate', type: 'endpoint', endpoint: '/x', rowField: 'id', when: { field: 'soort', op: 'eq', value: 'parkeren-bewoner' } }
	const kenteken = { app: 'dossiq', action: endpoint }
	const aanvragen = { app: 'dossiq', action: { id: 'startParkeervergunningBewoners' } }
	const uren = { app: 'dossiq', action: { id: 'bezoekersurenKopen' } }
	const target = offerTarget(kenteken, [permits], contributions)
	assert.equal(target?.id, 'p1', 'only the resident permit holds the when')
	assert.equal(target.product, permits)
	assert.equal(offerTarget(aanvragen, [permits], contributions), null, 'a start page wins')
	const noWhen = { app: 'dossiq', action: { ...endpoint, when: undefined } }
	assert.equal(offerTarget(noWhen, [permits], contributions), null, 'two permits: no one row to open')
	assert.equal(offerTarget(kenteken, [], contributions), null)
	assert.equal(offerTarget({ app: 'pipelinq', action: endpoint }, [permits], contributions), null, 'another app\'s action')
	assert.deepEqual(
		startsFirst([kenteken, aanvragen, uren], contributions).map((entry) => entry.action.id),
		['startParkeervergunningBewoners', 'bezoekersurenKopen', 'changePermitPlate'],
	)
})

test('the card of an action on one shown product opens that row\'s form', async () => {
	const page = await loadSfc('src/site/pages/e/ThemePage.vue')
	const action = { id: 'changePermitPlate', type: 'endpoint', endpoint: '/x', rowField: 'id', when: { field: 'soort', op: 'eq', value: 'parkeren-bewoner' } }
	const product = { app: 'dossiq', collection: { id: 'mijnVergunningen', register: 'dossiq', schema: 'permit', rowActions: ['changePermitPlate'] }, rows: [{ id: 'p1', soort: 'parkeren-bewoner' }] }
	const vm = { products: [product], contributions: { contributions: [] }, shownProducts: () => [{ view: { id: 'p1' } }] }
	assert.deepEqual(page.methods.heldOffer.call(vm, { app: 'dossiq', action }), { id: 'p1', action, row: product.rows[0] })
	vm.shownProducts = () => []
	assert.equal(page.methods.heldOffer.call(vm, { app: 'dossiq', action }), null, 'a row not on the page: the card stays text')
})

// @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
test('a portal task on one of the theme\'s cases is a task of the theme, under its case', () => {
	const cases = [{ id: 'z1', title: 'Parkeervergunning Lindelaan' }]
	const rows = themePortalTasks([
		{ uuid: 't1', title: 'Stuur een kopie van uw ID-bewijs', objectUuid: 'z1', state: 'active', dueAt: '2026-12-13T00:00:00+00:00' },
		{ uuid: 't2', title: 'Elders', objectUuid: 'other', state: 'active' },
		{ uuid: 't3', title: 'Al gedaan', objectUuid: 'z1', state: 'completed' },
		{ title: 'Geen uuid', objectUuid: 'z1' },
	], cases)
	assert.deepEqual(rows, [{ key: 'portal-task:t1', uuid: 't1', title: 'Stuur een kopie van uw ID-bewijs', sub: 'Parkeervergunning Lindelaan', due: '2026-12-13' }])
	const numbered = themePortalTasks(
		[{ uuid: 't1', title: 'Stuur een kopie van uw ID-bewijs', objectUuid: 'z1', state: 'active' }],
		[{ id: 'z1', title: 'Parkeervergunning Lindelaan', number: '2026-0061' }],
		(key, vars) => key.replace('case', 'zaak').replace(/\{(\w+)\}/g, (_, name) => String(vars[name] ?? '')),
	)
	assert.equal(numbered[0].sub, 'Parkeervergunning Lindelaan, zaak 2026-0061', 'the line names the case number, as the apps\' task rows do')
	assert.deepEqual(themePortalTasks(null, cases), [], 'a failed read lists none')
	assert.deepEqual(themePortalTasks([{ uuid: 't1', objectUuid: 'z1' }], []), [], 'no case of the theme, no task')
})

test('the theme page lists the portal task on its case beside the app\'s tasks and opens it on my tasks', async () => {
	const collection = { ...PERMIT_REQUESTS, dueField: 'dueDate' }
	const tasks = { id: 'parkingTasks', kind: 'tasks', theme: 'parkeren', register: 'dossiq', schema: 'aanvullingsverzoek', titleFields: ['summary'], subtitleFields: ['caseTitle'], dueField: 'hersteltermijn' }
	const went = []
	const stored = {}
	const hadWindow = 'window' in globalThis
	const oldWindow = globalThis.window
	globalThis.window = globalThis.window || {}
	const oldStorage = globalThis.window.sessionStorage
	globalThis.window.sessionStorage = { setItem: (k, v) => { stored[k] = v }, getItem: (k) => stored[k] ?? null, removeItem: (k) => { delete stored[k] } }
	try {
		const page = await mountSfc('src/site/pages/e/ThemePage.vue', {
			entry: { theme: { slug: 'parkeren', title: 'Parkeren', intro: '', productsLabel: '' } },
			contributions: { contributions: [{ app: 'dossiq', collections: [collection, tasks], actions: [] }] },
			api: {
				fetchCollection: async (c) => (c.id === 'parkingTasks'
					? [{ id: 'r1', summary: 'Betaal de leges', caseTitle: 'Parkeervergunning Lindelaan', hersteltermijn: '2026-12-20' }]
					: [{ id: 'z1', title: 'Parkeervergunning Lindelaan', reference: '2026-4885', statusLabel: 'In behandeling' }]),
				fetchTasks: async () => ({ results: [{ uuid: 'pt1', title: 'Stuur een kopie van uw ID-bewijs', objectUuid: 'z1', state: 'active', dueAt: '2026-12-13' }], total: 1 }),
			},
			t,
			locale: 'nl',
			today: TODAY,
			navigate: (target) => went.push(target),
		})
		for (let i = 0; i < 5; i++) {
			await new Promise((resolve) => setTimeout(resolve, 10))
			await page.flush()
		}
		const rows = page.findAll((n) => n.props?.['data-testid'] === 'theme-task')
		assert.equal(rows.length, 2, 'the portal task and the app\'s task')
		assert.match(page.textOf(rows[0]), /Stuur een kopie van uw ID-bewijs/, 'soonest first')
		assert.match(page.textOf(rows[0]), /Parkeervergunning Lindelaan/, 'its case under it')
		assert.match(page.textOf(rows[1]), /Betaal de leges/)
		const control = page.findAll((n) => n.tag === 'button' && n.parent === rows[0])[0]
		assert.ok(control, 'the row is one control')
		await page.fire(control, 'click')
		assert.deepEqual(went, ['__tasks__'])
		assert.equal(Object.values(stored)[0], 'pt1', 'my tasks opens on that task')
	} finally {
		if (hadWindow) {
			globalThis.window = oldWindow
			if (oldWindow) {
				oldWindow.sessionStorage = oldStorage
			}
		} else {
			delete globalThis.window
		}
	}
})

// life-domain-themes "No products": a theme no contribution hands products
// for draws its other blocks and no products block at all.
test('a theme without a products collection shows no products block', async () => {
	const entry = navWithTheme().find((e) => e.theme)
	const withoutProducts = CONTRIBUTIONS.map((c) => ({ ...c, collections: c.collections.filter((col) => col.id !== PERMITS.id) }))
	const page = await mountSfc('src/site/pages/e/ThemePage.vue', {
		entry,
		contributions: { contributions: withoutProducts },
		api: { fetchCollection: async (collection) => (collection.id === 'parkingTasks' ? [{ id: 't1', title: 'Kenteken doorgeven', due: '2026-10-18' }] : []) },
		t,
		locale: 'nl',
		today: TODAY,
		currentRoute: '/mijn/thema/parkeren',
		navigate: () => {},
	})
	for (let i = 0; i < 5; i++) {
		await new Promise((resolve) => setTimeout(resolve, 10))
		await page.flush()
	}

	assert.notEqual(page.find('theme-tasks'), null, 'the other blocks still draw')
	assert.equal(page.find('theme-products'), null)
	assert.equal(page.findAll((n) => n.props?.['data-testid'] === 'theme-product').length, 0)
})

// @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
test('an action with a start page is a link and one on a shown product is a button, both with the same name, line and arrow', async () => {
	const went = []
	const page = await mountSfc('src/site/pages/e/ThemePage.vue', {
		entry: navWithTheme().find((e) => e.theme),
		contributions: {
			contributions: [{
				app: 'dossiq',
				collections: [{ ...PERMITS, rowActions: ['plate'] }],
				actions: [
					{ id: 'start', type: 'create', register: 'dossiq', schema: 'permit', theme: 'parkeren', label: 'Vergunning aanvragen', summary: 'Voor bewoners' },
					{ id: 'plate', type: 'update', register: 'dossiq', schema: 'permit', theme: 'parkeren', fields: ['plate'], title: 'Kenteken wijzigen', when: { field: 'type', op: 'eq', value: 'bewoners' } },
				],
				pages: [{ id: 'aanvragen', blocks: [{ type: 'action', action: 'start' }] }],
			}],
		},
		api: { fetchCollection: async (collection) => (collection.id === 'permits' ? [ROWS[0]] : []) },
		t,
		locale: 'nl',
		today: TODAY,
		currentRoute: '/mijn/thema/parkeren',
		navigate: (target) => went.push(target),
	})
	for (let i = 0; i < 5; i++) {
		await new Promise((resolve) => setTimeout(resolve, 10))
		await page.flush()
	}
	const controls = page.findAll((n) => n.props?.['data-testid'] === 'theme-action-link')
	assert.deepEqual(controls.map((n) => n.tag), ['a', 'button'])
	const [link, button] = controls
	assert.match(String(link.props.href), /aanvragen/)
	assert.equal(link.props.type, undefined)
	assert.doesNotMatch(String(JSON.stringify(link.props.class)), /pq-theme__action-button/)
	assert.equal(page.textOf(link), 'Vergunning aanvragen Voor bewoners')
	assert.equal(button.props.type, 'button')
	assert.equal(button.props.href, undefined)
	assert.match(String(JSON.stringify(button.props.class)), /pq-theme__action-button/)
	assert.equal(page.textOf(button), 'Kenteken wijzigen', 'the title stands in for a missing label, no empty line under it')
	for (const control of controls) {
		assert.equal(control.children.filter((n) => n.tag === 'svg').length, 1, 'one arrow')
	}
	await page.fire(link, 'click')
	assert.equal(went.length, 1, 'the link opens its start page in the site')
	await page.fire(button, 'click')
	assert.equal(page.vm.editing?.id, 'p1', 'the button opens that row\'s form')
})
