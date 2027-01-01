/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The `cards` display of the own-record list: one card per row whatever its
 * status, as board conduction/PtDocuments draws 'Facturen' (invoice-cards-any-state,
 * REQ-CDO-016).
 *
 * @spec openspec/changes/invoice-cards-any-state/specs/client-documents-overview/spec.md
 */

import assert from 'node:assert/strict'
import test from 'node:test'
import { cardRowsFor, displayIn } from '../src/site/widgets/nlOwnRecordList/records.js'

const ROWS = [
	{ key: 'c', title: 'Factuur 2026-118', status: 'Open', open: true },
	{ key: 'b', title: 'Factuur 2026-107', status: 'Betaald', open: false },
	{ key: 'a', title: 'Factuur 2026-099', status: 'Betaald', open: false },
]

test('cards is a display of its own', () => {
	assert.equal(displayIn('cards'), 'cards')
	assert.equal(displayIn('open-cards'), 'open-cards')
	assert.equal(displayIn('grid'), 'table')
	assert.equal(displayIn(undefined), 'table')
})

test('cards shows every row, paid ones included, in the order given', () => {
	assert.deepEqual(
		cardRowsFor(ROWS, 'cards').map((row) => row.title),
		['Factuur 2026-118', 'Factuur 2026-107', 'Factuur 2026-099'],
	)
})

test('open-cards still shows only the open rows', () => {
	assert.deepEqual(
		cardRowsFor(ROWS, 'open-cards').map((row) => row.title),
		['Factuur 2026-118'],
	)
})

test('no rows give no cards', () => {
	assert.deepEqual(cardRowsFor([], 'cards'), [])
	assert.deepEqual(cardRowsFor(null, 'cards'), [])
})
