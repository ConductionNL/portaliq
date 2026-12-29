// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtCredentials: mijn-conduction's access details page carries the summary
// line, the "Staat klaar" highlight and the recipients, as mijn-commonground does.
//
// @spec openspec/changes/conduction-access-details-board/specs/portal-contribution-contract/spec.md#requirement-mijn-conductions-access-details-page-carries-the-boards-summary-highlight-and-recipients

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	asideNotesFor,
	blockNoteFor,
	blockNotesFor,
	firstRowFor,
	noteForRecord,
	noteStandsAbove,
	noteWithCounts,
} from '../src/site/components/mijn/blockNotes.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const WHERE = { app: 'keepiq', collection: 'credentialHandovers', type: 'collection' }
const ROWS = [
	{ status: 'sent', label: 'API-sleutel', expiresAt: '2026-12-30', recipients: ['Anna de Wit', 'Bram Smit'] },
	{ status: 'sent', recipients: ['Bram Smit'] },
	{ status: 'rotation_requested' },
	{ status: 'expired' },
]

/** The portal's own notes, as the installer reads them. */
function siteNotes() {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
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

test('Mijn Conduction counts what waits, rotates and expired above the access details, nl and en', () => {
	const nl = blockNoteFor(siteNotes(), WHERE, 'nl')
	assert.ok(noteStandsAbove(nl), 'the line stands above the list')
	assert.equal(noteWithCounts(nl, ROWS, new Date(), 'nl').text, 'Staat klaar: 2 · Rotatie loopt: 1 · Verlopen: 1')
	const en = blockNoteFor(siteNotes(), WHERE, 'en')
	assert.equal(noteWithCounts(en, ROWS, new Date(), 'en').text, 'Ready: 2 · Rotation running: 1 · Expired: 1')
})

test('Mijn Conduction highlights the first handover that waits and offers to view it, nl and en', () => {
	const find = (locale) => blockNotesFor(siteNotes(), { ...WHERE, locale }).find((note) => note.fromRow)
	const nl = find('nl')
	assert.ok(noteStandsAbove(nl), 'the highlight stands above the list')
	const filled = noteForRecord(nl, firstRowFor(nl, ROWS), { locale: 'nl' })
	assert.equal(filled.title, 'Staat klaar')
	assert.match(filled.text, /^API-sleutel, verloopt /)
	assert.match(filled.text, /wachtwoordkluis/)
	assert.deepEqual([filled.action, filled.label], ['revealCredential', 'Nu bekijken'])
	const en = find('en')
	assert.match(noteForRecord(en, firstRowFor(en, ROWS), { locale: 'en' }).text, /^API-sleutel, expires /)
})

test('no highlight without a waiting row, or while the rows are unknown', () => {
	const nl = blockNotesFor(siteNotes(), { ...WHERE, locale: 'nl' }).find((note) => note.fromRow)
	assert.equal(firstRowFor(nl, [{ status: 'expired' }]), null)
	assert.equal(firstRowFor(nl, null), null)
})

test('Mijn Conduction names who may view, from the recipients of the handovers, nl and en', () => {
	const where = { app: 'keepiq', blocks: [{ type: 'collection', collection: 'credentialHandovers' }] }
	const pick = (lang) => asideNotesFor(siteNotes(), where, lang).find((note) => /\{recipients\}/.test(note.text))
	assert.match(
		noteWithCounts(pick('nl'), ROWS, new Date(), 'nl').text,
		/^Contactpersonen met de rol beheer: Anna de Wit en Bram Smit\./,
	)
	assert.match(
		noteWithCounts(pick('en'), ROWS, new Date(), 'en').text,
		/^Contacts with the administrator role: Anna de Wit and Bram Smit\./,
	)
})
