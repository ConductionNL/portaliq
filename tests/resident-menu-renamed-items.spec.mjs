#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// resident-menu-renamed-items.spec.mjs: a portal's menu layout may place a
// contributed page under a name of its own in the menu only
// (`{item, name?, names?}`), so mijn-conduction's Tickets dropdown reads
// "Mijn tickets" (board conduction/PtChrome) while the list page and the
// breadcrumb keep "Tickets".
//
// Usage:
//   node --test tests/resident-menu-renamed-items.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { buildNav } from '../src/shared/portalNav.js'
import { renamedItem, residentMenuGroups } from '../src/site/lib/residentMenu.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const site = JSON.parse(readFileSync(join(ROOT, 'lib/Settings/sites/mijn-conduction.json'), 'utf8'))
const t = (key, vars = {}) => key.replace(/\{(\w+)\}/g, (_, name) => String(vars[name]))

const PIPELINQ = {
	app: 'pipelinq',
	label: 'Pipelinq',
	collections: [{ id: 'organisationRequests', label: 'Requests', register: 'pipelinq', schema: 'request' }],
	pages: [{ id: 'organisationRequests', label: 'Requests', blocks: [{ type: 'collection', collection: 'organisationRequests' }] }],
}

test('a renamed item names the item it places and its menu name in the page language', () => {
	const declared = { item: 'pipelinq:organisationRequests', name: 'Mijn tickets', names: { en: 'My tickets' } }
	assert.deepEqual(renamedItem(declared, 'nl'), { item: 'pipelinq:organisationRequests', name: 'Mijn tickets' })
	assert.deepEqual(renamedItem(declared, 'en-GB'), { item: 'pipelinq:organisationRequests', name: 'My tickets' })
	assert.deepEqual(renamedItem({ item: 'inbox' }), { item: 'inbox', name: '' })
})

test('anything else is no renamed item', () => {
	for (const declared of ['cases', null, {}, { item: '' }, { item: 3 }, { name: 'x', link: '/a' }]) {
		assert.equal(renamedItem(declared), null)
	}
})

function groupsIn(locale, apps) {
	const menu = site.portal.residentMenu
	return residentMenuGroups(buildNav(apps, t, {}), {
		t,
		hrefFor: (route) => route,
		layout: menu.groups,
		leaveOut: menu.leaveOut,
		locale,
		onlyDeclared: menu.onlyDeclared,
	})
}

test('mijn-conduction lists its tickets as Mijn tickets first under Tickets, in Dutch and English', () => {
	for (const [locale, name] of [['nl', 'Mijn tickets'], ['en', 'My tickets']]) {
		const tickets = groupsIn(locale, [PIPELINQ]).find((group) => group.key === 'layout:1')
		assert.ok(tickets, 'no Tickets group')
		assert.equal(tickets.items[0].key, 'pipelinq:organisationRequests')
		assert.equal(tickets.items[0].name, name)
	}
})

test('without pipelinq the renamed item is left out, as the contributed page is', () => {
	const tickets = groupsIn('nl', []).find((group) => group.key === 'layout:1')
	assert.ok(tickets)
	assert.ok(!tickets.items.some((item) => item.key === 'pipelinq:organisationRequests'))
	assert.equal(tickets.items[0].name, 'Ticket aanmaken')
})

test('the page heading and breadcrumb name stay Tickets', () => {
	assert.deepEqual(site.portal.residentMenu.labels['pipelinq:organisationRequests'], { nl: 'Tickets', en: 'Tickets' })
})

test('a renamed item opts in a page that keeps out of the menu, as its plain name does', () => {
	const hidden = {
		...PIPELINQ,
		pages: [{ ...PIPELINQ.pages[0], menu: false }],
	}
	const build = (item) => residentMenuGroups(buildNav([hidden], t, {}), {
		t,
		hrefFor: (route) => route,
		layout: [{ title: 'Tickets', items: [item] }],
		locale: 'nl',
	})
	const placed = (groups) => groups.flatMap((group) => group.items).filter((entry) => entry.key === 'pipelinq:organisationRequests')
	assert.equal(placed(build('pipelinq:organisationRequests')).length, 1)
	const renamed = placed(build({ item: 'pipelinq:organisationRequests', name: 'Mijn tickets' }))
	assert.equal(renamed.length, 1)
	assert.equal(renamed[0].name, 'Mijn tickets')
})
