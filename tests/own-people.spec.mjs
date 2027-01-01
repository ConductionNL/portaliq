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
import { mijnTranslator } from '../src/site/components/mijn/translator.js'
import { metaOf } from '../src/site/widgets/nlOwnPeople/meta.js'
import {
	actionHref,
	contactLine,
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

test('the card keeps its heading and line, with a calm sentence, while the record names nobody', () => {
	const vue = read('src/site/widgets/nlOwnPeople/NlOwnPeople.vue')
	// The heading sits outside the people check, so an empty record never
	// leaves a blank card (board conduction/PtHome, empty states).
	assert.match(vue, /<template v-else-if="!loading">\s*<h2\s+v-if="label"/)
	assert.match(vue, /<ul v-else-if="people\.length > 0" class="pq-people">/)
	assert.match(
		vue,
		/v-else-if="empty\.trim\(\)"[\s\S]*data-testid="nl-own-people-empty"/,
	)
	assert.match(vue, /empty: \{ type: String, default: '' \}/)
})

test('the heading, the line and the empty sentence go through the page translator', () => {
	const vue = read('src/site/widgets/nlOwnPeople/NlOwnPeople.vue')
	assert.match(vue, /\{\{ tr\(label\) \}\}/)
	assert.match(vue, /\{\{ tr\(note\.trim\(\)\) \}\}/)
	assert.match(vue, /\{\{ tr\(empty\.trim\(\)\) \}\}/)
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const props = site.portal.overview.find(
		(entry) => entry.widget?.widgetKey === 'nlOwnPeople',
	).widget.props
	assert.ok(props.empty, 'mijn-conduction words the empty team')
	const english = site.portal.texts.en
	for (const words of [props.label, props.note, props.empty]) {
		assert.equal(typeof english[words], 'string', `"${words}" has English words`)
		assert.ok(
			words.length <= 80,
			'a plain widget prop keeps at most 80 characters',
		)
	}
})

test('a portal may draw the initials in its hexagon, the lead in the dark tone, and size the heading as a card', () => {
	const vue = read('src/site/widgets/nlOwnPeople/NlOwnPeople.vue')
	assert.match(vue, /'pq-people__initials--hex': mark === 'hex'/)
	assert.match(vue, /'pq-people__initials--lead':\s+mark === 'hex' && index === 0/)
	assert.match(vue, /default: 'round'/)
	assert.match(vue, /'pq-people__title--card': titleSize === 'card'/)
	assert.match(
		vue,
		/\.pq-people__initials--hex \{[^}]*clip-path: var\(--nldesign-website-house-mark-clip-path, none\)/,
	)
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const props = site.portal.overview.find(
		(entry) => entry.widget?.widgetKey === 'nlOwnPeople',
	).widget.props
	assert.equal(props.mark, 'hex')
	assert.equal(props.titleSize, 'card')
	const commonground = read('lib/Settings/sites/mijn-commonground.json')
	assert.doesNotMatch(
		commonground,
		/"mark": "hex"/,
		'the hexagon is Conduction only',
	)
})

// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-people-block-may-draw-its-first-person-as-one-line
test('the line display draws the first person in the authored sentence', () => {
	const people = peopleOf({
		portalTeam: [
			{ name: 'Joris Bakker', role: 'Je aanspreekpunt' },
			{ name: 'Fenna Smit' },
		],
	})
	const nl = mijnTranslator((key) => key, 'nl')
	assert.deepEqual(contactLine(people, '{name} is je aanspreekpunt', nl), {
		initials: 'JB',
		text: 'Joris Bakker is je aanspreekpunt',
	})
	const en = mijnTranslator(
		(key) =>
			key === '{name} is je aanspreekpunt' ? '{name} is your contact' : key,
		'en',
	)
	assert.equal(
		contactLine(people, '{name} is je aanspreekpunt', en).text,
		'Joris Bakker is your contact',
		'the portal words give the sentence another language',
	)
	assert.equal(contactLine(people, '', nl).text, 'Joris Bakker')
	assert.equal(contactLine([], '{name} is je aanspreekpunt', nl), null)
})

test('mijn-commonground draws its contact as one line under a diamond mark', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const block = site.portal.overview.find(
		(entry) => entry.widget?.widgetKey === 'nlOwnPeople',
	)
	assert.equal(block.widget.props.display, 'line')
	assert.equal(block.widget.props.sentence, '{name} is je aanspreekpunt')
	assert.equal(
		site.portal.texts.en['{name} is je aanspreekpunt'],
		'{name} is your contact',
	)
	assert.match(
		site.portal.tokens['--nldesign-website-own-people-initials-clip-path'],
		/^polygon\(/,
	)
	const vue = read('src/site/widgets/nlOwnPeople/NlOwnPeople.vue')
	assert.match(vue, /--nldesign-website-own-people-initials-clip-path, none/)
})

// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-people-block-may-take-the-portals-own-marks-and-sizes
test('mijn-conduction draws its team as board conduction/PtHome draws it', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const tokens = site.portal.tokens
	const hexagon = 'polygon(50% 0, 100% 25%, 100% 75%, 50% 100%, 0 75%, 0 25%)'
	assert.equal(tokens['--nldesign-website-own-people-initials-clip-path'], hexagon)
	assert.equal(tokens['--nldesign-website-own-people-initials-size'], '36px')
	assert.equal(tokens['--nldesign-website-own-people-initials-block-size'], '41px')
	assert.equal(
		tokens['--nldesign-website-own-people-lead-initials-background'],
		'#21468b',
	)
	assert.equal(
		tokens['--nldesign-website-own-people-initials-background'],
		'#dce3f0',
	)
	assert.equal(tokens['--nldesign-website-own-people-title-font-size'], '16px')
	assert.equal(tokens['--nldesign-website-own-people-note-mark-display'], 'block')
	assert.equal(
		tokens['--nldesign-website-own-people-note-mark-clip-path'],
		hexagon,
	)
})

