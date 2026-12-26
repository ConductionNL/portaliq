#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// greeting-line-row-facts.spec.mjs: the greeting line says facts from the
// client's own rows (greeting-line-row-facts, board commonground/PtStart);
// a part whose fact has no value is left out.
//
// Usage:
//   node --test tests/greeting-line-row-facts.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	lineFactsIn,
	lineFactValues,
	lineWithRowFacts,
} from '../src/site/components/mijn/lineFacts.js'

const declared = {
	host: {
		source: { app: 'stackiq', collection: 'clientEnvironments' },
		field: 'host',
	},
	package: {
		source: { app: 'shillinq', collection: 'subscriptions' },
		field: 'plan.name',
	},
	lastCheck: {
		source: { app: 'stackiq', collection: 'clientEnvironmentChecks' },
		field: 'checkedAt',
		format: 'time',
	},
}
const rowsBySource = {
	'stackiq:clientEnvironments': [
		{ host: '' },
		{ host: 'noorderwaard.commonground.nu' },
	],
	'shillinq:subscriptions': [{ plan: { name: 'Gemeente' } }],
	'stackiq:clientEnvironmentChecks': [{ checkedAt: '2026-12-09T09:12:00Z' }],
}
const line =
	'DAWO van Gemeente Noorderwaard · {host} · pakket {package} · laatste controle {lastCheck} uur'

test('the line says each fact from the first row that has it', () => {
	const values = lineFactValues(lineFactsIn(declared), {
		rowsBySource,
		locale: 'nl',
		timeZone: 'UTC',
	})
	assert.equal(
		lineWithRowFacts(line, values),
		'DAWO van Gemeente Noorderwaard · noorderwaard.commonground.nu · pakket Gemeente · laatste controle 09.12 uur',
	)
})

test('a part whose fact has no value is left out', () => {
	const values = lineFactValues(lineFactsIn(declared), {
		rowsBySource: {
			...rowsBySource,
			'stackiq:clientEnvironmentChecks': 'failed',
		},
		locale: 'nl',
		timeZone: 'UTC',
	})
	assert.equal(
		lineWithRowFacts(line, values),
		'DAWO van Gemeente Noorderwaard · noorderwaard.commonground.nu · pakket Gemeente',
	)
	assert.equal(
		lineWithRowFacts(
			line,
			lineFactValues(lineFactsIn(declared), { rowsBySource: {} }),
		),
		'DAWO van Gemeente Noorderwaard',
	)
})

test('a fact without a source, a field or a good name is left out', () => {
	assert.deepEqual(
		lineFactsIn({
			host: { field: 'host' },
			package: { source: { collection: 'subscriptions' } },
			'bad name': { source: { collection: 'x' }, field: 'y' },
		}),
		{},
	)
	assert.deepEqual(lineFactsIn(null), {})
})

test('a time is said in the page language', () => {
	const values = lineFactValues(lineFactsIn({ lastCheck: declared.lastCheck }), {
		rowsBySource,
		locale: 'en',
		timeZone: 'UTC',
	})
	assert.equal(values.lastCheck, '09:12')
})

test('mijn-commonground declares the line of board commonground/PtStart', async () => {
	const { readFile } = await import('node:fs/promises')
	const { greetingLineKeeping } =
		await import('../src/site/components/mijn/greeting.js')
	const site = JSON.parse(
		await readFile(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	)
	const portal = site.portal ?? site
	const facts = lineFactsIn(portal.greetingLineFacts)
	assert.deepEqual(Object.keys(facts), ['host', 'package', 'lastCheck'])
	const line = greetingLineKeeping(portal.greetingLine, {
		session: { organisationName: 'Gemeente Noorderwaard' },
		rowFacts: Object.keys(facts),
	})
	const values = lineFactValues(facts, {
		rowsBySource: {
			'stackiq:clientEnvironments': [
				{ host: 'noorderwaard.commonground.nu', packageName: 'Gemeente' },
			],
			'stackiq:clientEnvironmentChecks': [
				{ checkedAt: '2026-12-09T09:12:00Z' },
			],
		},
		timeZone: 'UTC',
	})
	assert.equal(
		lineWithRowFacts(line, values),
		'DAWO van Gemeente Noorderwaard · noorderwaard.commonground.nu · pakket Gemeente · laatste controle 09.12 uur',
	)
})
