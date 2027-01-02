// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// One balance of the visitor's own record as a card: what is left over what
// was bought, a bar, what was used and until when it holds (board
// conduction/PtHome "Strippenkaart": "14,5 / 40 uur", "25,5 uur gebruikt",
// "geldig tot 1 sep 2027"). Which fields hold the figures is placement
// configuration, so a strip card, a prepaid credit or a quota draw the same.
//
// Imports nothing that needs a browser, so node tests it
// (tests/own-balance.spec.mjs).
//
// @spec openspec/changes/overview-strip-card/specs/site-mijn-omgeving/spec.md#requirement-the-overview-may-show-a-balance-of-the-visitors-own-record

import { textLanguage } from '../../../shared/readingLanguage.js'
import { dateLocale, toDate } from '../../components/mijn/dates.js'
import { MIJN_LANGUAGES } from '../../components/mijn/languages.js'

/**
 * A row's value at a dotted path (`bundles.0.validUntil`).
 *
 * @param {object} row The row.
 * @param {string} path The field, or a dotted path.
 * @return {unknown} The value, or undefined.
 */
function valueAt(row, path) {
	return String(path || '')
		.split('.')
		.reduce(
			(value, part) =>
				value !== null && typeof value === 'object'
					? value[part]
					: undefined,
			row,
		)
}

/**
 * A field as a finite number.
 *
 * @param {unknown} value The stored value.
 * @return {number|null} The number, or null when it is none.
 */
function numberOf(value) {
	const number = value === null || value === '' ? Number.NaN : Number(value)
	return Number.isFinite(number) ? number : null
}

/**
 * The language the widget reads in: the shell's, else the page's.
 *
 * @param {object|null} mijn The shell's signed-in data.
 * @param {string} locale The page language.
 * @return {string} The language.
 */
export function pageLanguage(mijn, locale) {
	return textLanguage(mijn?.locale || locale, MIJN_LANGUAGES)
}

/**
 * The text in a language from a plain value and its per-language map.
 *
 * @param {{plain: string, all: object|null}} texts The fallback and the texts per language (`{en: 'hours'}`).
 * @param {string} language The page language.
 * @return {string} The text.
 */
export function inLanguage(texts, language) {
	return ownText(texts.all || {}, language) || texts.plain || ''
}

/**
 * The trimmed text a map holds for a language or its base language (`en` for `en-GB`).
 *
 * @param {object} map The texts per language.
 * @param {string} language The language.
 * @return {string} The text, or ''.
 */
function ownText(map, language) {
	const own = map[language] ?? map[String(language).split('-')[0]]
	return String(own ?? '').trim()
}

/**
 * The row the card shows: the first whose total is a positive number.
 *
 * @param {Array<object>} rows The visitor's own rows.
 * @param {string} totalField The field with the total bought.
 * @return {object|null} The row, or null without one.
 */
export function balanceRow(rows, totalField) {
	const list = Array.isArray(rows) ? rows : []
	return list.find((row) => numberOf(valueAt(row, totalField)) > 0) || null
}

/**
 * A figure as the page language writes it, with at most one decimal.
 *
 * @param {number} value The figure.
 * @param {string} locale The page language.
 * @return {string} The figure.
 */
export function figureText(value, locale) {
	return new Intl.NumberFormat(dateLocale(locale), {
		maximumFractionDigits: 1,
	}).format(value)
}

/**
 * A date as the board prints it: day, short month without a dot, year.
 *
 * @param {unknown} value The stored date.
 * @param {string} locale The page language.
 * @return {string} The date, or '' when it is none.
 */
export function untilText(value, locale) {
	const date = toDate(value)
	if (!date) {
		return ''
	}
	const month = new Intl.DateTimeFormat(dateLocale(locale), { month: 'short' })
		.format(date)
		.replace(/\.$/, '')
	return `${date.getDate()} ${month} ${date.getFullYear()}`
}

/**
 * A date as a sentence says it: day and long month, no year ("12 december").
 *
 * @param {unknown} value The stored date.
 * @param {string} locale The page language.
 * @return {string} The date, or '' when it is none.
 */
export function dayMonthText(value, locale) {
	const date = toDate(value)
	if (!date) {
		return ''
	}
	const month = new Intl.DateTimeFormat(dateLocale(locale), {
		month: 'long',
	}).format(date)
	return `${date.getDate()} ${month}`
}

/**
 * What is left and the total of a row, the left part held between 0 and the total.
 *
 * @param {object} row The row.
 * @param {{valueField: string, totalField: string}} fields The placement's fields.
 * @return {{left: number, total: number}} The figures; a missing value counts as nothing used.
 */
export function balanceFigures(row, fields) {
	const total = numberOf(valueAt(row, fields.totalField))
	const left = numberOf(valueAt(row, fields.valueField)) ?? total
	return { left: Math.min(Math.max(left, 0), total), total }
}

/**
 * The day after a date: the first day a balance that holds until that date has lapsed.
 *
 * @param {unknown} value The stored last day (`2026-12-31`).
 * @return {Date|null} The next day, or null when the value is no date.
 */
export function dayAfter(value) {
	const date = toDate(value)
	return date
		? new Date(date.getFullYear(), date.getMonth(), date.getDate() + 1)
		: null
}

