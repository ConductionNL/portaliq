// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A text block filled from the open record (site-mijn-omgeving-components
// REQ-SMO-027), and a cta label with `{title}` (REQ-SMO-024). Values go in as
// plain text: the result is rendered as text, never as markdown or HTML. No
// Vue, so tests/mijn-wave6.spec.mjs runs it as node.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-on-a-record-page-may-be-filled-from-the-record-req-smo-027

import { formatTag } from '../../../shared/readingLanguage.js'

const PLACEHOLDER = /\{([A-Za-z_][A-Za-z0-9_]*)\}/g

/**
 * The Intl locale of a page language: English or Dutch.
 *
 * @param {string} locale The page language.
 * @return {string}
 */
function intlLocale(locale) {
	return formatTag(locale)
}

/**
 * A value as a resident reads it: a date in words, a number in the page's
 * language ("5,2" in Dutch), a mark with one decimal ("6,0"), else its text.
 *
 * @param {unknown} value The field's value.
 * @param {{locale: string, mark?: boolean, month?: boolean, moment?: boolean}} how How it is written: the page language, as a mark with one decimal, a date as its month and year ("juni 2024"), or a date-time as a moment ("9 december, 11:20").
 * @return {string} The words, or '' for no value.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-may-write-a-field-as-a-mark
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-may-write-a-date-as-its-month-and-year
 */
function words(value, { locale, mark, month, moment }) {
	if (isNoValue(value)) {
		return ''
	}
	if (typeof value === 'number' && Number.isFinite(value)) {
		return numberWords(value, locale, mark)
	}
	const text = String(value)
	if (!isDateText(text)) {
		return text
	}
	return moment ? momentWords(text, locale) : dateWords(text, locale, month)
}

/**
 * @param {unknown} value A field's value.
 * @return {boolean} Whether it is absent, empty or an object.
 */
function isNoValue(value) {
	return (
		value === undefined
		|| value === null
		|| value === ''
		|| typeof value === 'object'
	)
}

/**
 * @param {number} value A finite number.
 * @param {string} locale The page language.
 * @param {boolean} mark Whether to write it as a mark, one decimal.
 * @return {string} The number in the page language.
 */
function numberWords(value, locale, mark) {
	return new Intl.NumberFormat(
		intlLocale(locale),
		mark
			? { minimumFractionDigits: 1, maximumFractionDigits: 1 }
			: { maximumFractionDigits: 2 },
	).format(value)
}

/**
 * @param {string} text A text.
 * @return {boolean} Whether it is an ISO date or date-time.
 */
function isDateText(text) {
	return /^\d{4}-\d{2}-\d{2}(T|$)/.test(text) && !Number.isNaN(Date.parse(text))
}

/**
 * @param {string} text An ISO date or date-time.
 * @param {string} locale The page language.
 * @param {boolean} month Whether to write only its month and year.
 * @return {string} The date in words.
 */
function dateWords(text, locale, month) {
	return new Date(text).toLocaleDateString(intlLocale(locale), {
		...(month ? {} : { day: 'numeric' }),
		month: 'long',
		year: 'numeric',
	})
}

/**
 * A date-time as a moment: day and month in words, the year only when it is
 * not this year, then the time ("9 december, 11:20"; "9 december 2025,
 * 11:20"). A date without a time reads as its date.
 *
 * @param {string} text An ISO date or date-time.
 * @param {string} locale The page language.
 * @param {Date} [now] The present (for tests).
 * @return {string} The moment in words.
 * @spec openspec/changes/record-head-moment/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-write-a-field-as-a-moment
 */
export function momentWords(text, locale, now = new Date()) {
	if (!/T\d{2}:\d{2}/.test(text)) {
		return dateWords(text, locale, false)
	}
	const date = new Date(text)
	const tag = intlLocale(locale)
	const day = date.toLocaleDateString(tag, {
		day: 'numeric',
		month: 'long',
		...(date.getFullYear() === now.getFullYear() ? {} : { year: 'numeric' }),
	})
	const time = date.toLocaleTimeString(tag, {
		hour: '2-digit',
		minute: '2-digit',
	})
	return `${day}, ${time}`
}

/**
 * @param {object} [options] The options of `fillTemplate`.
 * @return {{whenEmpty: Record<string, string>, fields: Array<string>|null, locale: string, marks: Array<string>, months: Array<string>, moments: Array<string>}} The options with their defaults.
 */
function templateOptions(options) {
	const given = options === undefined ? {} : options
	return {
		whenEmpty: optionOr(given, 'whenEmpty', {}),
		fields: optionOr(given, 'fields', null),
		locale: optionOr(given, 'locale', 'nl'),
		marks: optionOr(given, 'marks', []),
		months: optionOr(given, 'months', []),
		moments: optionOr(given, 'moments', []),
	}
}

/**
 * @param {object} given The options given.
 * @param {string} key The option.
 * @param {unknown} fallback The value when the option is undefined.
 * @return {unknown} The option, or the fallback when it is undefined.
 */
