#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// record-log-from-action.spec.mjs: a sourced collection may read its record
// log through an endpoint action (`source.log`), keepiq `credentialLog` with
// `itemId` (credential-done-step, board commonground/PtCredentialDone
// "Logboek van deze sleutel").
//
// Usage:
//   node --test tests/record-log-from-action.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { createPortalApi, logAsTimeline, sourcedLogOf, withSourcedIds } from '../src/shared/portalApi.js'

const HANDOVERS = {
	id: 'credentialHandovers',
	source: { app: 'keepiq', action: 'listCredentialHandovers', log: { action: 'credentialLog', rowField: 'itemId' } },
}

const LOG = {
	results: [
		{ event: 'sent', at: '2026-12-27T09:12:00+01:00', actorKind: 'staff', actorName: 'het platformteam', text: 'Klaargezet door het platformteam' },
		{ event: 'revealed', at: '2026-12-27T09:48:00+01:00', actorName: 'Sanne de Vries', text: 'Getoond aan Sanne de Vries' },
		{ event: 'confirmed', at: '2026-12-27T09:49:00+01:00', text: '' },
		{ at: '2026-12-27T09:50:00+01:00' },
	],
}

test('the log read a sourced collection names, else none', () => {
	assert.deepEqual(sourcedLogOf(HANDOVERS), { app: 'keepiq', action: 'credentialLog', rowField: 'itemId' })
	assert.deepEqual(sourcedLogOf({ source: { app: 'keepiq', log: { action: 'credentialLog' } } }).rowField, 'id')
	assert.equal(sourcedLogOf({ source: { app: 'keepiq', action: 'listCredentialHandovers' } }), null)
	assert.equal(sourcedLogOf({ source: { app: 'keepiq', log: { action: '../x' } } }), null)
	assert.equal(sourcedLogOf({ register: 'r', schema: 's' }), null)
	assert.equal(sourcedLogOf(null), null)
})

test('a log answer becomes timeline entries with what it carries only', () => {
	const timeline = logAsTimeline(LOG)
	assert.equal(timeline.entries.length, 3)
	assert.deepEqual(timeline.entries[0], {
		id: '0',
		message: 'Klaargezet door het platformteam',
		occurredAt: '2026-12-27T09:12:00+01:00',
		actorName: 'het platformteam',
	})
	assert.deepEqual(timeline.entries[2], { id: '2', message: 'confirmed', occurredAt: '2026-12-27T09:49:00+01:00' })
	assert.deepEqual(logAsTimeline({ results: [] }), { label: '', entries: [] })
	assert.equal(logAsTimeline({ message: 'Not found' }), null)
	assert.equal(logAsTimeline(null), null)
})

test('fetchTimeline reads a sourced log through the action with the record id', async () => {
	const api = createPortalApi({ apiBase: 'https://portal.example/api' }, {})
	const calls = []
	const fake = {
		...api,
		async forwardAction(...args) {
			calls.push(args)
			return { ok: true, status: 200, body: LOG }
		},
	}
	const timeline = await api.fetchTimeline.call(fake, HANDOVERS, 'item-1')
	assert.deepEqual(calls, [['keepiq', 'credentialLog', { itemId: 'item-1' }]])
	assert.equal(timeline.entries.length, 3)
})

test('a refused or failed log read draws nothing', async () => {
	const api = createPortalApi({ apiBase: 'https://portal.example/api' }, {})
	const refused = { ...api, forwardAction: async () => ({ ok: false, status: 404, body: { message: 'Not found' } }) }
	assert.equal(await api.fetchTimeline.call(refused, HANDOVERS, 'item-1'), null)
	const broken = { ...api, forwardAction: async () => { throw new Error('network') } }
	assert.equal(await api.fetchTimeline.call(broken, HANDOVERS, 'item-1'), null)
})

test('sourced rows take their id from source.idField where they have none', () => {
	const collection = { source: { app: 'keepiq', action: 'listCredentialHandovers', idField: 'itemId' } }
	assert.deepEqual(withSourcedIds([{ itemId: 'item-1' }, { id: 'own', itemId: 'item-2' }, { label: 'x' }], collection), [
		{ itemId: 'item-1', id: 'item-1' },
		{ id: 'own', itemId: 'item-2' },
		{ label: 'x' },
	])
	const rows = [{ itemId: 'item-1' }]
	assert.equal(withSourcedIds(rows, { source: { app: 'keepiq' } }), rows)
	assert.equal(withSourcedIds(null, collection), null)
})
