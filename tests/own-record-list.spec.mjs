/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own-record list and the documents page of the Conduction client portal
 * (board conduction/PtDocuments 'Alle documenten', client-documents-overview
 * REQ-CDO-001 to REQ-CDO-005).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import strings from '../src/site/components/mijn/strings.js'
import {
	authoredSources,
	countedLede,
	emptyState,
	hasAmounts,
	headingIn,
	kindIn,
	recordCount,
	recordRows,
	rowLimit,
	rowsMatching,
	statusWithEnd,
	termText,
} from '../src/site/widgets/nlOwnRecordList/records.js'

const SOURCES = [
	{
		app: 'pipelinq',
		collection: 'clientContracts',
		folder: 'Contracten',
		folders: { en: 'Contracts' },
		title: 'title',
		meta: 'contractNumber',
		date: 'startDate',
		status: 'status',
		statuses: { active: { label: 'Lopend', labels: { en: 'Running' } } },
		href: '/mijn/pipelinq/contracts',
	},
	{
		app: 'shillinq',
		collection: 'salesInvoices',
		folder: 'Facturen',
		folders: { en: 'Invoices' },
		title: 'invoiceNumber',
		prefix: 'Factuur',
		prefixes: { en: 'Invoice' },
		date: 'invoiceDate',
		status: 'lifecycleState',
		statuses: { paid: 'Betaald' },
		href: 'javascript:alert(1)',
	},
	{ app: 'stackiq', collection: 'reports' },
	{ app: '', collection: 'x', title: 'name' },
	{ app: 'a', collection: 'b', title: 'nested.path' },
	null,
]

const STORE = {
	'pipelinq:clientContracts': [
		{
			id: 'c1',
			title: 'Hoofdovereenkomst',
			contractNumber: 'CON-2024-031',
			startDate: '2024-03-14',
			status: 'active',
		},
		{ id: 'c2', title: '', startDate: '2026-12-10' },
	],
	'shillinq:salesInvoices': [
		{
			id: 'i1',
			invoiceNumber: '2026-118',
			invoiceDate: '2026-12-01',
			lifecycleState: 'issued',
		},
		{
			id: 'i2',
			invoiceNumber: '2026-107',
			invoiceDate: '2026-11-01',
			lifecycleState: 'paid',
		},
		{ id: 'i3', invoiceNumber: '2026-001' },
	],
}

test('a source needs an app, a collection and a plain title field; labels follow the page language', () => {
	const nl = authoredSources(SOURCES, 'nl')
	assert.deepEqual(
		nl.map((source) => source.collection),
		['clientContracts', 'salesInvoices'],
	)
	assert.equal(nl[0].folder, 'Contracten')
	assert.equal(nl[0].statuses.active, 'Lopend')
	assert.equal(nl[1].href, '', 'an unsafe address is no link')
	const en = authoredSources(SOURCES, 'en')
	assert.equal(en[0].folder, 'Contracts')
	assert.equal(en[1].prefix, 'Invoice')
	assert.equal(en[0].statuses.active, 'Running')
	assert.deepEqual(authoredSources('nope'), [])
})

test('rows of several collections in one table, newest first, a row without a date last (REQ-CDO-001)', () => {
	const rows = recordRows(authoredSources(SOURCES, 'nl'), STORE, 'nl')
	assert.deepEqual(
		rows.map((row) => row.title),
		[
			'Factuur 2026-118',
			'Factuur 2026-107',
			'Hoofdovereenkomst',
			'Factuur 2026-001',
		],
		'a row without a title is left out',
	)
	assert.equal(rows[0].folder, 'Facturen')
	assert.equal(rows[2].meta, 'CON-2024-031')
	assert.equal(rows[2].date, '14 maart 2024')
	assert.equal(rows[2].href.length > 0, true)
	assert.equal(rows[2].route, '/mijn/pipelinq/contracts')
	assert.equal(
		rows[0].status,
		'',
		'a value without a label shows nothing, never the raw code',
	)
	assert.equal(rows[1].status, 'Betaald')
	assert.equal(
		new Set(rows.map((row) => row.key)).size,
		rows.length,
		'keys are unique',
	)
	assert.equal(
		recordRows(authoredSources(SOURCES, 'nl'), STORE, 'nl', 2).length,
		2,
		'the limit holds',
	)
})

