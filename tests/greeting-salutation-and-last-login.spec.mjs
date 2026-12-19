#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// greeting-salutation-and-last-login.spec.mjs: a portal that greets by
// salutation and names the previous sign-in over the greeting (board
// rijkshuisstijl/PtOverview: 'Laatst ingelogd op 28 november 2026 om 19:12',
// 'Welkom, mevrouw Van Dam').
//
// Usage:
//   node --test tests/greeting-salutation-and-last-login.spec.mjs
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-greet-by-salutation-and-name-the-previous-sign-in

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	greetingFor,
	lastLoginLineOf,
	salutationOf,
} from '../src/site/components/mijn/greeting.js'
import { mijnTranslator } from '../src/site/components/mijn/translator.js'

const esther = {
	displayName: 'Esther van Dam',
	subjectRef: 'esther',
	salutation: 'mevrouw Van Dam',
	salutations: { en: 'Ms Van Dam' },
	previousLoginAt: '2026-11-28T19:12:00+01:00',
}
const morning = new Date(2026, 11, 11, 9, 0)

test('the ministry welcomes Esther by her salutation, in each language', () => {
	assert.equal(
		greetingFor(esther, morning, mijnTranslator(null, 'nl'), {
			salutation: true,
			locale: 'nl',
		}),
		'Welkom, mevrouw Van Dam',
	)
	assert.equal(
		greetingFor(esther, morning, mijnTranslator(null, 'en'), {
			salutation: true,
			locale: 'en',
		}),
		'Welcome, Ms Van Dam',
	)
	assert.equal(
		greetingFor(esther, morning, mijnTranslator(null, 'de'), {
			salutation: true,
			locale: 'de',
		}),
		'Willkommen, mevrouw Van Dam',
	)
})

test('without the portal key, or without a salutation, the greeting goes by the hour', () => {
	const nl = mijnTranslator(null, 'nl')
	assert.equal(greetingFor(esther, morning, nl), 'Goedemorgen, Esther')
	assert.equal(
		greetingFor({ displayName: 'Fatima Yilmaz' }, morning, nl, {
			salutation: true,
			locale: 'nl',
		}),
		'Goedemorgen, Fatima',
	)
})

test('a number or the subject reference is no salutation', () => {
	assert.equal(salutationOf({ salutation: '123456782' }, 'nl'), '')
	assert.equal(
		salutationOf({ salutation: 'esther', subjectRef: 'esther' }, 'nl'),
		'',
	)
	assert.equal(
		salutationOf({ salutation: ' mevrouw Van Dam ' }, 'en-GB'),
		'mevrouw Van Dam',
	)
	assert.equal(salutationOf(null, 'nl'), '')
})

test('the line over the greeting names the previous sign-in', () => {
	assert.equal(
		lastLoginLineOf(
			esther,
			'nl-NL',
			mijnTranslator(null, 'nl'),
			'Europe/Amsterdam',
		),
		'Laatst ingelogd op 28 november 2026 om 19:12',
	)
	assert.equal(
		lastLoginLineOf(
			esther,
			'en-GB',
			mijnTranslator(null, 'en'),
			'Europe/Amsterdam',
		),
		'Last signed in on 28 November 2026 at 19:12',
	)
})

test('without an earlier sign-in, or with one that is no time, there is no line', () => {
	const nl = mijnTranslator(null, 'nl')
	assert.equal(lastLoginLineOf({}, 'nl-NL', nl), '')
	assert.equal(lastLoginLineOf({ previousLoginAt: 'gisteren' }, 'nl-NL', nl), '')
	assert.equal(lastLoginLineOf(null, 'nl-NL', nl), '')
})

test('the previous sign-in is a meta line on the ministry example, the date keeps its style elsewhere', () => {
	const block = readFileSync(
		new URL('../src/site/components/mijn/GreetingBlock.vue', import.meta.url),
		'utf8',
	)
	assert.match(block, /'pq-greeting__date--last-login': lastLogin !== '',/)
	assert.match(
		block,
		/\.pq-greeting__date--last-login\s*\{\s*[\s\S]*?--nldesign-website-account-greeting-last-login-font-size,\s*inherit,?\s*\)/,
	)
	assert.match(block, /--nldesign-website-account-greeting-last-login-color,/)
	const site = JSON.parse(
		readFileSync(
			new URL(
				'../lib/Settings/sites/mijnoverheid-voorbeeld.json',
				import.meta.url,
			),
			'utf8',
		),
	)
	const tokens = JSON.stringify(site)
	// Board rijkshuisstijl/PtOverview draws the line as r-meta: 13px, #334155.
	assert.match(
		tokens,
		/"--nldesign-website-account-greeting-last-login-font-size":"0\.8125rem"/,
	)
	assert.match(
		tokens,
		/"--nldesign-website-account-greeting-last-login-color":"#334155"/,
	)
})
