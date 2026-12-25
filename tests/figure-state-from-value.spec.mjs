#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// figure-state-from-value.spec.mjs: a figure's state chip may follow its
// value (figure-state-from-value, board commonground/PtStart): "Alles werkt"
// while availability holds, "412 actief" with the count filled in, a warning
// "Bijna vol" once storage passes 90%.
//
// Usage:
//   node --test tests/figure-state-from-value.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	figureAmountOf,
	figureShownOf,
	figuresIn,
	figureStateFor,
} from '../src/site/components/mijn/figures.js'

const storage = {
	key: 'storage',
	label: 'Opslag',
	state: 'Ruim genoeg',
	stateRules: [
		{
			from: 90,
			state: 'Bijna vol',
			states: { en: 'Nearly full' },
			tone: 'warn',
		},
		{ below: 90, state: 'Ruim genoeg', tone: 'ok' },
	],
	source: {
		app: 'stackiq',
		collection: 'usage',
		field: 'storagePercent',
		aggregate: 'mean',
		suffix: '%',
	},
}

const users = {
	label: 'Gebruikers',
	stateRules: [
		{ from: 1, state: '{value} actief', tone: 'ok' },
		{ state: 'Nog niemand' },
	],
	source: { app: 'stackiq', collection: 'users' },
}

function shownOf(figure, rows, locale = 'nl') {
	return figureShownOf(figuresIn([figure], locale)[0], {
		rowsBySource: { [`${figure.source.app}:${figure.source.collection}`]: rows },
		locale,
	})
}

test('a figure past a rule bound takes that rule state and tone', () => {
	const shown = shownOf(storage, [{ storagePercent: 92 }])
	assert.equal(shown.value, '92%')
	assert.equal(shown.state, 'Bijna vol')
	assert.equal(shown.stateTone, 'warn')
})

test('below the bound the next rule holds', () => {
	const shown = shownOf(storage, [{ storagePercent: 40 }])
	assert.equal(shown.state, 'Ruim genoeg')
	assert.equal(shown.stateTone, 'ok')
})

test('the bound itself belongs to the rule that starts there', () => {
	assert.equal(shownOf(storage, [{ storagePercent: 90 }]).state, 'Bijna vol')
	assert.equal(shownOf(storage, [{ storagePercent: 89.9 }]).state, 'Ruim genoeg')
})

test('a rule state reads in the page language', () => {
	assert.equal(
		shownOf(storage, [{ storagePercent: 95 }], 'en').state,
		'Nearly full',
	)
})

test('{value} is filled with the shown value', () => {
	const rows = Array.from({ length: 412 }, (_, i) => ({ id: i }))
	const shown = shownOf(users, rows)
	assert.equal(shown.state, '412 actief')
	assert.equal(shown.stateTone, 'ok')
})

test('a rule without bounds catches what no earlier rule holds', () => {
	// No rows is a real count of 0 here, so the open rule speaks.
	const shown = shownOf(users, [])
	assert.equal(shown.state, 'Nog niemand')
	assert.equal(shown.stateTone, '')
})

test('an empty figure shows no state, whatever its rules', () => {
	const shown = shownOf(storage, [])
	assert.equal(shown.known, false)
	assert.equal(shown.state, '')
})

test('without a matching rule the fixed state stands', () => {
	const figure = figuresIn(
		[{ ...storage, stateRules: [{ from: 99, state: 'Vol' }] }],
		'nl',
	)[0]
	assert.deepEqual(
		figureStateFor(figure, { known: true, amount: 50, value: '50%' }),
		{
			state: 'Ruim genoeg',
			tone: '',
		},
	)
})

test('a rule without a state and an unknown tone are dropped', () => {
	const [figure] = figuresIn(
		[
			{
				label: 'X',
				stateRules: [{ from: 1 }, { from: 'x', state: 'Y', tone: 'loud' }],
			},
		],
		'nl',
	)
	assert.deepEqual(figure.stateRules, [
		{ from: null, below: null, state: 'Y', tone: '' },
	])
})

test('the amount follows the source: count, where, sum, first field, list', () => {
	const rows = [
		{ s: 'open', n: 2, l: [1, 2, 3] },
		{ s: 'closed', n: 5 },
	]
	assert.equal(figureAmountOf({ app: 'a', collection: 'c' }, rows), 2)
	assert.equal(
		figureAmountOf(
			{ app: 'a', collection: 'c', where: { field: 's', in: ['open'] } },
			rows,
		),
		1,
	)
	assert.equal(
		figureAmountOf(
			{ app: 'a', collection: 'c', field: 'n', aggregate: 'sum' },
			rows,
		),
		7,
	)
	assert.equal(
		figureAmountOf(
			{ app: 'a', collection: 'c', field: 'n', aggregate: 'mean' },
			rows,
		),
		3.5,
	)
	assert.equal(figureAmountOf({ app: 'a', collection: 'c', field: 'n' }, rows), 2)
	assert.equal(figureAmountOf({ app: 'a', collection: 'c', field: 'l' }, rows), 3)
	assert.equal(
		figureAmountOf(
			{ app: 'a', collection: 'c', field: 'd', aggregate: 'soonest' },
			rows,
		),
		null,
	)
	assert.equal(figureAmountOf(null, rows), null)
})

// The block itself, with mijn-commonground's declared figures: the chips
// read as board commonground/PtStart and carry their tone.
test('mijn-commonground draws the board chips with their tones', async () => {
	const { mountSfc } = await import('./support/mount-sfc.mjs')
	const { readFileSync } = await import('node:fs')
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	)
	const block = site.portal.overview.find((one) => one.type === 'figures')
	const rows = {
		clientEnvironmentAvailability: [{ uptimePercent: 99.98 }],
		clientEnvironments: [
			{
				usersTotal: 412,
				storageUsedBytes: 1.84e12,
				apps: Array(8).fill('app'),
			},
		],
	}
	const contributions = [
		{ app: 'stackiq', collections: Object.keys(rows).map((id) => ({ id })) },
	]
	const api = {
		fetchCollection: async (collection) => rows[collection.id] ?? null,
	}
	const view = await mountSfc('src/site/components/mijn/FiguresBlock.vue', {
		block,
		contributions,
		api,
		locale: 'nl',
	})
	await view.flush()
	const chips = view.findAll(
		(n) => n.props?.['data-testid'] === 'mijn-figure-state',
	)
	const chipOf = (key) =>
		chips.find((chip) => chip.parent?.props?.['data-figure'] === key)
	const read = (key) =>
		chipOf(key)
			.children.map((child) => child.text ?? '')
			.join('')
			.trim()
	assert.equal(read('availability'), 'Alles werkt')
	assert.match(String(chipOf('availability').props.class), /pq-figures__state--ok/)
	assert.equal(read('users'), '412 actief')
	assert.equal(read('apps'), '8 aan')
	assert.match(String(chipOf('apps').props.class), /pq-figures__state--info/)
	// Storage declares no rule (no quota to measure against): no chip.
	assert.equal(chipOf('storage'), undefined)
})
