/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A link list drawn as a side menu (boards conduction/PtTeam and
 * PtEnvironment: the "Instellingen" card left of the content). The author
 * marks the page the menu sits on with `current: true`; that link carries
 * aria-current="page" and the drawn bar. At most one link is current.
 */

/** The displays a link list knows; anything else draws `plain`. */
export const DISPLAYS = [
	'plain',
	'card',
	'tinted',
	'inverse',
	'accent',
	'grid',
	'side',
]

/**
 * @param {unknown} display The authored display.
 * @return {string} A known display, `plain` otherwise.
 */
export function linkListDisplay(display) {
	return DISPLAYS.includes(display) ? display : 'plain'
}

/**
 * Which of the links is the current page: the first one the author marked
 * with `current: true` (the boolean, not a string), -1 when none is.
 *
 * @param {unknown} links The authored links.
 * @return {number} The index of the current link, or -1.
 */
export function currentLinkIndex(links) {
	if (!Array.isArray(links)) {
		return -1
	}
	return links.findIndex((link) => Boolean(link) && link.current === true)
}

/**
 * A link's text in the page language: `labels.<lang>` when the author wrote
 * one for it (a site in Dutch and English, board conduction/PtDocuments
 * "Mappen"), else `label`, else the address.
 *
 * @param {object} link The authored link.
 * @param {string} language The page language, `nl` or `en`.
 * @return {string} The text.
 */
export function linkLabel(link, language) {
	const own = ownLabel(link, language)
	return own || String(link?.label || link?.href || '').trim()
}

/**
 * @param {object} link The authored link.
 * @param {string} language The page language.
 * @return {string} The label written for the language, '' when none.
 */
function ownLabel(link, language) {
	const labels =
		link && link.labels && typeof link.labels === 'object' ? link.labels : {}
	return typeof labels[language] === 'string' ? labels[language].trim() : ''
}

/**
 * The collections a link counts (board conduction/PtDocuments, the number
 * beside each folder in "Mappen"): `count` names one `{app, collection}` or
 * a list of them; anything without both names is left out. A source that
 * also names `documents` counts that group of papers on the collection's
 * rows (SLA, Privacy, Rapportages) instead of the rows themselves.
 *
 * @param {object} link The authored link.
 * @return {Array<{app: string, collection: string, documents?: string}>} The sources, none when the link counts nothing.
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-each-folder-counts-its-documents-req-cdo-007
 */
export function linkCountSources(link) {
	const named = link && link.count
	const list = Array.isArray(named) ? named : named ? [named] : []
	return list
		.filter((source) => source && typeof source === 'object')
		.map((source) => {
			const documents = String(source.documents || '').trim()
			return {
				app: String(source.app || '').trim(),
				collection: String(source.collection || '').trim(),
				...(documents ? { documents } : {}),
			}
		})
		.filter((source) => source.app !== '' && source.collection !== '')
}

/**
 * The number a link shows: the rows of every collection it counts, summed.
 * Null while a collection is not read yet, failed or is not offered, so a
 * folder never shows a number that is too low.
 *
 * @param {Array<{app: string, collection: string}>} sources The link's sources.
 * @param {object} store Rows per count key (`app:collection`, or `app:collection:documents` for papers) as read, null for a failed read.
 * @return {number|null} The count, or null when it cannot be told.
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-each-folder-counts-its-documents-req-cdo-007
 */
export function linkCount(sources, store) {
	if (!Array.isArray(sources) || sources.length === 0) {
		return null
	}
	const counts = sources.map((source) => storedRows(store, source))
	if (counts.some((rows) => !Array.isArray(rows))) {
		return null
	}
	return counts.reduce((total, rows) => total + rows.length, 0)
}

/**
 * The key a collection's rows are stored under.
 *
 * @param {{app: string, collection: string, documents?: string}} source A counted collection.
 * @return {string} The `app:collection` key, `app:collection:documents` for a group of papers.
 */
export function countKey(source) {
	const group = source.documents ? `:${source.documents}` : ''
	return `${source.app}:${source.collection}${group}`
}

/**
 * The rows read for one collection.
 *
 * @param {object} store Rows per count key (`app:collection`, or `app:collection:documents` for papers) as read, null for a failed read.
 * @param {{app: string, collection: string, documents?: string}} source A counted collection.
 * @return {Array|null|undefined} The rows, null for a failed read, undefined when not read.
 */
function storedRows(store, source) {
	return store ? store[countKey(source)] : undefined
}

/**
 * Every collection the links count, each once, in the order they first appear.
 *
 * @param {Array} links The link list's links.
 * @return {Array<{app: string, collection: string}>} The distinct sources.
 */
export function distinctCountSources(links) {
	const seen = new Map()
	for (const link of Array.isArray(links) ? links : []) {
		for (const source of linkCountSources(link)) {
			seen.set(countKey(source), source)
		}
	}
	return [...seen.values()]
}
