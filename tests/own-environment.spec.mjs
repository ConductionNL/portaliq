#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// own-environment.spec.mjs: which environment a resident's list shows (the
// route's, else the first row's), which rows belong to it, and how a date
// sorts when it is missing or unreadable.
//
// Usage:
//   node --test tests/own-environment.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { ofEnvironment, timeOrEarliest, wantedEnvironment } from '../src/site/widgets/ownEnvironment.js'

test('the route parameter decides the wanted environment', () => {
	assert.equal(wantedEnvironment([{ environment: 'a' }], 'b'), 'b')
	assert.equal(wantedEnvironment([], 42), '42')
})

test('without a route parameter the first row that names an environment decides', () => {
	assert.equal(wantedEnvironment([null, {}, { environment: 'west' }, { environment: 'east' }], ''), 'west')
	assert.equal(wantedEnvironment([{ environment: 'west' }], undefined), 'west')
})

test('with nothing to go on the wanted environment is empty', () => {
	assert.equal(wantedEnvironment([], ''), '')
	assert.equal(wantedEnvironment([{ title: 'x' }], null), '')
})

test('an empty wanted environment keeps every row, otherwise only its own', () => {
	assert.equal(ofEnvironment({ environment: 'a' }, ''), true)
	assert.equal(ofEnvironment({}, ''), true)
	assert.equal(ofEnvironment({ environment: 'a' }, 'a'), true)
	assert.equal(ofEnvironment({ environment: 'b' }, 'a'), false)
	assert.equal(ofEnvironment({}, 'a'), false)
})

test('a date string sorts by its time and anything else sorts before every date', () => {
	assert.equal(timeOrEarliest('2026-12-27T10:00:00Z'), Date.parse('2026-12-27T10:00:00Z'))
	assert.equal(timeOrEarliest('not a date'), -Infinity)
	assert.equal(timeOrEarliest(undefined), -Infinity)
	assert.equal(timeOrEarliest(1735000000000), -Infinity)
	assert.ok(timeOrEarliest('2000-01-01') > timeOrEarliest(null))
})
