// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board commonground/PtStart "Contract en facturen": beside the contract's
// facts the card reads "Laatste factuur  december 2026  Betaald", the newest
// invoice of another app's collection, and "Verwerkersovereenkomst  getekend
// 3 mrt 2026".
//
// @spec openspec/changes/fact-from-second-source/specs/client-environment-status/spec.md#requirement-a-fact-may-be-read-from-the-newest-row-of-a-second-collection

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	authoredFacts,
	factChip,
	factItems,
	factSources,
	newestRow,
	renderedFact,
	sourceKey,
} from '../src/site/widgets/nlOwnFacts/facts.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const contract = {
	title: 'Gemeente, 420 licenties',
	valuePerInterval: 1340,
	processingAgreementSignedOn: '2026-03-03',
}

const invoices = [
	{ invoiceDate: '2026-11-01', lifecycleState: 'paid' },
	{ invoiceDate: '2026-12-01', lifecycleState: 'paid' },
	{ invoiceDate: '2026-10-01', lifecycleState: 'overdue' },
]

const salesInvoices = {
	id: 'salesInvoices',
	fieldConfigs: {
		lifecycleState: { valueLabels: { paid: 'Betaald', overdue: 'Te laat' } },
	},
}

const fields = [
	{ field: 'title', label: 'Pakket' },
	{
		field: 'invoiceDate',
		label: 'Laatste factuur',
		labels: { en: 'Latest invoice' },
		render: 'month',
		from: { app: 'shillinq', collection: 'salesInvoices' },
		chip: 'lifecycleState',
		chipTones: { paid: 'success', overdue: 'error' },
	},
	{
		field: 'processingAgreementSignedOn',
		label: 'Verwerkersovereenkomst',
		render: 'shortDate',
		prefix: 'getekend',
		prefixes: { en: 'signed' },
	},
]

const key = 'shillinq:salesInvoices'

test('a fact keeps its second source, its chip and its prefix', () => {
	const [, latest, agreement] = authoredFacts(fields, 'nl')
	assert.deepEqual(latest.from, { app: 'shillinq', collection: 'salesInvoices' })
	assert.equal(latest.chip, 'lifecycleState')
	assert.deepEqual(latest.chipTones, { paid: 'success', overdue: 'error' })
	assert.equal(latest.render, 'month')
	assert.equal(agreement.prefix, 'getekend')
	assert.equal(authoredFacts(fields, 'en')[2].prefix, 'signed')
	assert.equal(
		authoredFacts([{ field: 'x', from: { app: 'shillinq' } }])[0].from,
		null,
	)
	assert.deepEqual(factSources(authoredFacts(fields)), [
		{ app: 'shillinq', collection: 'salesInvoices' },
	])
	assert.equal(sourceKey({ app: 'shillinq', collection: 'salesInvoices' }), key)
})

test('the newest row is the one whose field is the latest', () => {
	assert.equal(newestRow(invoices, 'invoiceDate').invoiceDate, '2026-12-01')
	assert.equal(newestRow([], 'invoiceDate'), null)
	assert.equal(newestRow(null, 'invoiceDate'), null)
	assert.equal(
		newestRow([{}, { invoiceDate: '2026-01-01' }], 'invoiceDate').invoiceDate,
		'2026-01-01',
	)
})

test('a month and a short day read as the board writes them', () => {
	assert.equal(renderedFact('2026-12-01', 'month', 'nl'), 'december 2026')
	assert.equal(renderedFact('2026-12-01', 'month', 'en'), 'December 2026')
	assert.equal(renderedFact('2026-03-03', 'shortDate', 'nl'), '3 mrt 2026')
	assert.equal(renderedFact('not a day', 'month', 'nl'), 'not a day')
})

test('the card reads the newest invoice with its chip beside the contract', () => {
	const items = factItems(contract, authoredFacts(fields, 'nl'), 'nl', {
		rows: { [key]: invoices },
		collections: { [key]: salesInvoices },
	})
	assert.deepEqual(
		items.map((item) => [item.label, item.value]),
		[
			['Pakket', 'Gemeente, 420 licenties'],
			['Laatste factuur', 'december 2026'],
			['Verwerkersovereenkomst', 'getekend 3 mrt 2026'],
		],
	)
	assert.deepEqual(items[1].chip, { text: 'Betaald', tone: 'success' })
	assert.equal(items[1].slot, true)
	assert.equal(items[2].chip, undefined)
})

test('while the second source is unknown its fact draws nothing', () => {
	const items = factItems(contract, authoredFacts(fields, 'nl'), 'nl')
	assert.deepEqual(
		items.map((item) => item.label),
		['Pakket', 'Verwerkersovereenkomst'],
	)
})

test('a chip without words or a tone keeps the value and the neutral tone', () => {
	const fact = { chip: 'lifecycleState', chipTones: { paid: 'loud' } }
	assert.deepEqual(factChip({ lifecycleState: 'paid' }, fact), {
		text: 'paid',
		tone: 'neutral',
	})
	assert.equal(factChip({}, fact), null)
	assert.equal(factChip({ lifecycleState: 'paid' }, {}), null)
})

test('a chip takes the fact\'s own words for the page language over the collection\'s', () => {
	const fact = {
		chip: 'lifecycleState',
		chipTones: { paid: 'success' },
		valueLabels: { paid: 'Paid' },
	}
	assert.deepEqual(
		factChip({ lifecycleState: 'paid' }, fact, salesInvoices),
		{ text: 'Paid', tone: 'success' },
	)
	assert.equal(
		factChip({ lifecycleState: 'overdue' }, fact, salesInvoices).text,
		'Te laat',
	)
})

test('mijn-commonground words the latest invoice chip in English', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const facts = site.portal.overview.find(
		(block) => block.widget?.widgetKey === 'nlOwnFacts',
	)
	const latest = facts.widget.props.fields.find((f) => f.label === 'Laatste factuur')
	for (const state of Object.keys(latest.chipTones)) {
		assert.ok(latest.valueLabelsByLanguage.en[state], state)
	}
})

test('the widget reads each second source and draws the chip as a data badge', () => {
	const widget = read('src/site/widgets/nlOwnFacts/NlOwnFacts.vue')
	assert.match(widget, /factSources\(this\.facts\)/)
	assert.match(widget, /await ownRows\(this\.mijn, collection\)/)
	assert.match(widget, /<DataBadge\s+v-if="item\.chip"/)
})

test('mijn-commonground names the newest invoice on its contract card', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const facts = site.portal.overview.find(
		(block) => block.widget?.widgetKey === 'nlOwnFacts',
	)
	const latest = facts.widget.props.fields.find(
		(f) => f.label === 'Laatste factuur',
	)
	assert.deepEqual(latest.from, { app: 'shillinq', collection: 'salesInvoices' })
	assert.equal(latest.chip, 'lifecycleState')
	assert.deepEqual(
		facts.widget.props.fields.map((f) => f.label),
		['Pakket', 'Per maand', 'Laatste factuur', 'Verwerkersovereenkomst'],
	)
})
