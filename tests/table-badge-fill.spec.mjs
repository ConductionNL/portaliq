// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A table badge may be filled per value from the portal's tokens (board
// commonground/PtInvoices: "Betaald" green on pale green in a pill).
//
// @spec openspec/changes/table-badge-fill/specs/portal-contribution-contract/spec.md#requirement-a-table-badge-may-be-filled-per-value

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { renderSfc } from './support/render-sfc.mjs'

const TABLE = 'src/site/components/collections/CollectionTable.vue'
const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

test("a badge cell names its value's fill and words tokens, with plain fallbacks", async () => {
	const html = await renderSfc(TABLE, {
		collection: {
			kind: 'invoices',
			columns: [
				{ field: 'invoiceNumber', label: 'Factuur' },
				{ field: 'lifecycleState', label: 'Status', render: 'badge' },
			],
		},
		objects: [{ id: 'a', invoiceNumber: 'CD-NW-008', lifecycleState: 'paid' }],
		locale: 'nl',
	})
	const badge = html.slice(html.indexOf('pq-collection-table__badge'))
	assert.match(
		badge,
		/--pq-badge-fill: ?var\(--nldesign-website-table-badge-paid-background, transparent\)/,
	)
	assert.match(
		badge,
		/--pq-badge-text: ?var\(--nldesign-website-table-badge-paid-text-color, currentColor\)/,
	)
})

test('the badge draws the fill and words, so unset tokens leave it as it was', () => {
	const style = read(TABLE).split('<style')[1]
	const rule = style.slice(style.indexOf('.pq-collection-table__badge {'))
	assert.match(rule, /background-color: var\(--pq-badge-fill, transparent\);/)
	assert.match(rule, /color: var\(--pq-badge-text, currentColor\);/)
})

test('mijn-commonground draws its invoice status as a filled pill', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const invoices = site.portal.blockLayout.find(
		(entry) => entry.collection === 'salesInvoices',
	)
	const status = invoices.columns.find(
		(column) => column.field === 'lifecycleState',
	)
	assert.equal(status.render, 'badge')
	assert.equal(
		site.portal.tokens['--nldesign-website-table-badge-paid-background'],
		'#e3f4e8',
	)
	assert.equal(
		site.portal.tokens[
			'--nldesign-website-table-badge-lifecyclestate-padding-inline'
		],
		'10px',
	)
})
