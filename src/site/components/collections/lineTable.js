// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A detail field that holds a list of lines (an invoice's lines) reads as a
// table with its totals under it, not as one run of comma-joined values
// (board zuidwaard/PtInvoices: Omschrijving, Aantal, Prijs, Bedrag, then
// Subtotaal, Btw, Totaal). The app asks for it in the field's config:
// `fieldConfigs.<field> = {format: 'lines', columns: [...], totals: [...]}`.
//
// Imports plain modules only, so tests/site-line-table.spec.mjs runs it as node.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-a-table-of-lines-with-totals

import { fieldConfigOf, formatCell } from './cells.js'

/** The render kinds a line cell or a total may ask for. */
const RENDERS = new Set(['text', 'number', 'currency', 'date'])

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
	if (render === 'number' && typeof value === 'number') {
		return Number.isFinite(value) ? value.toLocaleString(context.locale) : ''
	}
	return formatCell(value, render === 'number' ? 'text' : render, context)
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
 * @return {{field: string, label: string, columns: Array<object>, rows: Array<Array<string>>, totals: Array<{label: string, text: string, emphasis: boolean}>}|null}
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
			cellText(line[column.field], column.render, context),
		),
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
