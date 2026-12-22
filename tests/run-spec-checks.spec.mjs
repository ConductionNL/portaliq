#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// run-spec-checks.spec.mjs: the check:specs runner picks every check:* script
// but itself and the excluded ones, in name order, and stops at the first
// failure.
//
// Usage:
//   node --test tests/run-spec-checks.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	parseExcluded,
	runChecks,
	selectChecks,
} from '../scripts/run-spec-checks.mjs'

const SCRIPTS = {
	build: 'webpack',
	'check:specs': 'node scripts/run-spec-checks.mjs',
	'check:zeta': 'z',
	'check:alpha': 'a',
	'check:skipped': 's',
	'check:mid': 'm',
	'test:e2e': 'playwright test',
}

test('selects every check:* but itself and the excluded, sorted by name', () => {
	assert.deepEqual(selectChecks(SCRIPTS, new Set(['check:skipped'])), [
		'check:alpha',
		'check:mid',
		'check:zeta',
	])
})

test('reads one excluded name per line and ignores comments and blank lines', () => {
	const excluded = parseExcluded(
		'# header\n\ncheck:a\n  check:b  # why\n#check:c\n',
	)
	assert.deepEqual([...excluded], ['check:a', 'check:b'])
})

test('runs in order and stops at the first failure', () => {
	const calls = []
	const result = runChecks(['check:a', 'check:b', 'check:c'], (name) => {
		calls.push(name)
		return name === 'check:b' ? 3 : 0
	})
	assert.deepEqual(calls, ['check:a', 'check:b'])
	assert.deepEqual(result, { failed: 'check:b', code: 3, ran: 2 })
})

test('reports success when every check passes', () => {
	assert.deepEqual(
		runChecks(['check:a'], () => 0),
		{ failed: null, code: 0, ran: 1 },
	)
})

test('package.json delegates check:specs to the runner', () => {
	const scripts = JSON.parse(
		readFileSync(new URL('../package.json', import.meta.url), 'utf8'),
	).scripts
	assert.equal(scripts['check:specs'], 'node scripts/run-spec-checks.mjs')
	assert.equal(
		scripts['check:run-spec-checks'],
		'node --test tests/run-spec-checks.spec.mjs',
	)
})
