// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// sign-in-card-lists-the-portals-ways-in: the card lists the portal's own
// ways of the kinds a placement names, in that order, and nothing else.

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { listedWays } from '../src/site/widgets/nlSignIn/signIn.js'

const API = '/index.php/apps/portaliq/portal/api'

const ways = [
	{
		id: 'nextcloud',
		mode: 'nextcloud',
		label: 'Inloggen met je account',
		href: `${API}/session/nextcloud`,
	},
	{
		id: 'email-link',
		mode: 'email-link',
		label: 'Stuur mij een inloglink',
		href: '',
		form: 'email-link',
		authBase: API,
		portal: 'mijn-zuidwaard',
	},
	{
		id: 'example-resident:wilma',
		mode: 'example-resident',
		label: 'Inloggen als Wilma Brands',
		href: `${API}/session/example-resident?id=x`,
		demo: true,
		title: 'Wilma Brands',
		text: 'de voorbeeldklant, Dijkweg 14 in Zuiddrecht',
	},
]

test('lists the named kinds in the named order', () => {
	const listed = listedWays(ways, ['email-link', 'example-resident'])
	assert.deepEqual(
		listed.map((w) => w.id),
		['email-link', 'example-resident:wilma'],
	)
	assert.equal(listed[0].form, 'email-link')
	assert.equal(listed[0].authBase, API)
	assert.equal(listed[1].demo, true)
	assert.equal(listed[1].text, 'de voorbeeldklant, Dijkweg 14 in Zuiddrecht')
})

test("the order is the placement's, not the host's", () => {
	const listed = listedWays(ways, ['example-resident', 'nextcloud'])
	assert.deepEqual(
		listed.map((w) => w.id),
		['example-resident:wilma', 'nextcloud'],
	)
})

test('a kind the portal does not offer lists nothing', () => {
	assert.deepEqual(listedWays(ways, ['digid']), [])
	assert.deepEqual(listedWays(ways, []), [])
	assert.deepEqual(listedWays(ways, undefined), [])
})

test('a way to another origin is never listed', () => {
	const bad = [
		{
			id: 'x',
			mode: 'digid',
			label: 'DigiD',
			href: 'https://evil.example/login',
		},
		{ id: 'y', mode: 'digid', label: 'DigiD', href: '//evil.example/login' },
		{
			id: 'z',
			mode: 'email-link',
			label: 'Link',
			href: '',
			form: 'email-link',
			authBase: 'https://evil.example/api',
		},
	]
	assert.deepEqual(listedWays(bad, ['digid', 'email-link']), [])
})

test('a way without a label is not listed', () => {
	assert.deepEqual(
		listedWays([{ id: 'a', mode: 'digid', label: '', href: '/x' }], ['digid']),
		[],
	)
})

// Board commonground/PtSignIn: the card carries a small label over its heading.
test('the sign-in card may carry an eyebrow over its heading', async () => {
	const { readFileSync } = await import('node:fs')
	const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
	const vue = read('src/site/widgets/nlSignIn/NlSignIn.vue')
	assert.match(vue, /v-if="eyebrow"\s*class="nl-signin-card__eyebrow"[\s\S]*?<h2 v-if="heading"/)
	assert.match(read('src/site/widgets/nlSignIn/meta.js'), /name: 'eyebrow'/)
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	for (const page of site.pages.filter((p) => p.route === '/')) {
		const card = page.body.widgets.find((w) => w.widgetKey === 'nlSignIn')
		assert.equal(card.props.eyebrow, 'platform.commonground.nu', page.locale)
	}
})
