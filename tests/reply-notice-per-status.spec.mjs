// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A messages block may show a notice for the open record's status (board
// commonground/PtTicket: "Wacht op jou. Geef akkoord of stel een vraag, dan
// gaan we verder." above the reply field of a ticket that waits for the client).
//
// @spec openspec/changes/reply-notice-per-status/specs/portal-contribution-contract/spec.md#requirement-a-messages-block-may-show-a-notice-for-the-open-records-status

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { noticesIn } from '../src/site/lib/blockLayout.js'

const notices = {
	awaiting_customer: {
		text: 'Wacht op jou. Geef akkoord of stel een vraag, dan gaan we verder.',
		texts: { en: 'Waiting for you. Approve or ask a question, and we carry on.' },
	},
	in_progress: { text: '  ' },
}

test('a notice resolves to the page language, per status', () => {
	assert.deepEqual(noticesIn(notices, 'nl'), {
		awaiting_customer: 'Wacht op jou. Geef akkoord of stel een vraag, dan gaan we verder.',
	})
	assert.deepEqual(noticesIn(notices, 'en'), {
		awaiting_customer: 'Waiting for you. Approve or ask a question, and we carry on.',
	})
})

test('a status without text, or no notices at all, gives no notice', () => {
	assert.equal(noticesIn(notices, 'nl').in_progress, undefined)
	assert.deepEqual(noticesIn(undefined, 'nl'), {})
	assert.deepEqual(noticesIn(['x'], 'nl'), {})
	assert.deepEqual(noticesIn({ a: 'not an object' }, 'nl'), {})
})
