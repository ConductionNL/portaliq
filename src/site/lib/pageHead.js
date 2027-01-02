// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The portal's own words around the title of a page in the own area
// (`pageHeads`): an eyebrow above the h1 and a lede under it, as the client
// portal boards draw every page (conduction/PtDocuments "Je contract, de SLA,
// de verwerkersovereenkomst en elke factuur. Altijd de laatste versie.").
// A head may also carry buttons beside the title (`actions`, board
// commonground/PtTickets "Storing melden" and "Ticket aanmaken"), each opening
// a call to action of the page by its name.
// The app's page stays generic. Plain functions without Vue, so node tests them.

import { fillTemplate } from '../components/mijn/template.js'
import icons from './menuIcons.js'

/** The looks a head button may take; anything else is the secondary look. */
export const HEAD_ACTION_TONES = ['primary', 'secondary', 'danger']

/** A head button's icon: a Material Design Icons name, as a note's icon. */
const HEAD_ACTION_ICON = /^[A-Z][A-Za-z0-9]{0,63}$/

/** The name of a head-row count a tab shows beside its words. */
const HEAD_TAB_COUNT = /^[A-Za-z_][A-Za-z0-9_]{0,63}$/

/**
 * Gives the head's words its rows when a tab shows a count of them.
 *
 * @param {{tabs?: Array<{count?: string}>}} words The head's words (with its tabs), filled in place.
 * @param {{rows?: unknown}} head The head as stored.
 * @return {void}
 * @spec openspec/changes/page-head-tab-count/specs/portal-contribution-contract/spec.md#requirement-a-page-head-tab-may-show-a-count-of-the-visitors-own-rows
 */
function withTabCountRows(words, head) {
	if (words.rows || !(words.tabs || []).some((tab) => tab.count)) {
		return
	}
	const rows = headRows(head.rows)
	if (rows.length > 0) {
		words.rows = rows
	}
}

/**
 * A head tab's words in the page language.
 *
 * @param {{label?: unknown, labels?: unknown}} one The tab as stored.
 * @param {string} lang The page language.
 * @return {string} The label, trimmed.
 * @spec openspec/changes/page-head-tabs/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-draw-tabs-to-its-sibling-pages
 */
function tabLabel(one, lang) {
	const labels = isObject(one.labels) ? one.labels : {}
	return String(
		labels[lang] || labels[lang.split('-')[0]] || one.label || '',
	).trim()
}

/**
 * The tab with its count name when it is a well-formed one.
 *
 * @param {object} tab The tab.
 * @param {unknown} count The count name as stored.
 * @return {object} The tab, with `count` when well formed.
 * @spec openspec/changes/page-head-tab-count/specs/portal-contribution-contract/spec.md#requirement-a-page-head-tab-may-show-a-count-of-the-visitors-own-rows
 */
function withTabCount(tab, count) {
	const name = String(count ?? '').trim()
	return HEAD_TAB_COUNT.test(name) ? { ...tab, count: name } : tab
}

/**
 * The portal's head for a page: keyed by the entry's special section
 * (`inbox`, `details`) or its `app:page` key, in the page language
 * (`translations[locale]`, or its language, wins per word).
 *
 * @param {object|null} heads The portal's `pageHeads`.
 * @param {{key?: string, special?: string}|null} entry The page's navigation entry.
 * @param {string} locale The page language.
 * @return {{eyebrow: string, lede: string, actions?: Array<{action: string, label: string, tone: string, icon?: string}>}|null}
 *   The words (and buttons, only when there are any), or null when the portal gives none.
 * @spec openspec/changes/page-head-tab-count/specs/portal-contribution-contract/spec.md#requirement-a-page-head-tab-may-show-a-count-of-the-visitors-own-rows
 */
export function pageHeadFor(heads, entry, locale) {
	const head = headOf(heads, entry)
	if (!head) {
		return null
	}
	const own = ownWords(head, locale)
	const pick = (key) => String(own[key] || head[key] || '').trim()
	const words = { eyebrow: pick('eyebrow'), lede: pick('lede') }
	const actions = headActions(head.actions, locale)
	if (actions.length > 0) {
		words.actions = actions
	}
	const tabs = headTabs(head.tabs, locale, entry)
	if (tabs.length > 0) {
		words.tabs = tabs
	}
	const raw = (key) => own[key] ?? head[key] ?? ''
	const filled = filledWords(raw, head.rows)
	Object.assign(words, filled)
	// A tab that shows a count needs the head's rows read, also when the head
	// fills no words from them (page-head-tab-count).
	withTabCountRows(words, head)
	return words.eyebrow
		|| words.lede
		|| actions.length > 0
		|| tabs.length > 0
		|| filled.rows
		? words
		: null
}

