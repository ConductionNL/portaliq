#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// environment-handover-list.spec.mjs: the open handovers the access-details
// card of the environment page lists (portaliq#5293).
//
// Usage:
//   node --test tests/environment-handover-list.spec.mjs
//
// @spec openspec/changes/environment-handover-list/specs/client-environment-status/spec.md#requirement-the-access-details-card-lists-the-open-handovers

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	handoverLines,
	openHandovers,
	readyCount,
} from '../src/site/widgets/nlOwnHandovers/handovers.js'

function tr(key, vars = {}) {
	return Object.entries(vars).reduce(
		(text, [name, value]) => text.split(`{${name}}`).join(value),
		key,
	)
}
const day = (value) => value.slice(0, 10)

const ROWS = [
	{ itemId: 'c', label: 'Admin account', status: 'confirmed' },
	{
		itemId: 'r',
		label: 'SMTP password',
		status: 'rotation_requested',
		rotationRequest: { deadlineAt: '2026-12-19T13:41:00Z' },
	},
	{
		itemId: 'b',
		label: 'Database password',
		status: 'sent',
		sentByName: 'Noor',
		expiresAt: '2026-12-30T00:00:00Z',
	},
	{
		itemId: 'a',
		label: 'API key and client secret',
		status: 'sent',
		sentByName: 'Noor',
		expiresAt: '2026-12-19T00:00:00Z',
		secret: 'never-shown',
	},
	{ itemId: 'x', label: 'Old key', status: 'expired' },
]

test('the card lists the open handovers, ready ones first by expiry', () => {
	const open = openHandovers(ROWS)
	assert.deepEqual(
		open.map((row) => row.itemId),
		['a', 'b', 'r'],
	)
	assert.equal(readyCount(open), 2)
	const lines = handoverLines(open, { limit: 5, tr, dateText: day })
	assert.deepEqual(lines[0], {
		key: 'a',
		label: 'API key and client secret',
		detail: 'From Noor, to view once. Expires 2026-12-19.',
	})
	assert.equal(lines[2].detail, 'Rotation requested, ready by 2026-12-19.')
})

test('no secret value ever reaches a line', () => {
	const lines = handoverLines(openHandovers(ROWS), { limit: 5, tr, dateText: day })
	assert.ok(!JSON.stringify(lines).includes('never-shown'))
	for (const line of lines) {
		assert.deepEqual(Object.keys(line).sort(), ['detail', 'key', 'label'])
	}
})

test('without handovers there is no count and no line', () => {
	for (const rows of [[], null, [{ status: 'confirmed' }]]) {
		const open = openHandovers(rows)
		assert.equal(readyCount(open), 0)
		assert.deepEqual(handoverLines(open, { limit: 5, tr, dateText: day }), [])
	}
})

test('the limit caps the lines', () => {
	assert.equal(
		handoverLines(openHandovers(ROWS), { limit: 1, tr, dateText: day }).length,
		1,
	)
})

for (const site of ['mijn-conduction', 'mijn-commonground']) {
	test(`${site} draws the card heading in the list, so the count sits beside it`, () => {
		const notes = JSON.parse(
			readFileSync(
				new URL(`../lib/Settings/sites/${site}.json`, import.meta.url),
				'utf8',
			),
		).portal.blockNotes
		const card = notes.find((note) =>
			[note.widget]
				.flat()
				.some((widget) => widget?.widgetKey === 'nlOwnHandovers'),
		)
		const [list] = [card.widget].flat()
		assert.equal(card.title, undefined)
		assert.equal(card.translations.en.title, undefined)
		assert.equal(list.props.label, 'Access details')
		assert.equal(list.props.headingLevel, 3)
		assert.equal(list.props.collection, 'credentialHandovers')
		assert.equal(card.link.route, '/mijn/keepiq/credentialHandovers')
	})
}

test('mijn-commonground puts the planned update above the access-details card', () => {
	const notes = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	).portal.blockNotes
	const keys = (note) => [note.widget].flat().map((widget) => widget?.widgetKey)
	// A note that only lists the maintenance rows (no card label) can stand
	// earlier on the page; the planned-update card is the labelled one.
	const maintenance = notes.findIndex(
		(note) =>
			keys(note).includes('nlOwnMaintenance') &&
			[note.widget].flat().some((widget) => widget?.props?.label),
	)
	const handovers = notes.findIndex((note) =>
		keys(note).includes('nlOwnHandovers'),
	)
	assert.ok(maintenance >= 0 && maintenance < handovers)
	const [card] = [notes[maintenance].widget].flat()
	assert.equal(card.props.label, 'Update planned')
	assert.equal(card.props.collection, 'clientMaintenance')
})
