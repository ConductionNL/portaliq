#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// detail-fact-list.spec.mjs: a detail field of facts (`format: facts`) reads
// as one fact each under its own label, board rijkshuisstijl/PtCase
// 'Uw verzoek' (Onderwerp, Periode van, Periode tot), instead of one run of
// joined values.
//
// Usage:
//   node --test tests/detail-fact-list.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { factEntries, isFactListFieldOf } from '../src/site/components/collections/factList.js'
import { renderSfc } from './support/render-sfc.mjs'

const facts = [
	{ label: 'Onderwerp', labels: { en: 'Subject' }, value: 'Adviezen en nota\'s over het wetsvoorstel digitale toegang (Wdto)' },
	{ label: 'Periode van', labels: { en: 'Period from' }, value: '2025-01-01', render: 'date' },
	{ label: 'Periode tot', value: '2026-11-01', render: 'date' },
]

const collection = {
	id: 'mijnZaken',
	detail: { layout: 'card', fields: ['identifier', 'portalFacts', 'assignedGroupPublicName'] },
	columns: [{ field: 'identifier', label: 'Zaaknummer', render: 'text' }],
	fieldConfigs: {
		portalFacts: { format: 'facts' },
		assignedGroupPublicName: { label: 'Behandeld door' },
	},
}

const row = {
	id: 'c1',
	identifier: 'MVZ-2026-1187',
	portalFacts: facts,
	assignedGroupPublicName: 'Team Woo, directie Informatie en Parlement',
}

const t = (key) => key

test('a field asks for facts through its config', () => {
	assert.equal(isFactListFieldOf(collection, 'portalFacts'), true)
	assert.equal(isFactListFieldOf(collection, 'identifier'), false)
})

test('each fact reads under its own label, a date in the page language', () => {
	const nl = factEntries('portalFacts', facts, { locale: 'nl-NL', t })
	assert.deepEqual(nl.map((e) => e.label), ['Onderwerp', 'Periode van', 'Periode tot'])
	assert.equal(nl[1].text, '1 januari 2025', 'a date fact reads in words, as on the board')
	assert.equal(nl[2].text, '1 november 2026')
	const en = factEntries('portalFacts', facts, { locale: 'en', t })
	assert.deepEqual(en.map((e) => e.label), ['Subject', 'Period from', 'Periode tot'], 'a label without its language falls back to label')
	assert.match(en[1].text, /^(1 January 2025|January 1, 2025)$/, 'in English the month reads in English')
	assert.equal(factEntries('f', [{ label: 'Datum', value: 'later', render: 'date' }], { locale: 'nl', t })[0].text, 'later', 'no date reads as written')
})

test('a fact without a label or a plain value is left out', () => {
	const entries = factEntries('f', [
		{ label: '', value: 'x' },
		{ label: 'Lijst', value: ['a'] },
		{ label: 'Object', value: { a: 1 } },
		{ label: 'Leeg', value: '' },
		'not a fact',
		{ label: 'Blijft', value: 'ja' },
	], { locale: 'nl', t })
	assert.deepEqual(entries.map((e) => [e.field, e.label, e.text]), [['f.0', 'Blijft', 'ja']])
	assert.deepEqual(factEntries('f', 'no list', { locale: 'nl', t }), [])
})

test('the detail card draws each fact in the field\'s place among the others', async () => {
	const html = await renderSfc('src/site/components/collections/DetailCard.vue', {
		collection,
		row,
		t,
		locale: 'nl-NL',
	})
	const order = ['MVZ-2026-1187', 'Onderwerp', 'Periode van', 'Periode tot', 'Behandeld door'].map((word) => html.indexOf(word))
	assert.ok(order.every((at) => at >= 0), `every fact is drawn: ${order}`)
	assert.deepEqual([...order].sort((a, b) => a - b), order, 'the facts stand where the field stands')
	assert.equal((html.match(/data-testid="detail-card-field"/g) || []).length, 5)
	assert.doesNotMatch(html, /\[object Object\]/)
})
