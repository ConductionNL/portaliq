#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// case-messages.spec.mjs: a resident asks a question from their case page and
// finds the answer there (capability-rows-said-and-planned T07, dossiq
// REQ-PORTAL-007, row cmp-act-ask-question-case).
//
// Usage:
//   node --test tests/case-messages.spec.mjs
//
// Dossiq declares `messages: {label: 'Berichten', provider: 'caseMessages'}`
// on "Mijn zaken" and the create action `askAboutCase` with `recordField:
// 'caseId'`. These pin the portal half: the API asks the scoped messages
// route of the open case, a messages block resolves with its ask action, the
// ask button is a cta that carries the open case, and the messages render
// newest first with who wrote them, none dropped.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { createPortalApi } from '../src/shared/portalApi.js'
import {
	askBlockForRow,
	askBlockOf,
	askFormFor,
	conversationMoment,
	filesOf,
	helpForRecord,
	initialsOf,
	messagesInOrder,
	newestMessagesFirst,
	organisationOf,
	senderOf,
	withRecordHelp,
	writerOf,
} from '../src/site/components/mijn/caseMessages.js'
import { mijnTranslator } from '../src/site/components/mijn/translator.js'
import { actionFormIn } from '../src/site/lib/actionForm.js'
import { resolveBlocks } from '../src/site/pages/collections/pageBlocks.js'
import { instance } from './support/page-instance.mjs'
import { loadSfc, renderSfc } from './support/render-sfc.mjs'

// The caller hands the adapter the store that keeps the bearer (the site keeps
// it per tab); the adapter has no default store since the legacy localStorage
// bearer was removed. This one reads the window stub each test sets up.
const bearerStore = {
	getToken: () => globalThis.window.localStorage.getItem('portaliq_token'),
	setToken: (token) =>
		token
			? globalThis.window.localStorage.setItem('portaliq_token', token)
			: globalThis.window.localStorage.removeItem('portaliq_token'),
}

const MESSAGES = [
	{
		id: 'q1',
		subject: 'Vraag over uw zaak',
		body: 'Wanneer hoor ik iets?',
		receivedAt: '2026-11-01T09:00:00+00:00',
		fromResident: true,
		senderName: 'J. Jansen',
		read: true,
	},
	{
		id: 'a1',
		subject: 'Antwoord',
		body: 'U hoort volgende week van ons.',
		receivedAt: '2026-11-03T10:00:00+00:00',
		fromResident: false,
		senderName: 'Gemeente Zuiddrecht',
		read: false,
	},
]

const ZAKEN = {
	id: 'mijnZaken',
	register: 'dossiq',
	schema: 'case',
	messages: { label: 'Berichten', provider: 'caseMessages' },
}

const ASK = {
	id: 'askAboutCase',
	type: 'create',
	recordField: 'caseId',
	label: 'Stel een vraag over deze zaak',
}

const nl = mijnTranslator(null, 'nl')

test('the API asks the scoped messages route of the open case', async () => {
	const calls = []
	globalThis.window = {
		localStorage: { getItem: () => 'token-1', setItem() {}, removeItem() {} },
	}
	globalThis.fetch = async (url, init) => {
		calls.push({ url, init })
		return {
			ok: true,
			json: async () => ({ label: 'Berichten', messages: MESSAGES }),
		}
	}
	const api = createPortalApi(
		{ apiBase: '/apps/portaliq/portal/api' },
		bearerStore,
	)

	const answer = await api.fetchCaseMessages(ZAKEN, 'case 1')

	assert.equal(calls.length, 1)
	assert.equal(
		calls[0].url,
		'/apps/portaliq/portal/api/collections/dossiq/case/case%201/messages?collection=mijnZaken',
	)
	assert.equal(calls[0].init.headers.Authorization, 'Bearer token-1')
	assert.deepEqual(answer.messages, MESSAGES)
})

