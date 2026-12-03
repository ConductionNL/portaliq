// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A menu link authored as `?lang=en` opens the same page in that language,
// keeping the portal and the route on the address.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { languageOfLink, linkAddress } from '../src/site/lib/shellData.js'

const addressOf = (route) => `https://portal.example/site${route}`

test('a language link names its language', () => {
	assert.equal(languageOfLink('?lang=en'), 'en')
	assert.equal(languageOfLink('?lang=NL'), 'nl')
	assert.equal(languageOfLink('?lang=en-GB'), 'en-gb')
})

test('any other link is not a language link', () => {
	for (const link of ['/contact', '?lang=', '?lang=en&x=1', 'https://example.com/?lang=en', '', null, undefined]) {
		assert.equal(languageOfLink(link), '')
	}
})

test('a language link keeps the portal and the page on the address', () => {
	const here = 'https://cloud.example/index.php/apps/portaliq/site?portal=mijnoverheid-voorbeeld&route=%2Fcontact'
	const href = new URL(linkAddress('?lang=en', addressOf, here))
	assert.equal(href.searchParams.get('lang'), 'en')
	assert.equal(href.searchParams.get('portal'), 'mijnoverheid-voorbeeld')
	assert.equal(href.searchParams.get('route'), '/contact')
	assert.equal(href.pathname, '/index.php/apps/portaliq/site')
})

test('a language link replaces the language already chosen', () => {
	const href = new URL(linkAddress('?lang=nl', addressOf, 'https://portal.example/contact?lang=en#top'))
	assert.equal(href.searchParams.get('lang'), 'nl')
	assert.equal(href.hash, '')
})

test('site routes and other links keep their own addressing', () => {
	assert.equal(linkAddress('/contact', addressOf, 'https://portal.example/'), 'https://portal.example/site/contact')
	assert.equal(linkAddress('https://example.com', addressOf, 'https://portal.example/'), 'https://example.com')
	assert.equal(linkAddress('?lang=en', addressOf, ''), '?lang=en')
})

test('the ministry footer offers the other language as the board draws it', () => {
	const site = JSON.parse(readFileSync(new URL('../lib/Settings/sites/mijnoverheid-voorbeeld.json', import.meta.url), 'utf8'))
	const about = (locale, title) => site.menus.find((m) => m.locale === locale && m.title === title)
	assert.ok(about('nl', 'Over deze site').items.some((i) => i.name === 'English' && i.link === '?lang=en'))
	assert.ok(about('en', 'About this site').items.some((i) => i.name === 'Nederlands' && i.link === '?lang=nl'))
})
