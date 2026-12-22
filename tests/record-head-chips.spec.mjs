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
import { filledHead, recordHeadFor } from '../src/site/lib/recordHead.js'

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
