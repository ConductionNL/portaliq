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

const read = (path) => readFileSync(new URL(path, import.meta.url), 'utf8')
const page = read('../src/site/pages/inbox/InboxPage.vue')

/**
 * postFiles() as the page defines it, bound to a stand-in component.
 *
 * @param {object|null} chosen The opened message.
 * @return {Function} postFiles(message).
 */
function postFilesFor(chosen) {
	const body = page.match(/postFiles\(message\) \{([^}]*)\}/)[1]
	const vm = {
		chosen,
		attachments: (message) => message?.files ?? [],
	}
	return new Function('message', body).bind(vm)
}

const opening = { id: 'm1', files: [{ id: 'f1', name: 'draaiboek-upgrade.pdf' }] }
const reply = { id: 'm2', thread: 'm1', files: [] }

// Scenario: a-file-sent-with-an-earlier-message-is-downloaded-from-the-thread
test('an earlier post lists its files as download buttons inside its bubble', () => {
	assert.deepEqual(postFilesFor(reply)(opening), opening.files)
	assert.deepEqual(postFilesFor(reply)(reply), [])
	assert.match(page, /v-for="file in postFiles\(post\)"/)
	assert.match(page, /@click="download\(post, file\)"/)
})

// Scenario: the-opened-message-s-files-are-not-repeated
test('the opened message shows no files in its post', () => {
	assert.deepEqual(postFilesFor(opening)(opening), [])
	assert.match(page, /v-if="attachments\(chosen\)\.length > 0"/)
})
