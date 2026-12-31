#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// day-and-minute.spec.mjs: a moment on the site shows the day and the time to
// the minute, never seconds, and the options cannot be changed by a caller.
//
// Usage:
//   node --test tests/day-and-minute.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { DAY_AND_MINUTE } from '../src/site/lib/dayAndMinute.js'

const moment = new Date('2026-12-27T10:05:42Z')

test('the options name the day and the minute and nothing finer', () => {
	assert.deepEqual({ ...DAY_AND_MINUTE }, {
		year: 'numeric',
		month: 'numeric',
		day: 'numeric',
		hour: '2-digit',
		minute: '2-digit',
	})
	assert.equal('second' in DAY_AND_MINUTE, false)
})

test('a moment formatted with them shows the minute and drops the seconds', () => {
	const text = moment.toLocaleString('en-GB', { ...DAY_AND_MINUTE, timeZone: 'UTC' })
	assert.equal(text, '27/12/2026, 10:05')
})

test('the options are frozen, so one page cannot change how another reads a date', () => {
	assert.equal(Object.isFrozen(DAY_AND_MINUTE), true)
	assert.throws(() => {
		'use strict'
		DAY_AND_MINUTE.second = '2-digit'
	}, TypeError)
})
