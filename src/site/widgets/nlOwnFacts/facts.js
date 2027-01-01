// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the own-record facts widget draws (client-environment-status task 2,
// REQ-CES-002): one of the visitor's own rows, as the facts a placement
// names. The rows come from the shell's subject-scoped read only, so a row
// of another organisation is never among them.

import { formatTag, textLanguage } from '../../../shared/readingLanguage.js'
import { MIJN_LANGUAGES } from '../../components/mijn/languages.js'
import { ownRecord } from '../ownData.js'

/**
 * How a fact may write its value: an amount in euros, a day in words
 * ("3 maart 2026"), a short day ("3 mrt 2026") or a month ("december 2026").
 */
const RENDERS = ['currency', 'date', 'shortDate', 'month']

/** How each day render writes its day. */
const DAY_FORMATS = {
	date: { day: 'numeric', month: 'long', year: 'numeric' },
	shortDate: { day: 'numeric', month: 'short', year: 'numeric' },
	month: { month: 'long', year: 'numeric' },
}

/** The tones a fact's chip may take, as DataBadge draws them. */
const CHIP_TONES = ['neutral', 'success', 'warning', 'error', 'info']

/**
 * The facts a placement names, kept to what can be drawn: each needs a
 * field; the label is the page language's (`labels.<lang>`), else `label`,
 * else the field; a link label is kept only when it is text; `render` is
 * kept only when it is one this widget writes (`currency`, `date`).
 * `itemLabel`, `itemCount`, `itemAmount` and `itemState` name fields of the
 * items of a list value; `itemState` is written in the words of `valueLabels`
 * ("Getekend" for a signer who signed, board conduction/PtContractSign). A
 * count and an amount read as in board commonground/PtInvoices "Je contract":
 * a contract's lines, "Licenties pakket Gemeente  420 × € 3,00 = € 1.260,00". `suffix` (per language in
 * `suffixes`) follows a non-empty value ("€ 1.340,00 zonder btw"), `prefix`
 * (per language in `prefixes`) goes before it ("getekend 3 mrt 2026").
 * `from` (`{app, collection}`) reads the fact from the newest of the
 * visitor's rows of a second collection instead of the widget's own row
 * (board commonground/PtStart "Laatste factuur": the newest invoice beside
 * the contract); `chip` names a field of that same row drawn as a chip after
 * the value, in the words of the collection's `valueLabels` and the tone
 * `chipTones` gives its value ("Betaald", success). `valueLabels` names the
 * words for a value the field holds, per language in
 * `valueLabelsByLanguage.<lang>` (board commonground/PtInvoices "Je
 * contract": `billingInterval` `monthly` reads "per maand, opzegbaar per
 * maand", `hostingLocation` `NL` reads "Nederland"); a value without words
 * stays as it is. `and` (`{field, from?, prefix?, prefixes?, suffix?,
 * suffixes?}`) writes a second value after the first, behind a comma, read
 * from the same row or from the newest row of its own `from` (board
 * commonground/PtStart "Pakket  Gemeente, 420 licenties": the contract's
 * package and the seats of its subscription); without a value it adds
 * nothing.
 *
 * @param {unknown} fields The placement's `fields` prop.
 * @param {string} [locale] The page language, for `labels`.
 * @return {Array<{field: string, label: string, link: string, render: string, prefix: string, suffix: string, itemLabel: string, itemCount: string, itemAmount: string, itemState: string, from: {app: string, collection: string}|null, chip: string, chipTones: object, valueLabels: object}>} The facts.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-environment-page-states-the-facts-of-the-environment-req-ces-002
 * @spec openspec/changes/archive/2026-12-26-facts-list-rows/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-draw-one-row-per-item-of-a-list
 * @spec openspec/changes/archive/2026-12-26-fact-from-second-source/specs/client-environment-status/spec.md#requirement-a-fact-may-be-read-from-the-newest-row-of-a-second-collection
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-say-a-value-in-words
 * @spec openspec/changes/fact-second-value/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-add-a-second-value
 */
export function authoredFacts(fields, locale = '') {
	if (!Array.isArray(fields)) {
		return []
	}
	const language = textLanguage(locale, MIJN_LANGUAGES)
	return fields
		.filter(
			(entry) =>
				entry
				&& typeof entry.field === 'string'
				&& entry.field.trim() !== '',
		)
		.map((entry) => ({
			...factWords(entry, language),
			...factValue(entry, language),
			and: secondValueOf(entry.and, language),
		}))
}

