// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Mijn Conduction's maintenance card titles the window as a range and its
// runbook link reads its address from the window's own runbookUrl.
//
// @spec openspec/changes/maintenance-card-window-range/specs/client-portal-site/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const site = JSON.parse(
	readFileSync(
		join(ROOT, 'lib', 'Settings', 'sites', 'mijn-conduction.json'),
		'utf8',
	),
)

/**
 * The maintenance widgets of the portal-level environment note.
 *
 * @return {object[]} The nlOwnMaintenance widget entries.
 */
function noteMaintenanceWidgets() {
	const found = []
	for (const note of site.portal.blockNotes) {
		const widgets = Array.isArray(note.widget) ? note.widget : []
		for (const widget of widgets) {
			if (widget.widgetKey === 'nlOwnMaintenance') {
				found.push(widget)
			}
		}
	}
	return found
}

test('the environment note titles the maintenance card with the window', () => {
	const widgets = noteMaintenanceWidgets()
	assert.equal(widgets.length, 1)
	assert.equal(widgets[0].props.cardTitle, 'window')
})

test('the runbook link reads its address from runbookUrl', () => {
	const [widget] = noteMaintenanceWidgets()
	const runbook = widget.props.actions.find(
		(action) => action.label === 'Lees het draaiboek',
	)
	assert.equal(runbook.field, 'runbookUrl')
	assert.equal(runbook.href, '/mijn/stackiq/clientMaintenance')
})
