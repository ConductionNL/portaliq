// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What a resident reads in a cell of a contributed collection: the column's
// label, and the value written for a person rather than for a database.
//
// The React portal printed `String(value)`, so a guardian on learniq's parent
// collections saw field names as headings, bare uuids, ISO timestamps and
// `[object Object]` (site-parity finding F21). Here a column takes the label
// the app declared, a field without one is written as words, an identifier
// alone in a cell is left out, a date reads as a date, and a nested value
// reads as the readable parts it holds. A value the app labelled in the
// column's `valueLabels` reads as that label ("approved" as "Goedgekeurd");
// any other value reads as before (contribution-value-labels).
//
// Imports plain modules only, so tests/site-collections.spec.mjs runs it as node.
//
// @spec openspec/specs/site-portal-parity/spec.md#requirement-a-collection-table-must-follow-the-declared-columns-req-srp-015

import { readsEnglish } from '../../../shared/readingLanguage.js'
import { DAY_AND_MINUTE } from '../../lib/dayAndMinute.js'
import { plateWithDashes } from '../../lib/licencePlate.js'
import { addressLine } from '../../lib/postalAddress.js'

/** Keys a row carries for the machine, never shown as a column. */
const ENVELOPE = new Set(['@self', '_files', '_columns', 'id', 'uuid'])

const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i
const ISO_DATE = /^\d{4}-\d{2}-\d{2}$/
const ISO_DATETIME =
	/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(:\d{2}(\.\d+)?)?(Z|[+-]\d{2}:?\d{2})?$/

/** Keys that name a nested object, in the order they are preferred. */
const NAME_KEYS = ['label', 'title', 'name', 'displayName']

/**
 * Whether a value is an identifier and nothing else.
 *
 * @param {unknown} value The value.
 * @return {boolean}
 */
export function isIdentifier(value) {
	return typeof value === 'string' && UUID.test(value.trim())
}

/**
 * A field name written as words: `givenName` and `given_name` both become
 * "Given name". Only used when the app declared no label.
 *
 * @param {string} field The field name.
 * @return {string}
 */
export function humanise(field) {
	const words = String(field || '')
		.replace(/^[@_]+/, '')
		.replace(/([a-z0-9])([A-Z])/g, '$1 $2')
		.replace(/[_-]+/g, ' ')
		.trim()
		.toLowerCase()
	return words === '' ? '' : words.charAt(0).toUpperCase() + words.slice(1)
}

/**
 * The heading of a column: the label the app declared, else the field as words.
 *
 * @param {{field: string, label?: string}} column The column.
 * @return {string}
 */
export function columnLabel(column) {
	if (column && typeof column.label === 'string' && column.label.trim() !== '') {
		return column.label
	}
	return humanise(column?.field)
}

/**
 * The id of a row, wherever the envelope keeps it.
 *
 * @param {object} row The row.
 * @return {string|undefined}
 */
export function rowIdOf(row) {
	if (!row || typeof row !== 'object') {
		return undefined
	}
	return ownIdOf(row) || undefined
}

/**
 * A row's id, its uuid, else its envelope's id.
 *
 * @param {object} row The row.
 * @return {string|undefined} The id as given.
 */
function ownIdOf(row) {
	return row.id || row.uuid || row['@self']?.id
}

/**
 * Whether every filled value of a field is an identifier, so a column of it
 * would show a resident nothing but codes.
 *
 * @param {Array<object>} objects The rows.
 * @param {string} field The field.
 * @return {boolean}
 */
function onlyIdentifiers(objects, field) {
	const filled = objects.flatMap((row) => valuesIn(row, field)).filter(isFilled)
	return filled.length > 0 && filled.every((item) => isIdentifier(item))
}

/**
 * A row's values of one field: each item of a list, else the one value.
 *
 * @param {object|null} row The row.
 * @param {string} field The field.
 * @return {Array<unknown>} The values.
 */
function valuesIn(row, field) {
	const value = row?.[field]
	return Array.isArray(value) ? value : [value]
}

/**
 * Whether a value is filled: not null, undefined or ''.
 *
 * @param {unknown} item The value.
 * @return {boolean}
 */
function isFilled(item) {
	return item !== null && item !== undefined && item !== ''
}

/**
 * The columns of a table: the app's declared `columns`, else every field the
 * rows carry, minus the envelope and fields that hold only identifiers.
 *
 * A heading is the column's own label, else the field's label in
 * `fieldConfigs` (which the server fills from the schema property's title
 * when the app wrote none), else the field written as words.
 *
 * @param {object} collection The collection.
 * @param {Array<object>} objects The rows.
 * @return {Array<{field: string, label: string, render: string}>}
 * @spec openspec/changes/archive/2026-11-29-collection-column-labels/specs/portal-contribution-contract/spec.md#requirement-a-collection-field-must-read-under-its-schema-title-when-the-app-gave-no-label
 */
export function deriveColumns(collection, objects) {
	const declared = declaredColumns(collection)
	if (declared.length > 0) {
		return declared.map((c) => declaredColumn(collection, c))
	}
	const rows = Array.isArray(objects) ? objects : []
	return rowFields(rows)
		.filter((field) => !onlyIdentifiers(rows, field))
		.map((field) => derivedColumn(collection, field))
}