/**
 * The second value a fact names after its own: a field, its words around it
 * and the source it is read from; null without a field.
 *
 * @param {unknown} and The fact's `and`.
 * @param {string} language The page language.
 * @return {{field: string, prefix: string, suffix: string, from: {app: string, collection: string}|null}|null} The second value.
 * @spec openspec/changes/fact-second-value/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-add-a-second-value
 */
function secondValueOf(and, language) {
	const field = textIn(and?.field)
	if (field === '') {
		return null
	}
	return {
		field,
		prefix: inLanguage(and.prefixes, language) || textIn(and.prefix),
		suffix: inLanguage(and.suffixes, language) || textIn(and.suffix),
		from: sourceOf(and.from),
	}
}

/**
 * The words around a fact: its field, label, link, prefix and suffix.
 *
 * @param {object} entry The fact as written.
 * @param {string} language The page language.
 * @return {object} Those parts of the fact.
 */
function factWords(entry, language) {
	const field = entry.field.trim()
	return {
		field,
		label: inLanguage(entry.labels, language) || textIn(entry.label) || field,
		link: textIn(entry.link),
		prefix: inLanguage(entry.prefixes, language) || textIn(entry.prefix),
		suffix: inLanguage(entry.suffixes, language) || textIn(entry.suffix),
	}
}

/**
 * A per-language map's text for the page language, else ''.
 *
 * @param {unknown} map The map, such as a fact's `labels`.
 * @param {string} language The page language.
 * @return {string} The text.
 */
function inLanguage(map, language) {
	return map && typeof map === 'object' ? textIn(map[language]) : ''
}

/**
 * How a fact reads its value: render, second source, chip, words per value
 * and the fields of a list's items.
 *
 * @param {object} entry The fact as written.
 * @param {string} language The page language.
 * @return {object} Those parts of the fact.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-say-a-value-in-words
 */
function factValue(entry, language) {
	return {
		render: RENDERS.includes(entry.render) ? entry.render : '',
		from: sourceOf(entry.from),
		chip: textIn(entry.chip),
		chipTones: plainWords(entry.chipTones),
		valueLabels: factValueLabels(entry, language),
		itemLabel: textIn(entry.itemLabel),
		itemCount: textIn(entry.itemCount),
		itemAmount: textIn(entry.itemAmount),
		itemState: textIn(entry.itemState),
	}
}

/**
 * The words a fact names per value: its `valueLabels`, with the page
 * language's `valueLabelsByLanguage.<lang>` over them.
 *
 * @param {object} entry The fact as written.
 * @param {string} language The page language.
 * @return {object} The words per value.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-say-a-value-in-words
 */
function factValueLabels(entry, language) {
	return {
		...plainWords(entry.valueLabels),
		...plainWords(entry.valueLabelsByLanguage?.[language]),
	}
}

/**
 * A second source a fact names: an app and a collection, both text.
 *
 * @param {unknown} from The fact's `from`.
 * @return {{app: string, collection: string}|null} The source, or null.
 * @spec openspec/changes/archive/2026-12-26-fact-from-second-source/specs/client-environment-status/spec.md#requirement-a-fact-may-be-read-from-the-newest-row-of-a-second-collection
 */
export function sourceOf(from) {
	const app = textIn(from?.app)
	const collection = textIn(from?.collection)
	return app !== '' && collection !== '' ? { app, collection } : null
}

/**
 * The second sources the facts name, each once.
 *
 * @param {Array<{from: {app: string, collection: string}|null}>} facts The facts.
 * @return {Array<{app: string, collection: string}>} The sources.
 * @spec openspec/changes/archive/2026-12-26-fact-from-second-source/specs/client-environment-status/spec.md#requirement-a-fact-may-be-read-from-the-newest-row-of-a-second-collection
 */
export function factSources(facts) {
	const seen = new Map()
	for (const fact of facts || []) {
		for (const source of [fact?.from, fact?.and?.from]) {
			if (source) {
				seen.set(sourceKey(source), source)
			}
		}
	}
	return [...seen.values()]
}

/**
 * @param {{app: string, collection: string}} source A source.
 * @return {string} Its key in a map of rows by source.
 */
