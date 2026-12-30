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

// A pairs block may pick its own facts (board conduction/PtEnvironment:
// Nextcloud, Host, Pakket, Klant sinds), headed in the page language.
// @spec openspec/changes/collection-row-pairs/specs/portal-contribution-contract/spec.md#requirement-a-pairs-block-may-pick-its-own-facts
test('a block picks and heads its own facts, in its own order', async () => {
	const { blockCollectionOf } = await import('../src/site/lib/blockLayout.js')
	const collection = { columns, label: 'Omgevingen' }
	const block = {
		columns: [
			{ field: 'nextcloudVersion', label: 'Nextcloud' },
			{ field: 'hostingParty', label: 'Host' },
			{ field: 'package', label: 'Pakket', labels: { en: 'Package' } },
			{
				field: 'clientSince',
				label: 'Klant sinds',
				labels: { en: 'Customer since' },
				render: 'longDate',
			},
		],
	}
	const nl = blockCollectionOf({ collection, block, locale: 'nl' })
	assert.deepEqual(
		nl.columns.map((c) => [c.field, c.label]),
		[
			['nextcloudVersion', 'Nextcloud'],
			['hostingParty', 'Host'],
			['package', 'Pakket'],
			['clientSince', 'Klant sinds'],
		],
	)
	assert.equal(nl.columns[3].render, 'longDate')
	assert.equal(nl.label, 'Omgevingen')
	const en = blockCollectionOf({ collection, block, locale: 'en' })
	assert.deepEqual(
		en.columns.map((c) => c.label),
		['Nextcloud', 'Host', 'Package', 'Customer since'],
	)
	const row = {
		nextcloudVersion: '31.0.4',
		hostingParty: 'Procolix',
		package: 'Plus',
		host: 'x.nl',
	}
	assert.deepEqual(rowPairs(row, { columns: nl.columns, cellText }), [
		{ label: 'Nextcloud', value: '31.0.4' },
		{ label: 'Host', value: 'Procolix' },
		{ label: 'Pakket', value: 'Plus' },
	])
})

test('a block without columns or words draws the collection as declared', async () => {
	const { blockCollectionOf } = await import('../src/site/lib/blockLayout.js')
	const collection = { columns }
	assert.equal(
		blockCollectionOf({ collection, block: { display: 'pairs' }, locale: 'nl' }),
		collection,
	)
	assert.equal(
		blockCollectionOf({
			collection: null,
			block: { columns: ['host'] },
			locale: 'nl',
		}),
		null,
	)
})

test("Mijn Conduction picks the board's four facts for the environment", () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const entry = site.portal.blockLayout.find(
		(b) => b.collection === 'clientEnvironments' && b.display === 'pairs',
	)
	assert.deepEqual(
		entry.columns.map((c) => c.field),
		['nextcloudVersion', 'hostingParty', 'packageName', 'clientSince'],
	)
})

test('a long date writes its month out, per language', async () => {
	const { formatCell } =
		await import('../src/site/components/collections/cells.js')
	const t = (text) => text
	assert.equal(
		formatCell('2024-03-14', 'longDate', { locale: 'nl', t }),
		'14 maart 2024',
	)
	assert.equal(
		formatCell('2024-03-14', 'longDate', { locale: 'en', t }),
		'March 14, 2024',
	)
	assert.equal(formatCell('soon', 'longDate', { locale: 'nl', t }), 'soon')
})
