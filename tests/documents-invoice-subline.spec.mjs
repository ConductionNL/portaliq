// SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtDocuments: each invoice row of Alle documenten carries a
// sub-line under its name that says what the invoice is for ('2026-099 ·
// Portaliq fase 1'). The line comes from the invoice's own description
// (shillinq's invoiceNote), the same value the invoice cards show.
//
// @spec openspec/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { authoredSources, recordRows } from '../src/site/widgets/nlOwnRecordList/records.js'

const site = JSON.parse(readFileSync(new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url), 'utf8'))

/**
 * The widget with an id, anywhere in the site.
 *
 * @param {*} node Part of the site.
 * @param {string} id The widget id.
 * @return {object|null} The widget.
 */
function widget(node, id) {
	if (Array.isArray(node)) {
		for (const item of node) {
			const found = widget(item, id)
			if (found) return found
		}
		return null
	}
	if (node && typeof node === 'object') {
		if (node.id === id) return node
		for (const value of Object.values(node)) {
			const found = widget(value, id)
			if (found) return found
		}
	}
	return null
}

for (const [id, locale] of [['mc-docs-all', 'nl'], ['mc-docs-en-all', 'en']]) {
	test(`${id}: an invoice row shows its description under its name`, () => {
		const all = widget(site, id)
		assert.ok(all, `${id} is on the site`)
		const invoices = all.props.sources.filter((source) => source.collection === 'salesInvoices')
		assert.equal(invoices.length, 1)
		assert.equal(invoices[0].meta, 'invoiceNote')

		const sources = authoredSources(invoices, locale)
		const store = {
			'shillinq:salesInvoices': [
				{ id: 'i1', invoiceNumber: '2026-099', invoiceNote: 'Portaliq fase 1', invoiceDate: '2026-10-15', lifecycleState: 'paid' },
				{ id: 'i2', invoiceNumber: '2026-118', invoiceDate: '2026-12-01', lifecycleState: 'issued' },
			],
		}
		const rows = recordRows(sources, store, locale)
		const byTitle = Object.fromEntries(rows.map((row) => [row.title, row.meta]))
		assert.equal(Object.values(byTitle).filter((meta) => meta === 'Portaliq fase 1').length, 1)
		assert.equal(rows.find((row) => row.title.endsWith('2026-118')).meta, '', 'an invoice without a description draws no sub-line')
	})
}
