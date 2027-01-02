/*!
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-choice-filters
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
 * @return {{field: string, label: string, mine?: boolean, pressed?: boolean}|null} The filter, or null; `mine` for a chip that keeps the rows holding the signed-in person's name, `pressed` for one that starts pressed.
 */
function filterIn(filter, lang) {
	const field = String(filter?.field ?? '').trim()
	const label = labelOf(filter, lang)
	if (!FIELD.test(field) || label === '') {
		return null
	}
	return { field, label, ...mineParts(filter) }
}

/**
 * @param {unknown} filter One filter as declared.
 * @return {{mine?: boolean, pressed?: boolean}} Its chip flags: nothing for a plain filter, `pressed` only on a `mine` chip.
 */
function mineParts(filter) {
	if (filter?.mine !== true) {
		return {}
	}
	return filter?.pressed === true ? { mine: true, pressed: true } : { mine: true }
}

/**
 * @param {unknown} filter One filter as declared.
 * @param {string} lang The page language.
 * @return {string} Its label in the page language (or its base language), else its `label`, trimmed.
 */
function labelOf(filter, lang) {
	const labels = filter?.labels || {}
	const own = labels[lang] || labels[lang.split('-')[0]]
	return String(own || filter?.label || '').trim()
}

/**
 * The values a filter offers: each value the rows hold in its field once,
 * with its text in the collection's words, in text order.
 *
 * @param {{field: string}} filter The filter.
 * @param {{rows?: Array<object>, collection?: object|null, locale?: string}} reading The table's rows, the collection and the page language.
 * @return {Array<{value: string, text: string}>} The choices.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-choice-filters
 */
export function filterChoices(filter, reading = {}) {
	const { locale = '' } = reading
	return [...textsByValue(filter.field, reading)]
		.map(([value, text]) => ({ value, text }))
		.sort((a, b) => a.text.localeCompare(b.text, locale || undefined))
}

/**
 * @param {string} field The filter's field.
 * @param {{rows?: Array<object>, collection?: object|null, locale?: string}} reading The rows, the collection and the page language.
 * @return {Map<string, string>} Each value the rows hold once, with its text.
 */
function textsByValue(field, reading) {
	const byValue = new Map()
	for (const row of rowsOf(reading)) {
		const value = valueOf(row, field)
		if (!byValue.has(value)) {
			byValue.set(value, textOf(row, { ...reading, field }) || value)
		}
	}
	byValue.delete('')
	return byValue
}

/**
 * @param {{rows?: Array<object>}} reading The reading.
 * @return {Array<object>} Its rows, or none.
 */
function rowsOf(reading) {
	return Array.isArray(reading.rows) ? reading.rows : []
}

/**
 * @param {object} row The row.
 * @param {{field: string, collection?: object|null, locale?: string}} reading The field, the collection and the page language.
 * @return {string} The row's value in the collection's words.
 */
function textOf(row, reading) {
	return localText(
		row,
		reading.field,
		reading.collection || null,
		reading.locale || '',
	)
}

/**
 * The rows that hold the chosen value of every filter with a choice; an
 * empty choice keeps every row.
 *
 * @param {Array<object>} rows The rows.
 * @param {{filters?: Array<{field: string}>|null, chosen?: object}} choice The table's filters and the chosen value per field.
 * @return {Array<object>} The rows that match.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-choice-filters
 */
export function rowsChosen(rows, choice = {}) {
	const { filters, chosen = {} } = choice
	const all = Array.isArray(rows) ? rows : []
	const picks = (Array.isArray(filters) ? filters : []).filter(
		(filter) => (chosen?.[filter.field] ?? '') !== '',
	)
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
	return ['string', 'number', 'boolean'].includes(typeof value)
		? String(value)
		: ''
}

/**
 * The chosen values with the `pressed` `mine` chips filled in: a chip that
 * starts pressed keeps the signed-in person's rows until its field has been
 * chosen ('' once released), so releasing it sticks.
 *
 * @param {{filters?: Array<object>, chosen?: object, session?: object|null}} input The table's filters, what the visitor chose by field, and the session.
 * @return {object} The chosen values to filter by.
 * @spec openspec/changes/portal-tickets-list-set-tokens/specs/portal-contribution-contract/spec.md#requirement-a-mine-chip-may-start-pressed
 */
export function chosenWithPressed({ filters, chosen, session }) {
	const out = { ...(chosen || {}) }
	for (const filter of Array.isArray(filters) ? filters : []) {
		if (startsPressed(filter, out)) {
			out[filter.field] = mineChoice(false, session)
		}
	}
	return out
}

/**
 * @param {object} filter One filter.
 * @param {object} chosen The values chosen so far, by field.
 * @return {boolean} Whether it is a pressed `mine` chip nobody has chosen yet.
 */
function startsPressed(filter, chosen) {
	return (
		filter?.mine === true
		&& filter?.pressed === true
		&& !(filter.field in chosen)
	)
}

/**
 * What a `mine` chip chooses when pressed: the signed-in person's name, so
 * the table keeps the rows that name them in the chip's field ("Gemeld door
 * mij", board conduction/PtTickets); '' to release it, or without a name.
 *
 * @param {boolean} pressed Whether the chip is pressed now.
 * @param {object|null} session The session.
 * @return {string} The value to choose.
 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-a-choice-filter-may-be-a-chip-for-the-signed-in-persons-own-rows
 */
export function mineChoice(pressed, session) {
	if (pressed) {
		return ''
	}
	return String(session?.displayName || session?.name || '').trim()
}
