#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// mijn-picker.spec.mjs: what the widget picker offers on a Mijn page
// (mijn-pages-on-grid REQ-MPG-005 "A hidden block can be brought back",
// REQ-MPG-006, task 6).
//
// Usage:
//   node --test tests/mijn-picker.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { addWidgetAt } from '../src/editor/gridModel.js'
import { firstGrid } from '../src/editor/mijnGrid.js'
import { BLOCKS_SECTION, HIDDEN_SECTION, mijnBlockCards, mijnCatalogue, originOf, sameBlock } from '../src/editor/mijnPicker.js'

const PAGE = {
	id: 'mijn',
	blocks: [
		{ type: 'greeting' },
		{ type: 'cases', collection: 'zaken' },
		{ type: 'detail', collection: 'gegevens' },
		{ type: 'detail', collection: 'organisatie' },
		{ type: 'messages', collection: 'berichten' },
	],
}

const LAYOUT = [
	{ type: 'greeting', place: 'top' },
	{ type: 'detail', collection: 'organisatie', place: 'aside' },
	{ type: 'messages', collection: 'berichten', hidden: true },
]

const first = firstGrid(PAGE, LAYOUT, 'dossiq', 'nl')
const titleOf = (block) => `${block.type}/${block.collection || ''}`

test('a hidden block is offered under Verborgen blokken, and placed with its reference', () => {
	const cards = mijnBlockCards({ first, placements: first.body.widgets, titleOf, hiddenLine: 'Verborgen' })
	assert.equal(cards.length, 1)
	const [card] = cards
	assert.equal(card.section, HIDDEN_SECTION)
	assert.equal(card.widgetKey, 'mijnMessages')
	assert.equal(card.kind, 'mijn')
	assert.equal(card.line, 'Verborgen')
	assert.equal(card.title, 'messages/berichten')
	assert.deepEqual(card.props.block, { app: 'dossiq', page: 'mijn', type: 'messages', collection: 'berichten' })

	const placed = addWidgetAt(first.body.widgets, card.widgetKey, { gridWidth: 12, gridHeight: 4 }, { gridX: 0, gridY: 30 }, card.props)
	const added = placed.widgets.find((widget) => widget.id === placed.id)
	assert.equal(added.widgetKey, 'mijnMessages')
	assert.deepEqual(added.props.block, card.props.block)
	assert.notEqual(added.props, card.props, 'the props are copied, not shared')

	assert.deepEqual(mijnBlockCards({ first, placements: placed.widgets, titleOf, hiddenLine: '' }), [])
})

test('a removed block comes back under the page\'s blocks; two blocks of one type are two cards', () => {
	const placements = first.body.widgets.filter((widget) => widget.widgetKey !== 'mijnDetail')
	const cards = mijnBlockCards({ first, placements, titleOf, hiddenLine: '' })
	assert.deepEqual(cards.map((card) => [card.section, card.title]), [
		[BLOCKS_SECTION, 'detail/gegevens'],
		[BLOCKS_SECTION, 'detail/organisatie'],
		[HIDDEN_SECTION, 'messages/berichten'],
	])
	assert.equal(new Set(cards.map((card) => `${card.kind}:${card.type}`)).size, 3, 'every card has its own picker key')
	assert.deepEqual(cards[1].size, { w: 4, h: first.body.widgets[3].gridHeight })
})

test('the plain mijn<Type> cards are not offered on a Mijn page; public widgets are', () => {
	const catalogue = mijnCatalogue([{ type: 'mijnMessages~1' }], [{ type: 'mijnCases' }, { type: 'nlParagraph' }, { type: 'mijnSteps' }])
	assert.deepEqual(catalogue.map((card) => card.type), ['mijnMessages~1', 'nlParagraph'])
})

test('a widget\'s old place is found by its block, not by its id', () => {
	const cases = { id: 'other-id', widgetKey: 'mijnCases', props: { block: { app: 'dossiq', page: 'mijn', type: 'cases', collection: 'zaken' } } }
	assert.deepEqual(originOf(cases, first, first.origins), { place: 'main', index: 1 })
	assert.equal(originOf({ id: 'p', widgetKey: 'nlParagraph', props: {} }, first, first.origins), null)
	assert.equal(sameBlock({ app: 'a', type: 'cases' }, { app: 'a', type: 'cases', blockTogether: true }), false)
})
