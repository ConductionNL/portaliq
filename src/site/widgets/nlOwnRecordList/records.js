// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the own-record list draws (board conduction/PtDocuments 'Alle
// documenten'): the visitor's own rows of several collections, possibly of
// several apps, in one table, newest first. Each source a placement names is
// one collection with the folder its rows sit in and the fields that give a
// row its title, its note, its date and its status. The rows come from the
// shell's subject-scoped reads only (REQ-SNW-012), so a row of another
// organisation is never among them, and a source the visitor's contributions
// do not declare is skipped rather than read.

import { textLanguage } from '../../../shared/readingLanguage.js'
import { MIJN_LANGUAGES } from '../../components/mijn/languages.js'
import { authoredLink } from '../../components/mijn/links.js'
import { renderedFact } from '../nlOwnFacts/facts.js'
import { rowId } from '../ownData.js'

/** The most rows the table shows. */
export const MAX_ROWS = 50

/**
 * A value as trimmed text when it is text, else ''.
 *
 * @param {unknown} value The value.
 * @return {string} The text.
 */
function textIn(value) {
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * A field name as a placement may write it: plain letters, digits and
 * underscores only, so a source cannot reach into a nested or computed path.
 *
 * @param {unknown} value The authored field.
 * @return {string} The field, or ''.
 */
function fieldIn(value) {
	const field = textIn(value)
	return /^[A-Za-z_][A-Za-z0-9_]*$/.test(field) ? field : ''
}

/**
 * A text in the page language: `<plural>.<lang>` when the placement wrote it,
 * else `<key>`.
 *
 * @param {object} entry The authored entry.
 * @param {string} key The key, e.g. `folder`.
 * @param {string} plural The key of its translations, e.g. `folders`.
 * @param {string} language The page language.
 * @return {string} The text.
 */
function textInLanguage(entry, key, plural, language) {
	return textIn(entry?.[plural]?.[language]) || textIn(entry?.[key])
}

/**
 * The sources a placement names, kept to what can be read and drawn: each
 * needs an app, a collection and a title field. Labels are resolved to the
 * page language here, so the widget only draws.
 *
 * @param {unknown} sources The placement's `sources` prop.
 * @param {string} [locale] The page language.
 * @return {Array<{app: string, collection: string, folder: string, title: string, prefix: string, meta: string, date: string, status: string, statuses: object, href: string, route: string}>} The sources.
 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
 */
export function authoredSources(sources, locale = '') {
	if (!Array.isArray(sources)) {
		return []
	}
	const language = textLanguage(locale, MIJN_LANGUAGES)
	return sources
		.filter(
			(entry) =>
				entry
				&& typeof entry === 'object'
				&& textIn(entry.app) !== ''
				&& textIn(entry.collection) !== ''
				&& fieldIn(entry.title) !== '',
		)
		.map((entry) => {
			const link = authoredLink(entry.href)
			const statuses = {}
			if (entry.statuses && typeof entry.statuses === 'object') {
				for (const [value, label] of Object.entries(entry.statuses)) {
					const text =
						typeof label === 'string'
							? label.trim()
							: textInLanguage(label, 'label', 'labels', language)
					if (text !== '') {
						statuses[value] = text
					}
				}
			}
			return {
				app: textIn(entry.app),
				collection: textIn(entry.collection),
				folder: textInLanguage(entry, 'folder', 'folders', language),
				title: fieldIn(entry.title),
				prefix: textInLanguage(entry, 'prefix', 'prefixes', language),
				meta: fieldIn(entry.meta),
				date: fieldIn(entry.date),
				status: fieldIn(entry.status),
				statuses,
				href: link ? link.href : '',
				route: link ? link.route : '',
			}
		})
}

/**
 * A row's date as a time, for the order; NaN when it has none.
 *
 * @param {unknown} value The date field's value.
 * @return {number} The time.
 */
function timeOf(value) {
	if (typeof value !== 'string' || value.trim() === '') {
		return Number.NaN
	}
	return Date.parse(value)
}

/**
 * A field's value as one line of text, or '' when it is not text or a number.
 *
 * @param {unknown} value The value.
 * @return {string} The text.
 */
function lineOf(value) {
	if (typeof value === 'number' && Number.isFinite(value)) {
		return String(value)
	}
	return textIn(value)
}

/**
 * The table's rows: every source's rows, newest first, a row without a date
 * last. A row without a title is left out. A status is shown only when the
 * source names a label for its value, so a back-office state never reaches
 * the page as a raw code.
 *
 * @param {Array<object>} sources The sources `authoredSources` kept.
 * @param {object} store The rows per source, keyed `<app>:<collection>`.
 * @param {string} [locale] The page language, for the date.
 * @param {number} [limit] How many rows, at most.
 * @return {Array<{key: string, title: string, meta: string, folder: string, date: string, status: string, href: string, route: string}>} The rows.
 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
 */
export function recordRows(sources, store, locale = '', limit = MAX_ROWS) {
	const rows = []
	for (const source of Array.isArray(sources) ? sources : []) {
		const key = `${source.app}:${source.collection}`
		const objects = Array.isArray(store?.[key]) ? store[key] : []
		objects.forEach((row, index) => {
			if (!row || typeof row !== 'object') {
				return
			}
			const name = lineOf(row[source.title])
			if (name === '') {
				return
			}
			const statusValue = source.status ? lineOf(row[source.status]) : ''
			const dateValue = source.date ? row[source.date] : ''
			rows.push({
				key: `${key}:${rowId(row) || index}`,
				title: source.prefix ? `${source.prefix} ${name}` : name,
				meta: source.meta ? lineOf(row[source.meta]) : '',
				folder: source.folder,
				date:
					typeof dateValue === 'string' && dateValue.trim() !== ''
						? renderedFact(dateValue, 'date', locale)
						: '',
				time: timeOf(dateValue),
				status: source.statuses[statusValue] || '',
				href: source.href,
				route: source.route,
			})
		})
	}
	const count = Math.trunc(Number(limit))
	const max = count > 0 ? Math.min(count, MAX_ROWS) : MAX_ROWS
	return rows
		.sort((a, b) => {
			const left = Number.isNaN(a.time) ? -Infinity : a.time
			const right = Number.isNaN(b.time) ? -Infinity : b.time
			return right - left
		})
		.slice(0, max)
		.map((row) => {
			const shown = { ...row }
			delete shown.time
			return shown
		})
}
