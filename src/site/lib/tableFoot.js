/**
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
 *
 * @param {{sentence: string, sumLabel: string, sumField: string}|null} foot The block's foot (footIn).
 * @param {{shown: Array<object>, all: Array<object>, locale: string}} rows The rows shown, the rows held and the page language.
 * @return {{sentence: string, sumLabel: string, total: string}} The parts of the line: the sentence, the total's label and the total.
 * @spec openspec/changes/table-foot-line/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
 */
export function footLine(foot, { shown, all, locale }) {
	if (!(foot instanceof Object)) {
		return { sentence: '', sumLabel: '', total: '' }
	}
	const held = listOf(all)
	const counts = { count: listOf(shown).length, all: held.length }
	const total = totalOf(foot, { rows: held, locale })
	return {
		sentence: filled(String(foot.sentence ?? ''), counts),
		sumLabel: total === '' ? '' : String(foot.sumLabel ?? ''),
		total,
	}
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
 * A sentence with `{count}` and `{all}` filled.
 *
 * @param {string} sentence The sentence.
 * @param {{count: number, all: number}} counts The numbers.
 * @return {string} The sentence.
 */
function filled(sentence, counts) {
	return sentence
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
 * @spec openspec/changes/foot-total-said-once/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-with-a-total-stands-for-the-collections-own-sums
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