test("a source the store has no rows for lists nothing, so another organisation's rows never appear", () => {
	const rows = recordRows(
		authoredSources(SOURCES, 'nl'),
		{
			'pipelinq:clientContracts': STORE['pipelinq:clientContracts'],
			'shillinq:salesInvoices': [],
		},
		'nl',
	)
	assert.deepEqual(
		rows.map((row) => row.title),
		['Hoofdovereenkomst'],
	)
	assert.deepEqual(recordRows(authoredSources(SOURCES, 'nl'), {}, 'nl'), [])
})

test('mijn-conduction has a documents page in both languages over contracts, their papers and invoices (REQ-CDO-002)', () => {
	const site = JSON.parse(
		readFileSync('lib/Settings/sites/mijn-conduction.json', 'utf8'),
	)
	const pages = site.pages.filter((entry) => entry.route === '/documenten')
	assert.deepEqual(pages.map((entry) => entry.locale).sort(), ['en', 'nl'])
	for (const page of pages) {
		const list = page.body.widgets.find(
			(widget) =>
				widget.widgetKey === 'nlOwnRecordList' && widget.id.endsWith('-all'),
		)
		assert.ok(list, `${page.locale} places the table`)
		assert.deepEqual(
			list.props.sources.map((source) =>
				[source.app, source.collection, source.documents]
					.filter(Boolean)
					.join(':'),
			),
			[
				'pipelinq:clientContracts:SLA',
				'pipelinq:clientContracts:Privacy',
				'pipelinq:clientContracts:Rapportages',
				'pipelinq:clientContracts',
				'filinq:signerSigningRequests',
				'shillinq:salesInvoices',
			],
			'the SLA, privacy and report papers on each contract, and the papers to sign, are sources of the same table (task 4, REQ-CSP-006)',
		)
		const folders = page.body.widgets.find(
			(widget) => widget.widgetKey === 'nlLinkList',
		)
		assert.deepEqual(
			folders.props.links.map((link) => link.href),
			[
				'/documenten',
				'/documenten/contracten',
				'/documenten/facturen',
				'/documenten/strippenkaarten',
				'/documenten/sla',
				'/documenten/privacy',
				'/documenten/rapportages',
			],
			'no folder without a source; each opens its own Documenten page (REQ-CDO-006, REQ-CDO-014)',
		)
		assert.equal(folders.props.links[0].current, true)
		assert.doesNotMatch(JSON.stringify(page), /—/)
	}
	const group = site.portal.residentMenu.groups.find(
		(entry) => entry.title === 'Documenten',
	)
	assert.ok(group.items.some((item) => item?.link === '/documenten'))
})

test('SLA, Privacy and Rapportages each open their own Documenten page listing only that folder (REQ-CDO-006)', () => {
	const site = JSON.parse(
		readFileSync('lib/Settings/sites/mijn-conduction.json', 'utf8'),
	)
	const folders = {
		sla: { group: 'SLA', nl: 'SLA', en: 'SLA' },
		privacy: { group: 'Privacy', nl: 'Privacy', en: 'Privacy' },
		rapportages: { group: 'Rapportages', nl: 'Rapportages', en: 'Reports' },
	}
	for (const [slug, folder] of Object.entries(folders)) {
		const pages = site.pages.filter(
			(entry) => entry.route === `/documenten/${slug}`,
		)
		assert.deepEqual(pages.map((entry) => entry.locale).sort(), ['en', 'nl'])
		for (const page of pages) {
			assert.equal(page.title, folder[page.locale])
			const widgets = page.body.widgets
			const list = widgets.find(
				(widget) => widget.widgetKey === 'nlOwnRecordList',
			)
			assert.deepEqual(
				list.props.sources.map((source) => [
					source.app,
					source.collection,
					source.documents,
				]),
				[['pipelinq', 'clientContracts', folder.group]],
				"only that folder's papers",
			)
			const links = widgets.find((widget) => widget.widgetKey === 'nlLinkList')
				.props.links
			assert.deepEqual(
				links.filter((link) => link.current).map((link) => link.href),
				[`/documenten/${slug}`],
				'the folder on screen is the only one marked',
			)
			assert.doesNotMatch(JSON.stringify(page), /—/)
		}
	}
	const ids = site.pages
		.filter((entry) =>
			[
				'/documenten/sla',
				'/documenten/privacy',
				'/documenten/rapportages',
			].includes(entry.route),
		)
		.flatMap((entry) => entry.body.widgets.map((widget) => widget.id))
	assert.equal(ids.length, 24)
	assert.equal(new Set(ids).size, ids.length, 'widget ids stay unique')
})

