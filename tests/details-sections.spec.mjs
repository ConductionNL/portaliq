#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// details-sections.spec.mjs: a contributed page may add its blocks to the
// resident's details page (`detailsSection: true`), as `homeSection` does for
// the overview. Board zuidwaard/PtAccount: planninq's installations under
// "Mijn gegevens".
//
// Usage:
//   node --test tests/details-sections.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { detailsLeadsAndRest, detailsSectionsOf } from '../src/site/components/mijn/home.js'
import { fillTemplate } from '../src/site/components/mijn/template.js'

test('the pages marked detailsSection, in order, never the home page or a section of the shell', () => {
	const nav = [
		{ key: 'planninq:clientAddress', page: { id: 'clientAddress', detailsSection: true, menu: false } },
		{ key: 'planninq:clientProjects', page: { id: 'clientProjects' } },
		{ key: 'x:home', page: { id: 'home', home: true, detailsSection: true } },
		{ key: '__details__', special: 'details' },
	]
	assert.deepEqual(detailsSectionsOf(nav).map((e) => e.key), ['planninq:clientAddress'])
	assert.deepEqual(detailsSectionsOf(null), [])
})

test('the details page draws each section as a contribution page, with the nav and contributions it is handed', () => {
	const page = readFileSync(new URL('../src/site/pages/e/RegisteredDetailsPage.vue', import.meta.url), 'utf8')
	assert.match(page, /v-for="entry in detailsSections.rest"/)
	assert.match(page, /<ContributionPage/)
	assert.match(page, /nav: \{ type: Array/)
	assert.match(page, /contributions: \{ type: Object/)
})

test('a section marked detailsLead stands above the heading, as the board eyebrow; the rest follow the registered details', () => {
	const sections = [
		{ key: 'planninq:clientAddress', page: { id: 'clientAddress', detailsSection: true } },
		{ key: 'shillinq:customerLineOnDetails', page: { id: 'customerLineOnDetails', detailsSection: true, detailsLead: true } },
		{ key: 'shillinq:contactOnDetails', page: { id: 'contactOnDetails', detailsSection: true, detailsLead: 'yes' } },
	]
	const { lead, rest } = detailsLeadsAndRest(sections)
	assert.deepEqual(lead.map((e) => e.key), ['shillinq:customerLineOnDetails'])
	assert.deepEqual(rest.map((e) => e.key), ['planninq:clientAddress', 'shillinq:contactOnDetails'])
	assert.deepEqual(detailsLeadsAndRest(null), { lead: [], rest: [] })

	const page = readFileSync(new URL('../src/site/pages/e/RegisteredDetailsPage.vue', import.meta.url), 'utf8')
	const heading = page.indexOf('id="pq-details-title"')
	const leadAt = page.indexOf('v-for="entry in detailsSections.lead"')
	const restAt = page.indexOf('v-for="entry in detailsSections.rest"')
	assert.ok(leadAt > 0 && heading > leadAt, 'the lead stands above the heading')
	assert.ok(restAt > heading, 'the rest follows the registered details')
	assert.match(page, /\.pq-details__lead :deep\(\.utrecht-paragraph\) \{[^}]*font-size: 0\.875rem/, 'a small muted line')
})

test('a template writes a date named in months as its month and year', () => {
	const record = { customerSince: '2024-06-12', customerNumber: 'K-2024-0388' }
	const template = 'Klant sinds {customerSince} · klantnummer {customerNumber}'
	assert.deepEqual(fillTemplate(template, record, { locale: 'nl', months: ['customerSince'] }), ['Klant sinds juni 2024 · klantnummer K-2024-0388'])
	assert.deepEqual(fillTemplate('Customer since {customerSince}', record, { locale: 'en', months: ['customerSince'] }), ['Customer since June 2024'])
	assert.deepEqual(fillTemplate(template, record, { locale: 'nl' }), ['Klant sinds 12 juni 2024 · klantnummer K-2024-0388'], 'without months the day stays')
	assert.deepEqual(fillTemplate(template, { customerSince: '2024-06-12' }, { locale: 'nl', months: ['customerSince'] }), [], 'no number, no line')
})
