// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The account's fields in the page post to the instance's own sign-in and
// return through the account route (portal-sign-in-in-page).

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { addressAfterSignIn, blankCardState, loginOutcome, platformAddresses, postSignIn, requestTokenFromPage, setNewPassword } from '../src/site/lib/passwordSignIn.js'

test('the sign-in, its token and the way back follow the account route', () => {
	assert.deepEqual(
		platformAddresses('/index.php/apps/portaliq/portal/api/session/nextcloud?portal=mijn-kvk'),
		{
			login: '/index.php/login',
			token: '/index.php/csrftoken',
			redirect: '/index.php/apps/portaliq/portal/api/session/nextcloud?portal=mijn-kvk',
		},
	)
	assert.equal(platformAddresses('/apps/portaliq/portal/api/session/nextcloud').login, '/login')
	assert.equal(platformAddresses('/cloud/index.php/apps/portaliq/x').token, '/cloud/index.php/csrftoken')
})

test('the way back is never another host', () => {
	assert.equal(platformAddresses('https://evil.example/apps/portaliq/x').redirect, '')
	assert.equal(platformAddresses('//evil.example/apps/portaliq/x').redirect, '')
})

test('the form never posts to this app and names the fields the platform reads', () => {
	const source = readFileSync(new URL('../src/site/components/chrome/PasswordSignIn.vue', import.meta.url), 'utf8')
	for (const name of ['user', 'password', 'requesttoken', 'redirect_url']) {
		assert.ok(source.includes(`name="${name}"`), name)
	}
	assert.ok(!source.includes('/apps/portaliq/portal/api/session/password'))
})

test('the Mijn KVK sign-in page asks for the account in the page and shows DigiD and eHerkenning as not offered', () => {
	const site = JSON.parse(readFileSync(new URL('../lib/Settings/sites/mijn-kvk.json', import.meta.url), 'utf8'))
	const auth = site.portal.authentication
	assert.equal(auth.modeLabels.nextcloud.form, 'password')
	assert.equal(auth.modeLabels.nextcloud.button, 'Inloggen')
	assert.deepEqual(auth.signInPage.unavailable.buttons.map((b) => b.label), ['Inloggen met DigiD', 'Inloggen met eHerkenning'])
	assert.ok(!auth.modes.includes('digid'))
})

test('the request token is read from the platform sign-in page, which stores it in the session', () => {
	const page = '<html><head data-requesttoken="aB+c/d=:eF&#43;g=" data-user="">'
	assert.equal(requestTokenFromPage(page), 'aB+c/d=:eF+g=')
	assert.equal(requestTokenFromPage('<html><head>'), '')
	assert.equal(requestTokenFromPage(undefined), '')
	const source = readFileSync(new URL('../src/site/components/chrome/PasswordSignIn.vue', import.meta.url), 'utf8')
	assert.ok(source.indexOf('this.addresses.login, {') < source.indexOf('this.addresses.token, {'), 'the sign-in page first, /csrftoken as fallback')
	assert.ok(source.includes('name="timezone_offset"'))
})

test('the site page lets the browser name its origin on the sign-in post, as the platform sign-in page does', () => {
	// Under the platform's `Referrer-Policy: no-referrer` a form post carries
	// `Origin: null`, and the platform refuses a sign-in from an untrusted origin.
	const shell = readFileSync(new URL('../templates/site.php', import.meta.url), 'utf8')
	assert.ok(shell.includes('<meta name="referrer" content="same-origin">'))
})

test('the platform answer to the in-page sign-in tells a wrong password from a second step and a success', () => {
	assert.equal(loginOutcome('https://portal.example/index.php/login?user=ann&direct=1', '/index.php/login'), 'wrong-password')
	assert.equal(loginOutcome('/login?user=ann', '/login'), 'wrong-password')
	assert.equal(loginOutcome('/index.php/login/challenge/totp?redirect_url=x', '/index.php/login'), 'second-step')
	assert.equal(loginOutcome('/login/challenge/totp', '/index.php/login'), 'second-step')
	assert.equal(loginOutcome('https://portal.example/index.php/apps/dashboard/', '/index.php/login'), 'signed-in')
	assert.equal(loginOutcome('/', '/login'), 'signed-in')
	assert.equal(loginOutcome('', '/login'), 'wrong-password')
})

