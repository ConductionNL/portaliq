// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The access details page of mijn-commonground carries the two buttons of
// board commonground/PtCredentials beside its title, in both languages, and
// each opens a page of the site.
//
// @spec openspec/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { headActions } from '../src/site/lib/pageHead.js'

const site = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
		'utf8',
	),
)
const head = site.portal.pageHeads['keepiq:credentialHandovers']

test('the head holds the rotation and the ready buttons in Dutch', () => {
	const buttons = headActions(head.actions, 'nl')
	assert.deepEqual(
		buttons.map((one) => one.label),
		['Rotatie aanvragen', 'Bekijk wat klaarstaat'],
	)
	assert.deepEqual(
		buttons.map((one) => one.tone),
		['secondary', 'primary'],
	)
})

test('the same buttons read in English', () => {
	const buttons = headActions(head.actions, 'en')
	assert.deepEqual(
		buttons.map((one) => one.label),
		['Ask for a rotation', 'View what is ready'],
	)
})

test('the rotation button opens a page of the site and the ready button opens the ready row', () => {
	const [rotation, ready] = headActions(head.actions, 'nl')
	assert.equal(rotation.action, '')
	assert.match(rotation.route, /^\/mijn\/\w+\/\w+$/)
	assert.equal(ready.action, 'revealCredential')
})
