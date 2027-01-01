#!/usr/bin/env node
// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// On an open record the list block leaves the page, but the notes the portal
// fills from that record ("Opgeslagen en bevestigd", board
// conduction/PtCredentialDone) still stand on it, in a notes-only slot.
//
// @spec openspec/changes/credential-done-step/specs/portal-contribution-contract/spec.md#requirement-a-main-column-note-may-be-filled-from-the-open-record-and-shown-for-some-of-its-states
//
// Usage:
//   node --test tests/record-notes-slot.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'

globalThis.window = {
	location: { hash: '', pathname: '/', search: '' },
	history: { replaceState() {} },
	sessionStorage: { getItem: () => null, setItem() {}, removeItem() {} },
	localStorage: { getItem: () => null, setItem() {}, removeItem() {} },
}

const { loadSfc } = await import('./support/render-sfc.mjs')
const page = await loadSfc('src/site/pages/collections/ContributionPage.vue')

const LIST = { index: 0, kind: 'table', collection: { id: 'credentials' }, block: { type: 'collection' } }
const DETAIL = { index: 1, kind: 'detail', collection: { id: 'credentials' }, block: { type: 'detail' } }

/**
 * The page with an open record and the notes the list's slot would carry.
 *
 * @param {Array<object>} slotNotes The notes `blockNotesOf` answers for the slot.
 * @return {object} The view model.
 */
function vmWith(slotNotes) {
	return {
		recordPage: { collection: 'credentials' },
		blocks: [LIST, DETAIL],
		activeRecord: { id: 'c-1', status: 'confirmed' },
		blockNotesOf: (item) => (item.kind === 'recordNotes' ? slotNotes : []),
	}
}

test('an open record keeps the list notes filled from it, in a notes-only slot before the record', () => {
	const blocks = page.computed.recordBlocks.call(vmWith([{ fromRecord: true, title: 'Opgeslagen en bevestigd' }]))
	assert.deepEqual(blocks.map((item) => item.kind), ['recordNotes', 'detail'])
	assert.equal(blocks[0].collection.id, 'credentials', 'the slot keeps the list collection its notes belong to')
	assert.equal(blocks.some((item) => item.kind === 'table'), false, 'the list itself stays off the record')
})

test('without such a note the open record shows no slot', () => {
	const blocks = page.computed.recordBlocks.call(vmWith([]))
	assert.deepEqual(blocks.map((item) => item.kind), ['detail'])
})

test('without an open record the list stands as before', () => {
	const vm = { ...vmWith([{ fromRecord: true }]), activeRecord: null }
	const blocks = page.computed.recordBlocks.call(vm)
	assert.deepEqual(blocks.map((item) => item.kind), ['table'])
})

test('a list that stays beside the open record keeps its own notes and adds no slot', () => {
	const beside = { ...LIST, block: { type: 'collection', besideRecord: true } }
	const vm = { ...vmWith([{ fromRecord: true }]), blocks: [beside, DETAIL] }
	const blocks = page.computed.recordBlocks.call(vm)
	assert.deepEqual(blocks.map((item) => item.kind), ['table', 'detail'])
})

/**
 * The page methods that fill the list's notes, over the given notes and rows.
 *
 * @param {Array<object>} notes The portal's block notes.
 * @param {Array<object>} rows The list's rows.
 * @return {object} The view model.
 */
function notesVm(notes, rows) {
	const vm = {
		portal: { blockNotes: notes },
		currentContribution: { app: 'keepiq' },
		lang: 'nl',
		activeRecord: { id: 'c-1', status: 'confirmed', confirmedByName: 'Sanne' },
		countedRowsOf: () => rows,
	}
	vm.noteFromRow = page.methods.noteFromRow.bind(vm)
	vm.noteFromOpenRecord = page.methods.noteFromOpenRecord.bind(vm)
	return vm
}

test('the slot keeps a row note shown for the open record, and leaves a row note of the list alone', () => {
	const base = { app: 'keepiq', collection: 'credentials', type: 'collection', at: 'top', fromRecord: true }
	const notes = [
		{ ...base, title: 'Opgeslagen en bevestigd', text: 'Door jou, {confirmedByName}.', whenRecord: { field: 'status', in: ['confirmed'] } },
		{ ...base, title: 'Nog één gegeven staat klaar', text: '{label} staat klaar.', whenRecord: { field: 'status', in: ['confirmed'] }, fromRow: { field: 'status', in: ['sent'] } },
		{ ...base, title: 'Staat klaar', text: '{label} staat klaar.', fromRow: { field: 'status', in: ['sent'] } },
	]
	const rows = [{ id: 'c-2', status: 'sent', label: 'API-sleutel' }]
	const slot = { ...LIST, kind: 'recordNotes' }

	const titles = page.methods.blockNotesOf.call(notesVm(notes, rows), slot).map((note) => note.title)

	assert.deepEqual(titles, ['Opgeslagen en bevestigd', 'Nog één gegeven staat klaar'])
})
