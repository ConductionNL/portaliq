// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtHome "Je omgeving": the apps of the client's environment
// as a card, the environment's line under the heading and one link beside it.
//
// @spec openspec/changes/environment-apps-card/specs/client-environment-status/spec.md#requirement-the-apps-block-may-draw-as-a-card-with-the-environment-line

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	appMark,
	cardLink,
	environmentLede,
	localText,
} from '../src/site/widgets/nlOwnApps/apps.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const rows = [
	{
		id: 'env-1',
		host: 'zuiddrecht.conduction.cloud',
		nextcloudVersion: '31.0.4',
		usersTotal: 212,
	},
	{
		id: 'env-2',
		host: 'test.zuiddrecht.conduction.cloud',
		nextcloudVersion: '32.0.0',
	},
]
const lede = {
	nl: '{host} · Nextcloud {nextcloudVersion} · {usersTotal} gebruikers',
	en: '{host} · Nextcloud {nextcloudVersion} · {usersTotal} users',
}

test('the line under the heading is filled from the environment in the page language', () => {
	assert.equal(
		environmentLede(rows, { lede, routeParam: '', language: 'nl' }),
		'zuiddrecht.conduction.cloud · Nextcloud 31.0.4 · 212 gebruikers',
	)
	assert.equal(
		environmentLede(rows, { lede, routeParam: '', language: 'en' }),
		'zuiddrecht.conduction.cloud · Nextcloud 31.0.4 · 212 users',
	)
})

test('a part whose field is empty is left out with its separator; no row, no line', () => {
	assert.equal(
		environmentLede(rows, { lede, routeParam: 'env-2', language: 'nl' }),
		'test.zuiddrecht.conduction.cloud · Nextcloud 32.0.0',
	)
	assert.equal(environmentLede([], { lede, routeParam: '', language: 'nl' }), '')
	assert.equal(
		environmentLede(rows, { lede: '', routeParam: '', language: 'nl' }),
		'',
	)
})

test('the link beside the heading is a path in the site, in the page language', () => {
	const link = cardLink(
		{
			label: 'Alles over je omgeving',
			labels: { en: 'All about your environment' },
			href: '/mijn/stackiq/clientEnvironments',
		},
		'en',
	)
	assert.equal(link.label, 'All about your environment')
	assert.equal(link.route, '/mijn/stackiq/clientEnvironments')
	assert.equal(cardLink({ label: 'X', href: 'https://example.org' }, 'nl'), null)
	assert.equal(cardLink({ label: 'X', href: '//evil.example' }, 'nl'), null)
	assert.equal(cardLink({ href: '/mijn' }, 'nl'), null)
	assert.equal(cardLink(null, 'nl'), null)
})

test('an app reads as a two-letter mark; a text reads in the page language', () => {
	assert.equal(appMark('OpenRegister'), 'Op')
	assert.equal(appMark('  dossiq'), 'Do')
	assert.equal(appMark(''), '')
	assert.equal(localText({ nl: 'Hallo', en: 'Hello' }, 'en'), 'Hello')
	assert.equal(localText({ nl: 'Hallo' }, 'en'), 'Hallo')
	assert.equal(localText(' Hallo ', 'en'), 'Hallo')
})

test('mijn-conduction draws Je omgeving as the apps card, its hexagon from its own tokens', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const card = site.portal.overview.find(
		(block) => block.type === 'widget' && block.widget.widgetKey === 'nlOwnApps',
	)
	assert.equal(card.widget.props.display, 'card')
	assert.equal(card.widget.props.link.href, '/mijn/stackiq/clientEnvironments')
	assert.match(
		site.portal.tokens['--nldesign-website-own-apps-mark-clip-path'],
		/^polygon\(/,
	)
	assert.equal(
		site.portal.overview.some(
			(block) =>
				block.type === 'detail' && block.collection === 'clientEnvironments',
		),
		false,
	)
	// The hexagon is Conduction's: the component's own default is no clip.
	assert.match(
		read('src/site/widgets/nlOwnApps/NlOwnApps.vue'),
		/--nldesign-website-own-apps-mark-clip-path,\s*none/,
	)
	const commonground = JSON.parse(
		read('lib/Settings/sites/mijn-commonground.json'),
	)
	assert.equal(
		commonground.portal.tokens?.['--nldesign-website-own-apps-mark-clip-path'],
		undefined,
	)
})
