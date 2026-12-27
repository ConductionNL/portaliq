// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The status line under the greeting, said from the client's own rows (board
// conduction/PtHome: "Je omgeving draait. Eén ticket wacht op je antwoord en
// één factuur vervalt deze maand."). A greeting block declares `statusLine`:
// sentences, each a list of clauses. A clause reads a collection like a key
// figure does (`source`, with `where`), may keep only the rows whose date
// field falls in the current month (`inMonth`), and words its number with the
// first of its `when` rules that holds (a figure's `stateRules`: `state`
// while the number is `from` or more and `below` the other bound; `{count}`
// in the state is that number). A clause whose rows are unknown, could not
// be read or match no rule says nothing; a sentence without a clause is left
// out. A clause with `silentWhenEmpty` also says nothing while its collection
// holds no rows at all, before `where` and `inMonth` keep any: a count of
// failed checks is 0 both when every check passed and when there is no check.
// Plain functions, so node tests them.
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-says-a-status-line-from-the-clients-rows
import {
	figureAmountOf,
	figureValueOf,
	matchingRows,
	sourceOf,
	stateRuleFor,
	stateRulesIn,
} from './figures.js'
import { sentenceOf } from './greeting.js'

/** The most sentences a status line says. */
const MAX_SENTENCES = 3

/** The most clauses one sentence says. */
const MAX_CLAUSES = 4

/**
 * A greeting's `statusLine` in the page language: sentences of clauses, each
 * with a readable source and at least one rule.
 *
 * @param {unknown} sentences The block's `statusLine`.
 * @param {string} locale The page language.
 * @return {Array<Array<{source: object, inMonth: string, when: Array<object>}>>} The sentences.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-says-a-status-line-from-the-clients-rows
 */
export function statusLineIn(sentences, locale) {
	return (Array.isArray(sentences) ? sentences : [])
		.slice(0, MAX_SENTENCES)
		.map((clauses) =>
			(Array.isArray(clauses) ? clauses : [])
				.slice(0, MAX_CLAUSES)
				.map((clause) => clauseIn(clause, locale))
				.filter(Boolean),
		)
		.filter((clauses) => clauses.length > 0)
}

/**
 * @param {unknown} clause A declared clause.
 * @param {string} locale The page language.
 * @return {object|null} The clause, or null without a source or a rule.
 */
function clauseIn(clause, locale) {
	if (!clause || typeof clause !== 'object') {
		return null
	}
	const source = sourceOf(clause.source)
	const when = stateRulesIn(clause.when, locale)
	if (!source || when.length === 0) {
		return null
	}
	return { source, ...fieldKeysOf(clause), when, ...silenceOf(clause) }
}

/** The optional keys of a clause that name a field of its rows. */
const FIELD_KEYS = ['inMonth', 'inYear', 'earliest']

/**
 * @param {object} clause A declared clause.
 * @return {{inMonth: string, inYear: string, earliest: string}} The fields its optional keys name, '' for each it leaves out.
 */
function fieldKeysOf(clause) {
	return Object.fromEntries(FIELD_KEYS.map((key) => [key, textKeyOf(clause, key)]))
}

/**
 * @param {object} clause A declared clause.
 * @param {string} key An optional key naming a field (`inMonth`, `inYear`, `earliest`).
 * @return {string} The field it names, '' without one.
 */
function textKeyOf(clause, key) {
	return typeof clause[key] === 'string' ? clause[key] : ''
}

/**
 * @param {object} clause A declared clause.
 * @return {object} `{silentWhenEmpty: true}` when it says so, else nothing.
 */
function silenceOf(clause) {
	return clause.silentWhenEmpty === true ? { silentWhenEmpty: true } : {}
}

/**
 * A greeting's `headingState` in the page language: one clause in the shape
 * of a status-line clause, said after the greeting ("Goedemorgen Sanne,
 * alles werkt" on board commonground/PtStart). Null without a source or a
 * rule.
 *
 * @param {unknown} clause The block's `headingState`.
 * @param {string} locale The page language.
 * @return {object|null} The clause.
 * @spec openspec/changes/greeting-heading-state/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-may-say-a-state-after-the-name
 */
export function headingStateIn(clause, locale) {
	return clauseIn(clause, locale)
}

/**
 * The words of a greeting's heading state, or '' while its rows are unknown,
 * could not be read or match no rule.
 *
 * @param {object|null} clause The clause from {@link headingStateIn}.
 * @param {{rowsBySource: object, now?: Date, locale?: string}} context Rows per `app:collection`, now and the page language.
 * @return {string} The state.
 * @spec openspec/changes/greeting-heading-state/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-may-say-a-state-after-the-name
 */
export function headingStateOf(
	clause,
	{ rowsBySource, now = new Date(), locale = 'nl' },
) {
	return clause ? clauseText(clause, { rowsBySource, now, locale }) : ''
}

