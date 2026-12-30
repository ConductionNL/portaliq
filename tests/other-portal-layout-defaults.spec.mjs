// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A portal whose layout does not set the optional block keys (steps `reached`
// and `count`, tasks `display` and `doneWhen`, detail `omit`) draws its blocks
// as before. Mijn Zuidwaard (zuiddrecht's portal) sets none of them, Mijn KVK
// sets all of them, so the pair shows the keys are opt-in.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-only-the-steps-a-case-reached-with-a-count

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const site = (name) => JSON.parse(readFileSync(new URL(`../lib/Settings/sites/${name}.json`, import.meta.url), 'utf8'))
const layout = (name) => site(name).portal.blockLayout || []
const ofType = (name, type) => layout(name).filter((entry) => entry.type === type)

test('Mijn KVK opts in to the keys, so the check below can fail', () => {
	assert.ok(ofType('mijn-kvk', 'steps').some((e) => e.reached === true && e.count))
	assert.ok(ofType('mijn-kvk', 'tasks').some((e) => e.display === 'checklist' && e.doneWhen))
	assert.ok(ofType('mijn-kvk', 'detail').some((e) => Array.isArray(e.omit) && e.omit.length > 0))
})

test('Mijn Zuidwaard draws every step, without a count line', () => {
	for (const entry of ofType('mijn-zuidwaard', 'steps')) {
		assert.equal(entry.reached, undefined)
		assert.equal(entry.count, undefined)
		assert.equal(entry.counts, undefined)
	}
})

test('Mijn Zuidwaard draws its task action rows, not a checklist', () => {
	for (const entry of ofType('mijn-zuidwaard', 'tasks')) {
		assert.equal(entry.display, undefined)
		assert.equal(entry.doneWhen, undefined)
	}
})

test('Mijn Zuidwaard shows every detail field', () => {
	for (const entry of ofType('mijn-zuidwaard', 'detail')) {
		assert.equal(entry.omit, undefined)
	}
})
