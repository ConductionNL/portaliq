/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A listed sender without the role, and its initials (openspec
 * inbox-sender-name, board conduction/PtMessages).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	listHead,
	senderInitials,
	senderName,
} from '../src/site/pages/inbox/inbox.js'

const read = (path) => readFileSync(new URL(path, import.meta.url), 'utf8')

// Scenario: the-list-shows-the-sender-s-name-and-its-initials
test('a "Name, role" sender heads the row with the name and its initials', () => {
	const message = { senderRole: 'Noor de Vries, consultant' }
	assert.deepEqual(listHead(message, 'vandaag 09:41'), {
		sender: 'Noor de Vries',
		moment: 'vandaag 09:41',
	})
	assert.equal(senderInitials(message.senderRole), 'NV')
	assert.equal(
		senderName(' Fenna Smit , accountmanager, Conduction'),
		'Fenna Smit',
	)
})

// Scenario: a-sender-without-a-role-is-unchanged
test('a sender without a comma is shown and abbreviated whole', () => {
	assert.equal(senderName('Conduction support'), 'Conduction support')
	assert.equal(senderInitials('Conduction support'), 'CS')
	assert.deepEqual(listHead({ senderRole: 'Conduction support' }, ''), {
		sender: 'Conduction support',
		moment: '',
	})
	// A role-only sender falls back to the source app's label.
	assert.deepEqual(
		listHead({ senderRole: ', consultant', _source: { label: 'Pipelinq' } }, ''),
		{ sender: 'Pipelinq', moment: '' },
	)
	for (const sender of [undefined, null, 42, {}]) {
		assert.equal(senderName(sender), '', String(sender))
	}
})

test('the hexagonal badge has the board proportions, filled to its edges', () => {
	const css = read('../css/site-theme.css')
	const hex = css.match(/\.pq-inbox-split__avatar--hex \{([^}]*)\}/)
	assert.ok(hex, 'the hex badge rule exists')
	assert.match(hex[1], /block-size: 41px/)
	assert.match(
		hex[1],
		/polygon\(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%\)/,
	)
	assert.match(
		css,
		/\.pq-inbox-split__said \.pq-inbox-split__avatar--hex \{[^}]*inline-size: 40px;[^}]*block-size: 46px;/,
	)
})
