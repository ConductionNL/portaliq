#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// timeline-lifecycle.spec.mjs: a portal draws a record's timeline as a
// lifecycle (board conduction/PtTicket 'Tijdlijn'): oldest first, the newest
// step current, the steps still to come after it with 'nog niet'.
//
// Usage:
//   node --test tests/timeline-lifecycle.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { lifecycleOf } from '../src/site/components/collections/timeline.js'
import { withBlockLayout } from '../src/site/lib/blockLayout.js'

const ENTRIES = [
	{
		id: 'status-1',
		occurredAt: '2026-12-09T11:34:00Z',
		message: 'In behandeling',
	},
	{ id: 'status-0', occurredAt: '2026-12-09T11:20:00Z', message: 'Ontvangen' },
	{ id: 'status-2', occurredAt: '2026-12-21T16:12:00Z', message: 'Wacht op jou' },
]

test('oldest first, the newest current, the steps to come after it', () => {
	const steps = lifecycleOf(ENTRIES, {
		oldestFirst: true,
		upcoming: ['Oplossing', 'Gesloten'],
		notYet: 'nog niet',
	})
	assert.deepEqual(
		steps.map((step) => [step.message, step.state, step.notYet || '']),
		[
			['Ontvangen', 'done', ''],
			['In behandeling', 'done', ''],
			['Wacht op jou', 'current', ''],
			['Oplossing', 'upcoming', 'nog niet'],
			['Gesloten', 'upcoming', 'nog niet'],
		],
	)
})

test('a step already among the entries is not drawn twice', () => {
	const steps = lifecycleOf(ENTRIES, {
		oldestFirst: true,
		upcoming: ['ontvangen', 'Gesloten'],
	})
	assert.deepEqual(
		steps.map((step) => step.message),
		['Ontvangen', 'In behandeling', 'Wacht op jou', 'Gesloten'],
	)
})

test('without the keys the history stays newest first, without states', () => {
	const steps = lifecycleOf(ENTRIES)
	assert.deepEqual(
		steps.map((step) => step.message),
		['Wacht op jou', 'In behandeling', 'Ontvangen'],
	)
	assert.equal(
		steps.some((step) => 'state' in step),
		false,
	)
})

test('the portal layout gives a timeline block its steps in the page language', () => {
	const page = {
		id: 'organisationRequests',
		blocks: [{ type: 'timeline', collection: 'clientRequests' }],
	}
	const layout = [
		{
			type: 'timeline',
			collection: 'clientRequests',
			app: 'pipelinq',
			oldestFirst: true,
			upcoming: [
				{ label: 'Oplossing', labels: { en: 'Solution' } },
				{ label: '' },
				'Gesloten',
			],
			notYet: 'nog niet',
			notYets: { en: 'not yet' },
		},
	]
	const nl = withBlockLayout(page, layout, 'pipelinq', 'nl').blocks[0]
	assert.equal(nl.oldestFirst, true)
	assert.deepEqual(nl.upcoming, ['Oplossing'])
	assert.equal(nl.notYet, 'nog niet')
	const en = withBlockLayout(page, layout, 'pipelinq', 'en').blocks[0]
	assert.deepEqual(en.upcoming, ['Solution'])
	assert.equal(en.notYet, 'not yet')
})
