// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The notice switches of the account page (board conduction/PtTeam,
// 'Meldingen'): per kind an e-mail switch over the account's own choices.
//
// @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import strings from '../src/site/components/mijn/strings.js'
import { metaOf } from '../src/site/widgets/nlOwnNotices/meta.js'
import {
	isOn,
	NOTICE_KINDS,
	noticeRows,
	switched,
} from '../src/site/widgets/nlOwnNotices/notices.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const NEWS_APP = [{ app: 'x', notifications: ['x.news'] }]

test('a kind is on by default, news only when chosen', () => {
	assert.equal(isOn({}, 'message.created'), true)
	assert.equal(
		isOn({ 'message.created': { email: false } }, 'message.created'),
		false,
	)
	assert.equal(isOn({}, 'news'), false)
	assert.equal(isOn({ news: { email: true } }, 'news'), true)
})

test('news is a row only when an app on the portal sends news', () => {
	assert.deepEqual(
		noticeRows({}, []).map((row) => row.key),
		['message.created', 'case.updated'],
	)
	assert.deepEqual(
		noticeRows({}, NEWS_APP).map((row) => [row.key, row.on]),
		[
			['message.created', true],
			['case.updated', true],
			['news', false],
		],
	)
	assert.equal(noticeRows(null, null).length, 2)
})

test('a switch changes only its own kind and keeps the push choice', () => {
	const before = {
		'case.updated': { email: true, push: true },
		news: { email: false },
	}
	const after = switched(before, 'case.updated', false)
	assert.deepEqual(after['case.updated'], { email: false, push: true })
	assert.deepEqual(after.news, { email: false })
	assert.deepEqual(before['case.updated'], { email: true, push: true })
})

test('the widget is registered, signed-in only, and draws switches that save', () => {
	assert.equal(metaOf.key, 'nlOwnNotices')
	assert.equal(metaOf.scope, 'signedIn')
	assert.match(read('src/site/widgets/index.js'), /nlOwnNotices: ownNoticesMeta/)
	assert.match(read('src/site/widgets/loaders.js'), /nlOwnNotices: \(\) => import/)
	assert.match(read('src/site/widgets/coverage.js'), /key: 'nlOwnNotices'/)
	const vue = read('src/site/widgets/nlOwnNotices/NlOwnNotices.vue')
	assert.match(vue, /role="switch"/)
	assert.match(vue, /:aria-checked=/)
	assert.match(vue, /saveNotificationPreferences/)
	assert.match(vue, /width: 44px;\s*height: 24px;/)
	for (const lang of ['nl', 'en', 'fr', 'de']) {
		for (const kind of NOTICE_KINDS) {
			assert.ok(strings[lang][kind.label], `${lang}: ${kind.label}`)
			assert.ok(strings[lang][kind.text], `${lang}: ${kind.text}`)
		}
	}
})

test('Mijn Conduction puts the notice switches on /account in both languages', () => {
	// Board conduction/PtAccount: the notice switches stand with the own
	// details on /account; /team shows the team only (board PtTeam).
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const pages = (site.pages || []).filter((page) => page.route === '/account')
	assert.ok(pages.length >= 2)
	for (const page of pages) {
		assert.ok(
			page.body.widgets.some((w) => w.widgetKey === 'nlOwnNotices'),
			page.locale,
		)
	}
})
