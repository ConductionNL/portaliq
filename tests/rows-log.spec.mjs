// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A list page may show one log over its rows (board commonground/PtCredentials
// "Logboek").
//
// @spec openspec/changes/list-log-over-rows/specs/portal-contribution-contract/spec.md#requirement-a-list-page-may-show-one-log-over-its-rows

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { readFileSync } from 'node:fs'
import { MAX_LOGGED_ROWS, mergedTimeline, readRowsLog } from '../src/site/lib/rowsLog.js'

const api = { label: '', entries: [{ id: '0', message: 'Verstuurd', occurredAt: '2026-12-10T09:00:00Z' }, { id: '1', message: 'Bekeken', occurredAt: '2026-12-12T10:00:00Z' }] }
const smtp = { label: '', entries: [{ id: '0', message: 'Rotatie gevraagd', occurredAt: '2026-12-11T09:41:00Z' }, { id: '1', message: 'Zonder moment' }] }

test('the logs of the rows merge newest first, an undated line last', () => {
	const merged = mergedTimeline([api, null, smtp], 8)
	assert.deepEqual(merged.entries.map((e) => e.message), ['Bekeken', 'Rotatie gevraagd', 'Verstuurd', 'Zonder moment'])
	assert.equal(new Set(merged.entries.map((e) => e.id)).size, 4)
})

test('the merged log keeps at most the limit, and nothing read gives null', () => {
	assert.equal(mergedTimeline([api, smtp], 2).entries.length, 2)
	assert.equal(mergedTimeline([null, null], 8), null)
	assert.equal(mergedTimeline(null, 8), null)
})

test('the log is read for the first rows only, and a failed read is left out', async () => {
	const rows = Array.from({ length: MAX_LOGGED_ROWS + 2 }, (_, i) => ({ id: String(i) }))
	const asked = []
	const merged = await readRowsLog(rows, async (row) => {
		asked.push(row.id)
		if (row.id === '1') {
			throw new Error('429')
		}
		return row.id === '0' ? api : null
	}, 8)
	assert.equal(asked.length, MAX_LOGGED_ROWS)
	assert.deepEqual(merged.entries.map((e) => e.message), ['Bekeken', 'Verstuurd'])
})

const source = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

test('a list page hands its rows to a timeline block that reads over them', () => {
	const page = source('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /<TimelineBlock[\s\S]*?:rows="logRowsOf\(item\)"/)
	const method = page.slice(page.indexOf('\t\tlogRowsOf(item) {'), page.indexOf('\t\trowsOf(item) {'))
	assert.match(method, /overRows !== true/)
	assert.match(method, /loaded\.loading/)
	assert.match(method, /return this\.rowsOf\(item\)/)
})

test('the timeline block reloads when the rows change, not on every render', () => {
	const block = source('src/site/components/mijn/TimelineBlock.vue')
	assert.match(block, /rowsKey\(\) \{\s*return this\.overRows \? this\.rows\.map/)
	assert.match(block, /watch: \{[\s\S]*?rowsKey\(\) \{/)
	assert.match(block, /readRowsLog\(/)
})

test('a timeline block over the rows makes the page read its collection, and hides when nothing was read', async () => {
	const { collectionIdsFor } = await import('../src/site/pages/collections/collectionLoader.js')
	assert.deepEqual(collectionIdsFor({ blocks: [{ type: 'timeline', collection: 'credentialHandovers', overRows: true }] }), ['credentialHandovers'])
	assert.deepEqual(collectionIdsFor({ blocks: [{ type: 'timeline', collection: 'credentialHandovers' }] }), [])
	const block = source('src/site/components/mijn/TimelineBlock.vue')
	assert.match(block, /v-if="recordId \|\| \(overRows && !nothingRead\)"/)
	assert.match(block, /this\.nothingRead = answer === null/)
})