export function sourceKey(source) {
	return `${source.app}:${source.collection}`
}

/**
 * The newest of a source's rows for a fact: the row whose `field` is the
 * greatest (the latest day of an ISO date), rows without it last; null when
 * there are no rows.
 *
 * @param {Array<object>|null|undefined} rows The source's rows.
 * @param {string} field The fact's field.
 * @return {object|null} The row.
 * @spec openspec/changes/archive/2026-12-26-fact-from-second-source/specs/client-environment-status/spec.md#requirement-a-fact-may-be-read-from-the-newest-row-of-a-second-collection
 */
export function newestRow(rows, field) {
	if (!Array.isArray(rows)) {
		return null
	}
	let newest = null
	for (const row of rows) {
		if (!row || typeof row !== 'object') {
			continue
		}
		const value = factText(row[field])
		if (newest === null || (value !== '' && value > factText(newest[field]))) {
			newest = row
		}
	}
	return newest
}

/**
 * A map's string values under their keys, such as a tone per value.
 *
 * @param {unknown} map The map.
 * @return {object} The strings.
 */
function plainWords(map) {
	if (!map || typeof map !== 'object' || Array.isArray(map)) {
		return {}
	}
	return Object.fromEntries(
		Object.entries(map).filter(([, value]) => typeof value === 'string'),
	)
}

/**
 * A value in the words a fact names for it, else the value itself.
 *
 * @param {string} value The value as text.
 * @param {object} [words] The words per value (`valueLabels`).
 * @return {string} The words.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-say-a-value-in-words
 */
export function wordsOf(value, words = {}) {
	const said = value !== '' ? words?.[value] : undefined
	return typeof said === 'string' && said.trim() !== '' ? said.trim() : value
}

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
 * A value written the way a fact's `render` asks, in the page language:
 * "€ 1.340,00" or "3 maart 2026" on a Dutch page, "€1,340.00" or
 * "3 March 2026" on an English one. A value the render cannot read (not a
 * number, not a date) is written as plain text.
 *
 * @param {unknown} value The value.
 * @param {string} render `currency`, `date` or ''.
 * @param {string} [locale] The page language.
 * @return {string} The text.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-environment-page-states-the-facts-of-the-environment-req-ces-002
 */
export function renderedFact(value, render, locale = '') {
	const tag = formatTag(locale, MIJN_LANGUAGES)
	const text =
		render === 'currency'
			? currencyText(value, tag)
			: DAY_FORMATS[render]
				? dateText(value, tag, DAY_FORMATS[render])
				: ''
	return text !== '' ? text : factText(value)
}

/**
 * The row the facts are about: the one the route names, else the only or
 * first of the visitor's own rows. A route naming a row that is not the
 * visitor's finds nothing, as for a row that does not exist (REQ-CES-001).
 *
 * @param {Array<object>|null} rows The visitor's rows.
 * @param {string} routeParam The id the route carries, or ''.
 * @return {object|null} The row, or null.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-client-sees-only-the-environments-of-the-organisation-they-act-for-req-ces-001
 */
export function factsRecord(rows, routeParam) {
	if (String(routeParam || '') !== '') {
		return ownRecord(rows, routeParam)
	}
	return Array.isArray(rows) && rows.length > 0 ? rows[0] : null
}

/**
 * Whether a value is an address a link may open: http or https only.
 *
 * @param {unknown} value The value.
 * @return {string} The address, or ''.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-environment-page-states-the-facts-of-the-environment-req-ces-002
 */
export function linkHref(value) {
	if (typeof value !== 'string') {
		return ''
	}
	const text = value.trim()
	if (/^https?:\/\/[^\s]+$/i.test(text)) {
		return text
	}
	// A bare host such as `zuiddrecht.conduction.cloud` opens over https.
	if (/^[a-z0-9-]+(\.[a-z0-9-]+)+(\/\S*)?$/i.test(text)) {
		return `https://${text}`
	}
	return ''
}

/**
 * @param {unknown} value The value.
 * @param {string} tag The language tag.
 * @return {string} The value as euros, '' when it is not a number.
 */
function currencyText(value, tag) {
	const amount = numberOfValue(value)
	if (!Number.isFinite(amount)) {
		return ''
	}
	return new Intl.NumberFormat(tag, {
		style: 'currency',
		currency: 'EUR',
	}).format(amount)
}

