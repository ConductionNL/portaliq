/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The inbox as a list beside the open message (openspec inbox-split, board
 * kvk/PtMessages): the tabs and their counts, which message opens, the counts
 * in the line under the heading, the text as paragraphs.
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	aboutOf,
	detailRowsOf,
	formatListMoment,
	markedRead,
	markedUnread,
	messagesOnTab,
	openBeside,
	paragraphsOf,
	splitTabs,
	unreadRecords,
	withCounts,
} from '../src/site/pages/inbox/inbox.js'

const messages = [
	{ id: 'a', subject: 'Je uittreksel staat klaar', read: true, _files: [{ id: 'f1', name: 'uittreksel.pdf' }] },
	{ id: 'b', subject: 'Bevestiging van je inschrijving', read: false, _files: [{ id: 'f2', name: 'brief.pdf' }] },
	{ id: 'c', subject: 'We hebben nog een document nodig', read: false },
	{ id: 'd', subject: 'Welkom bij Mijn KVK', read: true },
]

test('the tabs count all, new and with an attachment', () => {
	assert.deepEqual(
		splitTabs(messages).map((tab) => [tab.key, tab.count]),
		[['all', 4], ['unread', 2], ['files', 2]],
	)
	assert.deepEqual(messagesOnTab(messages, 'files').map((m) => m.id), ['a', 'b'])
	assert.deepEqual(splitTabs([]).map((tab) => tab.count), [0, 0, 0])
})

test('the newest unread message opens until the resident chooses one', () => {
	assert.equal(openBeside(messages, null).id, 'b')
	assert.equal(openBeside(messages, 'd').id, 'd')
	// A choice that is not on the tab falls back.
	assert.equal(openBeside(messagesOnTab(messages, 'files'), 'd').id, 'b')
	assert.equal(openBeside(messages.filter((m) => m.read), null).id, 'a')
	assert.equal(openBeside([], null), null)
})

test('the line under the heading takes the counts', () => {
	assert.equal(
		withCounts('Je hebt {count} berichten, {unread} zijn nieuw.', { count: 6, unread: 2 }),
		'Je hebt 6 berichten, 2 zijn nieuw.',
	)
	assert.equal(withCounts('', { count: 1, unread: 0 }), '')
})

test('a blank line starts a paragraph', () => {
	assert.deepEqual(paragraphsOf('Beste Fenna,\n\nVandaag.\n \nSanne\nteam'), ['Beste Fenna,', 'Vandaag.', 'Sanne\nteam'])
	assert.deepEqual(paragraphsOf(''), [])
})

