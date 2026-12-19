// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The own-people block (board conduction/PtHome "Je team bij Conduction"):
// the people a list field of one of the visitor's own records names, each
// with initials, a role and one action, and a line under the list.
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-an-own-record-may-name-its-people-each-with-a-role-and-one-action

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { metaOf } from '../src/site/widgets/nlOwnPeople/meta.js'
import {
	actionHref,
	noteIn,
	peopleOf,
} from '../src/site/widgets/nlOwnPeople/people.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const client = {
	name: 'Gemeente Zuiddrecht',
	portalTeam: [
		{
			name: 'Noor de Vries',
			role: 'Je consultant',
			actionLabel: 'Plan een gesprek',
			actionHref: '/aanvragen',
		},
		{ name: 'Fenna Smit', role: 'Accountmanager' },
		{
			name: 'Conduction support',
			role: 'Eerste lijn',
			actionLabel: 'Nieuw ticket',
			actionHref: 'javascript:alert(1)',
		},
		{ role: 'Zonder naam' },
	],
}

test('the people are the named entries of the list field, in order', () => {
	const people = peopleOf(client)
	assert.deepEqual(
		people.map((person) => [person.name, person.initials, person.role]),
		[
			['Noor de Vries', 'NV', 'Je consultant'],
			['Fenna Smit', 'FS', 'Accountmanager'],
			['Conduction support', 'CS', 'Eerste lijn'],
		],
	)
	assert.equal(people[0].actionLabel, 'Plan een gesprek')
	assert.equal(people[0].href, '/aanvragen')
})

test('an action shows only with its words and a safe address', () => {
	const people = peopleOf(client)
	assert.equal(people[1].actionLabel, '')
	assert.equal(people[2].actionLabel, '', 'a javascript: address is dropped')
	assert.equal(
		actionHref('mailto:support@conduction.nl'),
		'mailto:support@conduction.nl',
	)
	assert.equal(actionHref('tel:+31853036840'), 'tel:+31853036840')
	assert.equal(
		actionHref('https://www.conduction.nl/support/'),
		'https://www.conduction.nl/support/',
	)
	assert.equal(actionHref('//evil.example'), '')
	assert.equal(actionHref(null), '')
})

test('another field may name the people; no record names none', () => {
	assert.deepEqual(
		peopleOf({ contacts: [{ name: 'Bram Koster' }] }, 'contacts').map(
			(person) => person.name,
		),
		['Bram Koster'],
	)
	assert.deepEqual(peopleOf(null), [])
	assert.deepEqual(peopleOf({ portalTeam: 'Noor' }), [])
})

test('the line under the list is in the page language', () => {
	assert.equal(
		noteIn('Support bereikbaar.', { en: 'Support reachable.' }, 'en-GB'),
		'Support reachable.',
	)
	assert.equal(
		noteIn('Support bereikbaar.', { en: 'Support reachable.' }, 'nl'),
		'Support bereikbaar.',
	)
	assert.equal(noteIn('', null, 'nl'), '')
})

test('the widget is registered, signed-in only, and reads its own rows', () => {
	assert.equal(metaOf.key, 'nlOwnPeople')
	assert.equal(metaOf.scope, 'signedIn')
	assert.match(read('src/site/widgets/index.js'), /nlOwnPeople: ownPeopleMeta/)
	assert.match(read('src/site/widgets/loaders.js'), /nlOwnPeople: \(\) => import/)
	assert.match(read('src/site/widgets/coverage.js'), /key: 'nlOwnPeople'/)
	const vue = read('src/site/widgets/nlOwnPeople/NlOwnPeople.vue')
	assert.match(vue, /mixins: \[ownRows\]/)
	assert.match(vue, /SignInPrompt v-if="!signedIn"/)
})

test('mijn-conduction places the team in the overview aside', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const block = site.portal.overview.find(
		(entry) =>
			entry.type === 'widget' && entry.widget?.widgetKey === 'nlOwnPeople',
	)
	assert.ok(block, 'the overview holds the team block')
	assert.equal(block.place, 'aside')
	assert.equal(block.widget.props.app, 'pipelinq')
	assert.equal(block.widget.props.collection, 'clientOrganisation')
	assert.equal(block.widget.props.field, 'portalTeam')
	assert.equal(block.widget.props.label, 'Je team bij Conduction')
})
