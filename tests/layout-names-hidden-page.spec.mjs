#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// layout-names-hidden-page.spec.mjs: a portal's own menu layout may place a
// page its app keeps out of the menu (menu: false); nothing else shows it.
// Board frankendesk/PtHeader names dossiq's Documenten page.
//
// Usage:
//   node --test tests/layout-names-hidden-page.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { residentMenuGroups } from '../src/site/lib/residentMenu.js'

const nav = [
	{ key: 'dossiq:documenten', label: 'Documenten', page: { id: 'documenten', menu: false }, contribution: { app: 'dossiq', label: 'Dossiq' } },
	{ key: 'dossiq:mijnZaken', label: 'Uw zaak', page: { id: 'mijnZaken', menu: false }, contribution: { app: 'dossiq', label: 'Dossiq' } },
	{ key: 'learniq:rooster', label: 'Rooster', page: { id: 'rooster' }, contribution: { app: 'learniq', label: 'Learniq' } },
]
const source = { t: (key) => key, unread: 0, hrefFor: (route) => route }
const names = (groups) => groups.map((group) => [group.title, group.items.map((item) => item.name)])

test('a layout that names a page kept out of the menu shows it there', () => {
	const groups = residentMenuGroups(nav, {
		...source,
		layout: [{ title: 'Documenten', items: ['dossiq:documenten'] }],
	})
	assert.deepEqual(names(groups)[0], ['Documenten', ['Documenten']])
	assert.ok(!names(groups).flatMap(([, items]) => items).includes('Uw zaak'), 'an unnamed hidden page stays out')
})

test('without a layout, or a layout that does not name it, the page stays out of the menu', () => {
	for (const layout of [null, [{ title: 'Overzicht', items: ['overview'] }]]) {
		const all = names(residentMenuGroups(nav, { ...source, layout })).flatMap(([, items]) => items)
		assert.ok(!all.includes('Documenten'))
		assert.ok(all.includes('Rooster'), 'a page in the menu stays')
	}
})

test('Mijn Lindenmark names dossiq:documenten in its header menu, after Berichten', () => {
	const site = JSON.parse(readFileSync(new URL('../lib/Settings/sites/mijn-lindenmark.json', import.meta.url), 'utf8'))
	const groups = site.portal.residentMenu.groups
	assert.deepEqual(groups.map((group) => group.title), ['Overzicht', 'Mijn zaken', 'Berichten', 'Documenten', 'Mijn gegevens'])
	assert.deepEqual(groups[3].items, ['dossiq:documenten'])
})
