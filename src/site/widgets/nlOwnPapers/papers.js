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
 * The block for the documents card: the placement's collection, heading and
 * grouping; an empty heading leaves the collection's own label.
 *
 * @param {{collection?: string, label?: string, groupBy?: string, empty?: string}} placement The widget's props.
 * @return {object} The normalised documents block.
 */
export function papersBlock(placement) {
	const own = placement || {}
	const block = {
		type: 'documents',
		collection: String(own.collection || ''),
		eachRecord: true,
		together: true,
	}
	for (const [from, to] of OPTIONAL) {
		const value = String(own[from] || '').trim()
		if (value !== '') {
			block[to] = value
		}
	}
	return block
}

/**
 * A heading in the page language: `labels[locale]`, else its region-less
 * language, else `label`.
 *
 * @param {string} label The heading as written.
 * @param {object|null} labels The heading per language.
 * @param {string} locale The page language.
 * @return {string} The heading to show.
 */
export function headingIn(label, labels, locale) {
	const all = labels && typeof labels === 'object' ? labels : {}
	const lang = String(locale || '')
	return all[lang] || all[lang.split('-')[0]] || label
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
