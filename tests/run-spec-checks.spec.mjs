// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// scripts/run-spec-checks.mjs is what `npm run check:specs` runs: every
// check:* script except itself and the excluded names, sorted, stopping at
// the first failure.
import assert from 'node:assert/strict'
import { spawnSync } from 'node:child_process'
import { mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import {
	parseExcluded,
	runChecks,
	selectChecks,
} from '../scripts/run-spec-checks.mjs'

const runner = fileURLToPath(
	new URL('../scripts/run-spec-checks.mjs', import.meta.url),
)
const pkg = JSON.parse(
	readFileSync(new URL('../package.json', import.meta.url), 'utf8'),
)

test('check:specs is the runner, not a list', () => {
	assert.equal(pkg.scripts['check:specs'], 'node scripts/run-spec-checks.mjs')
})

test('selects check:* only, sorted, without itself or excluded names', () => {
	const scripts = {
		'check:specs': 'x',
		'check:zeta': 'x',
		build: 'x',
		'check:alpha': 'x',
		'check:skipped': 'x',
		'test:check:alpha': 'x',
	}
	assert.deepEqual(selectChecks(scripts, new Set(['check:skipped'])), [
		'check:alpha',
		'check:zeta',
	])
})

test('the exclusion file allows comments and blank lines', () => {
	const excluded = parseExcluded('# header\n\ncheck:a\ncheck:b   # why\n  \n')
	assert.deepEqual([...excluded], ['check:a', 'check:b'])
})

test('every excluded name in the repo is a defined script', () => {
	const excluded = parseExcluded(
		readFileSync(
			new URL('../scripts/spec-checks-exclude.txt', import.meta.url),
			'utf8',
		),
	)
	for (const name of excluded) {
		assert.ok(name in pkg.scripts, `${name} is excluded but not defined`)
	}
})

test('runs in order and stops at the first failure', () => {
	const calls = []
	const outcome = runChecks(['check:a', 'check:b', 'check:c'], (name) => {
		calls.push(name)
		return name === 'check:b' ? 2 : 0
	})
	assert.deepEqual(calls, ['check:a', 'check:b'])
	assert.deepEqual(outcome, {
		ran: ['check:a', 'check:b'],
		failed: 'check:b',
		status: 2,
	})
})

test('passes when every check passes', () => {
	const outcome = runChecks(['check:a', 'check:b'], () => 0)
	assert.deepEqual(outcome, {
		ran: ['check:a', 'check:b'],
		failed: null,
		status: 0,
	})
})

test('end to end: runs real npm scripts, names the failing one, exits non-zero', () => {
	const root = mkdtempSync(join(tmpdir(), 'spec-checks-'))
	try {
		mkdirSync(join(root, 'scripts'))
		const log = join(root, 'ran.log')
		const mark = (name) =>
			`node -e "require('fs').appendFileSync('ran.log','${name}\\n')"`
		writeFileSync(
			join(root, 'package.json'),
			JSON.stringify({
				name: 'fixture',
				private: true,
				scripts: {
					'check:specs': 'node run.mjs',
					'check:c': mark('c'),
					'check:a': mark('a'),
					'check:b': `${mark('b')} && exit 3`,
					'check:x': mark('x'),
				},
			}),
		)
		writeFileSync(join(root, 'scripts', 'spec-checks-exclude.txt'), 'check:x\n')

		const list = spawnSync(process.execPath, [runner, '--list'], {
			env: { ...process.env, SPEC_CHECKS_ROOT: root },
			encoding: 'utf8',
		})
		assert.equal(list.status, 0)
		assert.equal(list.stdout, 'check:a\ncheck:b\ncheck:c\n')

		const run = spawnSync(process.execPath, [runner], {
			env: { ...process.env, SPEC_CHECKS_ROOT: root },
			encoding: 'utf8',
		})
		assert.equal(run.status, 3)
		assert.match(
			run.stderr,
			/check:specs FAILED at check:b \(2 of 3 checks run\)/,
		)
		assert.equal(readFileSync(log, 'utf8'), 'a\nb\n')
	} finally {
		rmSync(root, { recursive: true, force: true })
	}
})
