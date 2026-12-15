// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A side-column note may count the rows of its collection on the page
// (`counts`, board conduction/PtTickets "Deze maand").
//
// @spec openspec/changes/aside-note-counts/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-count-the-rows-of-its-collection

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { asideNotesFor, countRows, countsOf, noteForRecord, noteWithCounts } from '../src/site/components/mijn/blockNotes.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const TODAY = new Date(Date.UTC(2026, 11, 15))
const ROWS = [
	{ status: 'new', occurredAt: '2026-12-14T09:00:00Z' },
	{ status: 'resolved', occurredAt: '2026-12-01T00:00:00Z' },
	{ status: 'closed', occurredAt: '2026-12-09T11:20:00Z' },
	{ status: 'resolved', occurredAt: '2026-11-30T23:59:59Z' },
	{ status: 'in_progress' },
]
const COUNTS = {
	reported: { since: { field: 'occurredAt', period: 'month' } },
	resolved: { where: { field: 'status', in: ['resolved', 'closed'] }, since: { field: 'occurredAt', period: 'month' } },
}
const NOTE = {
	app: 'pipelinq',
	collection: 'clientRequests',
	place: 'aside',
	display: 'terms',
	title: 'Deze maand',
	text: 'Gemeld | {reported}\nOpgelost | {resolved}',
	counts: COUNTS,
	translations: { en: { title: 'This month', text: 'Reported | {reported}\nResolved | {resolved}' } },
}
const WHERE = { app: 'pipelinq', blocks: [{ type: 'collection', collection: 'clientRequests' }] }

test('a count takes the rows of this month that match', () => {
	assert.equal(countRows(ROWS, COUNTS.reported, TODAY), 3)
	assert.equal(countRows(ROWS, COUNTS.resolved, TODAY), 2)
	assert.equal(countRows(ROWS, {}, TODAY), 5)
	assert.equal(countRows(null, COUNTS.reported, TODAY), 0)
})

test('malformed counts are left out', () => {
	assert.equal(countsOf(null), null)
	assert.equal(countsOf([]), null)
	assert.equal(countsOf({ 'bad name': {} }), null)
	assert.equal(countsOf({ x: { since: { field: 'occurredAt', period: 'year' } } }), null)
	assert.equal(countsOf({ x: { where: { field: 'status', in: [] } } }), null)
	assert.deepEqual(countsOf(COUNTS), COUNTS)
})

test('the note keeps its counts and collection, and fills them from the rows', () => {
	const note = asideNotesFor([NOTE], WHERE, 'nl')[0]
	assert.deepEqual(note.counts, COUNTS)
	assert.equal(note.collection, 'clientRequests')
	const filled = noteForRecord(noteWithCounts(note, ROWS, TODAY), null, { locale: 'nl' })
	assert.equal(filled.counts, undefined)
	assert.deepEqual(filled.terms, [
		{ term: 'Gemeld', value: '3' },
		{ term: 'Opgelost', value: '2' },
	])
})

test('the note reads in the page language', () => {
	const note = asideNotesFor([NOTE], WHERE, 'en')[0]
	const filled = noteForRecord(noteWithCounts(note, ROWS, TODAY), null, { locale: 'en' })
	assert.equal(filled.title, 'This month')
	assert.deepEqual(filled.terms.map((one) => one.term), ['Reported', 'Resolved'])
})

test('while the rows are unknown the note is not drawn; a note without counts is unchanged', () => {
	const note = asideNotesFor([NOTE], WHERE, 'nl')[0]
	assert.equal(noteWithCounts(note, null, TODAY), null)
	const plain = { title: 'Je afspraken', text: 'Eerste reactie | < 4 uur' }
	assert.equal(noteWithCounts(plain, null, TODAY), plain)
})

test('the contribution page fills counting notes from the rows it loaded', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /noteWithCounts\(note, this\.countedRowsOf\(note\)\)/)
	assert.match(page, /countedRowsOf\(note\) \{/)
})

test('mijn-conduction shows "Deze maand" beside the tickets', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const notes = site.portal?.blockNotes ?? site.blockNotes ?? JSON.stringify(site)
	const month = (Array.isArray(notes) ? notes : []).find((one) => one.title === 'Deze maand')
	assert.ok(month, 'the note exists')
	assert.equal(month.collection, 'clientRequests')
	assert.deepEqual(Object.keys(month.counts), ['reported', 'resolved'])
})
