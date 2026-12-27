#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// collection-lead.spec.mjs: a collection may lead its table with a sentence,
// board zuidwaard/PtInvoices ("Eén factuur staat open: € 185 ..." above Facturen).
//
// Usage:
//   node --test tests/collection-lead.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { collectionLead } from '../src/site/components/collections/lead.js'
import { renderSfc } from './support/render-sfc.mjs'

const collection = {
	id: 'salesInvoices',
	columns: [
		{ field: 'invoiceNumber', label: 'Factuur', render: 'text' },
		{ field: 'grossAmount', label: 'Bedrag', render: 'currency' },
	],
	lead: {
		where: { field: 'lifecycleState', values: ['issued', 'overdue'] },
		one: 'Eén factuur staat open: {grossAmount:currency}, factuur {invoiceNumber}.',
		many: '{count} facturen staan open.',
	},
}
const open = {
	id: 'a',
	invoiceNumber: 'VF-2026-0318',
	grossAmount: 185,
	lifecycleState: 'issued',
}
const paid = {
	id: 'b',
	invoiceNumber: 'VF-2026-0288',
	grossAmount: 6560,
	lifecycleState: 'paid',
}
const late = {
	id: 'c',
	invoiceNumber: 'VF-2026-0301',
	grossAmount: 40,
	lifecycleState: 'overdue',
}
const nl = { locale: 'nl-NL', t: (key) => key }
function euro(n) {
	return new Intl.NumberFormat('nl-NL', {
		style: 'currency',
		currency: 'EUR',
	}).format(n)
}

test('one matching row fills the one sentence from that row', () => {
	assert.equal(
		collectionLead(collection, [open, paid], nl),
		`Eén factuur staat open: ${euro(185)}, factuur VF-2026-0318.`,
	)
})

test('more matching rows read their count', () => {
	assert.equal(
		collectionLead(collection, [open, paid, late], nl),
		'2 facturen staan open.',
	)
})

test('a list of leads says each sentence with something to say, in order (board conduction/PtTickets)', () => {
	const tickets = {
		id: 'clientRequests',
		lead: [
			{
				where: {
					field: 'status',
					values: ['new', 'in_progress', 'waiting_customer'],
				},
				one: '1 open.',
				many: '{count} open.',
			},
			{
				where: { field: 'status', values: ['waiting_customer'] },
				one: '1 wacht op je antwoord.',
				many: '{count} wachten op je antwoord.',
			},
		],
	}
	const rows = [
		{ status: 'new' },
		{ status: 'in_progress' },
		{ status: 'waiting_customer' },
		{ status: 'resolved' },
	]
	assert.equal(
		collectionLead(tickets, rows, nl),
		'3 open. 1 wacht op je antwoord.',
	)
	assert.equal(collectionLead(tickets, rows.slice(0, 2), nl), '2 open.')
	assert.equal(collectionLead(tickets, [{ status: 'resolved' }], nl), '')
})

test('a none sentence speaks when rows exist and none match all conditions (board conduction/PtTickets)', () => {
	const tickets = {
		lead: [
			{
				where: { field: 'status', values: ['new', 'awaiting_customer'] },
				many: '{count} open.',
			},
			{
				where: [
					{ field: 'status', values: ['new', 'awaiting_customer'] },
					{ field: 'agreement.state', values: ['breached'] },
				],
				none: 'Alles binnen de afgesproken tijd.',
				one: '1 ticket buiten de afgesproken tijd.',
			},
		],
	}
	const onTrack = [
		{ status: 'new', agreement: { state: 'on-track' } },
		{ status: 'awaiting_customer', agreement: { state: 'at-risk' } },
		{ status: 'resolved', agreement: { state: 'breached' } },
	]
	assert.equal(
		collectionLead(tickets, onTrack, nl),
		'2 open. Alles binnen de afgesproken tijd.',
	)
	const late = [...onTrack, { status: 'new', agreement: { state: 'breached' } }]
	assert.equal(
		collectionLead(tickets, late, nl),
		'3 open. 1 ticket buiten de afgesproken tijd.',
	)
	assert.equal(collectionLead(tickets, [], nl), '')
})

