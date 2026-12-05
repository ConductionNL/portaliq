#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// portal-page-names.spec.mjs: a portal may name a contributed page its own
// way (residentMenu.labels). Board zuidwaard/PtInvoices heads shillinq's
// "Mijn rekeningen" as "Facturen"; the menu, the page heading and the
// breadcrumb read the navigation entry's label, so renaming it there renames
// all three.
//
// Usage:
//   node --test tests/portal-page-names.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { withPortalNames } from '../src/site/lib/residentMenu.js'

const nav = [
	{ key: 'shillinq:salesInvoices', label: 'Mijn rekeningen' },
	{ key: 'planninq:clientProjects', label: 'Mijn project' },
]
const labels = { 'shillinq:salesInvoices': { nl: 'Facturen', en: 'Invoices' } }

test('a named page reads the portal name in the page language', () => {
	assert.deepEqual(
		withPortalNames(nav, labels, 'nl').map((e) => e.label),
		['Facturen', 'Mijn project'],
	)
	assert.equal(withPortalNames(nav, labels, 'en-GB')[0].label, 'Invoices')
})

test('a language without a name, or no names at all, keeps the app name', () => {
	assert.equal(withPortalNames(nav, labels, 'de')[0].label, 'Mijn rekeningen')
	assert.equal(withPortalNames(nav, undefined, 'nl'), nav)
	assert.equal(withPortalNames(nav, { 'shillinq:salesInvoices': { nl: ' ' } }, 'nl')[0].label, 'Mijn rekeningen')
})

test('the entry is copied, never changed in place, and keeps the app name', () => {
	const renamed = withPortalNames(nav, labels, 'nl')
	assert.equal(nav[0].label, 'Mijn rekeningen')
	assert.equal(renamed[0].appLabel, 'Mijn rekeningen')
})

test('a block heading that repeats the app name of a renamed page stays hidden', () => {
	const page = readFileSync(new URL('../src/site/pages/collections/ContributionPage.vue', import.meta.url), 'utf8')
	assert.match(page, /label !== \(this\.entry && this\.entry\.appLabel\)/)
})

test('the site applies the names to its navigation, and Mijn Zuidwaard names its invoices Facturen', () => {
	const app = readFileSync(new URL('../src/site/App.vue', import.meta.url), 'utf8')
	assert.match(app, /withPortalNames\(\s*buildNav\(/)
	const site = JSON.parse(readFileSync(new URL('../lib/Settings/sites/mijn-zuidwaard.json', import.meta.url), 'utf8'))
	assert.deepEqual(site.portal.residentMenu.labels['shillinq:salesInvoices'], { nl: 'Facturen', en: 'Invoices' })
})
