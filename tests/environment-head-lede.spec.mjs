// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Mijn Conduction's environment page fills its lede from the client's own
// environment, as board conduction/PtEnvironment draws it ("Nextcloud 31.0.4
// met zeven apps van Conduction. Gehost in Nederland, door Procolix.").

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { filledHead, pageHeadFor } from '../src/site/lib/pageHead.js'

const site = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
		'utf8',
	),
)
const heads = site.portal.pageHeads
const entry = { key: 'stackiq:clientEnvironments' }
const environment = { nextcloudVersion: '31.0.4', hostingParty: 'Procolix' }

test('the environment lede names the Nextcloud version and the host, in Dutch', () => {
	const head = pageHeadFor(heads, entry, 'nl')
	assert.deepEqual(
		head.rows.map((one) => `${one.app}:${one.collection}`),
		['stackiq:clientEnvironments'],
	)
	assert.equal(
		filledHead(head, [[environment]], 'nl').lede,
		'Nextcloud 31.0.4 met de apps van Conduction. Gehost in Nederland, door Procolix.',
	)
})

test('the environment lede names the Nextcloud version and the host, in English', () => {
	const head = pageHeadFor(heads, entry, 'en')
	assert.equal(
		filledHead(head, [[environment]], 'en').lede,
		'Nextcloud 31.0.4 with the apps of Conduction. Hosted in the Netherlands, by Procolix.',
	)
})

test('a sentence whose field is empty is left out, and no environment leaves the plain lede', () => {
	const head = pageHeadFor(heads, entry, 'nl')
	assert.equal(
		filledHead(head, [[{ hostingParty: 'Procolix' }]], 'nl').lede,
		'Gehost in Nederland, door Procolix.',
	)
	assert.equal(filledHead(head, [[]], 'nl').lede, '')
	assert.equal(
		head.lede,
		'Je Nextcloud met de apps van Conduction. Gehost in Nederland.',
	)
})

test('the environment head offers asking for an app, as the board draws it', () => {
	const head = pageHeadFor(heads, entry, 'nl')
	assert.deepEqual(head.actions, [
		{
			action: '',
			route: '/aanvragen',
			label: 'Vraag een app aan',
			tone: 'secondary',
			icon: 'Plus',
		},
	])
	assert.equal(pageHeadFor(heads, entry, 'en').actions[0].label, 'Ask for an app')
})
