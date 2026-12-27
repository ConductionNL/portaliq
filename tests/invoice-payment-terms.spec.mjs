// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtInvoices: beside the invoices, Mijn Conduction states the
// client's own payment agreement (from shillinq's myBilling the term, how
// invoices arrive and where to; from the client's contract the purchase order
// and contract number) and offers to ask about an invoice. Every value comes
// from the client's own rows; the site writes no number of its own.
//
// @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-invoices-page-states-the-clients-payment-agreement-req-cdo-008

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { authoredFacts } from '../src/site/widgets/nlOwnFacts/facts.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const site = JSON.parse(
	readFileSync(
		join(ROOT, 'lib', 'Settings', 'sites', 'mijn-conduction.json'),
		'utf8',
	),
)

const invoicePages = site.pages.filter(
	(page) => page.route === '/documenten/facturen',
)

test('the invoices page states the payment agreement in Dutch and English', () => {
	assert.deepEqual(invoicePages.map((page) => page.locale).sort(), ['en', 'nl'])
	for (const page of invoicePages) {
		const cards = page.body.widgets.filter(
			(widget) => widget.widgetKey === 'nlOwnFacts',
		)
		assert.equal(cards.length, 1, `${page.locale}: one agreement card`)
		const { props } = cards[0]
		assert.equal(props.app, 'shillinq')
		assert.equal(props.collection, 'myBilling')
		const facts = authoredFacts(props.fields, page.locale)
		assert.deepEqual(
			facts.map((fact) => fact.field),
			[
				'paymentTermDays',
				'deliveryMethod',
				'invoiceEmail',
				'address',
				'purchaseOrderNumber',
				'contractNumber',
			],
		)
		assert.ok(facts[0].suffix !== '', 'the term says what the days count from')
		for (const fact of facts.slice(1, 4)) {
			assert.equal(fact.from, null, `${fact.field} reads myBilling itself`)
		}
		assert.deepEqual(
			Object.keys(facts[1].valueLabels).sort(),
			['email', 'none', 'peppol', 'post'],
			'every way an invoice can arrive has words',
		)
		for (const fact of facts.slice(4)) {
			assert.deepEqual(fact.from, {
				app: 'pipelinq',
				collection: 'clientContracts',
			})
		}
	}
})

test('the invoices page offers to ask about an invoice on the tickets page', () => {
	for (const page of invoicePages) {
		const note = page.body.widgets.find(
			(widget) =>
				widget.widgetKey === 'nlNote'
				&& Array.isArray(widget.props?.buttons),
		)
		assert.ok(note, `${page.locale}: a question card`)
		assert.deepEqual(
			note.props.buttons.map((button) => button.href),
			['/mijn/pipelinq/organisationRequests'],
		)
	}
})

test('the agreement cards do not overlap the folders or the list', () => {
	for (const page of invoicePages) {
		const boxes = page.body.widgets.map((widget) => ({
			id: widget.id,
			x: widget.gridX,
			y: widget.gridY,
			w: widget.gridWidth,
			h: widget.gridHeight,
		}))
		for (const a of boxes) {
			for (const b of boxes) {
				if (a.id >= b.id) {
					continue
				}
				const apart =
					a.x + a.w <= b.x
					|| b.x + b.w <= a.x
					|| a.y + a.h <= b.y
					|| b.y + b.h <= a.y
				assert.ok(apart, `${a.id} and ${b.id} overlap`)
			}
		}
	}
})
