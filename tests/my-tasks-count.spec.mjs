#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// my-tasks-count.spec.mjs: the count beside "My tasks" adds the open rows of
// the apps' tasks blocks, as the page lists them (board ThemeOverview draws
// Mijn taken 3: two requests from dossiq and one portal task).
//
// Usage:
//   node --test tests/my-tasks-count.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { contributedTaskCount, contributedTaskEntries, contributedTaskSources } from '../src/site/pages/inbox/contributedTasks.js'

const DOSSIQ = {
	app: 'dossiq',
	collections: [
		{ id: 'vragen', defaultFilters: { state: 'open' } },
		{ id: 'parkerenTaken', defaultFilters: { state: 'open' } },
	],
	pages: [
		{ id: 'overzicht', blocks: [{ type: 'tasks', collection: 'vragen', titleFields: ['summary'] }] },
		{ id: 'parkeren', blocks: [{ type: 'tasks', collection: 'parkerenTaken', titleFields: ['summary'] }] },
	],
}
const ROWS = {
	vragen: [
		{ id: 'v1', summary: 'Lees en onderteken de verklaring', state: 'open' },
		{ id: 'v2', summary: 'Betaal de leges', state: 'open' },
		{ id: 'v3', summary: 'Beantwoord', state: 'answered' },
	],
}

test('the count is the open rows of every tasks block, as the page lists them', async () => {
	const reads = []
	const fetch = async (collection, options) => {
		reads.push([collection.id, options.orNull])
		if (collection.id === 'parkerenTaken') {
			throw new Error('down')
		}
		return ROWS[collection.id] ?? null
	}
	const count = await contributedTaskCount({ contributions: [DOSSIQ] }, fetch)
	assert.equal(count, 2, 'two open requests; the answered one and the failed read add none')
	assert.deepEqual(reads, [['vragen', true], ['parkerenTaken', true]])
	const listed = contributedTaskSources({ contributions: [DOSSIQ] })
		.map((source) => contributedTaskEntries(source, ROWS[source.collection.id] ?? null, []).length)
		.reduce((a, b) => a + b, 0)
	assert.equal(count, listed, 'the same count the page lists')
})

test('no read, no contributions: none', async () => {
	assert.equal(await contributedTaskCount({ contributions: [DOSSIQ] }, null), 0)
	assert.equal(await contributedTaskCount(null, async () => []), 0)
	assert.equal(await contributedTaskCount({ contributions: [DOSSIQ] }, async () => null), 0)
})
