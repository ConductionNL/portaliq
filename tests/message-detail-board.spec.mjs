#!/usr/bin/env node
// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// One message as board MessageDetail draws it: the trail ends "Berichten >
// Bericht", "Over dit bericht" writes when it came in as "7 oktober 2026 om
// 09:12", and the reply form stands open on the page.
//
// @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/tasks.md#T11
//
// Usage:
//   node --test tests/message-detail-board.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { accountCrumbs } from '../src/site/lib/accountArea.js'
import { aboutRows, receivedLine } from '../src/site/pages/inbox/message.js'
import { withStrings } from '../src/site/pages/inbox/translate.js'
import { renderSfc } from './support/render-sfc.mjs'

const REPLY = {
	action: {
		id: 'replyToMessage',
		label: 'Antwoorden',
		register: 'dossiq',
		schema: 'portaalBericht',
		fields: ['content', 'caseId'],
		fieldConfigs: { content: { label: 'Uw reactie' } },
	},
	carried: ['caseId'],
}
const MESSAGE = {
	id: 'm1',
	subject: 'Het besluit op uw Woo-verzoek is gepubliceerd',
	receivedAt: '2026-10-07T09:12:00',
	_source: { appId: 'dossiq', collection: 'berichten', reply: REPLY },
}

test('the trail of one message ends "Berichten > Bericht"', () => {
	const t = (key) => ({ Home: 'Home', 'My area': 'Mijn Zuiddrecht', Message: 'Bericht' })[key] || key
	const entry = { key: '__inbox__', label: 'Berichten', special: 'inbox' }
	const crumbs = (route) => accountCrumbs(entry, t, (to) => to, { route }).map((crumb) => crumb.label)

	assert.deepEqual(crumbs('/mijn/inbox/berichten/m1'), ['Home', 'Mijn Zuiddrecht', 'Berichten', 'Bericht'])
	assert.equal(accountCrumbs(entry, t, (to) => to, { route: '/mijn/inbox/berichten/m1' }).at(-1).route, '/mijn/inbox/berichten/m1')
	assert.deepEqual(crumbs('/mijn/inbox'), ['Home', 'Mijn Zuiddrecht', 'Berichten'], 'the inbox itself ends on Berichten')
	assert.deepEqual(crumbs('/mijn/inbox/berichten'), ['Home', 'Mijn Zuiddrecht', 'Berichten'], 'a source without a message')
	const shell = JSON.parse(readFileSync('src/shared/i18n/nl.json', 'utf8'))
	assert.equal(shell.Message, 'Bericht')
})

test('"Over dit bericht" writes when it came in as the header does', () => {
	const tr = withStrings(null, 'nl')
	assert.equal(receivedLine('2026-10-07T09:12:00', tr, 'nl'), '7 oktober 2026 om 09:12')
	assert.equal(receivedLine('not a date', tr, 'nl'), '')
	const received = aboutRows(MESSAGE, tr, 'nl').find((row) => row.key === 'received')
	assert.equal(received.value, '7 oktober 2026 om 09:12')
	assert.equal(receivedLine('2026-10-07T09:12:00', withStrings(null, 'en'), 'en'), '7 October 2026 at 09:12')
})

test('on the message page the reply form stands open with who it reaches', async () => {
	const api = { replyToMessage: async () => ({ ok: true }), uploadFieldFile: async () => ({ ok: true }) }
	const html = await renderSfc('src/site/components/inbox/InboxReply.vue', {
		message: MESSAGE,
		reply: REPLY,
		api,
		locale: 'nl',
		inline: true,
		caseNumber: '2026-0082',
		idBase: 'pq-message-reply',
	})
	assert.match(html, /^<section id="pq-message-reply"/)
	assert.match(html, /<h2 id="pq-message-reply-heading"[^>]*>\s*Reageren op dit bericht\s*<\/h2>/)
	assert.match(html, /Uw reactie komt bij de behandelaar van zaak 2026-0082\./)
	assert.match(html, /Uw reactie/)
	assert.match(html, /data-testid="inbox-reply-send"[^>]*>\s*Reactie versturen/)
	assert.doesNotMatch(html, /inbox-reply-open|inbox-reply-cancel/, 'no button to open it and nothing to cancel')

	const page = readFileSync('src/site/pages/inbox/MessagePage.vue', 'utf8')
	assert.match(page, /<InboxReply[\s\S]*?:caseNumber="caseNumber"[\s\S]*?inline/)
	assert.match(page, /data-testid="message-reply-jump"/)
})
