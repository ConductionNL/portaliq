// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A side-column note may show a person (display `person`): a square tile
// with their initials beside the name and its line, a sentence under them
// and a button that opens a call to action of the page (board kvk/PtStatus
// "Behandeld door").
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-a-person

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { asideNotesFor, initialsOf, noteForRecord } from '../src/site/components/mijn/blockNotes.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const NOTE = {
	collection: 'mijnZaken',
	app: 'dossiq',
	type: 'steps',
	place: 'aside',
	fromRecord: true,
	display: 'person',
	title: 'Behandeld door',
	text: '{assigneePublicName} | {assignedGroupPublicName}\nStel je vraag bij deze zaak, dan komt hij bij {assigneePublicName} terecht.',
	label: 'Vraag stellen',
	action: 'replyToMessage',
}

const WHERE = { app: 'dossiq', blocks: [{ type: 'steps', collection: 'mijnZaken' }] }

const shaped = (note = NOTE, locale = 'nl') => asideNotesFor([note], WHERE, locale)[0]

test('initials are the first letters of the first and last word', () => {
	assert.equal(initialsOf('Sanne Verhoeven'), 'SV')
	assert.equal(initialsOf('Jan van der Berg'), 'JB')
	assert.equal(initialsOf('Fenna'), 'F')
	assert.equal(initialsOf('  '), '')
})

test('a person note draws the person, the sentence and the button', () => {
	const note = noteForRecord(shaped(), {
		assigneePublicName: 'Sanne Verhoeven',
		assignedGroupPublicName: 'team Registratie, kantoor Utrecht',
	})
	assert.deepEqual(note.person, { name: 'Sanne Verhoeven', sub: 'team Registratie, kantoor Utrecht', initials: 'SV' })
	assert.equal(note.text, 'Stel je vraag bij deze zaak, dan komt hij bij Sanne Verhoeven terecht.')
	assert.equal(note.label, 'Vraag stellen')
	assert.equal(note.action, 'replyToMessage')
	assert.equal(note.route, '')
})

test('the line under the name is left out when its value is empty', () => {
	const note = noteForRecord(shaped(), { assigneePublicName: 'Sanne Verhoeven' })
	assert.deepEqual(note.person, { name: 'Sanne Verhoeven', sub: '', initials: 'SV' })
})

test('a person note whose person the record does not name draws nothing', () => {
	assert.equal(noteForRecord(shaped(), { assignedGroupPublicName: 'team Registratie' }), null)
	assert.equal(noteForRecord({ ...shaped(), text: '{assigneePublicName} | x\nEen vaste zin.' }, {}), null)
})

test('an action without a label, or a bad action name, draws no button', () => {
	assert.equal(shaped({ ...NOTE, label: '' }).action, undefined)
	assert.equal(shaped({ ...NOTE, action: 'not an action' }).action, undefined)
	assert.equal(shaped({ ...NOTE, action: 'not an action' }).label, '')
})

test('a note with an in-site route keeps its link and no action', () => {
	const note = shaped({ ...NOTE, route: '/mijn/inbox' })
	assert.equal(note.route, '/mijn/inbox')
	assert.equal(note.action, undefined)
})

test('rows notes are unchanged: a row whose value is empty is still left out', () => {
	const rows = { ...NOTE, display: 'rows', text: '{assignedGroupPublicName} | behandelaar' }
	assert.equal(noteForRecord(shaped(rows), { assigneePublicName: 'Sanne' }), null)
})

test('Mijn KVK shows who handles the case as a person with a question button', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-kvk.json'))
	const stored = site.portal.blockNotes.find((note) => note.title === 'Behandeld door')
	assert.equal(stored.display, 'person')
	assert.equal(stored.action, 'replyToMessage')
	// The server flattens `link.label` into `label` (PortalBlockNotes).
	const projected = { ...stored, label: stored.link.label }
	const record = { assigneePublicName: 'Sanne Verhoeven', assignedGroupPublicName: 'team Registratie, kantoor Utrecht' }
	const nl = noteForRecord(shaped(projected, 'nl'), record, { locale: 'nl' })
	assert.equal(nl.person.initials, 'SV')
	assert.equal(nl.label, 'Vraag stellen')
	assert.match(nl.text, /komt hij bij Sanne Verhoeven terecht/)
	const en = noteForRecord(shaped(projected, 'en'), record, { locale: 'en' })
	assert.equal(en.title, 'Handled by')
	assert.equal(en.label, 'Ask a question')
	// Zuiddrecht's portal places no person note.
	const zuid = JSON.parse(read('lib/Settings/sites/mijn-zuidwaard.json'))
	assert.equal((zuid.portal.blockNotes || []).some((note) => note.display === 'person'), false)
})
