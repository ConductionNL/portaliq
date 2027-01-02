// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A detail field that holds a list of lines (an invoice's lines) reads as a
// table with its totals under it, not as one run of comma-joined values
// (board zuidwaard/PtInvoices: Omschrijving, Aantal, Prijs, Bedrag, then
// Subtotaal, Btw, Totaal). The app asks for it in the field's config:
// `fieldConfigs.<field> = {format: 'lines', columns: [...], totals: [...]}`.
//
// A column may read as a status chip (board conduction/PtHome 'Je omgeving':
// each app with its version and an 'Actief' chip): `render: 'chip'` with the
// words per value in `valueLabels` and the colour per value in `tones`
// (neutral, success, warning, error, info). A boolean reads by 'true'/'false'.
// A column may name its word for a line without a value in `emptyText` (board
// conduction/PtEnvironment: 'geen' under Beschikbaar when no newer release is out).
// A column may read as a link (board conduction/PtEnvironment: 'Details' under
// Actie): `render: 'link'` with `href`, the address with `{value}` standing for
// the line's value, and `text`, the word the link reads. A line without a value
// draws no link. Only an https address or a path on the portal's own host links.
//
// Imports plain modules only, so tests/site-line-table.spec.mjs runs it as node.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-a-table-of-lines-with-totals

import { fieldConfigOf, formatCell } from './cells.js'

/** The render kinds a line cell or a total may ask for. */
const RENDERS = new Set(['text', 'number', 'currency', 'date', 'chip', 'link'])

/** The tones a chip cell may take; the data badge's states. */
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
	if (render === 'number' && typeof value === 'number') {
		return Number.isFinite(value) ? value.toLocaleString(context.locale) : ''
	}
	return formatCell(value, render === 'number' ? 'text' : render, context)
}

/**
 * The key a value has in a chip column's `valueLabels` and `tones`: a string,
 * a number or a boolean as its text; '' for anything else.
 *
 * @param {unknown} value The value.
 * @return {string}
 */
function chipKey(value) {
	return ['string', 'number', 'boolean'].includes(typeof value)
		? String(value)
		: ''
}

/**
 * The tone of a chip: the declared tone for the value, else neutral.
 *
 * @param {unknown} value The value.
 * @param {Record<string, string>|undefined} tones The column's `tones`.
 * @return {string}
 */
function chipTone(value, tones) {
	const tone = tones?.[chipKey(value)]
	return TONES.has(tone) ? tone : 'neutral'
}

/**
 * How one line cell reads, for a context: a chip by its declared word for
 * the value (else the value; a boolean without a word reads empty), any
 * other render by its kind.
 *
 * @param {{locale: string, t: (key: string) => string}} context How to write it.
 * @return {(line: object, column: object) => string}
 */
function lineCell(context) {
	const plain = plainLineCell(context)
	return (line, column) =>
		emptyWord(line[column.field], column)
		|| (column.render === 'link'
			? linkWord(line[column.field], column)
			: plain(line, column))
}

/**
 * A column's word for a line without a value, or '' when there is none to say.
 *
 * @param {unknown} value The line's value.
 * @param {{emptyText?: string}} column The column.
 * @return {string}
 */
function emptyWord(value, column) {
	return isEmpty(value) ? column.emptyText || '' : ''
}

/**
 * The cell of a line that holds a value, as its column renders it.
 *
 * @param {{locale: string, t: (key: string) => string}} context How to write it.
 * @return {(line: object, column: object) => string}
 */
function plainLineCell(context) {
	return (line, column) => {
		const value = line[column.field]
		if (column.render !== 'chip') {
			return cellText(value, column.render, context)
		}
		const label = column.valueLabels?.[chipKey(value)]
		if (typeof label === 'string' && label !== '') {
			return label
		}
		return typeof value === 'boolean' ? '' : formatCell(value, 'text', context)
	}
}

/**
 * Whether a line holds no value for a column: absent, null or ''.
 *
 * @param {unknown} value The value.
 * @return {boolean}
 */
function isEmpty(value) {
	return value === undefined || value === null || value === ''
}

/** An https address, or a path on the portal's own host. */
const SAFE_HREF = /^(https:\/\/[^/\s]+|\/(?!\/))\S*$/

/**
 * The address a link column gives a line: its `href` with `{value}` replaced
 * by the line's value, or '' when the line holds no plain value, or the
 * column no safe address.
 *
 * @param {unknown} value The line's value.
 * @param {{render: string, href?: string}} column The column.
 * @return {string}
 */
export function linkHref(value, column) {
	const template = linkTemplate(column)
	const text = plainText(value)
	return template === '' || text === ''
		? ''
		: template.split('{value}').join(encodeURIComponent(text))
}

