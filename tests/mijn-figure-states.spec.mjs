#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// mijn-figure-states.spec.mjs: a key figure names its state from its own
// rows (figure-state-from-data, board conduction/PtHome): the first
// `stateWhen` rule that holds names the state and its tone; without one the
// figure's own `state` and `stateTone` stand; an empty figure shows none.
//
// Usage:
//   node --test tests/mijn-figure-states.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { figureShownOf, figuresIn } from '../src/site/components/mijn/figures.js'
import {
	figureNumberOf,
	ruleStateOf,
	stateRulesIn,
} from '../src/site/components/mijn/figureStates.js'

const tickets = [
	{ status: 'open', agreement: { state: 'on-track' } },
	{ status: 'awaiting_customer', agreement: { state: 'at-risk' } },
	{ status: 'closed', agreement: { state: 'breached' } },
]

const ticketFigure = {
	key: 'tickets',
	label: 'Tickets',
	stateWhen: [
		{
			state: 'Buiten afspraak',
			states: { en: 'Outside agreement' },
			tone: 'warning',
			some: { field: 'agreement.state', in: ['breached'] },
		},
		{ state: 'Binnen afspraak', tone: 'info', atLeast: 1 },
	],
	source: {
		app: 'pipelinq',
		collection: 'clientRequests',
		where: { field: 'status', in: ['open', 'awaiting_customer'] },
	},
}

/**
 * @param {object} declared A declared figure.
 * @param {Array<object>|string|null} rows The source's rows.
 * @param {string} [locale] The page language.
 * @return {object} The figure as shown.
 */
function shown(declared, rows, locale = 'nl') {
	const [figure] = figuresIn([declared], locale)
	return figureShownOf(figure, {
		rowsBySource: { [`${figure.source.app}:${figure.source.collection}`]: rows },
		locale,
	})
}

test('a rule tests only the rows the figure counts', () => {
	// The breached ticket is closed, so the open ones are within the agreement.
	const figure = shown(ticketFigure, tickets)
	assert.equal(figure.value, '2')
	assert.equal(figure.state, 'Binnen afspraak')
	assert.equal(figure.stateTone, 'info')
})

test('the first rule that holds names the state, in the page language', () => {
	const late = [...tickets, { status: 'open', agreement: { state: 'breached' } }]
	const figure = shown(ticketFigure, late, 'en')
	assert.equal(figure.state, 'Outside agreement')
	assert.equal(figure.stateTone, 'warning')
})

test('without a rule that holds the figure keeps its own state and tone', () => {
	const declared = { ...ticketFigure, state: 'Rustig', stateTone: 'neutral' }
	const figure = shown(declared, [{ status: 'closed' }])
	assert.equal(figure.value, '0')
	assert.equal(figure.state, 'Rustig')
	assert.equal(figure.stateTone, 'neutral')
})

test('an empty figure shows no state', () => {
	for (const rows of [null, 'failed']) {
		const figure = shown(ticketFigure, rows)
		assert.equal(figure.known, false)
		assert.equal(figure.state, '')
		assert.equal(figure.stateTone, '')
	}
})

test('a bound tests the folded number: the mean uptime', () => {
	const uptime = {
		label: 'Omgeving',
		stateWhen: [
			{ state: 'Alles werkt', tone: 'success', atLeast: 99.5 },
			{ state: 'Let op', tone: 'attention' },
		],
		source: {
			app: 'stackiq',
			collection: 'availability',
			field: 'uptimePercent',
			aggregate: 'mean',
			decimals: 2,
			suffix: '%',
		},
	}
	assert.equal(
		shown(uptime, [{ uptimePercent: 99.98 }, { uptimePercent: 99.94 }]).state,
		'Alles werkt',
	)
	assert.equal(
		shown(uptime, [{ uptimePercent: 99.9 }, { uptimePercent: 98 }]).state,
		'Let op',
	)
})

test('the number behind a figure: count, sum, mean, first field, none for a date', () => {
	const rows = [{ n: 2 }, { n: '4' }, { n: 'x' }]
	assert.equal(figureNumberOf({ field: '' }, rows), 3)
	assert.equal(figureNumberOf({ field: 'n', aggregate: 'sum' }, rows), 6)
	assert.equal(figureNumberOf({ field: 'n', aggregate: 'mean' }, rows), 3)
	assert.equal(figureNumberOf({ field: 'n', aggregate: '' }, rows), 2)
	assert.equal(figureNumberOf({ field: 'n', aggregate: 'soonest' }, rows), null)
	assert.equal(
		figureNumberOf({ field: 'n', aggregate: 'sum' }, [{ n: 'x' }]),
		null,
	)
})

