#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// detail-notes.spec.mjs: a collection may close a record's card with notes,
// board zuidwaard/PtInvoices ("Liever zelf overmaken? Maak € 185,00 over naar
// NL12 BANK 0123 4567 89 ..." under an open invoice).
//
// Usage:
//   node --test tests/detail-notes.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { detailNotes } from '../src/site/components/collections/detailNotes.js'
import { renderSfc } from './support/render-sfc.mjs'

const collection = {
	id: 'salesInvoices',
	detail: { layout: 'card', fields: ['invoiceNumber', 'grossAmount'] },
	detailNotes: [
		{
			label: 'Liever zelf overmaken?',
			textTemplate: 'Maak {grossAmount:currency} over naar {paymentAccountId:iban} op naam van {paymentAccountName}, onder vermelding van {invoiceNumber}.',
			where: { field: 'lifecycleState', values: ['issued', 'overdue'] },
		},
	],
}
const open = {
	id: 'a',
	invoiceNumber: 'VF-2026-0318',
	grossAmount: 185,
	lifecycleState: 'issued',
	paymentAccountId: 'nl12bank0123456789',
	paymentAccountName: 'Zuidwaard Installatietechniek B.V.',
}
const nl = { locale: 'nl-NL', t: (key) => key }
const euro = (n) => new Intl.NumberFormat('nl-NL', { style: 'currency', currency: 'EUR' }).format(n)

test('an open invoice reads the transfer note with its amount, account in groups of four, name and number', () => {
	assert.deepEqual(detailNotes(collection, open, nl), [
		{
			label: 'Liever zelf overmaken?',
			text: `Maak ${euro(185)} over naar NL12 BANK 0123 4567 89 op naam van Zuidwaard Installatietechniek B.V., onder vermelding van VF-2026-0318.`,
		},
	])
})

test('a paid invoice, a record without an account and no record read no note', () => {
	assert.deepEqual(detailNotes(collection, { ...open, lifecycleState: 'paid' }, nl), [])
	assert.deepEqual(detailNotes(collection, { ...open, paymentAccountId: '' }, nl), [])
	assert.deepEqual(detailNotes(collection, null, nl), [])
	assert.deepEqual(detailNotes({ ...collection, detailNotes: undefined }, open, nl), [])
})

test('a note without a where holds for every record; an object never fills a place', () => {
	const plain = { detailNotes: [{ label: '', textTemplate: 'Nummer {invoiceNumber}' }] }
	assert.deepEqual(detailNotes(plain, open, nl), [{ label: '', text: 'Nummer VF-2026-0318' }])
	assert.deepEqual(detailNotes(plain, { invoiceNumber: { a: 1 } }, nl), [])
})

test('the detail card closes with the note', async () => {
	const html = await renderSfc('src/site/components/collections/DetailCard.vue', {
		collection,
		row: open,
		t: (key) => key,
		locale: 'nl-NL',
	})
	assert.equal((html.match(/data-testid="detail-card-note"/g) || []).length, 1)
	assert.match(html, /Liever zelf overmaken\?/)
	assert.match(html, /NL12 BANK 0123 4567 89/)
})
