// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A note's figure may draw as a line with a bar of the term under it
// (`figureDisplay: bar`, board kvk/PtStatus Termijn).
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-note-figure-may-draw-as-a-line-with-a-bar-of-the-term

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { asideNotesFor, noteForRecord, termProgress } from '../src/site/components/mijn/blockNotes.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const TERM = { from: ['termStartsAt', 'startDate'], until: 'deadline', endedField: 'isFinalStatus' }
const NOTE = {
	collection: 'mijnZaken',
	place: 'aside',
	fromRecord: true,
	title: 'Termijn',
	figure: 'Dag {termDay} van {termDays}',
	figureNote: 'uiterlijk {termUntil}',
	figureDisplay: 'bar',
	text: '{termNote}',
	term: TERM,
}
const WHERE = { blocks: [{ type: 'steps', collection: 'mijnZaken' }] }
const RECORD = { startDate: '2026-12-01', deadline: '2026-12-15' }
const TODAY = new Date(Date.UTC(2026, 11, 9))

test('the term has run day over days', () => {
	assert.equal(termProgress(RECORD, TERM, TODAY), 9 / 14)
	assert.equal(termProgress({ ...RECORD, isFinalStatus: true }, TERM, TODAY), null)
	assert.equal(termProgress({}, TERM, TODAY), null)
})

test('a bar note carries its display and how far the term has run', () => {
	const shaped = asideNotesFor([NOTE], WHERE, 'nl')[0]
	assert.equal(shaped.figureDisplay, 'bar')
	const note = noteForRecord(shaped, RECORD, { locale: 'nl', today: TODAY })
	assert.equal(note.figure, 'Dag 9 van 14')
	assert.equal(note.figureNote, 'uiterlijk 15 december')
	assert.equal(note.figureDisplay, 'bar')
	assert.equal(note.progress, 9 / 14)
})

test('a note without figureDisplay draws its figure as before', () => {
	const { figureDisplay, ...plain } = NOTE
	assert.equal(figureDisplay, 'bar')
	const note = noteForRecord(asideNotesFor([plain], WHERE, 'nl')[0], RECORD, { locale: 'nl', today: TODAY })
	assert.equal(note.figure, 'Dag 9 van 14')
	assert.equal(note.figureDisplay, undefined)
	assert.equal(note.progress, undefined)
})

test('Mijn KVK draws its Termijn as a line with a bar; Zuidwaard does not', () => {
	const kvk = JSON.parse(read('lib/Settings/sites/mijn-kvk.json'))
	assert.equal(kvk.portal.blockNotes.find((note) => note.title === 'Termijn').figureDisplay, 'bar')
	const zuid = JSON.parse(read('lib/Settings/sites/mijn-zuidwaard.json'))
	assert.equal((zuid.portal.blockNotes || []).some((note) => 'figureDisplay' in note), false)
})
