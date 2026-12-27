// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The ticket page matches board conduction/PtTicket: the timeline stands in
// a card and the head has an overflow menu of the portal's own links.
//
// @spec openspec/changes/ticket-page-matches-board/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { headLinks } from '../src/site/lib/recordHead.js'
import { withBlockLayout } from '../src/site/lib/blockLayout.js'

const PAGE = {
	id: 'tickets',
	blocks: [{ type: 'timeline', collection: 'clientRequests' }],
}

test('a timeline block takes card from the layout, only as true', () => {
	const on = withBlockLayout(
		PAGE,
		[{ type: 'timeline', collection: 'clientRequests', card: true }],
		'pipelinq',
		'nl',
	)
	assert.equal(on.blocks[0].card, true)
	const off = withBlockLayout(
		PAGE,
		[{ type: 'timeline', collection: 'clientRequests', card: 'yes' }],
		'pipelinq',
		'nl',
	)
	assert.equal(off.blocks[0].card, undefined)
})

test('the head menu is the in-site links in the page language', () => {
	const head = {
		menu: [
			{
				label: 'Alle tickets',
				labels: { en: 'All tickets' },
				route: '/mijn/pipelinq/organisationRequests',
			},
			{ label: 'Weg', route: 'https://example.com' },
		],
	}
	assert.deepEqual(headLinks(head, 'menu', 'en'), [
		{ label: 'All tickets', route: '/mijn/pipelinq/organisationRequests' },
	])
	assert.deepEqual(headLinks(head, 'menu', 'nl'), [
		{ label: 'Alle tickets', route: '/mijn/pipelinq/organisationRequests' },
	])
	assert.deepEqual(headLinks({}, 'menu', 'nl'), [])
})
