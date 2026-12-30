/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

/**
 * The words of a badge part in the page language: the entry of `map` for
 * the language, else `plain`.
 *
 * @param {string} plain The words as written.
 * @param {object} map The words per language.
 * @param {string} language The page language.
 * @return {string} The words.
 */
function wordsIn(plain, map, language) {
	const own = map && typeof map === 'object' ? map[language] : ''
	if (typeof own === 'string' && own !== '') {
		return own
	}
	return typeof plain === 'string' ? plain : ''
}

/**
 * The badge a facts placement draws above its list (board conduction/PtInvoices
 * "30 dagen betaaltermijn"): a hex holding the value of `badge.field` of the
 * record, with a title and a line beside it. `{value}` in either is that value;
 * `{<field>}` is the value of the fact of that field as the list shows it.
 * Without a value there is no badge.
 *
 * @param {object|null} badge The badge as written: `{field, title, titles?, text?, texts?}`.
 * @param {object|null} record The record the facts are about.
 * @param {Array<{key: string, value: string}>} items The facts as the list shows them.
 * @param {string} language The page language.
 * @return {{value: string, title: string, text: string}|null} The badge, or null.
 * @spec openspec/changes/invoices-board-columns/specs/client-documents-overview/spec.md#requirement-facts-may-open-with-a-badge-req-cdo-020
 */
export function factBadge(badge, record, items, language) {
	if (!badge || typeof badge.field !== 'string' || !record) {
		return null
	}
	const raw = record[badge.field]
	const value =
		typeof raw === 'number' || typeof raw === 'string' ? String(raw).trim() : ''
	if (value === '') {
		return null
	}
	const shown = { value }
	for (const item of items || []) {
		const field = String(item.key || '')
			.split(':')
			.pop()
		if (field !== '' && !(field in shown) && typeof item.value === 'string') {
			shown[field] = item.value
		}
	}
	const fill = (words) =>
		words.replace(/\{([A-Za-z][A-Za-z0-9_]*)\}/gu, (whole, name) =>
			name in shown ? shown[name] : whole,
		)
	return {
		value,
		title: fill(wordsIn(badge.title, badge.titles, language)),
		text: fill(wordsIn(badge.text, badge.texts, language)),
	}
}
