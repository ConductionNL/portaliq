// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A detail field names an account and its holder
// (a-detail-field-names-an-account-and-its-holder, board zuidwaard/PtAccount):
// `format: iban` writes the account in groups of four, and a template may name
// another field of the record ("{value} · {ibanHolder}").
//
// @spec openspec/changes/archive/2026-12-05-a-detail-field-names-an-account-and-its-holder/tasks.md#task-2

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	detailFields,
	formatCell,
	ibanGroups,
	templated,
} from '../src/site/components/collections/cells.js'
import { renderSfc } from './support/render-sfc.mjs'

const t = (key) => key
const nl = { locale: 'nl', t }

const BILLING = {
	id: 'myBilling',
	fields: ['deliveryMethod', 'iban', 'ibanHolder', 'paymentTermDays'],
	detail: { fields: ['deliveryMethod', 'iban', 'paymentTermDays'] },
	fieldConfigs: {
		iban: { label: 'Rekening voor terugbetalingen', format: 'iban', template: '{value} · {ibanHolder}' },
		paymentTermDays: { label: 'Betaaltermijn', template: '{value} dagen · iDEAL of overmaken' },
	},
}

test('an account number reads in groups of four, upper case', () => {
	assert.equal(ibanGroups('NL98BANK0000123456'), 'NL98 BANK 0000 1234 56')
	assert.equal(ibanGroups('nl98 bank 0000 1234 56'), 'NL98 BANK 0000 1234 56')
	assert.equal(formatCell('NL98BANK0000123456', 'iban', nl), 'NL98 BANK 0000 1234 56')
})

test('format iban makes the detail field render as an account', () => {
	const iban = detailFields(BILLING, { iban: 'NL98BANK0000123456' }).find((f) => f.field === 'iban')
	assert.equal(iban.render, 'iban')
	assert.equal(iban.template, '{value} · {ibanHolder}')
})

test('a template fills another field of the record, and without it reads the bare value', () => {
	const row = { iban: 'NL98BANK0000123456', ibanHolder: 'W. Brands' }
	assert.equal(templated('NL98 BANK 0000 1234 56', '{value} · {ibanHolder}', row), 'NL98 BANK 0000 1234 56 · W. Brands')
	assert.equal(templated('NL98 BANK 0000 1234 56', '{value} · {ibanHolder}', { iban: 'x' }), 'NL98 BANK 0000 1234 56')
	assert.equal(templated('NL98 BANK 0000 1234 56', '{value} · {ibanHolder}', null), 'NL98 BANK 0000 1234 56')
	assert.equal(templated('NL98 BANK 0000 1234 56', '{value} · {ibanHolder}', { ibanHolder: { x: 1 } }), 'NL98 BANK 0000 1234 56')
	// A template that names only {value} reads as before.
	assert.equal(templated('14', '{value} dagen · iDEAL of overmaken', row), '14 dagen · iDEAL of overmaken')
	assert.equal(templated('', '{value} · {ibanHolder}', row), '')
})

test('the detail card reads the refund account as the board', async () => {
	const html = await renderSfc('src/site/components/collections/DetailCard.vue', {
		collection: BILLING,
		row: { id: 'd1', deliveryMethod: 'email', iban: 'NL98BANK0000123456', ibanHolder: 'W. Brands', paymentTermDays: 14 },
		t,
		locale: 'nl',
	})
	assert.match(html, /Rekening voor terugbetalingen/)
	assert.match(html, /NL98 BANK 0000 1234 56 · W\. Brands/)
	assert.doesNotMatch(html, />\s*W\. Brands\s*</, 'the holder is no row of its own')
	assert.match(html, /14 dagen · iDEAL of overmaken/)
})
