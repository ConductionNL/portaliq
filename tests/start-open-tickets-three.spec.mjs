/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Board commonground/PtStart: the "Open tickets" card draws three tickets and
 * an "Alle tickets" link beside its heading; the rest is one click away. The
 * mijn-commonground overview limits that block to three, so a client with
 * four open tickets sees the board's card, not a longer list.
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const site = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
		'utf8',
	),
)

const openTickets = site.portal.overview.find(
	(block) =>
		block.type === 'collection'
		&& block.app === 'pipelinq'
		&& block.collection === 'clientRequests',
)

test('the start page lists three open tickets, as the board draws', () => {
	assert.ok(openTickets, 'the overview has an open tickets block')
	assert.equal(openTickets.limit, 3)
})

test('the rest of the tickets is behind "Alle tickets"', () => {
	assert.equal(openTickets.headLink?.label, 'Alle tickets')
	assert.equal(openTickets.headLink?.page, 'organisationRequests')
})