/**
 * The head's templates filled from the visitor's own rows (`filledTitle`,
 * `filledLede`) and the rows that fill them, only when the head names both
 * rows and a template.
 *
 * @param {(key: string) => unknown} pick A template of the head in the page language.
 * @param {unknown} rows The head's `rows`.
 * @return {{rows?: Array<{app: string, collection: string}>, filledEyebrow?: Array<string>, filledTitle?: Array<string>, filledLede?: Array<string>}} The templates and rows.
 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
 */
function filledWords(pick, rows) {
	const own = headRows(rows)
	const templates = {}
	for (const key of ['filledEyebrow', 'filledTitle', 'filledLede']) {
		const alternatives = templateList(pick(key))
		if (alternatives.length > 0) {
			templates[key] = alternatives
		}
	}
	return own.length > 0 && Object.keys(templates).length > 0
		? { ...templates, rows: own }
		: {}
}

/** The most alternatives a filled template keeps. */
const TEMPLATE_ALTERNATIVES_MAX = 4

/**
 * A filled template as its alternatives: one template, or a list of them
 * tried in order (board commonground/PtInvoices "€ 1.340 per maand, alles
 * betaald", else "€ 1.340 per maand"); at most four, each trimmed.
 *
 * @param {unknown} given The template or the list.
 * @return {Array<string>} The alternatives.
 */
function templateList(given) {
	const list = Array.isArray(given) ? given : [given]
	return list
		.filter((one) => typeof one === 'string')
		.map((one) => one.trim())
		.filter(Boolean)
		.slice(0, TEMPLATE_ALTERNATIVES_MAX)
}

/** An app id and a collection id, as the server keeps them. */
const ROW_APP = /^[a-z][a-z0-9_-]{0,63}$/
const ROW_COLLECTION = /^[A-Za-z][A-Za-z0-9_-]{0,63}$/

/**
 * The collections whose first own row fills a head (board
 * commonground/PtInvoices: the contract for "€ 1.340 per maand", the
 * organisation for the billing e-mail): at most three, each an app and a
 * collection id.
 *
 * @param {unknown} rows The head's `rows`.
 * @return {Array<{app: string, collection: string}>} The collections.
 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
 */
export function headRows(rows) {
	if (!Array.isArray(rows)) {
		return []
	}
	return rows
		.filter(isObject)
		.map((one) => ({
			app: String(one.app || '').trim(),
			collection: String(one.collection || '').trim(),
			...rowEvery(one.every),
			...rowCounts(one.counts),
			...rowSizes(one.sizes),
		}))
		.filter(
			(one) => ROW_APP.test(one.app) && ROW_COLLECTION.test(one.collection),
		)
		.slice(0, 3)
}

/** A field name a template may carry as a placeholder. */
const FIELD_NAME = /^[A-Za-z_][A-Za-z0-9_]{0,63}$/

/**
 * A head row's `every`: a word set under the field `as` when every own row
 * of the collection holds one of `values` in `field` (board
 * commonground/PtInvoices "alles betaald" when every invoice is paid).
 *
 * @param {unknown} every The row's `every`.
 * @return {{every?: {field: string, values: Array<string>, as: string, word: string, words: object}}} The rule, or nothing.
 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-say-what-holds-for-every-own-row
 */
function rowEvery(every) {
	if (!isObject(every)) {
		return {}
	}
	const rule = {
		field: String(every.field || '').trim(),
		values: ruleValues(every.values),
		as: String(every.as || '').trim(),
		word: String(every.word || '').trim(),
		words: ruleWords(every.words),
	}
	return isFieldRule(rule) && rule.word !== '' ? { every: rule } : {}
}

/**
 * A rule's `values`: its filled strings, trimmed, at most ten.
 *
 * @param {unknown} values The rule's `values`.
 * @return {Array<string>} The values to match.
 */
function ruleValues(values) {
	return (Array.isArray(values) ? values : [])
		.filter((one) => typeof one === 'string' && one.trim() !== '')
		.map((one) => one.trim())
		.slice(0, 10)
}

/**
 * A rule's `words`: per language its filled text, trimmed.
 *
 * @param {unknown} words The rule's `words`.
 * @return {object} The texts by language.
 */
function ruleWords(words) {
	const kept = {}
	for (const [lang, text] of Object.entries(isObject(words) ? words : {})) {
		if (typeof text === 'string' && text.trim() !== '') {
			kept[lang] = text.trim()
		}
	}
	return kept
}