/**
 * The collections a status line reads, once each.
 *
 * @param {Array<Array<object>>} sentences The sentences from {@link statusLineIn}.
 * @return {Array<{app: string, collection: string}>} The sources.
 */
export function statusLineSources(sentences) {
	const seen = new Map()
	for (const clause of sentences.flat()) {
		const { app, collection } = clause.source
		seen.set(`${app}:${collection}`, { app, collection })
	}
	return [...seen.values()]
}

/**
 * A field of a row, a dotted name reading inside objects.
 *
 * @param {object} row The row.
 * @param {string} field The field.
 * @return {unknown} The value, undefined when a step is missing.
 */
function fieldIn(row, field) {
	return field
		.split('.')
		.reduce(
			(at, step) => (at && typeof at === 'object' ? at[step] : undefined),
			row,
		)
}

/**
 * @param {unknown} value A date field's value.
 * @param {Date} now The moment that counts as now.
 * @return {boolean} Whether it is a date in the month of now.
 */
function inMonthOf(value, now) {
	const at = typeof value === 'string' && value !== '' ? new Date(value) : null
	return (
		at !== null
		&& !Number.isNaN(at.getTime())
		&& at.getFullYear() === now.getFullYear()
		&& at.getMonth() === now.getMonth()
	)
}

/**
 * The earliest date a field holds among the rows, as day and month in the
 * page language ("5 januari"), '' when no row holds a date.
 *
 * @param {Array<object>} rows The rows the clause counts.
 * @param {{field: string, locale: string}} reading The date field and the page language.
 * @return {string} The day.
 * @spec openspec/changes/invoices-lead/specs/site-mijn-omgeving/spec.md#requirement-a-clause-may-name-the-earliest-date-of-its-rows
 */
export function earliestDayOf(rows, { field, locale }) {
	const earliest = earliestDateOf(rows, field)
	return earliest === null ? '' : dayAndMonth(earliest, locale)
}

/**
 * @param {Array<object>} rows The rows.
 * @param {string} field The date field.
 * @return {Date|null} The earliest valid date the field holds, null when none does.
 */
function earliestDateOf(rows, field) {
	const times = (Array.isArray(rows) ? rows : [])
		.map((row) => fieldIn(row, field))
		.filter((value) => typeof value === 'string' && value.trim() !== '')
		.map((value) => new Date(value))
		.filter((date) => Number.isFinite(date.getTime()))
		.sort((a, b) => a.getTime() - b.getTime())
	return times.length === 0 ? null : times[0]
}

/**
 * @param {Date} date The date.
 * @param {string} locale The page language.
 * @return {string} Day and month in the page language ("5 januari").
 */
function dayAndMonth(date, locale) {
	try {
		return new Intl.DateTimeFormat(locale || 'nl', {
			day: 'numeric',
			month: 'long',
			timeZone: 'UTC',
		}).format(date)
	} catch {
		return date.toISOString().slice(0, 10)
	}
}

/**
 * @param {unknown} value A date field's value.
 * @param {Date} now The moment that counts as now.
 * @return {boolean} Whether it is a date in the year of now.
 * @spec openspec/changes/invoices-lead/specs/site-mijn-omgeving/spec.md#requirement-a-clause-may-name-the-earliest-date-of-its-rows
 */
function inYearOf(value, now) {
	const at = typeof value === 'string' && value !== '' ? new Date(value) : null
	return (
		at !== null
		&& !Number.isNaN(at.getTime())
		&& at.getFullYear() === now.getFullYear()
	)
}

/**
 * The rows a clause counts: those whose `inMonth` date falls in this month
 * and whose `inYear` date falls in this year, when it names them.
 *
 * @param {object} clause A clause from {@link statusLineIn}.
 * @param {{rows: Array<object>, now: Date}} reading The source's rows and the moment that counts as now.
 * @return {Array<object>} The rows.
 */
function datedRows(clause, { rows, now }) {
	const { inMonth = '', inYear = '' } = clause
	return rows.filter(
		(row) =>
			(inMonth === '' || inMonthOf(fieldIn(row, inMonth), now))
			&& (inYear === '' || inYearOf(fieldIn(row, inYear), now)),
	)
}

/**
 * A rule's state with its placeholders filled: `{count}` the clause's
 * number, `{value}` the figure's value as a key figure writes it (prefix,
 * decimals), `{year}` the current year and `{earliest}` the earliest date of
 * the `earliest` field. '' when it names a day or a value it cannot know.
 *
 * @param {string} state The rule's state.
 * @param {{clause: object, rows: Array<object>, amount: number, now: Date, locale: string}} context What the clause read.
 * @return {string} The words.
 * @spec openspec/changes/invoices-lead/specs/site-mijn-omgeving/spec.md#requirement-a-clause-may-name-the-earliest-date-of-its-rows
 */