test('a refused or failed messages read is null, not a case without messages', async () => {
	globalThis.fetch = async () => ({
		ok: false,
		status: 404,
		json: async () => ({ error: 'not_found' }),
	})
	const api = createPortalApi(
		{ apiBase: '/apps/portaliq/portal/api' },
		bearerStore,
	)

	assert.equal(await api.fetchCaseMessages(ZAKEN, 'x'), null)
})

test('a messages block resolves on its collection with the ask action it names', () => {
	const contribution = { collections: [ZAKEN], actions: [ASK] }
	const page = {
		blocks: [
			{ type: 'messages', collection: 'mijnZaken', askAction: 'askAboutCase' },
			{ type: 'messages', collection: 'mijnZaken', askAction: 'elsewhere' },
			{ type: 'messages', collection: 'unknown' },
		],
	}

	const items = resolveBlocks(page, contribution)

	assert.deepEqual(
		items.map((item) => [item.kind, item.collection?.id, item.action?.id]),
		[
			['messages', 'mijnZaken', 'askAboutCase'],
			['messages', 'mijnZaken', undefined],
			['none', undefined, undefined],
		],
	)
})

test('the ask button is a cta that carries the open case, worded per language', () => {
	assert.deepEqual(askBlockOf({ askAction: 'askAboutCase' }, nl), {
		type: 'cta',
		action: 'askAboutCase',
		withRecord: true,
		label: 'Stel een vraag over deze zaak',
	})
	assert.equal(
		askBlockOf({ askAction: 'askAboutCase' }, mijnTranslator(null, 'en')).label,
		'Ask a question about this case',
	)
	assert.equal(
		askBlockOf({ askAction: 'askAboutCase', askLabel: 'Vraag stellen' }, nl)
			.label,
		'Vraag stellen',
	)
	assert.equal(askBlockOf({ type: 'messages' }, nl), null)
	assert.equal(askBlockOf(null, nl), null)
})

test('the ask cta carries the messages block reply form words', () => {
	const form = {
		steps: [],
		fields: { description: { placeholder: 'Schrijf je antwoord.' } },
	}
	assert.deepEqual(
		askBlockOf({ askAction: 'replyToRequest', askForm: form }, nl).form,
		form,
	)
	assert.equal('form' in askBlockOf({ askAction: 'replyToRequest' }, nl), false)
})

test('a reply help line names a field of the open record, or falls back', () => {
	const help =
		'Je antwoord gaat naar {handlerName}. Iedereen met de rol Beheerder leest mee.'
	const fallback =
		'Je antwoord gaat naar je behandelaar. Iedereen met de rol Beheerder leest mee.'
	assert.equal(
		helpForRecord({ help, fallbackHelp: fallback }, { handlerName: ' Joris ' }),
		'Je antwoord gaat naar Joris. Iedereen met de rol Beheerder leest mee.',
	)
	assert.equal(
		helpForRecord({ help, fallbackHelp: fallback }, { handlerName: '' }),
		fallback,
	)
	assert.equal(
		helpForRecord({ help, fallbackHelp: fallback }, { handlerName: ['Joris'] }),
		fallback,
	)
	assert.equal(helpForRecord({ help, fallbackHelp: fallback }, null), fallback)
	assert.equal(
		helpForRecord({ help }, {}),
		'',
		'no fallback: no line, never the token',
	)
	assert.equal(
		helpForRecord({ help: 'Nummer {reference}' }, { reference: 418 }),
		'Nummer 418',
	)
	assert.equal(
		helpForRecord({ help: 'Geen veld', fallbackHelp: 'x' }, null),
		'Geen veld',
	)
	assert.equal(
		helpForRecord({ help: '{ niet een veld }', fallbackHelp: 'x' }, null),
		'{ niet een veld }',
	)
})