/**
 * Whether a rule names a valid `field` and `as` and has values to match.
 *
 * @param {{field: string, values: Array<string>, as: string}} rule The cleaned rule.
 * @return {boolean} True when the rule can be applied.
 */
function isFieldRule(rule) {
	return (
		FIELD_NAME.test(rule.field)
		&& FIELD_NAME.test(rule.as)
		&& rule.values.length > 0
	)
}

/**
 * A head row's `counts`: per rule the number of own rows whose `field` holds
 * one of `values` (at most ten), set under the field `as` (board
 * commonground/PtTickets "4 open, 1 wacht op jou"); at most three rules,
 * a rule without a field, values or `as` is left out.
 *
 * @param {unknown} counts The row's `counts`.
 * @return {{counts?: Array<{field: string, values: Array<string>, as: string}>}} The rules, or nothing.
 * @spec openspec/changes/page-head-row-counts/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-count-the-visitors-own-rows-per-state
 */
function rowCounts(counts) {
	if (!Array.isArray(counts)) {
		return {}
	}
	const rules = counts
		.filter(isObject)
		.map((one) => ({
			field: String(one.field || '').trim(),
			values: ruleValues(one.values),
			as: String(one.as || '').trim(),
		}))
		.filter(isFieldRule)
		.slice(0, 3)
	return rules.length > 0 ? { counts: rules } : {}
}

/**
 * A head row's `sizes`: per rule the number of items in the list `field` of
 * the collection's first own row, set under the field `as`, as a word when
 * `spelled` (board conduction/PtEnvironment "met zeven apps"); at most
 * three, a rule without a field or as is left out.
 *
 * @param {unknown} sizes The row's `sizes`.
 * @return {{sizes?: Array<{field: string, as: string, spelled: boolean, asOne?: string}>}} The rules, or nothing.
 * @spec openspec/changes/page-head-list-sizes/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-name-how-many-items-a-list-of-the-visitors-own-row-holds
 * @spec openspec/changes/page-head-list-size-one/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-name-a-list-of-one-item-in-the-singular
 */
function rowSizes(sizes) {
	if (!Array.isArray(sizes)) {
		return {}
	}
	const rules = sizes
		.filter(isObject)
		.map((one) => {
			const asOne = String(one.asOne || '').trim()
			return {
				field: String(one.field || '').trim(),
				as: String(one.as || '').trim(),
				spelled: one.spelled === true,
				...(FIELD_NAME.test(asOne) ? { asOne } : {}),
			}
		})
		.filter((one) => FIELD_NAME.test(one.field) && FIELD_NAME.test(one.as))
		.slice(0, 3)
	return rules.length > 0 ? { sizes: rules } : {}
}

/** The numbers one to twelve as words, per language; above that, digits. */
const NUMBER_WORDS = {
	nl: [
		'één',
		'twee',
		'drie',
		'vier',
		'vijf',
		'zes',
		'zeven',
		'acht',
		'negen',
		'tien',
		'elf',
		'twaalf',
	],
	en: [
		'one',
		'two',
		'three',
		'four',
		'five',
		'six',
		'seven',
		'eight',
		'nine',
		'ten',
		'eleven',
		'twelve',
	],
}

/**
 * A size in the page language: a word from one to twelve when spelled and
 * the language has its words, else the digits.
 *
 * @param {number} size A size above nought.
 * @param {{spelled?: boolean, locale?: string}} how Whether to write it as a word, and the page language.
 * @return {string} The size.
 */
export function sizeWord(size, { spelled, locale }) {
	const lang = String(locale || '').split('-')[0]
	const list = (spelled && NUMBER_WORDS[lang]) || []
	return list[size - 1] || String(size)
}

/**
 * The placeholder a size rule fills: `asOne` for a list of one item when the
 * rule names it, else `as`.
 *
 * @param {{as: string, asOne?: string}} rule The size rule.
 * @param {number} size The number of items in the list.
 * @return {string} The placeholder.
 */
function sizePlaceholder(rule, size) {
	return size === 1 && rule.asOne ? rule.asOne : rule.as
}

/**
 * The sizes one source's `sizes` rules set from its first own row: per rule
 * the number of items in its list field, under its field `as`; a list of one
 * item goes under `asOne` instead when the rule names it, so the sentence can
 * read in the singular; an empty or missing list is left unset.
 *
 * @param {Array<object>} rules The source's `sizes`.
 * @param {{first: object, locale: string}} from The first own row, and the page language.
 * @return {object} The sizes by field.
 */
function rowSizeWords(rules, { first, locale }) {
	const out = {}
	for (const rule of rules) {
		const list = first[rule.field]
		if (Array.isArray(list) && list.length > 0) {
			out[sizePlaceholder(rule, list.length)] = sizeWord(list.length, {
				spelled: rule.spelled,
				locale,
			})
		}
	}
	return out
}

