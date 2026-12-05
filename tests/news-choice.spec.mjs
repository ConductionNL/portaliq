#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// news-choice.spec.mjs: news is a notice choice only when an app on the portal
// sends it, and off until the resident opts in (a-resident-opts-in-to-news,
// REQ-NAP-014).
//
// Usage:
//   node --test tests/news-choice.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	isNewsRule,
	isOnByDefault,
	offersNews,
} from '../src/shared/newsChoice.js'

test('a rule key whose last part is news is of the news kind', () => {
	assert.equal(isNewsRule('pipelinq.news'), true)
	assert.equal(isNewsRule('pipelinq.marketing.news'), true)
	assert.equal(isNewsRule('pipelinq.question.answered'), false)
	assert.equal(isNewsRule('news'), false)
	assert.equal(isNewsRule('pipelinq.newsletter'), false)
	assert.equal(isNewsRule(undefined), false)
})

test('news is offered only when a contribution declares a news rule', () => {
	assert.equal(offersNews(null), false)
	assert.equal(
		offersNews({
			contributions: [
				{ app: 'dossiq', notifications: ['dossiq.status.changed'] },
			],
		}),
		false,
	)
	assert.equal(
		offersNews({
			contributions: [
				{ app: 'dossiq', notifications: 'not-a-list' },
				{ app: 'pipelinq', notifications: ['pipelinq.news'] },
			],
		}),
		true,
	)
	assert.equal(
		offersNews({
			contributions: [
				{ app: 'pipelinq', notifications: [{ ruleKey: 'pipelinq.news' }] },
			],
		}),
		true,
	)
})

test('news is off by default, the other kinds on', () => {
	assert.equal(isOnByDefault('news'), false)
	assert.equal(isOnByDefault('case.updated'), true)
	assert.equal(isOnByDefault('message.created'), true)
})

test('the settings use the shared choice and the inbox hands in the contributions', () => {
	const settings = readFileSync(
		new URL('../src/site/components/inbox/NotificationSettings.vue', import.meta.url),
		'utf8',
	)
	assert.match(settings, /offersNews\(this\.contributions\)/)
	assert.match(settings, /isOnByDefault\(kind\)/)
	const inbox = readFileSync(
		new URL('../src/site/pages/inbox/InboxPage.vue', import.meta.url),
		'utf8',
	)
	assert.match(inbox, /<NotificationSettings[^>]*:contributions="contributions"/)
	for (const locale of ['nl', 'en', 'de', 'fr']) {
		const words = JSON.parse(
			readFileSync(new URL(`../src/shared/i18n/${locale}.json`, import.meta.url), 'utf8'),
		)
		assert.ok(words.News, `${locale} carries News`)
	}
})
