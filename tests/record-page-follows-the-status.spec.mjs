#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// record-page-follows-the-status.spec.mjs: a record page that follows its
// record (portal caseRefreshSeconds) reads the record collection again in
// place, without a loading state, and keeps what it shows when a read fails;
// a block over the open record reads its answer again when the record's
// revision changes.
//
// Usage:
//   node --test tests/record-page-follows-the-status.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { recordRevisionOf, refreshRecordAnswer } from '../src/site/components/mijn/recordAnswer.js'
import { createCollectionLoader } from '../src/site/pages/collections/collectionLoader.js'

const cases = { id: 'mijnZaken', register: 'dossiq', schema: 'case' }

test('following reads the record again in place and the new status lands', async () => {
	const answers = [
		[{ id: 'c-1', statusPublicLabel: 'Ontvangen' }],
		[{ id: 'c-1', statusPublicLabel: 'In behandeling' }],
	]
	const store = {}
	const seen = []
	const api = { fetchCollection: async () => answers.shift() }
	const loader = createCollectionLoader({ api, store })
	await loader.load(cases)
	assert.equal(store.mijnZaken.objects[0].statusPublicLabel, 'Ontvangen')
	const read = loader.follow(cases)
	// No loading state while it reads: the open record stays on screen.
	seen.push(store.mijnZaken.loading)
	assert.equal(await read, true)
	assert.deepEqual(seen, [false])
	assert.equal(store.mijnZaken.objects[0].statusPublicLabel, 'In behandeling')
})

test('a failed follow keeps the rows on screen', async () => {
	let fail = false
	const store = {}
	const api = {
		fetchCollection: async () => {
			if (fail) {
				throw new Error('offline')
			}
			return [{ id: 'c-1', statusPublicLabel: 'Ontvangen' }]
		},
	}
	const loader = createCollectionLoader({ api, store })
	await loader.load(cases)
	fail = true
	assert.equal(await loader.follow(cases), false)
	assert.equal(store.mijnZaken.failed, false)
	assert.equal(store.mijnZaken.objects[0].statusPublicLabel, 'Ontvangen')
})

test('a follow does not overrun a load that is still running', async () => {
	const store = { mijnZaken: { loading: true, failed: false, objects: [] } }
	let reads = 0
	const loader = createCollectionLoader({ api: { fetchCollection: async () => { reads++; return [] } }, store })
	assert.equal(await loader.follow(cases), false)
	assert.equal(reads, 0)
})

test('a record revision follows @self.updated, then version, then status', () => {
	assert.equal(recordRevisionOf({ '@self': { updated: 't2', version: 3 }, status: 's' }), 't2')
	assert.equal(recordRevisionOf({ '@self': { version: 3 }, status: 's' }), '3')
	assert.equal(recordRevisionOf({ status: 's' }), 's')
	assert.equal(recordRevisionOf(null), '')
})

test('a block reads its answer again in place, and keeps it on a failed read', async () => {
	const block = {
		recordId: 'c-1',
		collection: 'mijnZaken',
		record: { id: 'c-1' },
		answer: { steps: [{ title: 'Ontvangst', reached: true }] },
		failed: false,
	}
	const good = { fetchSteps: async () => ({ steps: [{ title: 'Ontvangst', reached: true }, { title: 'Controle', reached: true }] }) }
	assert.equal(await refreshRecordAnswer(block, { api: good, fetch: 'fetchSteps', list: 'steps' }), true)
	assert.equal(block.answer.steps.length, 2)
	const bad = { fetchSteps: async () => { throw new Error('offline') } }
	assert.equal(await refreshRecordAnswer(block, { api: bad, fetch: 'fetchSteps', list: 'steps' }), false)
	assert.equal(block.answer.steps.length, 2)
	assert.equal(block.failed, false)
})
