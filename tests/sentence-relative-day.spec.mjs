// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board commonground/PtStart "Open tickets": "T-2026-0418 · wacht op jouw
// akkoord sinds gisteren", "T-2026-0412 · Joris werkt eraan" (the day the
// answer is due: tests/sentence-soon-day.spec.mjs).
//
// @spec openspec/changes/sentence-relative-day/specs/portal-contribution-contract/spec.md#requirement-a-rows-sub-line-may-name-when-the-record-last-changed-relative-to-today

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { relativeDay, subtitleOf } from '../src/site/components/mijn/displays.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const now = new Date(2026, 11, 23, 10, 0, 0)

const ticket = {
	reference: 'T-2026-0418',
	status: 'awaiting_customer',
	handlerName: 'Joris',
	reporterName: 'team Communicatie',
	'@self': { updated: new Date(2026, 11, 22, 16, 0, 0).toISOString() },
}

const block = {
	statusField: 'status',
	subtitleTemplate: '{reference} · {handlerName} werkt eraan',
	subtitleTemplates: {
		new: '{reference} · vraag van {reporterName}',
		awaiting_customer:
			'{reference} · wacht op jouw akkoord sinds {@self.updated:relative}',
	},
}

test('a ticket that waits since yesterday says so', () => {
	assert.equal(
		subtitleOf(ticket, block, null, 'nl', now),
		'T-2026-0418 · wacht op jouw akkoord sinds gisteren',
	)
})

test('today, yesterday and an older day', () => {
	const at = (updated) => ({ ...ticket, '@self': { updated } })
	const place = { field: '@self.updated', locale: 'nl', now }
	assert.equal(
		relativeDay(at(new Date(2026, 11, 23, 8).toISOString()), place),
		'vandaag',
	)
	assert.equal(
		relativeDay(at(new Date(2026, 11, 23, 8).toISOString()), {
			...place,
			locale: 'en',
		}),
		'today',
	)
	assert.equal(relativeDay(at('2026-12-10'), place), '10 december')
	assert.equal(relativeDay(at('no day'), place), '')
	assert.equal(relativeDay({}, place), '')
})

test('a place without a day leaves its part out', () => {
	const row = { ...ticket, '@self': {} }
	assert.equal(subtitleOf(row, block, null, 'nl', now), 'T-2026-0418')
})

test('the other statuses keep their own sentences', () => {
	assert.equal(
		subtitleOf({ ...ticket, status: 'in_progress' }, block, null, 'nl', now),
		'T-2026-0418 · Joris werkt eraan',
	)
	assert.equal(
		subtitleOf({ ...ticket, status: 'new' }, block, null, 'nl', now),
		'T-2026-0418 · vraag van team Communicatie',
	)
	assert.equal(
		subtitleOf({ reference: 'T-1', status: 'open' }, block, null, 'nl', now),
		'T-1',
	)
})

test('mijn-commonground writes the board sub lines on its open tickets', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const tickets = site.portal.overview.find(
		(entry) => entry.collection === 'clientRequests',
	)
	assert.equal(
		tickets.rows.subtitleTemplates.awaiting_customer,
		'{reference} · wacht op jouw akkoord sinds {@self.updated:relative}',
	)
	assert.equal(
		tickets.rows.translations.en.subtitleTemplates.awaiting_customer,
		'{reference} · waiting for your approval since {@self.updated:relative}',
	)
})
