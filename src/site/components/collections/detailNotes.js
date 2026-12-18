// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The notes a collection declares under one record's card (`detailNotes`):
// each a heading and a sentence with `{field}` or `{field:render}` places that
// the record fills, shown only when its `where` holds and every place has a
// value. Board zuidwaard/PtInvoices closes an open invoice's card with "Liever
// zelf overmaken? Maak € 185,00 over naar NL12 BANK 0123 4567 89 op naam van
// Zuidwaard Installatietechniek B.V., onder vermelding van 2026-0944."
//
// Imports plain modules only, so tests/detail-notes.spec.mjs runs it as node.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-close-a-records-card-with-notes

import { formatCell } from './cells.js'

/** A place in a note's text: `{field}` or `{field:render}`. */
const PLACE = /\{([A-Za-z0-9_.@-]{1,100})(?::([a-z]+))?\}/g

/**
 * An account number in groups of four, as a bank and a reader write it.
 *
 * @param {unknown} value The account number.
 * @return {string}
 */
function ibanText(value) {
	const compact = String(value).replace(/\s+/g, '').toUpperCase()
	return compact.match(/.{1,4}/g)?.join(' ') ?? ''
}

/** The renders that go through the cell formatter. */
const FORMATTED_RENDERS = ['currency', 'date']

/**
 * Whether a record's value is missing.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for null, undefined or ''.
 */
function isBlank(value) {
	return value === null || value === undefined || value === ''
}

/**
 * The text of one place, in the language's notation.
 *
 * @param {unknown} value The record's value.
 * @param {string|undefined} render How to write it.
 * @param {{locale: string, t: (key: string) => string}} context How to write it.
 * @return {string}
 */
function placeText(value, render, context) {
	if (isBlank(value)) {
		return ''
	}
	if (render === 'iban') {
		return ibanText(value)
	}
	if (FORMATTED_RENDERS.includes(render)) {
		return formatCell(value, render, context)
	}
	return typeof value === 'object' ? '' : String(value)
}

/**
 * Whether a record counts for a note's `where`.
 *
 * @param {object} row The record.
 * @param {{field: string, values: Array<string>}|undefined} where The condition.
 * @return {boolean}
 */
function holds(row, where) {
	if (!where || typeof where.field !== 'string' || !Array.isArray(where.values)) {
		return true
	}
	return where.values.includes(String(row?.[where.field] ?? ''))
}

/**
 * A note's text with its places filled, or '' when a place has no value.
 *
 * @param {string} text The declared text.
 * @param {object} row The record.
 * @param {{locale: string, t: (key: string) => string}} context How to write it.
 * @return {string}
 */
export function filled(text, row, context) {
	let missing = false
	const out = text.replace(PLACE, (_, field, render) => {
		const value = placeText(row?.[field], render, context)
		if (value === '') {
			missing = true
		}
		return value
	})
	return missing ? '' : out
}

/**
 * The notes under one record's card: the declared ones whose condition holds
 * and whose places the record fills.
 *
 * @param {object} collection The collection.
 * @param {object|null} row The record.
 * @param {{locale: string, t: (key: string) => string}} context How to write it.
 * @return {Array<{label: string, text: string}>}
 */
export function detailNotes(collection, row, context) {
	const notes = Array.isArray(collection?.detailNotes)
		? collection.detailNotes
		: []
	if (!row) {
		return []
	}
	return notes
		.filter(
			(note) =>
				note
				&& typeof note.textTemplate === 'string'
				&& holds(row, note.where),
		)
		.map((note) => ({
			label: typeof note.label === 'string' ? note.label : '',
			text: filled(note.textTemplate, row, context),
		}))
		.filter((note) => note.text !== '')
}
