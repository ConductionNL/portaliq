#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// details-change-button.spec.mjs: My details shows one 'Change details'
// button beside its heading while a card on the page offers its 'Change',
// and the button opens the first such card's form (board zuidwaard/PtAccount,
// 'Gegevens wijzigen').
//
// Usage: node --test tests/details-change-button.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { addEdit, createDetailsEdits, firstEdit, removeEdit } from '../src/site/pages/e/detailsEdits.js'

const { mountSfc } = await import('./support/mount-sfc.mjs')
const { loadSfc } = await import('./support/render-sfc.mjs')

const PAGE = 'src/site/pages/e/RegisteredDetailsPage.vue'
const CARD = 'src/site/components/collections/DetailCard.vue'
const t = (key, vars = {}) => key.replace(/\{(\w+)\}/g, (_, n) => String(vars[n] ?? ''))

/**
 * A fake element that knows where it stands on the page.
 *
 * @param {number} at Its reading position.
 * @return {object}
 */
function el(at) {
	return {
		at,
		compareDocumentPosition(other) {
			return other.at > this.at ? 4 : 2
		},
	}
}

test('a card registers once, drops out, and the first in reading order opens', () => {
	const edits = createDetailsEdits()
	assert.equal(firstEdit(edits), null)
	const later = { el: el(2), open: () => 'later' }
	const earlier = { el: el(1), open: () => 'earlier' }
	addEdit(edits, later)
	addEdit(edits, earlier)
	addEdit(edits, later)
	assert.equal(edits.offers.length, 2)
	assert.equal(firstEdit(edits).open(), 'earlier')
	removeEdit(edits, earlier.open)
	assert.equal(firstEdit(edits).open(), 'later')
	removeEdit(edits, later.open)
	assert.equal(firstEdit(edits), null)
	addEdit(null, later)
	removeEdit(null, later.open)
})

test('My details shows the button only while a card offers its change, and it opens that card', async () => {
	const PERSON = { available: true, kind: 'person', person: { name: 'Wilma Brands' } }
	const page = await mountSfc(PAGE, { api: {}, t, locale: 'en', initialDetails: PERSON })
	await page.flush()
	assert.equal(page.find('details-change'), null, 'no card offers one: no button')

	let opened = 0
	page.vm.edits.offers.push({ el: null, open: () => { opened++ } })
	await page.flush()
	const button = page.find('details-change')
	assert.ok(button, 'a card offers one: the button shows')
	assert.equal(page.textOf(button), 'Change details')
	await page.fire(button, 'click')
	assert.equal(opened, 1)

	page.vm.edits.offers.splice(0, 1)
	await page.flush()
	assert.equal(page.find('details-change'), null)
})

test('a detail card registers its offered change with the page and opens its own form', async () => {
	const card = await loadSfc(CARD)
	assert.deepEqual(card.inject, { pqDetailsEdits: { default: null } })
	const edits = createDetailsEdits()
	const emitted = []
	const vm = {
		pqDetailsEdits: edits,
		$el: null,
		offeredEdit: { id: 'contactEdit' },
		detailRow: { id: 'c1' },
		$emit: (...args) => emitted.push(args),
	}
	vm.openEdit = card.methods.openEdit.bind(vm)
	card.watch.offeredEdit.handler.call(vm, vm.offeredEdit)
	assert.equal(edits.offers.length, 1)
	edits.offers[0].open()
	assert.deepEqual(emitted, [['edit', { id: 'contactEdit' }, { id: 'c1' }]])

	card.watch.offeredEdit.handler.call(vm, null)
	assert.equal(edits.offers.length, 0, 'no longer offered: gone')
	card.watch.offeredEdit.handler.call(vm, vm.offeredEdit)
	card.beforeUnmount.call(vm)
	assert.equal(edits.offers.length, 0, 'unmounted: gone')
})

test('the four catalogues word the button; the board names it Gegevens wijzigen', () => {
	const words = { nl: 'Gegevens wijzigen', en: 'Change details' }
	for (const lang of ['nl', 'en', 'de', 'fr']) {
		const catalogue = JSON.parse(readFileSync(new URL(`../src/shared/i18n/${lang}.json`, import.meta.url), 'utf8'))
		assert.ok(catalogue['Change details'], `${lang} words it`)
		if (words[lang]) {
			assert.equal(catalogue['Change details'], words[lang])
		}
	}
})