/**
 * A column the rows carry but the app did not declare: its heading and its
 * value labels come from the field's config (`fieldConfigs.<field>`), so a
 * stored value such as "approved" reads as the app's word for it.
 *
 * @param {object} collection The collection.
 * @param {string} field The field.
 * @return {{field: string, label: string, render: string, valueLabels?: object}} The column.
 * @spec openspec/changes/archive/2026-11-29-collection-column-labels/specs/portal-contribution-contract/spec.md#requirement-a-field-without-a-declared-column-must-read-its-value-labels
 */
function derivedColumn(collection, field) {
	const config = fieldConfigOf(collection, field)
	return {
		field,
		label: columnLabel({ field, label: config.label }),
		render: formatRender(config) || 'text',
		...(config.valueLabels ? { valueLabels: config.valueLabels } : {}),
	}
}

/**
 * The columns the app declared that name a field.
 *
 * @param {object} collection The collection.
 * @return {Array<object>} The columns.
 */
function declaredColumns(collection) {
	return Array.isArray(collection?.columns)
		? collection.columns.filter(namesField)
		: []
}

/**
 * Whether a declared column names a field.
 *
 * @param {object|null} column The declared column.
 * @return {boolean}
 */
function namesField(column) {
	return Boolean(column) && typeof column.field === 'string' && column.field !== ''
}

/**
 * A declared column with its heading, render and value labels: its own,
 * else the field config's.
 *
 * @param {object} collection The collection.
 * @param {object} column The declared column.
 * @return {object} The column.
 */
function declaredColumn(collection, column) {
	const config = fieldConfigOf(collection, column.field)
	const valueLabels = column.valueLabels || config.valueLabels
	return {
		...column,
		label: columnLabel({ label: config.label, ...withLabel(column) }),
		render: column.render || formatRender(config) || 'text',
		...(valueLabels ? { valueLabels } : {}),
	}
}

/**
 * Every field the rows carry, in the order first met, minus the envelope.
 *
 * @param {Array<object>} rows The rows.
 * @return {Array<string>} The fields.
 */
function rowFields(rows) {
	const fields = []
	for (const row of rows) {
		for (const key of ownFields(row)) {
			if (!fields.includes(key)) {
				fields.push(key)
			}
		}
	}
	return fields
}

/**
 * A row's own fields, minus the envelope.
 *
 * @param {object|null} row The row.
 * @return {Array<string>} The fields.
 */
function ownFields(row) {
	return Object.keys(row || {}).filter((key) => !ENVELOPE.has(key))
}

/**
 * A column without a blank label, so the field's config label can stand in.
 *
 * @param {{label?: string}} column The declared column.
 * @return {object} The column, its label dropped when blank.
 */
function withLabel(column) {
	if (typeof column.label === 'string' && column.label.trim() !== '') {
		return column
	}
	const rest = { ...column }
	delete rest.label
	return rest
}

/**
 * A column as one row reads it: the portal's setting for the row's case type
 * (`_columns`, stamped by the server) replaces the column's `render` and
 * `linkLabel`.
 *
 * @param {object} column The declared column.
 * @param {object} row The row.
 * @return {object} The column for this row.
 * @spec openspec/specs/portal-case-type-visibility/spec.md#requirement-a-case-row-reads-with-its-case-types-columns
 */
export function rowColumn(column, row) {
	const own = row?._columns?.[column?.field]
	if (!own || typeof own.render !== 'string') {
		return column
	}
	return { ...column, render: own.render, linkLabel: own.linkLabel }
}

/**
 * The fields of a detail card with their labels: the app's `detail.fields`,
 * else the row's own fields minus the envelope. A label comes from a column
 * that shows the same field and names one, else the field's config, else the
 * field as words.
 *
 * @param {object} collection The collection.
 * @param {object} row The record.
 * @return {Array<{field: string, label: string, render: string, valueLabels?: object, declared: boolean}>}
 */
export function detailFields(collection, row) {
	const byField = columnsByField(collection)
	const declared = declaredDetailFields(collection)
	const fields =
		declared.length > 0
			? declared
			: Object.keys(row || {}).filter((key) => !ENVELOPE.has(key))
	return fields.map((field) => {
		const config = fieldConfigOf(collection, field)
		const own = byField.get(field) || { field, label: config.label }
		const column = rowColumn(own, row)
		return {
			field,
			label: columnLabel({ label: config.label, ...withLabel(column) }),
			render: column.render || formatRender(config) || 'text',
			linkLabel: column.linkLabel,
			valueLabels: column.valueLabels || config.valueLabels,
			declared: declared.length > 0,
			...(typeof config.template === 'string'
				? { template: config.template }
				: {}),
		}
	})
}

/**
 * Whether a template is a string with a `{value}` place.
 *
 * @param {unknown} template The template.
 * @return {boolean} True when it has one.
 */
function hasValuePlace(template) {
	return typeof template === 'string' && template.includes('{value}')
}

/**
 * Whether a value is missing: null, undefined or ''.
 *
 * @param {unknown} value The value.
 * @return {boolean} True when it is.
 */
function isMissing(value) {
	return value === null || value === undefined || value === ''
}

