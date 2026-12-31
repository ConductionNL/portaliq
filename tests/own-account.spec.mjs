// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The own account card (board conduction/PtTeam): initials in a hexagon, the
// name, the organisation and the account's e-mail address, read-only.
//
// @spec openspec/specs/portal-profile/spec.md#requirement-you-see-your-own-account-req-ipp-001

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import strings from '../src/site/components/mijn/strings.js'
import {
	accountCard,
	contactFields,
	initialsOf,
} from '../src/site/widgets/nlOwnAccount/account.js'
import { metaOf } from '../src/site/widgets/nlOwnAccount/meta.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

test('the initials are the first and the last word', () => {
	assert.equal(initialsOf('Fatima el Idrissi'), 'FI')
	assert.equal(initialsOf('  bram  '), 'B')
	assert.equal(initialsOf(''), '')
})

test('the card reads the own details and the organisation', () => {
	assert.deepEqual(
		accountCard(
			{ displayName: 'Fatima el Idrissi', email: 'f.elidrissi@zuiddrecht.nl' },
			{ organisationName: 'Gemeente Zuiddrecht' },
		),
		{
			name: 'Fatima el Idrissi',
			initials: 'FI',
			subline: 'Gemeente Zuiddrecht',
			email: 'f.elidrissi@zuiddrecht.nl',
		},
	)
	assert.equal(accountCard({ displayName: '' }, {}), null)
	assert.equal(accountCard({ displayName: '999999990' }, {}), null)
	assert.equal(accountCard(null, null), null)
	assert.equal(accountCard({ displayName: 'Sanne' }, null).email, '')
})

test('the widget is registered, signed-in only, and draws the board card', () => {
	assert.equal(metaOf.key, 'nlOwnAccount')
	assert.equal(metaOf.scope, 'signedIn')
	assert.match(read('src/site/widgets/index.js'), /nlOwnAccount: ownAccountMeta/)
	assert.match(read('src/site/widgets/loaders.js'), /nlOwnAccount: \(\) => import/)
	assert.match(read('src/site/widgets/coverage.js'), /key: 'nlOwnAccount'/)
	const vue = read('src/site/widgets/nlOwnAccount/NlOwnAccount.vue')
	assert.match(vue, /width: 96px;\s*height: 111px;/)
	assert.match(vue, /readonly/)
	assert.match(vue, /getDetails/)
	for (const lang of ['nl', 'en', 'fr', 'de']) {
		assert.ok(strings[lang]["Comes from your organisation's account."], lang)
		assert.ok(strings[lang]['E-mail address'], lang)
	}
	assert.equal(
		strings.nl["Comes from your organisation's account."],
		'Komt uit het account van je organisatie.',
	)
})

test('Mijn Conduction keeps the account and notices cards on /account, not on /team', () => {
	// Board conduction/PtTeam draws people, roles and the organisation only;
	// the person's own details and notices are board conduction/PtAccount.
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	for (const route of ['/team', '/account']) {
		const pages = (site.pages || []).filter((page) => page.route === route)
		assert.equal(pages.length, 2, route)
		for (const page of pages) {
			const keys = page.body.widgets.map((w) => w.widgetKey)
			const expected = route === '/account'
			assert.equal(
				keys.includes('nlOwnAccount'),
				expected,
				`${route} ${page.locale}`,
			)
			assert.equal(
				keys.includes('nlOwnNotices'),
				expected,
				`${route} ${page.locale}`,
			)
		}
	}
})

test('Mijn Conduction /team ends with the organisation card the board lists', () => {
	// Board conduction/PtTeam 'Organisatie': Organisatie, Klantnummer, Domein, Factuuradres.
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const labels = {}
	for (const page of site.pages.filter((p) => p.route === '/team')) {
		const widgets = page.body.widgets
		const team = widgets.find((w) => w.widgetKey === 'nlOwnTeam')
		const facts = widgets.find((w) => w.widgetKey === 'nlOwnFacts')
		assert.ok(facts.gridY >= team.gridY + team.gridHeight, page.locale)
		assert.deepEqual(
			facts.props.fields.map((f) => f.field),
			['name', 'customerNumber', 'website', 'email'],
		)
		labels[page.locale] = facts.props.fields.map((f) => f.label)
	}
	assert.deepEqual(labels.nl, [
		'Organisatie',
		'Klantnummer',
		'Domein',
		'Factuuradres',
	])
	assert.deepEqual(labels.en, [
		'Organisation',
		'Customer number',
		'Domain',
		'Billing address',
	])
})

