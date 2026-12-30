/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The apps block may draw as the table of board conduction/PtEnvironment,
 * with an action per app chosen by the app's state
 * (openspec/changes/environment-apps-table).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import strings from '../src/site/components/mijn/strings.js'
import { appItems, appKind, rowAction } from '../src/site/widgets/nlOwnApps/apps.js'

const tr = (key) => key

test('each app row names the kind of its state', () => {
	const items = appItems(
		[
			{
				appId: 'dossiq',
				installedVersion: '2.4.1',
				availableVersionState: 'update',
				state: 'planned',
			},
			{ appId: 'portaliq', installedVersion: '1.3.0', state: 'trial' },
			{
				appId: 'filinq',
				installedVersion: '1.8.2',
				availableVersion: '1.9.0',
				availableVersionState: 'update',
			},
			{
				appId: 'integriq',
				installedVersion: '1.2.3',
				availableVersionState: 'current',
			},
			{
				appId: 'x',
				installedVersion: '1.0',
				availableVersionState: 'unreadable',
			},
		],
		tr,
		(value) => value,
	)
	assert.deepEqual(
		items.map((item) => item.kind),
		['planned', 'trial', 'update', 'current', ''],
	)
	assert.equal(
		appKind({ state: 'planned', availableVersionState: 'current' }),
		'planned',
		'a planned update wins over the version state',
	)
})

test('a row action is the one authored for its kind, else the default', () => {
	const actions = [
		{
			kind: 'planned',
			label: 'See the plan',
			labels: { nl: 'Bekijk het plan' },
			href: '/mijn/stackiq/clientMaintenance',
		},
		{
			kind: 'update',
			label: 'Plan the update',
			labels: { nl: 'Plan de update' },
			href: '/tickets/nieuw',
		},
		{
			kind: 'default',
			label: 'Details',
			href: '/mijn/stackiq/clientEnvironments',
		},
	]
	assert.deepEqual(
		[
			rowAction(actions, { kind: 'planned', language: 'nl' })?.label,
			rowAction(actions, { kind: 'update', language: 'en' })?.label,
			rowAction(actions, { kind: 'current', language: 'nl' })?.label,
			rowAction(actions, { kind: '', language: 'nl' })?.label,
		],
		['Bekijk het plan', 'Plan the update', 'Details', 'Details'],
	)
	assert.equal(
		rowAction(actions, { kind: 'planned', language: 'nl' }).href.endsWith(
			'/mijn/stackiq/clientMaintenance',
		),
		true,
	)
	assert.equal(
		rowAction([actions[1]], { kind: 'current', language: 'nl' }),
		null,
		'no action for a kind without one and no default',
	)
	assert.equal(
		rowAction(
			[{ kind: 'update', label: 'Plan', href: 'https://elsewhere.example' }],
			{ kind: 'update', language: 'nl' },
		),
		null,
		'an address outside the site is not an action',
	)
	assert.equal(rowAction(null, { kind: 'update', language: 'nl' }), null)
})

test('the table draws the board columns and the action column only when an app has an action', () => {
	const vue = readFileSync(
		new URL('../src/site/widgets/nlOwnApps/NlOwnApps.vue', import.meta.url),
		'utf8',
	)
	for (const header of ['App', 'Version', 'Available', 'State', 'Use', 'Action']) {
		assert.match(
			vue,
			new RegExp(`tr\\('${header}'\\)`),
			`the table has the ${header} column`,
		)
	}
	assert.match(
		vue,
		/v-if="hasActions"/,
		'the action column depends on an action being there',
	)
	assert.match(
		vue,
		/overflow-x: auto/,
		'a narrow screen scrolls the table inside its card',
	)
})

test('the table headers read in Dutch as the board', () => {
	assert.deepEqual(
		['App', 'Version', 'Available', 'State', 'Use', 'Action'].map(
			(key) => strings.nl[key],
		),
		['App', 'Versie', 'Beschikbaar', 'Status', 'Gebruik', 'Actie'],
	)
	for (const language of ['en', 'fr', 'de']) {
		for (const key of [
			'App',
			'Version',
			'Available',
			'State',
			'Use',
			'Action',
		]) {
			assert.equal(
				typeof strings[language][key],
				'string',
				`${language} has ${key}`,
			)
		}
	}
})

test('the table sizes its columns to their content and scrolls inside its card', () => {
	const vue = readFileSync(
		new URL('../src/site/widgets/nlOwnApps/NlOwnApps.vue', import.meta.url),
		'utf8',
	)
	const style = vue.slice(vue.indexOf('<style'))
	// The site's reset fixes every table's layout, which ran a long name or
	// state into the next column (portaliq#5242, board conduction/PtEnvironment).
	assert.match(style, /\.pq-apps-table \{[^}]*table-layout: auto;/)
	// As a grid item the widget must not grow the page past a 390 px screen.
	assert.match(style, /\.nl-own-apps--table \{[^}]*min-inline-size: 0;/)
	assert.match(style, /\.pq-apps__scroll \{[^}]*overflow-x: auto;/)
})

test('the table\'s line under its title reads in body text, not the card\'s mono', () => {
	const vue = readFileSync(
		new URL('../src/site/widgets/nlOwnApps/NlOwnApps.vue', import.meta.url),
		'utf8',
	)
	const style = vue.slice(vue.indexOf('<style'))
	assert.match(
		style,
		/\.nl-own-apps--table \.pq-apps__lede \{[^}]*font-family: var\(--nldesign-website-own-apps-table-lede-font-family, inherit\);/,
	)
})

test('the table overrides the base stylesheet fixed layout and scrolls inside its card', () => {
	const source = readFileSync(
		new URL('../src/site/widgets/nlOwnApps/NlOwnApps.vue', import.meta.url),
		'utf8',
	)
	assert.match(source, /\.pq-apps-table \{[^}]*table-layout: auto;/s)
	assert.match(source, /\.pq-apps__scroll \{[^}]*contain: inline-size;/s)
})
