#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// sign-in-workplace-card.spec.mjs: a full-bleed sign-in keeps its card as
// plain as the workplace login, and its explaining text stands in the left
// column (change sign-in-workplace-card).
//
// Usage:
//   node --test tests/sign-in-workplace-card.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { renderSfc } from './support/render-sfc.mjs'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const SFC = 'src/site/components/chrome/SignInPage.vue'
const email = {
	mode: 'nextcloud',
	label: 'Inloggen',
	href: '/a',
	card: {
		title: 'Met je e-mailadres',
		text: 'Voor klanten die een account kregen.',
		icon: 'none',
	},
}
const organisation = {
	mode: 'oidc',
	label: 'Inloggen met je organisatie',
	href: '/b',
	card: { title: 'Met je organisatie' },
}
const accountHelp = {
	title: 'Nog geen account?',
	text: 'De beheerder van je organisatie zet je erbij.',
	link: {
		text: 'Nog geen klant?',
		label: 'Neem contact met ons op',
		href: 'https://www.conduction.nl/contact/',
	},
}
const panel = {
	eyebrow: 'Mijn Conduction',
	title: 'Je omgeving op één plek.',
	items: [{ title: 'Vraag hulp.', text: 'Een ticket.' }],
	motif: 'hex-wave',
}

/**
 * The text between an element's opening tag and the end of the html.
 *
 * @param {string} html The rendered page.
 * @param {string} cls A class on the element.
 * @return {string} The html from that element on, or ''.
 */
function from(html, cls) {
	const at = html.indexOf(cls)
	return at < 0 ? '' : html.slice(at)
}

test('a full-bleed sign-in with one way in has no card head and its help in the panel', async () => {
	const html = await renderSfc(SFC, {
		routes: [email],
		page: {
			layout: 'split',
			title: 'Log in op Mijn Conduction',
			intro: 'Voor klanten van Conduction.',
			panel: { ...panel, layout: 'fullBleed' },
			accountHelp,
		},
	})
	assert.match(html, /Log in op Mijn Conduction/)
	assert.match(html, /Voor klanten van Conduction\./)
	assert.doesNotMatch(html, /Met je e-mailadres/, 'no card title')
	assert.doesNotMatch(html, /Voor klanten die een account kregen/, 'no card line')
	assert.doesNotMatch(html, /pq-signin__card-head/)

	const help = html.match(/data-testid="site-signin-account-help"/g) || []
	assert.equal(help.length, 1, 'the help once')
	const inPanel = from(html, 'pq-signin__panel')
	assert.match(inPanel, /pq-signin__account-help--panel/)
	assert.match(inPanel, /Nog geen account\?/)
	assert.match(inPanel, /href="https:\/\/www\.conduction\.nl\/contact\/"/)
	const main = html.slice(
		html.indexOf('pq-signin__main'),
		html.indexOf('pq-signin__panel'),
	)
	assert.doesNotMatch(main, /Nog geen account\?/, 'not in the card')
})

test('with two ways in every way keeps its card title', async () => {
	const html = await renderSfc(SFC, {
		routes: [email, organisation],
		page: { layout: 'split', panel: { ...panel, layout: 'fullBleed' } },
	})
	assert.match(html, /Met je e-mailadres/)
	assert.match(html, /Met je organisatie/)
})

test('a half panel keeps the card head and the help under the form', async () => {
	const html = await renderSfc(SFC, {
		routes: [email],
		page: { layout: 'split', panel, accountHelp },
	})
	assert.match(html, /Met je e-mailadres/)
	assert.doesNotMatch(html, /pq-signin__account-help--panel/)
	const main = html.slice(
		html.indexOf('pq-signin__main'),
		html.indexOf('pq-signin__panel'),
	)
	assert.match(main, /Nog geen account\?/)
})

test('mijn-conduction says one short line and "Wachtwoord vergeten?"', () => {
	const auth = JSON.parse(
		readFileSync(join(ROOT, 'lib/Settings/sites/mijn-conduction.json'), 'utf8'),
	).portal.authentication
	assert.equal(auth.signInPage.intro, 'Voor klanten van Conduction.')
	assert.equal(auth.translations.en.signInPage.intro, 'For Conduction clients.')
	assert.equal(auth.modeLabels.nextcloud.lostPasswordLabel, 'Wachtwoord vergeten?')
	assert.equal(
		auth.translations.en.modeLabels.nextcloud.lostPasswordLabel,
		'Forgot your password?',
	)
})

test('the panel help has its light rule in the site stylesheet', () => {
	const css = readFileSync(join(ROOT, 'css/site-theme.css'), 'utf8')
	assert.match(css, /\.pq-signin__account-help--panel \{[\s\S]*?background: none;/)
})
