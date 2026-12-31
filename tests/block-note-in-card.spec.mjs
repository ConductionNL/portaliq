// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A portal may draw a note inside its block's card (`in: card`, board
// conduction/PtEnvironment: "Opslag" and "Gebruikers" in the Kerngegevens card).

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { blockNotesFor, noteSitsInCard } from '../src/site/components/mijn/blockNotes.js'

const WHERE = { app: 'stackiq', collection: 'clientEnvironments', type: 'collection' }

test('a note with in: card draws inside its block card', () => {
	const [note] = blockNotesFor(
		[{ app: 'stackiq', collection: 'clientEnvironments', in: 'card', text: 'Opslag.' }],
		WHERE,
	)
	assert.equal(note.in, 'card')
	assert.equal(noteSitsInCard(note), true)
})

test('a note without in, or with another value, stands under its block', () => {
	const notes = blockNotesFor(
		[
			{ app: 'stackiq', collection: 'clientEnvironments', text: 'Under.' },
			{ app: 'stackiq', collection: 'clientEnvironments', in: 'aside', text: 'Other.' },
		],
		WHERE,
	)
	assert.equal(notes.length, 2)
	for (const note of notes) {
		assert.equal('in' in note, false)
		assert.equal(noteSitsInCard(note), false)
	}
	assert.equal(noteSitsInCard(null), false)
})