/**
 * @param {unknown} value The value.
 * @param {string} tag The language tag.
 * @param {object} format The day's parts.
 * @return {string} The value as a day, '' when it is not a date.
 */
function dateText(value, tag, format) {
	const day = dayOfValue(value)
	if (day === null) {
		return ''
	}
	// "3 mrt. 2026": the board writes the short month without its dot.
	return day
		.toLocaleDateString(tag, { ...format, timeZone: 'UTC' })
		.replace(/\.(?= \d)/, '')
}

/**
 * @param {unknown} value The value.
 * @return {number} The number it holds, NaN when it holds none.
 */
function numberOfValue(value) {
	if (typeof value === 'number') {
		return value
	}
	return typeof value === 'string' && value.trim() !== ''
		? Number(value)
		: Number.NaN
}

/**
 * @param {unknown} value The value.
 * @return {Date|null} The day it names, null when it names none.
 */
function dayOfValue(value) {
	if (typeof value !== 'string' || value.trim() === '') {
		return null
	}
	const day = new Date(value)
	return Number.isNaN(day.getTime()) ? null : day
}

/**
 * Draw a value as text: lists joined, objects by their name or title,
 * nothing for an empty value.
 *
 * @param {unknown} value The value.
 * @return {string} The text.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-environment-page-states-the-facts-of-the-environment-req-ces-002
 */
export function factText(value) {
	if (value === null || value === undefined) {
		return ''
	}
	if (Array.isArray(value)) {
		return value
			.map(factText)
			.filter((text) => text !== '')
			.join(', ')
	}
	if (typeof value === 'object') {
		return factText(nameOfObject(value))
	}
	return String(value).trim()
}

/**
 * @param {object} value An object value.
 * @return {unknown} Its name, title or label, '' when it has none.
 */
function nameOfObject(value) {
	return value.name ?? value.title ?? value.label ?? addressOf(value)
}

/**
 * A postal address object (`street`, `houseNumber`, `postcode`, `city`) as
 * the line it is written on: "Lindelaan 14, 3312 AB Zuiddrecht".
 *
 * @param {object} value An object value.
 * @return {string} The address line, '' when the object holds none.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
function addressOf(value) {
	const part = (key) =>
		typeof value[key] === 'string' || typeof value[key] === 'number'
			? String(value[key]).trim()
			: ''
	const street = [part('street'), part('houseNumber')].filter(Boolean).join(' ')
	const town = [part('postcode'), part('city')].filter(Boolean).join(' ')
	return [street, town].filter(Boolean).join(', ')
}

/**
 * The facts of a row as `DescriptionList` items. A fact whose value is
 * empty is left out, so the list never shows a label without a value; a
 * fact with a link label carries the address it opens.
 *
 * A fact with a `from` reads the newest of that source's rows
 * (`sources.rows`), and its chip takes the words of that collection's
 * `valueLabels` (`sources.collections`); while the source is unknown it
 * draws nothing.
 *
 * @param {object|null} row The row.
 * @param {Array<{field: string, label: string, link: string, render?: string}>} facts The facts.
 * @param {string} [locale] The page language, for a fact with a `render`.
 * @param {{rows?: object, collections?: object}} [sources] The second sources' rows and collections, by `sourceKey`.
 * @return {Array<{key: string, label: string, value: string, href: string, linkLabel: string, slot: boolean, chip?: {text: string, tone: string}}>} The items.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-environment-page-states-the-facts-of-the-environment-req-ces-002
 * @spec openspec/changes/archive/2026-12-26-fact-from-second-source/specs/client-environment-status/spec.md#requirement-a-fact-may-be-read-from-the-newest-row-of-a-second-collection
 */
export function factItems(row, facts, locale = '', sources = {}) {
	if (!row || typeof row !== 'object') {
		return []
	}
	const context = { row, locale, sources }
	return facts
		.flatMap((fact) => itemsOfFact(fact, context))
		.filter((item) => item !== null)
}

/**
 * The items one fact draws: from the newest row of its `from`, one per item
 * of a list, or one from the row itself, each with its second value.
 *
 * @param {object} fact The fact.
 * @param {{row: object, locale: string, sources: {rows?: object, collections?: object}}} context The row, the page language and the second sources.
 * @return {Array<object|null>} The items.
 */