test('signed out the block shows a sign-in prompt; signed in it reads only the collections the visitor was handed', async () => {
	const { loadSfc, renderSfc } = await import('./support/render-sfc.mjs')
	const file = 'src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue'
	const html = await renderSfc(file, {
		label: 'Alle documenten',
		sources: SOURCES,
		mijn: null,
		signInRoutes: [{ mode: 'password', label: 'Inloggen', href: '/sign-in' }],
	})
	assert.match(html, /data-testid="mijn-sign-in-prompt"/)
	assert.doesNotMatch(html, /<table/)

	const read = []
	const mijn = {
		locale: 'nl',
		api: {
			async fetchCollection(collection) {
				read.push(collection.id)
				return STORE[`pipelinq:${collection.id}`] || null
			},
		},
		contributions: [
			{ app: 'pipelinq', collections: [{ id: 'clientContracts' }] },
		],
	}
	const component = await loadSfc(file)
	const self = { mijn, store: {}, loading: false, failed: false }
	self.signedIn = component.computed.signedIn.call(self)
	self.ownSources = authoredSources(SOURCES, 'nl')
	await component.methods.load.call(self)
	assert.deepEqual(
		read,
		['clientContracts'],
		'shillinq is not in the contributions, so it is not read',
	)
	assert.equal(self.failed, false)
	assert.equal(self.store['pipelinq:clientContracts'].length, 2)

	const rendered = await renderSfc(file, {
		label: 'Alle documenten',
		sources: SOURCES,
		mijn,
	})
	assert.match(rendered, /Alle documenten/)
})

test('the line under the heading counts every row, not only the shown ones, and is left out at zero (REQ-CDO-003)', () => {
	const sources = authoredSources(SOURCES, 'nl')
	assert.equal(
		recordCount(sources, STORE),
		4,
		'a row without a title is not counted',
	)
	assert.equal(
		recordRows(sources, STORE, 'nl', 2).length,
		2,
		'the table may show fewer',
	)
	assert.equal(
		countedLede(
			'{count} documenten, nieuwste eerst',
			recordCount(sources, STORE),
		),
		'4 documenten, nieuwste eerst',
	)
	assert.equal(countedLede('{count} documenten, nieuwste eerst', 0), '')
	assert.equal(
		countedLede(' Nieuwste eerst. ', 0),
		'Nieuwste eerst.',
		'a line without a count stays',
	)
	assert.equal(countedLede(null, 3), '')
	assert.equal(recordCount('nope', STORE), 0)
})

test('an empty table says the authored sentence and offers a safe action in the page language (REQ-CDO-003)', () => {
	const action = {
		label: 'Vraag een document aan',
		labels: { en: 'Ask for a document' },
		href: '/mijn/pipelinq/organisationRequests',
	}
	const nl = emptyState('Hier staan je contracten.', action, 'nl')
	assert.equal(nl.text, 'Hier staan je contracten.')
	assert.equal(nl.action.label, 'Vraag een document aan')
	assert.equal(nl.action.route, '/mijn/pipelinq/organisationRequests')
	const en = emptyState({ nl: 'Hier.', en: 'Here.' }, action, 'en')
	assert.equal(en.text, 'Here.')
	assert.equal(en.action.label, 'Ask for a document')
	assert.equal(
		emptyState('', { label: 'x', href: 'javascript:alert(1)' }).action,
		null,
		'an unsafe address offers nothing',
	)
	assert.deepEqual(emptyState(undefined, undefined), { text: '', action: null })
})

test('the documents page counts its documents and offers a ticket when it is empty, nl and en (REQ-CDO-003)', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const tables = site.pages
		.filter((page) => page.route === '/documenten')
		.map((page) => page.body.widgets.find((w) => w.id.endsWith('-all')))
	assert.equal(tables.length, 2)
	for (const table of tables) {
		assert.match(table.props.lede, /\{count\}/)
		assert.notEqual(table.props.empty, '')
		assert.equal(
			table.props.emptyAction.href,
			'/mijn/pipelinq/organisationRequests',
		)
	}
})

