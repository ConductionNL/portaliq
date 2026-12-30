// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Each client portal's environment page places the blocks its own board
// draws: Mijn Conduction (conduction/PtEnvironment) draws availability, apps,
// back-ups and the latest changes; Mijn Commonground
// (commonground/PtEnvironment) draws apps, domain, credentials and back-ups.
// Neither board draws a health block on the environment page; the health line
// stands on the overview.
//
// @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

/**
 * The widget keys a site's notes place on the stackiq environment page.
 *
 * @param {string} name The site file name.
 * @return {Set<string>} The widget keys.
 */
function environmentWidgets(name) {
	const site = JSON.parse(
		readFileSync(
			new URL(`../lib/Settings/sites/${name}.json`, import.meta.url),
			'utf8',
		),
	)
	const keys = new Set()
	for (const note of site.portal.blockNotes) {
		if (note.app === 'stackiq' && note.collection === 'clientEnvironments') {
			for (const widget of note.widget || []) {
				keys.add(widget.widgetKey)
			}
		}
	}
	return keys
}

test('mijn-conduction places the blocks its board draws on the environment page', () => {
	const keys = environmentWidgets('mijn-conduction')
	for (const key of [
		'nlOwnAvailability',
		'nlOwnApps',
		'nlOwnBackups',
		'nlOwnChanges',
	]) {
		assert.ok(keys.has(key), `${key} stands on the page`)
	}
	assert.ok(!keys.has('nlOwnHealth'), 'the board draws no health block here')
})

test('mijn-commonground places the blocks its board draws on the environment page', () => {
	const keys = environmentWidgets('mijn-commonground')
	assert.ok(keys.has('nlOwnBackups'), 'back-ups stand on the page')
	for (const key of ['nlOwnAvailability', 'nlOwnChanges', 'nlOwnHealth']) {
		assert.ok(!keys.has(key), `the board draws no ${key} block here`)
	}
})
