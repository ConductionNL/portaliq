// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A note may show the merged log of a block's rows.
//
// @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { blockNotesFor } from '../src/site/components/mijn/blockNotes.js'
import {
	buttonActionsOf,
	logOf,
	MAX_LINES,
	MAX_ROWS,
	mergeLog,
	readLog,
	rowIdsFor,
} from '../src/site/components/mijn/handoverLog.js'

const ACTIONS = [
	{ id: 'credentialLog', sensitive: false },
	{ id: 'revealCredential', sensitive: true },
]
const note = (log) => ({ log })

test('one log for the environment: both rows merged, newest first', () => {
	const merged = mergeLog([
		{
			results: [
				{ at: '2026-12-20T10:00:00Z', actorName: 'Sanne', text: 'Bekeken' },
				{
					at: '2026-12-22T10:00:00Z',
					actorName: 'Sanne',
					text: 'Bevestigd',
				},
				{
					at: '2026-12-18T10:00:00Z',
					actorName: 'Platform',
					text: 'Verstuurd',
				},
			],
		},
		{
			results: [
				{ at: '2026-12-21T09:00:00Z', actorName: 'Daan', text: 'Bekeken' },
				{
					at: '2026-12-19T09:00:00Z',
					actorName: 'Platform',
					text: 'Verstuurd',
				},
			],
		},
	])
	assert.deepEqual(
		merged.map((line) => line.at.slice(0, 10)),
		['2026-12-22', '2026-12-21', '2026-12-20', '2026-12-19', '2026-12-18'],
	)
	assert.equal(merged[0].actorName, 'Sanne')
})

test('a failed call adds no lines and hides no other row', () => {
	const merged = mergeLog([
		null,
		{ results: [{ at: '2026-12-20T10:00:00Z', text: 'Bekeken' }] },
		undefined,
	])
	assert.equal(merged.length, 1)
	assert.equal(merged[0].text, 'Bekeken')
})

test('nothing logged: no line', () => {
	assert.deepEqual(mergeLog([{ results: [] }, {}]), [])
	assert.deepEqual(mergeLog(null), [])
})

test('a line without a time or a text is dropped', () => {
	assert.deepEqual(
		mergeLog([
			{
				results: [
					{ text: 'x' },
					{ at: '2026-12-20T10:00:00Z', text: ' ' },
					'x',
				],
			},
		]),
		[],
	)
})

test('at most twenty lines are kept, the newest', () => {
	const results = Array.from({ length: 30 }, (_, n) => ({
		at: new Date(Date.UTC(2026, 11, 1 + n)).toISOString(),
		text: `line ${n}`,
	}))
	const merged = mergeLog([{ results }])
	assert.equal(merged.length, MAX_LINES)
	assert.equal(merged[0].text, 'line 29')
})

test('rows are asked once each, at most ten', () => {
	const rows = [
		...Array.from({ length: 14 }, (_, n) => ({ itemId: `i${n}` })),
		{ itemId: 'i0' },
		{ itemId: '' },
		{},
	]
	const ids = rowIdsFor(rows, 'itemId')
	assert.equal(ids.length, MAX_ROWS)
	assert.deepEqual(ids.slice(0, 2), ['i0', 'i1'])
	assert.deepEqual(rowIdsFor(null, 'itemId'), [])
})

test('a well-formed log is kept', () => {
	assert.deepEqual(
		logOf(note({ action: 'credentialLog', rowField: 'itemId' }), ACTIONS),
		{ action: 'credentialLog', rowField: 'itemId' },
	)
})

test('a malformed log is left out', () => {
	assert.equal(logOf(note({ rowField: 'itemId' }), ACTIONS), null)
	assert.equal(logOf(note({ action: 'credentialLog' }), ACTIONS), null)
	assert.equal(
		logOf(note({ action: 'credentialLog', rowField: 'item id' }), ACTIONS),
		null,
	)
	assert.equal(logOf(note('credentialLog'), ACTIONS), null)
	assert.equal(logOf({}, ACTIONS), null)
})

test('an action the app does not declare is left out', () => {
	assert.equal(logOf(note({ action: 'nope', rowField: 'itemId' }), ACTIONS), null)
	assert.equal(
		logOf(note({ action: 'credentialLog', rowField: 'itemId' }), null),
		null,
	)
})

test('a sensitive action is refused', () => {
	assert.equal(
		logOf(note({ action: 'revealCredential', rowField: 'itemId' }), ACTIONS),
		null,
	)
})

test('the rows are read through one call each and merged; a refusal or a throw adds nothing', async () => {
	const asked = []
	const lines = await readLog(
		async (id) => {
			asked.push(id)
			if (id === 'b') {
				return { ok: false, status: 404 }
			}
			if (id === 'c') {
				throw new Error('network')
			}
			return {
				ok: true,
				body: {
					results: [{ at: '2026-12-20T10:00:00Z', text: `log of ${id}` }],
				},
			}
		},
		['a', 'b', 'c', 'd'],
	)
	assert.deepEqual(asked, ['a', 'b', 'c', 'd'])
	assert.deepEqual(
		lines.map((line) => line.text),
		['log of a', 'log of d'],
	)
})

test('a note keeps the log it names through the note shaping', () => {
	const shaped = blockNotesFor(
		[
			{
				collection: 'credentialHandovers',
				at: 'top',
				title: 'Logboek',
				text: 'Zelfde als het platform ziet.',
				log: { action: 'credentialLog', rowField: 'itemId' },
			},
		],
		{
			app: 'keepiq',
			collection: 'credentialHandovers',
			type: 'collection',
			locale: 'nl',
		},
	)
	assert.deepEqual(shaped[0].log, { action: 'credentialLog', rowField: 'itemId' })
	const bad = blockNotesFor(
		[
			{
				collection: 'credentialHandovers',
				text: 'x',
				log: { action: 'a b', rowField: 'itemId' },
			},
		],
		{ collection: 'credentialHandovers', locale: 'nl' },
	)
	assert.equal(bad[0].log, undefined)
})

test('mijn-commonground places the log under the access details, nl and en', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	)
	const notes = site.portal?.blockNotes ?? []
	const log = notes.find((one) => one?.log)
	assert.ok(log, 'a block note names the log')
	assert.deepEqual(log.log, { action: 'credentialLog', rowField: 'itemId' })
	assert.match(log.text, /hetzelfde als wat het platform ziet/)
	assert.match(log.translations.en.text, /same as what the platform sees/)
})

test('the action a note shows as its log gets no button on the rows', () => {
	const actions = [
		{ id: 'revealCredential' },
		{ id: 'credentialLog' },
		{ id: 'confirmCredential' },
	]
	const notes = [
		{ title: 'Zo werkt het' },
		note({ action: 'credentialLog', rowField: 'itemId' }),
	]
	assert.deepEqual(
		buttonActionsOf(actions, notes).map((action) => action.id),
		['revealCredential', 'confirmCredential'],
	)
})

test('without a log note every row action keeps its button', () => {
	const actions = [{ id: 'revealCredential' }, { id: 'credentialLog' }]
	assert.deepEqual(buttonActionsOf(actions, [{ title: 'Zo werkt het' }]), actions)
	assert.deepEqual(buttonActionsOf(actions, undefined), actions)
	assert.deepEqual(buttonActionsOf(undefined, []), [])
})