/**
 * The sizes the head rows' `sizes` rules set, per source from the first own
 * row of its collection, so a sentence naming an unset size is left out whole.
 *
 * @param {Array<object>} sources The head's rows.
 * @param {{rows: Array<Array<object>|null>, locale: string}} read The rows read per source, and the page language.
 * @return {object} The sizes by field.
 */
function sizeWords(sources, { rows, locale }) {
	const out = {}
	sources.forEach((source, index) => {
		const read = (rows || [])[index]
		const first = Array.isArray(read) ? read.find(isObject) : null
		if (Array.isArray(source?.sizes) && first) {
			Object.assign(out, rowSizeWords(source.sizes, { first, locale }))
		}
	})
	return out
}

/**
 * The numbers the head rows' `counts` rules set: per rule the number of
 * own rows of its collection whose field holds one of its values, under its
 * field `as`; a count of nought is left unset, so a sentence naming it is
 * left out whole.
 *
 * @param {Array<object>} sources The head's rows.
 * @param {Array<Array<object>|null>} rowsPerCollection The rows read per source.
 * @return {object} The numbers by field, as text.
 * @spec openspec/changes/page-head-row-counts/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-count-the-visitors-own-rows-per-state
 */
function countWords(sources, rowsPerCollection) {
	const out = {}
	sources.forEach((source, index) => {
		const rows = (rowsPerCollection || [])[index]
		if (!Array.isArray(source?.counts) || !Array.isArray(rows)) {
			return
		}
		for (const rule of source.counts) {
			const count = rows.filter(
				(row) =>
					isObject(row)
					&& rule.values.includes(String(row[rule.field] ?? '')),
			).length
			if (count > 0) {
				out[rule.as] = String(count)
			}
		}
	})
	return out
}

/**
 * The words the head rows' `every` rules set: per rule whose collection has
 * rows and whose every row holds one of its values, its word in the page
 * language under its field `as`.
 *
 * @param {Array<object>} sources The head's rows.
 * @param {Array<Array<object>|null>} rowsPerCollection The rows read per source.
 * @param {string} locale The page language.
 * @return {object} The words by field.
 */
function everyWords(sources, rowsPerCollection, locale) {
	const out = {}
	const lang = String(locale || '')
	sources.forEach((source, index) => {
		const rule = source?.every
		const rows = (rowsPerCollection || [])[index]
		if (!rule || !Array.isArray(rows) || rows.length === 0) {
			return
		}
		const holds = rows.every(
			(row) =>
				isObject(row) && rule.values.includes(String(row[rule.field] ?? '')),
		)
		if (holds) {
			out[rule.as] =
				rule.words[lang] || rule.words[lang.split('-')[0]] || rule.word
		}
	})
	return out
}

/**
 * One template filled, or '' when nothing filled. Unless it is the last one
 * tried, an alternative counts only when every sentence of it filled.
 *
 * @param {string} template The template.
 * @param {object} record The record.
 * @param {{locale: string, last: boolean}} how The page language and whether it is the last alternative.
 * @return {string} The filled words, or ''.
 */
function filledAlternative(template, record, { locale, last }) {
	const sentences = template
		.split(/(?<=[.!?])\s+/)
		.filter((one) => one.trim() !== '')
	const filled = fillTemplate(template, record, { locale })
	return last || filled.length === sentences.length ? filled.join(' ').trim() : ''
}

/**
 * The head's eyebrow, title and lede filled from the visitor's own rows (board
 * conduction/PtEnvironment "Omgeving · zuiddrecht.conduction.cloud"): the first
 * row of each collection, an earlier collection winning a field both carry.
 * Each sentence of a template is filled whole or left out whole when a field
 * it names is empty; a template left without sentences gives ''.
 *
 * @param {{filledEyebrow?: Array<string>, filledTitle?: Array<string>, filledLede?: Array<string>, rows?: Array<object>}|null} head The head as pageHeadFor gives it.
 * @param {Array<Array<object>|null>} rowsPerCollection The rows read per collection of `head.rows`, in order.
 * @param {string} locale The page language.
 * @return {{eyebrow: string, title: string, lede: string}} The filled words, '' where nothing filled.
 * @spec openspec/changes/page-head-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-fill-its-title-and-lede-from-the-visitors-own-rows
 */
