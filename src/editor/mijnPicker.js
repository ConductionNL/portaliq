/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * What the widget picker offers on a Mijn page (mijn-pages-on-grid
 * REQ-MPG-005, REQ-MPG-006), beside the widgets a public page offers:
 *
 * - the page's blocks the grid does not place, under "Blokken van deze
 *   pagina": a block the editor removed, or one the app added;
 * - its hidden blocks under "Verborgen blokken", so one can be brought back.
 *
 * A card is one block, not one widget type: two collection blocks are two
 * cards. It carries the block's widget key and its first props (the block
 * reference and the presentation copied from blockLayout), which the editor
 * places as they are. A `mijn` widget without a block renders nothing for a
 * resident, so the plain `mijn<Type>` registry cards are never offered.
 *
 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-an-editor-must-be-able-to-convert-a-mijn-page-by-editing-it-req-mpg-005
 */

import {
	MIJN_BLOCK_TYPES,
	mijnWidgetEntry,
	mijnWidgetType,
} from './mijnWidgetEntries.js'

/** The section of the page's unplaced blocks. */
export const BLOCKS_SECTION = 'mijn-blocks'

/** The section of the page's hidden blocks. */
export const HIDDEN_SECTION = 'mijn-hidden'

/** The fields that name a block. */
const REFERENCE = [
	'app',
	'page',
	'type',
	'collection',
	'blockDisplay',
	'blockTogether',
]

/**
 * Whether two block references name the same block.
 *
 * @param {object|null} one A block reference.
 * @param {object|null} other Another.
 * @return {boolean} True for the same block.
 */
export function sameBlock(one, other) {
	if (!one || !other) {
		return false
	}
	return REFERENCE.every((field) => (one[field] ?? '') === (other[field] ?? ''))
}

/**
 * Whether a widget on the grid places this block.
 *
 * @param {Array<object>} placements The grid's widgets.
 * @param {object} block A block reference.
 * @return {boolean} True when placed.
 */
function isPlaced(placements, block) {
	return (placements || []).some((widget) =>
		sameBlock(widget?.props?.block, block),
	)
}

/**
 * @param {object} widget A hidden block's widget.
 * @return {number} The height its type declares by default, 4 without one.
 */
function hiddenHeight(widget) {
	const size = mijnWidgetEntry(widget.props?.block?.type)?.defaultSize
	return size?.gridHeight || 4
}

/**
 * One picker card for a block widget.
 *
 * @param {object} widget The block widget.
 * @param {{number: number, section: string, size: object, title: string, line: string}} card The card's place, size and words.
 * @return {object} The card.
 */
function blockCard(widget, { number, section, size, title, line }) {
	return {
		type: `${widget.widgetKey}~${number}`,
		widgetKey: widget.widgetKey,
		props: structuredClone(widget.props),
		title,
		line,
		kind: 'mijn',
		size,
		miniature: widget.widgetKey,
		section,
		testid: `mijn-block-card-${number}`,
	}
}

/**
 * The picker's cards for the page's unplaced and hidden blocks.
 *
 * @param {object} options The page.
 * @param {{body: {widgets: Array<object>}, hidden: Array<object>}} options.first The page's first grid (`mijnGrid.js firstGrid`).
 * @param {Array<object>} options.placements The widgets on the grid now.
 * @param {(block: object) => string} options.titleOf A block's name on its card.
 * @param {string} options.hiddenLine The line under a hidden block's name.
 * @return {Array<object>} The cards, shown blocks first.
 */
export function mijnBlockCards({ first, placements, titleOf, hiddenLine }) {
	const cards = []
	const add = (widget, section, size) => {
		const block = widget?.props?.block
		if (!block || isPlaced(placements, block)) {
			return
		}
		cards.push(
			blockCard(widget, {
				number: cards.length + 1,
				section,
				size,
				title: titleOf(block),
				line: section === HIDDEN_SECTION ? hiddenLine : '',
			}),
		)
	}
	for (const widget of first?.body?.widgets || []) {
		add(widget, BLOCKS_SECTION, { w: widget.gridWidth, h: widget.gridHeight })
	}
	for (const widget of first?.hidden || []) {
		add(widget, HIDDEN_SECTION, { w: 12, h: hiddenHeight(widget) })
	}
	return cards
}

/**
 * The catalogue a Mijn page's picker offers: its block cards, then the
 * public page's cards without the plain `mijn<Type>` widgets.
 *
 * @param {Array<object>} blockCards The block cards.
 * @param {Array<object>} publicCards The public page's cards.
 * @return {Array<object>} The cards.
 */
export function mijnCatalogue(blockCards, publicCards) {
	const plain = new Set(MIJN_BLOCK_TYPES.map(mijnWidgetType))
	return [
		...blockCards,
		...(publicCards || []).filter((card) => !plain.has(card.type)),
	]
}

/**
 * A widget's old place in blockLayout, for its strip while the page is not
 * yet published: `{place, index}`, or null for a widget without a block.
 *
 * The index counts the shown blocks of that place in their order, as the
 * first grid does.
 *
 * @param {object} widget A widget on the grid.
 * @param {{body: {widgets: Array<object>}}} first The page's first grid.
 * @param {Record<string, {place: string, index: number}>} origins The first grid's origins, by its widget ids.
 * @return {{place: string, index: number}|null} The old place.
 */
export function originOf(widget, first, origins) {
	const block = widget?.props?.block
	if (!block) {
		return null
	}
	const match = (first?.body?.widgets || []).find((one) =>
		sameBlock(one.props?.block, block),
	)
	return match ? origins?.[match.id] || null : null
}
