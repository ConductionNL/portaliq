// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The state chip of a key figure, read from the figure's own rows (board
// conduction/PtHome: "Alles werkt" over the uptime, "Binnen afspraak" over
// the open tickets, "Open" over the invoices). A figure declares `stateWhen`,
// an ordered list of rules; the first rule whose test holds names the state
// and its tone. A rule tests the figure's number (`atLeast`, `atMost`) and/or
// whether some of its rows match (`some: {field, in}`, a dotted field reads
// inside an object such as `agreement.state`). A rule without a test always
// holds, so it ends the list as the fallback. Imports nothing, so node tests it.
//
// @spec openspec/changes/figure-state-from-data/specs/site-mijn-omgeving/spec.md#requirement-a-figure-names-its-state-from-its-own-rows

/** The tones a state chip may take; the chip's dot colour follows the tone. */
export const STATE_TONES = ['neutral', 'success', 'info', 'attention', 'warning']

/** The most rules one figure may declare. */
const MAX_RULES = 10

/**
 * @param {unknown} value A value.
 * @return {boolean} Whether it is an object that is not an array.
 */
function isPlainObject(value) {
	return Boolean(value) && typeof value === 'object' && !Array.isArray(value)
}

/**
 * @param {unknown} value A declared tone.
 * @return {string} The tone when it is known, else ''.
 */
export function toneOf(value) {
	return STATE_TONES.includes(value) ? value : ''
}

/**
 * @param {unknown} value A declared bound.
 * @return {number|null} The bound when it is a finite number, else null.
 */
function boundOf(value) {
	return typeof value === 'number' && Number.isFinite(value) ? value : null
}

/**
 * @param {unknown} some A declared `some` test.
 * @return {{field: string, in: Array<string>}|null} The test, or null when it is not one.
 */
function someOf(some) {
	if (
		!isPlainObject(some)
		|| typeof some.field !== 'string'
		|| some.field === ''
	) {
		return null
	}
	const values = Array.isArray(some.in) ? some.in.map((one) => String(one)) : []
	return values.length > 0 ? { field: some.field, in: values } : null
}

/**
 * The state in the page language: `states[locale]` (or its language), else `state`.
 *
 * @param {object} rule The declared rule.
 * @param {string} locale The page language.
 * @return {string} The state, or ''.
 */
function stateTextOf(rule, locale) {
	const lang = String(locale || '')
	const per = isPlainObject(rule.states) ? rule.states : {}
	const own = per[lang] ?? per[lang.split('-')[0]]
	if (typeof own === 'string' && own !== '') {
		return own
	}
	return typeof rule.state === 'string' ? rule.state : ''
}

/**
 * A figure's `stateWhen` in the page language: the rules that name a state,
 * at most ten, in order.
 *
 * @param {unknown} rules The figure's `stateWhen`.
 * @param {string} locale The page language.
 * @return {Array<{state: string, tone: string, atLeast: number|null, atMost: number|null, some: object|null}>} The rules.
 * @spec openspec/changes/figure-state-from-data/specs/site-mijn-omgeving/spec.md#requirement-a-figure-names-its-state-from-its-own-rows
 */
export function stateRulesIn(rules, locale) {
	return (Array.isArray(rules) ? rules : [])
		.filter(isPlainObject)
		.map((rule) => ({
			state: stateTextOf(rule, locale),
			tone: toneOf(rule.tone),
			atLeast: boundOf(rule.atLeast),
			atMost: boundOf(rule.atMost),
			some: someOf(rule.some),
		}))
		.filter((rule) => rule.state !== '')
		.slice(0, MAX_RULES)
}

/**
 * A field of a row, a dotted name reading inside objects (`agreement.state`).
 *
 * @param {object} row The row.
 * @param {string} field The field.
 * @return {unknown} The value, undefined when a step is missing.
 */
export function fieldIn(row, field) {
	return field
		.split('.')
		.reduce((at, step) => (isPlainObject(at) ? at[step] : undefined), row)
}

/**
 * The number behind a figure: how many rows match for a count, the sum or
 * mean of the field over them, the first row's field; null for a date
 * (`soonest`) or when there is no number.
 *
 * @param {object} source The figure's source.
 * @param {Array<object>} rows The rows that match the figure's `where`.
 * @return {number|null} The number.
 */
export function figureNumberOf(source, rows) {
	if (!source.field) {
		return rows.length
	}
	if (source.aggregate === 'soonest') {
		return null
	}
	const numbers = (source.aggregate ? rows : rows.slice(0, 1))
		.map((row) => Number(fieldIn(row, source.field)))
		.filter((one) => Number.isFinite(one))
	if (numbers.length === 0) {
		return null
	}
	const sum = numbers.reduce((total, one) => total + one, 0)
	return source.aggregate === 'mean' ? sum / numbers.length : sum
}

/**
 * Whether one rule holds for the figure's number and rows. A bound needs a
 * number; a rule without any test holds.
 *
 * @param {object} rule A rule from {@link stateRulesIn}.
 * @param {{number: number|null, rows: Array<object>}} reading The figure's number and matching rows.
 * @return {boolean} Whether the rule holds.
 */
function ruleHolds(rule, { number, rows }) {
	if (rule.atLeast !== null && (number === null || number < rule.atLeast)) {
		return false
	}
	if (rule.atMost !== null && (number === null || number > rule.atMost)) {
		return false
	}
	if (rule.some === null) {
		return true
	}
	const { field } = rule.some
	return rows.some((row) =>
		rule.some.in.includes(String(fieldIn(row, field) ?? '')),
	)
}

/**
 * The state the figure's rows name: the first rule that holds, or null when
 * none does (and the figure's own `state` stands).
 *
 * @param {Array<object>} rules The rules from {@link stateRulesIn}.
 * @param {{source: object, rows: Array<object>}} reading The figure's source and the rows that match its `where`.
 * @return {{state: string, tone: string}|null} The state and its tone.
 * @spec openspec/changes/figure-state-from-data/specs/site-mijn-omgeving/spec.md#requirement-a-figure-names-its-state-from-its-own-rows
 */
export function ruleStateOf(rules, { source, rows }) {
	if (
		!Array.isArray(rules)
		|| rules.length === 0
		|| !source
		|| !Array.isArray(rows)
	) {
		return null
	}
	const number = figureNumberOf(source, rows)
	const rule = rules.find((one) => ruleHolds(one, { number, rows }))
	return rule ? { state: rule.state, tone: rule.tone } : null
}
