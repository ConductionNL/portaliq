/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The portal menu's top-level items as the editor changes them: stored order
 * wins, order is renumbered 0..n after every change, a sub-menu travels with
 * its item, and an item without a name is refused.
 */

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	addMenuItem,
	menuPayload,
	moveMenuItem,
	removeMenuItem,
	renameMenuItem,
	sortedMenuItems,
} from '../src/editor/menuModel.js'

function items() {
	return [
		{
			name: 'Zaken',
			link: '/zaken',
			order: 5,
			items: [{ name: 'Open', link: '/zaken/open' }],
		},
		{ name: 'Home', link: '/', order: 1 },
		{ name: 'Contact', link: '/contact', order: 9 },
	]
}

test('items come back in stored order, renumbered 0..n, sub-menu intact', () => {
	const sorted = sortedMenuItems(items())
	assert.deepEqual(
		sorted.map((i) => i.name),
		['Home', 'Zaken', 'Contact'],
	)
	assert.deepEqual(
		sorted.map((i) => i.order),
		[0, 1, 2],
	)
	assert.deepEqual(sorted[1].items, [{ name: 'Open', link: '/zaken/open' }])
})

test('no items read as an empty menu, and the input is not mutated', () => {
	assert.deepEqual(sortedMenuItems(undefined), [])
	const input = items()
	sortedMenuItems(input)
	assert.equal(input[0].order, 5)
})

test('an item without an order sorts first', () => {
	const sorted = sortedMenuItems([{ name: 'B', order: 3 }, { name: 'A' }])
	assert.deepEqual(
		sorted.map((i) => i.name),
		['A', 'B'],
	)
})

test('adding trims name and link and appends at the end', () => {
	const next = addMenuItem(sortedMenuItems(items()), {
		name: '  Nieuws ',
		link: ' /nieuws ',
	})
	assert.equal(next.length, 4)
	assert.deepEqual(next[3], { name: 'Nieuws', link: '/nieuws', order: 3 })
})

test('adding without a link stores an empty link; without a name it throws', () => {
	assert.equal(addMenuItem([], { name: 'X' })[0].link, '')
	for (const name of ['', '   ', undefined, null]) {
		assert.throws(() => addMenuItem([], { name, link: '/x' }), /needs a name/)
	}
	assert.deepEqual(addMenuItem(undefined, { name: 'X', link: '/x' }), [
		{ name: 'X', link: '/x', order: 0 },
	])
})

test('renaming changes one item, trims, and refuses an empty name', () => {
	const base = sortedMenuItems(items())
	const next = renameMenuItem(base, 1, ' Mijn zaken ')
	assert.equal(next[1].name, 'Mijn zaken')
	assert.equal(next[1].link, '/zaken')
	assert.equal(base[1].name, 'Zaken', 'the input is left alone')
	assert.throws(() => renameMenuItem(base, 1, '  '), /needs a name/)
})

test('moving swaps neighbours and renumbers; at an end the item stays', () => {
	const base = sortedMenuItems(items())
	const down = moveMenuItem(base, 0, 1)
	assert.deepEqual(
		down.map((i) => i.name),
		['Zaken', 'Home', 'Contact'],
	)
	assert.deepEqual(
		down.map((i) => i.order),
		[0, 1, 2],
	)
	const up = moveMenuItem(base, 2, -1)
	assert.deepEqual(
		up.map((i) => i.name),
		['Home', 'Contact', 'Zaken'],
	)
	assert.deepEqual(
		moveMenuItem(base, 0, -1).map((i) => i.name),
		['Home', 'Zaken', 'Contact'],
	)
	assert.deepEqual(
		moveMenuItem(base, 2, 1).map((i) => i.name),
		['Home', 'Zaken', 'Contact'],
	)
})

test('a sub-menu travels with its moved item', () => {
	const moved = moveMenuItem(sortedMenuItems(items()), 1, 1)
	assert.equal(moved[2].name, 'Zaken')
	assert.equal(moved[2].items.length, 1)
})

test('removing drops the item with its sub-menu and renumbers', () => {
	const next = removeMenuItem(sortedMenuItems(items()), 1)
	assert.deepEqual(
		next.map((i) => i.name),
		['Home', 'Contact'],
	)
	assert.deepEqual(
		next.map((i) => i.order),
		[0, 1],
	)
	assert.equal(JSON.stringify(next).includes('Open'), false)
	assert.equal(
		removeMenuItem(sortedMenuItems(items()), 7).length,
		3,
		'an unknown index removes nothing',
	)
})

test('the stored menu drops the envelope, id and version and keeps the rest', () => {
	const menu = {
		'@self': { updated: 't' },
		id: 'm1',
		version: '2',
		name: 'Hoofdmenu',
		items: [],
	}
	const payload = menuPayload(menu, [
		{ name: 'B', order: 4 },
		{ name: 'A', order: 2 },
	])
	assert.deepEqual(payload, {
		name: 'Hoofdmenu',
		items: [
			{ name: 'B', order: 0 },
			{ name: 'A', order: 1 },
		],
	})
	assert.equal('@self' in menu, true, 'the menu as read is left alone')
})