export function filledHead(head, rowsPerCollection, locale) {
	const record = {}
	for (const rows of [...(rowsPerCollection || [])].reverse()) {
		const first = Array.isArray(rows) ? rows.find(isObject) : null
		Object.assign(record, first || {})
	}
	Object.assign(record, everyWords(head?.rows || [], rowsPerCollection, locale))
	Object.assign(record, countWords(head?.rows || [], rowsPerCollection))
	Object.assign(
		record,
		sizeWords(head?.rows || [], { rows: rowsPerCollection, locale }),
	)
	const fill = (given) => {
		const alternatives = templateList(given)
		if (Object.keys(record).length === 0) {
			return ''
		}
		for (const [index, template] of alternatives.entries()) {
			const words = filledAlternative(template, record, {
				locale,
				last: index === alternatives.length - 1,
			})
			if (words !== '') {
				return words
			}
		}
		return ''
	}
	return {
		eyebrow: fill(head?.filledEyebrow),
		title: fill(head?.filledTitle),
		lede: fill(head?.filledLede),
	}
}

/**
 * The head's buttons in the page language: each names the call to action it
 * opens (`action`) and its words (`label`, `labels[locale]` wins); a button
 * without either is left out. The look is `tone`, else secondary.
 *
 * @param {unknown} actions The head's `actions`.
 * @param {string} locale The page language.
 * @return {Array<{action: string, route?: string, hostField?: string, label: string, tone: string, icon?: string}>} The buttons;
 *   a button without an action opens its `route`, a path of the site, or the host its `hostField` names.
 */
export function headActions(actions, locale) {
	if (!Array.isArray(actions)) {
		return []
	}
	const lang = String(locale || '')
	return actions
		.filter(isObject)
		.map((one) => {
			const labels = isObject(one.labels) ? one.labels : {}
			const label = labels[lang] || labels[lang.split('-')[0]] || one.label
			return {
				...headTarget(one),
				label: String(label || '').trim(),
				tone: HEAD_ACTION_TONES.includes(one.tone) ? one.tone : 'secondary',
				// A Material Design Icons name drawn before the words (board
				// conduction/PtTickets: the arrow, the plus); none without one.
				...(HEAD_ACTION_ICON.test(String(one.icon || ''))
					? { icon: String(one.icon) }
					: {}),
			}
		})
		.filter(
			(one) =>
				(one.action !== '' || one.route || one.hostField)
				&& one.label !== '',
		)
}

/** At most this many tabs under a head. */
const HEAD_TABS_MAX = 6

/**
 * The head's tabs in the page language (board commonground/PtInvoices
 * "Facturen", "Contract en afspraken"): links to sibling pages of the site,
 * each a route and its words (`label`, `labels[locale]` wins); a tab without
 * either is left out, at most six. The tab whose route is the page on screen
 * is the current one, and so is a tab that names the page on screen in its
 * `currentOn` (an `app:page` key or a section, or a list of them): a record
 * page's route never equals a tab's route (board commonground/PtEnvironment).
 *
 * @param {unknown} tabs The head's `tabs`.
 * @param {string} locale The page language.
 * @param {{key?: string, special?: string}|null} entry The page's navigation entry.
 * A tab may name a count of the head's rows (`count`) it shows beside its words.
 *
 * @return {Array<{route: string, label: string, current: boolean, count?: string}>} The tabs.
 * @spec openspec/changes/page-head-tabs/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-draw-tabs-to-its-sibling-pages
 * @spec openspec/changes/page-head-tab-count/specs/portal-contribution-contract/spec.md#requirement-a-page-head-tab-may-show-a-count-of-the-visitors-own-rows
 * @spec openspec/changes/record-page-head-tabs/specs/portal-contribution-contract/spec.md#requirement-a-record-page-may-show-the-tabs-of-its-page-head
 */
export function headTabs(tabs, locale, entry) {
	if (!Array.isArray(tabs)) {
		return []
	}
	const lang = String(locale || '')
	const here = entryRoute(entry)
	return tabs
		.filter(isObject)
		.map((one) => {
			const route = headRoute(one.route)
			const tab = {
				route,
				label: tabLabel(one, lang),
				current:
					(route !== '' && route === here)
					|| isCurrentOn(one.currentOn, entry),
			}
			return withTabCount(tab, one.count)
		})
		.filter((one) => one.route !== '' && one.label !== '')
		.slice(0, HEAD_TABS_MAX)
}

/**
 * The numbers a page head's tabs show beside their words (board
 * conduction/PtEnvironment, "Toegangsgegevens 2"): per tab that names a count
 * of the head's rows (`count`, the `as` of one of the head rows' `counts`
 * rules), that number as text; a count of nought or one that is not read yet
 * shows nothing.
 *
 * @param {Array<{route: string, label: string, current: boolean, count?: string}>} tabs The head's tabs.
 * @param {{head: object|null, rows: Array<Array<object>|null>}} source The page head with its rows, and the rows read per head row.
 * @return {Array<{route: string, label: string, current: boolean, number?: string}>} The tabs, each with its number when it has one.
 * @spec openspec/changes/page-head-tab-count/specs/portal-contribution-contract/spec.md#requirement-a-page-head-tab-may-show-a-count-of-the-visitors-own-rows
 */
