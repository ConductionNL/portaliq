#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// own-facts-address.spec.mjs: a fact whose value is a postal address object
// reads as one line, so the invoices page can show the billing address.
//
// Usage:
//   node --test tests/own-facts-address.spec.mjs
//
// @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { factText } from '../src/site/widgets/nlOwnFacts/facts.js'

test('an address object reads as street, number, postcode and city', () => {
	assert.equal(
		factText({
			street: 'Lindelaan',
			houseNumber: '14',
			postcode: '3312 AB',
			city: 'Zuiddrecht',
			country: 'NL',
		}),
		'Lindelaan 14, 3312 AB Zuiddrecht',
	)
})

test('a partial address leaves out what is missing', () => {
	assert.equal(
		factText({ postcode: '3312 AB', city: 'Zuiddrecht' }),
		'3312 AB Zuiddrecht',
	)
	assert.equal(factText({ street: 'Lindelaan' }), 'Lindelaan')
})

test('an object with a name still reads by its name, and an empty one reads as nothing', () => {
	assert.equal(factText({ name: 'Acme', street: 'Lindelaan' }), 'Acme')
	assert.equal(factText({ country: 'NL' }), '')
	assert.equal(factText(null), '')
})

test('a house number stored as a number is kept', () => {
	assert.equal(
		factText({ street: 'Lindelaan', houseNumber: 14, city: 'Zuiddrecht' }),
		'Lindelaan 14, Zuiddrecht',
	)
})
