/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A new message from the inbox (openspec inbox-new-message, board
 * conduction/PtMessages "Nieuw bericht").
 */

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { endpointActionOf, missingField } from '../src/site/pages/inbox/compose.js'

const contributions = {
	contributions: [
		{ app: 'stackiq', actions: [{ id: 'sendMessage', type: 'create' }] },
		{
			app: 'pipelinq',
			actions: [
				{ id: 'replyToMessage', endpoint: '/x/reply' },
				{ id: 'sendMessage', endpoint: '/index.php/apps/pipelinq/api/portal/messages' },
			],
		},
	],
}

test('the endpoint action and the app that declares it', () => {
	const found = endpointActionOf(contributions, 'sendMessage')
	assert.equal(found.app, 'pipelinq')
	assert.equal(found.action.endpoint, '/index.php/apps/pipelinq/api/portal/messages')
})

test('no such endpoint action is null', () => {
	assert.equal(endpointActionOf(contributions, 'nothing'), null)
	assert.equal(endpointActionOf(null, 'sendMessage'), null)
})

test('a subject and a text are both needed', () => {
	assert.equal(missingField({ subject: ' ', text: 'Hallo' }), 'subject')
	assert.equal(missingField({ subject: 'Vraag', text: '' }), 'text')
	assert.equal(missingField({ subject: 'Vraag', text: 'Hallo' }), '')
})
