// SPDX-License-Identifier: EUPL-1.2
//
// download-everything-we-hold: the mailed `#download=` link is kept through the
// sign-in and taken once; the row's answer reads as one line per state.
//
// @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#3

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	DOWNLOAD_STORAGE_KEY,
	hasDownloadToken,
	keepDownloadToken,
	parseDownloadFragment,
	takeDownloadToken,
} from '../src/shared/downloadLink.js'
import { EXPORT_LINES, exportStateOf } from '../src/site/pages/e/detailsExport.js'

const TOKEN = 'a'.repeat(48)

function memory() {
	const items = new Map()
	return {
		getItem: (key) => (items.has(key) ? items.get(key) : null),
		setItem: (key, value) => items.set(key, String(value)),
		removeItem: (key) => items.delete(key),
	}
}

test('a fragment names a token only in the exact shape', () => {
	assert.equal(parseDownloadFragment(`#download=${TOKEN}`), TOKEN)
	assert.equal(parseDownloadFragment('#download=../etc'), '')
	assert.equal(parseDownloadFragment(`#open=${TOKEN}`), '')
	assert.equal(parseDownloadFragment(undefined), '')
})

test('the link is kept through the sign-in, stripped from the address and taken once', () => {
	const storage = memory()
	const replaced = []
	const kept = keepDownloadToken(
		{ hash: `#download=${TOKEN}`, pathname: '/portal/mijn-zuidwaard', search: '' },
		{ replaceState: (_s, _t, url) => replaced.push(url) },
		storage,
	)
	assert.equal(kept, true)
	assert.deepEqual(replaced, ['/portal/mijn-zuidwaard'])
	assert.equal(storage.getItem(DOWNLOAD_STORAGE_KEY), TOKEN)
	assert.equal(hasDownloadToken(storage), true)
	assert.equal(takeDownloadToken(storage), TOKEN)
	assert.equal(takeDownloadToken(storage), '', 'a reload asks nothing twice')
	assert.equal(hasDownloadToken(storage), false)
	assert.equal(keepDownloadToken({ hash: '#open=a/b/c' }, null, storage), false)
})

test('the row says what the request did', () => {
	assert.equal(exportStateOf({ ok: true, status: 202 }), 'sent')
	assert.equal(exportStateOf({ ok: false, status: 429 }), 'too_soon')
	assert.equal(exportStateOf({ ok: false, status: 409 }), 'no_address')
	assert.equal(exportStateOf({ ok: false, status: 503 }), 'failed')
	assert.equal(exportStateOf(null), 'failed')
	for (const state of ['asking', 'sent', 'too_soon', 'no_address', 'failed', 'saving', 'saved', 'gone']) {
		assert.ok(EXPORT_LINES[state], state)
	}
})