test('the ask cta fills the reply form help from the picked row', () => {
	const form = actionFormIn(
		{
			fields: {
				description: {
					placeholder: 'Schrijf je antwoord.',
					help: 'Je antwoord gaat naar {handlerName}.',
					helps: { en: 'Your reply goes to {handlerName}.' },
					fallbackHelp: 'Je antwoord gaat naar je behandelaar.',
					fallbackHelps: { en: 'Your reply goes to your handler.' },
				},
			},
		},
		'en',
	)
	assert.equal(
		form.fields.description.fallbackHelp,
		'Your reply goes to your handler.',
	)
	const block = { askAction: 'replyToRequest', askForm: form }
	assert.deepEqual(
		withRecordHelp(askBlockForRow(block, nl, 'T-1'), { handlerName: 'Joris' })
			.form.fields.description,
		{ placeholder: 'Schrijf je antwoord.', help: 'Your reply goes to Joris.' },
	)
	assert.equal(
		withRecordHelp(askBlockOf(block, nl), { handlerName: null }).form.fields
			.description.help,
		'Your reply goes to your handler.',
	)
	const bare = askFormFor(
		{ fields: { description: { help: 'Naar {handlerName}.' } } },
		{},
	)
	assert.deepEqual(
		bare.fields.description,
		{},
		'no record word and no fallback: no help',
	)
	assert.equal(askFormFor(null, {}), null)
	assert.equal(
		block.askForm.fields.description.help,
		'Your reply goes to {handlerName}.',
		'the block is not changed',
	)
})

test('on a list page the ask button follows the picked row, and waits for one', () => {
	const block = { askAction: 'replyToRequest', askLabel: 'Reageren' }
	assert.deepEqual(askBlockForRow(block, nl, 'T-2026-0871'), {
		type: 'cta',
		action: 'replyToRequest',
		withRecord: true,
		label: 'Reageren',
		record: 'T-2026-0871',
	})
	assert.equal(askBlockForRow(block, nl, 42).record, '42')
	assert.equal(askBlockForRow(block, nl, ''), null, 'no row picked, no ask')
	assert.equal(askBlockForRow(block, nl, null), null)
	assert.equal(askBlockForRow(block, nl, undefined), null)
	assert.equal(askBlockForRow({ type: 'messages' }, nl, 'x'), null)
})

test('messages run newest first, undated ones last, none dropped or changed', () => {
	const given = [{ id: 'undated', body: 'x' }, ...MESSAGES]
	const copy = structuredClone(given)

	assert.deepEqual(
		newestMessagesFirst(given).map((m) => m.id),
		['a1', 'q1', 'undated'],
	)
	assert.deepEqual(given, copy, 'the list handed in is not reordered')
	assert.deepEqual(newestMessagesFirst(null), [])
	assert.deepEqual(newestMessagesFirst(['text', null, MESSAGES[0]]), [MESSAGES[0]])
})

test('at one moment a system line follows the message it came with (board conduction/PtTicket)', () => {
	const given = [
		{
			id: 'opening',
			body: 'Het werkt niet.',
			receivedAt: '2026-12-09T11:20:00Z',
		},
		{
			id: 'wait',
			body: 'Wacht op jou.',
			receivedAt: '2026-12-22T16:12:00Z',
			system: true,
		},
		{ id: 'question', body: 'Klopt het?', receivedAt: '2026-12-22T16:12:00Z' },
	]
	assert.deepEqual(
		messagesInOrder(given, true).map((m) => m.id),
		['opening', 'question', 'wait'],
	)
	assert.deepEqual(
		newestMessagesFirst(given).map((m) => m.id),
		['wait', 'question', 'opening'],
	)
})