function itemsOfFact(fact, context) {
	const { row, locale, sources } = context
	if (fact.from) {
		const key = sourceKey(fact.from)
		const own = newestRow(sources.rows?.[key], fact.field)
		const item = own
			? factItem(own, fact, locale, sources.collections?.[key])
			: null
		return own ? [withSecondValue(item, { row: own, fact, sources })] : []
	}
	if (fact.itemLabel) {
		return listItems(row[fact.field], fact, locale)
	}
	return [withSecondValue(factItem(row, fact, locale), { row, fact, sources })]
}

/**
 * An item with the fact's second value after its own, behind a comma: read
 * from the newest row of the second value's `from`, else from the item's own
 * row; the item as it was when that value is empty or the item is null.
 *
 * @param {object|null} item The item.
 * @param {{row: object, fact: {and?: {field: string, prefix: string, suffix: string, from: object|null}|null}, sources?: {rows?: object}}} context The row the item was read from, the fact and the second sources' rows, by `sourceKey`.
 * @return {object|null} The item.
 * @spec openspec/changes/fact-second-value/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-add-a-second-value
 */
export function withSecondValue(item, context) {
	const { row, fact, sources = {} } = context
	const and = fact.and
	if (!item || !and) {
		return item
	}
	const own = and.from
		? newestRow(sources.rows?.[sourceKey(and.from)], and.field)
		: row
	const words = [and.prefix, factText(own?.[and.field]), and.suffix]
	if (words[1] === '') {
		return item
	}
	return { ...item, value: `${item.value}, ${words.filter(Boolean).join(' ')}` }
}

/**
 * The chip after a fact's value: the word of the row's `chip` field in the
 * fact's own `valueLabels` (in the page language) over the collection's
 * `fieldConfigs.<chip>.valueLabels`, else the value itself, in
 * the tone `chipTones` gives that value (neutral otherwise); null when the
 * fact names no chip or the row holds no value for it.
 *
 * @param {object} row The row.
 * @param {{chip?: string, chipTones?: object}} fact The fact.
 * @param {object|null} [collection] The collection the row belongs to.
 * @return {{text: string, tone: string}|null} The chip.
 * @spec openspec/changes/archive/2026-12-26-fact-from-second-source/specs/client-environment-status/spec.md#requirement-a-fact-may-be-read-from-the-newest-row-of-a-second-collection
 */
export function factChip(row, fact, collection = null) {
	const value = fact.chip ? factText(row?.[fact.chip]) : ''
	if (value === '') {
		return null
	}
	const tone = fact.chipTones?.[value]
	const words = {
		...collection?.fieldConfigs?.[fact.chip]?.valueLabels,
		...fact.valueLabels,
	}
	return {
		text: chipWord(value, words),
		tone: CHIP_TONES.includes(tone) ? tone : 'neutral',
	}
}

/**
 * The words a chip value reads as: the fact's own over the collection's, else the value.
 *
 * @param {string} value The row's value.
 * @param {object} words The words per value.
 * @return {string} The words.
 */
function chipWord(value, words) {
	return typeof words[value] === 'string' && words[value].trim() !== ''
		? words[value].trim()
		: value
}

/**
 * One description list item per item of a list value: the item's
 * `itemLabel` field as the label, its `itemAmount` as euros and its
 * `itemCount` before it and the line's total after it when that is not 1
 * ("420 × € 3,00 = € 1.260,00"). An item
 * without a label or a value is left out, as a fact with an empty value; a value that is not a list draws nothing.
 *
 * @param {unknown} value The list value.
 * @param {{field: string, itemLabel: string, itemCount?: string, itemAmount?: string, itemState?: string, valueLabels?: object}} fact The fact.
 * @param {string} locale The page language.
 * @return {Array<object|null>} The items.
 * @spec openspec/changes/archive/2026-12-26-facts-list-rows/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-draw-one-row-per-item-of-a-list
 */
export function listItems(value, fact, locale = '') {
	if (!Array.isArray(value)) {
		return []
	}
	return value.map((entry, index) => listItem(entry, { fact, locale, index }))
}

/**
 * One list item as a description list row, or null when it has no label or no value.
 *
 * @param {unknown} entry The list item.
 * @param {{fact: object, locale: string, index: number}} context The fact, the page language and the item's place.
 * @return {object|null} The row.
 */
