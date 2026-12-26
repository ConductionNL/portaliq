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

import { dateLocale, toDate } from '../../components/mijn/dates.js'

/**
 * A row's value at a dotted path (`bundles.0.validUntil`).
 *
 * @param {object} row The row.
 * @param {string} path The field, or a dotted path.
 * @return {unknown} The value, or undefined.
 */
function valueAt(row, path) {
	let value = row
	for (const part of String(path || '').split('.')) {
		if (value === null || typeof value !== 'object' || part === '') {
			return undefined
		}
		value = value[part]
	}
	return value
}

/**
 * A field as a finite number.
 *
 * @param {unknown} value The stored value.
 * @return {number|null} The number, or null when it is none.
 */
function numberOf(value) {
	if (value === null || value === undefined || value === '') {
		return null
	}
	const number = Number(value)
	return Number.isFinite(number) ? number : null
}

/**
 * The text in the page language from a plain value and its per-language map.
 *
 * @param {string} plain The fallback.
 * @param {object|null} all The texts per language (`{en: 'hours'}`).
 * @param {string} language The page language.
 * @return {string} The text.
 */
export function inLanguage(plain, all, language) {
	const map = all && typeof all === 'object' ? all : {}
	const own = map[language] ?? map[String(language || '').split('-')[0]]
	return typeof own === 'string' && own.trim() !== '' ? own.trim() : plain || ''
}

/**
 * The row the card shows: the first whose total is a positive number.
 *
 * @param {Array<object>} rows The visitor's own rows.
 * @param {string} totalField The field with the total bought.
 * @return {object|null} The row, or null without one.
 */
export function balanceRow(rows, totalField) {
	for (const row of Array.isArray(rows) ? rows : []) {
		const total = numberOf(valueAt(row, totalField))
		if (total !== null && total > 0) {
			return row
		}
	}
	return null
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
	const lang = dateLocale(locale)
	const month = new Intl.DateTimeFormat(lang, { month: 'short' })
		.format(date)
		.replace(/\.$/, '')
	return `${date.getDate()} ${month} ${date.getFullYear()}`
}

/**
 * The card's figures, or null when the visitor has no balance to show.
 *
 * @param {Array<object>} rows The visitor's own rows.
 * @param {object} config The placement: `valueField`, `totalField`, `untilField`, `unit`.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} locale The page language.
 * @return {{figure: string, share: number, used: string, until: string}|null} The card.
 */
export function balanceCard(rows, config, tr, locale) {
	const row = balanceRow(rows, config.totalField)
	if (!row) {
		return null
	}
	const total = numberOf(valueAt(row, config.totalField))
	const left = Math.min(
		Math.max(numberOf(valueAt(row, config.valueField)) ?? total, 0),
		total,
	)
	const unit = config.unit ? ` ${config.unit}` : ''
	const until = config.untilField
		? untilText(valueAt(row, config.untilField), locale)
		: ''
	return {
		figure: `${figureText(left, locale)} / ${figureText(total, locale)}${unit}`,
		share: left / total,
		used: tr('{amount} used', {
			amount: `${figureText(total - left, locale)}${unit}`,
		}),
		until: until ? tr('valid until {date}', { date: until }) : '',
	}
}