test('a block that reads oldest first turns the dated messages round, undated ones still last', () => {
	const given = [{ id: 'undated', body: 'x' }, ...MESSAGES]
	assert.deepEqual(
		messagesInOrder(given, true).map((m) => m.id),
		['q1', 'a1', 'undated'],
	)
	assert.deepEqual(
		messagesInOrder(given, false).map((m) => m.id),
		['a1', 'q1', 'undated'],
	)
	assert.deepEqual(
		messagesInOrder(given, 'yes').map((m) => m.id),
		['a1', 'q1', 'undated'],
		'only a boolean true turns it round',
	)
	assert.deepEqual(messagesInOrder(null, true), [])
})

test('each message says who wrote it', () => {
	assert.equal(writerOf(MESSAGES[0], nl), 'U schreef')
	assert.equal(writerOf(MESSAGES[1], nl), 'Gemeente Zuiddrecht schreef')
	assert.equal(writerOf({ fromResident: false }, nl), 'De organisatie schreef')
})

test('a conversation names the sender with initials and a short moment (board conduction/PtTicket)', () => {
	assert.equal(initialsOf('Fatima el Idrissi'), 'FI')
	assert.equal(initialsOf('Jules Bakker'), 'JB')
	assert.equal(initialsOf('noor'), 'N')
	assert.equal(initialsOf(''), '')
	assert.equal(
		senderOf(MESSAGES[0], nl),
		'J. Jansen',
		'the own message names the resident when the app gives a name',
	)
	assert.equal(senderOf({ fromResident: true }, nl), 'U')
	assert.equal(senderOf({ fromResident: false }, nl), 'De organisatie')
	const now = new Date(2026, 11, 21, 10, 0)
	assert.equal(
		conversationMoment(new Date(2026, 11, 9, 11, 20).toISOString(), {
			locale: 'nl',
			now,
		}),
		'9 dec, 11:20',
	)
	assert.equal(
		conversationMoment(new Date(2026, 11, 20, 16, 12).toISOString(), {
			locale: 'nl',
			now,
		}),
		'Gisteren, 16:12',
	)
	assert.equal(
		conversationMoment(new Date(2025, 11, 9, 11, 20).toISOString(), {
			locale: 'nl',
			now,
		}),
		'9 dec 2025, 11:20',
	)
	assert.equal(conversationMoment('', { now }), '')
	assert.equal(conversationMoment('not a date', { now }), '')
})

