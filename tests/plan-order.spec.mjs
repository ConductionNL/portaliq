// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The order summary's rules (client-plan-order task 3, REQ-CPO-003). The cases
// mirror tests/Unit/Service/PlanOrderTest.php so the page and the server's
// ticket agree to the cent.
//
// @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	currentOf,
	dayOf,
	orderAction,
	orderSummary,
	prorated,
	quoteRequestOf,
	summaryRows,
	ticketFields,
	ticketOf,
} from '../src/site/widgets/nlPlanCalculator/order.js'

function change (start) {
  return {
	monthlyCents: 142000,
	start,
	purchaseNumber: ' NW-2026-0133 ',
	organisation: 'Noorderwaard',
}
}

test('more storage shows the sum now and after (REQ-CPO-003)', () => {
	const s = orderSummary({ monthlyCents: 134000 }, change('2027-01-01'))
	assert.equal(s.beforeCents, 134000)
	assert.equal(s.afterCents, 142000)
	assert.equal(s.extraCents, 8000)
	assert.equal(s.purchaseNumber, 'NW-2026-0133')
	assert.deepEqual(
		s.firstInvoice,
		{ month: '2027-01', cents: 8000 },
		'a start on the first bills the whole extra',
	)
})

test('a mid-month start is prorated by the days left, start day included', () => {
	// 16 of 31 days left, 8000 * 16 / 31 = 4129.03.
	assert.equal(
		orderSummary({ monthlyCents: 134000 }, change('2027-01-16')).firstInvoice
			.cents,
		4129,
	)
	assert.equal(
		prorated(-8000, { year: 2027, month: 1, day: 16 }),
		-4129,
		'a smaller package rounds the same way',
	)
	assert.equal(
		prorated(2900, { year: 2028, month: 2, day: 15 }),
		1500,
		'a leap February has 29 days',
	)
})

test('unusable input gives no summary', () => {
	assert.equal(orderSummary({}, change('2027-01-01')), null)
	assert.equal(orderSummary({ monthlyCents: 1 }, change('not a date')), null)
	assert.equal(orderSummary({ monthlyCents: 1.5 }, change('2027-01-01')), null)
	assert.equal(
		dayOf('2027-02-30'),
		null,
		'a day the month does not have is no day',
	)
})

test('the summary rows name every line for the aside', () => {
	const rows = summaryRows(
		orderSummary({ monthlyCents: 134000 }, change('2027-01-16')),
		'nl',
	)
	assert.deepEqual(
		rows.map((r) => r.label),
		[
			'Organisatie',
			'Nu per maand',
			'Daarna per maand',
			'Erbij per maand',
			'Gaat in op',
			'Op de factuur van januari 2027',
			'Inkoopnummer',
		],
	)
	assert.match(rows[2].value, /1\.420/)
	assert.equal(rows[6].value, 'NW-2026-0133')
	const en = summaryRows(
		orderSummary(
			{ monthlyCents: 134000 },
			{ monthlyCents: 134000, start: '2027-01-01' },
		),
		'en',
	)
	assert.equal(en[6].value, 'None')
	assert.equal(en[5].label, 'On the January 2027 invoice')
})

test('the current subscription is the monthly sum of the contract card, in cents (REQ-CPO-003)', () => {
	assert.deepEqual(currentOf({ valuePerInterval: 1340 }), { monthlyCents: 134000 })
	assert.deepEqual(currentOf({ valuePerInterval: '1340.50' }), { monthlyCents: 134050 })
	assert.deepEqual(currentOf({ valuePerInterval: 0 }), { monthlyCents: 0 })
	for (const value of [undefined, null, '', '  ', 'veel', -5, true, Number.NaN]) {
		assert.equal(currentOf({ valuePerInterval: value }), null, `no sum from ${String(value)}`)
	}
	assert.equal(currentOf(null), null)
})

test('the order ticket reads as PlanOrder::ticket() writes it (REQ-CPO-003, Q4)', () => {
	const summary = orderSummary({ monthlyCents: 134000 }, change('2026-12-17'))
	assert.deepEqual(ticketOf(summary), {
		category: 'order',
		title: 'Order Noorderwaard',
		body: [
			'Organisation: Noorderwaard',
			'Purchase number: NW-2026-0133',
			'Start: 2026-12-17',
			'Monthly sum: 134000 -> 142000 cents',
			`First invoice (2026-12): ${summary.firstInvoice.cents} cents`,
		].join('\n'),
	})
})

test('the order writes only through a create action the visitor is offered (REQ-CPO-003)', () => {
	const createRequest = { id: 'createRequest', type: 'create', fields: ['title', 'description', 'category'] }
	const contributions = [
		{ app: 'stackiq', actions: [{ id: 'createRequest', type: 'create' }] },
		{ app: 'pipelinq', actions: [{ id: 'withdraw', type: 'row' }, createRequest] },
	]
	assert.equal(orderAction(contributions, 'pipelinq', 'createRequest'), createRequest)
	assert.equal(orderAction(contributions, 'pipelinq', 'withdraw'), null, 'not a create action')
	assert.equal(orderAction(contributions, 'shillinq', 'createRequest'), null)
	assert.equal(orderAction(undefined, 'pipelinq', 'createRequest'), null)

	const ticket = ticketOf(orderSummary({ monthlyCents: 134000 }, change('2026-12-17')))
	assert.deepEqual(ticketFields(createRequest, ticket, 'Sales'), {
		title: 'Order Noorderwaard',
		description: ticket.body,
		category: 'Sales',
	})
	assert.deepEqual(
		ticketFields({ fields: ['title'] }, ticket, 'Sales'),
		{ title: 'Order Noorderwaard' },
		'a field the action does not whitelist is not sent',
	)
	assert.deepEqual(
		Object.keys(ticketFields(createRequest, ticket, '')),
		['title', 'description'],
		'no category when the page names none',
	)
})

test('a quote request carries the choice and places no order (REQ-CPO-006)', () => {
	const summary = orderSummary({ monthlyCents: 134000 }, change('2026-12-17'))
	const request = quoteRequestOf(summary, [
		{ label: 'Gemeente', cents: 120000 },
		{ label: 'Opslag 4 TB', cents: 22000 },
	])
	assert.equal(request.title, 'Quote request Noorderwaard')
	assert.match(request.body, /^Quote requested, no order placed\.\n/)
	assert.ok(request.body.includes(ticketOf(summary).body), 'the order facts')
	assert.ok(request.body.endsWith('Lines:\n- Gemeente: 120000 cents\n- Opslag 4 TB: 22000 cents'))
})
