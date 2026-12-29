// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtInvoices: the invoices page's heading is said from the
// client's own open invoices ("Eén factuur open, betaal voor 5 januari"). A
// status-line clause may name the earliest date of its rows as {earliest},
// and a heading may carry such a clause as its `state`.
//
// @spec openspec/changes/invoices-lead/specs/site-mijn-omgeving/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	earliestDayOf,
	headingStateIn,
	headingStateOf,
} from '../src/site/components/mijn/statusLine.js'
import { statesHeading } from '../src/site/lib/blockProps.js'
import ownStateMixin, { openedState } from '../src/site/widgets/ownStateMixin.js'

const site = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
		'utf8',
	),
)

/**
 * @param {string} id A placement id.
 * @return {object} The placement on mijn-conduction.
 */
function placement(id) {
	for (const page of site.pages || []) {
		const found = (page.body?.widgets || []).find((widget) => widget.id === id)
		if (found) {
			return found
		}
	}
	throw new Error(`no placement ${id}`)
}

const clause = placement('mc-docs-facturen-01').props.state

/**
 * Run the mixin's read with a stand-in `this` that carries its helper.
 *
 * @param {object} self The stand-in component.
 * @return {Promise<void>}
 */
function readStateOf(self) {
	self.declaredStateCollection =
		ownStateMixin.methods.declaredStateCollection.bind(self)
	return ownStateMixin.methods.readState.call(self)
}

const open = (dueDate, lifecycleState = 'issued') => ({ dueDate, lifecycleState })

test('the earliest date of a field, as day and month in the page language', () => {
	const rows = [open('2027-02-05'), open('2027-01-05'), { dueDate: '' }, {}]
	assert.equal(
		earliestDayOf(rows, { field: 'dueDate', locale: 'nl' }),
		'5 januari',
	)
	assert.equal(
		earliestDayOf(rows, { field: 'dueDate', locale: 'en' }),
		'January 5',
	)
	assert.equal(
		earliestDayOf([{ dueDate: 'nonsense' }], { field: 'dueDate', locale: 'nl' }),
		'',
	)
	assert.equal(earliestDayOf([], { field: 'dueDate', locale: 'nl' }), '')
	assert.equal(earliestDayOf(null, { field: 'dueDate', locale: 'nl' }), '')
})

test('one open invoice says when to pay it; paid ones do not count', () => {
	const nl = headingStateIn(clause, 'nl')
	const rowsBySource = {
		'shillinq:salesInvoices': [open('2027-01-05'), open('2026-12-05', 'paid')],
	}
	assert.equal(
		headingStateOf(nl, { rowsBySource, locale: 'nl' }),
		'één factuur open, betaal voor 5 januari',
	)
	assert.equal(
		headingStateOf(headingStateIn(clause, 'en'), { rowsBySource, locale: 'en' }),
		'one invoice open, pay by January 5',
	)
})

test('several open invoices name their count and the first day to pay', () => {
	const rowsBySource = {
		'shillinq:salesInvoices': [
			open('2027-01-20'),
			open('2026-12-30', 'overdue'),
			open('2027-01-05'),
		],
	}
	assert.equal(
		headingStateOf(headingStateIn(clause, 'nl'), { rowsBySource, locale: 'nl' }),
		'3 facturen open, betaal de eerste voor 30 december',
	)
})

test('no open invoice, unknown rows or a missing day say what they can', () => {
	const nl = headingStateIn(clause, 'nl')
	assert.equal(
		headingStateOf(nl, {
			rowsBySource: { 'shillinq:salesInvoices': [open('2026-12-05', 'paid')] },
			locale: 'nl',
		}),
		'geen factuur open',
	)
	assert.equal(headingStateOf(nl, { rowsBySource: {}, locale: 'nl' }), '')
	assert.equal(
		headingStateOf(nl, {
			rowsBySource: { 'shillinq:salesInvoices': [open('')] },
			locale: 'nl',
		}),
		'',
		'a state that names a day it cannot know says nothing',
	)
})

test('only a heading or paragraph with a state is handed the signed-in data', () => {
	assert.equal(statesHeading(placement('mc-docs-facturen-01')), true)
	assert.equal(statesHeading(placement('mc-docs-facturen-en-01')), true)
	assert.equal(
		statesHeading({ widgetKey: 'nlHeading', props: { text: 'x' } }),
		false,
	)
	assert.equal(
		statesHeading({ widgetKey: 'nlLinkList', props: { state: {} } }),
		false,
	)
	assert.equal(statesHeading(null), false)
})

test('the heading reads the state when its rows are known, else its text', async () => {
	const { loadSfc, renderComponent } = await import('./support/render-sfc.mjs')
	const component = await loadSfc('src/site/widgets/nlHeading/NlHeading.vue')
	const props = {
		...placement('mc-docs-facturen-01').props,
		mijn: { locale: 'nl' },
	}
	const before = await renderComponent(component, props)
	assert.match(before, />\s*Facturen\s*</u)

	const known = {
		...component,
		data() {
			return {
				stateRows: { 'shillinq:salesInvoices': [open('2027-01-05')] },
			}
		},
	}
	const after = await renderComponent(known, props)
	assert.match(
		after,
		/<h1[^>]*>\s*Eén factuur open, betaal voor 5 januari\s*<\/h1>/u,
	)
})

test('signed out the heading reads nothing and keeps its text', async () => {
	const self = {
		mijn: null,
		stateClause: headingStateIn(clause, 'nl'),
		stateRows: 'untouched',
	}
	await readStateOf(self)
	assert.equal(self.stateRows, null)
})