test('an invoice row carries its amount in euros; the column shows only when a row has one (REQ-CDO-004)', () => {
	const sources = authoredSources(
		[
			{
				...SOURCES[1],
				href: '/mijn/shillinq/salesInvoices',
				amount: 'grossAmount',
			},
		],
		'nl',
	)
	const store = {
		'shillinq:salesInvoices': [
			{
				id: 'i1',
				invoiceNumber: '2026-118',
				invoiceDate: '2026-12-01',
				grossAmount: 4840,
			},
			{ id: 'i2', invoiceNumber: '2026-107', invoiceDate: '2026-11-01' },
		],
	}
	const rows = recordRows(sources, store, 'nl')
	assert.match(rows[0].amount, /4\.840/)
	assert.match(rows[0].amount, /€/)
	assert.equal(rows[1].amount, '', 'no amount, no text')
	assert.equal(hasAmounts(rows), true)
	const contracts = recordRows(authoredSources(SOURCES, 'nl'), STORE, 'nl')
	assert.equal(
		hasAmounts(contracts),
		false,
		'a source without an amount field draws no column',
	)
	assert.equal(hasAmounts(null), false)
})

test('the documents page shows the three latest invoices with their amount above the table, nl and en (REQ-CDO-004)', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const cards = site.pages
		.filter((page) => page.route === '/documenten')
		.map((page) => page.body.widgets.find((w) => w.id.endsWith('-invoices')))
	assert.equal(cards.length, 2)
	for (const card of cards) {
		assert.equal(card.widgetKey, 'nlOwnRecordList')
		assert.equal(card.props.limit, 3)
		assert.deepEqual(
			card.props.sources.map((source) => [source.collection, source.amount]),
			[['salesInvoices', 'grossAmount']],
		)
	}
})

const SEARCHED = [
	{
		key: 'a',
		title: 'Hoofdovereenkomst',
		meta: 'CON-2024-018',
		folder: 'Contracten',
		status: 'Lopend',
	},
	{
		key: 'b',
		title: 'Factuur 2026-118',
		meta: '',
		folder: 'Facturen',
		status: 'Open',
	},
	{
		key: 'c',
		title: 'Factuur 2026-107',
		meta: '',
		folder: 'Facturen',
		status: 'Betaald',
	},
	{ key: 'd', title: 'Verwerkersovereenkomst', folder: 'Privé', status: '' },
]

// Scenario: a-search-keeps-the-documents-that-hold-every-word
test('a search keeps the rows that hold every word in title, note, folder or status (REQ-CDO-005)', () => {
	const keys = (query) => rowsMatching(SEARCHED, query).map((row) => row.key)
	assert.deepEqual(keys(''), ['a', 'b', 'c', 'd'])
	assert.deepEqual(keys('   '), ['a', 'b', 'c', 'd'])
	assert.deepEqual(keys(undefined), ['a', 'b', 'c', 'd'])
	assert.deepEqual(keys('factuur betaald'), ['c'])
	assert.deepEqual(keys('FACTUREN'), ['b', 'c'])
	assert.deepEqual(keys('con-2024'), ['a'])
	assert.deepEqual(keys('overeenkomst'), ['a', 'd'])
	assert.deepEqual(keys('prive'), ['d'])
	assert.deepEqual(rowsMatching(null, 'x'), [])
})

// Scenario: a-search-without-a-match-says-so
test('a search without a match keeps nothing and says so in every language (REQ-CDO-005)', () => {
	assert.deepEqual(rowsMatching(SEARCHED, 'offerte'), [])
	for (const lang of ['nl', 'en', 'fr', 'de']) {
		assert.ok(strings[lang]['Search documents'], lang)
		assert.ok(strings[lang]['No documents match your search.'], lang)
	}
	assert.equal(strings.nl['Search documents'], 'Zoek in documenten')
	const widget = readFileSync(
		new URL(
			'../src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue',
			import.meta.url,
		),
		'utf8',
	)
	assert.match(widget, /v-if="search && !searchFrom && allRows\.length > 0"/)
	assert.match(widget, /v-else-if="!loading && allRows\.length === 0"/)
	assert.equal(rowLimit(3), 3)
	assert.equal(rowLimit(500), 50)
	assert.equal(rowLimit('x'), 50)
})