test('only a portal with inboxSplit draws the split, and its styles hang on that class', () => {
	const page = readFileSync(new URL('../src/site/pages/inbox/InboxPage.vue', import.meta.url), 'utf8')
	assert.match(page, /'pq-inbox-page--split': split/)
	assert.match(page, /v-if="messages\.length > 0 && !split" class="pq-inbox"/)
	const css = readFileSync(new URL('../css/site-theme.css', import.meta.url), 'utf8')
	const block = css.slice(css.indexOf('THE INBOX AS A LIST BESIDE THE OPEN MESSAGE'))
	assert.doesNotMatch(block, /#[0-9a-fA-F]{3,6}\b/, 'no hardcoded colour')
})

test('a listed message says today and yesterday with the time, earlier days in words (board kvk/PtMessages)', () => {
	const now = new Date(2026, 11, 3, 12, 0)
	const words = { today: 'vandaag {time} uur', yesterday: 'gisteren {time} uur' }
	assert.equal(formatListMoment(new Date(2026, 11, 3, 9, 14).toISOString(), 'nl', words, now), 'vandaag 09.14 uur')
	assert.equal(formatListMoment(new Date(2026, 11, 2, 16, 40).toISOString(), 'nl', words, now), 'gisteren 16.40 uur')
	assert.equal(formatListMoment(new Date(2026, 10, 26, 11, 5).toISOString(), 'nl', words, now), '26 november')
	assert.equal(formatListMoment(new Date(2025, 10, 26, 11, 5).toISOString(), 'nl', words, now), '26 november 2025')
	assert.equal(
		formatListMoment(new Date(2026, 11, 3, 9, 14).toISOString(), 'en', { today: 'today {time}', yesterday: 'yesterday {time}' }, now),
		'today 09:14',
	)
	assert.equal(formatListMoment('', 'nl', words, now), '')
})

test("the split inbox's tabs are a tablist that selects its panel", () => {
	const page = readFileSync(new URL('../src/site/pages/inbox/InboxPage.vue', import.meta.url), 'utf8')
	const split = page.slice(page.indexOf('class="pq-inbox-split__tabs"'), page.indexOf('v-if="splitListNote"'))
	assert.match(split, /role="tablist"/)
	assert.match(split, /role="tab"/)
	assert.match(split, /:aria-selected=/)
	assert.match(split, /role="tabpanel"/)
	assert.doesNotMatch(split, /aria-pressed/)
	const css = readFileSync(new URL('../css/site-theme.css', import.meta.url), 'utf8')
	assert.match(css, /\.pq-inbox-split__tab\[aria-selected='true'\]/)
})

test('a message read and then marked unread again is new on the tabs again (inbox-mark-unread)', () => {
	const read = markedRead(messages, 'b')
	assert.equal(splitTabs(read).find((tab) => tab.key === 'unread').count, 1)
	const unread = markedUnread(read, 'b')
	assert.equal(unread.find((m) => m.id === 'b').read, false)
	assert.equal(splitTabs(unread).find((tab) => tab.key === 'unread').count, 2)
	assert.deepEqual(markedUnread(null, 'b'), [])
})

test('the split inbox offers mark unread only when the portal opts in, and readOnOpen watches the open id', () => {
	const vue = readFileSync(new URL('../src/site/pages/inbox/InboxPage.vue', import.meta.url), 'utf8')
	assert.match(vue, /v-if="\s*splitConfig\.markUnread\s*===\s*true\s*&&\s*chosen\.read\s*===\s*true\s*"/)
	assert.match(vue, /readOnOpenId\(\) \{\s*return this\.splitConfig\?\.readOnOpen === true \? this\.openId : ''/)
	assert.match(vue, /readOnOpenId\(id\) \{\s*if \(id !== '' && this\.chosen\?\.read !== true\)/)
})

test('an attachment offers Open beside Download only when the portal opts in (inbox-open-file)', () => {
	const vue = readFileSync(new URL('../src/site/pages/inbox/InboxPage.vue', import.meta.url), 'utf8')
	assert.match(vue, /v-if="splitConfig\.openFiles === true"[\s\S]*?@click="openFile\(chosen, file\)"/)
	// The tab opens on the click, before the file is fetched.
	assert.match(vue, /window\.open\('', '_blank'\)[\s\S]*?await this\.api\.openFile/)
})

test('a message the sender waits on the resident for is marked in the list (inbox-waits-for-you)', () => {
	const vue = readFileSync(new URL('../src/site/pages/inbox/InboxPage.vue', import.meta.url), 'utf8')
	assert.match(vue, /v-if="message\.waitsForYou === true"[\s\S]*?tr\('Waiting for you'\)/)
	const strings = readFileSync(new URL('../src/site/pages/inbox/strings.js', import.meta.url), 'utf8')
	assert.match(strings, /'Waiting for you': 'Wacht op jou'/)
})

test('a message lists its own facts after the sender and attachment rows (inbox-message-details)', () => {
	assert.deepEqual(
		detailRowsOf({ details: [{ label: 'Ook per post', value: 'Ja' }, { label: '', value: 'x' }, null, { label: 'Kenmerk' }] }),
		[{ key: 'detail-0', label: 'Ook per post', value: 'Ja' }],
	)
	assert.deepEqual(detailRowsOf({}), [])
	const vue = readFileSync(new URL('../src/site/pages/inbox/InboxPage.vue', import.meta.url), 'utf8')
	assert.match(vue, /return rows\.concat\(detailRowsOf\(message\)\)/)
	assert.match(vue, /v-if="chosen\.fileNote"/)
})

test('the file mark, download icons, download at the end and compact file buttons are opt-in (inbox-message-details)', () => {
	const vue = readFileSync(new URL('../src/site/pages/inbox/InboxPage.vue', import.meta.url), 'utf8')
	assert.match(vue, /v-if="splitConfig\.fileIconPath"/)
	assert.match(vue, /v-if="\s*splitConfig\.downloadAtEnd\s*===\s*true\s*&&\s*attachments\(\s*chosen,?\s*\)\.length\s*>\s*0\s*"/)
	assert.match(vue, /'pq-inbox-split__file-actions--compact':\s*splitConfig\.compactFileButtons\s*===\s*true/)
	assert.equal((vue.match(/:iconPath="splitConfig\.downloadIconPath \|\| ''"/g) || []).length, 2)
	const download = readFileSync(new URL('../src/site/components/inbox/DownloadButton.vue', import.meta.url), 'utf8')
	assert.match(download, /<svg\s+v-if="iconPath"/)
	const settings = readFileSync(new URL('../src/site/components/inbox/NotificationSettings.vue', import.meta.url), 'utf8')
	assert.match(settings, /v-if="iconPath"/)
	const css = readFileSync(new URL('../css/site-theme.css', import.meta.url), 'utf8')
	assert.match(css, /pq-inbox-split__file-actions--compact \.utrecht-button[\s\S]*?var\(--pq-inbox-split-file-button-height, 40px\)/)
})

test('a portal names its fixed tabs and adds one per record with an unread message (board frankendesk/PtMessages)', () => {
	const inbox = [
		{ id: 1, subject: 'Bewijs nodig', read: false, about: 'LM-2026-00871' },
		{ id: 2, subject: 'Paspoort klaar', read: false, about: 'LM-2026-00794' },
		{ id: 3, subject: 'Inzage', read: true, about: 'LM-2026-00652' },
		{ id: 4, subject: 'Ontvangstbewijs', read: true, about: ' LM-2026-00794 ' },
		{ id: 5, subject: 'Uittreksel', read: true },
	]
	const tabs = splitTabs(inbox, { tabs: ['all', 'unread', 'trash'], recordTabs: true })
	assert.deepEqual(
		tabs.map((tab) => [tab.key, tab.kind, tab.count]),
		[
			['all', 'all', 5],
			['unread', 'unread', 2],
			['about:LM-2026-00871', 'record', 1],
			['about:LM-2026-00794', 'record', 2],
		],
	)
	assert.deepEqual(messagesOnTab(inbox, 'about:LM-2026-00794').map((m) => m.id), [2, 4])
	assert.deepEqual(unreadRecords(inbox), ['LM-2026-00871', 'LM-2026-00794'])
	assert.equal(aboutOf({ about: 7 }), '')
	// Without the portal's layout the three tabs stay as they were.
	assert.deepEqual(splitTabs(inbox).map((tab) => tab.key), ['all', 'unread', 'files'])
	assert.deepEqual(splitTabs(inbox, { tabs: [] }).map((tab) => tab.key), ['all', 'unread', 'files'])
})

test('the split inbox draws the list head, pills, the from line, the bubble and the answer form only when asked', () => {
	const page = readFileSync(new URL('../src/site/pages/inbox/InboxPage.vue', import.meta.url), 'utf8')
	assert.match(page, /v-if="splitListTitle"/)
	assert.match(page, /splitConfig\.tabStyle === 'pills'/)
	assert.match(page, /v-if="splitConfig\.tabCounts !== false"/)
	assert.match(page, /v-if="splitFromLine"/)
	assert.match(page, /splitConfig\.bodyBubble === true/)
	assert.match(page, /v-if="splitConfig\.reply === true && replyOf\(chosen\) && api"/)
	assert.match(page, /v-if="splitConfig\.endActions !== false"/)
	const reply = readFileSync(new URL('../src/site/components/inbox/InboxReply.vue', import.meta.url), 'utf8')
	assert.match(reply, /yourAnswer: 'Uw antwoord'/)
	assert.match(reply, /sendAnswer: 'Verstuur antwoord'/)
	assert.match(reply, /addDocument: 'Document toevoegen'/)
})

test('a message the split inbox reads by itself stays open, so the next unread one is not read too', () => {
	const page = readFileSync(new URL('../src/site/pages/inbox/InboxPage.vue', import.meta.url), 'utf8')
	const watcher = page.slice(page.indexOf('readOnOpenId(id) {'), page.indexOf('opened(opened) {'))
	assert.ok(watcher.indexOf('this.chosenId = rowId(this.chosen)') > -1)
	assert.ok(watcher.indexOf('this.chosenId = rowId(this.chosen)') < watcher.indexOf('this.markRead(this.chosen)'))
	// Pinned, the read message stays open although another one is unread.
	const inbox = [
		{ id: 'a', read: true },
		{ id: 'b', read: false },
	]
	assert.equal(openBeside(inbox, 'a').id, 'a')
})

test('mijn-conduction says the line under its Berichten heading once, as board conduction/PtMessages does, in nl and en', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const head = site.portal.pageHeads.inbox
	assert.equal(
		head.lede,
		'Gesprekken met je team bij Conduction. Tickets hebben hun eigen gesprek.',
	)
	assert.equal(
		head.translations.en.lede,
		'Conversations with your team at Conduction. Tickets have their own conversation.',
	)
	// The page head already says it, so the split adds no second line under it.
	const split = site.portal.inboxSplit
	assert.equal(split.intro, undefined)
	assert.equal(split.intros, undefined)
	// The board's segmented control holds Alles, Ongelezen and Gearchiveerd (#4963).
	assert.deepEqual(split.tabs, ['all', 'unread', 'archived'])
})