test('rules without a state or of an unknown shape are left out; a bound needs a number', () => {
	const rules = stateRulesIn(
		[{ tone: 'success' }, 'x', { state: 'Open', tone: 'loud', atLeast: '1' }],
		'nl',
	)
	assert.deepEqual(rules, [
		{ state: 'Open', tone: '', atLeast: null, atMost: null, some: null },
	])
	const bound = stateRulesIn([{ state: 'Hoog', atLeast: 1 }], 'nl')
	assert.equal(
		ruleStateOf(bound, {
			source: { field: 'd', aggregate: 'soonest' },
			rows: [{ d: '2026-12-18' }],
		}),
		null,
	)
	assert.equal(ruleStateOf([], { source: { field: '' }, rows: [] }), null)
})

// The status line under the greeting (board conduction/PtHome).
const statusLine = [
	[
		{
			source: {
				app: 'stackiq',
				collection: 'availability',
				field: 'uptimePercent',
				aggregate: 'mean',
			},
			when: [
				{
					text: 'je omgeving draait',
					texts: { en: 'your environment is running' },
					atLeast: 99.5,
				},
				{ text: 'je omgeving had storing', atLeast: 0 },
			],
		},
	],
	[
		{
			source: {
				app: 'pipelinq',
				collection: 'clientRequests',
				where: { field: 'status', in: ['awaiting_customer'] },
			},
			when: [
				{
					text: 'één ticket wacht op je antwoord',
					texts: { en: 'one ticket waits for your answer' },
					atLeast: 1,
					atMost: 1,
				},
				{ text: '{count} tickets wachten op je antwoord', atLeast: 2 },
			],
		},
		{
			source: {
				app: 'shillinq',
				collection: 'salesInvoices',
				where: { field: 'lifecycleState', in: ['issued', 'overdue'] },
			},
			inMonth: 'dueDate',
			when: [
				{
					text: 'één factuur vervalt deze maand',
					texts: { en: 'one invoice falls due this month' },
					atLeast: 1,
					atMost: 1,
				},
				{ text: '{count} facturen vervallen deze maand', atLeast: 2 },
			],
		},
	],
]

const statusRows = {
	'stackiq:availability': [{ uptimePercent: 99.97 }, { uptimePercent: 99.95 }],
	'pipelinq:clientRequests': [{ status: 'awaiting_customer' }, { status: 'open' }],
	'shillinq:salesInvoices': [
		{ lifecycleState: 'issued', dueDate: '2026-12-20' },
		{ lifecycleState: 'issued', dueDate: '2027-01-15' },
		{ lifecycleState: 'paid', dueDate: '2026-12-05' },
	],
}

const december = new Date('2026-12-14T09:00:00')

test('the status line says what the rows hold, in sentences, "Eén" at a sentence start', async () => {
	const { statusLineIn, statusLineOf, statusLineSources } =
		await import('../src/site/components/mijn/statusLine.js')
	const sentences = statusLineIn(statusLine, 'nl')
	assert.equal(statusLineSources(sentences).length, 3)
	assert.equal(
		statusLineOf(sentences, {
			rowsBySource: statusRows,
			locale: 'nl',
			now: december,
		}),
		'Je omgeving draait. Eén ticket wacht op je antwoord en één factuur vervalt deze maand.',
	)
	assert.equal(
		statusLineOf(statusLineIn(statusLine, 'en'), {
			rowsBySource: statusRows,
			locale: 'en',
			now: december,
		}),
		'Your environment is running. One ticket waits for your answer and one invoice falls due this month.',
	)
})

test('the status line counts with {count} and leaves out what it cannot say', async () => {
	const { statusLineIn, statusLineOf } =
		await import('../src/site/components/mijn/statusLine.js')
	const sentences = statusLineIn(statusLine, 'nl')
	const rows = {
		'stackiq:availability': 'failed',
		'pipelinq:clientRequests': [
			{ status: 'awaiting_customer' },
			{ status: 'awaiting_customer' },
		],
		'shillinq:salesInvoices': [
			{ lifecycleState: 'issued', dueDate: '2027-02-01' },
		],
	}
	assert.equal(
		statusLineOf(sentences, { rowsBySource: rows, locale: 'nl', now: december }),
		'2 tickets wachten op je antwoord.',
	)
	assert.equal(
		statusLineOf(sentences, { rowsBySource: {}, locale: 'nl', now: december }),
		'',
	)
	assert.deepEqual(
		statusLineIn(
			[
				[{ source: { app: 'a' }, when: [{ text: 'x' }] }],
				'x',
				[{ source: { app: 'a', collection: 'b' }, when: [] }],
			],
			'nl',
		),
		[],
	)
})
