// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A page head button may open a row action on the first row that matches
// (board commonground/PtCredentials "Bekijk wat klaarstaat").
//
// @spec openspec/changes/head-button-opens-a-row-action/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-a-row-action-on-the-first-row-that-matches

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { headRowActionTarget } from '../src/site/lib/headRowAction.js'

const reveal = { id: 'revealCredential', label: 'Bekijk één keer' }
const rows = [
	{ id: 'a', status: 'confirmed' },
	{ id: 'b', status: 'sent' },
	{ id: 'c', status: 'sent' },
]
const parts = [
	{ items: [{ kind: 'richText' }, { kind: 'table', collection: { id: 'credentialHandovers' }, tableActions: [reveal] }] },
]
const button = { action: 'revealCredential', fromRow: { field: 'status', in: ['sent'] } }

test('the button opens the row action on the first row in the named state', () => {
	const target = headRowActionTarget({ parts, rowsOf: () => rows }, button)
	assert.equal(target.action, reveal)
	assert.equal(target.row.id, 'b')
	assert.equal(target.item.kind, 'table')
})

test('no matching row, no unknown rows and no offered action give nothing', () => {
	assert.equal(headRowActionTarget({ parts, rowsOf: () => [{ id: 'a', status: 'confirmed' }] }, button), null)
	assert.equal(headRowActionTarget({ parts, rowsOf: () => null }, button), null)
	assert.equal(headRowActionTarget({ parts, rowsOf: () => rows }, { ...button, action: 'other' }), null)
})

test('a button without fromRow is not a row action', () => {
	assert.equal(headRowActionTarget({ parts, rowsOf: () => rows }, { action: 'revealCredential' }), null)
	assert.equal(headRowActionTarget({ parts: null, rowsOf: () => rows }, button), null)
})
