// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtTicket: an open ticket carries its status, priority and
// app as chips over the title, and the ticket list draws no "Open een naam"
// hint. Configuration over the generic record head.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-show-several-chips-over-the-title

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { chipLook, filledHead, recordHeadFor } from '../src/site/lib/recordHead.js'

const portal = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
		'utf8',
	),
).portal

const head = recordHeadFor(portal.recordHeads, {
	app: 'pipelinq',
	collection: 'clientRequests',
})

const ticket = {
	reference: 'T-2026-0412',
	status: 'in_progress',
	priority: 'high',
	category: 'Pipelinq',
}

test('an open ticket shows status, priority and app as chips', () => {
	assert.deepEqual(filledHead(head, ticket, 'nl').badges, [
		'In behandeling',
		'P2',
		'Pipelinq',
	])
	assert.deepEqual(filledHead(head, ticket, 'en').badges, [
		'In progress',
		'P2',
		'Pipelinq',
	])
})

test('an empty field draws no chip and an unworded value shows as it is', () => {
	const drawn = filledHead(
		head,
		{ ...ticket, status: 'parked', category: '' },
		'nl',
	)
	assert.deepEqual(drawn.badges, ['parked', 'P2'])
	assert.equal(drawn.badge, 'parked', 'the first chip stays the badge')
})

test('a head with one badgeField keeps its one chip', () => {
	const drawn = filledHead(
		{ collection: 'mijnZaken', badgeField: 'statusPublicLabel' },
		{ statusPublicLabel: 'In behandeling' },
		'nl',
	)
	assert.deepEqual(drawn.badges, ['In behandeling'])
	assert.equal(drawn.badge, 'In behandeling')
})

test('the ticket list draws no hint', () => {
	assert.equal(head.hint, false)
})

test('the ticket head names no reference beside its chips: the trail already ends in it (board conduction/PtTicket)', () => {
	assert.equal(head.meta ?? '', '')
	assert.equal(head.trailCurrent, '{reference}')
})

test('every chip names its field and stored value beside its words', () => {
	assert.deepEqual(
		filledHead(head, { ...ticket, status: 'awaiting_customer' }, 'nl').chips,
		[
			{ field: 'status', value: 'awaiting_customer', text: 'Wacht op jou' },
			{ field: 'priority', value: 'high', text: 'P2' },
			{ field: 'category', value: 'Pipelinq', text: 'Pipelinq' },
		],
	)
})

test('a chip takes its colours per value and its look per field from the tokens', () => {
	const look = chipLook({ field: 'status', value: 'awaiting_customer' })
	assert.equal(
		look['--pq-chip-tone'],
		'var(--nldesign-website-record-badge-awaiting-customer-color, var(--nldesign-website-table-badge-awaiting-customer-color, currentColor))',
	)
	assert.equal(
		look['--pq-chip-text'],
		'var(--nldesign-website-record-badge-awaiting-customer-text-color, var(--pq-chip-default-text))',
	)
	assert.equal(
		look['--pq-chip-border-width'],
		'var(--nldesign-website-record-badge-status-border-width, var(--pq-chip-default-border-width))',
	)
	assert.equal(
		look['--pq-chip-mark-size'],
		'var(--nldesign-website-record-badge-status-mark-size, var(--pq-chip-default-mark-size))',
	)
})

test('a chip look names only token-safe parts', () => {
	const look = chipLook({ field: 'x"; }', value: 'A b/C' })
	for (const value of Object.values(look)) {
		assert.match(value, /^var\(--[a-z0-9-]+, /)
	}
	assert.match(look['--pq-chip-tone'], /record-badge-a-b-c-color/)
})

test('board conduction/PtTicket: the status reads without a pill, priority and app in an outlined mono pill, the app without a mark', () => {
	const tokens = portal.tokens
	assert.equal(tokens['--nldesign-website-record-badge-border-width'], '1px')
	assert.equal(tokens['--nldesign-website-record-badge-border-radius'], '999px')
	assert.equal(tokens['--nldesign-website-record-badge-text-transform'], 'uppercase')
	assert.equal(tokens['--nldesign-website-record-badge-status-border-width'], '0')
	assert.equal(tokens['--nldesign-website-record-badge-status-text-transform'], 'none')
	assert.equal(tokens['--nldesign-website-record-badge-category-mark-size'], '0')
	assert.equal(tokens['--nldesign-website-record-badge-high-text-color'], '#833307')
	assert.equal(tokens['--nldesign-website-record-badge-awaiting-customer-color'], '#c64e0b')
})
