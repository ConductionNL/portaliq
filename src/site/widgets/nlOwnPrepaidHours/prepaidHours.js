// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the prepaid-hours block draws (board conduction/PtStripCards,
// client-documents-overview REQ-CDO-007): one card per prepaid hour pool of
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
 * @param {number} left The hours left.
 * @param {string} end The last day of the term, or ''.
 * @param {Date} now The moment to judge by.
 * @return {'running'|'usedUp'|'ended'} The state.
 */
export function poolState(left, end, now = new Date()) {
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

/** The badge words and tone per state. */
const STATES = {
	running: { text: 'Valid', tone: 'success' },
	usedUp: { text: 'Used up', tone: 'neutral' },
	ended: { text: 'Ended', tone: 'neutral' },
}

/**
 * The term line: "Gekocht op 1 september 2026. Geldig tot 1 september 2027."
 *
 * @param {string} start The first day, or ''.
 * @param {string} end The last day, or ''.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} locale The page language.
 * @return {string} The line, '' without either day.
 */
function termLine(start, end, tr, locale) {
	const bought = longDate(start, locale)
	const until = longDate(end, locale)
	return [
		bought ? tr('Bought on {date}.', { date: bought }) : '',
		until ? tr('Valid until {date}.', { date: until }) : '',
	]
		.filter((part) => part !== '')
		.join(' ')
}

/**
 * A row's value for a configured field.
 *
 * @param {object} row The row.
 * @param {string} field The field's name.
 * @return {unknown} The value.
 */
function valueOf(row, field) {
	return field ? row[field] : undefined
}

/**
 * The cards: one per pool with a bought figure, running pools first, then by
 * the end of their term (soonest first).
 *
 * @param {Array<object>|null} rows The visitor's pool rows.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {object} [options] How to read and write them.
 * @param {string} [options.locale] The page language.
 * @param {object} [options.fields] Field names, over DEFAULT_FIELDS.
 * @param {Date} [options.now] The moment to judge the state by.
 * @return {Array<object>} The cards.
 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-strip-cards-folder-shows-each-strip-card-with-the-hours-left-req-cdo-007
 */
export function prepaidCards(rows, tr, options = {}) {
	if (!Array.isArray(rows)) {
		return []
	}
	const locale = options.locale || 'nl'
	const now = options.now || new Date()
	const fields = { ...DEFAULT_FIELDS, ...(options.fields || {}) }
	return rows
		.filter((row) => row && typeof row === 'object')
		.map((row, index) => card(row, index, { tr, locale, now, fields }))
		.filter((item) => item !== null)
		.sort(
			(first, second) =>
				Number(first.state !== 'running')
					- Number(second.state !== 'running')
				|| first.endsAt - second.endsAt,
		)
}

/**
 * One card, or null without a bought figure.
 *
 * @param {object} row The pool row.
 * @param {number} index Its place in the rows.
 * @param {object} context How to read and write it.
 * @param {(key: string, vars?: object) => string} context.tr The translator.
 * @param {string} context.locale The page language.
 * @param {Date} context.now The moment to judge the state by.
 * @param {object} context.fields The field names.
 * @return {object|null} The card.
 */
function card(row, index, { tr, locale, now, fields }) {
	const bought = hours(valueOf(row, fields.boughtField))
	if (bought === null || bought <= 0) {
		return null
	}
	const leftRaw =
		hours(valueOf(row, fields.leftField))
		?? hours(valueOf(row, fields.leftFallbackField))
	const left = Math.min(bought, leftRaw === null ? bought : leftRaw)
	const end = String(valueOf(row, fields.endField) ?? '')
	const state = poolState(left, end, now)
	const used = bought - left
	const number = String(valueOf(row, fields.numberField) ?? '').trim()
	const title = String(valueOf(row, fields.titleField) ?? '').trim()
	return {
		key: String(row.id ?? row.uuid ?? (number || index)),
		number,
		title: title || number || tr('Strip card'),
		state,
		badge: { text: tr(STATES[state].text), tone: STATES[state].tone },
		figure: tr('{left} hours left of {bought}', {
			left: hoursText(left, locale),
			bought: hoursText(bought, locale),
		}),
		usedShare: Math.min(1, used / bought),
		usedText: tr('{used} hours used', { used: hoursText(used, locale) }),
		term: termLine(
			String(valueOf(row, fields.startField) ?? ''),
			end,
			tr,
			locale,
		),
		endsAt: toDate(end)?.getTime() ?? Number.MAX_SAFE_INTEGER,
	}
}
