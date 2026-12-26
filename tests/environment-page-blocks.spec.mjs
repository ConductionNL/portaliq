// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The environment page's availability, apps and changes blocks (client-environment-status,
// REQ-CES-004, REQ-CES-005, REQ-CES-009, REQ-CES-011), one test per scenario of the story.
//
// @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { appItems, installedApps } from '../src/site/widgets/nlOwnApps/apps.js'
import { changeItems, latestEvents } from '../src/site/widgets/nlOwnChanges/changes.js'
import {
	dayMarks,
	incidentLines,
	percentFormat,
	periodDays,
	rowsByDay,
} from '../src/site/widgets/nlOwnAvailability/availability.js'

// A translator that fills {name} places, and a Dutch day writer.
const tr = (key, vars = {}) => key.replace(/\{(\w+)\}/g, (_, name) => String(vars[name]))
const months = ['jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec']
const dayText = (value) => {
	const [, month, day] = String(value).slice(0, 10).split('-')
	return `${Number(day)} ${months[Number(month) - 1]}`
}

test('An incident shows on its day', () => {
	const days = periodDays(30, new Date('2026-12-12T09:00:00Z'))
	const byDay = rowsByDay(
		[
			{
				environment: 'env-1',
				date: '2026-11-26',
				uptimePercent: 96.5,
				downMinutes: 50,
				incidents: [{ startedAt: '2026-11-26T10:00:00Z', minutes: 50, text: '' }],
			},
			{ environment: 'env-1', date: '2026-11-27', uptimePercent: 100 },
		],
		'',
	)
	const marks = dayMarks(days, byDay, percentFormat('nl'), dayText, tr)
	assert.equal(marks.find((mark) => mark.day === '2026-11-26').tone, 'error')
	assert.equal(marks.find((mark) => mark.day === '2026-11-27').tone, 'success')
	const lines = incidentLines({ days, byDay }, { dayText, tr })
	assert.equal(lines.length, 1)
	assert.equal(lines[0].day, '2026-11-26')
	assert.match(lines[0].text, /50 min\. down on 26 nov/)
})

const dossiq = {
	appId: 'dossiq',
	name: 'Dossiq',
	installedVersion: '2.4.1',
	availableVersion: '2.5.0',
	availableVersionState: 'update',
	state: 'planned',
	plannedFor: '2026-12-18',
}

test('An app has an update planned', () => {
	const apps = installedApps([{ id: 'env-1', apps: [dossiq] }], '', 'apps')
	const [row] = appItems(apps, tr, dayText)
	assert.equal(row.name, 'Dossiq')
	assert.equal(row.installed, '2.4.1')
	assert.equal(row.available, '2.5.0')
	assert.equal(row.state, 'Planned 18 dec')
})

test('The app store does not answer', () => {
	const unreadable = { ...dossiq, availableVersion: '', availableVersionState: 'unreadable', state: '' }
	const other = { appId: 'opencatalogi', name: 'OpenCatalogi', installedVersion: '1.0.0', availableVersionState: 'unreadable' }
	const apps = installedApps([{ id: 'env-1', apps: [unreadable, other] }], '', 'apps')
	const rows = appItems(apps, tr, dayText)
	assert.deepEqual(rows.map((row) => row.installed), ['2.4.1', '1.0.0'])
	for (const row of rows) {
		assert.equal(row.available, 'Cannot be read right now.')
	}
})

test('An incident stands out among changes', () => {
	const events = latestEvents(
		[
			{ id: 'a', environment: 'env-1', occurredAt: '2026-11-26T10:00:00Z', type: 'incident', durationMinutes: 50 },
			{ id: 'b', environment: 'env-1', occurredAt: '2026-12-05T08:00:00Z', type: 'change', label: 'Dossiq 2.4.1' },
		],
		'',
		10,
	)
	const items = changeItems(events, tr, dayText)
	assert.deepEqual(items.map((item) => item.date), ['5 dec', '26 nov'])
	assert.deepEqual(items.map((item) => item.incident), [false, true])
	assert.equal(items[1].duration, '50 min.')
})
