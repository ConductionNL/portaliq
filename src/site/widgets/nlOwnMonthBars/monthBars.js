/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The bars of the own month-bars block: the sum of one field of the visitor's
 * own rows per month of one year (board commonground/PtInvoices "Verbruik en
 * kosten per maand": the invoice amounts without VAT, January to December).
 *
 * @spec openspec/changes/own-month-bars/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-block-may-draw-the-sum-of-a-field-per-month-as-bars
 */

/**
 * @param {unknown} value A date as text or a Date.
 * @return {Date|null} The date, or null when it is none.
 * @spec openspec/changes/own-month-bars/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-block-may-draw-the-sum-of-a-field-per-month-as-bars
 */
function dateOf(value) {
	if (typeof value !== 'string' && !(value instanceof Date)) {
		return null
	}
	const date = new Date(value)
	return Number.isNaN(date.getTime()) ? null : date
}

/**
 * @param {unknown} value A number as number or text.
 * @return {number} The number, 0 when it is none.
 * @spec openspec/changes/own-month-bars/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-block-may-draw-the-sum-of-a-field-per-month-as-bars
 */
function numberOf(value) {
	const number =
		typeof value === 'string' ? Number(value.replace(',', '.')) : Number(value)
	return Number.isFinite(number) ? number : 0
}

/**
 * The year the bars cover: the year of the newest dated row, else this year.
 *
 * @param {Array<object>} rows The rows.
 * @param {string} dateField The field with each row's date.
 * @return {number} The year.
 * @spec openspec/changes/own-month-bars/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-block-may-draw-the-sum-of-a-field-per-month-as-bars
 */
export function barsYear(rows, dateField) {
	const years = (Array.isArray(rows) ? rows : [])
		.map((row) => dateOf(row?.[dateField]))
		.filter(Boolean)
		.map((date) => date.getUTCFullYear())
	return years.length > 0 ? Math.max(...years) : new Date().getUTCFullYear()
}

/**
 * The sum of `sumField` per month of `year`, January first.
 *
 * @param {Array<object>} rows The visitor's own rows.
 * @param {{dateField: string, sumField: string, year: number}} options Which fields and which year.
 * @return {Array<number>} Twelve sums.
 * @spec openspec/changes/own-month-bars/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-block-may-draw-the-sum-of-a-field-per-month-as-bars
 */
export function monthSums(rows, options) {
	const sums = new Array(12).fill(0)
	for (const row of Array.isArray(rows) ? rows : []) {
		const date = dateOf(row?.[options.dateField])
		if (date?.getUTCFullYear() === options.year) {
			sums[date.getUTCMonth()] += numberOf(row?.[options.sumField])
		}
	}
	return sums
}

/**
 * Twelve bars, January to December: the month's short name, its sum, the sum
 * as an amount ('–' for an empty month) and its height as a share of the
 * highest month.
 *
 * @param {Array<object>} rows The visitor's own rows.
 * @param {{dateField: string, sumField: string, year?: number, locale?: string, currency?: string}} options Which fields, which year, the page language and the currency.
 * @return {Array<{key: string, month: string, value: number, amount: string, share: number}>} The bars.
 * @spec openspec/changes/own-month-bars/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-block-may-draw-the-sum-of-a-field-per-month-as-bars
 */
export function monthBars(rows, options) {
	const year = options.year || barsYear(rows, options.dateField)
	const sums = monthSums(rows, { ...options, year })
	const highest = Math.max(...sums)
	const months = new Intl.DateTimeFormat(options.locale || 'nl', {
		month: 'short',
		timeZone: 'UTC',
	})
	const money = new Intl.NumberFormat(options.locale || 'nl', {
		style: 'currency',
		currency: options.currency || 'EUR',
		maximumFractionDigits: 0,
	})
	return sums.map((value, month) => ({
		key: `${year}-${String(month + 1).padStart(2, '0')}`,
		month: months.format(new Date(Date.UTC(year, month, 1))).replace('.', ''),
		value,
		amount: value === 0 ? '–' : money.format(value),
		share: highest > 0 ? value / highest : 0,
	}))
}
