#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// edit-bar-public-page.spec.mjs: the edit bar on a public page
// (portal-in-place-editing, scenario "The bar on a public page"). It names the
// page ("Je bewerkt ..."), shows the draft state with its change count, offers
// Ongedaan maken, Opnieuw, Widget toevoegen, Concept opslaan, Weggooien and
// Publiceren, and neither Kolommen nor Dashboardinstellingen. The bar is read
// from its source and the Dutch catalogue, like the other editor specs.
//
// Usage:
//   node --test tests/edit-bar-public-page.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const BAR = read('src/editor/SiteEditMode.vue')
const TEMPLATE = BAR.slice(0, BAR.indexOf('</template>\n\n<script'))
const NL = JSON.parse(read('l10n/source/nl.json')).translations
const labels = [...TEMPLATE.matchAll(/t\('portaliq', '([^']+)'/g)].map((m) => m[1])

test('the bar names the page and shows the draft state', () => {
	assert.ok(labels.includes('You are editing {page}'))
	assert.match(TEMPLATE, /data-testid="site-edit-state"/)
	assert.equal(NL['You are editing {page}'], 'Je bewerkt {page}')
	assert.equal(NL.Draft, 'Concept')
})

test('the draft state counts the changes in Dutch', () => {
	const forms = NL['_Draft · %n change_::_Draft · %n changes_']
	assert.equal(forms.length, 2)
	assert.ok(forms.every((form) => form.startsWith('Concept · %n wijziging')))
})

test('the bar offers undo, redo, add, save draft, discard and publish, in Dutch', () => {
	const offered = ['Undo', 'Redo', 'Add widget', 'Save draft', 'Discard', 'Publish']
	for (const label of offered) {
		assert.ok(labels.includes(label), `the bar lacks ${label}`)
	}
	assert.deepEqual(
		offered.map((label) => NL[label]),
		[
			'Ongedaan maken',
			'Opnieuw',
			'Widget toevoegen',
			'Concept opslaan',
			'Weggooien',
			'Publiceren',
		],
	)
})

test('a public page bar has no Columns or Dashboard settings control', () => {
	assert.ok(!labels.includes('Columns'))
	assert.ok(!labels.includes('Dashboard settings'))
})
