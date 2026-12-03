/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A portal may put the resident's groups in the header bar
 * (residentMenu.inHeader, board rijkshuisstijl/PtHeader).
 *
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-put-the-residents-groups-in-the-header-bar
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { residentBarMenu } from '../src/site/lib/shellData.js'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const read = (...parts) => readFileSync(join(root, ...parts), 'utf8')

const groups = [
	{ title: 'Overzicht', items: [{ name: 'Overzicht', link: '/mijn', href: '/s/mijn' }] },
	{ title: 'Berichtenbox', items: [{ name: 'Berichten', link: '/mijn/berichten', badge: '3', badgeLabel: '3 ongelezen' }] },
	{ title: 'Lopende zaken', items: [{ name: 'Mijn zaken', link: '/mijn/zaken' }, { name: 'Mijn taken', link: '/mijn/taken', badge: '1', badgeLabel: '1 open' }] },
	{ title: 'Leeg', items: [] },
]
const session = { subject: 'esther' }

test('a portal that asks for it gets one link per group, opening its first item', () => {
	const site = { residentMenu: { inHeader: true } }
	const bar = residentBarMenu(site, { session, groups, title: 'MijnOverheid' })
	assert.equal(bar.title, 'MijnOverheid')
	assert.equal(bar.position, 0)
	assert.deepEqual(bar.items.map((item) => [item.name, item.link]), [
		['Overzicht', '/mijn'],
		['Berichtenbox', '/mijn/berichten'],
		['Lopende zaken', '/mijn/zaken'],
	])
	assert.equal(bar.items[0].href, '/s/mijn')
	assert.equal(bar.items[1].badge, '3')
	assert.equal(bar.items[1].badgeLabel, '3 ongelezen')
	// The group's first count, even when it sits on a later item.
	assert.equal(bar.items[2].badge, '1')
	assert.equal(bar.items[0].badge, undefined)
})

test('signed out, without the switch, or without groups the bar keeps the website menus', () => {
	const on = { residentMenu: { inHeader: true } }
	assert.equal(residentBarMenu(on, { session: null, groups, title: 'x' }), null)
	assert.equal(residentBarMenu({ residentMenu: {} }, { session, groups, title: 'x' }), null)
	assert.equal(residentBarMenu({ residentMenu: { inHeader: 'yes' } }, { session, groups, title: 'x' }), null)
	assert.equal(residentBarMenu({}, { session, groups, title: 'x' }), null)
	assert.equal(residentBarMenu(on, { session, groups: [], title: 'x' }), null)
	assert.equal(residentBarMenu(on, { session, groups: [{ title: 'Leeg', items: [] }], title: 'x' }), null)
})

test('the header block draws the bar from barMenus, which falls back to the website menus', () => {
	const app = read('src', 'site', 'App.vue')
	assert.match(app, /:menus="barMenus"/)
	const barMenus = app.slice(app.indexOf('\t\tbarMenus() {'), app.indexOf('\t\townAreaLink() {'))
	assert.match(barMenus, /residentBarMenu\(this\.site,/)
	assert.match(barMenus, /return bar \? \[bar\] : this\.headerMenus/)
})

test('MijnOverheid (voorbeeld) asks for it and Zuiddrecht does not', () => {
	const ministry = JSON.parse(read('lib', 'Settings', 'sites', 'mijnoverheid-voorbeeld.json'))
	assert.equal(ministry.portal.residentMenu.inHeader, true)
	assert.deepEqual(ministry.portal.residentMenu.groups.map((group) => group.title), [
		'Overzicht', 'Berichtenbox', 'Lopende zaken', 'Uw gegevens', 'Instellingen',
	])
	const zuiddrecht = JSON.parse(read('lib', 'Settings', 'sites', 'zuiddrecht.json'))
	assert.notEqual(zuiddrecht.portal.residentMenu?.inHeader, true)
})
