// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtContractSign: a contract opens with its head, "In het
// kort" and "Wie tekent". The own-facts widget writes each signer's state
// in words; mijn-conduction declares the head and the facts as configuration.
//
// @spec openspec/changes/contract-page-board/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { authoredFacts, listItems } from '../src/site/widgets/nlOwnFacts/facts.js'

const portal = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
		'utf8',
	),
).portal

const signers = [
	{ name: 'Jan de Vries', state: 'signed' },
	{ name: 'Ruben van der Linde', state: 'waiting' },
	{ name: '', state: 'waiting' },
]

const whoSigns = {
	field: 'signers',
	itemLabel: 'name',
	itemState: 'state',
	valueLabels: { signed: 'Getekend', waiting: 'Wacht op handtekening' },
}

test('each signer is a row with the words of their state', () => {
	const [fact] = authoredFacts([whoSigns], 'nl')
	const rows = listItems(signers, fact, 'nl').filter(Boolean)
	assert.deepEqual(
		rows.map((row) => [row.label, row.value]),
		[
			['Jan de Vries', 'Getekend'],
			['Ruben van der Linde', 'Wacht op handtekening'],
		],
	)
})

test('a state without words is written as it is', () => {
	const [fact] = authoredFacts([{ ...whoSigns, valueLabels: {} }], 'nl')
	const [row] = listItems([{ name: 'Jan', state: 'signed' }], fact, 'nl')
	assert.equal(row.value, 'signed')
})

test('a list without a state keeps its count and amount rows', () => {
	const [fact] = authoredFacts(
		[{ field: 'lines', itemLabel: 'd', itemCount: 'q', itemAmount: 'a' }],
		'nl',
	)
	const [row] = listItems([{ d: 'Licenties', q: 2, a: 3 }], fact, 'nl')
	assert.match(row.value.replace(/\s/gu, ' '), /^2 x € 3,00$/u)
})

test('the contract head names its trail and its moment', () => {
	const head = portal.recordHeads.find(
		(entry) => entry.collection === 'clientContracts',
	)
	assert.deepEqual(
		head.trail.map((step) => step.route),
		['/documenten', '/documenten/contracten'],
	)
	assert.equal(head.trailCurrent, '{contractNumber}')
	assert.deepEqual(head.moments, ['preparedAt'])
})

test('"In het kort" lists the terms in the board order, in both languages', () => {
	const detail = portal.blockLayout.find(
		(entry) => entry.type === 'detail' && entry.collection === 'clientContracts',
	)
	assert.deepEqual(detail.fieldOrder, [
		'startDate',
		'endDate',
		'responseTimeHours',
		'availability',
		'valuePerInterval',
		'paymentTermDays',
	])
	for (const field of detail.fieldOrder) {
		assert.ok(detail.fieldWords[field].label, `${field} has a Dutch label`)
		assert.ok(
			detail.fieldWords[field].labels.en,
			`${field} has an English label`,
		)
	}
})
