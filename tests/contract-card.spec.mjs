// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board commonground/PtInvoices: beside the invoices sits "Je contract", the
// facts of the organisation's own contract (package, its lines, amount per month, term, since,
// purchase order, data location). Configuration over the generic block notes
// and the own-facts widget; the widget learns to write an amount and a day
// in the page language, and a label per language.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { asideNotesFor, lineParts } from '../src/site/components/mijn/blockNotes.js'
import {
	authoredFacts,
	factItems,
	listItems,
	renderedFact,
} from '../src/site/widgets/nlOwnFacts/facts.js'

const portal = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
		'utf8',
	),
).portal

const invoices = {
	app: 'shillinq',
	blocks: [{ type: 'collection', collection: 'salesInvoices' }],
}

const plain = (text) => text.replace(/\s/gu, ' ')

const contract = {
	id: 'c-1',
	contractNumber: 'CG-2026-0133',
	title: 'Gemeente',
	valuePerInterval: 1340,
	lineItems: [
		{ description: 'Licenties pakket Gemeente', quantity: 420, unitValue: 3 },
		{ description: '2 TB extra opslag', quantity: 1, unitValue: 80 },
	],
	billingInterval: 'monthly',
	startDate: '2026-03-03',
	endDate: '',
	purchaseOrderNumber: 'NW-2026-0133',
}

test('a fact writes an amount and a day in the page language', () => {
	assert.equal(plain(renderedFact(1340, 'currency', 'nl')), '€ 1.340,00')
	assert.equal(renderedFact('1340', 'currency', 'en'), '€1,340.00')
	assert.equal(renderedFact('2026-03-03', 'date', 'nl'), '3 maart 2026')
	assert.equal(renderedFact('2026-03-03', 'date', 'en'), '3 March 2026')
	assert.equal(renderedFact('geen getal', 'currency', 'nl'), 'geen getal')
	assert.equal(renderedFact('geen dag', 'date', 'nl'), 'geen dag')
	assert.equal(renderedFact('', 'date', 'nl'), '', 'an empty value stays empty')
	assert.equal(renderedFact(null, 'currency', 'nl'), '')
})

test('a fact takes the label of the page language and only a known render', () => {
	const fields = [
		{ field: 'a', label: 'Sinds', labels: { en: 'Since' }, render: 'date' },
		{ field: 'b', label: 'Kop', render: 'javascript' },
		{ field: 'c', labels: { en: '  ' } },
	]
	const nl = authoredFacts(fields, 'nl')
	const en = authoredFacts(fields, 'en-GB')
	assert.deepEqual(
		nl.map((fact) => [fact.label, fact.render]),
		[
			['Sinds', 'date'],
			['Kop', ''],
			['c', ''],
		],
	)
	assert.deepEqual(
		en.map((fact) => fact.label),
		['Since', 'Kop', 'c'],
		'a language without its own label keeps label, else the field',
	)
})

test('a fact writes its suffix in the page language after a value', () => {
	const facts = [
		{
			field: 'amount',
			render: 'currency',
			suffix: 'zonder btw',
			suffixes: { en: 'excl. VAT' },
		},
	]
	assert.equal(
		plain(
			factItems({ amount: 1340 }, authoredFacts(facts, 'nl'), 'nl')[0].value,
		),
		'€ 1.340,00 zonder btw',
	)
	assert.equal(
		factItems({ amount: 1340 }, authoredFacts(facts, 'en'), 'en')[0].value,
		'€1,340.00 excl. VAT',
	)
	assert.deepEqual(
		factItems({ amount: '' }, authoredFacts(facts, 'nl'), 'nl'),
		[],
		'an empty value draws no row, so no lone suffix',
	)
})

test('a list fact draws one row per item, its count before its amount', () => {
	const [fact] = authoredFacts(
		[
			{
				field: 'lines',
				itemLabel: 'name',
				itemCount: 'count',
				itemAmount: 'price',
			},
		],
		'nl',
	)
	const row = {
		lines: [
			{ name: 'Licenties', count: 420, price: 3 },
			{ name: 'Opslag', count: 1, price: 80 },
			{ name: 'Uren', count: 1250 },
			{ name: '', count: 2, price: 5 },
			{ name: 'Leeg' },
			'geen item',
		],
	}
	assert.deepEqual(
		factItems(row, [fact], 'nl').map((item) => [
			item.key,
			item.label,
			plain(item.value),
		]),
		[
			['lines-0', 'Licenties', '420 × € 3,00 = € 1.260,00'],
			['lines-1', 'Opslag', '€ 80,00'],
			['lines-2', 'Uren', '1.250'],
		],
		'an item without a label or a value is left out',
	)
	assert.equal(
		plain(factItems(row, [fact], 'en')[0].value),
		'420 × €3.00 = €1,260.00',
	)
	assert.deepEqual(
		factItems({ lines: 'geen lijst' }, [fact], 'nl'),
		[],
		'a value that is not a list draws nothing',
	)
	assert.deepEqual(listItems(undefined, fact, 'nl'), [])
})

