#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// open-record.spec.mjs: a notification's link opens the record it is about
// (inbox-notifications-and-preferences, REQ-NAP-005). The portal reads and
// strips `#open=<app>/<collection>/<id>`, keeps it through a sign-in in
// sessionStorage, and finds the page that shows that collection. The inbox's
// Open button and the settings section are wired in.
//
// Usage:
//   node --test tests/open-record.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	consumeOpenTarget,
	forgetOpenTarget,
	headLinkEntry,
	navKeyFor,
	OPEN_STORAGE_KEY,
	opensAsRecordPage,
	parseOpenFragment,
	recordPageForRow,
	rowFor,
} from '../src/shared/openRecord.js'

/**
 * A sessionStorage stand-in.
 *
 * @return {object}
 */
function storage() {
	const map = new Map()
	return {
		getItem: (k) => (map.has(k) ? map.get(k) : null),
		setItem: (k, v) => map.set(k, String(v)),
		removeItem: (k) => map.delete(k),
		map,
	}
}

test('the fragment names the app, the collection and the record', () => {
	assert.deepEqual(parseOpenFragment('#open=dossiq/mijnZaken/zaak%201'), {
		app: 'dossiq',
		collection: 'mijnZaken',
		id: 'zaak 1',
	})
	assert.equal(parseOpenFragment('#token=abc'), null)
	assert.equal(parseOpenFragment('#open=dossiq/mijnZaken'), null)
	assert.equal(parseOpenFragment(''), null)
})

test('the fragment is stripped and kept through a sign-in', () => {
	const store = storage()
	const replaced = []
	const location = {
		hash: '#open=dossiq/mijnZaken/z-1',
		pathname: '/apps/portaliq/portal',
		search: '?org=venray',
	}
	const history = { replaceState: (_s, _t, url) => replaced.push(url) }

	const target = consumeOpenTarget(location, history, store)
	assert.deepEqual(target, { app: 'dossiq', collection: 'mijnZaken', id: 'z-1' })
	assert.deepEqual(
		replaced,
		['/apps/portaliq/portal?org=venray'],
		'the address bar loses the fragment',
	)
	assert.ok(
		store.getItem(OPEN_STORAGE_KEY),
		'the target is kept for after the sign-in',
	)

	// Back from the sign-in: no fragment, the kept target comes back.
	const again = consumeOpenTarget(
		{ hash: '', pathname: '/apps/portaliq/portal', search: '' },
		history,
		store,
	)
	assert.deepEqual(again, target)

	forgetOpenTarget(store)
	assert.equal(
		consumeOpenTarget({ hash: '', pathname: '/', search: '' }, history, store),
		null,
	)
})

test('the page that shows the collection of that app is found', () => {
	const nav = [
		{
			key: 'dossiq:home',
			page: { blocks: [{ type: 'richText' }] },
			contribution: { app: 'dossiq' },
		},
		{
			key: 'filinq:docs',
			page: { blocks: [{ type: 'collection', collection: 'mijnZaken' }] },
			contribution: { app: 'filinq' },
		},
		{
			key: 'dossiq:cases',
			page: { blocks: [{ type: 'citizenCase', collection: 'mijnZaken' }] },
			contribution: { app: 'dossiq' },
		},
		{ key: '__inbox__', special: 'inbox' },
	]
	assert.equal(
		navKeyFor(nav, { app: 'dossiq', collection: 'mijnZaken', id: 'z-1' }),
		'dossiq:cases',
	)
	assert.equal(
		navKeyFor(nav, { app: 'dossiq', collection: 'elders', id: 'z-1' }),
		null,
	)
})

test("only a row in the resident's own scoped list is opened", () => {
	const objects = [{ id: 'z-1', status: 'Ontvangen' }, { '@self': { id: 'z-2' } }]
	assert.equal(rowFor(objects, 'z-2'), objects[1])
	assert.equal(rowFor(objects, 'someone-elses'), null)
})

test('site: the shell, the inbox and the contribution page are wired to it', () => {
	const app = readFileSync(new URL('../src/site/App.vue', import.meta.url), 'utf8')
	assert.match(
		app,
		/consumeOpenTarget\(window\.location, window\.history, storage\)/,
	)
	assert.match(app, /const opened = openRecordEntry\(this\.nav\)/)
	const inbox = readFileSync(
		new URL('../src/site/pages/inbox/InboxPage.vue', import.meta.url),
		'utf8',
	)
	assert.match(inbox, /recordLink/)
	assert.match(inbox, /NotificationSettings/)
	assert.match(inbox, /@click="onOpenClick\(\$event, message\.recordLink\)"/)
	assert.match(inbox, /this\.openRecord\(link\)/)
	const page = readFileSync(
		new URL(
			'../src/site/pages/collections/ContributionPage.vue',
			import.meta.url,
		),
		'utf8',
	)
	assert.match(page, /openRecord: \{ type: Object, default: null \}/)
	for (const locale of ['en', 'nl']) {
		const bundle = JSON.parse(
			readFileSync(
				new URL(`../src/shared/i18n/${locale}.json`, import.meta.url),
				'utf8',
			),
		)
		for (const key of [
			'Open',
			'Notification settings',
			'Changes on your cases',
			'New messages',
			'E-mail',
			'Push',
			'Save',
			'Your choices are saved.',
			'Your choices could not be saved. Try again.',
			'This record is not in your list, so nothing of it is shown.',
		]) {
			assert.ok(bundle[key], `${locale} has "${key}"`)
		}
	}
})

