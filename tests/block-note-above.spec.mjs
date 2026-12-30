// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A portal may place a note above its block (`at: top`, board
// commonground/PtCredentials: the summary line over the list).
//
// @spec openspec/changes/block-note-above-its-block/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-above-a-contributed-block

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	asideNotesFor,
	blockNoteFor,
	blockNotesFor,
	distinctNames,
	firstRowFor,
	namesList,
	noteForRecord,
	noteStandsAbove,
	noteWithCounts,
} from '../src/site/components/mijn/blockNotes.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const WHERE = {
	app: 'keepiq',
	collection: 'credentialHandovers',
	type: 'collection',
}
const ROWS = [
	{ status: 'sent' },
	{ status: 'sent' },
	{ status: 'rotation_requested' },
	{ status: 'expired' },
	{ status: 'confirmed' },
]

/** The site's own notes, as the installer reads them. */
function siteNotes() {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const found = []
	const walk = (node) => {
		if (Array.isArray(node)) {
			node.forEach(walk)
		} else if (node && typeof node === 'object') {
			if (Array.isArray(node.blockNotes)) {
				found.push(...node.blockNotes)
			}
			Object.values(node).forEach(walk)
		}
	}
	walk(site)
	return found
}

/** The note at the access details list that counts its rows, in one language. */
function countingNote(locale) {
	return blockNotesFor(siteNotes(), { ...WHERE, locale }).find((note) => note.counts) || null
}

test('Mijn Commonground counts what waits, rotates and expired above the access details, nl and en', () => {
	const nl = countingNote('nl')
	assert.ok(noteStandsAbove(nl), 'the note stands above the list')
	assert.equal(
		noteWithCounts(nl, ROWS, new Date(), 'nl').text,
		'Staat klaar: 2 · Rotatie loopt: 1 · Verlopen: 1',
	)
	const en = countingNote('en')
	assert.equal(
		noteWithCounts(en, ROWS, new Date(), 'en').text,
		'Ready: 2 · Rotation running: 1 · Expired: 1',
	)
})

test('the line is not drawn while the rows are unknown', () => {
	const nl = countingNote('nl')
	assert.equal(noteWithCounts(nl, null, new Date(), 'nl'), null)
})

test('a note without `at` stands under its block, as before', () => {
	const note = blockNoteFor(
		[
			{
				collection: 'clientInstallations',
				title: 'Onderhoudscontract',
				text: 'Kies Basis of Zeker.',
			},
		],
		{ collection: 'clientInstallations', type: 'collection' },
		'nl',
	)
	assert.equal(noteStandsAbove(note), false)
	assert.equal(noteStandsAbove(null), false)
	assert.equal(
		noteStandsAbove(
			blockNoteFor(
				[{ collection: 'x', at: 'bottom', text: 'Onder.' }],
				{ collection: 'x', type: 'collection' },
				'nl',
			),
		),
		false,
		'only `top` moves a note',
	)
})

