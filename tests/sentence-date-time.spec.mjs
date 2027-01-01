// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A row's sub-line sentence that names a date-time field with ':time' reads the day and the
// time ("Fatima el Idrissi · 12 december 09:48"); a plain date stays a day.
//
// @spec openspec/changes/sentence-date-time/specs/portal-contribution-contract/spec.md#requirement-a-rows-sub-line-may-name-the-time-of-day-of-a-date-time

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { subtitleOf } from '../src/site/components/mijn/displays.js'

const now = new Date(2026, 11, 28, 10, 0, 0)
const block = { subtitleTemplate: '{revealedByName} · {revealedAt:time}' }

test('a date-time place shows its day and its time', () => {
	const row = { revealedByName: 'Fatima el Idrissi', revealedAt: '2026-12-12T09:48:12' }
	assert.equal(subtitleOf(row, block, null, 'nl', now), 'Fatima el Idrissi · 12 december 09:48')
	assert.equal(subtitleOf(row, block, null, 'en', now), 'Fatima el Idrissi · 12 December 09:48')
})

test('a plain place keeps reading a date-time as a day', () => {
	const row = { revealedByName: 'Fatima el Idrissi', revealedAt: '2026-12-12T09:48:12' }
	const plain = { subtitleTemplate: '{revealedByName} · {revealedAt}' }
	assert.equal(subtitleOf(row, plain, null, 'nl', now), 'Fatima el Idrissi · 12 december')
})

test('a date-only place stays a day', () => {
	const row = { revealedByName: 'Fatima el Idrissi', revealedAt: '2026-12-12' }
	assert.equal(subtitleOf(row, block, null, 'nl', now), 'Fatima el Idrissi · 12 december')
})

test('a date-time at midnight stays a day', () => {
	const row = { revealedByName: 'Joris', revealedAt: '2026-12-12T00:00:00' }
	assert.equal(subtitleOf(row, block, null, 'nl', now), 'Joris · 12 december')
})

test('a date-time in another year keeps its year before the time', () => {
	const row = { revealedByName: 'Joris', revealedAt: '2025-12-12T18:05:00' }
	assert.equal(subtitleOf(row, block, null, 'nl', now), 'Joris · 12 december 2025 18:05')
})
