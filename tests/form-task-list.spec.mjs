// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A form in parts as a task list beside the form (board frankendesk/PtForm).

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { numbersLine, taskList } from '../src/site/components/forms/taskList.js'

const FLOW = [
	{ id: 'wie', title: 'Wie verhuist' },
	{ id: 'datum', title: 'Verhuisdatum' },
	{ id: 'adres', title: 'Nieuw adres' },
	{ id: 'bewijs', title: 'Bewijs van het adres' },
	{ id: 'controleren', title: 'Controleren en indienen', review: true },
]

test('the board: on part 3 two of four are done, 3 is busy, 4 to do, the review comes after', () => {
	const list = taskList(FLOW, 2)
	assert.deepEqual(
		list.tasks.map((task) => [task.number, task.state]),
		[
			[1, 'done'],
			[2, 'done'],
			[3, 'now'],
			[4, 'todo'],
			[null, 'after'],
		],
	)
	assert.equal(list.done, 2)
	assert.equal(list.total, 4)
	assert.equal(
		numbersLine('{n} van {m} onderdelen klaar', list.done, list.total),
		'2 van 4 onderdelen klaar',
	)
})

test('on the review every part is done and the review is busy', () => {
	const list = taskList(FLOW, 4)
	assert.deepEqual(
		list.tasks.map((task) => task.state),
		['done', 'done', 'done', 'done', 'now'],
	)
	assert.equal(list.done, 4)
})

test('a flow without a review counts every step, and nothing breaks on no flow', () => {
	assert.equal(taskList(FLOW.slice(0, 2), 0).total, 2)
	assert.deepEqual(taskList(undefined, 0), { tasks: [], done: 0, total: 0 })
})

test('back on part 1 after reaching part 3, parts 1 and 2 stay done and 1 is busy', () => {
	const list = taskList(FLOW, 0, 2)
	assert.deepEqual(
		list.tasks.map((task) => task.state),
		['now', 'done', 'todo', 'todo', 'after'],
	)
	assert.equal(list.done, 1)
})