test('the page draws a note above its block before the block and the rest under it', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	const above = page.indexOf('data-testid="contribution-page-note-above"')
	const block = page.indexOf('v-if="item.kind === \'richText\'"')
	const under = page.indexOf(':note="blockNoteUnder(item)"')
	assert.ok(above > 0 && above < block, 'the note above stands before the block')
	assert.ok(under > block, 'the note under stands after the block')
	assert.match(page, /blockNoteOf\(item\) \{[\s\S]*?noteWithCounts\(/)
})

test('Mijn Commonground names who may view, from the recipients of the handovers, nl and en', () => {
	const rows = [
		{ status: 'sent', recipients: ['Anna de Wit', 'Bram Smit'] },
		{ status: 'expired', recipients: ['Bram Smit'] },
	]
	const where = {
		app: 'keepiq',
		blocks: [{ type: 'collection', collection: 'credentialHandovers' }],
	}
	const pick = (lang) =>
		asideNotesFor(siteNotes(), where, lang).find((note) =>
			/\{recipients\}/.test(note.text),
		)
	assert.match(
		noteWithCounts(pick('nl'), rows, new Date(), 'nl').text,
		/^Beheerders van je omgeving: Anna de Wit en Bram Smit\./,
	)
	assert.match(
		noteWithCounts(pick('en'), rows, new Date(), 'en').text,
		/^The administrators of your environment: Anna de Wit and Bram Smit\./,
	)
})

test('names are distinct, keep their first order and read – when there are none', () => {
	const rows = [
		{ who: ['Cor', 'Anna'] },
		{ who: 'Anna' },
		{ who: ' ' },
		{ who: 7 },
		{},
	]
	assert.deepEqual(distinctNames(rows, 'who'), ['Cor', 'Anna'])
	assert.equal(namesList(distinctNames(rows, 'who'), 'nl'), 'Cor en Anna')
	assert.equal(namesList(distinctNames(rows, 'who'), 'en'), 'Cor and Anna')
	assert.equal(namesList([], 'nl'), '–')
	assert.equal(namesList(['Anna'], 'xx-not-a-tag!'), 'Anna')
})

test('Mijn Commonground highlights the first handover that waits above the list, nl and en', () => {
	const rows = [
		{ status: 'confirmed', label: 'Oude sleutel', expiresAt: '2026-12-01' },
		{ status: 'sent', label: 'API-sleutel', expiresAt: '2026-12-30' },
		{ status: 'sent', label: 'Tweede sleutel', expiresAt: '2026-12-31' },
	]
	const nl = blockNotesFor(siteNotes(), { ...WHERE, locale: 'nl' }).find(
		(note) => note.fromRow,
	)
	assert.ok(noteStandsAbove(nl), 'the highlight stands above the list')
	const filled = noteForRecord(nl, firstRowFor(nl, rows), { locale: 'nl' })
	assert.equal(filled.title, 'Staat klaar')
	assert.match(filled.text, /^API-sleutel, verloopt /)
	assert.match(filled.text, /wachtwoordkluis/)
	const en = blockNotesFor(siteNotes(), { ...WHERE, locale: 'en' }).find(
		(note) => note.fromRow,
	)
	assert.match(
		noteForRecord(en, firstRowFor(en, rows), { locale: 'en' }).text,
		/^API-sleutel, expires /,
	)
})

test('no highlight without a waiting row, or while the rows are unknown', () => {
	const nl = blockNotesFor(siteNotes(), { ...WHERE, locale: 'nl' }).find(
		(note) => note.fromRow,
	)
	assert.equal(firstRowFor(nl, [{ status: 'expired' }]), null)
	assert.equal(firstRowFor(nl, null), null)
	assert.equal(noteForRecord(nl, null, { locale: 'nl' }), null)
	assert.equal(
		firstRowFor({ fromRow: { field: 'bad field', in: ['x'] } }, [{}]),
		null,
	)
})

test('a block keeps every note placed at it: both above, and one under', () => {
	const notes = [
		{ collection: 'c', at: 'top', text: 'Een' },
		{ collection: 'c', text: 'Onder' },
		{ collection: 'c', at: 'top', text: 'Twee' },
		{ collection: 'c', place: 'aside', text: 'Opzij' },
	]
	const all = blockNotesFor(notes, {
		collection: 'c',
		type: 'collection',
		locale: 'nl',
	})
	assert.deepEqual(
		all.map((note) => note.text),
		['Een', 'Onder', 'Twee'],
	)
	assert.deepEqual(blockNotesFor(null, { collection: 'c', locale: 'nl' }), [])
})

test('the highlight offers to view the waiting value, through the row action of that row', () => {
	const nl = blockNotesFor(siteNotes(), { ...WHERE, locale: 'nl' }).find(
		(note) => note.fromRow,
	)
	const filled = noteForRecord(
		nl,
		{ status: 'sent', label: 'API-sleutel', expiresAt: '2026-12-30' },
		{ locale: 'nl' },
	)
	assert.deepEqual(
		[filled.action, filled.label],
		['revealCredential', 'Nu bekijken'],
	)
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(
		page,
		/@action="\s*\(name\) => openNoteRowAction\(item, note, name\)\s*"/,
	)
	assert.match(
		page,
		/openNoteRowAction\(item, note, name\) \{[\s\S]*?item\.tableActions[\s\S]*?this\.onRowAction\(item, action, note\.row\)/,
	)
	assert.match(page, /return filled \? \{ \.\.\.filled, row \} : null/)
})
