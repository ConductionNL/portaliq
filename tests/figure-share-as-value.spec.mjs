#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// figure-share-as-value.spec.mjs: a figure measured against a second source
// may show its share of it as its value (figure-share-as-value, board
// commonground/PtStart: Opslag reads "92%" in place of "1,84 TB").
//
// Usage:
//   node --test tests/figure-share-as-value.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	figureShownOf,
	figuresIn,
	shareText,
} from '../src/site/components/mijn/figures.js'

const TB = 1000 ** 4

const storage = {
	key: 'storage',
	label: 'Opslag',
	empty: 'Nog niet bekend',
	note: 'opslag in gebruik',
	noteFrom: 'van {against} opslag in gebruik',
	shareAsValue: true,
	stateRules: [{ from: 90, share: true, state: 'Bijna vol', tone: 'warn' }],
	source: {
		app: 'stackiq',
		collection: 'environments',
		field: 'storageUsedBytes',
		format: 'bytes',
	},
	against: {
		app: 'shillinq',
		collection: 'subscriptions',
		field: 'storageBytes',
		format: 'bytes',
	},
}

function shownOf(figure, rowsBySource, locale = 'nl') {
	return figureShownOf(figuresIn([figure], locale)[0], { rowsBySource, locale })
}

const rows = {
	'stackiq:environments': [{ storageUsedBytes: 1.84 * TB }],
	'shillinq:subscriptions': [{ storageBytes: 2 * TB }],
}

test('the figure shows its share of what it is measured against as a whole percentage', () => {
	const shown = shownOf(storage, rows)
	assert.equal(shown.value, '92%')
	assert.equal(shown.note, 'van 2 TB opslag in gebruik')
	assert.equal(shown.state, 'Bijna vol')
})

test('until the other value is known the figure keeps its own value', () => {
	const shown = shownOf(storage, {
		'stackiq:environments': rows['stackiq:environments'],
	})
	assert.equal(shown.value, '1,84 TB')
	assert.equal(shown.note, 'opslag in gebruik')
})

test('a zero to measure against keeps the own value', () => {
	const shown = shownOf(storage, {
		...rows,
		'shillinq:subscriptions': [{ storageBytes: 0 }],
	})
	assert.equal(shown.value, '1,84 TB')
})

test('without the option the figure keeps its own value', () => {
	const { shareAsValue, ...plain } = storage
	assert.equal(shareAsValue, true)
	assert.equal(shownOf(plain, rows).value, '1,84 TB')
})

test('the option needs an against source', () => {
	const { against, ...alone } = storage
	assert.ok(against)
	assert.equal(figuresIn([alone], 'nl')[0].shareAsValue, undefined)
})

test('the percentage follows the page language and rounds to a whole number', () => {
	assert.equal(shareText(91.6, 'nl'), '92%')
	assert.equal(shareText(1234.4, 'en'), '1,234%')
	assert.equal(shareText(1234.4, 'nl'), '1.234%')
})
