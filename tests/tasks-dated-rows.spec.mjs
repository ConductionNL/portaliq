#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// tasks-dated-rows.spec.mjs: what one row of a tasks block with
// `display: rows` shows (tasks-as-dated-rows), as the plain function it draws from.
//
// Usage:
//   node --test tests/tasks-dated-rows.spec.mjs
//
// @spec openspec/changes/archive/2026-12-06-tasks-as-dated-rows/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { datedTaskParts } from '../src/site/components/mijn/datedTaskRows.js'
import { taskRows } from '../src/site/components/mijn/rows.js'

const today = new Date('2026-12-06T09:00:00')
const words = {
	'No date': 'Geen datum',
	'no later than {date}': 'uiterlijk {date}',
}
const tr = (key, vars = {}) => (words[key] || key).replace(/\{(\w+)\}/g, (m, k) => vars[k] ?? m)

const block = {
	display: 'rows',
	textFields: ['missingItems'],
	subtitleFields: ['caseIdentifier', 'caseTitle'],
	subtitleFormats: { caseIdentifier: 'Zaak {value}' },
	dueInLine: true,
	badgeSoon: 'Wacht op jou',
	badgeLater: 'Geen haast',
}

test('a due task reads as a date tile, its text, a meta line and the soon badge', () => {
	const parts = datedTaskParts(
		{
			title: 'Stuur het huurcontract van Marktplein 4 mee',
			due: '2026-12-10',
			row: {
				caseIdentifier: 'HR-2026-0431',
				caseTitle: 'Nevenvestiging',
				missingItems: ['Voor je nevenvestiging hebben we een bewijs van het adres nodig.', 'Een foto mag.'],
			},
		},
		block,
		today,
		tr,
		'nl',
	)
	assert.equal(parts.day, '10')
	assert.equal(parts.month, 'dec')
	assert.equal(parts.dated, true)
	assert.equal(parts.text, 'Voor je nevenvestiging hebben we een bewijs van het adres nodig. Een foto mag.')
	assert.equal(parts.meta, 'Zaak HR-2026-0431 · Nevenvestiging · uiterlijk 10 december')
	assert.deepEqual(parts.badge, { label: 'Wacht op jou', tone: 'warning' })
})

test('a task without a due day reads "Geen datum" and the later badge', () => {
	const parts = datedTaskParts(
		{ title: 'Kies hoe je post van KVK wilt ontvangen', due: '', row: { caseTitle: 'Instelling van je account' } },
		block,
		today,
		tr,
		'nl',
	)
	assert.equal(parts.day, '–')
	assert.equal(parts.month, 'Geen datum')
	assert.equal(parts.dated, false)
	assert.equal(parts.meta, 'Instelling van je account')
	assert.deepEqual(parts.badge, { label: 'Geen haast', tone: 'info' })
})

test('a task due past soonDays takes the later badge; no badge texts give no badge', () => {
	const entry = { title: 'x', due: '2027-01-05', row: {} }
	assert.equal(datedTaskParts(entry, block, today, tr, 'nl').badge.label, 'Geen haast')
	assert.equal(datedTaskParts(entry, { ...block, soonDays: 60 }, today, tr, 'nl').badge.label, 'Wacht op jou')
	assert.equal(datedTaskParts(entry, { display: 'rows' }, today, tr, 'nl').badge, null)
})

test('the tasks block draws the rows display with the first button primary', () => {
	const vue = readFileSync(new URL('../src/site/components/mijn/TasksBlock.vue', import.meta.url), 'utf8')
	assert.match(vue, /block\.display === 'rows'/)
	assert.match(vue, /index\s*===\s*0\s*\?\s*'utrecht-button--primary-action'\s*:\s*'utrecht-button--secondary-action'/)
})

test('a text field may name a key inside a list of rows (task-rows-measures)', () => {
	const parts = datedTaskParts(
		{
			title: 'Stuur het huurcontract van Marktplein 4 mee',
			due: '2026-12-10',
			row: {
				missingItems: [
					{ item: 'Een huurcontract of een koopakte is genoeg.', received: false },
					{ item: 'Een foto of scan mag.', received: false },
				],
			},
		},
		{ ...block, textFields: ['missingItems.item'] },
		today,
		tr,
		'nl',
	)
	assert.equal(parts.text, 'Een huurcontract of een koopakte is genoeg. Een foto of scan mag.')
})

test('a list of rows under a plain text field still yields no text', () => {
	const parts = datedTaskParts(
		{ title: 'X', due: null, row: { missingItems: [{ item: 'Y' }] } },
		block,
		today,
		tr,
		'nl',
	)
	assert.equal(parts.text, '')
})

test('undatedWhen shows a listed row without a date; other rows keep theirs (tasks-undated-when)', () => {
	const rows = [
		{ id: 'a', summary: 'Stuur het huurcontract mee', kind: 'aanvulling', hersteltermijn: '2026-12-10' },
		{ id: 'b', summary: 'Kies hoe je post wilt ontvangen', kind: 'verduidelijking', hersteltermijn: '2027-01-05' },
	]
	const block = { dueField: 'hersteltermijn', titleFields: ['summary'], undatedWhen: { field: 'kind', in: ['verduidelijking'] } }
	const list = taskRows(rows, block, {}, today)
	assert.deepEqual(list.map((entry) => [entry.id, entry.due]), [['a', '2026-12-10'], ['b', '']])
	const plain = taskRows(rows, { dueField: 'hersteltermijn', titleFields: ['summary'] }, {}, today)
	assert.deepEqual(plain.map((entry) => entry.due), ['2026-12-10', '2027-01-05'])
	const parts = datedTaskParts(list[1], { display: 'rows', dueInLine: true, badgeSoon: 'Wacht op jou', badgeLater: 'Geen haast' }, today, tr, 'nl')
	assert.equal(parts.dated, false)
	assert.equal(parts.month, 'Geen datum')
	assert.deepEqual(parts.badge, { label: 'Geen haast', tone: 'info' })
})
