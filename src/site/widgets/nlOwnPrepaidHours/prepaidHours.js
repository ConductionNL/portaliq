// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the prepaid-hours block draws (board conduction/PtStripCards,
// client-documents-overview REQ-CDO-010): one card per prepaid hour pool of
// the visitor's own organisation (a strip card), with its number, a state in
// words, the hours left of the hours bought, a bar of what is used and the
// term. The rows come from the shell's subject-scoped read only; the field
// names are the placement's, so any app that projects prepaid hours can feed
// it (shillinq `myStripCards` today). A pool without a bought figure is left
// out: the block never makes up a limit.

import { dateLocale, longDate, toDate } from '../../components/mijn/dates.js'

/**
 * The fields a placement may rename, with the names shillinq's myStripCards uses.
 * Hours left is the pool's live balance (`remainingHours`); a row without it
 * (shillinq before that field) falls back to the imported opening balance.
 */
export const DEFAULT_FIELDS = Object.freeze({
	numberField: 'poolId',
	titleField: 'description',
	boughtField: 'purchasedHours',
	leftField: 'remainingHours',
	leftFallbackField: 'openingBalanceHours',
	startField: 'periodStart',
	endField: 'periodEnd',
})

/** One day in milliseconds. */
const DAY_MS = 24 * 60 * 60 * 1000

/**
 * A finite, non-negative number, or null.
 *
 * @param {unknown} value The value.
 * @return {number|null} The number.
 */
function hours(value) {
	if (value === null || value === undefined || value === '') {
		return null
	}
	const number = Number(value)
	return Number.isFinite(number) ? Math.max(0, number) : null
}

/**
 * Hours in words with the page language's decimal sign: "14,5", "40".
 *
 * @param {number} value The hours.
 * @param {string} locale The page language.
 * @return {string} The figure.
 */
export function hoursText(value, locale) {
	return new Intl.NumberFormat(dateLocale(locale), {
		maximumFractionDigits: 2,
	}).format(value)
}

/**
 * The state of a pool: used up when no hour is left, ended when its term is
 * over, else running. A state is always said in words (the badge's text).
 *
 * @param {object} pool The pool.
 * @param {number} pool.left The hours left.
 * @param {string} pool.end The last day of the term, or ''.
 * @param {Date} [pool.now] The moment to judge by.
 * @return {'running'|'usedUp'|'ended'} The state.
 */
export function poolState({ left, end, now = new Date() }) {
	if (left <= 0) {
		return 'usedUp'
	}
	const last = toDate(end)
	// Valid until a day includes that whole day.
	if (last && last.getTime() + DAY_MS <= now.getTime()) {
		return 'ended'
	}
	return 'running'
}

/**
 * How a card's words are written.
 *
 * @typedef {object} WriteContext
 * @property {(key: string, vars?: object) => string} tr The translator.
 * @property {string} locale The page language.
 */

/** The badge words and tone per state. */
const STATES = {
	running: { text: 'Valid', tone: 'success' },
	usedUp: { text: 'Used up', tone: 'neutral' },
	ended: { text: 'Ended', tone: 'neutral' },
}

/**
 * One sentence of the term line for a day, '' without the day.
 *
 * @param {{key: string, day: string}} part The sentence's key and the day.
 * @param {WriteContext} context How to write it.
 * @return {string} The sentence.
 */
function daySentence({ key, day }, { tr, locale }) {
	const date = longDate(day, locale)
	return date ? tr(key, { date }) : ''
}

/**
 * The term line: "Gekocht op 1 september 2026. Geldig tot 1 september 2027."
 *
 * @param {{start: string, end: string}} term The first and last day, each or ''.
 * @param {WriteContext} context How to write it.
 * @return {string} The line, '' without either day.
 */
function termLine({ start, end }, context) {
	return [
		daySentence({ key: 'Bought on {date}.', day: start }, context),
		daySentence({ key: 'Valid until {date}.', day: end }, context),
	]
		.filter((part) => part !== '')
		.join(' ')
}

/**
 * A row's value for a configured field, as trimmed text.
 *
 * @param {object} row The row.
 * @param {string} field The field's name.
 * @return {string} The text, '' when absent.
 */
function textOf(row, field) {
	return String((field ? row[field] : undefined) ?? '').trim()
}

/**
 * A row's hours for a configured field, or null.
 *
 * @param {object} row The row.
 * @param {string} field The field's name.
 * @return {number|null} The hours.
 */
function hoursOf(row, field) {
	return field ? hours(row[field]) : null
}

/**
 * The hours a row holds: bought, and left (the live balance, else the
 * fallback field, never more than bought). Null without hours bought.
 *
 * @param {object} row The pool row.
 * @param {object} fields The field names.
 * @return {{bought: number, left: number}|null} The hours.
 */
