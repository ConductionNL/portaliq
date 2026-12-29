/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

/**
 * The words of a collection table's foot line (blockLayout `foot`, board
 * commonground/PtInvoices "7 van 10 facturen", "Totaal: € 12.920,00"): the
 * sentence with `{count}` (the rows the table shows, after its limit) and
 * `{all}` (the rows it holds for its tab, search and filters) filled, and the
 * total of the sum field over those held rows as an amount in euros. A part without words
 * or without a number to add is empty, so the line never shows a guess.
 * `{year}` in the sentence or the total's label is the year of the newest
 * value of the foot's `yearField` ("7 van 10 facturen in 2026", "Totaal 2026").
 *
 * @param {{sentence: string, sumLabel: string, sumField: string, yearField?: string}|null} foot The block's foot (footIn).
 * @param {{shown: Array<object>, all: Array<object>, locale: string}} rows The rows shown, the rows held and the page language.
 * @return {{sentence: string, sumLabel: string, total: string}} The parts of the line: the sentence, the total's label and the total.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
 * @spec openspec/changes/archive/2026-12-26-foot-line-year/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-name-the-year-of-its-rows
 */
export function footLine(foot, { shown, all, locale }) {
	if (!(foot instanceof Object)) {
		return { sentence: '', sumLabel: '', total: '' }
	}
	const held = listOf(all)
	const counts = countsOf(foot, { shown, held })
	const total = totalOf(foot, { rows: held, locale })
	return {
		sentence: filled(String(foot.sentence ?? ''), counts),
		sumLabel: total === '' ? '' : filled(String(foot.sumLabel ?? ''), counts),
		total,
	}
}

/**
 * The year download a foot offers under its table (client-support-contract,
 * "The year in one download"): the year of the held rows' newest
 * `yearField` value and the foot's `download` words with `{year}` filled, or
 * null when the foot offers none or no row gives a year.
 *
 * @param {{download?: string, yearField?: string}|null} foot The block's foot (footIn).
 * @param {{all: Array<object>}} rows The rows the table holds.
 * @return {{label: string, year: string}|null} The download.
 * @spec openspec/changes/client-support-contract/tasks.md#task-7
 */
export function footDownload(foot, { all }) {
	if (
		!(foot instanceof Object)
		|| typeof foot.download !== 'string'
		|| foot.download === ''
	) {
		return null
	}
	const year = yearOf(foot, listOf(all))
	if (year === '') {
		return null
	}
	return { label: foot.download.split('{year}').join(year), year }
}

/**
 * The numbers a foot's words name: the rows shown, the rows held and their year.
 *
 * @param {{yearField?: string}} foot The block's foot.
 * @param {{shown: unknown, held: Array<object>}} rows The rows shown and the rows held.
 * @return {{count: number, all: number, year: string}} The numbers.
 */
function countsOf(foot, { shown, held }) {
	return {
		count: listOf(shown).length,
		all: held.length,
		year: yearOf(foot, held),
	}
}

/**
 * The year the held rows belong to, for `{year}`: the year of the newest
 * value of the foot's year field (a date such as "2026-03-01"), else ''.
 *
 * @param {{yearField?: string}} foot The block's foot.
 * @param {Array<object>} rows The held rows.
 * @return {string} Such as "2026", or ''.
 * @spec openspec/changes/archive/2026-12-26-foot-line-year/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-name-the-year-of-its-rows
 */
function yearOf(foot, rows) {
	if (typeof foot.yearField !== 'string' || foot.yearField === '') {
		return ''
	}
	const years = rows
		.map((row) => /^(\d{4})-\d{2}/.exec(String(row?.[foot.yearField] ?? '')))
		.filter((match) => match !== null)
		.map((match) => match[1])
	return years.length === 0 ? '' : years.sort()[years.length - 1]
}

/**
 * A list, or an empty one.
 *
 * @param {unknown} rows The rows.
 * @return {Array<object>} The rows.
 */
function listOf(rows) {
	return Array.isArray(rows) ? rows : []
}

/**
 * A sentence with `{count}`, `{all}` and `{year}` filled. Words that ask for
 * a year no row gives are left out whole, so they never read "facturen in".
 *
 * @param {string} sentence The sentence.
 * @param {{count: number, all: number, year: string}} counts The numbers.
 * @return {string} The sentence, or ''.
 */
function filled(sentence, counts) {
	if (sentence.includes('{year}') && counts.year === '') {
		return ''
	}
	return sentence
		.split('{year}')
		.join(counts.year)
		.split('{count}')
		.join(String(counts.count))
		.split('{all}')
		.join(String(counts.all))
}

/**
 * Whether a value reads as a number to add up.
 *
 * @param {unknown} value The value.
 * @return {boolean}
 */
function addable(value) {
	return value !== null && value !== '' && Number.isFinite(Number(value))
}

/**
 * The sum field's total over the rows: '' without a sum field or without
 * one row whose value is a number.
 *
 * @param {{sumField: string}} foot The block's foot.
 * @param {{rows: Array<object>, locale: string}} part The rows and the page language.
 * @return {string} Such as "€ 12.920,00".
 */
function totalOf(foot, { rows, locale }) {
	const values = foot.sumField
		? rows.map((row) => row?.[foot.sumField]).filter(addable)
		: []
	if (values.length === 0) {
		return ''
	}
	// Cents, so 0.1 + 0.2 adds up to 0,30 and not 0,30000000000000004.
	const cents = values.reduce(
		(sum, value) => sum + Math.round(Number(value) * 100),
		0,
	)
	return euros(cents / 100, locale)
}

/**
 * An amount in euros in the page language.
 *
 * @param {number} amount The amount.
 * @param {string} locale The page language.
 * @return {string} The amount, such as "€ 12.920,00".
 */
function euros(amount, locale) {
	try {
		return new Intl.NumberFormat(locale || 'nl', {
			style: 'currency',
			currency: 'EUR',
		}).format(amount)
	} catch {
		return amount.toFixed(2)
	}
}

/**
 * The collection a table draws, without its own sums when the table's foot
 * line adds up a field itself: the foot's total stands for them, so a total is
 * said once (board commonground/PtInvoices has only "Totaal: € 12.920,00"
 * under the invoices, no "Betaald tot nu toe" lines).
 *
 * @param {object} collection The collection as the table would draw it.
 * @param {{sumField?: string}|null} foot The block's foot (footIn).
 * @return {object} The collection, without `sums` when the foot has a sum field.
 * @spec openspec/changes/archive/2026-12-26-foot-total-said-once/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-with-a-total-stands-for-the-collections-own-sums
 */
export function withoutSumsTheFootSays(collection, foot) {
	if (!(collection instanceof Object) || !(foot instanceof Object)) {
		return collection
	}
	if (
		typeof foot.sumField !== 'string'
		|| foot.sumField === ''
		|| !('sums' in collection)
	) {
		return collection
	}
	const rest = { ...collection }
	delete rest.sums
	return rest
}
