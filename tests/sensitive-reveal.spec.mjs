#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// sensitive-reveal.spec.mjs: a collection its app answers through an endpoint
// action, a row action on it, and the values a sensitive action reveals once
// (keepiq portal-handover, client-environment-status).
//
// Usage:
//   node --test tests/sensitive-reveal.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { sourcedRows } from '../src/shared/portalApi.js'
import { runRowAction } from '../src/shared/rowAction.js'
import { revealedFields, revealSeconds, timeLeft } from '../src/shared/sensitiveReveal.js'

const SOURCED = { id: 'credentialHandovers', source: { app: 'keepiq', action: 'listCredentialHandovers' } }

test('a sourced answer lists its objects, results or items, and nothing else', () => {
	assert.deepEqual(sourcedRows({ objects: [{ id: 'a' }, null, 'x'] }), [{ id: 'a' }])
	assert.deepEqual(sourcedRows({ results: [{ id: 'b' }] }), [{ id: 'b' }])
	assert.deepEqual(sourcedRows({ items: [] }), [])
	assert.equal(sourcedRows({ objects: 'x' }), null)
	assert.equal(sourcedRows(null), null)
})

test('the values a sensitive answer reveals, as a list or a map', () => {
	assert.deepEqual(
		revealedFields({ fields: [{ label: 'Gebruiker', value: 'admin' }, { label: 'Wachtwoord', value: 's3cr3t' }, { label: '', value: 'x' }, { label: 'Leeg', value: '' }] }),
		[{ label: 'Gebruiker', value: 'admin' }, { label: 'Wachtwoord', value: 's3cr3t' }],
	)
	assert.deepEqual(revealedFields({ values: { 'API-sleutel': 'k-1', Poort: 8443, Fout: { x: 1 } } }), [
		{ label: 'API-sleutel', value: 'k-1' },
		{ label: 'Poort', value: '8443' },
	])
	assert.deepEqual(revealedFields({ values: ['x'] }), [])
	assert.deepEqual(revealedFields(null), [])
})

test('the reveal timer: the action\'s own seconds in range, else a minute', () => {
	assert.equal(revealSeconds({ hideAfterSeconds: 90 }), 90)
	assert.equal(revealSeconds({ hideAfterSeconds: 5 }), 60)
	assert.equal(revealSeconds({}), 60)
	assert.equal(timeLeft(90), '1:30')
	assert.equal(timeLeft(9), '0:09')
	assert.equal(timeLeft(-3), '0:00')
})

test('a row action on a sourced collection goes to its app with the row id under rowField', async () => {
	const calls = []
	const api = {
		async forwardAction(...args) {
			calls.push(args)
			return { ok: true, status: 200, body: { message: 'Bevestigd' } }
		},
		async forwardRowAction() {
			throw new Error('a sourced row is not proved against a register')
		},
	}
	const outcome = await runRowAction(api, {
		collection: SOURCED,
		row: { id: 'item-1' },
		action: { id: 'confirmCredential', rowField: 'itemId', endpoint: '/x' },
		answers: { statement: 'saved' },
	})

	assert.deepEqual(calls, [['keepiq', 'confirmCredential', { statement: 'saved', itemId: 'item-1' }]])
	assert.equal(outcome.message, 'Bevestigd')
	assert.equal(outcome.revealed, undefined)
})

test('a sensitive row action answers the values to reveal, never a message', async () => {
	const api = {
		async forwardAction() {
			return { ok: true, status: 200, body: { fields: [{ label: 'Wachtwoord', value: 's3cr3t' }], message: 'not shown' } }
		},
	}
	const outcome = await runRowAction(api, {
		collection: SOURCED,
		row: { id: 'item-1' },
		action: { id: 'revealCredential', rowField: 'itemId', endpoint: '/x', sensitive: true },
	})

	assert.deepEqual(outcome, { redirect: null, messageKey: '', revealed: [{ label: 'Wachtwoord', value: 's3cr3t' }] })

	const refused = await runRowAction({ async forwardAction() { return { ok: false, status: 403, body: {} } } }, {
		collection: SOURCED,
		row: { id: 'item-1' },
		action: { id: 'revealCredential', rowField: 'itemId', endpoint: '/x', sensitive: true },
	})
	assert.equal(refused.revealed, undefined)
	assert.notEqual(refused.messageKey, '')
})