/**
 * A detail field's text inside the words of its `fieldConfigs` template
 * ("{value} dagen" reads "14 dagen"); the text as it is without a template,
 * and '' stays '' so an empty field still leaves the card.
 *
 * @param {string} text The formatted value.
 * @param {string} [template] The field's template, holding `{value}` and
 *   optionally `{field}` places the record fills.
 * @param {object|null} [row] The record, for the `{field}` places.
 * @return {string} The text to show.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-say-how-the-values-of-any-of-its-fields-read
 * @spec openspec/changes/archive/2026-12-05-a-detail-field-names-an-account-and-its-holder/tasks.md#task-2
 */
export function templated(text, template, row = null) {
	if (text === '' || !hasValuePlace(template)) {
		return text
	}
	const filled = template.split('{value}').map((part) => placesFilled(part, row))
	return filled.includes(null) ? text : filled.join(text)
}

/** A `{field}` place in a template, other than `{value}`. */
const TEMPLATE_PLACE = /\{([A-Za-z_][A-Za-z0-9_]{0,99})\}/g

/**
 * A template's words with each `{field}` place filled from the record, or
 * null when one of them has no plain value ("{value} · {ibanHolder}" without
 * a holder reads as the bare value).
 *
 * @param {string} words Template words around `{value}`.
 * @param {object|null} row The record.
 * @return {string|null} The words, or null.
 * @spec openspec/changes/archive/2026-12-05-a-detail-field-names-an-account-and-its-holder/tasks.md#task-2
 */
function placesFilled(words, row) {
	let missing = false
	const out = words.replace(TEMPLATE_PLACE, (_, field) => {
		const value = row?.[field]
		if (
			value === null
			|| value === undefined
			|| value === ''
			|| typeof value === 'object'
		) {
			missing = true
			return ''
		}
		return String(value)
	})
	return missing ? null : out
}

/** The render kind a field config's `format` asks for, when the column names none. */
const FORMAT_RENDERS = Object.freeze({
	'nl-licence-plate': 'nl-licence-plate',
	eur: 'currency',
	address: 'address',
	iban: 'iban',
	date: 'date',
	moment: 'moment',
})

/**
 * The render kind of a field's `format` (`fieldConfigs.<field>.format`): a
 * plate with its dashes, an amount in euros; '' for any other.
 *
 * @param {{format?: string}} config The field's config.
 * @return {string} The render kind, or ''.
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t09
 */
export function formatRender(config) {
	const format = config?.format
	return typeof format === 'string' && Object.hasOwn(FORMAT_RENDERS, format)
		? FORMAT_RENDERS[format]
		: ''
}

/**
 * The words a collection gives a field's stored values: its field config's
 * `valueLabels`, else those of a column that shows the field (the table
 * reads the column's, so a list or a status of the same field reads the
 * same words: "Ontvangen", not `new`).
 *
 * @param {object} collection The collection.
 * @param {string} field The field.
 * @return {object|undefined} The value labels.
 * @spec openspec/changes/archive/2026-11-29-collection-column-labels/specs/portal-contribution-contract/spec.md#requirement-a-field-without-a-declared-column-must-read-its-value-labels
 */
export function fieldValueLabels(collection, field) {
	return (
		fieldConfigOf(collection, field).valueLabels
		|| columnsByField(collection).get(field)?.valueLabels
	)
}

/**
 * The collection's columns by the field they show.
 *
 * @param {object} collection The collection.
 * @return {Map<string, object>} The columns.
 */
function columnsByField(collection) {
	const byField = new Map()
	for (const column of Array.isArray(collection?.columns)
		? collection.columns
		: []) {
		if (column && typeof column.field === 'string') {
			byField.set(column.field, column)
		}
	}
	return byField
}

/**
 * The fields the app declared for the detail card.
 *
 * @param {object} collection The collection.
 * @return {Array<string>} The fields.
 */
function declaredDetailFields(collection) {
	return Array.isArray(collection?.detail?.fields)
		? collection.detail.fields.filter((f) => typeof f === 'string' && f !== '')
		: []
}

/**
 * The collection's own config for one field (`fieldConfigs.<field>`): a
 * `label` and `valueLabels` for a field the detail card shows that is no
 * column. A column's own label and value labels win.
 *
 * @param {object} collection The collection.
 * @param {string} field The field.
 * @return {{label?: string, valueLabels?: object}}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-say-how-the-values-of-any-of-its-fields-read
 */
export function fieldConfigOf(collection, field) {
	const configs = collection?.fieldConfigs
	if (!hasOwnConfig(configs, field)) {
		return {}
	}
	const config = configs[field]
	return config && typeof config === 'object' ? config : {}
}

/**
 * Whether the field configs carry one of their own for a field.
 *
 * @param {unknown} configs The collection's `fieldConfigs`.
 * @param {string} field The field.
 * @return {boolean}
 */
function hasOwnConfig(configs, field) {
	return (
		Boolean(configs)
		&& typeof configs === 'object'
		&& Object.hasOwn(configs, field)
	)
}

/**
 * Format a date or a moment for the resident's language.
 *
 * @param {string|number} value The value.
 * @param {boolean} withTime Whether the time of day matters.
 * @param {string} locale The language.
 * @return {string}
 */
