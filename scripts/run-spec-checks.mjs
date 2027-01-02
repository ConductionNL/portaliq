#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// run-spec-checks.mjs: what `npm run check:specs` runs.
//
// It runs every `check:*` script in package.json, sorted by name, except
// `check:specs` itself and the names in scripts/spec-checks-exclude.txt. It
// stops at the first failing check, names it, and exits non-zero.
//
// Why: check:specs used to be one `npm run a && npm run b && ...` line with
// 357 entries. Every feature PR appended its own check to that line, so every
// merge made every other open PR conflict on it. Now a new check needs only
// its own `check:<name>` script; nobody edits check:specs.
//
// It also fails when a tests/*.spec.mjs file is run by no script and is not
// listed in the exclusion file, so a new node test cannot stay out of CI.
//
// `--list` prints the selected names, one per line, and runs nothing.

import { spawnSync } from 'node:child_process'
import { existsSync, readdirSync, readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'

export const SELF = 'check:specs'

/**
 * Parse the exclusion file: one script name per line, `#` starts a comment.
 *
 * @param {string} text Contents of the exclusion file.
 * @return {Set<string>} The excluded script names.
 */
export function parseExcluded(text) {
	return new Set(
		text
			.split('\n')
			.map((line) => line.replace(/#.*/, '').trim())
			.filter((line) => line !== ''),
	)
}

/**
 * Select the checks to run, in a stable (sorted) order.
 *
 * @param {Record<string, string>} scripts The `scripts` block of package.json.
 * @param {Set<string>} excluded Names never to run.
 * @return {string[]} The script names to run.
 */
export function selectChecks(scripts, excluded) {
	return Object.keys(scripts)
		.filter((name) => name.startsWith('check:'))
		.filter((name) => name !== SELF && !excluded.has(name))
		.sort()
}

/**
 * Run the checks in order and stop at the first failure.
 *
 * @param {string[]} names The script names, in run order.
 * @param {(name: string) => number} run Runs one script, returns its exit code.
 * @return {{ ran: string[], failed: string|null, status: number }} The outcome.
 */
export function runChecks(names, run) {
	const ran = []
	for (const name of names) {
		ran.push(name)
		const status = run(name)
		if (status !== 0) {
			return { ran, failed: name, status: status || 1 }
		}
	}
	return { ran, failed: null, status: 0 }
}

/**
 * Run one npm script in `cwd`, output streamed to this process.
 *
 * @param {string} cwd Directory holding package.json.
 * @return {(name: string) => number} Runner for runChecks().
 */
export function npmRunner(cwd) {
	return (name) => {
		const result = spawnSync('npm', ['run', name], { cwd, stdio: 'inherit' })
		return result.status === null ? 1 : result.status
	}
}

/**
 * The checks `npm run check:specs` runs in a checkout. A test that wants to
 * prove its own check runs with the specs asserts membership in this list.
 *
 * @param {string} root Directory holding package.json and scripts/.
 * @return {string[]} The selected script names, in run order.
 */
export function specChecks(root) {
	const pkg = JSON.parse(readFileSync(join(root, 'package.json'), 'utf8'))
	const excluded = parseExcluded(
		readFileSync(join(root, 'scripts', 'spec-checks-exclude.txt'), 'utf8'),
	)
	return selectChecks(pkg.scripts || {}, excluded)
}

/**
 * The node test files in tests/ that no package.json script names and the
 * exclusion file does not list (as `tests/<name>.spec.mjs`, with a reason).
 *
 * @param {string} root Directory holding package.json, scripts/ and tests/.
 * @return {string[]} Paths like `tests/<name>.spec.mjs`, sorted.
 */
export function unlistedTests(root) {
	const pkg = JSON.parse(readFileSync(join(root, 'package.json'), 'utf8'))
	const excluded = parseExcluded(
		readFileSync(join(root, 'scripts', 'spec-checks-exclude.txt'), 'utf8'),
	)
	const commands = Object.values(pkg.scripts || {})
	return specFiles(root)
		.filter((path) => !excluded.has(path))
		.filter((path) => !commands.some((command) => command.includes(path)))
}

/**
 * The node test files in tests/, as `tests/<name>.spec.mjs`, sorted.
 *
 * @param {string} root Directory holding tests/.
 * @return {string[]} The paths; empty when there is no tests/ directory.
 */
function specFiles(root) {
	const dir = join(root, 'tests')
	return (existsSync(dir) ? readdirSync(dir) : [])
		.filter((file) => file.endsWith('.spec.mjs'))
		.map((file) => `tests/${file}`)
		.sort()
}

/**
 * The refusal text for tests no check: script runs.
 *
 * @param {string[]} unlisted The unlisted test paths.
 * @return {string} The message for stderr.
 */
function unlistedMessage(unlisted) {
	return (
		'\ncheck:specs FAILED: these tests are run by no check: script. '
		+ 'Add a check:<name> script, or list the file with a reason in '
		+ 'scripts/spec-checks-exclude.txt:\n  '
		+ unlisted.join('\n  ')
		+ '\n'
	)
}

/**
 * Entry point.
 *
 * @param {string} root Directory holding package.json and scripts/.
 * @param {string[]} argv Command-line arguments.
 * @return {number} Exit code.
 */
export function main(root, argv) {
	const names = specChecks(root)
	if (argv.includes('--list')) {
		process.stdout.write(names.join('\n') + '\n')
		return 0
	}
	const unlisted = unlistedTests(root)
	if (unlisted.length > 0) {
		process.stderr.write(unlistedMessage(unlisted))
		return 1
	}
	return finish(names, runChecks(names, npmRunner(root)))
}

/**
 * Report the outcome of the run and give its exit code.
 *
 * @param {string[]} names The checks that were selected.
 * @param {{ ran: string[], failed: string|null, status: number }} outcome What runChecks returned.
 * @return {number} Exit code.
 */
function finish(names, outcome) {
	if (outcome.failed !== null) {
		process.stderr.write(
			`\ncheck:specs FAILED at ${outcome.failed} (${outcome.ran.length} of ${names.length} checks run)\n`,
		)
		return outcome.status
	}
	process.stdout.write(`\ncheck:specs passed: ${names.length} checks\n`)
	return 0
}

if (process.argv[1] && fileURLToPath(import.meta.url) === process.argv[1]) {
	process.exitCode = main(
		process.env.SPEC_CHECKS_ROOT
			|| join(dirname(fileURLToPath(import.meta.url)), '..'),
		process.argv.slice(2),
	)
}
