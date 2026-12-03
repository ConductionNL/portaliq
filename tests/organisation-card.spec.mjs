// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// example-site-mijn-kvk T03: the card "Je organisatie" on the overview is
// filled from the session's own claims, in the page language; a row without
// a value is left out and a card without any value is not drawn.
//
// @spec openspec/changes/example-site-mijn-kvk/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-show-the-signed-in-companys-facts-on-the-overview-req-exs-kvk-002

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { organisationCardFor } from '../src/site/components/mijn/greeting.js'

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
		note: 'Gegevens uit het Handelsregister.',
	})
})

test('the card speaks the page language, en-GB through en', () => {
	const english = organisationCardFor(card, fenna, 'en-GB')
	assert.equal(english.title, 'Your organisation')
	assert.deepEqual(
		english.rows.map((row) => row.label),
		['Name', 'KVK number', 'Legal form'],
	)
	assert.equal(english.note, 'Details from the Business Register.')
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
