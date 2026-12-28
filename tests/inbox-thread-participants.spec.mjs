/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The participant chips under the open conversation's title in the split
 * inbox (openspec inbox-thread-participants, board conduction/PtMessages).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { threadParticipantsOf } from '../src/site/pages/inbox/inbox.js'
import strings from '../src/site/pages/inbox/strings.js'

const read = (path) => readFileSync(new URL(path, import.meta.url), 'utf8')

const source = { appId: 'pipelinq', collection: 'messages', label: 'Pipelinq' }
const noor = { id: 'm1', senderRole: 'Noor de Vries, consultant', _source: source }
const fatima = { id: 'm2', senderRole: 'Fatima el Idrissi', _source: source }
const noorAgain = {
	id: 'm3',
	senderRole: 'Noor de Vries, Conduction',
	_source: source,
}
const bram = { id: 'm4', senderRole: ' Bram Kok , beheerder', _source: source }

// Scenario: each-writer-once-first-writer-first
test('every person who wrote in the thread is named once, first writer first', () => {
	assert.deepEqual(threadParticipantsOf([noor, fatima, noorAgain, bram]), [
		'Noor de Vries',
		'Fatima el Idrissi',
		'Bram Kok',
	])
	// A post without a sender is named after its app, as its head is.
	assert.deepEqual(threadParticipantsOf([{ id: 'x', _source: source }, noor]), [
		'Pipelinq',
		'Noor de Vries',
	])
	// A post with no name at all adds nothing.
	assert.deepEqual(threadParticipantsOf([{ id: 'y' }, fatima]), [
		'Fatima el Idrissi',
	])
	assert.deepEqual(threadParticipantsOf([]), [])
	assert.deepEqual(threadParticipantsOf(null), [])
})

// Scenario: chips-only-when-the-portal-asks
test('the page draws the chips only when the portal sets threadParticipants', () => {
	const page = read('../src/site/pages/inbox/InboxPage.vue')
	assert.match(page, /this\.splitConfig\?\.threadParticipants !== true/)
	assert.match(page, /v-if="threadParticipants\.length > 0"/)
	assert.match(page, /:aria-label="tr\('Participants'\)"/)
	assert.equal(strings.nl.Participants, 'Deelnemers')
	assert.equal(strings.en.Participants, 'Participants')
	const site = JSON.parse(read('../lib/Settings/sites/mijn-conduction.json'))
	assert.equal(JSON.stringify(site).includes('"threadParticipants":true'), true)
	const register = JSON.parse(read('../lib/Settings/portaliq_register.json'))
	assert.equal(
		JSON.stringify(register).includes('"threadParticipants":{"type":"boolean"'),
		true,
	)
})