test('a messages block with display conversation draws a card per message with mark, name and organisation', async () => {
	const html = await renderSfc('src/site/components/mijn/MessagesBlock.vue', {
		block: {
			type: 'messages',
			collection: 'mijnZaken',
			display: 'conversation',
			oldestFirst: true,
		},
		collection: ZAKEN,
		record: { id: 'case-1' },
		locale: 'nl',
		initialAnswer: {
			label: 'Berichten',
			messages: [
				{
					id: 'o',
					body: 'Het blijft hangen.',
					receivedAt: '2026-12-09T10:20:00+00:00',
					fromResident: true,
					senderName: 'Fatima el Idrissi',
					senderOrganisation: 'Gemeente Zuiddrecht',
					read: true,
				},
				{
					id: 'a',
					body: 'Ik zie het ook.',
					receivedAt: '2026-12-09T11:05:00+00:00',
					fromResident: false,
					senderName: 'Jules Bakker',
					senderOrganisation: 'Conduction support',
					read: true,
				},
			],
		},
	})

	assert.equal((html.match(/class="pq-messages-block__turn/g) || []).length, 2)
	assert.match(html, /pq-messages-block__turn--own/)
	assert.match(html, />\s*FI\s*</)
	assert.match(html, />\s*JB\s*</)
	assert.match(html, /Gemeente Zuiddrecht/)
	assert.match(html, /Conduction support/)
	assert.ok(
		html.indexOf('Het blijft hangen.') < html.indexOf('Ik zie het ook.'),
		'oldest first',
	)
	assert.doesNotMatch(html, /schreef/, 'no "U schreef" lines in a conversation')
})

test("a conversation draws the app's system lines between the messages, without a card or a sender (board conduction/PtTicket)", async () => {
	const html = await renderSfc('src/site/components/mijn/MessagesBlock.vue', {
		block: {
			type: 'messages',
			collection: 'mijnZaken',
			display: 'conversation',
			oldestFirst: true,
		},
		collection: ZAKEN,
		record: { id: 'case-1' },
		locale: 'nl',
		initialAnswer: {
			label: 'Berichten',
			messages: [
				{
					id: 'o',
					body: 'Het blijft hangen.',
					receivedAt: '2026-12-09T10:20:00+00:00',
					fromResident: true,
					senderName: 'Fatima el Idrissi',
					read: true,
				},
				{
					id: 's',
					body: 'Toegewezen aan Jules Bakker, prioriteit P2',
					receivedAt: '2026-12-09T10:34:00+00:00',
					fromResident: false,
					read: true,
					system: true,
					tone: '',
				},
				{
					id: 'w',
					body: 'Wacht op jou. De afspraakklok staat stil.',
					receivedAt: '2026-12-09T15:12:00+00:00',
					fromResident: false,
					read: true,
					system: true,
					tone: 'attention',
				},
			],
		},
	})

	assert.equal(
		(html.match(/class="pq-messages-block__turn/g) || []).length,
		1,
		'only the message is a card',
	)
	assert.equal((html.match(/data-testid="case-message-system"/g) || []).length, 2)
	assert.match(html, /pq-messages-block__system--attention/)
	assert.ok(
		html.indexOf('Het blijft hangen.')
			< html.indexOf('Toegewezen aan Jules Bakker'),
		'oldest first',
	)
	assert.ok(
		html.indexOf('Toegewezen aan Jules Bakker') < html.indexOf('Wacht op jou.'),
		'oldest first',
	)
	assert.doesNotMatch(html, /De organisatie/, 'a system line names no sender')
})

test('the block renders the messages under the heading, newest first, the answer marked unread', async () => {
	const html = await renderSfc('src/site/components/mijn/MessagesBlock.vue', {
		block: { type: 'messages', collection: 'mijnZaken' },
		collection: ZAKEN,
		record: { id: 'case-1' },
		locale: 'nl',
		initialAnswer: { label: 'Berichten', messages: MESSAGES },
	})

	assert.match(
		html,
		/<h2 id="pq-messages-mijnZaken" class="utrecht-heading-3">Berichten<\/h2>/,
	)
	const answerAt = html.indexOf('U hoort volgende week van ons.')
	const questionAt = html.indexOf('Wanneer hoor ik iets?')
	assert.ok(answerAt > -1 && questionAt > -1, 'both messages are shown')
	assert.ok(answerAt < questionAt, 'newest first')
	assert.equal((html.match(/data-testid="case-message-unread"/g) || []).length, 1)
	assert.match(html, /datetime="2026-11-03T10:00:00\+00:00"/)
})

test('a case without messages says so; a failed read says it failed', async () => {
	const empty = await renderSfc('src/site/components/mijn/MessagesBlock.vue', {
		block: { type: 'messages', collection: 'mijnZaken' },
		collection: ZAKEN,
		record: { id: 'case-1' },
		locale: 'nl',
		initialAnswer: { label: 'Berichten', messages: [] },
	})
	assert.match(empty, /Er zijn nog geen berichten over deze zaak\./)

	const MessagesBlock = await loadSfc('src/site/components/mijn/MessagesBlock.vue')
	const block = instance(MessagesBlock, {
		block: { type: 'messages', collection: 'mijnZaken' },
		collection: ZAKEN,
		record: { id: 'case-1' },
		api: { fetchCaseMessages: async () => null },
	})
	await block.load()
	assert.equal(block.failed, true)
	assert.equal(block.answer, null)
})

test('a messages block that keeps its ask open asks with an open cta', () => {
	const nl = mijnTranslator(null, 'nl')
	const block = {
		askAction: 'replyToRequest',
		askLabel: 'Je antwoord',
		askOpen: true,
	}
	assert.equal(askBlockOf(block, nl).open, true)
	assert.equal(askBlockForRow(block, nl, 'r1').open, true)
	assert.equal(askBlockForRow(block, nl, 'r1').record, 'r1')
	assert.equal('open' in askBlockOf({ askAction: 'replyToRequest' }, nl), false)
})

test('the page puts an open reply form under the messages, a closed ask above them', () => {
	const page = readFileSync(
		new URL(
			'../src/site/pages/collections/ContributionPage.vue',
			import.meta.url,
		),
		'utf8',
	)
	const list = page.indexOf('<MessagesBlock')
	const above = page.indexOf('item.action && !askBelow(item) && askBlock(item)')
	const below = page.indexOf('item.action && askBelow(item) && askBlock(item)')
	assert.ok(above > 0 && above < list, 'the closed ask stands above the messages')
	assert.ok(below > list, 'the open reply form stands under the messages')
	const action = readFileSync(
		new URL('../src/site/components/c/ActionBlock.vue', import.meta.url),
		'utf8',
	)
	assert.match(action, /v-if="!block\.headOpens && !alwaysOpen"/)
	assert.match(action, /v-if="open \|\| alwaysOpen"/)
	// The open reply form is named by its field: no heading, no cancel.
	assert.match(action, /<h2\s+v-if="!alwaysOpen"\s+ref="formHeading"/)
	assert.match(action, /:cancellable="!alwaysOpen"/)
})

test('a message names the files it came with as chips under its text (board conduction/PtTicket)', async () => {
	assert.deepEqual(
		filesOf({ files: ['schermafbeelding.png', ' ', 7, null, ' log.zip '] }),
		['schermafbeelding.png', 'log.zip'],
	)
	assert.deepEqual(filesOf({ files: 'los.txt' }), [])
	assert.deepEqual(filesOf(null), [])

	for (const display of ['conversation', undefined]) {
		const html = await renderSfc('src/site/components/mijn/MessagesBlock.vue', {
			block: { type: 'messages', collection: 'mijnZaken', display },
			collection: ZAKEN,
			record: { id: 'case-1' },
			locale: 'nl',
			initialAnswer: {
				label: 'Berichten',
				messages: [
					{
						id: 'o',
						body: 'Het blijft hangen.',
						receivedAt: '2026-12-09T10:20:00+00:00',
						fromResident: true,
						senderName: 'Fatima el Idrissi',
						read: true,
						files: ['schermafbeelding-indexeren.png'],
					},
					{
						id: 'a',
						body: 'Ik zie het ook.',
						receivedAt: '2026-12-09T11:05:00+00:00',
						fromResident: false,
						senderName: 'Jules Bakker',
						read: true,
					},
				],
			},
		})

		assert.equal((html.match(/data-testid="case-message-files"/g) || []).length, 1, `one file list (${display})`)
		assert.match(html, /aria-label="Bijlagen"/)
		assert.match(html, /class="pq-messages-block__file"[^>]*>[\s\S]*schermafbeelding-indexeren\.png/)
		assert.ok(
			html.indexOf('Het blijft hangen.') < html.indexOf('schermafbeelding-indexeren.png'),
			'the chip stands under the text',
		)
	}
})

test('a staff post without an organisation of its own reads the block\'s staff words', () => {
	const block = { staffOrganisation: 'Conduction support' }
	assert.equal(organisationOf({ fromResident: false, senderName: 'Jules' }, block), 'Conduction support')
	assert.equal(organisationOf({ fromResident: false, senderOrganisation: 'Gemeente Zuiddrecht' }, block), 'Gemeente Zuiddrecht')
	assert.equal(organisationOf({ fromResident: true, senderName: 'Fatima' }, block), '')
	assert.equal(organisationOf({ fromResident: false }, null), '')
})
