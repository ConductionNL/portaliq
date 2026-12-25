/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The short facts under a link in a link list, such as a service card's
 * cost, the time it takes to fill in and how long the answer takes (board
 * frankendesk/PtStart: "Gratis · 5 minuten · Verwerkt in 1 werkdag").
 */

/** At most this many facts show; a card is no table. */
export const MAX_FACTS = 4

/**
 * The facts of a link as plain, trimmed lines. A fact may be a string or an
 * object with a `text`; anything else, and an empty line, is left out.
 *
 * @param {unknown} facts The authored facts.
 * @return {Array<string>} At most MAX_FACTS lines.
 */
export function linkFacts(facts) {
	if (!Array.isArray(facts)) {
		return []
	}
	return facts
		.map(factLine)
		.filter((fact) => fact !== '')
		.slice(0, MAX_FACTS)
}

/**
 * @param {unknown} fact One authored fact.
 * @return {string} Its line of text, '' when it has none.
 */
function factLine(fact) {
	if (typeof fact === 'string' || typeof fact === 'number') {
		return String(fact).trim()
	}
	return hasText(fact) ? fact.text.trim() : ''
}

/**
 * @param {unknown} fact One authored fact.
 * @return {boolean} Whether it is an object with a text.
 */
function hasText(fact) {
	return Boolean(fact) && typeof fact === 'object' && typeof fact.text === 'string'
}
