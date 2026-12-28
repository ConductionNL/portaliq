#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// detail-card-action.spec.mjs: a collection may offer one of its row actions
// as a card under a record's card (`detailAction`), board zuidwaard/PtInvoices
// 'Betalen': a heading, "veilig via iDEAL ...", one button "Betaal € 185,00
// met iDEAL" and the portal's closing line "Zuidwaard rekent geen kosten voor
// iDEAL." (a blockNote with `place: action`). No bank list: since iDEAL 2.0
// the payer picks the bank on the iDEAL page (Ruben, 5 Dec, option a).
//
// Usage: node --test tests/detail-card-action.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { actionNoteFor, blockNoteFor } from '../src/site/components/mijn/blockNotes.js'
import { cardActionOf, resolveBlocks, withoutRecordWrites } from '../src/site/pages/collections/pageBlocks.js'
import { renderSfc } from './support/render-sfc.mjs'

const pay = {
	id: 'pay',
	label: 'Pay now',
	type: 'endpoint-forward',
	endpoint: '/apps/shillinq/api/portal/payments/initiate',
	rowField: 'invoiceId',
	rowWhen: { field: 'lifecycleState', in: ['issued', 'partially-paid', 'overdue'] },
}
const detailAction = {
	action: 'pay',
	label: 'Betalen',
	textTemplate: 'veilig via iDEAL, je ziet de betaling meteen terug in dit portaal',
	buttonTemplate: 'Betaal {grossAmount:currency} met iDEAL',
}
const collection = {
	id: 'salesInvoices',
	detail: { layout: 'card', fields: ['invoiceNumber', 'grossAmount'] },
	rowActions: ['pay'],
	detailAction,
}
const open = { id: 'a', invoiceNumber: '2026-0944', grossAmount: 185, lifecycleState: 'issued' }
const euro = (n) => new Intl.NumberFormat('nl-NL', { style: 'currency', currency: 'EUR' }).format(n)

function detailItem(contribution) {
	const page = { blocks: [{ type: 'detail', collection: 'salesInvoices' }] }
	return resolveBlocks(page, contribution).find((item) => item.kind === 'detail')
}

test('a detail block carries the endpoint row action its detailAction names, with the words', () => {
	const item = detailItem({ collections: [collection], actions: [pay] })
	assert.equal(item.cardAction.action.id, 'pay')
	assert.equal(item.cardAction.label, 'Betalen')
	assert.equal(item.cardAction.text, detailAction.textTemplate)
	assert.equal(item.cardAction.buttonTemplate, detailAction.buttonTemplate)
})

test('a detailAction naming no resolved endpoint action carries none', () => {
	assert.equal(cardActionOf({ collection: { detailAction: { ...detailAction, action: 'other' } }, rowActions: [pay] }), null)
	assert.equal(cardActionOf({ collection: { detailAction }, rowActions: [{ id: 'pay', type: 'update' }] }), null)
	assert.equal(cardActionOf({ collection: { detailAction: { action: 'pay' } }, rowActions: [pay] }), null)
	assert.equal(cardActionOf({ collection: {}, rowActions: [pay] }), null)
})

test('a record read under a mandate offers no action card', () => {
	const [item] = withoutRecordWrites([detailItem({ collections: [collection], actions: [pay] })])
	assert.equal(item.cardAction, null)
})

test('the portal closing line is found by collection and app, and is no note under the block', () => {
	const notes = [
		{
			app: 'shillinq',
			collection: 'salesInvoices',
			place: 'action',
			text: 'Zuidwaard rekent geen kosten voor iDEAL.',
			translations: { en: { text: 'Zuidwaard charges no fee for iDEAL.' } },
		},
	]
	assert.equal(actionNoteFor(notes, { app: 'shillinq', collection: 'salesInvoices' }, 'nl'), 'Zuidwaard rekent geen kosten voor iDEAL.')
	assert.equal(actionNoteFor(notes, { app: 'shillinq', collection: 'salesInvoices' }, 'en-GB'), 'Zuidwaard charges no fee for iDEAL.')
	assert.equal(actionNoteFor(notes, { app: 'planninq', collection: 'salesInvoices' }, 'nl'), '')
	assert.equal(actionNoteFor(null, { collection: 'salesInvoices' }, 'nl'), '')
	assert.equal(blockNoteFor(notes, { app: 'shillinq', collection: 'salesInvoices' }, 'nl'), null)
})