export function countedTabs(tabs, source) {
	const counts = countWords(
		Array.isArray(source?.head?.rows) ? source.head.rows : [],
		source?.rows,
	)
	return (Array.isArray(tabs) ? tabs : []).map(({ count, ...tab }) =>
		count && counts[count] ? { ...tab, number: counts[count] } : tab,
	)
}

/**
 * The route the menu marks while a tab of a page head's row is on screen: the
 * row's first tab, so "Facturen en contract" stays marked on its "Contract en
 * afspraken" tab (board commonground/PtInvoices draws the row as one place).
 * Any other route is returned unchanged.
 *
 * @param {string} route The route on screen.
 * @param {unknown} heads The portal's `pageHeads`.
 * @return {string} The route the menu marks.
 * @spec openspec/changes/page-head-tabs/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-draw-tabs-to-its-sibling-pages
 */
export function tabRowMenuRoute(route, heads) {
	const here = String(route || '')
	if (here === '' || !isObject(heads)) {
		return here
	}
	for (const head of Object.values(heads)) {
		const routes = headTabs(isObject(head) ? head.tabs : null, '', null).map(
			(tab) => tab.route,
		)
		if (routes.length > 1 && routes.includes(here)) {
			return routes[0]
		}
	}
	return here
}

/**
 * Whether a tab's `currentOn` names the page on screen: its `app:page` key or
 * its special section, one name or a list of them.
 *
 * @param {unknown} currentOn The tab's `currentOn`.
 * @param {{key?: string, special?: string}|null} entry The page's navigation entry.
 * @return {boolean} Whether the tab is the current one there.
 * @spec openspec/changes/record-page-head-tabs/specs/portal-contribution-contract/spec.md#requirement-a-record-page-may-show-the-tabs-of-its-page-head
 */
export function isCurrentOn(currentOn, entry) {
	if (!isObject(entry)) {
		return false
	}
	const names = (Array.isArray(currentOn) ? currentOn : [currentOn])
		.map((name) => (typeof name === 'string' ? name.trim() : ''))
		.filter((name) => name !== '')
	return [entry.key, entry.special]
		.map((name) => String(name || ''))
		.some((name) => name !== '' && names.includes(name))
}

/**
 * The route of the page an entry names: `/mijn/<section>` for a special
 * section, `/mijn/<app>/<page>` for an `app:page` key, else empty.
 *
 * @param {{key?: string, special?: string}|null} entry The page's navigation entry.
 * @return {string} The route, or empty.
 */
function entryRoute(entry) {
	if (!isObject(entry)) {
		return ''
	}
	if (entry.special) {
		return `/mijn/${entry.special}`
	}
	const [app, page] = String(entry.key || '').split(':')
	return app && page ? `/mijn/${app}/${page}` : ''
}

/** A path of the site: one slash first, no scheme, no spaces, at most 200 characters. */
const HEAD_ROUTE = /^\/(?!\/)[^\s:]{0,199}$/

/** A field name of an own row. */
const HEAD_FIELD = /^[A-Za-z_][A-Za-z0-9_]{0,63}$/

/** A bare host name, with an optional port: no scheme, path or spaces. */
const HEAD_HOST =
	/^(?=.{1,253}(?::\d{1,5})?$)[A-Za-z0-9](?:[A-Za-z0-9-]{0,62}[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]{0,62}[A-Za-z0-9])?)*(?::\d{1,5})?$/

/**
 * What a head button opens: its call to action, else (board
 * commonground/PtInvoices "Pakket wijzigen") the page of the site its route
 * names.
 *
 * @param {object} one The button as given.
 * @return {{action: string, route?: string}} The action, empty with a route or with neither.
 */
function headTarget(one) {
	const action = String(one.action || '').trim()
	if (action !== '') {
		return { action }
	}
	const route = headRoute(one.route)
	return route !== '' ? { action, route } : { action, ...hostTarget(one) }
}

/**
 * A head button's `hostField` (board conduction/PtEnvironment "Open de
 * omgeving"): a field name of an own row, else nothing.
 *
 * @param {object} one The button as given.
 * @return {{hostField?: string}} The field, or empty.
 * @spec openspec/changes/page-head-eyebrow-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-the-host-the-visitors-own-row-holds
 */
