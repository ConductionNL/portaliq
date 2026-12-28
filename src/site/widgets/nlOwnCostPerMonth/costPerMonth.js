// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the cost-per-month block draws (client-support-contract task 7,
// REQ-CSP-007): the visitor's invoices summed per calendar month of one
// year, as bars with a table alternative. Pure functions: the rows come
// from the shell's subject-scoped read, and a row without a usable date or
// amount is left out rather than guessed.

/**
 * A row's amount as a number, or null when it holds none.
 *
 * @param {unknown} value The raw field value (number or numeric string).
 * @return {number|null} The amount.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
function amountOf(value) {
	const amount = typeof value === 'string' ? Number(value.trim()) : value
	return typeof amount === 'number' && Number.isFinite(amount) ? amount : null
}

/**
 * The year and month (0 to 11) a date string falls in, read as written.
 *
 * @param {unknown} value An ISO date or date-time.
 * @return {{year: number, month: number}|null} The month, or null.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
function monthOf(value) {
	const match = /^(\d{4})-(\d{2})/.exec(String(value ?? ''))
	if (!match) {
		return null
	}
	const month = Number(match[2]) - 1
	return month >= 0 && month <= 11 ? { year: Number(match[1]), month } : null
}

/**
 * The years the rows span, newest first.
 *
 * @param {Array<object>|null} rows The invoice rows.
 * @param {string} dateField The row field holding the invoice date.
 * @return {Array<number>} The years.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
export function invoiceYears(rows, dateField) {
	const years = new Set()
	for (const row of Array.isArray(rows) ? rows : []) {
		const found = monthOf(row?.[dateField])
		if (found) {
			years.add(found.year)
		}
	}
	return [...years].sort((a, b) => b - a)
}

/**
 * The month and amount of one invoice row when it falls in the year, null when
 * it falls in another year or has no usable date or amount.
 *
 * @param {object} row One invoice row.
 * @param {{dateField: string, amountField: string, year: number}} options The fields and the year.
 * @return {{month: number, amount: number}|null} The row's month and amount.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
function invoiceInYear(row, { dateField, amountField, year }) {
	const found = monthOf(row?.[dateField])
	const amount = amountOf(row?.[amountField])
	return found && found.year === year && amount !== null
		? { month: found.month, amount }
		: null
}

/**
 * The invoices of one year summed per month.
 *
 * @param {Array<object>|null} rows The invoice rows.
 * @param {{dateField: string, amountField: string, year: number}} options The fields and the year.
 * @return {{months: Array<{month: number, total: number, count: number}>, total: number}} Twelve months, January first, and the year's total.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
export function costPerMonth(rows, options) {
	const months = Array.from({ length: 12 }, (_, month) => ({
		month,
		total: 0,
		count: 0,
	}))
	for (const row of Array.isArray(rows) ? rows : []) {
		const found = invoiceInYear(row, options)
		if (found) {
			months[found.month].total += found.amount
			months[found.month].count += 1
		}
	}
	return roundedMonths(months)
}

/**
 * The months with their totals rounded to cents, and the year's total.
 *
 * @param {Array<{month: number, total: number, count: number}>} months The summed months.
 * @return {{months: Array<{month: number, total: number, count: number}>, total: number}} The months and the year's total.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007
 */
function roundedMonths(months) {
	const cents = (value) => Math.round(value * 100) / 100
	const rounded = months.map((entry) => ({ ...entry, total: cents(entry.total) }))
	return {
		months: rounded,
		total: cents(rounded.reduce((sum, entry) => sum + entry.total, 0)),
	}
}
