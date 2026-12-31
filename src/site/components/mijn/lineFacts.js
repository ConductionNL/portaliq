// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Facts the greeting line takes from the client's own rows (board
// commonground/PtStart: "DAWO van Gemeente Noorderwaard ·
// noorderwaard.commonground.nu · pakket Gemeente · laatste controle 09.12
// uur"). A portal declares `greetingLineFacts`: per placeholder name a
// `source` (a key figure's) and the `field` of the first row to say, with an
// optional `format` (`time`). A part of the line between " · " whose row fact
// has no value is left out, so the line never shows a hole; a session fact
// that is missing still leaves the whole line out. Plain functions, so node
// tests them.
//
// @spec openspec/changes/archive/2026-12-26-greeting-line-row-facts/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-line-may-say-facts-from-the-clients-rows
import { sourceOf } from './figures.js'

/** The most row facts one line declares. */
const MAX_FACTS = 4

/** The separator between the parts of a greeting line. */
const PART = ' · '

/** A placeholder name. */
const NAME = /^[A-Za-z][A-Za-z0-9_]{0,63}$/

/**
 * A portal's `greetingLineFacts`, well formed: per name a source, a field and
 * a format.
 *
 * @param {unknown} declared The portal's `greetingLineFacts`.
 * @return {Object<string, {source: object, field: string, format: string}>} The facts.
 * @spec openspec/changes/archive/2026-12-26-greeting-line-row-facts/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-line-may-say-facts-from-the-clients-rows
 */
export function lineFactsIn(declared) {
	const out = {}
	for (const [name, fact] of entriesOf(declared)) {
		const one = factIn(name, fact)
		if (one) {
			out[name] = one
		}
	}
	return out
}

/**
 * @param {unknown} declared The portal's `greetingLineFacts`.
 * @return {Array<[string, unknown]>} Its first entries, none for anything but an object.
 */
function entriesOf(declared) {
	const isMap =
		declared !== null && typeof declared === 'object' && !Array.isArray(declared)
	return isMap ? Object.entries(declared).slice(0, MAX_FACTS) : []
}

/**
 * @param {unknown} fact A fact's declaration.
 * @return {string} Its field, '' without one.
 */
function fieldOf(fact) {
	return typeof fact?.field === 'string' ? fact.field.trim() : ''
}

/**
 * @param {string} name The placeholder name.
 * @param {unknown} fact Its declaration.
 * @return {{source: object, field: string, format: string}|null} The fact, or null.
 */
function factIn(name, fact) {
	const source = NAME.test(name) ? sourceOf(fact?.source) : null
	const field = fieldOf(fact)
	if (!source || field === '') {
		return null
	}
	return { source, field, format: fact.format === 'time' ? 'time' : '' }
}

/**
 * The value of each row fact: its field in the first row that has one,
 * formatted; '' while the rows are unknown, could not be read or have none.
 *
 * @param {Object<string, object>} facts The facts from {@link lineFactsIn}.
 * @param {{rowsBySource: object, locale?: string, timeZone?: string}} context Rows per `app:collection`, the page language and the time zone.
 * @return {Object<string, string>} The values per name.
 * @spec openspec/changes/archive/2026-12-26-greeting-line-row-facts/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-line-may-say-facts-from-the-clients-rows
 */
export function lineFactValues(facts, context) {
	const out = {}
	for (const [name, fact] of Object.entries(facts)) {
		out[name] = factValue(fact, context)
	}
	return out
}

/**
 * One row fact's value: its field in the first row that has one, formatted.
 *
 * @param {{source: object, field: string, format: string}} fact The fact.
 * @param {{rowsBySource: object, locale?: string, timeZone?: string}} context Rows per `app:collection`, the page language and the time zone.
 * @return {string} The value, '' while the rows are unknown or have none.
 */
function factValue(fact, context) {
	const { app, collection } = fact.source
	const rows = (context.rowsBySource || {})[`${app}:${collection}`]
	const row = Array.isArray(rows)
		? rows.find((one) => valueIn(one, fact.field) !== '')
		: null
	return row
		? formatted(valueIn(row, fact.field), { ...context, format: fact.format })
		: ''
}

/**
 * @param {object} row A row.
 * @param {string} field A field, dotted for a nested one.
 * @return {string} Its value as text, '' when it has none.
 */
function valueIn(row, field) {
	const value = field
		.split('.')
		.reduce(
			(at, step) => (at && typeof at === 'object' ? at[step] : undefined),
			row,
		)
	return value === null || value === undefined || typeof value === 'object'
		? ''
		: String(value).trim()
}

/**
 * A value as the line says it: a `time` as hours and minutes ("09.12" in
 * Dutch), anything else as it is.
 *
 * @param {string} value The value.
 * @param {{format: string, locale?: string, timeZone?: string}} context The fact's format, the page language and the time zone.
 * @return {string} The text, '' for a time that is no date.
 */
function formatted(value, context) {
	return context.format === 'time' ? timeOf(value, context) : value
}

/**
 * A time as hours and minutes in the page language ("09.12" in Dutch).
 *
 * @param {string} value The value.
 * @param {{locale?: string, timeZone?: string}} context The page language and the time zone.
 * @return {string} The time, '' for a value that is no date.
 */
function timeOf(value, { locale = 'nl', timeZone = undefined }) {
	const at = new Date(value)
	if (Number.isNaN(at.getTime())) {
		return ''
	}
	const time = new Intl.DateTimeFormat(locale, {
		hour: '2-digit',
		minute: '2-digit',
		hour12: false,
		timeZone,
	}).format(at)
	return String(locale).split('-')[0] === 'nl' ? time.replace(':', '.') : time
}

/**
 * The greeting line with its row facts filled in: each part between " · "
 * that names a row fact without a value is left out.
 *
 * @param {string} line The line, its session facts already filled in.
 * @param {Object<string, string>} values The row facts' values, from {@link lineFactValues}.
 * @return {string} The line, '' when no part is left.
 * @spec openspec/changes/archive/2026-12-26-greeting-line-row-facts/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-line-may-say-facts-from-the-clients-rows
 */
export function lineWithRowFacts(line, values) {
	return String(line ?? '')
		.split(PART)
		.map((part) => partWith(part, values))
		.filter((part) => part !== '')
		.join(PART)
}

/**
 * @param {string} part One part of the line.
 * @param {Object<string, string>} values The row facts' values.
 * @return {string} The part filled in, '' when one of its row facts has no value.
 */
function partWith(part, values) {
	let missing = false
	const filled = part.replace(/\{([A-Za-z][A-Za-z0-9_]*)\}/g, (match, name) => {
		if (!Object.hasOwn(values, name)) {
			return match
		}
		missing = missing || values[name] === ''
		return values[name]
	})
	return missing ? '' : filled.trim()
}