/**
 * A link column's address template when it is safe and holds `{value}`, else ''.
 *
 * @param {{render: string, href?: string}} column The column.
 * @return {string}
 */
function linkTemplate(column) {
	const href = column.render === 'link' ? column.href : undefined
	return typeof href === 'string'
		&& SAFE_HREF.test(href)
		&& href.includes('{value}')
		? href
		: ''
}

/**
 * A text or number value as its text, '' for anything else.
 *
 * @param {unknown} value The value.
 * @return {string}
 */
function plainText(value) {
	return ['string', 'number'].includes(typeof value) ? String(value) : ''
}

/**
 * The word a link cell reads: the column's `text` when the line links, else ''.
 *
 * @param {unknown} value The line's value.
 * @param {{text?: string}} column The column.
 * @return {string}
 */
function linkWord(value, column) {
	return linkHref(value, column) === '' ? '' : column.text
}

/**
 * The texts of the lines, one row per line, the tone of every chip cell
 * ('' for a cell that is no chip) and the address of every link cell ('' for
 * a cell that does not link).
 *
 * @param {Array<object>} lines The lines.
 * @param {{columns: Array<object>, context: object}} table The columns and how to write them.
 * @return {{rows: Array<Array<string>>, tones: Array<Array<string>>, links: Array<Array<string>>}}
 */
function lineGrid(lines, { columns, context }) {
	const cell = lineCell(context)
	return {
		rows: lines.map((line) => columns.map((column) => cell(line, column))),
		tones: lines.map((line) =>
			columns.map((column) =>
				column.render === 'chip'
					? chipTone(line[column.field], column.tones)
					: '',
			),
		),
		links: lines.map((line) =>
			columns.map((column) => linkHref(line[column.field], column)),
		),
	}
}

/**
 * A declared map of words or tones, or undefined.
 *
 * @param {unknown} map The declared map.
 * @return {Record<string, string>|undefined}
 */
function plainMap(map) {
	return map && typeof map === 'object' && !Array.isArray(map) ? map : undefined
}

/**
 * A link column's address and word; nothing for another column, or for a
 * link column without a word.
 *
 * @param {object} column The declared column.
 * @return {{href?: string, text?: string}}
 */
function linkParts(column) {
	return renderOf(column.render) === 'link'
		&& typeof column.href === 'string'
		&& typeof column.text === 'string'
		&& column.text.trim() !== ''
		? { href: column.href, text: column.text }
		: {}
}

/**
 * The declared columns that name a field.
 *
 * @param {object} config The field's config.
 * @return {Array<{field: string, label: string, render: string, valueLabels?: object, tones?: object}>}
 */
function columnsOf(config) {
	return config.columns
		.filter((c) => c && typeof c.field === 'string' && c.field !== '')
		.map((c) => ({
			field: c.field,
			label: typeof c.label === 'string' ? c.label : '',
			render: renderOf(c.render),
			...(typeof c.emptyText === 'string' && c.emptyText !== ''
				? { emptyText: c.emptyText }
				: {}),
			...(renderOf(c.render) === 'chip'
				? { valueLabels: plainMap(c.valueLabels), tones: plainMap(c.tones) }
				: {}),
			...linkParts(c),
		}))
}

/**
 * The lines a record holds in a field: its entries that are objects.
 *
 * @param {object} row The record.
 * @param {string} field The line field.
 * @return {Array<object>}
 */
function linesOf(row, field) {
	return Array.isArray(row?.[field])
		? row[field].filter((line) => line && typeof line === 'object')
		: []
}

/**
 * The declared totals that have a value in the record, each with its label,
 * its text and whether it is the emphasised closing total.
 *
 * @param {unknown} declared The field config's `totals`.
 * @param {{row: object, context: object}} record The record and how to write it.
 * @return {Array<{label: string, text: string, emphasis: boolean}>}
 */
function totalsOf(declared, { row, context }) {
	return (Array.isArray(declared) ? declared : [])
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
 * `tones` holds, per row and column, the tone of a chip cell ('' for a cell
 * that is no chip); `links` the address of every link cell ('' for a cell
 * that does not link).
 *
 * @return {{field: string, label: string, columns: Array<object>, rows: Array<Array<string>>, tones: Array<Array<string>>, links: Array<Array<string>>, totals: Array<{label: string, text: string, emphasis: boolean}>}|null}
 */
export function lineTable(collection, field, row, context) {
	const config = fieldConfigOf(collection, field)
	const lines = isLineField(config) ? linesOf(row, field) : []
	if (lines.length === 0) {
		return null
	}
	const columns = columnsOf(config)
	const grid = lineGrid(lines, { columns, context })
	return {
		field,
		label: typeof config.label === 'string' ? config.label : '',
		columns,
		...grid,
		totals: totalsOf(config.totals, { row, context }),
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
