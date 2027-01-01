/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * An earlier post in the open thread shows its files (openspec
 * inbox-post-files, board conduction/PtMessages).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

import { postFilesOf } from '../src/site/pages/inbox/inbox.js'

const read = (path) => readFileSync(new URL(path, import.meta.url), 'utf8')
const page = read('../src/site/pages/inbox/InboxPage.vue')

const postFilesFor = (chosen) => (message) => postFilesOf(message, chosen)

const opening = { id: 'm1', _files: [{ id: 'f1', name: 'draaiboek-upgrade.pdf' }] }
const reply = { id: 'm2', thread: 'm1', _files: [] }

// Scenario: a-file-sent-with-an-earlier-message-is-downloaded-from-the-thread
test('an earlier post lists its files as download buttons inside its bubble', () => {
	assert.deepEqual(postFilesFor(reply)(opening), opening._files)
	assert.deepEqual(postFilesFor(reply)(reply), [])
	assert.match(page, /v-for="file in postFiles\(post\)"/)
	assert.match(page, /@click="download\(post, file\)"/)
})

// Scenario: the-opened-message-s-files-are-not-repeated
test('the opened message shows no files in its post', () => {
	assert.deepEqual(postFilesFor(opening)(opening), [])
	assert.match(page, /v-if="attachments\(chosen\)\.length > 0"/)
})

test('a re-fetched copy of the opened message is still told apart by its id', () => {
	const refetched = { ...opening }
	assert.deepEqual(postFilesFor(refetched)(opening), [])
	assert.deepEqual(postFilesFor(null)(opening), opening._files)
})
