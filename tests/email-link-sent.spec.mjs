#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// email-link-sent.spec.mjs: the page after "Send me a sign-in link" (board
// zuidwaard/PtSignIn): the portal's text in the page language, the sent
// line with its time, the one-minute wait before sending again, the form's
// announcement, the site showing the page in place of the page, and Mijn
// Zuidwaard's text in both languages.
//
// Usage:
//   node --test tests/email-link-sent.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath, pathToFileURL } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const read = (path) => readFileSync(join(ROOT, path), 'utf8')
const sent = await import(pathToFileURL(join(ROOT, 'src/site/lib/linkSent.js')).href)
const own = (
	await import(pathToFileURL(join(ROOT, 'src/site/lib/waysInStrings.js')).href)
).default

const page = { title: 'Kijk in je mail', card: { title: 'Inloglink gestuurd' } }

test("the status page is the portal's, in the page language, and only when it has a heading and a card", () => {
	const auth = {
		signInPage: { linkSent: page },
		translations: {
			en: {
				signInPage: {
					linkSent: {
						title: 'Check your mail',
						card: { title: 'Sign-in link sent' },
					},
				},
			},
		},
	}
	assert.equal(sent.linkSentPage(auth, 'nl').title, 'Kijk in je mail')
	assert.equal(sent.linkSentPage(auth, 'en-GB').title, 'Check your mail')
	assert.equal(sent.linkSentPage({}, 'nl'), null)
	assert.equal(sent.linkSentPage(null, 'nl'), null)
	assert.equal(
		sent.linkSentPage({ signInPage: { linkSent: { title: 'x' } } }, 'nl'),
		null,
	)
})

test('the sent line names the clock time; the wait counts down a minute', () => {
	const at = new Date(2026, 11, 11, 9, 41, 5)
	assert.equal(sent.clockTime(at), '09:41')
	assert.equal(sent.clockTime(new Date('nope')), '')
	assert.equal(
		sent.filled('verstuurd vandaag om {time} · 15 minuten', { time: '09:41' }),
		'verstuurd vandaag om 09:41 · 15 minuten',
	)
	assert.equal(sent.secondsLeft(at, at.getTime()), 60)
	assert.equal(sent.secondsLeft(at, at.getTime() + 12_000), 48)
	assert.equal(sent.secondsLeft(at, at.getTime() + 61_000), 0)
	assert.equal(sent.waitText(48), '0:48')
	assert.equal(sent.waitText(60), '1:00')
	assert.equal(sent.waitText(-3), '0:00')
})

test('the form announces a link once it was asked for, with the address', () => {
	const seen = []
	const target = { dispatchEvent: (event) => seen.push(event) }
	assert.equal(sent.announceLinkSent(target, 'w.brands@voorbeeld.nl'), true)
	assert.equal(seen[0].type, sent.LINK_SENT_EVENT)
	assert.equal(seen[0].detail.address, 'w.brands@voorbeeld.nl')
	assert.ok(seen[0].detail.at instanceof Date)
	assert.equal(sent.announceLinkSent(undefined, 'x'), false)

	const form = read('src/site/components/EmailLinkForm.vue')
	assert.match(
		form,
		/if \(answer\.ok\) \{\s*announceLinkSent\(globalThis\.window, this\.email\)/,
	)
})

test('the site shows the page in place of the page, and leaves it on any route', () => {
	const app = read('src/site/App.vue')
	assert.match(app, /<EmailLinkSent\s+v-else-if="linkSentShown"/)
	assert.ok(
		app.indexOf('<GuestActionPage') < app.indexOf('<EmailLinkSent'),
		'a guest link still goes first',
	)
	assert.match(
		app,
		/window\.addEventListener\(LINK_SENT_EVENT, this\.onLinkSent\)/,
	)
	assert.match(
		app,
		/window\.removeEventListener\(LINK_SENT_EVENT, this\.onLinkSent\)/,
	)
	assert.match(app, /route\(\) \{\s*this\.linkSent = null/)
	assert.match(app, /&& regions\.hero\.length\s*&& !linkSentShown/)
	const view = read('src/site/components/EmailLinkSent.vue')
	assert.match(view, /:disabled="waiting > 0 \|\| busy"/)
	assert.match(view, /\$emit\('back'\)/)
})

test("the page's own words are in both languages, without em-dashes", () => {
	for (const key of [
		'Send again',
		'Send again in {time}',
		'Use another e-mail address',
	]) {
		assert.ok(own.nl[key] && own.en[key], key)
		assert.ok(own.nl[key] !== key, `nl ${key}`)
	}
	assert.equal(own.nl['Send again in {time}'], 'Opnieuw sturen kan over {time}')
})

test('Mijn Zuidwaard writes the page as board zuidwaard/PtSignIn, in Dutch and English', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-zuidwaard.json'))
	const auth = site.portal.authentication
	const nl = sent.linkSentPage(auth, 'nl')
	const en = sent.linkSentPage(auth, 'en')
	assert.equal(nl.title, 'Kijk in je mail')
	assert.equal(nl.card.title, 'Inloglink gestuurd')
	assert.equal(nl.steps.length, 3)
	assert.match(nl.steps[0].text, /inloggen@zuidwaard\.example/)
	assert.match(nl.card.sentLine, /\{time\}.*15 minuten en één keer/)
	assert.equal(nl.tiles.length, 3)
	assert.equal(en.title, 'Check your mail')
	assert.equal(en.card.resendWait, 'Send again in {time}')
	assert.equal(en.tiles.length, 3)
	assert.doesNotMatch(JSON.stringify([nl, en]), /—/)
})
