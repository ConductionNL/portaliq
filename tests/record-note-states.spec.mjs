#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// record-note-states.spec.mjs: a note filled from the open record may name
// the states it is drawn for (`whenRecord`), so a block's note "Opgeslagen en
// bevestigd" shows only on a confirmed handover (credential-done-step, board
// commonground/PtCredentialDone).
//
// Usage:
//   node --test tests/record-note-states.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { blockNotesFor, noteForRecord, recordMatches } from '../src/site/components/mijn/blockNotes.js'

const WHERE = { app: 'keepiq', collection: 'credentialHandovers', type: 'collection', locale: 'nl' }

const DONE_NOTE = {
	app: 'keepiq',
	collection: 'credentialHandovers',
	type: 'collection',
	at: 'top',
	fromRecord: true,
	whenRecord: { field: 'status', in: ['confirmed'] },
	display: 'rows',
	title: 'Opgeslagen en bevestigd',
	text: 'Door | {confirmedByName}\nHet platform ziet | deze twee regels, niets meer',
	translations: { en: { title: 'Saved and confirmed', text: 'By | {confirmedByName}\nThe platform sees | these two lines, nothing more' } },
}

const CONFIRMED = { id: 'item-1', status: 'confirmed', confirmedByName: 'Sanne de Vries' }

test('the shaped note keeps whenRecord, and a malformed one is dropped', () => {
	const [nl] = blockNotesFor([DONE_NOTE], WHERE)
	assert.deepEqual(nl.whenRecord, { field: 'status', in: ['confirmed'] })
	const [bad] = blockNotesFor([{ ...DONE_NOTE, whenRecord: { field: 'status', in: [] } }], WHERE)
	assert.equal(bad.whenRecord, undefined)
})

test('a confirmed handover draws the note, filled from the record, nl and en', () => {
	const [nl] = blockNotesFor([DONE_NOTE], WHERE)
	const filled = noteForRecord(nl, CONFIRMED, { locale: 'nl' })
	assert.equal(filled.title, 'Opgeslagen en bevestigd')
	assert.match(JSON.stringify(filled), /Sanne de Vries/)
	const [en] = blockNotesFor([DONE_NOTE], { ...WHERE, locale: 'en' })
	assert.equal(noteForRecord(en, CONFIRMED, { locale: 'en' }).title, 'Saved and confirmed')
})

test('any other state, or no open record, draws nothing', () => {
	const [nl] = blockNotesFor([DONE_NOTE], WHERE)
	assert.equal(noteForRecord(nl, { ...CONFIRMED, status: 'sent' }, { locale: 'nl' }), null)
	assert.equal(noteForRecord(nl, { id: 'item-1' }, { locale: 'nl' }), null)
	assert.equal(noteForRecord(nl, null, { locale: 'nl' }), null)
})

test('a note without whenRecord is drawn for every state, as before', () => {
	const [nl] = blockNotesFor([{ ...DONE_NOTE, whenRecord: undefined }], WHERE)
	assert.notEqual(noteForRecord(nl, { ...CONFIRMED, status: 'sent' }, { locale: 'nl' }), null)
})

test('whenRecord can be asked of the open record on its own (a note filled from another row)', () => {
	const [nl] = blockNotesFor([{ ...DONE_NOTE, fromRow: { field: 'status', in: ['sent'] } }], WHERE)
	assert.equal(recordMatches(nl, CONFIRMED), true)
	assert.equal(recordMatches(nl, { ...CONFIRMED, status: 'sent' }), false)
	assert.equal(recordMatches({ title: 'x' }, { status: 'sent' }), true)
})
