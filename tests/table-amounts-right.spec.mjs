// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A table column of amounts (`render: currency`) stands right in figures of one
// width, heading included (board commonground/PtInvoices "Bedrag (zonder btw)").
//
// @spec openspec/changes/table-amounts-right/specs/portal-contribution-contract/spec.md#requirement-a-table-column-of-amounts-stands-right

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { renderSfc } from './support/render-sfc.mjs'

const TABLE = 'src/site/components/collections/CollectionTable.vue'
const COLLECTION = {
	kind: 'invoices',
	columns: [
		{ field: 'invoiceNumber', label: 'Factuur' },
		{ field: 'netAmount', label: 'Bedrag (zonder btw)', render: 'currency' },
		{ field: 'lifecycleState', label: 'Status' },
	],
}

test('the amount column and its heading stand right; the other columns do not', async () => {
	const html = await renderSfc(TABLE, {
		collection: COLLECTION,
		objects: [
			{
				id: 'a',
				invoiceNumber: 'CD-NW-009',
				netAmount: 1340,
				lifecycleState: 'Open',
			},
		],
		locale: 'nl',
	})
	const heads = html
		.split('<th ')
		.slice(1)
		.map((h) => h.split('</th>')[0])
	assert.match(
		heads[1],
		/utrecht-table__header-cell--numeric-column/,
		'the amount heading stands right',
	)
	assert.doesNotMatch(heads[0], /numeric-column/)
	assert.doesNotMatch(heads[2], /numeric-column/)
	const cells = html
		.split('<td ')
		.slice(1)
		.map((c) => c.split('</td>')[0])
	assert.match(
		cells[1],
		/utrecht-table__cell--numeric-column/,
		'the amount cell stands right',
	)
	assert.match(
		cells[1],
		/utrecht-table__cell--numeric-data/,
		'in figures of one width',
	)
	assert.match(cells[1], /1\.340,00/)
	assert.doesNotMatch(cells[2], /numeric-column/)
})

test('the styles put amounts right, and at the start again as label-and-value rows', () => {
	const source = readFileSync(new URL(`../${TABLE}`, import.meta.url), 'utf8')
	const style = source.slice(source.indexOf('<style'))
	assert.match(
		style,
		/\.utrecht-table__cell--numeric-column \{\n\ttext-align: end;/,
	)
	const narrow = style.slice(
		style.indexOf('@container pq-collection-table (max-width: 30rem)'),
	)
	assert.match(
		narrow,
		/\.utrecht-table__cell--numeric-column \{\n\t\ttext-align: start;/,
	)
})