test('an open invoice shows the Betalen card: heading, line, the amount on the button and the closing line, no bank list', async () => {
	const html = await renderSfc('src/site/components/collections/DetailCard.vue', {
		collection,
		row: open,
		cardAction: cardActionOf({ collection, rowActions: [pay] }),
		actionNote: 'Zuidwaard rekent geen kosten voor iDEAL.',
		t: (key) => key,
		locale: 'nl-NL',
	})
	assert.equal((html.match(/data-testid="detail-card-action"/g) || []).length, 1)
	assert.match(html, />\s*Betalen\s*</)
	assert.match(html, /veilig via iDEAL, je ziet de betaling meteen terug in dit portaal/)
	assert.ok(html.includes(`Betaal ${euro(185)} met iDEAL`))
	assert.match(html, /Zuidwaard rekent geen kosten voor iDEAL\./)
	assert.doesNotMatch(html, /Kies je bank/)
})

test('a paid invoice and an invoice without an amount show no card', async () => {
	for (const row of [{ ...open, lifecycleState: 'paid' }, { ...open, grossAmount: null }]) {
		const html = await renderSfc('src/site/components/collections/DetailCard.vue', {
			collection,
			row,
			cardAction: cardActionOf({ collection, rowActions: [pay] }),
			t: (key) => key,
			locale: 'nl-NL',
		})
		assert.doesNotMatch(html, /data-testid="detail-card-action"/)
	}
})

const refuse = {
	id: 'refuseContract',
	type: 'endpoint-forward',
	endpoint: '/index.php/apps/pipelinq/api/portal/contracts/refuse',
	rowField: 'contract',
	rowWhen: { field: 'lifecycleState', in: ['issued'] },
}
const withSecondary = {
	...detailAction,
	secondary: { action: 'refuseContract', label: 'Liever niet tekenen?', button: 'Weiger met deze reden' },
}

test('a detailAction carries its second action, resolved among the row actions (REQ-CSA-003)', () => {
	const card = cardActionOf({ collection: { detailAction: withSecondary }, rowActions: [pay, refuse] })
	assert.equal(card.secondary.action.id, 'refuseContract')
	assert.equal(card.secondary.label, 'Liever niet tekenen?')
	assert.equal(card.secondary.button, 'Weiger met deze reden')
})

test('a second action that does not resolve is left out and the card stays (REQ-CSA-003)', () => {
	const card = cardActionOf({ collection: { detailAction: withSecondary }, rowActions: [pay] })
	assert.equal(card.action.id, 'pay')
	assert.equal(card.secondary, null)
	assert.equal(cardActionOf({ collection: { detailAction: { ...detailAction, secondary: { action: 'refuseContract' } } }, rowActions: [pay, refuse] }).secondary, null)
})

test('the card draws the second action as a line and a quiet button (REQ-CSA-003)', async () => {
	const html = await renderSfc('src/site/components/collections/DetailCard.vue', {
		collection: { ...collection, detailAction: withSecondary },
		row: open,
		cardAction: cardActionOf({ collection: { detailAction: withSecondary }, rowActions: [pay, refuse] }),
		t: (key) => key,
		locale: 'nl-NL',
	})
	assert.equal((html.match(/data-testid="detail-card-action-secondary"/g) || []).length, 1)
	assert.match(html, /Liever niet tekenen\?/)
	assert.match(html, />\s*Weiger met deze reden\s*</)
})

test('the card line fills the record fields it names (REQ-CSA-004)', async () => {
	const named = { ...detailAction, textTemplate: 'Je tekent namens {invoiceNumber}.' }
	const html = await renderSfc('src/site/components/collections/DetailCard.vue', {
		collection: { ...collection, detailAction: named },
		row: open,
		cardAction: cardActionOf({ collection: { detailAction: named }, rowActions: [pay] }),
		t: (key) => key,
		locale: 'nl-NL',
	})
	assert.match(html, /Je tekent namens 2026-0944\./)
	assert.doesNotMatch(html, /\{invoiceNumber\}/)
})
