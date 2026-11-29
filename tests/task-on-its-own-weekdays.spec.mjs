#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// task-on-its-own-weekdays.spec.mjs: a tasks block with `today: {weekdays,
// doneDates}` shows a row only on its own weekdays, until today is among its
// done dates (a-task-on-its-own-weekdays; board esdoornveen/MijnOverzicht).
//
// Usage:
//   node --test tests/task-on-its-own-weekdays.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { isTaskToday, taskRows } from '../src/site/components/mijn/rows.js'

const BLOCK = {
	type: 'tasks',
	collection: 'studentBpvPlacements',
	titleTemplate: 'Je uren van vandaag zijn nog niet geschreven',
	today: { weekdays: 'workdays', doneDates: 'hourDayDates' },
}

const MILAN = {
	id: 'placement-152',
	trainingCompanyName: 'Bakker Techniek BV',
	workdays: [1, 2, 3],
	hourDayDates: ['2026-10-05'],
}

// Local days, as the visitor's own clock counts them.
const MONDAY = new Date(2026, 9, 5, 9, 0)
const TUESDAY = new Date(2026, 9, 6, 9, 0)
const THURSDAY = new Date(2026, 9, 8, 9, 0)
const SUNDAY = new Date(2026, 9, 11, 9, 0)

test('a workday without hours is a task, titled by the plain sentence', () => {
	const rows = taskRows([MILAN], BLOCK, null, TUESDAY)
	assert.equal(rows.length, 1)
	assert.equal(rows[0].title, 'Je uren van vandaag zijn nog niet geschreven')
	assert.equal(rows[0].id, 'placement-152')
})

test('a workday with hours written is not a task', () => {
	assert.equal(isTaskToday(MILAN, BLOCK, MONDAY), false)
	assert.deepEqual(taskRows([MILAN], BLOCK, null, MONDAY), [])
})

test('a date-time among the done dates counts by its date', () => {
	const row = { ...MILAN, hourDayDates: ['2026-10-06T08:00:00+02:00'] }
	assert.equal(isTaskToday(row, BLOCK, TUESDAY), false)
})

test('a day off is not a task', () => {
	assert.equal(isTaskToday(MILAN, BLOCK, THURSDAY), false)
})

test('Sunday is weekday 7', () => {
	assert.equal(isTaskToday({ ...MILAN, workdays: [7] }, BLOCK, SUNDAY), true)
	assert.equal(isTaskToday({ ...MILAN, workdays: [0] }, BLOCK, SUNDAY), false)
})

test('weekdays as digit strings count, empty or absent weekdays never do', () => {
	assert.equal(isTaskToday({ ...MILAN, workdays: ['2'] }, BLOCK, TUESDAY), true)
	assert.equal(isTaskToday({ ...MILAN, workdays: [] }, BLOCK, TUESDAY), false)
	assert.equal(isTaskToday({ id: 'x' }, BLOCK, TUESDAY), false)
	assert.equal(isTaskToday({ ...MILAN, hourDayDates: null }, BLOCK, TUESDAY), true)
})

test('a block without the key keeps every row', () => {
	const plain = { type: 'tasks', collection: 'studentBpvPlacements' }
	assert.equal(isTaskToday(MILAN, plain, THURSDAY), true)
	assert.equal(taskRows([MILAN], plain, null, THURSDAY).length, 1)
	assert.equal(isTaskToday(MILAN, { today: { weekdays: 'workdays' } }, THURSDAY), true)
})

test('with from and until, only inside the row\'s own period', () => {
	const block = { ...BLOCK, today: { ...BLOCK.today, from: 'periodFrom', until: 'periodTo' } }
	const row = { ...MILAN, periodFrom: '2026-08-31', periodTo: '2026-10-06' }
	assert.equal(isTaskToday(row, block, TUESDAY), true)
	assert.equal(isTaskToday({ ...row, periodTo: '2026-10-05' }, block, TUESDAY), false)
	assert.equal(isTaskToday({ ...row, periodFrom: '2026-10-07' }, block, TUESDAY), false)
	assert.equal(isTaskToday({ ...row, periodFrom: null, periodTo: undefined }, block, TUESDAY), true)
	assert.equal(isTaskToday({ ...row, periodTo: '2026-10-06T23:59:00+02:00' }, block, TUESDAY), true)
})
