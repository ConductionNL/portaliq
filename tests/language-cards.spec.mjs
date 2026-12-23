#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// language-cards.spec.mjs: the language choice drawn as choice cards
// (board conduction/PtAccount, 'Taal en weergave'). One card per portal
// language with the author's line, and a chosen card opens the page in that
// language; the language in effect opens nothing.
//
// Usage:
//   node --test tests/language-cards.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import {
	addressOfChoice,
	languageCardOptions,
} from '../src/site/widgets/nlLanguageNav/cards.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')

const ENTRIES = [
	{
		locale: 'nl',
		label: 'Nederlands',
		href: 'https://mijn.example/account?lang=nl',
	},
	{ locale: 'en', label: 'English', href: 'https://mijn.example/account?lang=en' },
]

test('every portal language is one card, with the author line for that language', () => {
	assert.deepEqual(languageCardOptions(ENTRIES, { en: 'The portal in English' }), [
		{ value: 'nl', label: 'Nederlands', description: '' },
		{ value: 'en', label: 'English', description: 'The portal in English' },
	])
})

test('no entries or no lines draw no cards and no lines', () => {
	assert.deepEqual(languageCardOptions(null, null), [])
	assert.equal(languageCardOptions(ENTRIES, { nl: 42 })[0].description, '')
})

test('a chosen card opens the page in that language', () => {
	assert.equal(
		addressOfChoice(ENTRIES, 'en', 'nl'),
		'https://mijn.example/account?lang=en',
	)
})

test('the language in effect, or one the portal lacks, opens nothing', () => {
	assert.equal(addressOfChoice(ENTRIES, 'nl', 'nl'), '')
	assert.equal(addressOfChoice(ENTRIES, 'de', 'nl'), '')
})

test('the Mijn Conduction account page offers the language cards in both languages', () => {
	const site = JSON.parse(
		readFileSync(join(ROOT, 'lib/Settings/sites/mijn-conduction.json'), 'utf8'),
	)
	const pages = site.pages.filter((page) => page.route === '/account')
	assert.equal(pages.length, 2)
	for (const page of pages) {
		const cards = page.body.widgets.find(
			(widget) => widget.id === 'mc-account-language',
		)
		assert.equal(cards?.widgetKey, 'nlLanguageNav')
		assert.equal(cards.props.cards, true)
		const rail = page.body.widgets.find(
			(widget) => widget.widgetKey === 'nlLinkList',
		)
		assert.ok(
			rail.props.links.some((link) => link.href === '#mc-account-language'),
		)
	}
})