function formatMoment(value, withTime, locale) {
	const date = new Date(value)
	if (Number.isNaN(date.getTime())) {
		return String(value)
	}
	try {
		return withTime
			? date.toLocaleString(locale, DAY_AND_MINUTE)
			: date.toLocaleDateString(locale)
	} catch {
		return String(value)
	}
}

/**
 * A moment as the month it falls in, with its year ("december 2026"): the
 * period an invoice covers (board commonground/PtInvoices, Periode).
 *
 * @param {string|number} value The value.
 * @param {string} locale The language.
 * @return {string}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-draw-a-column-of-its-own
 */
export function monthOf(value, locale) {
	const date = new Date(value)
	if (Number.isNaN(date.getTime())) {
		return String(value)
	}
	try {
		return date.toLocaleDateString(locale, { month: 'long', year: 'numeric' })
	} catch {
		return String(value)
	}
}

/**
 * A date with its month written out ("14 maart 2024", board
 * conduction/PtEnvironment 'Klant sinds'), or the value itself when it is no date.
 *
 * @param {string|number} value The value.
 * @param {string} locale The language.
 * @return {string}
 * @spec openspec/changes/collection-row-pairs/specs/portal-contribution-contract/spec.md#requirement-a-pairs-block-may-pick-its-own-facts
 */
export function longDateOf(value, locale) {
	const date = new Date(value)
	if (Number.isNaN(date.getTime())) {
		return String(value)
	}
	try {
		return date.toLocaleDateString(locale, {
			day: 'numeric',
			month: 'long',
			year: 'numeric',
		})
	} catch {
		return String(value)
	}
}

/**
 * A value written for a person. An identifier alone reads as nothing, a date
 * as a date, a list as its readable items, and a nested object as its name or
 * else its readable parts.
 *
 * @param {unknown} value The value.
 * @param {object} context How to write it.
 * @param {string} context.locale The language.
 * @param {(key: string) => string} context.t The translator.
 * @param {number} [depth] How deep this value is nested.
 * @return {string}
 */
export function readable(value, { locale, t }, depth = 0) {
	if (isMissing(value)) {
		return ''
	}
	if (typeof value !== 'object') {
		return scalarText(value, { locale, t })
	}
	return depth > 2 ? '' : nestedText(value, { locale, t, depth })
}

/**
 * A list or object written for a person.
 *
 * @param {object} value The list or object.
 * @param {{locale: string, t: (key: string) => string, depth: number}} context The language, the translator and the depth.
 * @return {string} The text.
 */
function nestedText(value, context) {
	return Array.isArray(value)
		? listText(value, context)
		: objectText(value, context)
}

/**
 * A value that is no list or object, written for a person: yes or no, a
 * number in the language's notation, a date as a date, an identifier as
 * nothing; anything else reads as nothing.
 *
 * @param {unknown} value The value.
 * @param {{locale: string, t: (key: string) => string}} context The language and the translator.
 * @return {string}
 */
function scalarText(value, { locale, t }) {
	if (typeof value === 'boolean') {
		return value ? t('Yes') : t('No')
	}
	if (typeof value === 'number') {
		return numberText(value, locale)
	}
	if (typeof value !== 'string') {
		return ''
	}
	return stringText(value, locale)
}

/**
 * A number in the language's notation; nothing for one that is not finite.
 *
 * @param {number} value The number.
 * @param {string} locale The language.
 * @return {string}
 */
function numberText(value, locale) {
	return Number.isFinite(value) ? value.toLocaleString(locale) : ''
}

/**
 * A string written for a person: a date as a date, an identifier as
 * nothing, else itself.
 *
 * @param {string} value The string.
 * @param {string} locale The language.
 * @return {string}
 */
function stringText(value, locale) {
	const text = value.trim()
	if (isIdentifier(text)) {
		return ''
	}
	if (ISO_DATE.test(text)) {
		return formatMoment(`${text}T00:00:00`, false, locale)
	}
	return ISO_DATETIME.test(text) ? formatMoment(text, true, locale) : value
}

/**
 * A list written for a person. A list in a cell reads one value per line;
 * the table keeps the breaks (white-space: pre-line). Joined with commas,
 * "Rekenen: 7,9" and "Taal: 8,3" ran together with their Dutch decimal
 * commas (array-cells-one-line-per-item). A nested list joins with commas.
 *
 * @param {Array<unknown>} list The list.
 * @param {{locale: string, t: (key: string) => string, depth: number}} context The language, the translator and how deep the list is nested.
 * @return {string}
 */
function listText(list, { locale, t, depth }) {
	return list
		.map((item) => readable(item, { locale, t }, depth + 1))
		.filter((text) => text !== '')
		.join(depth === 0 ? '\n' : ', ')
}

/**
 * An object written for a person: its name, else its readable parts.
 *
 * @param {object} value The object.
 * @param {{locale: string, t: (key: string) => string, depth: number}} context The language, the translator and how deep the object is nested.
 * @return {string}
 */
