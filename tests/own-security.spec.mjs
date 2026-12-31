// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The Beveiliging card of the account page (board conduction/PtAccount):
// the way in, the second step with a manage link, and when this session
// signed in, over the bearer's own sign-in only.
//
// @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import strings from '../src/site/components/mijn/strings.js'
import { metaOf } from '../src/site/widgets/nlOwnSecurity/meta.js'
import {
	deviceRows,
	fetchOwnDevices,
	fetchOwnSecurity,
	safeUrl,
	secondStepRow,
	signedInDate,
	signOutOwnDevice,
	wayInText,
} from '../src/site/widgets/nlOwnSecurity/security.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const MANAGE = 'https://cloud.example/settings/user/security'

test('Nextcloud, DigiD, eHerkenning and the e-mail link are named, any other as the organisation account', () => {
	assert.equal(wayInText('nextcloud'), 'You sign in with your Nextcloud account.')
	assert.equal(wayInText('digid'), 'You sign in with DigiD.')
	assert.equal(wayInText('eherkenning'), 'You sign in with eHerkenning.')
	assert.equal(
		wayInText('email-link'),
		'You sign in with a link sent to your e-mail address.',
	)
	assert.equal(
		wayInText('oidc'),
		"You sign in through your organisation's account.",
	)
	assert.equal(
		wayInText(undefined),
		"You sign in through your organisation's account.",
	)
})

test('the second step reads on or off with its link, and nothing when unknown', () => {
	assert.deepEqual(secondStepRow({ secondStep: 'on', manageUrl: MANAGE }), {
		value: 'On',
		manageUrl: MANAGE,
	})
	assert.deepEqual(secondStepRow({ secondStep: 'off', manageUrl: null }), {
		value: 'Off',
		manageUrl: '',
	})
	assert.equal(secondStepRow({ secondStep: 'unknown', manageUrl: MANAGE }), null)
	assert.equal(secondStepRow(null), null)
})

test('only an http(s) address becomes the manage link', () => {
	assert.equal(safeUrl(MANAGE), MANAGE)
	assert.equal(safeUrl('javascript:alert(1)'), '')
	assert.equal(safeUrl('/settings/user/security'), '')
	assert.equal(safeUrl(42), '')
})

test('the session date is in the page language, and empty without a time', () => {
	assert.match(signedInDate(1766534400, 'nl'), /december 2025/)
	assert.match(signedInDate(1766534400, 'en'), /December/)
	assert.equal(signedInDate(0, 'nl'), '')
	assert.equal(signedInDate(undefined, 'nl'), '')
})

test('the read goes through the api request door and refuses a bad answer', async () => {
	const calls = []
	const api = (answer) => ({
		request: async (method, path) => {
			calls.push([method, path])
			return answer
		},
	})
	const body = {
		wayIn: 'nextcloud',
		secondStep: 'on',
		manageUrl: MANAGE,
		signedInAt: 1,
	}
	assert.deepEqual(await fetchOwnSecurity(api({ ok: true, json: body })), body)
	assert.deepEqual(calls[0], ['GET', '/identity/security'])
	assert.equal(await fetchOwnSecurity(api({ ok: false, json: body })), null)
	assert.equal(await fetchOwnSecurity(api({ ok: true, json: {} })), null)
	assert.equal(await fetchOwnSecurity(null), null)
})

test('the widget is registered, signed-in only, and reads the own sign-in', () => {
	assert.equal(metaOf.key, 'nlOwnSecurity')
	assert.equal(metaOf.scope, 'signedIn')
	assert.match(read('src/site/widgets/index.js'), /nlOwnSecurity: ownSecurityMeta/)
	assert.match(
		read('src/site/widgets/loaders.js'),
		/nlOwnSecurity: \(\) => import/,
	)
	assert.match(read('src/site/widgets/coverage.js'), /key: 'nlOwnSecurity'/)
	assert.match(
		read('src/site/widgets/nlOwnSecurity/security.js'),
		/request\('GET', '\/identity\/security'\)/,
	)
	assert.match(
		read('appinfo/routes.php'),
		/portalAccountSecurity#security', 'url' => '\/portal\/api\/identity\/security', 'verb' => 'GET'/,
	)
	const vue = read('src/site/widgets/nlOwnSecurity/NlOwnSecurity.vue')
	assert.match(vue, /fetchOwnSecurity/)
	assert.match(vue, /SignInPrompt v-if="!signedIn"/)
})

test('every word of the card is in all four languages', () => {
	const words = [
		'You sign in with your Nextcloud account.',
		'You sign in with DigiD.',
		'You sign in with eHerkenning.',
		"You sign in through your organisation's account.",
		'Second step',
		'On',
		'Off',
		'Manage',
		'This session',
		'Signed in on {date}',
	]
	for (const lang of ['nl', 'en', 'fr', 'de']) {
		for (const word of words) {
			assert.ok(strings[lang][word], `${lang}: ${word}`)
		}
	}
	assert.equal(strings.nl['Second step'], 'Tweede stap')
})

