#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// resident-menu-link-items.spec.mjs: a portal's menu layout may place a plain
// link to an in-site route (`{name, names?, link}`) beside the sections it
// names, so a header bar can hold "Wijziging doorgeven" (board kvk/PtHeader).
//
// Usage:
//   node --test tests/resident-menu-link-items.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { laidOut, linkItem, residentBarMenu } from '../src/site/lib/residentMenu.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const hrefFor = (route) => `/apps/portaliq/site?route=${encodeURIComponent(route)}`
const t = (key) => key

test('a link item is a name and an in-site route', () => {
	assert.deepEqual(linkItem({ name: 'Wijziging doorgeven', link: '/verhuizing-doorgeven' }, { hrefFor }), {
		key: 'link:/verhuizing-doorgeven',
		name: 'Wijziging doorgeven',
		link: '/verhuizing-doorgeven',
		href: hrefFor('/verhuizing-doorgeven'),
	})
})

test('a link item reads its name in the page language', () => {
	const item = linkItem({ name: 'Wijziging doorgeven', names: { en: 'Report a change' }, link: '/w' }, { hrefFor, locale: 'en-GB' })
	assert.equal(item.name, 'Report a change')
})

test('anything else is no link item', () => {
	for (const declared of ['cases', null, { name: 'x', link: 'https://example.com' }, { name: 'x', link: '//example.com' }, { name: '', link: '/a' }, { link: '/a' }]) {
		assert.equal(linkItem(declared, { hrefFor }), null)
	}
})

test('the layout places a link item where it is declared, and the bar draws it as an entry', () => {
	const groups = laidOut([], {
		layout: [
			{ title: 'Overzicht', items: ['overview'] },
			{ title: 'Wijziging doorgeven', items: [{ name: 'Wijziging doorgeven', link: '/verhuizing-doorgeven' }] },
		],
		t,
		hrefFor,
	})
	assert.deepEqual(groups.map((group) => group.title), ['Overzicht', 'Wijziging doorgeven'])
	const bar = residentBarMenu(groups, 'Mijn KVK')
	assert.equal(bar.items[1].name, 'Wijziging doorgeven')
	assert.equal(bar.items[1].link, '/verhuizing-doorgeven')
})

test('the KVK portal draws its menu in the header bar as board kvk/PtHeader names it', () => {
	const site = JSON.parse(readFileSync(join(ROOT, 'lib/Settings/sites/mijn-kvk.json'), 'utf8'))
	const menu = site.portal.residentMenu
	assert.equal(menu.inHeader, true)
	assert.deepEqual(menu.groups.map((group) => group.title), ['Overzicht', 'Mijn zaken', 'Berichten', 'Uittreksels', 'Mijn gegevens', 'Wijziging doorgeven'])
})
