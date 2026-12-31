// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board commonground/PtStart "Open tickets": "T-2026-0420 · vraag van Team
// Communicatie" for a ticket a team reported, whatever its status.
//
// @spec openspec/changes/rows-subtitle-by-fields/specs/portal-contribution-contract/spec.md#requirement-a-list-may-pick-a-rows-sub-line-by-more-fields-than-its-status

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { subtitleOf } from '../src/site/components/mijn/displays.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const block = {
	statusField: 'status',
	subtitleTemplateFields: ['reporterKind', 'status'],
	subtitleTemplate: '{reference} · {handlerName} werkt eraan',
	subtitleTemplates: {
		team: '{reference} · vraag van {reporterName}',
		awaiting_customer: '{reference} · wacht op jouw akkoord',
	},
}

test('a ticket a team reported names the team, whatever its status', () => {
	const row = {
		reference: 'T-2026-0420',
		status: 'in_progress',
		handlerName: 'Joris',
		reporterName: 'Team Communicatie',
		reporterKind: 'team',
	}
	assert.equal(
		subtitleOf(row, block, null, 'nl'),
		'T-2026-0420 · vraag van Team Communicatie',
	)
})

test('without a matching value the status picks, then the default', () => {
	const waiting = {
		reference: 'T-2026-0398',
		status: 'awaiting_customer',
		reporterKind: '',
	}
	assert.equal(
		subtitleOf(waiting, block, null, 'nl'),
		'T-2026-0398 · wacht op jouw akkoord',
	)
	const inHand = {
		reference: 'T-2026-0412',
		status: 'in_progress',
		handlerName: 'Joris',
	}
	assert.equal(
		subtitleOf(inHand, block, null, 'nl'),
		'T-2026-0412 · Joris werkt eraan',
	)
})

test('without subtitleTemplateFields only the status field picks', () => {
	const { subtitleTemplateFields, ...byStatus } = block
	assert.equal(subtitleTemplateFields.length, 2)
	const row = {
		reference: 'T-2026-0420',
		status: 'in_progress',
		handlerName: 'Joris',
		reporterKind: 'team',
		reporterName: 'Team Communicatie',
	}
	assert.equal(
		subtitleOf(row, byStatus, null, 'nl'),
		'T-2026-0420 · Joris werkt eraan',
	)
})

test('mijn-commonground PtStart open tickets pick by reporterKind, then status, in nl and en', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const found = []
	JSON.stringify(site, (key, value) => {
		if (
			value
			&& typeof value === 'object'
			&& value.collection === 'clientRequests'
			&& value.rows?.subtitleTemplateFields
		) {
			found.push(value.rows)
		}
		return value
	})
	assert.equal(found.length, 1)
	const rows = found[0]
	assert.deepEqual(rows.subtitleTemplateFields, ['reporterKind', 'status'])
	assert.equal(
		rows.subtitleTemplates.team,
		'{reference} · vraag van {reporterName}',
	)
	assert.equal(
		rows.translations.en.subtitleTemplates.team,
		'{reference} · asked by {reporterName}',
	)
})
