/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

import { localText } from '../components/mijn/displays.js'

/**
 * A collection table's choice filters (blockLayout `filters`, board
 * conduction/PtTickets: 'Alle apps', 'Prioriteit'): per filter a field and
 * the words of its "every value" choice. The values to choose from are the
 * table's own rows, read in the collection's words.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-choice-filters
 */

const FIELD = /^[A-Za-z][A-Za-z0-9_]*$/

/**
 * The entry's filters in the page language: `[{field, label}]`, each field
 * once, at most five; null when none is well formed.
 *
 * @param {unknown} raw The entry's `filters`.
 * @param {string} locale The page language.
 * @return {Array<{field: string, label: string}>|null} The filters, or null.
 */
export function filtersIn(raw, locale) {
	const lang = String(locale || '')
	const seen = new Set()
	const out = (Array.isArray(raw) ? raw : [])
		.map((filter) => filterIn(filter, lang))
		.filter((filter) => {
			const fresh = filter !== null && !seen.has(filter.field)
			if (fresh) {
				seen.add(filter.field)
			}
			return fresh
		})
		.slice(0, 5)
	return out.length > 0 ? out : null
}

/**
 * @param {unknown} filter One filter as declared.
 * @param {string} lang The page language.
 * @return {{field: string, label: string}|null} The filter, or null.
 */
function filterIn(filter, lang) {
	const field = String(filter?.field ?? '').trim()
	const labels = filter?.labels || {}
	const label = String(
		labels[lang] || labels[lang.split('-')[0]] || filter?.label || '',
	).trim()
	return FIELD.test(field) && label !== '' ? { field, label } : null
}

/**
 * The values a filter offers: each value the rows hold in its field once,
 * with its text in the collection's words, in text order.
 *
 * @param {{field: string}} filter The filter.
 * @param {Array<object>} rows The table's rows.
 * @param {{collection?: object|null, locale?: string}} reading The collection and the page language.
 * @return {Array<{value: string, text: string}>} The choices.
 */
export function filterChoices(filter, rows, reading = {}) {
	const { collection = null, locale = '' } = reading
	const byValue = new Map()
	for (const row of Array.isArray(rows) ? rows : []) {
		const value = valueOf(row, filter.field)
		if (value !== '' && !byValue.has(value)) {
			byValue.set(
				value,
				localText(row, filter.field, collection, locale) || value,
			)
		}
	}
	return [...byValue]
		.map(([value, text]) => ({ value, text }))
		.sort((a, b) => a.text.localeCompare(b.text, locale || undefined))
}

/**
 * The rows that hold the chosen value of every filter with a choice; an
 * empty choice keeps every row.
 *
 * @param {Array<object>} rows The rows.
 * @param {Array<{field: string}>|null} filters The table's filters.
 * @param {object} chosen The chosen value per field.
 * @return {Array<object>} The rows that match.
 */
export function rowsChosen(rows, filters, chosen) {
	const all = Array.isArray(rows) ? rows : []
	const picks = (Array.isArray(filters) ? filters : []).filter(
		(filter) => (chosen?.[filter.field] ?? '') !== '',
	)
	if (picks.length === 0) {
		return all
	}
	return all.filter((row) =>
		picks.every((filter) => valueOf(row, filter.field) === chosen[filter.field]),
	)
}

/**
 * @param {object} row The row.
 * @param {string} field The field.
 * @return {string} The row's value as text, '' without one.
 */
function valueOf(row, field) {
	const value = row?.[field]
	return typeof value === 'string'
		|| typeof value === 'number'
		|| typeof value === 'boolean'
		? String(value)
		: ''
}