const term = placement('mc-docs-facturen-02').props.state

test('the payment term line says the agreed term against the standard', () => {
	const said = (days, locale = 'nl') =>
		headingStateOf(headingStateIn(term, locale), {
			rowsBySource: { 'shillinq:myBilling': [{ paymentTermDays: days }] },
			locale,
		})
	assert.equal(
		said(30),
		'je betaaltermijn is 30 dagen, zo afgesproken in je contract. De standaard bij Conduction is 14 dagen.',
	)
	assert.equal(
		said(14),
		'je betaaltermijn is 14 dagen, de standaard bij Conduction.',
	)
	assert.equal(
		said(30, 'en'),
		"your payment term is 30 days, as agreed in your contract. Conduction's standard is 14 days.",
	)
	assert.equal(said(undefined), '', 'no term, no line: the authored text stays')
})

test('a said state opens a sentence', () => {
	assert.equal(openedState('één factuur open'), 'Eén factuur open')
	assert.equal(openedState('je betaaltermijn'), 'Je betaaltermijn')
	assert.equal(openedState('one invoice'), 'One invoice')
	assert.equal(openedState(''), '')
	assert.equal(openedState(null), '')
})

test('the paragraph reads the payment term when known, else its text', async () => {
	const { loadSfc, renderComponent } = await import('./support/render-sfc.mjs')
	const component = await loadSfc('src/site/widgets/nlParagraph/NlParagraph.vue')
	const props = {
		...placement('mc-docs-facturen-02').props,
		mijn: { locale: 'nl' },
	}
	const before = await renderComponent(component, props)
	assert.match(before, /Elke factuur, nieuwste eerst/u)
	const known = {
		...component,
		data() {
			return { stateRows: { 'shillinq:myBilling': [{ paymentTermDays: 30 }] } }
		},
	}
	const after = await renderComponent(known, props)
	assert.match(
		after,
		/Je betaaltermijn is 30 dagen, zo afgesproken in je contract\./u,
	)
	assert.equal(statesHeading(placement('mc-docs-facturen-02')), true)
})

test('signed in the state reads only a collection the visitor was handed', async () => {
	const read = []
	const mijn = {
		locale: 'nl',
		api: {
			async fetchCollection(collection) {
				read.push(collection.id)
				return [open('2027-01-05')]
			},
		},
		contributions: [{ app: 'shillinq', collections: [{ id: 'salesInvoices' }] }],
	}
	const self = { mijn, stateClause: headingStateIn(clause, 'nl'), stateRows: null }
	await readStateOf(self)
	assert.deepEqual(read, ['salesInvoices'])
	assert.equal(self.stateRows['shillinq:salesInvoices'].length, 1)

	const other = {
		mijn: { ...mijn, contributions: [{ app: 'pipelinq', collections: [] }] },
		stateClause: headingStateIn(clause, 'nl'),
		stateRows: 'untouched',
	}
	await readStateOf(other)
	assert.equal(other.stateRows, null)
	assert.deepEqual(read, ['salesInvoices'], 'an undeclared collection is not read')
})

test("the yearly total sums this year's invoices without VAT", () => {
	const total = placement('mc-docs-facturen-total').props.state
	const now = new Date('2026-12-27T10:00:00Z')
	const rowsBySource = {
		'shillinq:salesInvoices': [
			{ invoiceDate: '2026-12-06', netAmount: 3490, lifecycleState: 'issued' },
			{ invoiceDate: '2026-11-05', netAmount: 3490, lifecycleState: 'paid' },
			{ invoiceDate: '2025-12-05', netAmount: 9999, lifecycleState: 'paid' },
			{ invoiceDate: '2026-10-01', netAmount: 500, lifecycleState: 'draft' },
		],
	}
	const said = (locale) =>
		headingStateOf(headingStateIn(total, locale), { rowsBySource, locale, now })
	assert.equal(
		said('nl').replace(/\s/gu, ' '),
		'facturen 2026 · totaal € 6.980,00 zonder btw',
	)
	assert.equal(
		said('en').replace(/\s/gu, ' '),
		'invoices 2026 · total € 6,980.00 excl. VAT',
	)
	assert.equal(
		headingStateOf(headingStateIn(total, 'nl'), {
			rowsBySource: { 'shillinq:salesInvoices': [] },
			locale: 'nl',
			now,
		}),
		'',
		'no invoice this year, no total: the authored text stays',
	)
	assert.equal(statesHeading(placement('mc-docs-facturen-total')), true)
})

test('an invoice dated 1 January counts in its own year in every zone', async () => {
	const { execFileSync } = await import('node:child_process')
	const script = `
		import { headingStateIn, headingStateOf } from './src/site/components/mijn/statusLine.js'
		const clause = { source: { app: 'a', collection: 'c', field: 'n', aggregate: 'sum' }, inYear: 'd', when: [{ from: 0.01, state: '{count}' }] }
		const rows = { 'a:c': [{ d: '2027-01-01', n: 5 }, { d: '2026-12-31', n: 7 }] }
		process.stdout.write(headingStateOf(headingStateIn(clause, 'nl'), { rowsBySource: rows, locale: 'nl', now: new Date(2027, 0, 15) }))
	`
	for (const zone of ['UTC', 'America/Los_Angeles', 'Pacific/Auckland']) {
		const said = execFileSync(
			process.execPath,
			['--input-type=module', '-e', script],
			{
				cwd: new URL('..', import.meta.url),
				env: { ...process.env, TZ: zone },
			},
		).toString()
		assert.equal(
			said,
			'5',
			`${zone}: only the invoice of 1 January 2027 counts in 2027`,
		)
	}
})
