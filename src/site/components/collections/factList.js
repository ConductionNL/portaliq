// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A detail field that holds a list of facts reads as one fact each, under the
// fact's own label, not as one run of joined values. The app asks for it in
// the field's config: `fieldConfigs.<field> = {format: 'facts'}`, and fills
// the field with `[{label, labels?, value, render?}]`: dossiq's case carries
// the properties its case type shows the resident this way (board
// rijkshuisstijl/PtCase 'Uw verzoek': Onderwerp, Periode van, Periode tot).
//
// Imports plain modules only, so tests/detail-fact-list.spec.mjs runs it as node.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-hold-a-list-of-facts-each-read-as-a-fact-of-its-own

import { fieldConfigOf, formatCell } from './cells.js'

/** The render kinds a fact may ask for; anything else reads as text. */
const RENDERS = new Set(['text', 'number', 'currency', 'date'])

/** The most facts one field draws. */
const MAX_FACTS = 20

/**
 * Whether the collection's config asks the field to read as a list of facts.
 *
 * @param {object} collection The collection.
 * @param {string} field The field.
 * @return {boolean}
 */
export function isFactListFieldOf(collection, field) {
	return fieldConfigOf(collection, field)?.format === 'facts'
}

/**
 * Whether a value is a string with more than whitespace in it.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for a filled string.
 */
function isFilledText(value) {
	return typeof value === 'string' && value.trim() !== ''
}

/**
 * The fact's label in the page language: `labels[<language>]`, else `label`.
 *
 * @param {object} fact The fact.
 * @param {string} locale The page language ('nl', 'en-GB').
 * @return {string}
 */
function labelOf(fact, locale) {
	const language = String(locale || '')
		.toLowerCase()
		.split(/[-_]/)[0]
	const own = fact.labels?.[language]
	const label = isFilledText(own) ? own : fact.label
	return typeof label === 'string' ? label.trim() : ''
}

/**
 * A date in words in the page language ("1 januari 2025", "1 January 2025"),
 * as the boards write it in a sentence-like fact; the value as it is when it
 * is no date.
 *
 * @param {string|number} value The date (YYYY-MM-DD or an ISO moment).
 * @param {string} locale The page language.
 * @return {string}
 */
function longDate(value, locale) {
	const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(value))
	if (!match) {
		return String(value)
	}
	const date = new Date(
		Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3])),
	)
	try {
		return new Intl.DateTimeFormat(locale || 'nl', {
			day: 'numeric',
			month: 'long',
			year: 'numeric',
			timeZone: 'UTC',
		}).format(date)
	} catch {
		return String(value)
	}
}

/**
 * The facts of one field, each with its label and its formatted text. A fact
 * without a label or without a value is left out; a value that is no plain
 * value (an object, a list) is left out too, so nothing raw reaches the page.
 *
 * @param {string} field The field the facts are in.
 * @param {unknown} value The field's value.
 * @param {{locale: string, t: Function}} context The page language and translator.
 * @return {Array<{field: string, label: string, text: string, render: string}>}
 */
export function factEntries(field, value, { locale, t }) {
	if (!Array.isArray(value)) {
		return []
	}
	const entries = []
	for (const fact of value.slice(0, MAX_FACTS)) {
		const shown = factShown(fact, { locale, t })
		if (shown) {
			entries.push({
				field: `${field}.${entries.length}`,
				of: field,
				name: String(fact.label || '').trim(),
				...shown,
			})
		}
	}
	return entries
}

/**
 * What a fact shows: its label, text and render; null when it shows nothing.
 *
 * @param {unknown} fact The fact.
 * @param {{locale: string, t: Function}} context The page language and translator.
 * @return {{label: string, text: string, render: string}|null} What it shows.
 */
function factShown(fact, { locale, t }) {
	if (!isPlainObject(fact)) {
		return null
	}
	const label = labelOf(fact, locale)
	const raw = fact.value
	if (!isPlainValue(raw) || label === '') {
		return null
	}
	const render = renderOf(fact)
	const text = factText(raw, render, { locale, t })
	return text === '' ? null : { label, text, render }
}

/**
 * How a fact is rendered.
 *
 * @param {{render?: string}} fact The fact.
 * @return {string} A known render, else 'text'.
 */
function renderOf(fact) {
	return RENDERS.has(fact.render) ? fact.render : 'text'
}

/**
 * Whether a value is a plain (non-array) object.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for a plain object.
 */
function isPlainObject(value) {
	return Boolean(value) && typeof value === 'object' && !Array.isArray(value)
}

/**
 * Whether a value is a string, number or boolean.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for a plain value.
 */
function isPlainValue(value) {
	return ['string', 'number', 'boolean'].includes(typeof value)
}

/**
 * A fact's value as text in its render.
 *
 * @param {string|number|boolean} raw The value.
 * @param {string} render How to write it.
 * @param {{locale: string, t: Function}} context The page language and translator.
 * @return {string} The text.
 */
function factText(raw, render, { locale, t }) {
	return render === 'date'
		? longDate(raw, locale)
		: formatCell(raw, render, { locale, t })
}

/**
 * The entries with each join's facts read as one, in the place of the first
 * of them: its label, and its template with `{1}`, `{2}` ... the facts' texts
 * in the join's order. A join one of whose facts is missing joins nothing,
 * so its facts read as they are.
 *
 * @param {Array<object>} entries The card's entries, facts carrying `of` and `name`.
 * @param {Array<object>} joins The block's joinFacts (`joinFactsIn`).
 * @return {Array<object>} The entries.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-order-a-detail-blocks-facts-and-read-some-as-one
 */
export function joinedFacts(entries, joins) {
	let out = entries
	for (const join of Array.isArray(joins) ? joins : []) {
		const parts = join.facts.map((name) =>
			out.find((entry) => entry.of === join.field && entry.name === name),
		)
		if (parts.some((part) => !part)) {
			continue
		}
		const text = join.template.replace(
			/\{(\d)\}/g,
			(place, n) => parts[Number(n) - 1]?.text ?? place,
		)
		const joined = {
			field: parts[0].field,
			of: join.field,
			name: join.name,
			label: join.label,
			text,
			render: 'text',
		}
		out = out.flatMap((entry) => {
			if (entry === parts[0]) {
				return [joined]
			}
			return parts.includes(entry) ? [] : [entry]
		})
	}
	return out
}

/**
 * The entries in the block's order: an entry named in it (a fact as
 * `<field>:<label>`, else by its field) comes in that place; the others
 * follow, in their own order.
 *
 * @param {Array<object>} entries The card's entries.
 * @param {Array<string>} order The block's fieldOrder.
 * @return {Array<object>} The entries.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-order-a-detail-blocks-facts-and-read-some-as-one
 */
export function orderedFields(entries, order) {
	if (!Array.isArray(order) || order.length === 0) {
		return entries
	}
	const rank = (entry) => {
		const own = entry.of ? order.indexOf(`${entry.of}:${entry.name}`) : -1
		const field = order.indexOf(entry.of || entry.field)
		if (own >= 0) {
			return own
		}
		return field >= 0 ? field : order.length
	}
	return entries
		.map((entry, i) => ({ entry, i, rank: rank(entry) }))
		.sort((a, b) => a.rank - b.rank || a.i - b.i)
		.map(({ entry }) => entry)
}