test('Mijn Conduction heads /team with a button that jumps to the invite form', () => {
	// Board conduction/PtTeam: 'Nodig een collega uit' beside the page title.
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const team = read('src/site/widgets/nlOwnTeam/NlOwnTeam.vue')
	const pages = (site.pages || []).filter((page) => page.route === '/team')
	const labels = []
	for (const page of pages) {
		const button = page.body.widgets.find((w) => w.widgetKey === 'nlButtonLink')
		assert.ok(button, page.locale)
		assert.equal(button.gridY, 0)
		assert.equal(button.gridX + button.gridWidth, 12)
		const id = button.props.href.replace(/^#/, '')
		assert.match(team, new RegExp(`<form[^>]*\\sid="${id}"`))
		labels.push(button.props.label)
	}
	assert.deepEqual(labels.sort(), ['Invite a colleague', 'Nodig een collega uit'])
})

test('Mijn Conduction /team has a settings rail that jumps to each card', () => {
	// Board conduction/PtTeam: the rail left of the cards (Mensen, Rollen,
	// Organisatie, Inloggen via je organisatie), and a way to the own account
	// page. Rollen jumps to the roles heading inside the team block.
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	for (const page of site.pages.filter((p) => p.route === '/team')) {
		const widgets = page.body.widgets
		const rail = widgets.find(
			(w) => w.widgetKey === 'nlLinkList' && w.props.display === 'side',
		)
		assert.ok(rail, page.locale)
		assert.equal(rail.gridX, 0)
		const ids = new Set([...widgets.map((w) => w.id), 'nl-own-team-roles-title'])
		const routes = new Set(site.pages.map((p) => p.route))
		// A jump goes to a card on the page; the other settings page
		// (board conduction/PtAccount, /account) is a route of the site.
		const jumps = rail.props.links.filter((link) => link.href.startsWith('#'))
		for (const link of jumps) {
			assert.ok(ids.has(link.href.replace(/^#/, '')), link.href)
		}
		for (const link of rail.props.links.filter((l) => !l.href.startsWith('#'))) {
			assert.ok(routes.has(link.href), link.href)
		}
		assert.equal(jumps.length, 4)
		assert.ok(jumps.some((link) => link.href === '#nl-own-team-roles-title'), page.locale)
		assert.match(read('src/site/widgets/nlOwnTeam/NlOwnTeam.vue'), /id="nl-own-team-roles-title"/)
		for (const w of widgets.filter((x) => x !== rail && x.gridY >= 2)) {
			assert.ok(w.gridX >= rail.gridX + rail.gridWidth, w.id)
		}
	}
})

test('the card adds the job and outage phone the operator keeps, read-only (REQ-COU-005)', () => {
	const ownCard = {
		fields: [
			{ key: 'name', value: 'Fatima', source: 'organisation', readOnly: true },
			{
				key: 'email',
				value: 'f@example.org',
				source: 'organisation',
				readOnly: true,
			},
			{ key: 'job', value: ' Beheerder ', source: 'contact', readOnly: true },
			{ key: 'outagePhone', value: '', source: 'contact', readOnly: true },
		],
	}
	assert.deepEqual(contactFields(ownCard), [{ key: 'job', value: 'Beheerder' }])
	assert.deepEqual(contactFields(null), [])
	assert.deepEqual(contactFields({ fields: 'x' }), [])
	const vue = read('src/site/widgets/nlOwnAccount/NlOwnAccount.vue')
	assert.match(vue, /fetchOwnCard/)
	assert.match(
		read('src/shared/portalApi.js'),
		/async fetchOwnCard\(\)[\s\S]*?\/team\/me/,
	)
	for (const lang of ['nl', 'en', 'fr', 'de']) {
		assert.ok(strings[lang].Job, lang)
		assert.ok(strings[lang]['Phone for outages'], lang)
		assert.ok(
			strings[lang][
				'Kept by your contact at the operator. Ask them to change it.'
			],
			lang,
		)
	}
})
