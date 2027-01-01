// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// THE PACKAGE CALCULATOR'S RULES (client-plan-order task 1, REQ-CPO-001).
//
// The catalogue rows come from the owning app's public index; each row's
// cells say `kind` (plan or option), `id`, `label` and `cents` (a whole
// number: per user per month for a plan, per month for an option), and may
// say `yearlyCents`, the price per year from the price list (Q5, decided
// 17 Dec 2026: a price per term, the discount is data). The sum
// mirrors lib/Service/PlanQuote.php; nothing is guessed: an unknown package or
// option gives no quote. Imports nothing, so tests run it in node.
//
// @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001

/**
 * The catalogue the rows describe; rows without an id or a whole price are skipped.
 *
 * @param {Array<object>|null} items The public index items.
 * @return {{plans: Record<string, object>, options: Record<string, object>}} The catalogue.
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
 */
export function catalogueOf(items) {
	const catalogue = { plans: {}, options: {} }
	for (const item of Array.isArray(items) ? items : []) {
		const row = rowOf(item)
		if (row !== null) {
			catalogue[row.kind][row.id] = row.entry
		}
	}
	return catalogue
}

/**
 * The cells of an item: its own cells, completed from the fields at the top
 * of the item (the catalogue kind passes them there).
 *
 * @param {object} item The public index item.
 * @return {Record<string, *>} The cells.
 */
function cellsOf(item) {
	const cells = { ...(item?.cells || {}) }
	for (const key of ['id', 'kind', 'label', 'cents', 'yearlyCents', 'unit']) {
		cells[key] = cells[key] ?? item?.[key]
	}
	cells.label = cells.label ?? item?.title
	return cells
}

/**
 * A whole non-negative amount, or null.
 *
 * @param {*} value The declared amount.
 * @return {number|null} The amount in cents.
 */
function wholeCents(value) {
	if (value === undefined || value === null || value === '') {
		return null
	}
	const cents = Number(value)
	return Number.isInteger(cents) && cents >= 0 ? cents : null
}

/**
 * One item as a catalogue row, or null when it has no id, kind or whole price.
 *
 * @param {object} item The public index item.
 * @return {{kind: string, id: string, entry: object}|null} The row.
 */
function rowOf(item) {
	const cells = cellsOf(item)
	const id = String(cells.id ?? '').trim()
	const cents = wholeCents(cells.cents)
	const kind = { option: 'options', plan: 'plans' }[cells.kind]
	if (id === '' || kind === undefined || cents === null) {
		return null
	}
	const entry = { id, label: String(cells.label ?? id), cents }
	const yearly = wholeCents(cells.yearlyCents)
	if (yearly !== null) {
		entry.yearlyCents = yearly
	}
	if (cells.unit === 'flat') {
		entry.flat = true
	}
	return { kind, id, entry }
}

/**
 * Whether the catalogue can price anything at all.
 *
 * @param {{plans: object}} catalogue The catalogue.
 * @return {boolean} True when at least one package has a price.
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
 */
export function hasPrices(catalogue) {
	return Object.keys(catalogue?.plans || {}).length > 0
}

/**
 * Whether the catalogue has a yearly price for at least one package, so the
 * calculator offers the yearly term.
 *
 * @param {{plans: object}} catalogue The catalogue.
 * @return {boolean} True when a package has a yearly price.
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
 */
export function hasYearly(catalogue) {
	return Object.values(catalogue?.plans || {}).some((plan) => Number.isInteger(plan.yearlyCents))
}

/**
 * The price of one catalogue row for a term, or null when the row has none.
 *
 * @param {object} row The catalogue row.
 * @param {string} term `month` or `year`.
 * @return {number|null} The price in whole cents.
 */
function priceFor(row, term) {
	const cents = term === 'year' ? row.yearlyCents : row.cents
	return Number.isInteger(cents) ? cents : null
}

