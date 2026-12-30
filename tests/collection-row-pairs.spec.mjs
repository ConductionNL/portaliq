// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// collection-row-pairs.spec.mjs: a collection row drawn as label and value
// pairs (board conduction/PtEnvironment), and the portal's blockLayout
// accepting `pairs` for a collection block.
//
//   node --test tests/collection-row-pairs.spec.mjs
//
// @spec openspec/changes/collection-row-pairs/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-row-as-label-and-value-pairs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { DISPLAYS } from '../src/site/lib/blockLayout.js'
import { rowPairs } from '../src/site/lib/rowPairs.js'

const columns = [
	{ field: 'host', label: 'Adres', render: 'text' },
	{ field: 'package', label: 'Pakket', render: 'text' },
	{ field: 'nextcloudVersion', label: 'Nextcloud', render: 'text' },
	{ field: 'users', label: 'Gebruikers', render: 'text' },
	{ field: 'status', label: 'Status', render: 'text' },
	{ field: 'id', label: '', render: 'open' },
]
const cellText = (row, column) => row[column.field]

test('a row reads as its columns, in order, label over value', () => {
	const row = {
		host: 'zuiddrecht.cloud.conduction.nl',
		package: 'Plus',
		nextcloudVersion: '31.0.4',
		users: '212',
		status: 'Actief',
		id: 'e-1',
	}
	assert.deepEqual(rowPairs(row, { columns, cellText }), [
		{ label: 'Adres', value: 'zuiddrecht.cloud.conduction.nl' },
		{ label: 'Pakket', value: 'Plus' },
		{ label: 'Nextcloud', value: '31.0.4' },
		{ label: 'Gebruikers', value: '212' },
		{ label: 'Status', value: 'Actief' },
	])
})

test('an empty cell and the open column are left out', () => {
	const row = {
		host: 'a.example',
		package: '',
		nextcloudVersion: null,
		users: ' ',
		status: 'Actief',
		id: 'e-1',
	}
	assert.deepEqual(rowPairs(row, { columns, cellText }), [
		{ label: 'Adres', value: 'a.example' },
		{ label: 'Status', value: 'Actief' },
	])
	assert.deepEqual(rowPairs({}, { columns: null, cellText }), [])
})

test('a portal may give a collection block the pairs display', () => {
	assert.ok(DISPLAYS.collection.includes('pairs'))
	assert.ok(DISPLAYS.collection.includes('list'))
})

test('mijn-conduction draws the environment as pairs (board conduction/PtEnvironment)', () => {
	const portal = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	).portal
	const entry = portal.blockLayout.find(
		(block) =>
			block.app === 'stackiq'
			&& block.page === 'clientEnvironments'
			&& block.collection === 'clientEnvironments',
	)
	assert.ok(entry, 'a blockLayout entry for the environment table')
	assert.equal(entry.type, 'collection')
	assert.equal(entry.display, 'pairs')
})
