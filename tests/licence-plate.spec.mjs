#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// licence-plate.spec.mjs: a six-character plate is shown with dashes where the
// plate format puts them, and anything that is not a recognisable plate is
// shown as the visitor typed it.
//
// Usage:
//   node --test tests/licence-plate.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { plateWithDashes } from '../src/site/lib/licencePlate.js'

test('the six paired shapes are cut into pairs, upper-cased', () => {
	const cases = {
		ab12cd: 'AB-12-CD',
		'12ab34': '12-AB-34',
		ab1234: 'AB-12-34',
		'1234ab': '12-34-AB',
		abcd12: 'AB-CD-12',
		'12abcd': '12-AB-CD',
	}
	for (const [typed, shown] of Object.entries(cases)) {
		assert.equal(plateWithDashes(typed), shown, typed)
	}
})

test('spaces and dashes the visitor typed do not matter', () => {
	assert.equal(plateWithDashes('ab 12 cd'), 'AB-12-CD')
	assert.equal(plateWithDashes('AB-12-CD'), 'AB-12-CD')
	assert.equal(plateWithDashes(' 12 - ab - 34 '), '12-AB-34')
})

test('a shape that is not paired is cut at the letter and digit runs when there are three', () => {
	assert.equal(plateWithDashes('a123bc'), 'A-123-BC')
	assert.equal(plateWithDashes('ab123c'), 'AB-123-C')
})

test('a plate with one run or more than three runs is shown as typed', () => {
	assert.equal(plateWithDashes('abcdef'), 'abcdef')
	assert.equal(plateWithDashes('1a2b3c'), '1a2b3c')
})

test('a value that is not six letters and digits is shown as typed', () => {
	assert.equal(plateWithDashes('ab12c'), 'ab12c')
	assert.equal(plateWithDashes('ab12cde'), 'ab12cde')
	assert.equal(plateWithDashes('ab!2cd'), 'ab!2cd')
	assert.equal(plateWithDashes(''), '')
})
