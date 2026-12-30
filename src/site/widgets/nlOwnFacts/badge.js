/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

/**
 * The words of a badge part in the page language: the entry of the words
 * per language for the language, else the words as written.
 *
 * @param {{plain: string, map: object, language: string}} part The part.
 * @return {string} The words.
 */
function wordsIn({ plain, map, language }) {
	return textOf(map && map[language]) || textOf(plain)
}

/**
 * @param {unknown} value Any value.
 * @return {string} The value when it is a string, else ''.
 */
function textOf(value) {
	return typeof value === 'string' ? value : ''
}

/**
 * @param {unknown} raw The value of the badge's field.
 * @return {string} The value as text, '' when it is neither a number nor a string.
 */
function valueText(raw) {
	return typeof raw === 'number' || typeof raw === 'string' ? String(raw).trim() : ''
}

/**
 * The values `{<field>}` may name: the badge value and each fact as the list shows it.
 *
 * @param {string} value The badge value.
 * @param {Array<{key: string, value: string}>} items The facts as the list shows them.
 * @return {object} The text of each name.
 */
function shownValues(value, items = []) {
	const shown = { value }
	for (const item of items) {
		const field = factName(item)
		if (isNewFact(shown, field, item)) {
			shown[field] = item.value
		}
	}
	return shown
}

/**
 * @param {object} shown The names already taken.
 * @param {string} field The field a fact is about.
 * @param {{value?: unknown}} item The fact.
 * @return {boolean} Whether the fact adds a name not yet taken, with text to show.
 */
function isNewFact(shown, field, item) {
	return field !== '' && !(field in shown) && typeof item.value === 'string'
}

/**
 * @param {{key?: string}} item A fact as the list shows it.
 * @return {string} The field the fact is about, the part of its key after the last colon.
 */
function factName(item) {
	return String(item.key || '').split(':').pop()
}

/**
 * @param {string} words The words with `{name}` places.
 * @param {object} shown The text of each name.
 * @return {string} The words with the known names written in.
 */
function fill(words, shown) {
	return words.replace(/\{([A-Za-z][A-Za-z0-9_]*)\}/gu, (whole, name) =>
		name in shown ? shown[name] : whole,
	)
}

/**
 * The badge a facts placement draws above its list (board conduction/PtInvoices
 * "30 dagen betaaltermijn"): a hex holding the value of `badge.field` of the
 * record, with a title and a line beside it. `{value}` in either is that value;
 * `{<field>}` is the value of the fact of that field as the list shows it.
 * Without a value there is no badge.
 *
 * @param {{badge: object|null, record: object|null, items: Array<{key: string, value: string}>, language: string}} input The badge as written (`{field, title, titles?, text?, texts?}`), the record the facts are about, the facts as the list shows them and the page language.
 * @return {{value: string, title: string, text: string}|null} The badge, or null.
 * @spec openspec/changes/invoices-board-columns/specs/client-documents-overview/spec.md#requirement-facts-may-open-with-a-badge-req-cdo-020
 */
export function factBadge({ badge, record, items, language }) {
	if (!badge || typeof badge.field !== 'string' || !record) {
		return null
	}
	const value = valueText(record[badge.field])
	if (value === '') {
		return null
	}
	const shown = shownValues(value, items)
	const written = (plain, map) => fill(wordsIn({ plain, map, language }), shown)
	return {
		value,
		title: written(badge.title, badge.titles),
		text: written(badge.text, badge.texts),
	}
}
