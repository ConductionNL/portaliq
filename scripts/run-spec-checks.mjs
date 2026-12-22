#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// run-spec-checks.mjs: `npm run check:specs`. Runs every `check:<name>` script
// in package.json, sorted by name, except `check:specs` itself and the names in
// scripts/spec-checks-excluded.txt. Stops at the first failure and exits with
// its code, naming the check that failed.
//
// A new check needs only its own `check:<name>` script; no list to append to,
// so two pull requests that each add a check no longer conflict.
//
// Usage:
//   node scripts/run-spec-checks.mjs [--list]

import { spawnSync } from 'node:child_process'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { fileURLToPath, pathToFileURL } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const SELF = 'check:specs'

/**
 * The names in an exclusion file: one per line, `#` starts a comment.
 *
 * @param {string} text The file's text.
 * @return {Set<string>}
 */
export function parseExcluded(text) {
	return new Set(
		text
			.split('\n')
			.map((line) => line.replace(/#.*/, '').trim())
			.filter(Boolean),
	)
}

/**
 * The checks to run: every `check:*` script except `check:specs` and the excluded ones, sorted.
 *
 * @param {Record<string, string>} scripts The package.json scripts.
 * @param {Set<string>} excluded The names to leave out.
 * @return {string[]}
 */
export function selectChecks(scripts, excluded) {
	return Object.keys(scripts)
		.filter(
			(name) =>
				name.startsWith('check:') && name !== SELF && !excluded.has(name),
		)
		.sort()
}

/**
 * Run the checks in order, stopping at the first that fails.
 *
 * @param {string[]} names The checks.
 * @param {(name: string) => number} runOne Runs one check, returns its exit code.
 * @return {{failed: string|null, code: number, ran: number}}
 */
export function runChecks(names, runOne) {
	let ran = 0
	for (const name of names) {
		ran++
		const code = runOne(name)
		if (code !== 0) {
			return { failed: name, code, ran }
		}
	}
	return { failed: null, code: 0, ran }
}

/**
 * Run one check through npm, with its output shown.
 *
 * @param {string} name The script name.
 * @return {number}
 */
function npmRun(name) {
	const result = spawnSync('npm', ['run', '--silent', name], {
		cwd: ROOT,
		stdio: 'inherit',
	})
	return result.status ?? 1
}

/**
 * The entry point.
 *
 * @return {number} The exit code.
 */
function main() {
	const scripts = JSON.parse(
		readFileSync(join(ROOT, 'package.json'), 'utf8'),
	).scripts
	const excluded = parseExcluded(
		readFileSync(join(ROOT, 'scripts', 'spec-checks-excluded.txt'), 'utf8'),
	)
	const names = selectChecks(scripts, excluded)
	if (process.argv.includes('--list')) {
		console.log(names.join('\n'))
		return 0
	}
	const { failed, code, ran } = runChecks(names, npmRun)
	if (failed !== null) {
		console.error(
			`\ncheck:specs: ${failed} failed (exit ${code}); ${ran} of ${names.length} checks ran.`,
		)
		return code
	}
	console.log(`\ncheck:specs: all ${names.length} checks passed.`)
	return 0
}

if (import.meta.url === pathToFileURL(process.argv[1] ?? '').href) {
	process.exitCode = main()
}
