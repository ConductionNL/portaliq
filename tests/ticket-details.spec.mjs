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

// Mijn Conduction names the app once, with its version (appName); Mijn
// CommonGround keeps the category word.
const appField = { 'mijn-conduction': 'appName', 'mijn-commonground': 'category' }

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
			assert.deepEqual(card.fieldOrder, [
				'reference',
				'status',
				'priority',
				appField[name],
				'occurredAt',
				'handlerName',
				'followerNames',
				'relations',
			])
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
			['aside', ['detail']],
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
	// description and the answers to the client open the Gesprek.
	// The app stands once, as its name with the version ('OpenCatalogi 2.4.0');
	// the bare category word stays on the head chip only.
	const card = laid.blocks.find((block) => block.type === 'detail')
	assert.deepEqual(card.omit, [
		'title',
		'category',
		'reporterName',
		'firstResponseAt',
		'description',
		'customerMessage',
	])
	assert.equal(head.back, false)
})
