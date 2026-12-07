// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The cards on My details that offer their 'Change' (board zuidwaard/PtAccount):
// each card registers while it offers one, and the page's 'Change details'
// button opens the first in reading order.
//
// @spec openspec/specs/site-forms/spec.md#requirement-my-details-offers-one-change-details-button

/**
 * An empty list of offers.
 *
 * @return {{offers: Array<{el: (Element|null), open: () => void}>}}
 */
export function createDetailsEdits() {
	return { offers: [] }
}

/**
 * Register a card's offer, once.
 *
 * @param {{offers: Array<object>}} edits The list.
 * @param {{el: (Element|null), open: () => void}} offer The card's offer.
 * @return {void}
 */
export function addEdit(edits, offer) {
	if (edits && !edits.offers.some((o) => o.open === offer.open)) {
		edits.offers.push(offer)
	}
}

/**
 * Drop a card's offer.
 *
 * @param {{offers: Array<object>}} edits The list.
 * @param {() => void} open The offer's open function.
 * @return {void}
 */
export function removeEdit(edits, open) {
	if (!edits) {
		return
	}
	const at = edits.offers.findIndex((o) => o.open === open)
	if (at >= 0) {
		edits.offers.splice(at, 1)
	}
}

/**
 * The offer that comes first on the page; the first registered when the
 * cards' places are unknown.
 *
 * @param {{offers: Array<object>}} edits The list.
 * @return {object|null} The offer, or null when no card offers one.
 */
export function firstEdit(edits) {
	const offers = edits?.offers || []
	if (offers.length === 0) {
		return null
	}
	// DOCUMENT_POSITION_FOLLOWING (4): b comes after a.
	return [...offers].sort((a, b) => {
		if (!a.el || !b.el || typeof a.el.compareDocumentPosition !== 'function') {
			return 0
		}
		return a.el.compareDocumentPosition(b.el) & 4 ? -1 : 1
	})[0]
}
