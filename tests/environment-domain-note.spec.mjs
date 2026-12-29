// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Mijn Commonground's environment page shows "Domein en inloggen" in its side
// column (board commonground/PtEnvironment), filled from the client's own
// environment record, with no figure of its own (portaliq#5269).
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-note-in-the-side-column-may-be-filled-from-the-open-record

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	asideNotesFor,
	noteForRecord,
} from '../src/site/components/mijn/blockNotes.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const WHERE = {
	app: 'stackiq',
	blocks: [{ type: 'detail', collection: 'clientEnvironments' }],
}

const RECORD = {
	host: 'werkplek.noorderwaard.nl',
	certificateValidUntil: '2027-02-04',
	identityProvider: 'Entra ID (OpenID Connect)',
	groupSync: 'Groepen uit Entra ID, elk uur',
}

/**
 * The site's side-column note titled `title`, in `locale`.
 *
 * @param {string} title The note's title in that language.
 * @param {string} locale The page language.
 * @return {object|undefined} The note.
 */
function sideNote(title, locale) {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	return asideNotesFor(site.portal.blockNotes, WHERE, locale).find(
		(note) => note.title === title,
	)
}

test('Domein en inloggen reads the address, certificate, sign-in and groups from the environment, nl and en', () => {
	const nl = noteForRecord(sideNote('Domein en inloggen', 'nl'), RECORD, {
		locale: 'nl',
	})
	assert.ok(nl, 'the note is drawn')
	for (const part of [
		'werkplek.noorderwaard.nl',
		'2027',
		'Entra ID (OpenID Connect)',
		'Groepen uit Entra ID, elk uur',
	]) {
		assert.ok(nl.text.includes(part), `the note shows ${part}`)
	}
	assert.ok(!nl.text.includes('{'), 'no placeholder is left')

	const en = noteForRecord(sideNote('Domain and sign-in', 'en'), RECORD, {
		locale: 'en',
	})
	assert.ok(en, 'the English note is drawn')
	assert.ok(
		en.text.includes('valid until'),
		'the certificate line reads in English',
	)
})

test('Domein en inloggen leaves out a line whose value the environment does not have', () => {
	const note = noteForRecord(
		sideNote('Domein en inloggen', 'nl'),
		{ host: 'werkplek.noorderwaard.nl' },
		{ locale: 'nl' },
	)
	assert.ok(note, 'the address alone still draws the note')
	assert.ok(
		!note.text.includes('Certificaat'),
		'no certificate line without a date',
	)
	assert.ok(
		!note.text.includes('Inloggen'),
		'no sign-in line without a sign-in service',
	)
})

test('Domein en inloggen draws nothing before the environment is read', () => {
	assert.equal(
		noteForRecord(sideNote('Domein en inloggen', 'nl'), null, { locale: 'nl' }),
		null,
	)
})
