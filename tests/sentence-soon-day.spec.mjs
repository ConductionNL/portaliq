// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board commonground/PtStart "Open tickets": "T-2026-0412 · Joris werkt
// eraan · vandaag antwoord"; a ticket whose answer is due later than
// tomorrow keeps "T-2026-0420 · Joris werkt eraan".
//
// @spec openspec/changes/sentence-soon-day/specs/portal-contribution-contract/spec.md#requirement-a-rows-sub-line-may-name-a-day-only-when-it-is-today-or-tomorrow

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { soonDay, subtitleOf } from '../src/site/components/mijn/displays.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const now = new Date(2026, 11, 23, 10, 0, 0)
const at = (day, hour) => new Date(2026, 11, day, hour, 0, 0).toISOString()

const block = {
	statusField: 'status',
	subtitleTemplate:
		'{reference} · {handlerName} werkt eraan · {agreement.dueAt:soon} antwoord',
}

function ticket(dueAt) {
	return {
		reference: 'T-2026-0412',
		status: 'in_progress',
		handlerName: 'Joris',
		agreement: { kind: 'firstResponse', state: 'met', dueAt },
	}
}

test('an answer due today says so', () => {
	assert.equal(
		subtitleOf(ticket(at(23, 17)), block, null, 'nl', now),
		'T-2026-0412 · Joris werkt eraan · vandaag antwoord',
	)
})

test('an answer due tomorrow says so', () => {
	assert.equal(
		subtitleOf(ticket(at(24, 11)), block, null, 'nl', now),
		'T-2026-0412 · Joris werkt eraan · morgen antwoord',
	)
})

test('any other day, or no day, leaves the part out', () => {
	for (const dueAt of [at(25, 11), at(22, 17), '', 'no day', undefined]) {
		assert.equal(
			subtitleOf(ticket(dueAt), block, null, 'nl', now),
			'T-2026-0412 · Joris werkt eraan',
		)
	}
	assert.equal(
		subtitleOf({ reference: 'T-1', status: 'open' }, block, null, 'nl', now),
		'T-1',
	)
})

test('the day reads in the page language', () => {
	const place = { field: 'agreement.dueAt', locale: 'en', now }
	assert.equal(soonDay(ticket(at(23, 17)), place), 'today')
	assert.equal(soonDay(ticket(at(24, 9)), place), 'tomorrow')
	assert.equal(
		soonDay({ dueAt: at(23, 9) }, { ...place, field: 'dueAt' }),
		'today',
	)
	assert.equal(soonDay({}, place), '')
})

test('mijn-commonground names when the answer is due on its open tickets', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const tickets = site.portal.overview.find(
		(entry) => entry.collection === 'clientRequests',
	)
	assert.equal(
		tickets.rows.subtitleTemplate,
		'{reference} · {handlerName} werkt eraan · {agreement.dueAt:soon} antwoord',
	)
	assert.equal(
		tickets.rows.translations.en.subtitleTemplate,
		'{reference} · {handlerName} is on it · answer {agreement.dueAt:soon}',
	)
})