export function poolHours(row, fields) {
	const bought = hoursOf(row, fields.boughtField)
	if (bought === null || bought <= 0) {
		return null
	}
	const left =
		hoursOf(row, fields.leftField) ?? hoursOf(row, fields.leftFallbackField)
	return { bought, left: Math.min(bought, left ?? bought) }
}

/**
 * The words of a card's figures: left of bought, the badge and used.
 *
 * @param {{bought: number, left: number, state: string}} figures The hours and state.
 * @param {WriteContext} context How to write them.
 * @return {object} The figure, badge, usedShare and usedText.
 */
function figureWords({ bought, left, state }, { tr, locale }) {
	const used = bought - left
	return {
		badge: { text: tr(STATES[state].text), tone: STATES[state].tone },
		figure: tr('{left} hours left of {bought}', {
			left: hoursText(left, locale),
			bought: hoursText(bought, locale),
		}),
		usedShare: Math.min(1, used / bought),
		usedText: tr('{used} hours used', { used: hoursText(used, locale) }),
	}
}

/**
 * A card's key: the row's id, else its number, else its place.
 *
 * @param {{row: object, index: number}} entry The pool row and its place.
 * @param {string} number The card's number.
 * @return {string} The key.
 */
function cardKey({ row, index }, number) {
	return String(row.id ?? row.uuid ?? (number || index))
}

/**
 * The name of a card: its number and title (the number, else 'Strip card',
 * when there is no title) and its key.
 *
 * @param {{row: object, index: number}} entry The pool row and its place.
 * @param {{fields: object, tr: (key: string) => string}} context The field names and translator.
 * @return {{key: string, number: string, title: string}} The name.
 */
function cardName(entry, { fields, tr }) {
	const number = textOf(entry.row, fields.numberField)
	const title = textOf(entry.row, fields.titleField) || number || tr('Strip card')
	return { key: cardKey(entry, number), number, title }
}

/**
 * A card's term: the line and the moment it ends (for the order).
 *
 * @param {object} row The pool row.
 * @param {object} context The writing context and field names.
 * @return {{end: string, term: string, endsAt: number}} The term.
 */
function cardTerm(row, context) {
	const end = textOf(row, context.fields.endField)
	const start = textOf(row, context.fields.startField)
	return {
		end,
		term: termLine({ start, end }, context),
		endsAt: toDate(end)?.getTime() ?? Number.MAX_SAFE_INTEGER,
	}
}

/**
 * One card, or null without a bought figure.
 *
 * @param {{row: object, index: number}} entry The pool row and its place.
 * @param {object} context The translator, page language, moment and field names.
 * @return {object|null} The card.
 */
function card(entry, context) {
	const held = poolHours(entry.row, context.fields)
	if (held === null) {
		return null
	}
	const { end, term, endsAt } = cardTerm(entry.row, context)
	const state = poolState({ left: held.left, end, now: context.now })
	return {
		...cardName(entry, context),
		state,
		endsAt,
		term,
		...figureWords({ ...held, state }, context),
	}
}

/**
 * Running cards first, then by the end of their term (soonest first).
 *
 * @param {object} first One card.
 * @param {object} second Another card.
 * @return {number} The order.
 */
function byRunningThenEnd(first, second) {
	const resting = (item) => Number(item.state !== 'running')
	return resting(first) - resting(second) || first.endsAt - second.endsAt
}

/**
 * The cards: one per pool with a bought figure, running pools first, then by
 * the end of their term (soonest first).
 *
 * @param {Array<object>|null} rows The visitor's pool rows.
 * @param {object} options How to read and write them.
 * @param {(key: string, vars?: object) => string} options.tr The translator.
 * @param {string} [options.locale] The page language.
 * @param {object} [options.fields] Field names, over DEFAULT_FIELDS.
 * @param {Date} [options.now] The moment to judge the state by.
 * @param {number} [options.limit] How many cards at most, after the order; all without it.
 * @return {Array<object>} The cards.
 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-strip-cards-folder-shows-each-strip-card-with-the-hours-left-req-cdo-010
 */
export function prepaidCards(rows, options) {
	const context = {
		tr: options.tr,
		locale: options.locale || 'nl',
		now: options.now || new Date(),
		fields: { ...DEFAULT_FIELDS, ...options.fields },
	}
	return (Array.isArray(rows) ? rows : [])
		.filter((row) => row && typeof row === 'object')
		.map((row, index) => card({ row, index }, context))
		.filter((item) => item !== null)
		.sort(byRunningThenEnd)
		.slice(0, options.limit > 0 ? options.limit : undefined)
}
