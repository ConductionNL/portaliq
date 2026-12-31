#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// usage-line-notes.spec.mjs: a line of the own usage block may carry a note
// under its bar (board commonground/PtStart, "8 licenties vrij"). The note
// reads in the page language, fills the line's own figures, takes its warning
// text while the line is almost full (and then stands in for the chip), and
// is left out when it names a figure the line does not have.
//
// Usage:
//   node --test tests/usage-line-notes.spec.mjs
//
// @spec openspec/changes/archive/2026-12-26-usage-line-notes/specs/client-environment-status/spec.md#requirement-a-usage-line-may-carry-a-note-under-its-bar

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	contractedFigures,
	notedLines,
	usageEnvironment,
	usageLines,
} from '../src/site/widgets/nlOwnUsage/usage.js'

function tr(key, vars = {}) {
	return Object.entries(vars).reduce(
		(text, [name, value]) => text.split(`{${name}}`).join(String(value)),
		key,
	)
}

/**
 * @param {object} line A line.
 * @param {unknown} notes The placement's notes.
 * @param {string} language The page language.
 * @return {object} The line with its note.
 */
function noted(line, notes, language) {
	return notedLines([line], { notes, language })[0]
}

/**
 * @param {object} line A line.
 * @param {unknown} notes The placement's notes.
 * @param {string} language The page language.
 * @return {string} The line's note.
 */
function usageNote(line, notes, language) {
	return noted(line, notes, language).note
}

/**
 * @param {object} line A line.
 * @param {unknown} notes The placement's notes.
 * @param {string} language The page language.
 * @return {boolean} Whether a warning note stands in for the chip.
 */
function warningNoted(line, notes, language) {
	return noted(line, notes, language).warningNoted
}

const notes = {
	storage: {
		note: 'Back-ups tellen niet mee.',
		notes: { en: 'Back-ups do not count.' },
		warning: 'Bijna vol. Breid je opslag uit, of ruim oude versies op.',
		warnings: {
			en: 'Almost full. Extend your storage, or clear out old versions.',
		},
	},
	users: {
		warns: false,
		note: '{left} licenties vrij. Het aantal mag elke maand anders zijn.',
		notes: { en: '{left} licences free. The number may differ every month.' },
	},
}

const environment = { id: 'env-1', storageUsedBytes: 1840000000000, usersTotal: 412 }
const subscription = [
	{ id: 'sub-1', contractedStorageBytes: 2000000000000, contractedSeats: 420 },
]
const fields = {
	storageField: 'contractedStorageBytes',
	licencesField: 'contractedSeats',
}

test('board commonground/PtStart: two meters, each with its note, storage almost full', () => {
	const plain = usageLines(
		usageEnvironment([environment], ''),
		contractedFigures(subscription, environment, fields),
		tr,
		'nl',
	)
	assert.deepEqual(
		plain.map((line) => [line.key, line.percent, line.warning]),
		[
			['storage', '92%', true],
			['users', '98%', true],
		],
	)
	const lines = notedLines(plain, { notes, language: 'nl' })
	assert.deepEqual(
		lines.map((line) => [line.key, line.warning, line.warningNoted, line.note]),
		[
			[
				'storage',
				true,
				true,
				'Bijna vol. Breid je opslag uit, of ruim oude versies op.',
			],
			[
				'users',
				false,
				false,
				'8 licenties vrij. Het aantal mag elke maand anders zijn.',
			],
		],
		'the storage warning note stands in for the "Bijna vol" chip; licences that may differ every month never warn',
	)
	assert.deepEqual(
		notedLines(plain, { notes: null, language: 'nl' }).map((line) => [
			line.warning,
			line.note,
			line.warningNoted,
		]),
		[
			[true, '', false],
			[true, '', false],
		],
		'without notes a line keeps its tone and chip',
	)
})

