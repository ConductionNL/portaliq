#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// detail-switches.spec.mjs: a detail card may draw a yes/no field as a switch
// that runs the collection's update action for the other state, and a field
// may carry a hint under its label. Board zuidwaard/PtAccount, Machtigingen en
// toestemmingen.
//
// Usage:
//   node --test tests/detail-switches.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { switchesOf } from '../src/site/pages/collections/pageBlocks.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const on = { id: 'photoOn', type: 'update', fields: ['photoConsent'], set: { photoConsent: true } }
const off = { id: 'photoOff', type: 'update', fields: ['photoConsent'], set: { photoConsent: false } }

test('a switch resolves to the update actions that set its field on and off', () => {
	const found = { collection: { fields: ['photoConsent', 'remoteConsent'] }, rowActions: [on, off] }
	const block = { switches: [{ field: 'photoConsent', on: 'photoOn', off: 'photoOff' }] }
	assert.deepEqual(switchesOf(block, found), [{ field: 'photoConsent', on, off }])
})

test('a switch whose actions do not set its field, or whose field is not shown, is left out', () => {
	const found = { collection: { fields: ['photoConsent'] }, rowActions: [on, off] }
	assert.deepEqual(switchesOf({ switches: [{ field: 'photoConsent', on: 'photoOff', off: 'photoOn' }] }, found), [], 'on must set true')
	assert.deepEqual(switchesOf({ switches: [{ field: 'remoteConsent', on: 'photoOn', off: 'photoOff' }] }, found), [], 'field not projected')
	assert.deepEqual(switchesOf({ switches: [{ field: 'photoConsent', on: 'photoOn', off: 'ghost' }] }, found), [], 'both actions needed')
	assert.deepEqual(switchesOf({}, found), [])
	const propose = { ...on, type: 'propose-change' }
	assert.deepEqual(switchesOf({ switches: [{ field: 'photoConsent', on: 'photoOn', off: 'photoOff' }] }, { ...found, rowActions: [propose, off] }), [], 'only update actions')
})

test('the card draws a switch with role switch and aria-checked, and the page runs the action', () => {
	const card = read('src/site/components/collections/DetailCard.vue')
	assert.match(card, /role="switch"/)
	assert.match(card, /:aria-checked="isOn\(entry\.field\) \? 'true' : 'false'"/)
	assert.match(card, /this\.\$emit\('switch', action, this\.detailRow/)
	assert.match(card, /return \(this\.detailRow \|\| \{\}\)\[field\] === true/, 'only true is on')
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /:switches="item\.switches \|\| \[\]"/)
	assert.match(page, /onRowAction\(item, action, row\)\.finally\(done\)/)
})

test('a field hint reads under its label', () => {
	const list = read('src/site/components/mijn/DescriptionList.vue')
	assert.match(list, /v-if="item\.hint"[\s\S]*<span class="pq-description-list__hint">\{\{ item\.hint \}\}<\/span>/)
	const card = read('src/site/components/collections/DetailCard.vue')
	assert.match(card, /hint: typeof configs\[field\.field\]\?\.hint === 'string'/)
})
