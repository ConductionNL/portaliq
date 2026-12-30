// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The ticket page matches board conduction/PtTicket: the timeline stands in
// a card and the head has an overflow menu of the portal's own links.
//
// @spec openspec/changes/ticket-page-matches-board/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { withBlockLayout } from '../src/site/lib/blockLayout.js'
import { headLinks, withoutHeadActions } from '../src/site/lib/recordHead.js'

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

test('a detail block takes the actions its card leaves out', () => {
	const page = {
		id: 'tickets',
		blocks: [{ type: 'detail', collection: 'clientRequests' }],
	}
	const out = withBlockLayout(
		page,
		[
			{
				type: 'detail',
				collection: 'clientRequests',
				omitActions: ['answerRequest', 'bad id', 3],
			},
		],
		'pipelinq',
		'nl',
	)
	assert.deepEqual(out.blocks[0].omitActions, ['answerRequest'])
})

test('the card does not offer an attached action the layout leaves out', () => {
	const collection = {
		id: 'clientRequests',
		attachedActions: [{ id: 'answerRequest' }, { id: 'resolveRequest' }],
	}
	const kept = withoutHeadActions(collection, 'clientRequests', ['answerRequest'])
	assert.deepEqual(kept.attachedActions, [{ id: 'resolveRequest' }])
})

test('mijn-conduction sets the ticket page as the board draws it', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const layout = site.portal.blockLayout
	const reply = layout.find(
		(e) => e.type === 'messages' && e.page === 'organisationRequests',
	)
	assert.equal(reply.askForm.fields.attachmentIds.label, 'Bestand toevoegen')
	assert.match(reply.askForm.fields.attachmentIds.help, /50 MB/)
	const timeline = layout.find(
		(e) => e.type === 'timeline' && e.page === 'organisationRequests',
	)
	assert.equal(timeline.card, true)
	const details = layout.find(
		(e) =>
			e.type === 'detail'
			&& e.page === 'organisationRequests'
			&& e.display === 'pairs',
	)
	assert.deepEqual(details.omitActions, ['answerRequest'])
	const head = site.portal.recordHeads.find(
		(h) => h.collection === 'clientRequests',
	)
	assert.ok(head.menu.length > 0)
})

test('mijn-conduction draws a "Hoort bij" card from the ticket fields the portal projects', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const page = {
		id: 'organisationRequests',
		blocks: [{ type: 'detail', collection: 'clientRequests' }],
	}
	const laid = withBlockLayout(page, site.portal.blockLayout, 'pipelinq', 'en')
	assert.equal(laid.blocks.length, 2)
	const [details, belongs] = laid.blocks
	assert.equal(details.label, 'Details')
	for (const field of ['appName', 'agreement', 'relations']) {
		assert.ok(details.omit.includes(field), `Details leaves out ${field}`)
	}
	assert.equal(belongs.label, 'Belongs to')
	assert.equal(belongs.place, 'aside')
	assert.deepEqual(belongs.only, ['appName', 'relations', 'agreement'])
	assert.equal(belongs.quietWhenNoFacts, true)
})

test('an entry with again draws one more copy of the block, laid out by itself', () => {
	const page = {
		id: 'tickets',
		blocks: [{ type: 'detail', collection: 'clientRequests' }],
	}
	const out = withBlockLayout(
		page,
		[
			{ type: 'detail', collection: 'clientRequests', label: 'One' },
			{
				type: 'detail',
				collection: 'clientRequests',
				again: true,
				label: 'Two',
				only: ['appName', 'bad id'],
				quietWhenNoFacts: true,
			},
		],
		'pipelinq',
		'nl',
	)
	assert.deepEqual(
		out.blocks.map((block) => block.label),
		['One', 'Two'],
	)
	assert.equal(out.blocks[0].only, undefined)
	assert.deepEqual(out.blocks[1].only, ['appName'])
	assert.equal(out.blocks[1].quietWhenNoFacts, true)
	const off = withBlockLayout(
		page,
		[{ type: 'detail', collection: 'clientRequests', quietWhenNoFacts: 'yes' }],
		'pipelinq',
		'nl',
	)
	assert.equal(off.blocks[0].quietWhenNoFacts, undefined)
})

test('a card with no fact to say is left out, not drawn empty', async () => {
	const { renderSfc } = await import('./support/render-sfc.mjs')
	const collection = {
		id: 'clientRequests',
		detail: { layout: 'card', fields: ['title', 'appName'] },
		columns: [{ field: 'title', label: 'Onderwerp', render: 'text' }],
		fieldConfigs: { appName: { label: 'App' } },
	}
	const props = {
		collection,
		only: ['appName'],
		label: 'Hoort bij',
		quietWhenNoFacts: true,
		t: (text) => text,
		locale: 'nl-NL',
	}
	const empty = await renderSfc('src/site/components/collections/DetailCard.vue', {
		...props,
		row: { id: 't1', title: 'Een ticket' },
	})
	assert.doesNotMatch(empty, /Hoort bij/)
	const filled = await renderSfc(
		'src/site/components/collections/DetailCard.vue',
		{
			...props,
			row: { id: 't1', title: 'Een ticket', appName: 'OpenCatalogi 2.4.0' },
		},
	)
	assert.match(filled, /Hoort bij/)
	assert.match(filled, /OpenCatalogi 2\.4\.0/)
})
