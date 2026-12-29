#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// figure-measured-against.spec.mjs: a key figure may be measured against a
// second source (figure-measured-against, board commonground/PtStart): the
// storage in use "van 2 TB" with "Bijna vol" past 90% of it, the users with
// "8 licenties vrij" from the contracted seats.
//
// Usage:
//   node --test tests/figure-measured-against.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	againstOf,
	figureMeasureOf,
	figureShownOf,
	figuresIn,
	figureSources,
} from '../src/site/components/mijn/figures.js'

const storage = {
	key: 'storage',
	label: 'Opslag',
	note: 'opslag in gebruik',
	noteFrom: 'van {against}',
	noteFroms: { en: 'of {against}' },
	stateRules: [
		{ from: 90, share: true, state: 'Bijna vol', tone: 'warn' },
		{ state: 'Ruim genoeg', tone: 'ok' },
	],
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

const users = {
	key: 'users',
	label: 'Gebruikers',
	note: 'gebruikers',
	noteFrom: '{left} licenties vrij',
	source: { app: 'stackiq', collection: 'environments', field: 'usersTotal' },
	against: { app: 'shillinq', collection: 'subscriptions', field: 'seats' },
}

function shownOf(figure, rowsBySource, locale = 'nl') {
	return figureShownOf(figuresIn([figure], locale)[0], { rowsBySource, locale })
}

const TB = 1000 ** 4

test('the note names what the figure is measured against, in its format', () => {
	const shown = shownOf(storage, {
		'stackiq:environments': [{ storageUsedBytes: 0.5 * TB }],
		'shillinq:subscriptions': [{ storageBytes: 2 * TB }],
	})
	assert.equal(shown.note, 'van 2 TB')
	assert.equal(shown.state, 'Ruim genoeg')
})

test('a share rule holds the figure as a percentage of the other value', () => {
	const shown = shownOf(storage, {
		'stackiq:environments': [{ storageUsedBytes: 1.84 * TB }],
		'shillinq:subscriptions': [{ storageBytes: 2 * TB }],
	})
	assert.equal(shown.note, 'van 2 TB')
	assert.equal(shown.state, 'Bijna vol')
	assert.equal(shown.stateTone, 'warn')
})

test('{left} is what remains, never below zero', () => {
	const rows = (seats, used) => ({
		'stackiq:environments': [{ usersTotal: used }],
		'shillinq:subscriptions': [{ seats }],
	})
	assert.equal(shownOf(users, rows(420, 412)).note, '8 licenties vrij')
	assert.equal(shownOf(users, rows(400, 412)).note, '0 licenties vrij')
})

test('while the other source is unknown the plain note stands and no share rule holds', () => {
	const shown = shownOf(storage, {
		'stackiq:environments': [{ storageUsedBytes: 1.9 * TB }],
	})
	assert.equal(shown.note, 'opslag in gebruik')
	assert.equal(shown.state, 'Ruim genoeg')
	const failed = shownOf(users, {
		'stackiq:environments': [{ usersTotal: 3 }],
		'shillinq:subscriptions': 'failed',
	})
	assert.equal(failed.note, 'gebruikers')
})

test('a zero to measure against gives no share', () => {
	const figure = figuresIn([storage], 'nl')[0]
	const measure = figureMeasureOf(figure, {
		rowsBySource: { 'shillinq:subscriptions': [{ storageBytes: 0 }] },
		amount: 5,
		locale: 'nl',
	})
	assert.equal(measure.share, null)
})

test('against needs a field, and its collection is read once', () => {
	assert.equal(againstOf({ app: 'a', collection: 'b' }), null)
	const figures = figuresIn([storage, users], 'nl')
	assert.deepEqual(figureSources(figures), [
		{ app: 'stackiq', collection: 'environments' },
		{ app: 'shillinq', collection: 'subscriptions' },
	])
})

test('the note reads in the page language', () => {
	const shown = shownOf(
		storage,
		{
			'stackiq:environments': [{ storageUsedBytes: TB }],
			'shillinq:subscriptions': [{ storageBytes: 2 * TB }],
		},
		'en',
	)
	assert.equal(shown.note, 'of 2 TB')
})
