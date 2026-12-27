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

const open = (dueDate, lifecycleState = 'issued') => ({ dueDate, lifecycleState })

test('the earliest date of a field, as day and month in the page language', () => {
	const rows = [open('2027-02-05'), open('2027-01-05'), { dueDate: '' }, {}]
	assert.equal(earliestDayOf(rows, 'dueDate', 'nl'), '5 januari')
	assert.equal(earliestDayOf(rows, 'dueDate', 'en'), 'January 5')
	assert.equal(earliestDayOf([{ dueDate: 'nonsense' }], 'dueDate', 'nl'), '')
	assert.equal(earliestDayOf([], 'dueDate', 'nl'), '')
	assert.equal(earliestDayOf(null, 'dueDate', 'nl'), '')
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

test('only a heading with a state is handed the signed-in data', () => {
	assert.equal(statesHeading(placement('mc-docs-facturen-01')), true)
	assert.equal(statesHeading(placement('mc-docs-facturen-en-01')), true)
	assert.equal(
		statesHeading({ widgetKey: 'nlHeading', props: { text: 'x' } }),
		false,
	)
	assert.equal(
		statesHeading({ widgetKey: 'nlParagraph', props: { state: {} } }),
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
	const { loadSfc } = await import('./support/render-sfc.mjs')
	const component = await loadSfc('src/site/widgets/nlHeading/NlHeading.vue')
	const self = {
		mijn: null,
		stateClause: headingStateIn(clause, 'nl'),
		stateRows: 'untouched',
	}
	await component.methods.readState.call(self)
	assert.equal(self.stateRows, null)
})