test('the note reads in the page language, and the plain note while the line is not almost full', () => {
	const roomy = [
		{ id: 'sub-1', contractedStorageBytes: 4000000000000, contractedSeats: 420 },
	]
	const lines = usageLines(
		environment,
		contractedFigures(roomy, environment, fields),
		tr,
		'en',
	)
	assert.equal(usageNote(lines[0], notes, 'en'), 'Back-ups do not count.')
	assert.equal(
		usageNote(lines[1], notes, 'en'),
		'8 licences free. The number may differ every month.',
	)
	assert.equal(warningNoted(lines[0], notes, 'en'), false)
	assert.equal(
		usageNote(lines[0], notes, 'de'),
		'Back-ups tellen niet mee.',
		'a language without its own text reads the site text',
	)
})

test('a note naming a figure the line does not have is not drawn, never with a made-up number', () => {
	const lines = usageLines(
		environment,
		contractedFigures(null, environment, fields),
		tr,
		'nl',
	)
	assert.equal(
		usageNote(lines[1], notes, 'nl'),
		'',
		'without a contract nothing is left, so "{left} licenties vrij" is left out',
	)
	assert.equal(
		usageNote(lines[0], notes, 'nl'),
		'Back-ups tellen niet mee.',
		'a note without figures still stands',
	)
	const usedOnly = { users: { note: '{used} in gebruik' } }
	assert.equal(usageNote(lines[1], usedOnly, 'nl'), '412 in gebruik')
})

test('without notes, or with a note that is not an object, a line draws no note and keeps its chip', () => {
	const lines = usageLines(
		environment,
		contractedFigures(subscription, environment, fields),
		tr,
		'nl',
	)
	for (const value of [
		null,
		undefined,
		[],
		'x',
		{ storage: 'x' },
		{ storage: { note: '  ' } },
	]) {
		assert.equal(usageNote(lines[0], value, 'nl'), '')
		assert.equal(warningNoted(lines[0], value, 'nl'), false)
	}
	assert.equal(
		warningNoted(lines[0], { storage: { note: 'Alleen een noot.' } }, 'nl'),
		false,
		'a plain note does not stand in for the chip',
	)
})

test('mijn-commonground places the meters against the subscription, with the notes of the board', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	)
	const found = []
	const walk = (node) => {
		if (Array.isArray(node)) {
			node.forEach(walk)
		} else if (node && typeof node === 'object') {
			if (node.widgetKey === 'nlOwnUsage') {
				found.push(node.props)
			}
			Object.values(node).forEach(walk)
		}
	}
	walk(site)
	assert.equal(found.length, 1)
	const [props] = found
	assert.equal(props.contractApp, 'shillinq')
	assert.equal(props.contractCollection, 'subscriptions')
	assert.equal(props.storageField, 'contractedStorageBytes')
	assert.equal(props.licencesField, 'contractedSeats')
	assert.match(props.notes.users.note, /\{left\} licenties vrij/)
	assert.ok(props.notes.storage.warning.startsWith('Bijna vol.'))
})

test('board conduction/PtEnvironment: the users note counts today\'s active users', () => {
	const users = { warns: false, note: '{active} actief vandaag', notes: { en: '{active} active today' } }
	const environment = { storageUsedBytes: 612e9, usersTotal: 212, usersActiveToday: 1410 }
	const [storage, people] = usageLines(environment, { storage: null, licences: 250 }, tr, 'nl')

	assert.equal(usageNote(people, { users }, 'nl'), '1.410 actief vandaag')
	assert.equal(usageNote(usageLines(environment, { storage: null, licences: 250 }, tr, 'en')[1], { users }, 'en'), '1,410 active today')
	assert.equal(usageNote(storage, { storage: { note: '{active} actief vandaag' } }, 'nl'), '', 'storage has no count of active users')
})

test('without a count of today\'s active users the note naming it is not drawn', () => {
	const users = { note: '{active} actief vandaag' }
	for (const usersActiveToday of [undefined, null, '', -3, 'many']) {
		const [, people] = usageLines({ storageUsedBytes: 1, usersTotal: 212, usersActiveToday }, { storage: null, licences: null }, tr, 'nl')
		assert.equal(usageNote(people, { users }, 'nl'), '', `usersActiveToday ${String(usersActiveToday)}`)
		assert.equal(people.words.active, undefined)
	}
})
