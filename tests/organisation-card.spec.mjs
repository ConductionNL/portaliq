// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// example-site-mijn-kvk T03: the card "Je organisatie" on the overview is
// filled from the session's own claims, in the page language; a row without
// a value is left out and a card without any value is not drawn.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-show-the-signed-in-companys-facts-on-the-overview-req-exs-kvk-002

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	organisationCardFor,
	overviewAsideFor,
} from '../src/site/components/mijn/greeting.js'

const site = JSON.parse(
	readFileSync(new URL('../lib/Settings/sites/mijn-kvk.json', import.meta.url)),
)
const card = site.portal.organisationCard

const fenna = {
	displayName: 'Fenna Roelofs',
	organisationName: 'Bakkerij De Gouden Korst',
	organisationFacts: {
		organisationName: 'Bakkerij De Gouden Korst',
		kvkNumber: '90012345',
		legalForm: 'Eenmanszaak',
		registeredOn: '2026-12-03',
	},
}

test('mijn-kvk fills Je organisatie from the account claims, in Dutch', () => {
	assert.deepEqual(organisationCardFor(card, fenna, 'nl'), {
		title: 'Je organisatie',
		rows: [
			{
				key: 'organisationName',
				label: 'Naam',
				value: 'Bakkerij De Gouden Korst',
			},
			{ key: 'kvkNumber', label: 'KVK-nummer', value: '90012345' },
			{ key: 'legalForm', label: 'Rechtsvorm', value: 'Eenmanszaak' },
		],
		note: 'Ingeschreven op 3 december 2026',
		aside: true,
		link: { label: 'Bekijken', route: '/mijn/details' },
	})
})

test('the card speaks the page language, en-GB through en', () => {
	const english = organisationCardFor(card, fenna, 'en-GB')
	assert.equal(english.title, 'Your organisation')
	assert.deepEqual(
		english.rows.map((row) => row.label),
		['Name', 'KVK number', 'Legal form'],
	)
	assert.equal(english.note, 'Registered on 3 December 2026')
	// Without the fact the note is left out.
	assert.equal(organisationCardFor(card, { ...fenna, organisationFacts: { kvkNumber: '90012345' } }, 'nl').note, '')
})

test('a person who signs in for no company sees no card', () => {
	assert.equal(organisationCardFor(card, { displayName: 'Sanne' }, 'nl'), null)
	assert.equal(organisationCardFor(card, null, 'nl'), null)
	assert.equal(organisationCardFor(null, fenna, 'nl'), null)
	assert.equal(
		organisationCardFor({ title: '', rows: card.rows }, fenna, 'nl'),
		null,
	)
})

test('the organisation name alone, without other claims, still fills its row', () => {
	const only = organisationCardFor(
		card,
		{ organisationName: 'Groenwerk Van Dijk & Zn. VOF' },
		'nl',
	)
	assert.deepEqual(only.rows, [
		{
			key: 'organisationName',
			label: 'Naam',
			value: 'Groenwerk Van Dijk & Zn. VOF',
		},
	])
})

test('mijn-kvk offers the board PtOverview buttons beside the greeting', () => {
	assert.deepEqual(
		site.portal.greetingActions.map((action) => action.label),
		['Wijziging doorgeven', 'Uittreksel bestellen'],
	)
})

// overview-facts-check-and-aside (board kvk/PtHome): the facts check carries
// a change link per row, the side blocks come in the page language.
test('mijn-kvk asks the company to check its facts, each with a change link', () => {
	const withAddress = {
		...fenna,
		organisationFacts: { ...fenna.organisationFacts, address: 'Broodmarkt 12, 3811 KX Amersfoort' },
	}
	const check = organisationCardFor(site.portal.factsCheck, withAddress, 'nl')
	assert.equal(organisationCardFor(site.portal.factsCheck, fenna, 'nl'), null)
	assert.equal(check.title, 'Klopt je inschrijving nog?')
	assert.equal(check.aside, undefined)
	assert.deepEqual(check.link, { label: 'Al je gegevens', route: '/mijn/details' })
	assert.match(check.intro, /^Wat in het Handelsregister staat, geldt\./)
	assert.deepEqual(check.rows, [
		{
			key: 'address',
			label: 'Vestiging',
			value: 'Broodmarkt 12, 3811 KX Amersfoort',
			change: { label: 'Wijzigen', route: '/verhuizing-doorgeven' },
		},
	])
	assert.equal(
		organisationCardFor(site.portal.factsCheck, withAddress, 'en').link.label,
		'All your details',
	)
})

test('the side blocks speak the page language and keep only an in-site link', () => {
	const nl = overviewAsideFor(site.portal.overviewAside, 'nl')
	assert.deepEqual(
		nl.map((b) => [b.title, b.tone, b.route, b.icon]),
		[
			['Zo herken je KVK', 'tint', '/', 'ShieldCheck'],
			['Hulp nodig?', '', '/mijn/cases', ''],
		],
	)
	assert.equal(overviewAsideFor(site.portal.overviewAside, 'en-GB')[1].label, 'Ask a question on your case')
	assert.deepEqual(
		overviewAsideFor([{ title: 'x', text: '' }, { title: 'Y', text: 'z', link: { label: 'Go', route: 'https://elsewhere' } }], 'nl'),
		[{ title: 'Y', text: 'z', label: '', route: '', tone: '', icon: '' }],
	)
	assert.equal(overviewAsideFor([{ title: 'T', text: 'x', icon: 'bad icon' }], 'nl')[0].icon, '')
	assert.equal(overviewAsideFor([{ title: 'T', text: 'x', icon: ['ShieldCheck'] }], 'nl')[0].icon, '')
	assert.deepEqual(overviewAsideFor(null, 'nl'), [])
})