function hostTarget(one) {
	const hostField = String(one.hostField || '').trim()
	return HEAD_FIELD.test(hostField) ? { hostField } : {}
}

/**
 * The address a head button with a `hostField` opens (board
 * conduction/PtEnvironment "Open de omgeving"): the first own row of the
 * head's collections that holds a value in that field, an earlier collection
 * winning. A bare host opens over `https://`; an `https://` address opens as
 * it is. Any other scheme, an `http://` address, a path without a scheme and
 * an address with credentials give ''.
 *
 * @param {{hostField?: string}} button The button as headActions gives it.
 * @param {Array<Array<object>|null>} rowsPerCollection The rows read per collection of the head's rows, in order.
 * @return {string} The address, or ''.
 * @spec openspec/changes/page-head-eyebrow-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-the-host-the-visitors-own-row-holds
 */
export function headHostHref(button, rowsPerCollection) {
	const field = String(button.hostField || '')
	return HEAD_FIELD.test(field)
		? hostAddress(firstFilled(rowsPerCollection || [], field))
		: ''
}

/**
 * The address a row's host value opens: a bare host over https, an https
 * address as it is, else ''.
 *
 * @param {string} given The row's value.
 * @return {string} The address, or ''.
 */
function hostAddress(given) {
	if (HEAD_HOST.test(given)) {
		return `https://${given}`
	}
	return given.toLowerCase().startsWith('https://') ? safeHttpsAddress(given) : ''
}

/**
 * An `https://` address as it stands when it names a host and carries no
 * credentials; '' otherwise.
 *
 * @param {string} given The address.
 * @return {string} The address, or ''.
 */
function safeHttpsAddress(given) {
	try {
		return isPlainHttps(new URL(given)) ? given : ''
	} catch {
		return ''
	}
}

/**
 * Whether a URL is https, names a bare host and carries no credentials.
 *
 * @param {URL} url The URL.
 * @return {boolean}
 */
function isPlainHttps(url) {
	return (
		url.protocol === 'https:'
		&& url.username === ''
		&& url.password === ''
		&& HEAD_HOST.test(url.host)
	)
}

/**
 * The head's buttons with the address each `hostField` button takes from the
 * visitor's own rows. A host button whose rows hold no safe address is left
 * out; every other button stays as it is.
 *
 * @param {Array<object>|null} actions The head's buttons, as headActions gives them.
 * @param {Array<Array<object>|null>} rowsPerCollection The rows read per collection of the head's rows, in order.
 * @return {Array<object>} The buttons, host buttons with an `href`.
 * @spec openspec/changes/page-head-eyebrow-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-the-host-the-visitors-own-row-holds
 */
export function hostHeadButtons(actions, rowsPerCollection) {
	return (Array.isArray(actions) ? actions : [])
		.map((button) =>
			button.hostField
				? { ...button, href: headHostHref(button, rowsPerCollection) }
				: button,
		)
		.filter((button) => !button.hostField || button.href)
}

/**
 * The first non-empty value of a field over the first own row of each
 * collection, an earlier collection winning; '' when none holds one.
 *
 * @param {Array<Array<object>|null>} rowsPerCollection The rows read per collection.
 * @param {string} field The field.
 * @return {string} The value, trimmed, or ''.
 * @spec openspec/changes/page-head-eyebrow-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-the-host-the-visitors-own-row-holds
 */
function firstFilled(rowsPerCollection, field) {
	for (const rows of rowsPerCollection) {
		const value = fieldText(
			Array.isArray(rows) ? rows.find(isObject) : null,
			field,
		)
		if (value !== '') {
			return value
		}
	}
	return ''
}

/**
 * A row's field as trimmed text, '' without a row or value.
 *
 * @param {object|null|undefined} row The row.
 * @param {string} field The field.
 * @return {string} The text.
 */
function fieldText(row, field) {
	return isObject(row) ? String(row[field] ?? '').trim() : ''
}

/**
 * A head button's route: a path of the site, else empty.
 *
 * @param {unknown} route The button's `route`.
 * @return {string} The route, or empty.
 */
function headRoute(route) {
	const path = String(route || '').trim()
	return HEAD_ROUTE.test(path) ? path : ''
}

/**
 * The head the portal gives an entry: its special section, else its `app:page` key.
 *
 * @param {object|null} heads The portal's `pageHeads`.
 * @param {{key?: string, special?: string}|null} entry The page's navigation entry.
 * @return {object|null} The head, or null.
 */
function headOf(heads, entry) {
	if (!isObject(heads) || !entry) {
		return null
	}
	const head = [entry.special, entry.key]
		.map((name) => heads[name || ''])
		.find(Boolean)
	return isObject(head) ? head : null
}