/**
 * The quote of a choice: its lines, the sum for the term and the price per
 * user, or null when the choice cannot be priced. The yearly term prices
 * only what has a yearly price; a line without one gives no quote.
 *
 * @param {{plans: object, options: object}} catalogue The catalogue.
 * @param {{plan: string, users: number, options: Array<string>, term?: string}} choice The choice; term `month` (default) or `year`.
 * @return {{lines: Array<{id: string, label: string, cents: number}>, term: string, totalCents: number, monthlyCents?: number, yearlyCents?: number, perUserCents: number}|null} The quote.
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
 */
export function quoteOf(catalogue, choice) {
	const users = Math.trunc(Number(choice?.users))
	const term = choice?.term === 'year' ? 'year' : 'month'
	const lines = linesOf(catalogue, choice, users, term)
	if (lines === null) {
		return null
	}
	const totalCents = lines.reduce((sum, line) => sum + line.cents, 0)
	const quote = { lines, term, totalCents, perUserCents: Math.round(totalCents / users) }
	quote[term === 'year' ? 'yearlyCents' : 'monthlyCents'] = totalCents
	return quote
}

/**
 * The priced lines of a choice, or null when any of them has no price.
 *
 * @param {{plans: object, options: object}} catalogue The catalogue.
 * @param {{plan: string, options: Array<string>}} choice The choice.
 * @param {number} users The number of users.
 * @param {string} term `month` or `year`.
 * @return {Array<{id: string, label: string, cents: number}>|null} The lines.
 */
function linesOf(catalogue, choice, users, term) {
	const plan = catalogue?.plans?.[String(choice?.plan ?? '')]
	const planCents = plan ? priceFor(plan, term) : null
	if (planCents === null || !(users >= 1)) {
		return null
	}
	const lines = [{ id: plan.id, label: plan.label, cents: plan.flat === true ? planCents : planCents * users }]
	for (const id of Array.isArray(choice.options) ? choice.options : []) {
		const option = catalogue.options?.[String(id)]
		const cents = option ? priceFor(option, term) : null
		if (cents === null) {
			return null
		}
		lines.push({ id: option.id, label: option.label, cents })
	}
	return lines
}

/**
 * An amount in whole cents as euros in the page language.
 *
 * @param {number} cents The amount.
 * @param {string} locale The page language.
 * @return {string} For example "€ 1.340,00".
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
 */
export function euros(cents, locale = 'nl') {
	return new Intl.NumberFormat(locale === 'en' ? 'en-NL' : locale, {
		style: 'currency',
		currency: 'EUR',
	}).format(cents / 100)
}

const WORDS = {
	nl: {
		plan: 'Pakket',
		users: 'Aantal gebruikers',
		options: 'Opties',
		sum: 'Totaal per maand, zonder btw',
		sumYear: 'Totaal per jaar, zonder btw',
		term: 'Betalen',
		termMonth: 'Per maand',
		termYear: 'Per jaar',
		noYearly: 'Voor deze keuze is geen jaarprijs bekend.',
		perUser: 'Per gebruiker',
		absent: 'De prijzen zijn nu niet te tonen.',
		unpriced: 'Voor deze keuze is geen prijs bekend.',
	},
	en: {
		plan: 'Package',
		users: 'Number of users',
		options: 'Options',
		sum: 'Total per month, without VAT',
		sumYear: 'Total per year, without VAT',
		term: 'Pay',
		termMonth: 'Per month',
		termYear: 'Per year',
		noYearly: 'No yearly price is known for this choice.',
		perUser: 'Per user',
		absent: 'Prices cannot be shown right now.',
		unpriced: 'No price is known for this choice.',
	},
}

/**
 * A word of the calculator in the page language; English when the language has none.
 *
 * @param {string} locale The page language.
 * @param {string} key The word.
 * @return {string} The word.
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001
 */
export function word(locale, key) {
	return (WORDS[locale] || WORDS.en)[key] || WORDS.en[key] || key
}
