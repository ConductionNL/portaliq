#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// mijn-commonground-figures-against.spec.mjs: the mijn-commonground overview
// measures its Gebruikers and Opslag figures against the client's active
// subscription in shillinq (board commonground/PtStart: "8 licenties vrij",
// "van 2 TB", "Bijna vol").
//
// Usage:
//   node --test tests/mijn-commonground-figures-against.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { figureShownOf, figuresIn } from '../src/site/components/mijn/figures.js'

const site = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
		'utf8',
	),
)
const figures = site.portal.overview.find(
	(block) => block.type === 'figures',
).figures
const TB = 1000 ** 4

function shownOf(key, rowsBySource, locale = 'nl') {
	const figure = figuresIn(
		figures.filter((entry) => entry.key === key),
		locale,
	)[0]
	return figureShownOf(figure, { rowsBySource, locale })
}

const rows = {
	'stackiq:clientEnvironments': [{ usersTotal: 412, storageUsedBytes: 1.84 * TB }],
	'shillinq:subscriptions': [
		{ status: 'active', contractedSeats: 420, contractedStorageBytes: 2 * TB },
		{ status: 'ended', contractedSeats: 100, contractedStorageBytes: 1 * TB },
	],
}

test('Gebruikers names the licences still free on the active subscription', () => {
	assert.equal(shownOf('users', rows).note, 'gebruikers, 8 licenties vrij')
	assert.equal(shownOf('users', rows, 'en').note, 'users, 8 licences free')
})

test('Opslag reads against the contracted storage and is almost full past 90%', () => {
	const shown = shownOf('storage', rows)
	assert.equal(shown.value, '92%')
	assert.equal(shown.note, 'van 2 TB opslag in gebruik')
	assert.equal(shownOf('storage', rows, 'en').note, 'of 2 TB storage in use')
	assert.equal(shown.state, 'Bijna vol')
	assert.equal(shown.stateTone, 'warn')
})

test('without a subscription both figures keep their plain note', () => {
	const none = { 'stackiq:clientEnvironments': rows['stackiq:clientEnvironments'] }
	assert.equal(shownOf('users', none).note, 'gebruikers')
	assert.equal(shownOf('storage', none).note, 'opslag in gebruik')
})