test('the card posts from the page, so a wrong password never leaves the portal page', () => {
	const source = readFileSync(new URL('../src/site/components/chrome/PasswordSignIn.vue', import.meta.url), 'utf8')
	assert.ok(source.includes('await this.signInInPage()'))
	assert.ok(!source.includes('this.$refs.form.submit()'))
})

test('the Zuiddrecht card says what a wrong password is and speaks "u"', () => {
	const site = JSON.parse(readFileSync(new URL('../lib/Settings/sites/zuiddrecht.json', import.meta.url), 'utf8'))
	const card = site.portal.authentication.modeLabels.nextcloud
	for (const key of ['wrongPasswordLabel', 'resetSentLabel']) {
		assert.ok(card[key], key)
		assert.ok(!/\b(je|jij|jouw|jou)\b/i.test(card[key]), `${key} is in "u" form`)
	}
	const source = readFileSync(new URL('../src/site/components/chrome/PasswordSignIn.vue', import.meta.url), 'utf8')
	assert.ok(source.includes("this.failed = 'refused'"))
})

test('a fresh card starts empty and a set-password answer maps to its outcome', async () => {
	const state = blankCardState()
	assert.equal(state.user, '')
	assert.equal(state.sending, false)
	assert.equal(state.newPasswordState, '')

	const ask = { url: '/r', portal: 'p', userId: 'u', token: 't', password: 'x' }
	const answer = (status) => async () => ({ ok: status === 200, status })
	assert.equal(await setNewPassword(ask, answer(200)), 'done')
	assert.equal(await setNewPassword(ask, answer(422)), 'refused')
	assert.equal(await setNewPassword(ask, answer(400)), 'invalid')
	assert.equal(await setNewPassword(ask, answer(500)), 'failed')
	assert.equal(await setNewPassword(ask, async () => { throw new Error('down') }), 'failed')
})

test('an unreadable or empty final address is a wrong password', () => {
	assert.equal(loginOutcome('', '/login'), 'wrong-password')
	assert.equal(loginOutcome('/index.php/login/challenge/totp', '/index.php/login'), 'second-step')
	assert.equal(loginOutcome('/index.php/apps/portaliq/x', '/index.php/login'), 'signed-in')
})

test('where the browser goes after the post follows the outcome', () => {
	assert.equal(addressAfterSignIn({ outcome: 'signed-in', finalUrl: '/' }, '/mijn'), '/mijn')
	assert.equal(addressAfterSignIn({ outcome: 'wrong-password', finalUrl: '' }, '/mijn'), null)
	const next = addressAfterSignIn({ outcome: 'second-step', finalUrl: 'https://cloud.example/index.php/login/challenge/totp?user=u' }, '/mijn')
	assert.equal(next, '/index.php/login/challenge/totp?user=u&redirect_url=%2Fmijn')
})

test('the post reads its outcome from the address it ended on and survives a network error', async () => {
	globalThis.FormData = class { constructor() { this.entries = [['user', 'fenna']] } [Symbol.iterator]() { return this.entries[Symbol.iterator]() } }
	const target = { login: '/index.php/login', form: {} }
	const ended = (url, ok = true) => async () => ({ ok, url })
	assert.deepEqual(await postSignIn(target, ended('/index.php/apps/portaliq/x')), { outcome: 'signed-in', finalUrl: '/index.php/apps/portaliq/x' })
	assert.equal((await postSignIn(target, ended('/index.php/login/challenge/totp'))).outcome, 'second-step')
	assert.equal((await postSignIn(target, ended('/index.php/login', false))).outcome, 'wrong-password')
	assert.deepEqual(await postSignIn(target, async () => { throw new Error('down') }), { outcome: 'wrong-password', finalUrl: '' })
})