test('the documents page searches its table, nl and en (REQ-CDO-005)', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const pages = site.pages.filter((page) => page.route === '/documenten')
	assert.equal(pages.length, 2)
	for (const page of pages) {
		const table = page.body.widgets.find((w) => w.id.endsWith('-all'))
		// The search stands in the head band and narrows this table (REQ-CDO-013).
		const field = page.body.widgets.find((w) => w.widgetKey === 'nlSearchField')
		assert.equal(table.props.searchFrom, table.id)
		assert.equal(field.props.target, table.id)
	}
})

test('a status may name its tone, drawn as a coloured mark beside the word; an unknown tone stays plain words (REQ-CDO-016)', () => {
	const [source] = authoredSources([
		{
			app: 'shillinq',
			collection: 'salesInvoices',
			title: 'invoiceNumber',
			status: 'lifecycleState',
			statuses: {
				paid: { label: 'Betaald', tone: 'success' },
				issued: { label: 'Open', tone: 'orange' },
				overdue: 'Te laat',
			},
		},
	])
	assert.deepEqual(source.tones, { paid: 'success' })
	const rows = recordRows([source], {
		'shillinq:salesInvoices': [
			{ id: 'a', invoiceNumber: 'CD-1', lifecycleState: 'paid' },
			{ id: 'b', invoiceNumber: 'CD-2', lifecycleState: 'issued' },
			{ id: 'c', invoiceNumber: 'CD-3', lifecycleState: 'overdue' },
		],
	})
	assert.deepEqual(
		rows.map((row) => [row.title, row.status, row.statusTone]).sort(),
		[
			['CD-1', 'Betaald', 'success'],
			['CD-2', 'Open', ''],
			['CD-3', 'Te laat', ''],
		],
	)
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const text = JSON.stringify(site)
	assert.ok(text.includes('"paid":{"tone":"success","label":"Betaald"'))
	assert.ok(text.includes('"issued":{"tone":"warning","label":"Open"'))
	const widget = readFileSync(
		new URL('../src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue', import.meta.url),
		'utf8',
	)
	const card = widget.slice(widget.indexOf('nl-own-record-list__card-status'))
	assert.ok(
		card.slice(0, 400).includes(':state="row.statusTone"'),
		'the card layout draws the tone badge too',
	)
})

test('on a phone each row reads as a card with its column names (board conduction/PtDocumentsPhone)', () => {
	const widget = readFileSync(
		new URL(
			'../src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue',
			import.meta.url,
		),
		'utf8',
	)
	for (const column of ['Folder', 'Date', 'Amount', 'Size', 'Status']) {
		assert.match(
			widget,
			new RegExp(`:data-label="tr\\('${column}'\\)"`),
			`the ${column} cell names its column for the card layout`,
		)
		for (const lang of ['nl', 'en', 'fr', 'de']) {
			assert.ok(strings[lang][column], `${lang} ${column}`)
		}
	}
	assert.match(widget, /container: nl-own-record-list \/ inline-size;/)
	const narrow = widget.split(
		'@container nl-own-record-list (max-width: 37.5rem)',
	)[1]
	assert.ok(narrow, 'a narrow-box rule exists')
	assert.match(narrow, /\.utrecht-table__header \{[^}]*clip-path: inset\(50%\)/)
	assert.match(narrow, /content: attr\(data-label\);/)
})

test('a source with an end field shows the term, start to end, and still sorts by the start (PtContracts)', () => {
	const sources = authoredSources([{ ...SOURCES[0], until: 'endDate' }], 'nl')
	const store = {
		'pipelinq:clientContracts': [
			{
				id: 'c1',
				title: 'Beheer',
				startDate: '2026-01-01',
				endDate: '2026-12-31',
			},
			{ id: 'c2', title: 'Hosting', startDate: '2026-03-01' },
		],
	}
	const rows = recordRows(sources, store, 'nl')
	assert.equal(rows[0].title, 'Hosting', 'newest start first')
	assert.doesNotMatch(rows[0].date, /–/, 'no end, no term')
	assert.match(rows[1].date, /2026 – .*2026/)
	assert.equal(termText('', ''), '')
	assert.equal(termText('1 jan', ''), '1 jan')
	assert.equal(termText('', '31 dec'), '– 31 dec')
	assert.equal(authoredSources(SOURCES, 'nl')[0].until, '')
})