function objectText(value, { locale, t, depth }) {
	for (const key of NAME_KEYS) {
		if (typeof value[key] === 'string' && value[key].trim() !== '') {
			return value[key]
		}
	}
	return Object.entries(value)
		.filter(([key]) => !ENVELOPE.has(key))
		.map(([, item]) => readable(item, { locale, t }, depth + 1))
		.filter((text) => text !== '')
		.join(', ')
}

/**
 * The label the app declared for a value, if it declared one.
 *
 * @param {unknown} value The value.
 * @param {Record<string, string>|undefined} valueLabels The column's labels.
 * @return {string|undefined} The label, or undefined for an unlabelled value.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-column-and-a-form-field-may-declare-how-their-values-read
 */
export function valueLabel(value, valueLabels) {
	if (!valueLabels || typeof valueLabels !== 'object') {
		return undefined
	}
	if (!isLabelKey(value)) {
		return undefined
	}
	const key = String(value)
	if (!Object.hasOwn(valueLabels, key)) {
		return undefined
	}
	return filledLabel(valueLabels[key])
}

/**
 * Whether a value can carry a declared label: a string or a number.
 *
 * @param {unknown} value The value.
 * @return {boolean}
 */
function isLabelKey(value) {
	return typeof value === 'string' || typeof value === 'number'
}

/**
 * A declared label that is text and not blank, else undefined.
 *
 * @param {unknown} label The declared label.
 * @return {string|undefined}
 */
function filledLabel(label) {
	return typeof label === 'string' && label.trim() !== '' ? label : undefined
}

/**
 * A value read through the column's labels: the label when the app declared
 * one, each item of a list on its own line, else undefined.
 *
 * @param {unknown} value The value.
 * @param {Record<string, string>|undefined} valueLabels The column's labels.
 * @param {object} context How to write an unlabelled list item.
 * @return {string|undefined}
 */
function labelled(value, valueLabels, context) {
	if (Array.isArray(value)) {
		if (!value.some((item) => valueLabel(item, valueLabels) !== undefined)) {
			return undefined
		}
		return value
			.map(
				(item) =>
					valueLabel(item, valueLabels) ?? readable(item, context, 1),
			)
			.filter((text) => text !== '')
			.join('\n')
	}
	return valueLabel(value, valueLabels)
}

/** How a cell of each render kind is written; any other kind reads as readable() writes it. */
/**
 * An account number in groups of four, upper case, as a bank writes it.
 *
 * @param {unknown} value The account number.
 * @return {string} The grouped number.
 * @spec openspec/changes/archive/2026-12-05-a-detail-field-names-an-account-and-its-holder/tasks.md#task-2
 */
export function ibanGroups(value) {
	const compact = String(value).replace(/\s+/g, '').toUpperCase()
	return compact.match(/.{1,4}/g)?.join(' ') ?? ''
}

/**
 * A `meter` value read as {progress, paused, state}: a number is the progress
 * itself, an object carries `progress` (0-100) and may carry `paused` and
 * `state` (board conduction/PtTicket 'Afspraak', PtTickets agreement bar).
 * Anything else, or an object without a progress, is no meter.
 *
 * @param {unknown} value The value.
 * @return {{progress: number, paused: boolean, state: string}|null}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-column-may-draw-its-value-as-a-meter
 */
export function meterOf(value) {
	const raw = value !== null && typeof value === 'object' ? value.progress : value
	const progress = isMissing(raw) ? NaN : Number(raw)
	if (!Number.isFinite(progress)) {
		return null
	}
	const flags = meterFlags(value)
	return {
		progress: Math.max(0, Math.min(100, Math.round(progress))),
		paused: flags.paused,
		state: flags.state,
	}
}

/**
 * The `paused` and `state` an object meter value carries.
 *
 * @param {unknown} value The value.
 * @return {{paused: boolean, state: string}} The flags; a bare number carries none.
 */
function meterFlags(value) {
	if (typeof value !== 'object') {
		return { paused: false, state: '' }
	}
	return {
		paused: value.paused === true,
		state: typeof value.state === 'string' ? value.state : '',
	}
}

/** The word a paused meter adds, by reading language. */
const METER_PAUSED = { nl: 'gepauzeerd', en: 'paused' }

/**
 * A meter's text: "55%", or "55%, gepauzeerd" while the clock stands still.
 *
 * @param {unknown} value The value.
 * @param {object} context How to write it.
 * @param {string} context.locale The language.
 * @return {string}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-column-may-draw-its-value-as-a-meter
 */
export function meterText(value, { locale }) {
	const meter = meterOf(value)
	if (meter === null) {
		return ''
	}
	const word = readsEnglish(String(locale || 'nl').toLowerCase())
		? METER_PAUSED.en
		: METER_PAUSED.nl
	return meter.paused ? `${meter.progress}%, ${word}` : `${meter.progress}%`
}

/** The words of an agreed term's kind, by reading language. */
const TERM_KINDS = {
	resolution: { nl: 'oplossing', en: 'resolution' },
	firstResponse: { nl: 'eerste reactie', en: 'first response' },
	acknowledgement: { nl: 'ontvangstbevestiging', en: 'acknowledgement' },
}

/** The units of an ISO 8601 duration, singular and plural, by reading language. */
const TERM_UNITS = {
	D: { nl: ['dag', 'dagen'], en: ['day', 'days'] },
	H: { nl: ['uur', 'uur'], en: ['hour', 'hours'] },
	M: { nl: ['minuut', 'minuten'], en: ['minute', 'minutes'] },
}

