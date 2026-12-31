// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtTicket 'Details': the ticket card under the heading
// Details, its facts in the board's order (Status, Prioriteit, App, Gemeld,
// Behandelaar, Volgers). Configuration over the generic detail block in both
// client portals; pipelinq projects priority, handlerName (pipelinq#5251,
// #5253) and followerNames (client-request-followers).
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-order-a-detail-blocks-facts-and-read-some-as-one

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { pageParts, withBlockLayout } from '../src/site/lib/blockLayout.js'

const page = {
	id: 'organisationRequests',
	blocks: [
		{ type: 'collection', collection: 'clientRequests' },
		{ type: 'detail', collection: 'clientRequests' },
	],
}

for (const name of ['mijn-conduction', 'mijn-commonground']) {
	test(`${name} heads the ticket card Details, in the board's order`, () => {
		const site = JSON.parse(
			readFileSync(
				new URL(`../lib/Settings/sites/${name}.json`, import.meta.url),
				'utf8',
			),
		)
		for (const [locale, label] of [
			['nl', 'Details'],
			['en', 'Details'],
		]) {
			const laid = withBlockLayout(
				page,
				site.portal.blockLayout,
				'pipelinq',
				locale,
			)
			const card = laid.blocks.find((block) => block.type === 'detail')
			assert.equal(card.label, label)
			// Mijn Conduction reads the app with its installed version and what the
			// ticket belongs to in the card of its own, 'Hoort bij' (pipelinq
			// appName and relations, board 'OpenCatalogi 2.4.0').
			assert.deepEqual(
				card.fieldOrder,
				name === 'mijn-conduction'
					? [
							'reference',
							'status',
							'priority',
							'occurredAt',
							'handlerName',
							'followerNames',
						]
					: [
							'reference',
							'status',
							'priority',
							'category',
							'occurredAt',
							'handlerName',
							'followerNames',
							'relations',
						],
			)
		}
	})
}

// Board conduction/PtTicket: the open ticket in two columns, the conversation
// (Gesprek and the reply) on the left, its Details card (and Hoort bij) in the
// side column, under the trail Overzicht > Tickets > the ticket's number,
// which is the way back.
test('mijn-conduction lays out an open ticket in two columns under its trail', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const ticketPage = {
		id: 'organisationRequests',
		blocks: [...page.blocks, { type: 'messages', collection: 'clientRequests' }],
	}
	const laid = withBlockLayout(
		ticketPage,
		site.portal.blockLayout,
		'pipelinq',
		'nl',
	)
	const opened = laid.blocks
		.filter((block) => block.type !== 'collection')
		.map((block) => ({ block }))
	assert.deepEqual(
		pageParts(opened).map((part) => [
			part.place,
			part.items.map((item) => item.block.type),
		]),
		[
			['main', ['messages']],
			['aside', ['detail', 'detail']],
		],
	)

	const head = site.portal.recordHeads.find(
		(entry) => entry.collection === 'clientRequests',
	)
	assert.deepEqual(
		head.trail.map((crumb) => [crumb.label, crumb.route]),
		[
			['Overzicht', '/mijn'],
			['Tickets', '/mijn/pipelinq/organisationRequests'],
		],
	)
	assert.equal(head.trailCurrent, '{reference}')

	// The card leaves out what the page already says: the title is the
	// page's h1, the reporter stands in the head's intro, and the
	// description and the answers to the client open the Gesprek. The bare
	// category gives way to the app with its version (pipelinq appName).
	const card = laid.blocks.find((block) => block.type === 'detail')
	assert.deepEqual(card.omit, [
		'title',
		'reporterName',
		'firstResponseAt',
		'description',
		'customerMessage',
		'category',
		// The app, the agreement and what the ticket belongs to stand in the
		// 'Hoort bij' card beside it.
		'appName',
		'agreement',
		'relations',
	])
	assert.equal(head.back, false)
})
