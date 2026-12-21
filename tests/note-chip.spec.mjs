#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// note-chip.spec.mjs: a side-column note may draw a chip beside its title,
// read from a field of the visitor's own first row (board conduction/PtTickets:
// "SLA Plus" beside "Je afspraken", from stackiq clientEnvironments.supportTier).
//
// Usage:
//   node --test tests/note-chip.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	asideNotesFor,
	chipWord,
	noteChipOf,
} from '../src/site/components/mijn/blockNotes.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const chip = {
	app: 'stackiq',
	collection: 'clientEnvironments',
	field: 'supportTier',
}

test('a chip keeps only plain names', () => {
	assert.deepEqual(noteChipOf({ chip: { ...chip, value: 'x' } }), chip)
	assert.equal(noteChipOf({ chip: { ...chip, field: 'a.b' } }), null)
	assert.equal(noteChipOf({ chip: { ...chip, app: '../x' } }), null)
	assert.equal(noteChipOf({ chip: 'SLA Plus' }), null)
	assert.equal(noteChipOf({}), null)
})

test('the chip word is the first short text or number a row holds', () => {
	assert.equal(
		chipWord([{ supportTier: '  SLA Plus ' }], 'supportTier'),
		'SLA Plus',
	)
	assert.equal(
		chipWord([{ supportTier: '' }, { supportTier: 'Light' }], 'supportTier'),
		'Light',
	)
	assert.equal(chipWord([{ supportTier: { a: 1 } }], 'supportTier'), '')
	assert.equal(chipWord([{ supportTier: 'x'.repeat(41) }], 'supportTier'), '')
	assert.equal(chipWord(null, 'supportTier'), '')
})

test('an aside note carries its chip to the page', () => {
	const notes = asideNotesFor(
		[
			{
				app: 'pipelinq',
				collection: 'clientRequests',
				place: 'aside',
				title: 'Je afspraken',
				text: 'a',
				chip,
			},
		],
		{
			app: 'pipelinq',
			blocks: [{ type: 'collection', collection: 'clientRequests' }],
		},
		'nl',
	)
	assert.equal(notes.length, 1)
	assert.deepEqual(notes[0].chip, chip)
})

test('the note draws the chip beside its title and the site names supportTier', () => {
	const vue = read('src/site/components/mijn/BlockNote.vue')
	assert.match(vue, /<NoteChip v-if="note\.chip"/)
	assert.match(vue, /\.pq-block-note__head \{\s*display: contents;/)
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const note = site.portal.blockNotes.find((one) => one.title === 'Je afspraken')
	assert.deepEqual(note.chip, chip)
})