function listItem(entry, { fact, locale, index }) {
	if (!entry || typeof entry !== 'object') {
		return null
	}
	const label = factText(entry[fact.itemLabel])
	const text = itemText(entry, { fact, locale })
	if (label === '' || text === '') {
		return null
	}
	return itemRow({ fact, index, label, text })
}

/**
 * The value and the state of a list item, in one line.
 *
 * @param {object} entry The list item.
 * @param {{fact: object, locale: string}} context The fact and the page language.
 * @return {string} The text, or ''.
 */
function itemText(entry, { fact, locale }) {
	return [itemValue(entry, fact, locale), itemState(entry, fact)]
		.filter(Boolean)
		.join(' · ')
}

/**
 * The row of a list item.
 *
 * @param {{fact: object, index: number, label: string, text: string}} item The item's parts.
 * @return {object} The row.
 */
function itemRow({ fact, index, label, text }) {
	return {
		key: `${fact.field}-${index}`,
		label,
		value: text,
		href: '',
		linkLabel: '',
		slot: false,
	}
}

/**
 * The words of an item's state: its `itemState` field's value in the fact's
 * `valueLabels`, else the value as it is.
 *
 * @param {object} entry The list item.
 * @param {{itemState?: string, valueLabels?: object}} fact The fact.
 * @return {string} The state's words, or ''.
 * @spec openspec/changes/contract-page-board/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-name-the-state-of-each-item-of-a-list
 */
function itemState(entry, fact) {
	return fact.itemState
		? wordsOf(factText(entry[fact.itemState]), fact.valueLabels)
		: ''
}

/**
 * An item's value as board commonground/PtInvoices writes a contract line:
 * the count, "×", the amount and "=" the line's total when the count is not
 * 1 ("420 × € 3,00 = € 1.260,00"), the amount alone for a count of 1, the
 * count alone without an amount.
 *
 * @param {object} entry The list item.
 * @param {{itemCount?: string, itemAmount?: string}} fact The fact.
 * @param {string} locale The page language.
 * @return {string} "420 × € 3,00 = € 1.260,00", "€ 80,00", "420" or ''.
 * @spec openspec/changes/archive/2026-12-31-fact-item-line-total/specs/portal-contribution-contract/spec.md#requirement-a-list-item-with-a-count-and-an-amount-states-its-total
 */
function itemValue(entry, fact, locale) {
	const price = fact.itemAmount
		? numberOfValue(entry[fact.itemAmount])
		: Number.NaN
	const amount = fact.itemAmount
		? renderedFact(entry[fact.itemAmount], 'currency', locale)
		: ''
	const count = fact.itemCount ? numberOfValue(entry[fact.itemCount]) : Number.NaN
	if (!Number.isFinite(count) || (count === 1 && amount !== '')) {
		return amount
	}
	const countText = new Intl.NumberFormat(
		formatTag(locale, MIJN_LANGUAGES),
	).format(count)
	if (amount === '') {
		return countText
	}
	if (!Number.isFinite(price)) {
		return `${countText} × ${amount}`
	}
	// Whole cents, so 420 × 3,10 reads € 1.302,00 and not a float's tail.
	const total = renderedFact(
		Math.round(count * price * 100) / 100,
		'currency',
		locale,
	)
	return `${countText} × ${amount} = ${total}`
}

/**
 * @param {object} row The row.
 * @param {{field: string, label: string, link: string, render?: string}} fact The fact.
 * @param {string} locale The page language.
 * @param {object|null} [collection] The collection of a fact's `from` row, for its chip.
 * @return {object|null} The item, null when the fact's value is empty.
 */
function factItem(row, fact, locale, collection = null) {
	const value = fact.render
		? renderedFact(row[fact.field], fact.render, locale)
		: wordsOf(factText(row[fact.field]), fact.valueLabels)
	if (value === '') {
		return null
	}
	const href = fact.link !== '' ? linkHref(row[fact.field]) : ''
	const chip = factChip(row, fact, collection)
	const words = [fact.prefix, value, fact.suffix].filter(Boolean).join(' ')
	return {
		key: fact.from ? `${sourceKey(fact.from)}:${fact.field}` : fact.field,
		label: fact.label,
		value: words,
		href,
		linkLabel: href !== '' ? fact.link : '',
		slot: href !== '' || chip !== null,
		...(chip ? { chip } : {}),
	}
}
