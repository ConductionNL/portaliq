#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// greeting-heading-state.spec.mjs: a greeting may say a state after the name
// (greeting-heading-state, board commonground/PtStart: "Goedemorgen Sanne,
// alles werkt"); a state it cannot read says nothing.
//
// Usage:
//   node --test tests/greeting-heading-state.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	headingStateIn,
	headingStateOf,
	statusLineSources,
} from '../src/site/components/mijn/statusLine.js'

const declared = {
	source: {
		app: 'stackiq',
		collection: 'clientEnvironmentAvailability',
		field: 'uptimePercent',
		aggregate: 'mean',
	},
	when: [
		{ from: 99.5, state: 'alles werkt', states: { en: 'everything works' } },
		{ below: 99.5, state: 'er is een storing' },
	],
}
const key = 'stackiq:clientEnvironmentAvailability'

test('the state of the first rule that holds is said', () => {
	const clause = headingStateIn(declared, 'nl')
	const rows = [{ uptimePercent: 99.9 }, { uptimePercent: 99.8 }]
	assert.equal(
		headingStateOf(clause, { rowsBySource: { [key]: rows } }),
		'alles werkt',
	)
	assert.equal(
		headingStateOf(clause, { rowsBySource: { [key]: [{ uptimePercent: 97 }] } }),
		'er is een storing',
	)
})

test('the state is said in the page language', () => {
	const clause = headingStateIn(declared, 'en')
	assert.equal(
		headingStateOf(clause, {
			rowsBySource: { [key]: [{ uptimePercent: 100 }] },
		}),
		'everything works',
	)
})

test('a state that cannot be read says nothing', () => {
	const clause = headingStateIn(declared, 'nl')
	assert.equal(headingStateOf(clause, { rowsBySource: {} }), '')
	assert.equal(headingStateOf(clause, { rowsBySource: { [key]: 'failed' } }), '')
	assert.equal(headingStateOf(null, { rowsBySource: {} }), '')
})

test('a heading state without a rule or a source is none', () => {
	assert.equal(headingStateIn({ source: declared.source, when: [] }, 'nl'), null)
	assert.equal(headingStateIn({ when: declared.when }, 'nl'), null)
	assert.equal(headingStateIn(undefined, 'nl'), null)
})

test('its collection is read like a status-line source', () => {
	const clause = headingStateIn(declared, 'nl')
	assert.deepEqual(statusLineSources([[clause]]), [
		{ app: 'stackiq', collection: 'clientEnvironmentAvailability' },
	])
})

// The Noorderwaard overview greets from the service checks (client-environment-status, REQ-CES-003).
const site = JSON.parse(
	readFileSync(new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url), 'utf8'),
)
const greeting = site.portal.overview.find((block) => block.type === 'greeting')
const checksKey = 'stackiq:clientEnvironmentChecks'

test('the greeting says everything works when every check passed', () => {
	const clause = headingStateIn(greeting.headingState, 'en')
	const rows = [{ service: 'mail', state: 'ok' }, { service: 'backup', state: 'ok' }]
	assert.equal(
		headingStateOf(clause, { rowsBySource: { [checksKey]: rows } }),
		'everything works',
	)
})

test('the greeting says so when a check failed', () => {
	const clause = headingStateIn(greeting.headingState, 'nl')
	const rows = [{ service: 'mail', state: 'failed' }, { service: 'backup', state: 'ok' }]
	assert.equal(
		headingStateOf(clause, { rowsBySource: { [checksKey]: rows } }),
		'niet alles werkt',
	)
})

test('the greeting says nothing when the health source does not answer', () => {
	const clause = headingStateIn(greeting.headingState, 'en')
	assert.equal(headingStateOf(clause, { rowsBySource: { [checksKey]: 'failed' } }), '')
	assert.equal(headingStateOf(clause, { rowsBySource: { [checksKey]: null } }), '')
})

test('the greeting says nothing while the environment has no checks at all', () => {
	const clause = headingStateIn(greeting.headingState, 'en')
	assert.equal(headingStateOf(clause, { rowsBySource: { [checksKey]: [] } }), '')
})

test('silentWhenEmpty is carried only when it is true', () => {
	const source = { app: 'stackiq', collection: 'clientEnvironmentChecks' }
	const when = [{ below: 1, state: 'alles werkt' }]
	assert.equal(headingStateIn({ source, when, silentWhenEmpty: true }, 'nl').silentWhenEmpty, true)
	assert.equal('silentWhenEmpty' in headingStateIn({ source, when, silentWhenEmpty: 'yes' }, 'nl'), false)
	// Without it, an empty collection counts as 0.
	assert.equal(headingStateOf(headingStateIn({ source, when }, 'nl'), { rowsBySource: { 'stackiq:clientEnvironmentChecks': [] } }), 'alles werkt')
})
