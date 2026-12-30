#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// row-action-then-open.spec.mjs: an endpoint row action that says
// `thenOpen: "record"` opens its row's record page after a plain success
// (credential-done-step, boards commonground/PtCredentialDone and
// conduction/PtCredentialDone).
//
// Usage:
//   node --test tests/row-action-then-open.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { recordPageRoute, recordToOpenAfter, runRowAction } from '../src/shared/rowAction.js'

const CONFIRM = { id: 'confirmCredential', rowField: 'itemId', thenOpen: 'record' }
const ROW = { id: 'item-1', label: 'API-sleutel koppeling zaaksysteem', status: 'shown' }
const SOURCED = { id: 'credentialHandovers', source: { app: 'keepiq', action: 'listCredentialHandovers' } }

test('a confirmed handover opens its own record', async () => {
	const api = {
		async forwardAction() {
			return { ok: true, status: 200, body: { itemId: 'item-1', status: 'confirmed', confirmedByName: 'Sanne de Vries' } }
		},
	}
	const outcome = await runRowAction(api, { collection: SOURCED, row: ROW, action: CONFIRM })
	assert.equal(recordToOpenAfter({ action: CONFIRM, row: ROW, outcome }), 'item-1')
})

test('a refused confirm opens nothing', async () => {
	const api = {
		async forwardAction() {
			return { ok: false, status: 422, body: { message: 'Vink aan dat je het hebt opgeslagen.' } }
		},
	}
	const outcome = await runRowAction(api, { collection: SOURCED, row: ROW, action: CONFIRM })
	assert.equal(recordToOpenAfter({ action: CONFIRM, row: ROW, outcome }), '')
	assert.equal(recordToOpenAfter({ action: CONFIRM, row: ROW, outcome: { redirect: null, messageKey: 'This can no longer be done for this item.' } }), '')
})

test('without thenOpen, a redirect, a form error or a reveal, nothing opens', () => {
	const done = { redirect: null, messageKey: 'Done.' }
	assert.equal(recordToOpenAfter({ action: { id: 'confirmCredential' }, row: ROW, outcome: done }), '')
	assert.equal(recordToOpenAfter({ action: { ...CONFIRM, thenOpen: 'list' }, row: ROW, outcome: done }), '')
	assert.equal(recordToOpenAfter({ action: CONFIRM, row: ROW, outcome: { redirect: 'https://x.example/', messageKey: '' } }), '')
	assert.equal(recordToOpenAfter({ action: CONFIRM, row: ROW, outcome: { ...done, errors: { note: 'Te lang' } } }), '')
	assert.equal(recordToOpenAfter({ action: CONFIRM, row: ROW, outcome: { redirect: null, messageKey: '', revealed: [{ label: 'a', value: 'b' }] } }), '')
	assert.equal(recordToOpenAfter({ action: CONFIRM, row: {}, outcome: done }), '')
	assert.equal(recordToOpenAfter({ action: CONFIRM, row: ROW, outcome: null }), '')
	assert.equal(recordToOpenAfter({ action: CONFIRM, row: { '@self': { id: 'env-7' } }, outcome: done }), 'env-7')
})

test('the record page sits under the page route, its id encoded', () => {
	assert.equal(recordPageRoute('/mijn/keepiq/credentialHandovers', 'item-1'), '/mijn/keepiq/credentialHandovers/item-1')
	assert.equal(recordPageRoute('/mijn/keepiq/credentialHandovers/', 'a b/c'), '/mijn/keepiq/credentialHandovers/a%20b%2Fc')
	assert.equal(recordPageRoute('', 'item-1'), '')
	assert.equal(recordPageRoute('/mijn/keepiq/credentialHandovers', ''), '')
	assert.equal(recordPageRoute('/mijn/keepiq/credentialHandovers', undefined), '')
})

test('a keepiq row without id runs and opens under its rowField (itemId)', async () => {
	const keepiqRow = { itemId: 'item-9', label: 'Client secret Entra ID', status: 'shown' }
	const calls = []
	const api = {
		async forwardAction(...args) {
			calls.push(args)
			return { ok: true, status: 200, body: { itemId: 'item-9', status: 'confirmed' } }
		},
	}
	const outcome = await runRowAction(api, { collection: SOURCED, row: keepiqRow, action: CONFIRM })
	assert.deepEqual(calls, [['keepiq', 'confirmCredential', { itemId: 'item-9' }]])
	assert.equal(recordToOpenAfter({ action: CONFIRM, row: keepiqRow, outcome }), 'item-9')
	assert.equal(recordToOpenAfter({ action: CONFIRM, row: { itemId: { x: 1 } }, outcome }), '')
})
