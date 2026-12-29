// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The documents block the own-papers card draws (own-papers-widget): one
// card with the papers of every record the visitor reads in a collection,
// the block a page draws as `documents` with `eachRecord` and `together`.
// Plain functions without Vue, so node tests them.
//
// @spec openspec/changes/own-papers-widget/specs/site-look/spec.md#requirement-a-cms-page-may-show-the-papers-of-the-visitors-own-records-in-one-card

/**
 * The optional words of a placement and the block key each lands on.
 *
 * @type {Array<[string, string]>}
 */
const OPTIONAL = [
	['label', 'label'],
	['groupBy', 'groupBy'],
	['empty', 'emptyLabel'],
]

/**
 * The optional words a placement sets, under the block keys they land on.
 *
 * @param {object} own The widget's props.
 * @return {object} The words that are not empty.
 */
function wordsOf(own) {
	const words = {}
	for (const [from, to] of OPTIONAL) {
		const value = String(own[from] || '').trim()
		if (value !== '') {
			words[to] = value
		}
	}
	return words
}

/**
 * The block for the documents card: the placement's collection, heading and
 * grouping; an empty heading leaves the collection's own label.
 *
 * @param {{collection?: string, label?: string, groupBy?: string, empty?: string}} placement The widget's props.
 * @return {object} The normalised documents block.
 */
export function papersBlock(placement) {
	const own = Object(placement)
	return {
		type: 'documents',
		collection: String(own.collection || ''),
		eachRecord: true,
		together: true,
		...wordsOf(own),
	}
}

/**
 * A heading in the page language: `labels[locale]`, else its region-less
 * language, else ''.
 *
 * @param {object|null} labels The heading per language.
 * @param {string} locale The page language.
 * @return {string} The heading for that language, or ''.
 */
export function headingIn(labels, locale) {
	const all = Object(labels)
	const lang = String(locale || '')
	return all[lang] || all[lang.split('-')[0]] || ''
}

/**
 * Whether the collection lists papers at all: only a collection that
 * declares `documents` has a route to read them.
 *
 * @param {object|null} collection The collection as the visitor's contribution declares it.
 * @return {boolean}
 */
export function listsPapers(collection) {
	const documents = collection?.documents
	return Boolean(
		documents && typeof documents === 'object' && !Array.isArray(documents),
	)
}
