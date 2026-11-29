#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// product-variant-field.spec.mjs: a productVariant field shows its product's
// variants with their price as radio cards, as the server filled them
// (data-lookups-and-checks-in-forms T06, REQ-DIF-006).
//
// Usage:
//   node --test tests/product-variant-field.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'

globalThis.window = globalThis.window || {
	location: { hash: '', pathname: '/', search: '' },
	localStorage: { getItem: () => null, setItem() {}, removeItem() {} },
	sessionStorage: { getItem: () => null, setItem() {}, removeItem() {} },
	history: { replaceState() {} },
}
const { inState, t } = await import('./support/page-instance.mjs')
const { loadSfc, renderComponent } = await import('./support/render-sfc.mjs')
const BLOCK = await loadSfc('src/site/components/IntakeFormBlock.vue')

const FIELD = {
	name: 'soort',
	label: 'Welke vergunning?',
	type: 'productVariant',
	product: 'parkeervergunning',
	options: [
		{ value: 'first-car', label: 'Eerste auto, € 62,40 per jaar', description: 'Voor uw eerste auto.' },
		{ value: 'second-car', label: 'Tweede auto, € 124,80 per jaar', description: '' },
	],
}

test('a productVariant field offers each variant with its price as a radio card', async () => {
	const html = await renderComponent(
		inState(BLOCK, { state: 'form', render: { kind: 'hosted', fields: [FIELD], steps: [], settings: {} }, values: { soort: '' }, errors: {} }),
		{ t, route: 'parkeren', portal: 'gemeente-x' },
	)

	assert.match(html, /data-testid="choice-cards"/)
	assert.match(html, /type="radio"[^>]*value="first-car"/)
	assert.match(html, /Eerste auto, € 62,40 per jaar/)
	assert.match(html, /Voor uw eerste auto\./)
	assert.match(html, /Tweede auto, € 124,80 per jaar/)
	assert.doesNotMatch(html, /<select[^>]*data-testid="intake-field-soort"/)
})
