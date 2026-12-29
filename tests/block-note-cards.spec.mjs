// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A note above its block may draw its rows as cards side by side (display
// `cards`, board commonground/PtCredentials: "Eén keer bekijken", "Wat het
// platform ziet", "Kwijt of twijfel" across the column above the list).

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	blockNotesFor,
	noteForRecord,
	noteStandsAbove,
} from '../src/site/components/mijn/blockNotes.js'

const WHERE = {
	app: 'keepiq',
	collection: 'credentialHandovers',
	type: 'collection',
}

const CARDS = {
	...WHERE,
	at: 'top',
	display: 'cards',
	text: 'Eén keer bekijken | Je toont een gegeven één keer.\nKwijt of twijfel | Vraag rotatie aan.',
}

test('a cards note keeps its display and splits its lines into a head and a line under it', () => {
	const note = noteForRecord(blockNotesFor([CARDS], WHERE)[0], null, {})
	assert.equal(note.display, 'cards')
	assert.deepEqual(
		note.rows.map((row) => [row.head, row.sub]),
		[
			['Eén keer bekijken', 'Je toont een gegeven één keer.'],
			['Kwijt of twijfel', 'Vraag rotatie aan.'],
		],
	)
	assert.equal(noteStandsAbove(note), true)
})

test('an unknown display still reads as plain lines', () => {
	const [note] = blockNotesFor([{ ...CARDS, display: 'zigzag' }], WHERE)
	assert.equal(note.display, undefined)
	assert.equal(note.rows, undefined)
})

test('mijn-commonground draws how it works as cards above the access details list', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	)
	const notes = blockNotesFor(site.portal.blockNotes, WHERE)
	const cards = notes.filter((note) => note.display === 'cards')
	assert.equal(cards.length, 1)
	assert.deepEqual(
		noteForRecord(cards[0], null, {}).rows.map((row) => row.head),
		['Eén keer bekijken', 'Wat het platform ziet', 'Kwijt of twijfel'],
	)
	assert.equal(
		notes.indexOf(cards[0]),
		0,
		'the cards stand first above the list, before the summary line',
	)
})

test('the cards draw side by side and wrap on a narrow screen', () => {
	const vue = readFileSync(
		new URL('../src/site/components/mijn/BlockNote.vue', import.meta.url),
		'utf8',
	)
	assert.match(vue, /'pq-block-note--cards': note\.display === 'cards'/)
	assert.match(
		vue,
		/\.pq-block-note--cards \.pq-block-note__rows \{[^}]*repeat\(auto-fit, minmax\(min\(100%, 12rem\), 1fr\)\)/,
	)
})

test('the cards do not lay themselves over the block above', () => {
	const vue = readFileSync(
		new URL('../src/site/components/mijn/BlockNote.vue', import.meta.url),
		'utf8',
	)
	// A note pulls itself up with a negative margin that its rule and padding
	// make up for; cards drop both, so they drop the pull too.
	assert.match(vue, /\.pq-block-note--cards \{[^}]*margin-block-start: 0;/)
})