function optionOr(given, key, fallback) {
	return given[key] === undefined ? fallback : given[key]
}

/**
 * @param {string} template The template.
 * @return {Array<string>} Its sentences, trimmed, without empty ones.
 */
function sentencesOf(template) {
	return String(template || '')
		.split(/(?<=[.!?])\s+/)
		.map((sentence) => sentence.trim())
		.filter(Boolean)
}

/**
 * The sentences of a template, each filled from the record. A sentence
 * whose placeholder has no value is left out, or replaced by that field's
 * `whenEmpty` text; a sentence naming a field the collection does not
 * project is left out.
 *
 * @param {string} template The template.
 * @param {object|null} record The open record.
 * @param {object} [options] The options.
 * @param {Record<string, string>} [options.whenEmpty] Words per empty field.
 * @param {Array<string>|null} [options.fields] The projected fields; null for any.
 * @param {string} [options.locale] The page language.
 * @param {Array<string>} [options.marks] The fields written as a mark, one decimal.
 * @param {Array<string>} [options.months] The date fields written as month and year.
 * @param {Array<string>} [options.moments] The date-time fields written as a moment.
 * @return {Array<string>} The sentences to show.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-on-a-record-page-may-be-filled-from-the-record-req-smo-027
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-may-write-a-field-as-a-mark
 */
export function fillTemplate(template, record, options) {
	const { whenEmpty, fields, locale, marks, months, moments } =
		templateOptions(options)
	return sentencesOf(template)
		.map((sentence) =>
			filledSentence(sentence, {
				record,
				whenEmpty,
				fields,
				locale,
				marks,
				months,
				moments,
			}),
		)
		.filter((sentence) => sentence !== null)
}

/**
 * One sentence filled from the record; the field's `whenEmpty` text when a
 * placeholder has no value; null when it is left out.
 *
 * @param {string} sentence The sentence.
 * @param {{record: object|null, whenEmpty: Record<string, string>, fields: Array<string>|null, locale: string, marks: Array<string>, months: Array<string>, moments: Array<string>}} context The record, the words per empty field, the projected fields, the page language, the fields written as a mark, the dates written as month and year and the date-times written as a moment.
 * @return {string|null} The sentence to show, or null.
 */
function filledSentence(
	sentence,
	{ record, whenEmpty, fields, locale, marks, months, moments },
) {
	const names = [...sentence.matchAll(PLACEHOLDER)].map((match) => match[1])
	if (Array.isArray(fields) && names.some((name) => !fields.includes(name))) {
		return null
	}
	const asMark = (name) => Array.isArray(marks) && marks.includes(name)
	const asMonth = (name) => Array.isArray(months) && months.includes(name)
	const asMoment = (name) => Array.isArray(moments) && moments.includes(name)
	const empty = names.find((name) => words(record?.[name], { locale }) === '')
	if (empty !== undefined) {
		return typeof whenEmpty?.[empty] === 'string' && whenEmpty[empty] !== ''
			? whenEmpty[empty]
			: null
	}
	return sentence.replace(PLACEHOLDER, (_, name) =>
		words(record?.[name], {
			locale,
			mark: asMark(name),
			month: asMonth(name),
			moment: asMoment(name),
		}),
	)
}

/**
 * A cta label with `{title}` filled with the open record's title, as text;
 * without a record the placeholder and the space after it go.
 *
 * @param {string} label The label.
 * @param {string} title The open record's title, or ''.
 * @return {string}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-block-may-open-a-page-or-a-site-route-for-the-open-record-with-the-record-in-its-label-req-smo-024
 */
export function ctaLabel(label, title) {
	const text = String(label || '')
	if (title) {
		return text.split('{title}').join(title)
	}
	return text.replace(/\{title\}\s*/g, '').trim()
}

/**
 * A cta label filled from the open record: `{title}` with its title, any
 * other `{field}` with that field's value, as text ("Bericht aan {teacherName}"
 * reads "Bericht aan Meester Daan"). When a named field is empty the block's
 * `labelWhenEmpty` is shown instead, if it declares one.
 *
 * @param {{label?: string, labelWhenEmpty?: string}} block The cta block.
 * @param {{title: string, record: object|null}} open The open record's title and row.
 * @return {string}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-label-may-name-any-field-of-the-open-record
 */
export function recordLabel(block, open) {
	const label = ctaLabel(block?.label, open.title)
	const names = [...label.matchAll(PLACEHOLDER)].map((match) => match[1])
	const empty = names.some(
		(name) => words(open.record?.[name], { locale: 'nl' }) === '',
	)
	if (empty && block?.labelWhenEmpty) {
		return block.labelWhenEmpty
	}
	return label
		.replace(PLACEHOLDER, (_, name) =>
			words(open.record?.[name], { locale: 'nl' }),
		)
		.replace(/\s+/g, ' ')
		.trim()
}
