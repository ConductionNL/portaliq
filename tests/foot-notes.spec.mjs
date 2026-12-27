// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A portal may place notes in a row of cards under the page (`place: foot`,
// board commonground/PtTickets).
//
// @spec openspec/changes/notes-in-a-row-under-the-page/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-notes-in-a-row-under-the-page

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	asideNotesFor,
	blockNoteFor,
	notesAt,
} from '../src/site/components/mijn/blockNotes.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const WHERE = {
	app: 'pipelinq',
	blocks: [{ type: 'collection', collection: 'clientRequests' }],
}
const NOTES = [
	{
		app: 'pipelinq',
		collection: 'clientRequests',
		place: 'foot',
		title: 'Storingen en onderhoud',
		text: 'Alles werkt.',
	},
	{
		app: 'pipelinq',
		collection: 'clientRequests',
		place: 'aside',
		title: 'Opzij',
		text: 'Naast de lijst.',
	},
	{
		app: 'pipelinq',
		collection: 'clientRequests',
		place: 'foot',
		title: 'Zelf oplossen',
		text: 'Een app aanzetten.',
	},
	{
		app: 'pipelinq',
		collection: 'elsewhere',
		place: 'foot',
		title: 'Niet hier',
		text: 'Ander blok.',
	},
]

test('foot notes are the foot notes for blocks on the page, in the portal order', () => {
	const titles = notesAt(NOTES, { ...WHERE, locale: 'nl', place: 'foot' }).map(
		(note) => note.title,
	)
	assert.deepEqual(titles, ['Storingen en onderhoud', 'Zelf oplossen'])
})

test('a foot note is not a side-column note', () => {
	const titles = asideNotesFor(NOTES, WHERE, 'nl').map((note) => note.title)
	assert.deepEqual(titles, ['Opzij'])
})

test('a foot note is not drawn under its block', () => {
	const only = [NOTES[0]]
	assert.equal(
		blockNoteFor(
			only,
			{ app: 'pipelinq', collection: 'clientRequests', type: 'collection' },
			'nl',
		),
		null,
	)
})

test('without notes there is no row', () => {
	assert.deepEqual(notesAt(null, { ...WHERE, locale: 'nl', place: 'foot' }), [])
})

test('the page draws the row under its parts as cards', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /v-for="\(note, n\) in footNotes"/)
	assert.match(page, /return this\.notesFoundBy\('foot'\)/)
	assert.match(
		page,
		/\.pq-contribution-page__foot-notes \{[^}]*grid-template-columns: repeat\(auto-fit, minmax\(16rem, 1fr\)\)/,
	)
})

test('mijn-commonground puts its three ticket notes in the row, in the board order', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const titles = site.portal.blockNotes
		.filter(
			(note) => note.collection === 'clientRequests' && note.place === 'foot',
		)
		.map((note) => note.title)
	assert.deepEqual(titles, [
		'Storingen en onderhoud',
		'Reactietijden deze maand',
		'Zelf oplossen',
	])
})
