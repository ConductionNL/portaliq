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
import { readFileSync } from 'node:fs'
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

// board rijkshuisstijl/PtCase 'Uw verzoek': Periode on one line, Contact after Behandeld door.
test('a block may read facts as one and draw its fields in its own order', async () => {
	const { fieldOrderIn, joinFactsIn } = await import('../src/site/lib/blockLayout.js')
	const { joinedFacts, orderedFields } = await import('../src/site/components/collections/factList.js')
	const stored = [...facts, { label: 'Contact', value: 'Femke de Wit, Woo-coördinator' }]
	const join = [{ field: 'portalFacts', facts: ['Periode van', 'Periode tot'], label: 'Periode', labels: { en: 'Period' }, template: '{1} tot {2}', templates: { en: '{1} to {2}' } }]
	const order = fieldOrderIn(['portalFacts', 'assignedGroupPublicName', 'portalFacts:Contact', 'not a field'])
	assert.deepEqual(order, ['portalFacts', 'assignedGroupPublicName', 'portalFacts:Contact'])
	const read = (locale) => {
		const entries = [
			...factEntries('portalFacts', stored, { locale, t }),
			{ field: 'assignedGroupPublicName', label: 'Behandeld door', text: 'Team Woo, directie Informatie en Parlement' },
		]
		return orderedFields(joinedFacts(entries, joinFactsIn(join, locale)), order).map((e) => `${e.label}: ${e.text}`)
	}
	assert.deepEqual(read('nl'), [
		'Onderwerp: Adviezen en nota\'s over het wetsvoorstel digitale toegang (Wdto)',
		'Periode: 1 januari 2025 tot 1 november 2026',
		'Behandeld door: Team Woo, directie Informatie en Parlement',
		'Contact: Femke de Wit, Woo-coördinator',
	])
	assert.equal(read('en-GB')[1], 'Period: 1 January 2025 to 1 November 2026')
	// A join one of whose facts is missing joins nothing; no order keeps the app's.
	const half = factEntries('portalFacts', facts.slice(0, 2), { locale: 'nl', t })
	assert.deepEqual(joinedFacts(half, joinFactsIn(join, 'nl')).map((e) => e.label), ['Onderwerp', 'Periode van'])
	assert.deepEqual(orderedFields(half, []), half)
	assert.deepEqual(joinFactsIn([{ ...join[0], template: 'geen plaats' }, { ...join[0], facts: ['Alleen'] }], 'nl'), [])
	// The ministry site asks for exactly this.
	const site = JSON.parse(readFileSync(new URL('../lib/Settings/sites/mijnoverheid-voorbeeld.json', import.meta.url), 'utf8'))
	const block = site.portal.blockLayout.find((entry) => entry.type === 'detail' && entry.label === 'Uw verzoek')
	assert.deepEqual(fieldOrderIn(block.fieldOrder), order)
	assert.deepEqual(joinFactsIn(block.joinFacts, 'nl'), joinFactsIn(join, 'nl'))
})