function filledState(state, { clause, rows, amount, now, locale }) {
	const said = state
		.replace(/\{count\}/g, String(amount))
		.replace(/\{year\}/g, String(now.getFullYear()))
	const valued = withValue(said, { clause, rows, now, locale })
	return valued === '' ? '' : withEarliest(valued, { clause, rows, locale })
}

/**
 * The words with `{value}` filled by the clause's figure, '' when the
 * figure is not known; words without `{value}` as they are.
 *
 * @param {string} said The words so far.
 * @param {{clause: object, rows: Array<object>, now: Date, locale: string}} context What the clause read.
 * @return {string} The words.
 * @spec openspec/changes/invoices-lead/specs/site-mijn-omgeving/spec.md#requirement-a-clause-may-name-its-value-the-year-and-this-years-rows
 */
function withValue(said, { clause, rows, now, locale }) {
	if (!said.includes('{value}')) {
		return said
	}
	const { value, known } = figureValueOf(
		{ source: clause.source },
		rows,
		false,
		locale,
		now,
	)
	return known ? said.replace(/\{value\}/g, () => value) : ''
}

/**
 * The words with `{earliest}` filled by the earliest day of the clause's
 * `earliest` field, '' when no row holds one; words without `{earliest}` as
 * they are, so a half line never shows.
 *
 * @param {string} said The words so far.
 * @param {{clause: object, rows: Array<object>, locale: string}} context What the clause read.
 * @return {string} The words.
 * @spec openspec/changes/invoices-lead/specs/site-mijn-omgeving/spec.md#requirement-a-clause-may-name-the-earliest-date-of-its-rows
 */
function withEarliest(said, { clause, rows, locale }) {
	if (!said.includes('{earliest}')) {
		return said
	}
	const day = clause.earliest
		? earliestDayOf(matchingRows(clause.source, rows), {
				field: clause.earliest,
				locale,
			})
		: ''
	return day === '' ? '' : said.replace(/\{earliest\}/g, () => day)
}

/**
 * One clause in words, or '' when it says nothing.
 *
 * @param {object} clause A clause from {@link statusLineIn}.
 * @param {{rowsBySource: object, now: Date, locale: string}} context Rows per `app:collection`, now and the page language.
 * @return {string} The clause.
 */
function clauseText(clause, { rowsBySource, now, locale }) {
	const { source, when, silentWhenEmpty } = clause
	const rows = (rowsBySource || {})[`${source.app}:${source.collection}`]
	if (!Array.isArray(rows) || (silentWhenEmpty === true && rows.length === 0)) {
		return ''
	}
	const dated = datedRows(clause, { rows, now })
	const amount = figureAmountOf(source, dated)
	const rule = stateRuleFor(when, amount)
	return rule
		? filledState(rule.state, { clause, rows: dated, amount, now, locale })
		: ''
}

/**
 * Dutch writes "één" at the start of a sentence as "Eén", not "Één": the
 * first clause loses the accent on its first letter before it is
 * capitalised.
 *
 * @param {Array<string>} clauses The clauses of one sentence.
 * @param {string} lang The language.
 * @return {Array<string>} The clauses.
 */
function opening(clauses, lang) {
	if (lang !== 'nl' || clauses.length === 0) {
		return clauses
	}
	const [first, ...rest] = clauses
	return [first.replace(/^één\b/u, 'eén'), ...rest]
}

/**
 * The status line: each sentence's clauses as one closed sentence, the
 * sentences after each other; '' when nothing is said.
 *
 * @param {Array<Array<object>>} sentences The sentences from {@link statusLineIn}.
 * @param {{rowsBySource: object, locale: string, now?: Date}} context Rows per `app:collection` (null while unknown, 'failed' on a failed read), the page language and now.
 * @return {string} The line.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-says-a-status-line-from-the-clients-rows
 */
export function statusLineOf(sentences, { rowsBySource, locale, now = new Date() }) {
	const lang = String(locale || 'nl').split('-')[0] || 'nl'
	const context = { rowsBySource, now, locale: lang }
	return sentences
		.map((clauses) =>
			sentenceOf(opening(saidClauses(clauses, context), lang), lang),
		)
		.filter((sentence) => sentence !== '')
		.join(' ')
}

/**
 * @param {Array<object>} clauses The clauses of one sentence.
 * @param {{rowsBySource: object, now: Date, locale: string}} context Rows per `app:collection`, now and the page language.
 * @return {Array<string>} The clauses that say something, in words.
 */
function saidClauses(clauses, context) {
	return clauses
		.map((clause) => clauseText(clause, context))
		.filter((text) => text !== '')
}