test('mijn-conduction shows the card on its account page, in both languages', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	for (const [locale, id, label] of [
		['nl', 'mc-account-security', 'Beveiliging'],
		['en', 'mc-account-en-security', 'Security'],
	]) {
		const page = site.pages.find(
			(p) => p.route === '/account' && p.locale === locale,
		)
		const card = page.body.widgets.find((w) => w.id === id)
		assert.equal(card.widgetKey, 'nlOwnSecurity')
		assert.equal(card.props.label, label)
		assert.equal(card.props.showDevices, true)
		const rail = page.body.widgets.find((w) => w.widgetKey === 'nlLinkList')
		assert.ok(
			rail.props.links.some((l) => l.href === `#${id}` && l.label === label),
		)
	}
})

// account-signed-in-devices (REQ-IPP-008): where the person is signed in.

const DEVICES = [
	{
		id: 'a1',
		device: { kind: 'computer', system: 'Windows', browser: 'Firefox' },
		lastActive: '2026-12-27T07:58:00Z',
		signedIn: '2026-12-20T09:00:00Z',
		current: true,
		way: 'oidc',
	},
	{
		id: 'b2',
		device: { kind: 'phone', system: 'iOS', browser: 'Safari' },
		lastActive: '2026-12-26T18:42:00Z',
		signedIn: '2026-12-26T18:00:00Z',
		current: false,
		way: 'oidc',
	},
]

function nlT(key, vars = {}) {
	return Object.entries(vars).reduce(
		(text, [name, value]) => text.split(`{${name}}`).join(String(value)),
		strings.nl[key] || key,
	)
}

test('the devices list reads only the own devices route, and null when it fails', async () => {
	const calls = []
	const api = {
		request: async (method, path) => {
			calls.push(`${method} ${path}`)
			return { ok: true, json: { devices: DEVICES } }
		},
	}
	assert.deepEqual(await fetchOwnDevices(api), DEVICES)
	assert.deepEqual(calls, ['GET /session/devices'])
	assert.equal(
		await fetchOwnDevices({ request: async () => ({ ok: false, json: null }) }),
		null,
	)
	assert.equal(
		await fetchOwnDevices({ request: async () => ({ ok: true, json: {} }) }),
		null,
	)
	assert.equal(await fetchOwnDevices(null), null)
})

test('each device is a row with its name and line, this device marked', () => {
	const today = new Date('2026-12-27T12:00:00Z')
	const rows = deviceRows(DEVICES, { t: nlT, locale: 'nl', today })
	assert.equal(rows.length, 2)
	assert.equal(rows[0].id, 'a1')
	assert.equal(rows[0].title, 'Computer, Firefox')
	assert.equal(rows[0].current, true)
	assert.match(
		rows[0].meta,
		/^Laatst actief vandaag .* · ingelogd op 20 december$/,
	)
	assert.equal(rows[1].title, 'Telefoon, iOS')
	assert.equal(rows[1].current, false)
	assert.match(rows[1].meta, /^Laatst actief 26 december /)
})

test('a row without an id is left out, and no list gives no rows', () => {
	assert.deepEqual(deviceRows([{ device: {} }, null], { t: nlT, locale: 'nl' }), [])
	assert.deepEqual(deviceRows(null, { t: nlT, locale: 'nl' }), [])
})

test('signing a device out deletes that device only', async () => {
	const calls = []
	const api = {
		request: async (method, path) => {
			calls.push(`${method} ${path}`)
			return { ok: true, json: { signedOut: true } }
		},
	}
	assert.equal(await signOutOwnDevice(api, 'b/2'), true)
	assert.deepEqual(calls, ['DELETE /session/devices/b%2F2'])
	assert.equal(await signOutOwnDevice(api, ''), false)
	assert.equal(
		await signOutOwnDevice({ request: async () => ({ ok: false }) }, 'b2'),
		false,
	)
})

test("the devices words exist in every language, and the board's Dutch", () => {
	// Its own key: the site catalogue turns a plain 'Sign out' into
	// 'Uitloggen', the board writes 'Log uit'.
	const words = [
		'Where you are signed in',
		'This device',
		'Sign that device out',
		'Phone',
		'Tablet',
		'Computer',
		'Unknown device',
		'Last active {when}',
		'Last active {when} · signed in on {date}',
		'Last active {when} · signed in with the link of {date}',
		'Your devices could not be loaded.',
	]
	for (const lang of ['nl', 'en', 'fr', 'de']) {
		for (const word of words) {
			assert.ok(strings[lang][word], `${lang}: ${word}`)
		}
	}
	assert.equal(strings.nl['Where you are signed in'], 'Waar je bent ingelogd')
	assert.equal(strings.nl['This device'], 'Dit apparaat')
	assert.equal(strings.nl['Sign that device out'], 'Log uit')
})

test('the editor offers the devices list as a switch', () => {
	assert.ok(
		metaOf.fields.some((f) => f.name === 'showDevices' && f.kind === 'boolean'),
	)
})

test('with the devices list the separate session row is left out', () => {
	const sfc = read('src/site/widgets/nlOwnSecurity/NlOwnSecurity.vue')
	assert.match(sfc, /v-if="since && !showDevices"/)
})
