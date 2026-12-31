// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The sentence a collection declares above its table (`lead`): about the rows
// the table shows whose `where.field` holds one of `where.values` (every row
// without a `where`). `one` is filled from the single such row as a note is,
// `many` names their `{count}`; nothing is said when no row matches. Board
// zuidwaard/PtInvoices opens Facturen with "Eén factuur staat open: € 185 ...,
// te betalen voor 12 december."
//
// A lead may instead say the mean time between two moments of its rows
// (`average`, `since`, `text` with `{average}`), board conduction/PtHome.
//
// Imports plain modules only, so tests/collection-lead.spec.mjs runs it as node.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-lead-its-table-with-a-sentence

import { averageMinutes, formatDuration } from '../mijn/blockNotes.js'
import { filled } from './detailNotes.js'

/**
 * A row's value at a field, or at `field.key` of an object field, as a string.
 *
 * @param {object} row The row.
 * @param {string} path The field, or the key of an object field.
 * @return {string}
 */
function valueAt(row, path) {
	const at = path.lastIndexOf('.')
	const whole = at < 1 || Object.hasOwn(row || {}, path)
	const value = whole
		? row?.[path]
		: row?.[path.slice(0, at)]?.[path.slice(at + 1)]
	return String(value ?? '')
}

/**
 * Whether a row counts for the lead's `where`: one condition, or a list that
 * must all hold.
 *
 * @param {object} row The row.
 * @param {object|Array<object>|undefined} where The condition(s).
 * @return {boolean}
 */
function counts(row, where) {
	if (Array.isArray(where)) {
		return where.every((one) => counts(row, one))
	}
	if (!where || typeof where.field !== 'string' || !Array.isArray(where.values)) {
		return true
	}
	return where.values.includes(valueAt(row, where.field))
}

/**
 * Whether a value is an object.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for a non-null object.
 */
function isObject(value) {
	return Boolean(value) && typeof value === 'object'
}

/**
 * Which of a lead's texts speaks for this count: `one`, `many`, `none` (rows
 * but no match), or '' when that text is not declared.
 *
 * @param {object} lead The lead.
 * @param {{matched: number, total: number}} count The matching and all rows.
 * @return {string}
 */
function wordingOf(lead, { matched, total }) {
	let wanted = 'none'
	if (matched > 0) {
		wanted = matched === 1 ? 'one' : 'many'
	} else if (total === 0) {
		wanted = ''
	}
	return typeof lead[wanted] === 'string' ? wanted : ''
}

/**
 * The mean time between two moments of the matching rows (of this month,
 * with `since`) in the lead's `text`, or '' when no row holds both moments.
 * Board conduction/PtHome: "Reactietijd deze maand: 1 uur 40."
 *
 * @param {object} lead The lead (`average`, `since`, `text`).
 * @param {{rows: Array<object>, context: {locale: string, today?: Date}}} table The rows (counted where its `where` holds), and how to write it.
 * @return {string}
 * @spec openspec/changes/archive/2026-12-31-overview-lead-average/specs/portal-contribution-contract/spec.md#requirement-a-lead-sentence-may-say-the-mean-time-between-two-moments
 */
function averageSentence(lead, { rows: all, context }) {
	const rows = all.filter((row) => counts(row, lead.where))
	const today = context?.today ?? new Date()
	const minutes = averageMinutes(rows, lead.average, { since: lead.since }, today)
	if (typeof lead.text !== 'string' || minutes === null) {
		return ''
	}
	const duration = formatDuration(minutes, context?.locale ?? '')
	return lead.text.replace(/\{average\}/g, duration)
}

/**
 * The sentence one lead says about the rows, or ''.
 *
 * @param {object} lead The lead (`one`, `many`, `none`, `where`).
 * @param {{rows: Array<object>, context: {locale: string, t: (key: string) => string}}} table The rows and how to write it.
 * @return {string}
 */
function sentenceOf(lead, { rows, context }) {
	if (!isObject(lead)) {
		return ''
	}
	const matching = rows.filter((row) => counts(row, lead.where))
	const wording = wordingOf(lead, { matched: matching.length, total: rows.length })
	if (wording === 'one') {
		return filled(lead.one, matching[0], context)
	}
	if (wording === 'many') {
		return lead.many.replace(/\{count\}/g, String(matching.length))
	}
	return wording === 'none' ? lead.none : ''
}

/**
 * One lead's sentence: an average sentence when it declares `average`, a
 * counted one otherwise.
 *
 * @param {object} lead The lead.
 * @param {{rows: Array<object>, context: {locale: string, t: (key: string) => string}}} table The rows and how to write it.
 * @return {string}
 */
function leadSentence(lead, table) {
	return isObject(lead?.average)
		? averageSentence(lead, table)
		: sentenceOf(lead, table)
}

/**
 * The sentence above a collection's table, or ''. A list of leads says each
 * of its sentences in order, skipping those with nothing to say (board
 * conduction/PtTickets: "3 open. 1 wacht op je antwoord.").
 *
 * @param {object} collection The collection.
 * @param {Array<object>} rows The rows the table shows.
 * @param {{locale: string, t: (key: string) => string}} context How to write it.
 * @return {string}
 */
export function collectionLead(collection, rows, context) {
	const lead = collection?.lead
	if (!isObject(lead) || !Array.isArray(rows)) {
		return ''
	}
	const leads = Array.isArray(lead) ? lead : [lead]
	return leads
		.map((one) => leadSentence(one, { rows, context }))
		.filter((sentence) => sentence !== '')
		.join(' ')
}

/**
 * A block's own lead in place of its collection's: `leads[lang]` in the page
 * language, else its `lead`; null when it declares none (board
 * conduction/PtHome "Open tickets").
 *
 * @param {{lead?: object, leads?: Object<string, object>}|null} block The block.
 * @param {string} locale The page language (`nl`, `en-GB`).
 * @return {object|null}
 * @spec openspec/changes/archive/2026-12-31-overview-lead-average/specs/site-mijn-omgeving/spec.md#requirement-an-overview-collection-may-lead-its-table-with-its-own-sentence
 */
export function blockLead(block, locale) {
	const lang = String(locale || '').split('-')[0]
	const own = block?.leads?.[lang]
	if (isObject(own)) {
		return own
	}
	return isObject(block?.lead) ? block.lead : null
}
