// SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A side note may carry its own inset (board conduction/PtTickets: the three
// cards beside the tickets list draw 24 px where the site's other side cards
// draw 20 px). Only plain px or rem lengths pass.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	asideNotesFor,
	insetField,
} from '../src/site/components/mijn/blockNotes.js'

const WHERE = { app: 'pipelinq', collection: 'clientRequests', type: 'collection' }
const PAGE = { app: 'pipelinq', blocks: [{ type: 'collection', collection: 'clientRequests' }] }

test('a side note keeps a plain inset', () => {
	const notes = asideNotesFor(
		[{ ...WHERE, place: 'aside', title: 'Deze maand', text: 'Gemeld | 3', inset: '24px' }],
		PAGE,
		'nl',
	)
	assert.equal(notes.length, 1)
	assert.equal(notes[0].inset, '24px')
})

test('a note without an inset has none, so it reads the set', () => {
	const notes = asideNotesFor(
		[{ ...WHERE, place: 'aside', title: 'Deze maand', text: 'Gemeld | 3' }],
		PAGE,
		'nl',
	)
	assert.equal('inset' in notes[0], false)
})

test('only one to four px or rem lengths are an inset', () => {
	assert.deepEqual(insetField({ inset: '24px' }), { inset: '24px' })
	assert.deepEqual(insetField({ inset: '1.5rem 2rem' }), { inset: '1.5rem 2rem' })
	assert.equal(insetField({ inset: '24px; background: red' }), null)
	assert.equal(insetField({ inset: 'calc(1px + 2px)' }), null)
	assert.equal(insetField({ inset: 'var(--x)' }), null)
	assert.equal(insetField({ inset: 24 }), null)
	assert.equal(insetField({}), null)
})

test("mijn-conduction's three ticket side cards draw 24 px", () => {
	const notes = JSON.parse(
		readFileSync(new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url), 'utf8'),
	).portal.blockNotes.filter((note) => note.collection === 'clientRequests' && note.place === 'aside')
	assert.equal(notes.length, 3)
	for (const note of notes) {
		assert.equal(note.inset, '24px', note.title)
	}
})