/**
 * Whether a value is a non-null object.
 *
 * @param {unknown} value The value.
 * @return {boolean}
 */
function isObject(value) {
	return Boolean(value) && typeof value === 'object'
}

/**
 * The head's words in the page language, or its base language, else none.
 *
 * @param {object} head The head.
 * @param {string} locale The page language.
 * @return {object} The words.
 */
function ownWords(head, locale) {
	const all = isObject(head.translations) ? head.translations : {}
	const lang = String(locale || '')
	return all[lang] || all[lang.split('-')[0]] || {}
}

/**
 * The SVG path of a head button's icon: empty when the button names none or
 * one the portal does not draw.
 *
 * @param {{icon?: string}|null} button The head button.
 * @return {string} The path data (24 by 24 viewBox).
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-carry-an-icon
 */
export function headIconPath(button) {
	const name = String(button?.icon || '')
	return Object.hasOwn(icons, name) ? icons[name] : ''
}

/**
 * Whether the page head opens a form kept behind a button: the block keeps
 * its form behind a button (`behindButton`) and a head button names the same
 * call to action. The block then draws no button of its own, so the page
 * offers it once (board conduction/PtTickets: "Nieuw ticket" sits beside the
 * title, not again under the tickets card).
 *
 * @param {object|null} block The action block.
 * @param {Array<string>} headActions The actions of the page head's buttons.
 * @return {boolean} True when the head opens it.
 * @spec openspec/changes/head-opens-behind-button/specs/portal-contribution-contract/spec.md#requirement-a-behind-button-form-whose-action-the-page-head-carries-draws-no-button-of-its-own
 */
export function headOpensBehindButton(block, headActions) {
	const action = String(block?.action || '')
	return (
		block?.behindButton === true
		&& action !== ''
		&& (Array.isArray(headActions) ? headActions : []).includes(action)
	)
}

/**
 * The portal's head as a page that owns its heading draws it around its
 * list title (board conduction/PtTickets): eyebrow, lede, buttons and the
 * title the head fills from own rows (board commonground/PtTickets "4 open, 1
 * wacht op jou"), '' when it fills none.
 *
 * @param {{eyebrow?: string, actions?: Array<object>}} head The page head.
 * @param {string} lede The head's lede, filled where the head fills it.
 * @param {string} [title] The head's filled title, or ''.
 * @return {{eyebrow: string, lede: string, title: string, actions: Array<object>}} The list head.
 * @spec openspec/changes/archive/2026-12-26-list-head-on-record-pages/specs/portal-contribution-contract/spec.md#requirement-a-page-that-owns-its-heading-draws-the-portals-page-head-while-it-lists
 * @spec openspec/changes/page-head-row-counts/specs/portal-contribution-contract/spec.md#requirement-a-page-head-may-count-the-visitors-own-rows-per-state
 */
export function listHeadOf(head, lede, title = '') {
	return {
		eyebrow: head.eyebrow || '',
		lede: String(lede || ''),
		title: String(title || ''),
		actions: Array.isArray(head.actions) ? head.actions : [],
	}
}

/**
 * The buttons of a list head that can be drawn: with words and an action or
 * a route.
 *
 * @param {{actions?: Array<object>}|null} listHead The list head.
 * @return {Array<object>} The buttons.
 * @spec openspec/changes/archive/2026-12-26-list-head-on-record-pages/specs/portal-contribution-contract/spec.md#requirement-a-page-that-owns-its-heading-draws-the-portals-page-head-while-it-lists
 */
export function drawableHeadButtons(listHead) {
	const actions = Array.isArray(listHead?.actions) ? listHead.actions : []
	return actions.filter(drawableHeadButton)
}

/**
 * Whether a head button can be drawn: words, and an action, a route or an address.
 *
 * @param {object} button The button.
 * @return {boolean}
 */
function drawableHeadButton(button) {
	const words = typeof button?.label === 'string' ? button.label : ''
	return words !== '' && Boolean(button.action || button.route || button.href)
}

/**
 * A page head with its host buttons resolved against the visitor's own rows.
 *
 * @param {{actions?: Array<object>}} head The page head.
 * @param {Array<Array<object>|null>} rowsPerCollection The rows read per collection of the head's rows.
 * @return {object} The head, its `actions` resolved.
 * @spec openspec/changes/page-head-eyebrow-from-rows/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-the-host-the-visitors-own-row-holds
 */
export function withHostButtons(head, rowsPerCollection) {
	return { ...head, actions: hostHeadButtons(head.actions, rowsPerCollection) }
}
