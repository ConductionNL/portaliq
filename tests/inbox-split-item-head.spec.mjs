/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The head line of each conversation of the split inbox: sender left, moment
 * right (openspec inbox-split-item-head, board conduction/PtMessages).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { listHead } from '../src/site/pages/inbox/inbox.js'

const read = (path) => readFileSync(new URL(path, import.meta.url), 'utf8')

// Scenario: the-list-heads-a-conversation-with-its-sender-and-moment
test('itemHead sender heads a row with the sender and the moment', () => {
	assert.deepEqual(listHead({ senderRole: ' Noor de Vries ' }, 'vandaag 10:12'), {
		sender: 'Noor de Vries',
		moment: 'vandaag 10:12',
	})
	// Without a role the source app's label names the sender.
	assert.deepEqual(
		listHead({ senderRole: '', _source: { label: 'Stackiq' } }, ''),
		{ sender: 'Stackiq', moment: '' },
	)
	assert.equal(listHead({}, ''), null)
	assert.equal(listHead(null, undefined), null)
})

// Scenario: without-the-option-the-subject-comes-first
test('any other itemHead draws no head line', () => {
	// The page asks listHead only for itemHead "sender"; anything else draws none.
	const page = read('../src/site/pages/inbox/InboxPage.vue')
	assert.match(
		page,
		/this\.splitConfig\?\.itemHead === 'sender'\s*\?\s*listHead\(/,
	)
})

test('the page draws the head above the subject and the grey line keeps the record', () => {
	const page = read('../src/site/pages/inbox/InboxPage.vue')
	assert.match(
		page,
		/class="pq-inbox-split__item-head"[\s\S]{0,400}class="pq-inbox-split__item-title"/,
	)
	assert.match(
		page,
		/if \(this\.headOf\(message\) !== null\) \{\s*return typeof message\.about === 'string' \? message\.about : ''/,
	)
	const css = read('../css/site-theme.css')
	assert.match(
		css,
		/\.pq-inbox-split__item-head \{\s*display: flex;\s*justify-content: space-between;/,
	)
})

test('mijn-conduction heads its rows and the schema names the look', () => {
	const site = JSON.parse(read('../lib/Settings/sites/mijn-conduction.json'))
	assert.equal(site.portal.inboxSplit.itemHead, 'sender')
	assert.match(
		read('../lib/Settings/portaliq_register.json'),
		/"itemHead": \{"type": "string", "enum": \["", "sender"\]/,
	)
})