test('no matching row, no lead, a missing text or an empty place say nothing', () => {
	assert.equal(collectionLead(collection, [paid], nl), '')
	assert.equal(collectionLead({ ...collection, lead: undefined }, [open], nl), '')
	assert.equal(
		collectionLead(
			{ ...collection, lead: { ...collection.lead, many: undefined } },
			[open, late],
			nl,
		),
		'',
	)
	assert.equal(
		collectionLead(collection, [{ ...open, grossAmount: null }], nl),
		'',
	)
})

test('the site table opens with the lead', async () => {
	const html = await renderSfc(
		'src/site/components/collections/CollectionTable.vue',
		{
			collection,
			objects: [open, paid],
			loading: false,
			t: (key) => key,
			locale: 'nl-NL',
		},
	)
	assert.equal(
		(html.match(/data-testid="collection-table-lead"/g) || []).length,
		1,
	)
	assert.match(html, /factuur VF-2026-0318/)
	const none = await renderSfc(
		'src/site/components/collections/CollectionTable.vue',
		{
			collection,
			objects: [paid],
			loading: false,
			t: (key) => key,
			locale: 'nl-NL',
		},
	)
	assert.doesNotMatch(none, /collection-table-lead/)
})

test('an average lead says the mean time between two moments of this month (board conduction/PtHome)', async () => {
	const { collectionLead: lead } =
		await import('../src/site/components/collections/lead.js')
	const today = new Date('2026-12-20T12:00:00Z')
	const tickets = {
		lead: [
			{
				where: { field: 'status', values: ['open'] },
				one: '1 open.',
				many: '{count} open.',
			},
			{
				average: { from: 'occurredAt', to: 'firstResponseAt' },
				since: { field: 'occurredAt', period: 'month' },
				text: 'Reactietijd deze maand: {average}.',
			},
		],
	}
	const rows = [
		{
			status: 'open',
			occurredAt: '2026-12-02T09:00:00Z',
			firstResponseAt: '2026-12-02T10:00:00Z',
		},
		{
			status: 'resolved',
			occurredAt: '2026-12-03T09:00:00Z',
			firstResponseAt: '2026-12-03T11:20:00Z',
		},
		{ status: 'open', occurredAt: '2026-12-04T09:00:00Z' },
		{
			status: 'resolved',
			occurredAt: '2026-11-03T09:00:00Z',
			firstResponseAt: '2026-11-05T09:00:00Z',
		},
	]
	assert.equal(
		lead(tickets, rows, { ...nl, today }),
		'2 open. Reactietijd deze maand: 1u 40.',
	)
	assert.equal(
		lead(tickets, rows, { locale: 'en', t: (key) => key, today }),
		'2 open. Reactietijd deze maand: 1h 40.',
	)
	// No row of this month holds both moments: the sentence is left out.
	assert.equal(lead(tickets, rows.slice(2), { ...nl, today }), '1 open.')
})

test('a block lead stands for its collection lead, in the page language (board conduction/PtHome)', async () => {
	const { blockLead } = await import('../src/site/components/collections/lead.js')
	const nlLead = [{ many: '{count} open,' }]
	const enLead = [
		{ many: '{count} open,' },
		{ average: { from: 'a', to: 'b' }, text: 'Reply time: {average}.' },
	]
	assert.equal(blockLead({ lead: nlLead, leads: { en: enLead } }, 'nl'), nlLead)
	assert.equal(blockLead({ lead: nlLead, leads: { en: enLead } }, 'en-GB'), enLead)
	assert.equal(blockLead({ lead: true }, 'nl'), null)
	// An empty list is a lead that says nothing: board commonground/PtStart's
	// "Open tickets" has no counted line above its rows.
	const { collectionLead } = await import('../src/site/components/collections/lead.js')
	const silent = blockLead({ lead: [] }, 'en')
	assert.deepEqual(silent, [])
	assert.equal(
		collectionLead({ lead: silent }, [{ status: 'open' }], { locale: 'en', t: (key) => key }),
		'',
	)
	assert.equal(blockLead(null, 'nl'), null)
})
