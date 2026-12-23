// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Where a detail block's apart link rows go (blockLayout `apartFields`, board
// conduction/PtTicket 'Hoort bij'). The card draws them after its own
// timeline; on a page where the timeline is a block of its own after the
// detail block, they follow that block instead, as their own section.
//
// Imports nothing, so tests/apart-target.spec.mjs runs it as node.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-block-may-draw-link-rows-as-a-section-of-their-own

/** A collection name usable in an element id. */
const NAME = /^[A-Za-z][A-Za-z0-9_-]{0,63}$/

/**
 * The collection a page item shows, or ''.
 *
 * @param {object} item The page item.
 * @return {string}
 */
function collectionOf(item) {
	const name = item?.block?.collection
	return typeof name === 'string' && NAME.test(name) ? name : ''
}

/**
 * The id of the place after a timeline block where apart link rows go, or ''
 * when the item is no timeline block of a named collection.
 *
 * @param {object} item The page item.
 * @return {string}
 */
export function apartTargetId(item) {
	const name = collectionOf(item)
	return item?.kind === 'timeline' && name !== '' ? `pq-apart-${name}` : ''
}

/**
 * The collection of a detail item, or '' for any other item.
 *
 * @param {object} item The page item.
 * @return {string}
 */
function detailCollectionOf(item) {
	return item?.kind === 'detail' ? collectionOf(item) : ''
}

/**
 * Whether an item is a timeline block of the named collection.
 *
 * @param {object} item The page item.
 * @param {string} name The collection.
 * @return {boolean}
 */
function isTimelineOf(item, name) {
	return item?.kind === 'timeline' && collectionOf(item) === name
}

/**
 * The selector a detail block sends its apart link rows to: the place after
 * the first timeline block of the same collection that comes after it on the
 * page. '' when there is none, so the card keeps drawing them itself.
 *
 * @param {object} item The detail item.
 * @param {Array<object>} items Every item of the page, in page order.
 * @return {string}
 */
export function apartTargetOf(item, items) {
	const name = detailCollectionOf(item)
	if (name === '' || !Array.isArray(items)) {
		return ''
	}
	const at = items.indexOf(item)
	const timeline = items.find((other, i) => i > at && isTimelineOf(other, name))
	return timeline ? `#${apartTargetId(timeline)}` : ''
}
