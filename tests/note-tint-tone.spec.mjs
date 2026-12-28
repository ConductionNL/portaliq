// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A side-column note may stand on the set's tint among record cards
// (`tone: tint`, board kvk/PtStatus "Wat andere organisaties nu doen").
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-stand-on-the-tint

import assert from 'node:assert/strict'
import { readdirSync, readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	asideNotesFor,
	noteForRecord,
} from '../src/site/components/mijn/blockNotes.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const NOTE = {
	collection: 'mijnZaken',
	type: 'steps',
	place: 'aside',
	tone: 'tint',
	title: 'Wat andere organisaties nu doen',
	text: 'KVK geeft je inschrijving door aan de Belastingdienst.',
	label: 'Wat je verder regelt als starter',
	route: '/',
}
const WHERE = { blocks: [{ type: 'steps', collection: 'mijnZaken' }] }

test('a tint note keeps its tone, its text and its in-site link', () => {
	const shaped = asideNotesFor([NOTE], WHERE, 'nl')[0]
	assert.equal(shaped.tone, 'tint')
	const note = noteForRecord(
		shaped,
		{ identifier: 'HR-2026-0412' },
		{ locale: 'nl' },
	)
	assert.equal(note.tone, 'tint')
	assert.equal(note.text, 'KVK geeft je inschrijving door aan de Belastingdienst.')
	assert.equal(note.route, '/')
	assert.equal(note.label, 'Wat je verder regelt als starter')
})

test('a note filled from the record keeps its tone too', () => {
	const shaped = asideNotesFor(
		[{ ...NOTE, fromRecord: true, text: 'Zaak {identifier}' }],
		WHERE,
		'nl',
	)[0]
	const note = noteForRecord(
		shaped,
		{ identifier: 'HR-2026-0412' },
		{ locale: 'nl' },
	)
	assert.equal(note.tone, 'tint')
	assert.equal(note.text, 'Zaak HR-2026-0412')
})

test('without tone, or with another value, a note is plain', () => {
	const { tone, ...plain } = NOTE
	assert.equal(tone, 'tint')
	assert.equal(asideNotesFor([plain], WHERE, 'nl')[0].tone, undefined)
	assert.equal(
		asideNotesFor([{ ...NOTE, tone: 'loud' }], WHERE, 'nl')[0].tone,
		undefined,
	)
	assert.equal(
		asideNotesFor([{ ...NOTE, tone: 'plain' }], WHERE, 'nl')[0].tone,
		undefined,
	)
})

test('BlockNote marks a tint note; the record-cards rule paints it on the aside tint', () => {
	const vue = read('src/site/components/mijn/BlockNote.vue')
	assert.match(vue, /'pq-block-note--tint': note\.tone === 'tint'/)
	const css = read('css/site-theme.css')
	const rule = css.slice(css.indexOf('note-tint-tone:'))
	assert.match(
		rule,
		/pq-block-note--tint\.pq-block-note--tint \{[^}]*--nldesign-website-account-aside-tint/,
	)
})

test('Mijn KVK sets one tint note, Mijn Conduction one inverse and one tint note, Mijn Common Ground two tint notes; no other site sets a tone', () => {
	const kvk = JSON.parse(read('lib/Settings/sites/mijn-kvk.json'))
	const tinted = kvk.portal.blockNotes.filter((note) => note.tone === 'tint')
	assert.deepEqual(
		tinted.map((note) => note.title),
		['Wat andere organisaties nu doen'],
	)
	const conduction = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const toned = conduction.portal.blockNotes.filter((note) => 'tone' in note)
	assert.deepEqual(
		toned.map((note) => [note.title, note.tone]),
		[
			['Storing? Bel direct.', 'inverse'],
			['Je beheerdersaccount is van jou', 'tint'],
		],
	)
	// The billing address and the admin-account note (board PtInvoices, PtCredentials).
	const commonground = JSON.parse(
		read('lib/Settings/sites/mijn-commonground.json'),
	)
	assert.deepEqual(
		commonground.portal.blockNotes
			.filter((note) => 'tone' in note)
			.map((note) => [note.title, note.tone]),
		[
			['Factuuradres', 'tint'],
			['Je beheerdersaccount is van jou', 'tint'],
		],
	)
	for (const file of readdirSync(
		new URL('../lib/Settings/sites/', import.meta.url),
	)) {
		if (
			!file.endsWith('.json')
			|| file === 'mijn-kvk.json'
			|| file === 'mijn-conduction.json'
			|| file === 'mijn-commonground.json'
		) {
			continue
		}
		const site = JSON.parse(read(`lib/Settings/sites/${file}`))
		assert.equal(
			(site.portal?.blockNotes || []).some((note) => 'tone' in note),
			false,
			file,
		)
	}
})

test('an inverse note keeps its tone; BlockNote fills its button in the accent', () => {
	const shaped = asideNotesFor(
		[{ ...NOTE, tone: 'inverse', route: undefined, action: 'createRequest' }],
		WHERE,
		'nl',
	)[0]
	assert.equal(shaped.tone, 'inverse')
	const vue = read('src/site/components/mijn/BlockNote.vue')
	assert.match(vue, /'pq-block-note--inverse': note\.tone === 'inverse'/)
	assert.match(
		vue,
		/note\.tone === 'inverse'\s*\? 'utrecht-button--primary-action'/,
	)
	assert.match(
		vue,
		/pq-block-note--inverse \.pq-block-note__action \.utrecht-button \{[^}]*--nldesign-color-accent/,
	)
})