// The site's half (site-reaches-portal-parity slice b, REQ-SRP-021): the
// shell asks openRecordEntry() which page to open, and the contribution page
// selects the row once its collection has loaded.

const { openRecordEntry } = await import('../src/site/pages/collections/index.js')

const siteNav = [
	{ key: '__cases__', special: 'cases' },
	{
		key: 'learniq:absences',
		contribution: { app: 'learniq' },
		page: {
			id: 'absences',
			blocks: [{ type: 'collection', collection: 'parentExcuseRequests' }],
		},
	},
]

test('site: a link kept across the sign-in opens the page that shows its collection', () => {
	const store = storage()
	store.setItem(
		OPEN_STORAGE_KEY,
		JSON.stringify({
			app: 'learniq',
			collection: 'parentExcuseRequests',
			id: 'x1',
		}),
	)

	const entry = openRecordEntry(siteNav, {
		location: { hash: '', pathname: '/site', search: '' },
		history: null,
		storage: store,
	})

	assert.equal(entry.key, 'learniq:absences')
	assert.ok(
		store.map.has(OPEN_STORAGE_KEY),
		'kept until the page has selected the row',
	)
})

test('site: a link in the address is stripped, and one no page shows is forgotten', () => {
	const store = storage()
	const replaced = []
	const entry = openRecordEntry(siteNav, {
		location: {
			hash: '#open=learniq/elsewhere/x1',
			pathname: '/apps/portaliq/site',
			search: '?portal=wilgenboom',
		},
		history: { replaceState: (...args) => replaced.push(args) },
		storage: store,
	})

	assert.equal(entry, null)
	assert.deepEqual(replaced, [[null, '', '/apps/portaliq/site?portal=wilgenboom']])
	assert.equal(store.map.has(OPEN_STORAGE_KEY), false)
})

