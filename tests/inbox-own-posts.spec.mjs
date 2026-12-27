/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The client's own posts in the open thread (openspec inbox-own-posts, board
 * conduction/PtMessages).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (path) => readFileSync(new URL(path, import.meta.url), 'utf8')

// Scenario: the-client-s-own-reply-is-pale
test("a post with direction inbound is marked as the client's own and drawn pale", () => {
	const page = read('../src/site/pages/inbox/InboxPage.vue')
	assert.match(page, /'pq-inbox-split__said--own': isOwnPost\(post\)/)
	assert.match(
		page,
		/isOwnPost\(message\) \{\s*return message\?\.direction === 'inbound'/,
	)
	const css = read('../css/site-theme.css')
	assert.match(
		css,
		/\.pq-inbox-split__said--own \.pq-inbox-split__avatar \{[^}]*primary-light/,
	)
	assert.match(
		css,
		/\.pq-inbox-split__said--own \.pq-inbox-split__body--bubble \{[^}]*primary-light/,
	)
})

// Scenario: without-a-direction-field-nothing-changes
test("only a post whose direction is exactly inbound is the client's own", () => {
	const page = read('../src/site/pages/inbox/InboxPage.vue')
	const body = page.match(/isOwnPost\(message\) \{([^}]*)\}/)[1]
	const isOwnPost = new Function('message', body)
	assert.equal(isOwnPost({ direction: 'inbound' }), true)
	for (const message of [
		{ direction: 'outbound' },
		{},
		null,
		{ direction: 'Inbound' },
	]) {
		assert.equal(isOwnPost(message), false, JSON.stringify(message))
	}
})
