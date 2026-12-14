#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// greeting-band.spec.mjs: the eyebrow of a declared greeting band
// (portal-declared-overview): in the page language, filled from the
// session's company claims, and absent rather than half.
//
// Usage:
//   node --test tests/greeting-band.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { greetingEyebrowFor } from '../src/site/components/mijn/greeting.js'

const session = { organisationName: 'Gemeente Zuiddrecht' }

test('the eyebrow names the company the account signs in for', () => {
	assert.equal(
		greetingEyebrowFor({ eyebrow: '{organisationName}' }, session, 'nl'),
		'Gemeente Zuiddrecht',
	)
})

test('the eyebrow follows the page language, then its base language', () => {
	const block = {
		eyebrow: 'Klant: {organisationName}',
		eyebrows: { en: 'Client: {organisationName}' },
	}
	assert.equal(greetingEyebrowFor(block, session, 'en-GB'), 'Client: Gemeente Zuiddrecht')
	assert.equal(greetingEyebrowFor(block, session, 'nl'), 'Klant: Gemeente Zuiddrecht')
})

test('a placeholder without a value draws no eyebrow at all', () => {
	assert.equal(greetingEyebrowFor({ eyebrow: '{organisationName}' }, {}, 'nl'), '')
	assert.equal(greetingEyebrowFor({}, session, 'nl'), '')
	assert.equal(greetingEyebrowFor(null, null, 'nl'), '')
})
