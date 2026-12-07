#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// resident-menu-in-header.spec.mjs: a portal may draw the resident menu in the
// header bar (`residentMenu.inHeader`, board rijkshuisstijl/PtHeader): each
// group one entry named by its title, a one-item group keeps its count, a
// larger group opens its items; the side column then stays empty.
//
// Usage:
//   node --test tests/resident-menu-in-header.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { residentBarMenu } from '../src/site/lib/residentMenu.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const read = (...parts) => readFileSync(join(ROOT, ...parts), 'utf8')

function item(key, name, link, extra = {}) {
	return {
		key,
		name,
		link,
		href: `/apps/portaliq${link}`,
		...extra,
	}
}

const GROUPS = [
	{
		key: 'g1',
		title: 'Overzicht',
		items: [item('overview', 'Mijn overzicht', '/mijn')],
	},
	{
		key: 'g2',
		title: 'Berichtenbox',
		items: [
			item('inbox', 'Berichten', '/mijn/berichten', {
				badge: '2',
				badgeLabel: '2 nieuw',
			}),
		],
	},
	{
		key: 'g3',
		title: 'Lopende zaken',
		items: [
			item('cases', 'Mijn zaken', '/mijn/zaken'),
			item('tasks', 'Mijn taken', '/mijn/taken', { badge: '1' }),
		],
	},
	{ key: 'g4', title: 'Leeg', items: [] },
]

test('each group is one bar entry named by its title', () => {
	const bar = residentBarMenu(GROUPS, 'MijnOverheid')
	assert.equal(bar.title, 'MijnOverheid')
	assert.deepEqual(
		bar.items.map((entry) => entry.name),
		['Overzicht', 'Berichtenbox', 'Lopende zaken'],
	)
	assert.equal(bar.items[0].link, '/mijn')
	assert.equal(bar.items[0].href, '/apps/portaliq/mijn')
})

test('a one-item group keeps its count, beside Berichtenbox', () => {
	const inbox = residentBarMenu(GROUPS, 'x').items[1]
	assert.equal(inbox.badge, '2')
	assert.equal(inbox.badgeLabel, '2 nieuw')
	assert.equal(inbox.items, undefined)
})

test('a larger group leads to its first item and opens the rest', () => {
	const cases = residentBarMenu(GROUPS, 'x').items[2]
	assert.equal(cases.link, '/mijn/zaken')
	assert.equal(cases.badge, undefined)
	assert.deepEqual(
		cases.items.map((child) => child.name),
		['Mijn zaken', 'Mijn taken'],
	)
})

test('no groups, no bar menu', () => {
	assert.equal(residentBarMenu([], 'x'), null)
	assert.equal(residentBarMenu(null, 'x'), null)
})

test('the shell puts the bar menu in the header and empties the side column', () => {
	const app = read('src/site/App.vue')
	assert.match(app, /site\?\.residentMenu\?\.inHeader === true/)
	assert.match(
		app,
		/if \(this\.residentMenuInHeader\) \{\n\t+return \[\]\n\t+\}\n\t+const lib = this\.residentMenuLib\n\t+if \(!lib \|\| !lib\.showsResidentMenu/,
	)
	assert.match(
		app,
		/ownBarMenu\(\) \{\n\t+if \(!this\.residentMenuInHeader\) \{\n\t+return null/,
	)
})

test('Mijn Lindenmark draws its resident menu and the chooser in the bar', () => {
	const portal = JSON.parse(read('lib/Settings/sites/mijn-lindenmark.json')).portal
	assert.equal(portal.residentMenu.inHeader, true)
	assert.equal(portal.residentMenu.actingForInHeader, true)
})

test('MijnOverheid (voorbeeld) draws its resident menu in the bar', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	const portal = site.portal || site
	assert.equal(portal.residentMenu.inHeader, true)
	// The acting-for chooser too, beside Esther's name (board rijkshuisstijl/PtOverview).
	assert.equal(portal.residentMenu.actingForInHeader, true)
})

test('the shell puts the acting-for chooser in the header and the overview leaves its bar out', () => {
	const app = read('src/site/App.vue')
	assert.match(app, /site\?\.residentMenu\?\.actingForInHeader === true\n\t+&& Boolean\(this\.session\)/)
	assert.match(app, /<template v-if="actingForInHeader" #account>\n\t+<ActingForBar\n\t+compact/)
	// A designed header draws the chooser too, with or without a utility line
	// (board frankendesk/PtHeader), not only the plain one.
	const header = read('src/site/components/BrandHeader.vue')
	assert.equal(header.match(/<slot v-if="session" name="account" \/>\n\t+<HeaderTools/g)?.length, 2)
	const area = read('src/site/components/AccountArea.vue')
	assert.match(area, /<ActingForBar\n\t+v-if="isHome && !actingForInHeader"/)
	assert.match(area, /this\.portal\?\.residentMenu\?\.actingForInHeader === true/)
})

test('the overview marks only its own page, not the pages below it', () => {
	const [overview, inbox] = residentBarMenu(GROUPS, 'x').items
	assert.equal(overview.exact, true)
	assert.equal(inbox.exact, undefined)
	assert.match(
		read('src/site/components/SiteMenu.vue'),
		/exact && current !== 'page' \? undefined : current/,
	)
})
