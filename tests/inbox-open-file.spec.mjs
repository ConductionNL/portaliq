// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// A split inbox may open an attachment in a new tab (inbox-open-file): the
// tab opens on the click, the file is fetched into it, and when the file
// cannot be fetched the tab closes again and the inbox says the download did
// not work.
//
// Usage:
//   node --test tests/inbox-open-file.spec.mjs
//
// @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-split-inbox-may-open-an-attachment-in-a-new-tab

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { loadSfc } from './support/render-sfc.mjs'

const MESSAGE = {
	id: 'msg-1',
	_source: { collection: 'berichten', register: 'kvk', schema: 'bericht' },
}
const LETTER = { id: 'file-9', name: 'Inschrijving.pdf' }

/**
 * Run the inbox page's openFile with a stand-in window and api.
 *
 * @param {object|null} answer What api.openFile resolves to.
 * @return {Promise<object>} The page, the tab and what the api was asked.
 */
async function open(answer) {
	const { methods } = await loadSfc('src/site/pages/inbox/InboxPage.vue')
	const tab = { closed: false, close() { this.closed = true } }
	const asked = []
	const page = {
		downloadingId: null,
		downloadFailedFor: 'earlier',
		api: {
			openFile: async (...args) => {
				asked.push(args)
				return answer
			},
		},
	}
	const before = globalThis.window
	globalThis.window = { open: (url, target) => (url === '' && target === '_blank' ? tab : null) }
	try {
		await methods.openFile.call(page, MESSAGE, LETTER)
	} finally {
		globalThis.window = before
	}
	return { page, tab, asked }
}

test('choosing Openen fetches the letter into the tab opened on the click', async () => {
	const { page, tab, asked } = await open({ ok: true })

	assert.equal(asked.length, 1)
	const [collection, id, file, into] = asked[0]
	assert.deepEqual(collection, { id: 'berichten', register: 'kvk', schema: 'bericht' })
	assert.equal(id, 'msg-1')
	assert.equal(file, LETTER)
	assert.equal(into, tab)
	assert.equal(tab.closed, false)
	assert.equal(page.downloadFailedFor, null)
	assert.equal(page.downloadingId, null)
})

test('a refused download closes the tab and says it did not work', async () => {
	for (const answer of [{ ok: false }, null]) {
		const { page, tab } = await open(answer)
		assert.equal(tab.closed, true, JSON.stringify(answer))
		assert.equal(page.downloadFailedFor, 'msg-1')
		assert.equal(page.downloadingId, null)
	}
})