test("site: the contribution page selects the row from the resident's own rows, or says it is not there", () => {
	const page = readFileSync(
		new URL(
			'../src/site/pages/collections/ContributionPage.vue',
			import.meta.url,
		),
		'utf8',
	)
	assert.match(page, /openRecordState\(/)
	assert.match(page, /forgetOpenTarget\(sessionStore\(\)\)/)
	assert.match(
		page,
		/tr\('This record is not in your list, so nothing of it is shown\.'\)/,
	)
	const loader = readFileSync(
		new URL(
			'../src/site/pages/collections/collectionLoader.js',
			import.meta.url,
		),
		'utf8',
	)
	assert.match(
		loader,
		/rowFor\(loaded\.objects, target\.id\) \|\| target\.row \|\| null/,
	)
})

// list-row-opens-its-record-page: learniq's assessor overview lists
// eaSharedPortfolios; its record page eaShare is out of the menu.
const OVERVIEW = {
	key: 'learniq:eaHome',
	contribution: { app: 'learniq' },
	page: { id: 'eaHome', blocks: [{ type: 'collection', collection: 'eaSharedPortfolios' }] },
}
const SHARE = {
	key: 'learniq:eaShare',
	contribution: { app: 'learniq' },
	page: { id: 'eaShare', menu: false, record: { collection: 'eaSharedPortfolios' }, blocks: [{ type: 'collection', collection: 'eaSharedPortfolioEntries' }] },
}

test('a list row opens its collection\'s record page when that is another page of the app', () => {
	const nav = [OVERVIEW, SHARE]
	const target = { app: 'learniq', collection: 'eaSharedPortfolios' }
	assert.equal(recordPageForRow(nav, OVERVIEW, null, target), SHARE)
	assert.equal(recordPageForRow(nav, SHARE, null, target), null, 'on the record page itself the row opens there')
	assert.equal(recordPageForRow(nav, OVERVIEW, null, { app: 'dossiq', collection: 'eaSharedPortfolios' }), null, 'only a page of the same app')
	assert.equal(recordPageForRow(nav, OVERVIEW, null, { app: 'learniq', collection: 'eaExams' }), null, 'no record page: the row is only marked')
	const withDetail = { ...OVERVIEW, page: { ...OVERVIEW.page, blocks: [...OVERVIEW.page.blocks, { type: 'detail', collection: 'eaSharedPortfolios' }] } }
	assert.equal(recordPageForRow([withDetail, SHARE], withDetail, null, target), null, 'a page that shows the row in a detail block keeps it')
	const listing = { ...SHARE, page: { ...SHARE.page, blocks: [{ type: 'collection', collection: 'eaSharedPortfolios' }] } }
	assert.equal(recordPageForRow([OVERVIEW, listing], OVERVIEW, null, target), null, 'a page that also lists the collection is no record page to open')
	assert.equal(recordPageForRow(nav, null, OVERVIEW.page, target), SHARE, 'a page handed in without its entry')
})

// board zuidwaard/PtQuoteAccept: the quote's record page draws its facts with
// a detail block on the quote and lists its lines; the detail lists nothing.
test('a record page that draws its record with a detail block is still the record page', () => {
	const list = { key: 'pipelinq:quotes', contribution: { app: 'pipelinq' }, page: { id: 'quotes', blocks: [{ type: 'collection', collection: 'myQuotes' }] } }
	const quote = {
		key: 'pipelinq:quote',
		contribution: { app: 'pipelinq' },
		page: {
			id: 'quote',
			menu: false,
			record: { collection: 'myQuotes' },
			blocks: [
				{ type: 'detail', collection: 'myQuotes' },
				{ type: 'collection', collection: 'myQuoteLines', recordField: 'quote' },
			],
		},
	}
	assert.equal(opensAsRecordPage(quote, 'myQuotes'), true)
	assert.equal(recordPageForRow([list, quote], list, null, { app: 'pipelinq', collection: 'myQuotes' }), quote)
	const listing = { ...quote, page: { ...quote.page, blocks: [{ type: 'collection', collection: 'myQuotes' }] } }
	assert.equal(opensAsRecordPage(listing, 'myQuotes'), false, 'a list block on the collection still wins')
})

test('the page opens a chosen row on the other page\'s record route', () => {
	const source = readFileSync(new URL('../src/site/pages/collections/ContributionPage.vue', import.meta.url), 'utf8')
	const select = source.slice(source.indexOf('\t\tselect(collection, row) {'))
	assert.match(select, /recordPageForRow\(/)
	assert.match(select, /\$emit\(\s*'navigate',\s*`\$\{routeForNav\(elsewhere\)\}\/\$\{encodeURIComponent\(id\)\}`/)
	assert.ok(select.indexOf('return') < select.indexOf('this.selected = '), 'it navigates instead of marking')
})

// A block's heading may carry a link to another page (headLink), also one
// another app contributes: "Facturen" above a project's money.
test('headLinkEntry finds the page a heading links to, in this or another app', () => {
	const nav = [
		{
			key: 'planninq:clientProject',
			contribution: { app: 'planninq' },
			page: { id: 'clientProject', blocks: [] },
		},
		{
			key: 'shillinq:salesInvoices',
			contribution: { app: 'shillinq' },
			page: { id: 'salesInvoices', blocks: [] },
		},
	]
	const invoices = { label: 'Facturen', app: 'shillinq', page: 'salesInvoices' }
	const other = headLinkEntry(nav, { headLink: invoices }, 'planninq')
	assert.equal(other.label, 'Facturen')
	assert.equal(other.entry.key, 'shillinq:salesInvoices')
	const project = { label: 'Mijn project', page: 'clientProject' }
	const own = headLinkEntry(nav, { headLink: project }, 'planninq')
	assert.equal(own.entry.key, 'planninq:clientProject')
})

test('headLinkEntry draws no link without words, or to a page the resident is not offered', () => {
	const nav = [
		{
			key: 'shillinq:salesInvoices',
			contribution: { app: 'shillinq' },
			page: { id: 'salesInvoices' },
		},
	]
	const links = [
		undefined,
		{ label: ' ', app: 'shillinq', page: 'salesInvoices' },
		{ label: 'Facturen', app: 'shillinq', page: 'quotes' },
		{ label: 'Facturen', page: 'salesInvoices' },
	]
	for (const headLink of links) {
		assert.equal(headLinkEntry(nav, { headLink }, 'planninq'), null)
	}
})

test('a rows block draws its head link beside the heading and opens it in the site', () => {
	const rows = readFileSync(
		new URL('../src/site/components/mijn/DateRows.vue', import.meta.url),
		'utf8',
	)
	assert.match(rows, /data-testid="mijn-date-rows-head-link"/)
	assert.match(rows, /\$emit\('navigate', this\.headLink\.route\)/)
	const page = readFileSync(
		new URL('../src/site/pages/collections/ContributionPage.vue', import.meta.url),
		'utf8',
	)
	assert.match(page, /headLinkEntry\(/)
	assert.match(page, /props\.onNavigate/)
})

test("headLinkEntry speaks the visitor's language when the link declares it", () => {
	const nav = [
		{
			key: 'pipelinq:clientRequests',
			contribution: { app: 'pipelinq' },
			page: { id: 'tickets', blocks: [] },
		},
	]
	const block = {
		headLink: { label: 'Alle tickets', labels: { en: 'All tickets' }, page: 'tickets' },
	}
	assert.equal(headLinkEntry(nav, block, 'pipelinq', 'en')?.label, 'All tickets')
	assert.equal(headLinkEntry(nav, block, 'pipelinq', 'nl')?.label, 'Alle tickets')
	assert.equal(headLinkEntry(nav, block, 'pipelinq')?.label, 'Alle tickets')
})