test('a list item with a count and an amount states its total, in whole cents', () => {
	const [fact] = authoredFacts(
		[
			{
				field: 'lines',
				itemLabel: 'name',
				itemCount: 'count',
				itemAmount: 'price',
			},
		],
		'nl',
	)
	const values = (lines, locale = 'nl') =>
		factItems({ lines }, [fact], locale).map((item) => plain(item.value))
	assert.deepEqual(values([{ name: 'Licenties', count: 420, price: 3.1 }]), [
		'420 × € 3,10 = € 1.302,00',
	])
	assert.deepEqual(
		values([{ name: 'Licenties', count: '3', price: '0.1' }]),
		['3 × € 0,10 = € 0,30'],
		'numbers written as text count, and the total has no float tail',
	)
	assert.deepEqual(values([{ name: 'Opslag', count: 1, price: 80 }], 'en'), [
		'€80.00',
	])
})

test('Mijn commonground.nu puts the contract beside the invoices (board commonground/PtInvoices)', () => {
	for (const locale of ['nl', 'en']) {
		const notes = asideNotesFor(portal.blockNotes, invoices, locale)
		assert.deepEqual(
			notes.map((note) => note.title),
			locale === 'nl'
				? ['Je contract', 'Factuuradres']
				: ['Your contract', 'Billing address'],
		)
		const [note] = notes
		assert.equal(
			note.text,
			locale === 'nl'
				? 'Je pakket en wat het per maand kost. [Pakket wijzigen](/bestellen)'
				: 'Your package and what it costs per month. [Change package](/bestellen)',
		)
		assert.deepEqual(
			lineParts(note.text).filter((part) => part.route),
			[
				{
					text: locale === 'nl' ? 'Pakket wijzigen' : 'Change package',
					route: '/bestellen',
				},
			],
			'the contract card opens the order page (REQ-CPO-008, board commonground/PtInvoices "Pakket wijzigen")',
		)
		assert.equal(note.widget.widgetKey, 'nlOwnFacts')
		assert.equal(note.widget.props.app, 'pipelinq')
		assert.equal(note.widget.props.collection, 'clientContracts')
		assert.equal(note.route, '/mijn/pipelinq/contracts')
		assert.equal(
			note.label,
			locale === 'nl' ? 'Contract en afspraken' : 'Contract and agreements',
			'a link written as {label, route} draws',
		)
	}

	const own = portal.blockNotes.find((note) => note.collection === 'salesInvoices')
	const nl = factItems(
		contract,
		authoredFacts(own.widget[0].props.fields, 'nl'),
		'nl',
	)
	assert.deepEqual(
		nl.map((item) => [item.label, plain(item.value)]),
		[
			['Pakket', 'Gemeente'],
			['Licenties pakket Gemeente', '420 × € 3,00 = € 1.260,00'],
			['2 TB extra opslag', '€ 80,00'],
			['Per maand', '€ 1.340,00 zonder btw'],
			['Looptijd', 'per maand, opzegbaar per maand'],
			['Sinds', '3 maart 2026'],
			['Inkoopnummer', 'NW-2026-0133'],
		],
		"the board's facts; Data waits for the environment row",
	)
	const withEnvironment = factItems(
		contract,
		authoredFacts(own.widget[0].props.fields, 'nl'),
		'nl',
		{ rows: { 'stackiq:clientEnvironments': [{ hostingLocation: 'NL' }] } },
	)
	assert.deepEqual(withEnvironment.at(-1).label, 'Data')
	assert.deepEqual(withEnvironment.at(-1).value, 'Nederland')
	const en = factItems(
		contract,
		authoredFacts(own.widget[0].props.fields, 'en'),
		'en',
	)
	assert.deepEqual(
		en.map((item) => item.label),
		[
			'Package',
			'Licenties pakket Gemeente',
			'2 TB extra opslag',
			'Per month',
			'Term',
			'Since',
			'Purchase order',
		],
	)
	assert.equal(own.translations.en.label, 'Contract and agreements')
})

test('Mijn commonground.nu puts the billing address beside the invoices (board commonground/PtInvoices)', () => {
	for (const locale of ['nl', 'en']) {
		const [, note] = asideNotesFor(portal.blockNotes, invoices, locale)
		assert.equal(
			note.title,
			locale === 'nl' ? 'Factuuradres' : 'Billing address',
		)
		assert.equal(
			note.text,
			locale === 'nl'
				? 'Hier sturen we je facturen heen.'
				: 'This is where we send your invoices.',
		)
		assert.equal(note.widget.widgetKey, 'nlOwnFacts')
		assert.equal(note.widget.props.app, 'pipelinq')
		assert.equal(note.widget.props.collection, 'clientOrganisation')
		assert.equal(note.tone, 'tint', 'the billing address is the tinted card')
	}
	assert.equal(
		portal.tokens['--nldesign-website-note-tint-background'],
		'#fef3d7',
		'commonground tints the card pale yellow',
	)

	const own = portal.blockNotes.filter(
		(note) => note.collection === 'salesInvoices',
	)[1]
	const organisation = {
		id: 'org-1',
		name: 'Gemeente Noorderwaard',
		address: 'Postbus 100, 9400 AA Noorderwaard',
		email: 'crediteuren@noorderwaard.nl',
	}
	assert.deepEqual(
		factItems(
			organisation,
			authoredFacts(own.widget[0].props.fields, 'nl'),
			'nl',
		).map((item) => [item.label, item.value]),
		[
			['Organisatie', 'Gemeente Noorderwaard'],
			['Adres', 'Postbus 100, 9400 AA Noorderwaard'],
			['E-mail', 'crediteuren@noorderwaard.nl'],
		],
	)
	assert.deepEqual(
		authoredFacts(own.widget[0].props.fields, 'en').map((fact) => fact.label),
		['Organisation', 'Address', 'Email'],
	)
})