/**
 * The words of a meter's agreed term (board conduction/PtTicket "Afspraak:
 * oplossing binnen 2 dagen"): its `kind` and its ISO 8601 `duration` of one
 * unit (P2D, PT4H, PT30M). A value without a known kind or a readable
 * duration has no term words.
 *
 * @param {unknown} value The value.
 * @param {object} context How to write it.
 * @param {string} context.locale The language.
 * @return {string} "oplossing binnen 2 dagen", or ''.
 * @spec openspec/changes/meter-term-words/specs/portal-contribution-contract/spec.md#requirement-a-meter-may-name-its-agreed-term
 */
export function meterTerm(value, { locale }) {
	if (!isObjectMeter(value)) {
		return ''
	}
	const lang = termLanguage(locale)
	const kind = TERM_KINDS[String(value.kind || '')]
	const match = durationMatch(value.duration)
	return kind && match ? `${kind[lang]} ${termDuration(match, lang)}` : ''
}

/**
 * Whether a value is a meter given as an object.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for an object that reads as a meter.
 */
function isObjectMeter(value) {
	return meterOf(value) !== null && typeof value === 'object'
}

/**
 * The language a term is written in.
 *
 * @param {string} locale The language.
 * @return {'nl'|'en'} English for an English reader, else Dutch.
 */
function termLanguage(locale) {
	return readsEnglish(String(locale || 'nl').toLowerCase()) ? 'en' : 'nl'
}

/**
 * The match of an ISO 8601 duration of one unit (P2D, PT4H, PT30M).
 *
 * @param {unknown} duration The duration.
 * @return {Array<string>|null} The match, or null.
 */
function durationMatch(duration) {
	return /^P(?:(\d+)D|T(\d+)([HM]))$/.exec(String(duration || ''))
}

/**
 * The "within 2 days" words of a matched ISO 8601 duration.
 *
 * @param {Array<string>} match The match of the duration pattern.
 * @param {'nl'|'en'} lang The reading language.
 * @return {string} The words.
 */
function termDuration(match, lang) {
	const count = Number(match[1] || match[2])
	const unit = TERM_UNITS[match[1] ? 'D' : match[3]][lang]
	const within = lang === 'en' ? 'within' : 'binnen'
	return `${within} ${count} ${count === 1 ? unit[0] : unit[1]}`
}

/** What a paused meter means, by reading language. */
const METER_PAUSED_NOTE = {
	nl: 'De klok staat stil zolang het op jou wacht.',
	en: 'The clock stands still while it waits on you.',
}

/**
 * The sentence under a paused meter on a card, or ''.
 *
 * @param {unknown} value The value.
 * @param {object} context How to write it.
 * @param {string} context.locale The language.
 * @return {string}
 * @spec openspec/changes/meter-term-words/specs/portal-contribution-contract/spec.md#requirement-a-meter-may-name-its-agreed-term
 */
export function meterPausedNote(value, { locale }) {
	const meter = meterOf(value)
	if (meter === null || !meter.paused) {
		return ''
	}
	return readsEnglish(String(locale || 'nl').toLowerCase())
		? METER_PAUSED_NOTE.en
		: METER_PAUSED_NOTE.nl
}

const RENDERED = {
	recent: (value, { locale }) => recentMoment(value, { locale }),
	meter: (value, { locale }) => meterText(value, { locale }),
	boolean: (value, { t }) => (value ? t('Yes') : t('No')),
	date: (value, { locale }) => formatMoment(value, false, locale),
	month: (value, { locale }) => monthOf(value, locale),
	longDate: (value, { locale }) => longDateOf(value, locale),
	datetime: (value, { locale }) => formatMoment(value, true, locale),
	moment: (value, { locale }) => wordedMoment(value, { locale }),
	'nl-licence-plate': (value) => plateWithDashes(String(value)),
	address: (value) => addressLine(value),
	iban: (value) => ibanGroups(value),
	currency: (value, { locale }) => {
		try {
			return new Intl.NumberFormat(locale, {
				style: 'currency',
				currency: 'EUR',
			}).format(Number(value))
		} catch {
			return String(value)
		}
	},
}

/**
 * A row's value for a column's `field`: its own property, or for
 * `@self.updated` and `@self.created` that member of the record's envelope
 * (a collection that names it in its `fields` keeps it).
 *
 * @param {object|null} row The row.
 * @param {string} field The column's field.
 * @return {unknown} The value, or undefined.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-show-when-a-record-last-changed
 */
export function fieldValue(row, field) {
	const name = String(field ?? '')
	if (name.startsWith('@self.')) {
		return row?.['@self']?.[name.slice('@self.'.length)]
	}
	return row?.[name]
}

/**
 * A cell's value: its column's field, or with the column's `itemField` that
 * field of each item of a list, joined ("420 licenties Gemeente, 2 TB extra
 * opslag" from an invoice's lines, board commonground/PtInvoices).
 *
 * @param {object|null} row The row.
 * @param {{field: string, itemField?: string}} column The column.
 * @return {unknown} The value, or undefined.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-draw-a-column-of-its-own
 */