/**
 * The card's figures, or null when the visitor has no balance to show.
 *
 * With `display: 'used'` the figure is what was used of the total (board
 * conduction/PtHomeMkb "3 van 8 gebruikt") and no separate used line is
 * drawn. With a `lapseField` the card says on which day what is not used
 * lapses: the day after that field's date, so a December bundle lapses on
 * 1 January (client-support-contract REQ-CSP-009).
 *
 * `referenceField` names the field with the card's own reference
 * ("SK-2026-B"); `lastBooking` names the fields of its last booking. A card
 * whose row has no value there shows nothing: nothing is made up.
 *
 * @param {Array<object>} rows The visitor's own rows.
 * @param {{valueField: string, totalField: string, untilField: string, lapseField?: string, display?: string, referenceField?: string, lastBooking?: {hoursField: string, dateField: string, noteField?: string}|null, unit: string, tr: (key: string, vars?: object) => string, locale: string}} view The placement, translator and page language.
 * @return {{figure: string, share: number, used: string, until: string, reference: string, lastBooking: string}|null} The card.
 */
export function balanceCard(rows, view) {
	const row = balanceRow(rows, view.totalField)
	if (!row) {
		return null
	}
	const { left, total } = balanceFigures(row, view)
	const lines = figureLines({ left, total }, view)
	return {
		figure: lines.figure,
		share: left / total,
		used: lines.used,
		until: endText(row, view),
		...identityLines(row, view),
	}
}

/**
 * What names the card and its last booking.
 *
 * @param {object} row The row.
 * @param {object} view The placement, translator and page language.
 * @return {{reference: string, lastBooking: string}} The two texts.
 */
function identityLines(row, view) {
	return {
		reference: referenceText(row, view),
		lastBooking: lastBookingText(row, view),
	}
}

/**
 * The card's own reference, from the field the placement names.
 *
 * @param {object} row The row.
 * @param {{referenceField?: string}} view The placement.
 * @return {string} The reference, or '' when there is none.
 */
function referenceText(row, view) {
	const value = view.referenceField ? valueAt(row, view.referenceField) : ''
	return value === null || value === undefined ? '' : String(value).trim()
}

/**
 * The line on the last booking: hours, day and note ("1,5 uur op 12 december, koppeling getest.").
 *
 * Without hours or a date nothing is said, and a booking without a note drops
 * the note instead of inventing one.
 *
 * @param {object} row The row.
 * @param {{lastBooking?: {hoursField: string, dateField: string, noteField?: string}|null, unit: string, tr: (key: string, vars?: object) => string, locale: string}} view The placement, translator and page language.
 * @return {string} The line, or '' when the row names no last booking.
 */
function lastBookingText(row, view) {
	const booking = view.lastBooking ? bookingParts(row, view) : null
	if (!booking) {
		return ''
	}
	return view.tr(
		booking.note
			? 'Last booked: {hours} on {date}, {note}.'
			: 'Last booked: {hours} on {date}.',
		booking,
	)
}

/**
 * The parts of the last booking as the line names them.
 *
 * @param {object} row The row.
 * @param {{lastBooking: {hoursField: string, dateField: string, noteField?: string}, unit: string, locale: string}} view The placement, with its last-booking fields, and page language.
 * @return {{hours: string, date: string, note: string}|null} The parts, or null without hours or a date.
 */
function bookingParts(row, view) {
	const fields = view.lastBooking
	const hours = numberOf(valueAt(row, fields.hoursField))
	const date = dayMonthText(valueAt(row, fields.dateField), view.locale)
	if (hours === null || !date) {
		return null
	}
	return {
		hours: amountText(hours, view),
		date,
		note: noteText(row, fields.noteField),
	}
}

/**
 * The trimmed text of a note field.
 *
 * @param {object} row The row.
 * @param {string|undefined} field The note field, or nothing.
 * @return {string} The note, or ''.
 */
function noteText(row, field) {
	return String(valueAt(row, field) ?? '').trim()
}

/**
 * A figure with the unit behind it.
 *
 * @param {number} value The figure.
 * @param {{unit: string, locale: string}} view The placement and page language.
 * @return {string} The figure and unit ("1,5 uur").
 */
function amountText(value, view) {
	const unit = view.unit ? ` ${view.unit}` : ''
	return `${figureText(value, view.locale)}${unit}`
}

/**
 * The big figure and the used line: what is left over the total with what was
 * used under the bar, or with `display: 'used'` what was used of the total
 * ("3 van 8 uur gebruikt") and no used line.
 *
 * @param {{left: number, total: number}} figures What is left and what was bought.
 * @param {{display?: string, unit: string, tr: (key: string, vars?: object) => string, locale: string}} view The placement, translator and page language.
 * @return {{figure: string, used: string}} The two texts.
 */
function figureLines({ left, total }, view) {
	const unit = view.unit ? ` ${view.unit}` : ''
	const text = (value) => figureText(value, view.locale)
	const vars = { used: text(total - left), total: `${text(total)}${unit}` }
	if (view.display === 'used') {
		return { figure: view.tr('{used} of {total} used', vars), used: '' }
	}
	return {
		figure: `${text(left)} / ${vars.total}`,
		used: view.tr('{amount} used', { amount: `${vars.used}${unit}` }),
	}
}

/**
 * The line on the end of the balance: when it lapses, else until when it holds.
 *
 * @param {object} row The row.
 * @param {{untilField: string, lapseField?: string, tr: (key: string, vars?: object) => string, locale: string}} view The placement, translator and page language.
 * @return {string} The line, or '' when the row names no date.
 */
function endText(row, view) {
	if (view.lapseField) {
		const lapse = untilText(dayAfter(valueAt(row, view.lapseField)), view.locale)
		return lapse
			? view.tr('What you do not use lapses on {date}', { date: lapse })
			: ''
	}
	const until = untilText(valueAt(row, view.untilField), view.locale)
	return until ? view.tr('valid until {date}', { date: until }) : ''
}
