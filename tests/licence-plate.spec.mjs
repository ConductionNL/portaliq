#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// licence-plate.spec.mjs: a six-character Dutch plate is written with its
// dashes; anything that is not a six-character plate is left as it was.
//
// Usage:
//   node --test tests/licence-plate.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { plateWithDashes } from '../src/site/lib/licencePlate.js'

test('the six paired shapes are cut into pairs', () => {
	assert.equal(plateWithDashes('AB1234'), 'AB-12-34')
	assert.equal(plateWithDashes('1234AB'), '12-34-AB')
	assert.equal(plateWithDashes('12AB34'), '12-AB-34')
	assert.equal(plateWithDashes('AB12CD'), 'AB-12-CD')
	assert.equal(plateWithDashes('ABCD12'), 'AB-CD-12')
	assert.equal(plateWithDashes('12ABCD'), '12-AB-CD')
})

test('spaces and dashes in the input are ignored and letters are upper-cased', () => {
	assert.equal(plateWithDashes('ab 12 34'), 'AB-12-34')
	assert.equal(plateWithDashes('12-ab-34'), '12-AB-34')
	assert.equal(plateWithDashes('AB-12-34'), 'AB-12-34')
})

test('another shape with three runs of letters and digits is cut at the runs', () => {
	assert.equal(plateWithDashes('A12BCD'), 'A-12-BCD')
})

test('a value that is not six letters and digits is returned unchanged', () => {
	assert.equal(plateWithDashes('AB123'), 'AB123')
	assert.equal(plateWithDashes('AB12345'), 'AB12345')
	assert.equal(plateWithDashes('AB 12 3$'), 'AB 12 3$')
	assert.equal(plateWithDashes(''), '')
})

test('a six-character code that does not split into exactly three runs is returned unchanged', () => {
	assert.equal(plateWithDashes('ABCDEF'), 'ABCDEF')
	assert.equal(plateWithDashes('123456'), '123456')
	assert.equal(plateWithDashes('A1B2C3'), 'A1B2C3')
	assert.equal(plateWithDashes('123ABC'), '123ABC')
})