export function columnValue(row, column) {
	const value = fieldValue(row, column?.field)
	if (typeof column?.itemField !== 'string' || !Array.isArray(value)) {
		return value
	}
	const names = value
		.map((item) =>
			item && typeof item === 'object' ? item[column.itemField] : undefined,
		)
		.filter(
			(name) =>
				(typeof name === 'string' && name.trim() !== '')
				|| typeof name === 'number',
		)
		.map(String)
	return names.length > 0 ? names.join(', ') : undefined
}

/**
 * A moment as a list reads when it was last touched (board
 * conduction/PtTickets "Laatste update"): today or yesterday as that day's
 * word with the time ("Vandaag 09:40", "Gisteren 16:12"), an older moment as
 * its day and month ("8 december"), with the year when it is not this year.
 *
 * @param {unknown} value The moment.
 * @param {{locale?: string, now?: Date}} [reading] The page language and the present (for tests).
 * @return {string} The text, or the value as written when it is no moment.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-show-when-a-record-last-changed
 */
export function recentMoment(value, reading) {
	const date = new Date(value)
	if (Number.isNaN(date.getTime())) {
		return String(value)
	}
	try {
		return momentText(date, readingOf(reading))
	} catch {
		return String(value)
	}
}

/**
 * @param {{locale?: string, now?: Date}|undefined} reading The reading as given.
 * @return {{locale: string, now: Date}} The page language ('' without one) and the present (now without one).
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-show-when-a-record-last-changed
 */
function readingOf(reading) {
	const given = reading || {}
	return { locale: given.locale || '', now: given.now || new Date() }
}

/**
 * @param {Date} date The moment.
 * @param {{locale: string, now: Date}} reading The page language and the present.
 * @return {string} Today or yesterday with the time, else the day and month.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-show-when-a-record-last-changed
 */
function momentText(date, reading) {
	const days = Math.round((dayStart(reading.now) - dayStart(date)) / 86400000)
	return days === 0 || days === 1
		? dayWordAndTime(date, { locale: reading.locale, days })
		: dayAndMonth(date, reading)
}

/**
 * @param {Date} date The moment.
 * @param {{locale: string, days: number}} reading The page language and how many days ago (0 or 1).
 * @return {string} "Vandaag 09:40", "Gisteren 16:12".
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-show-when-a-record-last-changed
 */
function dayWordAndTime(date, reading) {
	const word = new Intl.RelativeTimeFormat(reading.locale, {
		numeric: 'auto',
	}).format(-reading.days, 'day')
	const time = date.toLocaleTimeString(reading.locale, {
		hour: '2-digit',
		minute: '2-digit',
	})
	return `${word.charAt(0).toLocaleUpperCase(reading.locale) + word.slice(1)} ${time}`
}

/**
 * @param {Date} date The moment.
 * @param {{locale: string, now: Date}} reading The page language and the present.
 * @return {string} "8 december", with the year when it is not this year.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-show-when-a-record-last-changed
 */
function dayAndMonth(date, reading) {
	const options = { day: 'numeric', month: 'long' }
	if (date.getFullYear() !== reading.now.getFullYear()) {
		options.year = 'numeric'
	}
	return date.toLocaleDateString(reading.locale, options)
}

/**
 * A moment in words with its time, as a record's details read when it was
 * reported (board conduction/PtTicket "Gemeld 9 december, 11:20"): the day
 * and month, the year only when it is not this year, then the time.
 *
 * @param {unknown} value The moment.
 * @param {{locale?: string, now?: Date}} [reading] The page language and the present (for tests).
 * @return {string} The text, or the value as written when it is no moment.
 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
 */
export function wordedMoment(value, reading) {
	const date = new Date(value)
	if (Number.isNaN(date.getTime())) {
		return String(value)
	}
	try {
		const given = readingOf(reading)
		const time = date.toLocaleTimeString(given.locale || undefined, {
			hour: '2-digit',
			minute: '2-digit',
		})
		return `${dayAndMonth(date, given)}, ${time}`
	} catch {
		return String(value)
	}
}

/**
 * Detail fields with a block's own words over them: per field its label, its
 * render and its words per stored value (blockLayout `fieldWords`, board
 * conduction/PtTicket reads the app's "Ingediend 18-12-2026" as "Gemeld 9
 * december, 11:20" and "Wacht op je reactie" as "Wacht op jou").
 *
 * @param {Array<object>} fields The fields as the collection words them (`detailFields`).
 * @param {Record<string, {label?: string, render?: string, valueLabels?: object}>} words The block's words per field.
 * @return {Array<object>} The fields.
 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
 */
export function fieldsWorded(fields, words) {
	if (!words || typeof words !== 'object') {
		return fields
	}
	return fields.map((field) => {
		const own = Object.hasOwn(words, field.field) ? words[field.field] : null
		return own ? wordedField(field, own) : field
	})
}

/**
 * One detail field with the block's words over it; a word that is empty or
 * unknown leaves the field's own in place.
 *
 * @param {object} field The field as the collection words it.
 * @param {{label?: string, render?: string, valueLabels?: object, note?: string}} own The block's words for it.
 * @return {object} The field.
 */
