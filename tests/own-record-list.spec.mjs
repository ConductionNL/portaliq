/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The own-record list and the documents page of the Conduction client portal
 * (board conduction/PtDocuments 'Alle documenten', client-documents-overview
 * REQ-CDO-001, REQ-CDO-002).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import {
	authoredSources,
	recordRows,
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

test('mijn-conduction has a documents page in both languages over contracts and invoices only (REQ-CDO-002)', () => {
	const site = JSON.parse(
		readFileSync('lib/Settings/sites/mijn-conduction.json', 'utf8'),
	)
	const pages = site.pages.filter((entry) => entry.route === '/documenten')
	assert.deepEqual(pages.map((entry) => entry.locale).sort(), ['en', 'nl'])
	for (const page of pages) {
		const list = page.body.widgets.find(
			(widget) => widget.widgetKey === 'nlOwnRecordList',
		)
		assert.ok(list, `${page.locale} places the table`)
		assert.deepEqual(
			list.props.sources.map((source) => `${source.app}:${source.collection}`),
			['pipelinq:clientContracts', 'shillinq:salesInvoices'],
		)
		const folders = page.body.widgets.find(
			(widget) => widget.widgetKey === 'nlLinkList',
		)
		assert.deepEqual(
			folders.props.links.map((link) => link.href),
			[
				'/documenten',
				'/mijn/pipelinq/contracts',
				'/mijn/shillinq/salesInvoices',
			],
			'no folder without a source',
		)
		assert.equal(folders.props.links[0].current, true)
		assert.doesNotMatch(JSON.stringify(page), /—|SLA|Rapportages/)
	}
	const group = site.portal.residentMenu.groups.find(
		(entry) => entry.title === 'Documenten',
	)
	assert.ok(group.items.some((item) => item?.link === '/documenten'))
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
