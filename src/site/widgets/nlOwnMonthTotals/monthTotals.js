// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The sum of a field per month of one year over the visitor's own rows
// (client-support-contract REQ-CSP-007, board commonground/PtInvoices
// "Kosten per maand"). Which date and which amount count is placement
// configuration, so the same widget sums any own collection.

import { dateLocale, toDate } from '../../components/mijn/dates.js'

/**
 * A finite number, or null.
 *
 * @param {number} number The number.
 * @return {number|null} The number, or null when it is not finite.
 */
function finite(number) {
	return Number.isFinite(number) ? number : null
}

/**
 * A number from a stored value: a number, or a string with a dot or a comma as its decimal mark.
 *
 * @param {unknown} value The stored value.
 * @return {number|null} The number, or null when it is none.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
export function amountOf(value) {
	if (typeof value === 'number') {
		return finite(value)
	}
	const text = typeof value === 'string' ? value.trim() : ''
	return text === '' ? null : finite(Number(text.replace(',', '.')))
}

/**
 * The rows that are objects, so a field can be read from each.
 *
 * @param {Array<object>|null} rows The visitor's own rows.
 * @return {Array<object>} The rows.
 */
function ownRows(rows) {
	return (rows || []).filter((row) => row && typeof row === 'object')
}

/**
 * The latest year a row is dated in.
 *
 * @param {Array<object>} rows The visitor's own rows.
 * @param {string} dateField The field with the row's date.
 * @return {number|null} The year, or null without a dated row.
 */
function latestYear(rows, dateField) {
	const years = ownRows(rows)
		.map((row) => toDate(row[dateField]))
		.filter(Boolean)
		.map((date) => date.getFullYear())
	return years.length > 0 ? Math.max(...years) : null
}

/**
 * The year the widget shows: the one asked for, else the latest year a row is dated in.
 *
 * @param {Array<object>} rows The visitor's own rows.
 * @param {{dateField: string, year?: number|string|null}} view The placement's date field and year.
 * @return {number|null} The year, or null without a dated row.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
export function shownYear(rows, view) {
	const asked = Number(view.year)
	return Number.isInteger(asked) && asked > 0
		? asked
		: latestYear(rows, view.dateField)
}

/**
 * Whether a placement names both the date field and the amount field.
 *
 * @param {object|null} view The placement's fields.
 * @return {boolean} True when both are named.
 */
function namesFields(view) {
	return Boolean(view && view.dateField && view.valueField)
}

/**
 * The month (0 to 11) a row counts in, or -1 when it is not dated in the year shown.
 *
 * @param {object} row One of the visitor's own rows.
 * @param {{dateField: string, year: number}} view The placement's date field and the year shown.
 * @return {number} The month index, or -1.
 */
function monthIndexOf(row, view) {
	const date = toDate(row[view.dateField])
	return date && date.getFullYear() === view.year ? date.getMonth() : -1
}

/**
 * The raw sum of the amount field per month of the year shown.
 *
 * @param {Array<object>} rows The visitor's own rows.
 * @param {{dateField: string, valueField: string, year: number}} view The placement's fields and the year shown.
 * @return {Array<number>} Twelve sums.
 */
function sumsPerMonth(rows, view) {
	const sums = new Array(12).fill(0)
	for (const row of ownRows(rows)) {
		const month = monthIndexOf(row, view)
		const amount = amountOf(row[view.valueField])
		if (month >= 0 && amount !== null) {
			sums[month] += amount
		}
	}
	return sums
}

/**
 * The twelve months of a year with the sum of the amount field of the rows dated in each.
 *
 * A row without a date or without a number in the amount field does not count.
 * A month without rows sums to 0, so the chart and the table show every month.
 *
 * @param {Array<object>} rows The visitor's own rows.
 * @param {{dateField: string, valueField: string, year?: number|string|null}} view The placement's fields.
 * @return {{year: number, months: Array<{month: number, total: number}>, total: number, max: number}|null} The sums, or null when no row is dated.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
export function monthTotals(rows, view) {
	const year = namesFields(view) ? shownYear(rows, view) : null
	if (year === null) {
		return null
	}
	const sums = sumsPerMonth(rows, { ...view, year })
	const months = sums.map((total, index) => ({
		month: index + 1,
		total: rounded(total),
	}))
	const total = rounded(sums.reduce((all, one) => all + one, 0))
	const max = Math.max(0, ...months.map((one) => one.total))
	return { year, months, total, max }
}

/**
 * A sum held to cents, so 0.1 + 0.2 reads 0.3.
 *
 * @param {number} value The sum.
 * @return {number} The sum in cents.
 */
function rounded(value) {
	return Math.round(value * 100) / 100
}

/**
 * The short name of a month in the page language, without a trailing dot ("jan", "feb").
 *
 * @param {number} month The month, 1 to 12.
 * @param {string} locale The page language.
 * @return {string} The name.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
export function monthName(month, locale) {
	return new Intl.DateTimeFormat(dateLocale(locale), {
		month: 'short',
		timeZone: 'UTC',
	})
		.format(new Date(Date.UTC(2000, month - 1, 1)))
		.replace(/\.$/, '')
}

/**
 * An amount as money in the page language (`€ 4.840,00`).
 *
 * @param {number} value The amount.
 * @param {{locale: string, currency?: string}} format The page language and the currency code, EUR by default.
 * @return {string} The amount.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
export function moneyText(value, format) {
	return new Intl.NumberFormat(dateLocale(format.locale), {
		style: 'currency',
		currency: format.currency || 'EUR',
	}).format(value)
}
