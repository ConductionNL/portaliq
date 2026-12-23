#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// greeting-status-line.spec.mjs: the greeting says a status line from the
// client's own rows (greeting-status-line, board conduction/PtHome): each
// clause says the state of its first rule that holds for its number, in
// closed sentences; a clause it cannot read says nothing.
//
// Usage:
//   node --test tests/greeting-status-line.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	statusLineIn,
	statusLineOf,
	statusLineSources,
} from '../src/site/components/mijn/statusLine.js'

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
					from: 99.5,
					state: 'je omgeving draait',
					states: { en: 'your environment is running' },
				},
				{ below: 99.5, state: 'je omgeving had een storing' },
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
					from: 1,
					below: 2,
					state: 'één ticket wacht op je antwoord',
					states: { en: 'one ticket waits for your answer' },
				},
				{ from: 2, state: '{count} tickets wachten op je antwoord' },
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
					from: 1,
					below: 2,
					state: 'één factuur vervalt deze maand',
					states: { en: 'one invoice falls due this month' },
				},
				{ from: 2, state: '{count} facturen vervallen deze maand' },
			],
		},
	],
]

const rows = {
	'stackiq:availability': [{ uptimePercent: 99.97 }, { uptimePercent: 99.95 }],
	'pipelinq:clientRequests': [{ status: 'awaiting_customer' }, { status: 'open' }],
	'shillinq:salesInvoices': [
		{ lifecycleState: 'issued', dueDate: '2026-12-20' },
		{ lifecycleState: 'issued', dueDate: '2027-01-15' },
		{ lifecycleState: 'paid', dueDate: '2026-12-05' },
	],
}

const december = new Date('2026-12-14T09:00:00')

test('the status line says what the rows hold, in sentences, "Eén" at a sentence start', () => {
	const sentences = statusLineIn(statusLine, 'nl')
	assert.equal(statusLineSources(sentences).length, 3)
	assert.equal(
		statusLineOf(sentences, { rowsBySource: rows, locale: 'nl', now: december }),
		'Je omgeving draait. Eén ticket wacht op je antwoord en één factuur vervalt deze maand.',
	)
	assert.equal(
		statusLineOf(statusLineIn(statusLine, 'en'), {
			rowsBySource: rows,
			locale: 'en',
			now: december,
		}),
		'Your environment is running. One ticket waits for your answer and one invoice falls due this month.',
	)
})

test('a lower uptime says the other rule', () => {
	const low = { ...rows, 'stackiq:availability': [{ uptimePercent: 98 }] }
	assert.match(
		statusLineOf(statusLineIn(statusLine, 'nl'), {
			rowsBySource: low,
			locale: 'nl',
			now: december,
		}),
		/^Je omgeving had een storing\. /,
	)
})

test('the status line counts with {count} and leaves out what it cannot say', () => {
	const sentences = statusLineIn(statusLine, 'nl')
	const some = {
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
		statusLineOf(sentences, { rowsBySource: some, locale: 'nl', now: december }),
		'2 tickets wachten op je antwoord.',
	)
	assert.equal(
		statusLineOf(sentences, { rowsBySource: {}, locale: 'nl', now: december }),
		'',
	)
})

test('clauses without a source or a rule are left out', () => {
	assert.deepEqual(
		statusLineIn(
			[
				[{ source: { app: 'a' }, when: [{ state: 'x' }] }],
				'x',
				[{ source: { app: 'a', collection: 'b' }, when: [] }],
			],
			'nl',
		),
		[],
	)
})
