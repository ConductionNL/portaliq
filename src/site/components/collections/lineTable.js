// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A detail field that holds a list of lines (an invoice's lines) reads as a
// table with its totals under it, not as one run of comma-joined values
// (board zuidwaard/PtInvoices: Omschrijving, Aantal, Prijs, Bedrag, then
// Subtotaal, Btw, Totaal). The app asks for it in the field's config:
// `fieldConfigs.<field> = {format: 'lines', columns: [...], totals: [...]}`.
//
// A column may read as a status chip (`render: 'chip'`): its value in the
// column's words (`valueLabels`) with a tone (`tones`), board conduction/PtHome
// 'Je omgeving' (an app's version, then 'Aan' in green).
//
// Imports plain modules only, so tests/site-line-table.spec.mjs runs it as node.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-a-table-of-lines-with-totals

import { fieldConfigOf, formatCell } from './cells.js'

/** The render kinds a line cell or a total may ask for. */
const RENDERS = new Set(['text', 'number', 'currency', 'date', 'chip'])

/** The tones a chip may take; anything else is neutral. */
const TONES = new Set(['neutral', 'success', 'warning', 'error', 'info'])

/**
 * Whether a field's config asks for a table of lines.
 *
 * @param {object} config The field's config.
 * @return {boolean}
 */
export function isLineField(config) {
	return config?.format === 'lines' && Array.isArray(config.columns)
}

/**
 * The render kind of a declared column or total; text for anything unknown.
 *
 * @param {unknown} render The declared kind.
 * @return {string}
 */
function renderOf(render) {
	return typeof render === 'string' && RENDERS.has(render) ? render : 'text'
}

/**
 * The text of one cell. A number reads in the language's notation.
 *
 * @param {unknown} value The value.
 * @param {string} render The render kind.
 * @param {{locale: string, t: (key: string) => string}} context How to write it.
 * @return {string}
 */
function cellText(value, render, context) {
	if (render === 'chip') {
		return chipText(value, context.column)
	}
	if (render === 'number' && typeof value === 'number') {
		return Number.isFinite(value) ? value.toLocaleString(context.locale) : ''
	}
	return formatCell(value, render === 'number' ? 'text' : render, context)
}

/**
 * @param {unknown} value A value.
 * @return {string} Its key in a column's maps: a string, number or boolean as text, else ''.
 */
function keyOf(value) {
	return ['string', 'number', 'boolean'].includes(typeof value)
		? String(value)
		: ''
}

/**
 * A chip cell's text: the column's word for the value, else the value itself.
 *
 * @param {unknown} value The value.
 * @param {object} [column] The column, for its value labels.
 * @return {string}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-line-column-may-read-as-a-status-chip
 */
function chipText(value, column) {
	const key = keyOf(value)
	const word = column?.valueLabels?.[key]
	return typeof word === 'string' && word !== '' ? word : key
}

/**
 * A chip cell's tone from the column's `tones`, or '' when the cell is no
 * chip or has no text.
 *
 * @param {unknown} value The value.
 * @param {object} column The column.
 * @return {string} The tone, neutral for one the column does not name.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-line-column-may-read-as-a-status-chip
 */
function chipTone(value, column) {
	if (column.render !== 'chip' || chipText(value, column) === '') {
		return ''
	}
	const tone = column.tones?.[keyOf(value)]
	return TONES.has(tone) ? tone : 'neutral'
}

/**
 * @param {unknown} map A declared map.
 * @return {object} The map's string values by key, {} for anything else.
 */
function wordsMap(map) {
	if (!map || typeof map !== 'object' || Array.isArray(map)) {
		return {}
	}
	return Object.fromEntries(
		Object.entries(map).filter(([, word]) => typeof word === 'string'),
	)
}

/**
 * The declared columns that name a field.
 *
 * @param {object} config The field's config.
 * @return {Array<{field: string, label: string, render: string}>}
 */
function columnsOf(config) {
	return config.columns
		.filter((c) => c && typeof c.field === 'string' && c.field !== '')
		.map((c) => ({
			field: c.field,
			label: typeof c.label === 'string' ? c.label : '',
			render: renderOf(c.render),
			...(renderOf(c.render) === 'chip'
				? { valueLabels: wordsMap(c.valueLabels), tones: wordsMap(c.tones) }
				: {}),
		}))
}

/**
 * The table one record's line field reads as: the columns with their labels,
 * one row of texts per line, and the totals that have a value in the record.
 * Null when the record holds no lines.
 *
 * @param {object} collection The collection.
 * @param {string} field The line field.
 * @param {object} row The record.
 * @param {{locale: string, t: (key: string) => string}} context How to write it.
 * @return {{field: string, label: string, columns: Array<object>, rows: Array<Array<string>>, tones: Array<Array<string>>, totals: Array<{label: string, text: string, emphasis: boolean}>}|null}
 */
export function lineTable(collection, field, row, context) {
	const config = fieldConfigOf(collection, field)
	if (!isLineField(config)) {
		return null
	}
	const lines = Array.isArray(row?.[field])
		? row[field].filter((line) => line && typeof line === 'object')
		: []
	if (lines.length === 0) {
		return null
	}
	const columns = columnsOf(config)
	const rows = lines.map((line) =>
		columns.map((column) =>
			cellText(line[column.field], column.render, { ...context, column }),
		),
	)
	// One tone per cell, '' where the cell is no chip, so `rows` stays text.
	const tones = lines.map((line) =>
		columns.map((column) => chipTone(line[column.field], column)),
	)
	const totals = (Array.isArray(config.totals) ? config.totals : [])
		.filter((total) => total && typeof total.field === 'string')
		.map((total) => ({
			label: typeof total.label === 'string' ? total.label : '',
			text: cellText(
				row[total.field],
				renderOf(total.render || 'currency'),
				context,
			),
			emphasis: total.emphasis === true,
		}))
		.filter((total) => total.text !== '')
	return {
		field,
		label: typeof config.label === 'string' ? config.label : '',
		columns,
		rows,
		tones,
		totals,
	}
}

/**
 * Whether a detail field is a line field, so the facts leave it to its table.
 *
 * @param {object} collection The collection.
 * @param {string} field The field.
 * @return {boolean}
 */
export function isLineFieldOf(collection, field) {
	return isLineField(fieldConfigOf(collection, field))
}
