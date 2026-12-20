/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

/**
 * The words of a collection table's foot line (blockLayout `foot`, board
 * commonground/PtInvoices): the sentence with `{count}` (the rows the table
 * shows) and `{all}` (every row it loaded) filled, and the total of the
 * sum field over the shown rows as an amount in euros. A part without words
 * or without a number to add is empty, so the line never shows a guess.
 *
 * @param {{sentence: string, sumLabel: string, sumField: string}|null} foot The block's foot (footIn).
 * @param {{shown: Array<object>, all: Array<object>, locale: string}} rows The shown rows, every loaded row and the page language.
 * @return {{sentence: string, sumLabel: string, total: string}} The parts of the line: the sentence, the total's label and the total.
 * @spec openspec/changes/table-foot-line/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
 */
export function footLine(foot, { shown, all, locale }) {
	if (!foot || typeof foot !== 'object') {
		return { sentence: '', sumLabel: '', total: '' }
	}
	const showing = Array.isArray(shown) ? shown : []
	const loaded = Array.isArray(all) ? all : []
	const sentence = String(foot.sentence || '')
		.split('{count}')
		.join(String(showing.length))
		.split('{all}')
		.join(String(loaded.length))
	const total = totalOf(foot, { rows: showing, locale })
	return {
		sentence,
		sumLabel: total === '' ? '' : String(foot.sumLabel || ''),
		total,
	}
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
	if (!foot.sumField) {
		return ''
	}
	const values = rows
		.map((row) => row?.[foot.sumField])
		.filter(
			(value) =>
				value !== null && value !== '' && Number.isFinite(Number(value)),
		)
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