test('without the portal tokens the people block keeps its plain look', () => {
	const vue = read('src/site/widgets/nlOwnPeople/NlOwnPeople.vue')
	const style = vue.slice(vue.indexOf('<style'))
	// The heading falls back to the theme's level-2 heading.
	assert.match(
		style,
		/--nldesign-website-own-people-title-font-size,\s*var\(--utrecht-heading-2-font-size\)/,
	)
	// The mark is square unless a block size is given, and the lead mark
	// falls back to the ordinary mark's colours.
	assert.match(
		style,
		/--nldesign-website-own-people-initials-block-size,\s*var\(--nldesign-website-own-people-initials-size, 2\.25rem\)/,
	)
	assert.match(
		style,
		/\.pq-people__row:first-child \.pq-people__initials[\s\S]*?--nldesign-website-own-people-lead-initials-background,\s*var\(\s*--nldesign-website-own-people-initials-background/,
	)
	// The note's rule and mark stay off by default.
	assert.match(style, /--nldesign-website-own-people-note-border, none/)
	assert.match(style, /--nldesign-website-own-people-note-mark-display, none/)
})

// @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-who-helps-them-req-csp-010
test('the overview names the contact with his hours and how to reach him (REQ-CSP-010)', () => {
	const people = peopleOf({
		name: 'Gemeente Noorderwaard',
		portalTeam: [
			{
				name: 'Joris Bakker',
				role: 'Je aanspreekpunt',
				actionLabel: 'Nieuw ticket',
				actionHref: '/tickets/nieuw',
			},
		],
	})
	assert.equal(people[0].actionLabel, 'Nieuw ticket')
	assert.equal(people[0].href, '/tickets/nieuw')

	const commonground = JSON.parse(
		read('lib/Settings/sites/mijn-commonground.json'),
	)
	const contact = commonground.portal.overview.find(
		(entry) => entry.widget?.widgetKey === 'nlOwnPeople',
	).widget.props
	const nl = mijnTranslator((key) => key, 'nl')
	assert.equal(
		contactLine(people, contact.sentence, nl).text,
		'Joris Bakker is je aanspreekpunt',
		'Sanne reads his name',
	)
	assert.match(contact.note, /8 tot 18 uur/, 'and his hours')
	assert.match(contact.note, /ticket/, 'and how to reach him')
	assert.equal(
		contact.collection,
		'clientOrganisation',
		'from her own organisation only',
	)

	const conduction = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const team = conduction.portal.overview.find(
		(entry) => entry.widget?.widgetKey === 'nlOwnPeople',
	).widget.props
	assert.equal(team.label, 'Je team bij Conduction')
	assert.match(team.note, /8:30 tot 17:30/)
	assert.equal(team.field, 'portalTeam')
})
