// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A field the page presets is filled in and not asked, on a one-page form and
// on every step of a stepped form (Mijn Conduction's /tickets/nieuw presets
// category Support on pipelinq's stepped createRequest).
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { askedFields } from '../src/site/components/forms/fields.js'

const shown = () => true

test('a preset field is not asked', () => {
	assert.deepEqual(
		askedFields(['type', 'title', 'description', 'category'], shown, {
			category: 'Support',
		}),
		['type', 'title', 'description'],
	)
})

test('a hidden field is not asked either, and the order stays', () => {
	assert.deepEqual(
		askedFields(['a', 'b', 'c'], (field) => field !== 'b', {}),
		['a', 'c'],
	)
})

test('no preset asks every shown field', () => {
	assert.deepEqual(askedFields(['a', 'b'], shown, undefined), ['a', 'b'])
	assert.deepEqual(askedFields(undefined, shown, {}), [])
})
