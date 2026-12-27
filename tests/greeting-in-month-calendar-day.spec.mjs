#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// greeting-in-month-calendar-day.spec.mjs: "deze maand" counts a date-only
// value on the client's own calendar, so a date on the 1st stays in its own
// month in every time zone (greeting-status-line, board conduction/PtHome).
// Each zone runs in a child process, because TZ is read once per process.
//
// Usage:
//   node --test tests/greeting-in-month-calendar-day.spec.mjs

import assert from 'node:assert/strict'
import { execFileSync } from 'node:child_process'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const module = fileURLToPath(
	new URL('../src/site/components/mijn/statusLine.js', import.meta.url),
)
const zones = ['UTC', 'America/Los_Angeles', 'Pacific/Auckland']

const script = `
import { statusLineIn, statusLineOf } from ${JSON.stringify(module)}
const sentences = statusLineIn([[{
	source: { app: 'shillinq', collection: 'salesInvoices' },
	inMonth: 'dueDate',
	when: [
		{ below: 1, state: 'geen' },
		{ from: 1, state: '{count} vervallen deze maand' },
	],
}]], 'nl')
const said = (dueDate) => statusLineOf(sentences, {
	rowsBySource: { 'shillinq:salesInvoices': [{ dueDate }] },
	locale: 'nl',
	now: new Date(2027, 1, 15, 12),
})
console.log(JSON.stringify({ first: said('2027-02-01'), last: said('2027-01-31') }))
`

for (const zone of zones) {
	test(`a date on the 1st counts in its own month, the last day of the month before does not (${zone})`, () => {
		const out = execFileSync(
			process.execPath,
			['--input-type=module', '-e', script],
			{ env: { ...process.env, TZ: zone }, encoding: 'utf8' },
		)
		const { first, last } = JSON.parse(out)
		assert.match(first, /vervallen deze maand/u)
		assert.doesNotMatch(last, /vervallen deze maand/u)
	})
}
