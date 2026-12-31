// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The sum of a field per month of one year over the visitor's own rows
// (client-support-contract REQ-CSP-007, board commonground/PtInvoices
// "Kosten per maand"). Which date and which amount count is placement
// configuration, so the same widget sums any own collection.

import { dateLocale, toDate } from '../../components/mijn/dates.js'

/**
 * A number from a stored value: a number, or a string with a dot or a comma as its decimal mark.
 *
 * @param {unknown} value The stored value.
 * @return {number|null} The number, or null when it is none.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
export function amountOf(value) {
	if (typeof value === 'number') {
		return Number.isFinite(value) ? value : null
	}
	if (typeof value !== 'string' || value.trim() === '') {
		return null
	}
	const number = Number(value.trim().replace(',', '.'))
	return Number.isFinite(number) ? number : null
}

/**
 * The year the widget shows: the one asked for, else the latest year a row is dated in.
 *
 * @param {Array<object>} rows The visitor's own rows.
 * @param {string} dateField The field with the row's date.
 * @param {number|string|null} year The year the placement names, or none.
 * @return {number|null} The year, or null without a dated row.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
export function shownYear(rows, dateField, year) {
	const asked = Number(year)
	if (Number.isInteger(asked) && asked > 0) {
		return asked
	}
	let latest = null
	for (const row of rows || []) {
		const date = toDate(row?.[dateField])
		if (date && (latest === null || date.getFullYear() > latest)) {
			latest = date.getFullYear()
		}
	}
	return latest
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
	if (!view?.dateField || !view?.valueField) {
		return null
	}
	const year = shownYear(rows, view.dateField, view.year ?? null)
	if (year === null) {
		return null
	}
	const sums = new Array(12).fill(0)
	for (const row of rows || []) {
		const date = toDate(row?.[view.dateField])
		const amount = amountOf(row?.[view.valueField])
		if (!date || amount === null || date.getFullYear() !== year) {
			continue
		}
		sums[date.getMonth()] += amount
	}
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
 * @param {string} locale The page language.
 * @param {string} currency The currency code, EUR by default.
 * @return {string} The amount.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
export function moneyText(value, locale, currency = 'EUR') {
	return new Intl.NumberFormat(dateLocale(locale), {
		style: 'currency',
		currency: currency || 'EUR',
	}).format(value)
}