function wordedField(field, own) {
	return {
		...field,
		...filledPart('label', filledText(own.label)),
		...filledPart('note', filledText(own.note)),
		...renderPart(own.render),
		...valueLabelsPart(field, own.valueLabels),
	}
}

/**
 * A one-key object holding a text, or nothing when the text is empty.
 *
 * @param {string} key The key to set.
 * @param {string} text The text.
 * @return {object} The part.
 */
function filledPart(key, text) {
	return text === '' ? {} : { [key]: text }
}

/**
 * The render the block names, when it is one the portal draws.
 *
 * @param {unknown} render The block's render.
 * @return {object} The part.
 */
function renderPart(render) {
	return render === 'text' || Object.hasOwn(RENDERED, String(render))
		? { render }
		: {}
}

/**
 * The portal's words per stored value lie over the app's (board
 * conduction/PtTicket 'Wacht op jou', not 'Wacht op je reactie').
 *
 * @param {object} field The field as the collection words it.
 * @param {unknown} valueLabels The block's words per stored value.
 * @return {object} The part.
 */
function valueLabelsPart(field, valueLabels) {
	if (!valueLabels || typeof valueLabels !== 'object') {
		return {}
	}
	return { valueLabels: { ...(field.valueLabels || {}), ...valueLabels } }
}

/**
 * A text trimmed, or '' when it is not a string.
 *
 * @param {unknown} value The text.
 * @return {string} The trimmed text.
 */
function filledText(value) {
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * The start of a moment's local day, in milliseconds.
 *
 * @param {Date} date The moment.
 * @return {number}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-show-when-a-record-last-changed
 */
function dayStart(date) {
	return new Date(date.getFullYear(), date.getMonth(), date.getDate()).getTime()
}

/**
 * The text of one cell, following the column's `render`. A value the column
 * labels reads as its label, whatever the render kind.
 *
 * @param {unknown} value The value.
 * @param {string} render The column's render kind.
 * @param {object} context How to write it.
 * @param {string} context.locale The language.
 * @param {(key: string) => string} context.t The translator.
 * @param {Record<string, string>} [context.valueLabels] The column's labels.
 * @return {string}
 */
export function formatCell(value, render, { locale, t, valueLabels }) {
	if (isMissing(value)) {
		return ''
	}
	const label = labelled(value, valueLabels, { locale, t })
	if (label !== undefined) {
		return label
	}
	const format = Object.hasOwn(RENDERED, render) ? RENDERED[render] : readable
	return format(value, { locale, t })
}

/**
 * The address a `link` cell may point at: an http(s) or site-relative address,
 * never a `javascript:` or other scheme.
 *
 * @param {unknown} value The value.
 * @return {string} The address, or '' when it is not one.
 */
export function safeHref(value) {
	if (typeof value !== 'string') {
		return ''
	}
	const href = value.trim()
	return /^https?:\/\//i.test(href)
		|| (href.startsWith('/') && !href.startsWith('//'))
		? href
		: ''
}

/** The schemes a `qr` value may have besides http(s) and a site path: the two EUDI wallet schemes. */
const QR_SCHEMES = /^(openid-credential-offer|openid4vp):\/\//i

/**
 * The address a `qr` cell draws as a code and links to: http(s), a
 * site-relative path made absolute on the site's own origin (a phone camera
 * cannot resolve a path), or an `openid-credential-offer://` or
 * `openid4vp://` value. Anything else, `javascript:` included, is no
 * address: it reads as plain text, with no code and no link.
 *
 * @param {unknown} value The value.
 * @param {string} origin The site's origin, to make a path absolute.
 * @return {string} The address, or '' when it is not one.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */
export function qrHref(value, origin = '') {
	if (typeof value !== 'string') {
		return ''
	}
	const href = value.trim()
	if (QR_SCHEMES.test(href) && /^[!-~]+$/.test(href)) {
		return href
	}
	return onOrigin(safeHref(href), origin)
}

/**
 * A safe address with a site-relative path made absolute on the site's
 * origin; a path without an origin is no address.
 *
 * @param {string} safe The safe address, or ''.
 * @param {string} origin The site's origin, or ''.
 * @return {string} The address, or ''.
 */
function onOrigin(safe, origin) {
	if (safe.startsWith('/') && origin !== '') {
		return `${String(origin).replace(/\/$/, '')}${safe}`
	}
	return safe.startsWith('/') ? '' : safe
}

/**
 * The words of a link or code: the column's `linkLabel`, else its label, else
 * the field name.
 *
 * @param {{linkLabel?: string, label?: string, field?: string}} column The column or field.
 * @return {string} The words.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */
export function qrLabel(column) {
	for (const key of ['linkLabel', 'label', 'field']) {
		if (typeof column?.[key] === 'string' && column[key].trim() !== '') {
			return column[key].trim()
		}
	}
	return ''
}

/**
 * The modifier of a `badge` cell, from its value: lower case, letters, digits
 * and dashes only.
 *
 * @param {unknown} value The value.
 * @return {string}
 */
export function badgeModifier(value) {
	return String(value ?? '')
		.toLowerCase()
		.replace(/[^a-z0-9-]+/g, '-')
		.replace(/^-+|-+$/g, '')
}