test('the contracts page shows each contract with its term and its price, nl and en (PtContracts)', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const pages = site.pages.filter(
		(page) => page.route === '/documenten/contracten',
	)
	assert.equal(pages.length, 2)
	for (const page of pages) {
		const contracts = page.body.widgets
			.filter((widget) => widget.widgetKey === 'nlOwnRecordList')
			.flatMap((widget) => widget.props.sources)
			.filter((source) => source.collection === 'clientContracts')
		assert.equal(contracts.length, 1, page.locale)
		assert.equal(contracts[0].until, 'endDate')
		assert.equal(contracts[0].amount, 'valuePerInterval')
		assert.match(contracts[0].statuses.expiring.label, /\{until\}/)
		assert.match(contracts[0].statuses.expiring.labels.en, /\{until\}/)
	}
})

test('a status label may name the end date, and drops the placeholder when a row has none (PtContracts)', () => {
	assert.equal(
		statusWithEnd('Eindigt {until}', '31 dec 2026'),
		'Eindigt 31 dec 2026',
	)
	assert.equal(statusWithEnd('Eindigt {until}', ''), 'Eindigt')
	assert.equal(statusWithEnd('Lopend', '31 dec 2026'), 'Lopend')
	const sources = authoredSources(
		[
			{
				...SOURCES[0],
				until: 'endDate',
				statuses: { expiring: { label: 'Eindigt {until}' } },
			},
		],
		'nl',
	)
	const rows = recordRows(
		sources,
		{
			'pipelinq:clientContracts': [
				{
					id: 'c1',
					title: 'Beheer',
					status: 'expiring',
					startDate: '2026-01-01',
					endDate: '2026-12-31',
				},
			],
		},
		'nl',
	)
	assert.match(rows[0].status, /^Eindigt .*2026$/)
})

test('a source may name the file type of its rows; anything else shows no badge (REQ-CDO-009)', () => {
	assert.equal(kindIn('pdf'), 'PDF')
	assert.equal(kindIn(' XLSX '), 'XLSX')
	assert.equal(kindIn('<b>pdf</b>'), '')
	assert.equal(kindIn('TOOLONGX'), '')
	assert.equal(kindIn(42), '')
	const [withKind, without] = authoredSources([
		{
			app: 'pipelinq',
			collection: 'clientContracts',
			title: 'title',
			kind: 'pdf',
		},
		{ app: 'shillinq', collection: 'salesInvoices', title: 'invoiceNumber' },
	])
	assert.equal(withKind.kind, 'PDF')
	assert.equal(without.kind, '')
	const rows = recordRows([withKind, without], {
		'pipelinq:clientContracts': [{ id: 'c1', title: 'Contract' }],
		'shillinq:salesInvoices': [{ id: 'i1', invoiceNumber: 'CD-1' }],
	})
	assert.deepEqual(rows.map((row) => [row.title, row.kind]).sort(), [
		['CD-1', ''],
		['Contract', 'PDF'],
	])
})

test('every documents source of mijn-conduction names its file type (REQ-CDO-009)', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const kinds = JSON.stringify(site).match(/"kind":"PDF"/g) || []
	// 22 sources on main, plus filinq's papers to sign in four lists and in the
	// overview's "Te tekenen" list (client-support-contract REQ-CSP-006).
	assert.equal(kinds.length, 27)
})

test('the heading follows the page language and falls back to the Dutch label', () => {
	assert.equal(headingIn({ label: 'Te tekenen', labels: { en: 'To sign' } }, 'en'), 'To sign')
	assert.equal(headingIn({ label: 'Te tekenen', labels: { en: 'To sign' } }, 'nl'), 'Te tekenen')
	assert.equal(headingIn({ label: 'Te tekenen', labels: null }, 'en'), 'Te tekenen')
	assert.equal(headingIn({ label: 'Te tekenen', labels: { en: '' } }, 'en'), 'Te tekenen')
})
