// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A `rows` note may carry a short line under each row, after a second ` | `
// (board conduction/PtTickets "Je afspraken": "Eerste reactie", "< 4 uur",
// "Gemiddeld 1u 40 deze maand"), filled from the note's counts.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-note-may-carry-a-line-under-each-row

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { asideNotesFor, noteForRecord, noteWithCounts, withoutUnmeasuredRowLines } from '../src/site/components/mijn/blockNotes.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const WHERE = { app: 'pipelinq', blocks: [{ type: 'collection', collection: 'clientRequests' }] }
const TODAY = new Date(Date.UTC(2026, 11, 15))

test('a row reads its head, the words beside it and the line under both', () => {
	const notes = [
		{
			app: 'pipelinq',
			collection: 'clientRequests',
			place: 'aside',
			display: 'rows',
			title: 'Je afspraken',
			text: 'Eerste reactie | < 4 uur | Gemiddeld 1u 40 deze maand\nBeschikbaarheid | 99,9%\nAlleen een kop',
		},
	]
	const [note] = asideNotesFor(notes, WHERE, 'nl')
	assert.deepEqual(noteForRecord(note, null, { locale: 'nl' }).rows, [
		{ head: 'Eerste reactie', sub: '< 4 uur', note: 'Gemiddeld 1u 40 deze maand' },
		{ head: 'Beschikbaarheid', sub: '99,9%' },
		{ head: 'Alleen een kop', sub: '' },
	])
})

test('mijn-conduction fills the first response line from this month\'s tickets', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const [note] = asideNotesFor(site.portal.blockNotes, WHERE, 'nl').filter((one) => one.title === 'Je afspraken')
	assert.ok(note, 'the agreements note is placed beside the ticket list')
	const rows = [
		{ occurredAt: '2026-12-14T09:00:00Z', firstResponseAt: '2026-12-14T10:00:00Z' },
		{ occurredAt: '2026-12-10T09:00:00Z', firstResponseAt: '2026-12-10T11:20:00Z' },
	]
	// As the page does: the counts first, then the viewer's words.
	const filled = noteForRecord(noteWithCounts(note, rows, TODAY, 'nl'), null, { locale: 'nl' })
	assert.equal(filled.rows[0].head, 'Eerste reactie')
	assert.equal(filled.rows[0].sub, '< 4 uur')
	assert.match(filled.rows[0].note, /^Gemiddeld 1u 40 deze maand$/)
	assert.equal(noteWithCounts(note, null, TODAY, 'nl'), null, 'never a figure it cannot vouch for')
})

test('the note draws the line under the row', () => {
	const source = read('src/site/components/mijn/BlockNote.vue')
	assert.match(source, /v-if="row\.note"/)
	assert.match(source, /pq-block-note__row-note/)
})

test('a row leaves its line out when its count measured nothing, and draws no bar', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const [note] = asideNotesFor(site.portal.blockNotes, WHERE, 'nl').filter((one) => one.title === 'Je afspraken')
	// One P1 resolved in 50 minutes this month, no P2 resolved.
	const rows = [
		{ priority: 'urgent', occurredAt: '2026-12-06T12:10:00Z', resolvedAt: '2026-12-06T13:00:00Z' },
		{ priority: 'high', occurredAt: '2026-12-14T11:20:00Z' },
	]
	const filled = noteForRecord(noteWithCounts(note, rows, TODAY, 'nl'), null, { locale: 'nl' })
	const p1 = filled.rows.find((row) => row.head === 'Oplossing P1')
	const p2 = filled.rows.find((row) => row.head === 'Oplossing P2')
	assert.deepEqual(p1, { head: 'Oplossing P1', sub: '< 8 uur', note: 'Gemiddeld 50 min deze maand', meter: '100%' })
	assert.equal(p2.note, undefined, 'no "Gemiddeld – deze maand"')
	assert.equal(p2.sub, '< 2 dagen')
	assert.equal(p2.meter, '–', 'the meter keeps its place and draws no bar')
})

test('a line keeps its place when only its meter measured nothing', () => {
	assert.equal(
		withoutUnmeasuredRowLines('A | b | Gemiddeld {t} | {m}\nC | d', { t: '1u', m: '–' }),
		'A | b | Gemiddeld {t} | {m}\nC | d',
	)
	assert.equal(withoutUnmeasuredRowLines('A | b | Gemiddeld {t}', { t: '–' }), 'A | b')
})
