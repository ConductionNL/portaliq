/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A new message from the inbox (openspec inbox-new-message, board
 * conduction/PtMessages "Nieuw bericht").
 */

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	endpointActionOf,
	fieldInvalid,
	missingField,
} from '../src/site/pages/inbox/compose.js'
import { withStrings } from '../src/site/pages/inbox/translate.js'
import { instance, inState, t } from './support/page-instance.mjs'
import { loadSfc, renderComponent } from './support/render-sfc.mjs'

const InboxPage = await loadSfc('src/site/pages/inbox/InboxPage.vue')

const contributions = {
	contributions: [
		{ app: 'stackiq', actions: [{ id: 'sendMessage', type: 'create' }] },
		{
			app: 'pipelinq',
			actions: [
				{ id: 'replyToMessage', endpoint: '/x/reply' },
				{
					id: 'sendMessage',
					endpoint: '/index.php/apps/pipelinq/api/portal/messages',
				},
			],
		},
	],
}

test('the endpoint action and the app that declares it', () => {
	const found = endpointActionOf(contributions, 'sendMessage')
	assert.equal(found.app, 'pipelinq')
	assert.equal(
		found.action.endpoint,
		'/index.php/apps/pipelinq/api/portal/messages',
	)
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

test('only an empty field is invalid, and only after a failed send', () => {
	assert.equal(
		fieldInvalid({ error: '', subject: '', text: '' }, 'subject'),
		false,
	)
	assert.equal(
		fieldInvalid({ error: 'x', subject: ' ', text: 'Hallo' }, 'subject'),
		true,
	)
	assert.equal(
		fieldInvalid({ error: 'x', subject: ' ', text: 'Hallo' }, 'text'),
		false,
	)
	assert.equal(fieldInvalid(null, 'text'), false)
})

const FOUND = {
	app: 'pipelinq',
	action: { id: 'sendMessage', endpoint: '/x/messages', label: 'Nieuw bericht' },
}

/**
 * The opening tag of the element with this data-testid.
 *
 * @param {string} html The rendered page.
 * @param {string} testid The data-testid.
 * @return {string} The tag.
 */
function tagOf(html, testid) {
	const tag = html.match(new RegExp(`<[^>]*data-testid="${testid}"[^>]*>`))
	assert.ok(tag, `${testid} is rendered`)
	return tag[0]
}

/**
 * The page rendered with this open new message.
 *
 * @param {object} compose The open new message.
 * @return {Promise<string>} The html.
 */
function renderCompose(compose) {
	return renderComponent(
		inState(InboxPage, { loading: false, messages: [], compose }),
		{ api: {}, t: withStrings(null, 'nl'), locale: 'nl' },
	)
}

test('after a failed send the empty field is invalid and described by the error line', async () => {
	const html = await renderCompose({
		...FOUND,
		subject: '',
		text: 'Hallo',
		sending: false,
		error: 'Vul een onderwerp in.',
	})
	const subject = tagOf(html, 'inbox-compose-subject')
	assert.match(subject, /aria-invalid="true"/)
	assert.match(subject, /aria-describedby="pq-inbox-compose-error"/)
	assert.doesNotMatch(tagOf(html, 'inbox-compose-text'), /aria-invalid/)
	assert.match(tagOf(html, 'inbox-compose-error'), /id="pq-inbox-compose-error"/)
})

test('before a send no field is invalid and nothing points at an error line', async () => {
	const html = await renderCompose({
		...FOUND,
		subject: '',
		text: '',
		sending: false,
		error: '',
	})
	for (const field of ['inbox-compose-subject', 'inbox-compose-text']) {
		assert.doesNotMatch(tagOf(html, field), /aria-invalid|aria-describedby/)
	}
	assert.doesNotMatch(html, /data-testid="inbox-compose-error"/)
})

test('opening the new message moves focus to the subject field', () => {
	const focused = []
	const previous = globalThis.document
	globalThis.document = {
		getElementById: (id) => ({ focus: () => focused.push(id) }),
	}
	try {
		const page = instance(InboxPage, {
			api: {},
			t,
			locale: 'en',
			contributions: {
				contributions: [{ app: 'pipelinq', actions: [FOUND.action] }],
			},
		})
		page.$nextTick = (callback) => callback()
		page.openFromAction('sendMessage')
		assert.equal(page.compose.app, 'pipelinq')
		assert.deepEqual(focused, ['pq-inbox-compose-subject'])
	} finally {
		globalThis.document = previous
	}
})

test('opening a single message closes the new message', () => {
	const page = instance(InboxPage, { api: {}, t, locale: 'en' })
	page.compose = {
		...FOUND,
		subject: 'Vraag',
		text: '',
		sending: false,
		error: '',
	}
	page.loading = false
	InboxPage.watch.opened.call(page, { source: 'pipelinq', id: 'm1' })
	assert.equal(page.compose, null)
})
