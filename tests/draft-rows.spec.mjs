#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// draft-rows.spec.mjs: the resident's unfinished forms as task rows: oldest
// save first, unusable drafts left out, a meta line that says when it was saved
// and how far it got, and the row's id, badge and button.
//
// @spec openspec/specs/site-forms/spec.md#requirement-an-unfinished-form-says-how-far-it-got-req-fsr-006
//
// Usage:
//   node --test tests/draft-rows.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { draftRows } from '../src/site/components/mijn/draftRows.js'

/**
 * A translator that fills the placeholders and keeps the English key.
 *
 * @param {string} key The text.
 * @param {object} vars The placeholder values.
 * @return {string} The filled text.
 */
function tr(key, vars = {}) {
	return key.replace(/\{(\w+)\}/g, (match, name) => String(vars[name]))
}

const OLD = { app: 'brp', action: 'uittreksel', label: 'Uittreksel', updatedAt: '2026-11-02T09:00:00Z', parts: 4, partsDone: 2 }
const NEW = { app: 'wmo', action: 'aanvraag', updatedAt: '2026-11-30T09:00:00Z' }

test('anything but a list gives no rows', () => {
	assert.deepEqual(draftRows(null, tr), [])
	assert.deepEqual(draftRows(undefined, tr), [])
	assert.deepEqual(draftRows({}, tr), [])
})

test('a draft without an app or an action is left out', () => {
	const rows = draftRows([null, { action: 'x' }, { app: 'brp' }, OLD], tr)

	assert.equal(rows.length, 1)
	assert.equal(rows[0].id, 'draft:brp:uittreksel')
})

test('the oldest save comes first and the list given is not reordered', () => {
	const drafts = [NEW, OLD]

	const rows = draftRows(drafts, tr)

	assert.deepEqual(rows.map((row) => row.id), ['draft:brp:uittreksel', 'draft:wmo:aanvraag'])
	assert.deepEqual(drafts, [NEW, OLD])
})

test('a row has a title naming the application, the Draft badge and a Continue button', () => {
	const [row] = draftRows([OLD], tr)

	assert.equal(row.title, 'Finish your application Uittreksel')
	assert.deepEqual(row.badge, { text: 'Draft', state: 'info' })
	assert.equal(row.buttonLabel, 'Continue')
	assert.ok(row.route.includes('brp'), row.route)
})

test('a draft without a label is named by its action', () => {
	const [row] = draftRows([NEW], tr)

	assert.equal(row.title, 'Finish your application aanvraag')
})

test('the meta line says the day it was saved, without the year, and how far it got', () => {
	const [row] = draftRows([OLD], tr, 'nl')

	assert.match(row.meta, /^Draft, saved on 2 november · 2 of 4 parts filled in$/)
})

test('the meta line has no progress when the parts are not known', () => {
	const [row] = draftRows([NEW], tr, 'nl')

	assert.equal(row.meta, 'Draft, saved on 30 november')
	assert.equal(draftRows([{ ...NEW, parts: 0, partsDone: 0 }], tr)[0].meta, 'Draft, saved on 30 november')
	assert.equal(draftRows([{ ...NEW, parts: 4 }], tr)[0].meta, 'Draft, saved on 30 november')
})

test('the meta line says only Draft when the save day is not known', () => {
	const [row] = draftRows([{ app: 'brp', action: 'x' }], tr)

	assert.equal(row.meta, 'Draft')
})
