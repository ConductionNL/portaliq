// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * The decisions behind slice c's forms and actions, without Vue and without
 * fetch, so `node --test` asserts them on their own
 * (tests/schema-form.spec.mjs, tests/propose-change.spec.mjs).
 *
 * The server decides all of this again: it re-whitelists every field, checks
 * `required` against the schema, and re-scopes every row. These helpers keep
 * the screen honest, they are not the authority.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-schema-form-must-render-only-whitelisted-fields-req-srp-022
 */

import { fileFields } from '../../../shared/fileFieldSubmit.js'
import { fillPlaceholders } from '../../lib/placeholders.js'
import { rangeErrors, withRangeEnds } from '../forms/dateRange.js'
import { dateProblem } from '../forms/fields.js'

export { asksInput, inputFields } from '../../../shared/actionInput.js'

/**
 * Interpolate `{name}` placeholders.
 *
 * @param {string} text The text.
 * @param {object} [vars] Placeholder values.
 * @return {string} The text with its placeholders filled.
 */
export function interpolate(text, vars) {
	return fillPlaceholders(text, vars)
}

/**
 * The translator to use: the one handed in, or one that only interpolates the
 * English source string.
 *
 * @param {(key: string, vars?: object) => string} [t] The page's `t(key, vars)`.
 * @return {(key: string, vars?: object) => string} A translator.
 */
export function translatorOr(t) {
	return typeof t === 'function' ? t : interpolate
}

/**
 * The id of a row, wherever the server put it.
 *
 * @param {object|null} row The row.
 * @return {string} The id, or ''.
 */
export function rowIdOf(row) {
	if (!row) {
		return ''
	}
	return String(row.id || (row['@self'] && row['@self'].id) || '')
}

/**
 * The whitelisted fields of an action, strings only.
 *
 * @param {object} action The normalised manifest action.
 * @return {string[]} The fields.
 */
export function formFields(action) {
	return ((action && action.fields) || []).filter(
		(field) => typeof field === 'string',
	)
}

/**
 * The config of one field, never null.
 *
 * @param {object} action The action.
 * @param {string} field The field.
 * @return {object} The field config.
 */
export function fieldConfig(action, field) {
	return ((action && action.fieldConfigs) || {})[field] || {}
}

/**
 * The visible label of one field.
 *
 * @param {object} action The action.
 * @param {string} field The field.
 * @return {string} The label.
 */
export function fieldLabel(action, field) {
	const label = fieldConfig(action, field).label
	return typeof label === 'string' && label !== '' ? label : field
}

/**
 * The label of the first `labelWhen` entry whose condition the answers meet,
 * or null.
 *
 * @param {Array<{when: object, label: string}>|undefined} variants The declared labels.
 * @param {Record<string, unknown>} values The answers so far.
 * @return {string|null} The label, or null.
 *
 * @spec openspec/changes/action-field-label-when/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-another-label-while-another-answer-holds
 */
export function labelVariant(variants, values) {
	if (!Array.isArray(variants)) {
		return null
	}
	const hit = variants.find((variant) => variantApplies(variant, values))
	return hit ? hit.label : null
}

/**
 * Whether a `labelWhen` entry has a label and the answers meet its condition.
 *
 * @param {{when: object, label: string}|undefined} variant The entry.
 * @param {Record<string, unknown>} values The answers so far.
 * @return {boolean} Whether it applies.
 *
 * @spec openspec/changes/action-field-label-when/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-another-label-while-another-answer-holds
 */
function variantApplies(variant, values) {
	if (!variant || typeof variant.label !== 'string' || variant.label === '') {
		return false
	}
	return conditionHolds(variant.when, values)
}

/** Per `labelWhen` op, whether an answer meets the condition's value. */
const LABEL_OPS = {
	eq: (value, answer) => answer === value,
	in: (value, answer) => Array.isArray(value) && value.includes(answer),
}

/**
 * Whether the answers meet a `{field, op: 'eq'|'in', value}` condition.
 *
 * @param {object|undefined} when The condition.
 * @param {Record<string, unknown>} values The answers so far.
 * @return {boolean} Whether it holds.
 *
 * @spec openspec/changes/action-field-label-when/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-another-label-while-another-answer-holds
 */
function conditionHolds(when, values) {
	const holds =
		when && Object.hasOwn(LABEL_OPS, when.op) ? LABEL_OPS[when.op] : null
	return holds !== null && holds(when.value, values[when.field])
}

/** The input a field's schema `input` hint renders as; any other hint is a text box. */
const INPUT_OF_HINT = {
	date: 'date',
	datetime: 'datetime-local',
	number: 'number',
	email: 'email',
}

/**
 * The input one field renders as. A file field is a file picker, a field with
 * options a select, a large field a textarea; otherwise the schema's `input`
 * hint (date, datetime, number, email) or a text box.
 *
 * @param {object} action The action.
 * @param {string} field The field.
 * @param {Array|undefined} options The field's resolved options, if any.
 * @return {string} One of file, select, textarea, date, datetime-local, number, email, text.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-schema-form-must-render-only-whitelisted-fields-req-srp-022
 */
export function fieldInput(action, field, options) {
	if (fileFields(action).includes(field)) {
		return 'file'
	}
	const providers = (action && action.optionsProviders) || {}
	if (Array.isArray(options) || providers[field]) {
		return 'select'
	}
	return textInputOf(fieldConfig(action, field))
}

/**
 * The input of a field that is no file and has no options.
 *
 * @param {{size?: string, input?: string}} config The field config.
 * @return {string} 'textarea' for a large field, else the hinted input or 'text'.
 */
function textInputOf(config) {
	if (config.size === 'large' || config.size === 'full') {
		return 'textarea'
	}
	return Object.hasOwn(INPUT_OF_HINT, config.input)
		? INPUT_OF_HINT[config.input]
		: 'text'
}

/**
 * The options a form knows without asking: every `static` provider.
 *
 * @param {object} action The action.
 * @return {Record<string, Array<{value: string, label: string}>>} Options per field.
 */
export function staticOptions(action) {
	const providers = (action && action.optionsProviders) || {}
	const out = {}
	for (const field of formFields(action)) {
		const provider = providers[field]
		if (provider && provider.type === 'static') {
			out[field] = Array.isArray(provider.options) ? provider.options : []
		}
	}
	return out
}

/**
 * The options the server filled in from a collection the subject reads
 * (`fieldConfigs.<field>.optionsFrom`): `options` as they are, or for a field
 * that `dependsOn` another, the options of the row that field holds (none
 * until one is chosen). An extra option reads in the page language.
 *
 * @param {object} action The action.
 * @param {{values?: Record<string, unknown>, language?: string}} answers The current answers and the page language, such as 'nl' or 'en'.
 * @return {Record<string, Array<{value: string, label: string}>>} Options per field.
 *
 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
 */
export function servedOptions(action, answers) {
	const configs = (action && action.fieldConfigs) || {}
	const out = {}
	for (const field of formFields(action)) {
		const list = servedField(configs[field], answers || {})
		if (list !== null) {
			out[field] = list
		}
	}
	return out
}

/**
 * One field's served options in the page language, or null when it has none.
 *
 * @param {object|undefined} config The field config.
 * @param {{values?: Record<string, unknown>, language?: string}} answers The current answers and the page language.
 * @return {Array<{value: string, label: string}>|null} The options.
 */
function servedField(config, answers) {
	if (!config || !config.optionsFrom) {
		return null
	}
	const list = servedList(config, answers.values || {})
	if (list === null) {
		return null
	}
	const declared = { optionsFrom: config.optionsFrom, language: answers.language }
	return list.map((option) => inLanguage(option, declared))
}

/**
 * A served field's options for the current answers, or null when it has none.
 *
 * @param {object} config The field config.
 * @param {Record<string, unknown>} values The current answers.
 * @return {Array<{value: string, label: string}>|null} The options.
 */
function servedList(config, values) {
	if (Array.isArray(config.options)) {
		return config.options
	}
	if (config.optionsByRow && typeof config.optionsByRow === 'object') {
		return chosenRowOptions(config, values)
	}
	return null
}

/**
 * The options of the row the `dependsOn` field holds; none until one is chosen.
 *
 * @param {object} config The field config with `optionsByRow`.
 * @param {Record<string, unknown>} values The current answers.
 * @return {Array<{value: string, label: string}>} The options.
 */
function chosenRowOptions(config, values) {
	const chosen = String(values[config.optionsFrom.dependsOn] ?? '')
	const options = config.optionsByRow[chosen]
	return Array.isArray(options) ? options : []
}

/**
 * An option with the label of its extra in the page language, when it is one.
 *
 * @param {{value: string, label: string}} option The option.
 * @param {{optionsFrom: object, language?: string}} declared The field's declaration and the page language.
 * @return {{value: string, label: string}} The option.
 */
function inLanguage(option, declared) {
	const label = extraLabel(option, declared)
	return label !== '' ? { ...option, label } : option
}

/**
 * The page-language label of the extra an option is, or '' when it is none.
 *
 * @param {{value: string, label: string}} option The option.
 * @param {{optionsFrom: object, language?: string}} declared The field's declaration and the page language.
 * @return {string} The label.
 */
function extraLabel(option, declared) {
	const extras = Array.isArray(declared.optionsFrom.extra)
		? declared.optionsFrom.extra
		: []
	const extra = extras.find((entry) => entry && entry.value === option.value)
	const label = ((extra && extra.labels) || {})[declared.language]
	return typeof label === 'string' ? label : ''
}

/**
 * The `collection` providers a form fetches through the subject-scoped api.
 *
 * @param {object} action The action.
 * @return {Array<[string, object]>} `[field, provider]` pairs.
 */
export function collectionProviders(action) {
	const providers = (action && action.optionsProviders) || {}
	return formFields(action)
		.filter(
			(field) => providers[field] && providers[field].type === 'collection',
		)
		.map((field) => [field, providers[field]])
}

/**
 * The values with every required select that offers exactly one option set to
 * that option, when it is still empty. A guardian with one child does not have
 * to pick that child; the select stays visible and can still be changed. A
 * value the resident already chose is never overwritten.
 *
 * @param {object} action The action.
 * @param {Record<string, string>} values The current values.
 * @param {Record<string, Array<{value: string, label: string}>>} options The resolved options per field.
 * @return {Record<string, string>} The values, with the single options filled in.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-schema-form-must-render-only-whitelisted-fields-req-srp-022
 */
export function withSingleOptions(action, values, options) {
	const out = { ...(values || {}) }
	for (const field of formFields(action)) {
		const only = singleOption(action, { field, options })
		if (isUnset(out[field]) && !isUnset(only)) {
			out[field] = String(only)
		}
	}
	return out
}

/**
 * Whether a value is missing: undefined, null or ''.
 *
 * @param {unknown} value The value.
 * @return {boolean} True when it is.
 */
function isUnset(value) {
	return value === undefined || value === null || String(value) === ''
}

/**
 * The value of the one option a required select offers, or undefined when
 * the field is no required select with exactly one option.
 *
 * @param {object} action The action.
 * @param {{field: string, options: Record<string, Array<{value: string}>>|null}} ask The field and the resolved options per field.
 * @return {string|undefined} The option's value.
 */
function singleOption(action, { field, options }) {
	const list = (options || {})[field]
	if (!offersOneOption(action, { field, list })) {
		return undefined
	}
	return list[0] && list[0].value
}

/**
 * Whether a field is a required select with exactly one option.
 *
 * @param {object} action The action.
 * @param {{field: string, list: Array|undefined}} ask The field and its resolved options.
 * @return {boolean}
 */
function offersOneOption(action, { field, list }) {
	return (
		fieldConfig(action, field).required === true
		&& fieldInput(action, field, list) === 'select'
		&& Array.isArray(list)
		&& list.length === 1
	)
}

/**
 * The value one input sends. A `datetime-local` value has no zone, so it is
 * sent as the ISO instant the resident meant in their own time.
 *
 * @param {string} input The input kind.
 * @param {string|number|null|undefined} value The input's value.
 * @return {string} The value to send.
 */
export function sentValue(input, value) {
	const text = value === null || value === undefined ? '' : String(value)
	if (input === 'datetime-local' && text !== '') {
		return instantOf(text)
	}
	return text
}

/**
 * A local moment as the ISO instant it is in the resident's own time; a
 * value that is no moment stays as typed.
 *
 * @param {string} text The `datetime-local` value.
 * @return {string} The instant.
 */
function instantOf(text) {
	const date = new Date(text)
	return Number.isNaN(date.getTime()) ? text : date.toISOString()
}

/**
 * The JSON type a field's value is sent in: the `valueType` the server read
 * from the schema (integer, number, boolean, array), else a number for a
 * number input or a count stepper, else a string.
 *
 * @param {object} action The action.
 * @param {string} field The field.
 * @return {'integer'|'number'|'boolean'|'array'|'string'} The type.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-form-must-send-each-value-in-the-type-its-field-declares
 * @spec openspec/changes/archive/2026-11-29-array-field-sent-as-a-list/specs/site-forms/spec.md#requirement-a-field-that-holds-a-list-must-be-sent-as-a-list
 */
export function valueTypeOf(action, field) {
	const config = fieldConfig(action, field)
	if (['integer', 'number', 'boolean', 'array'].includes(config.valueType)) {
		return config.valueType
	}
	if (config.widget === 'count') {
		return 'integer'
	}
	return config.input === 'number' ? 'number' : 'string'
}

/**
 * A typed answer as a number, with a decimal comma read as a point; null when
 * it is no number.
 *
 * @param {string} text The answer.
 * @return {number|null} The number.
 */
function numberOf(text) {
	const normal = String(text).trim().replace(',', '.')
	if (!/^-?\d+(\.\d+)?$/.test(normal)) {
		return null
	}
	return Number(normal)
}

/**
 * A typed answer as a boolean; null when it is neither yes nor no.
 *
 * @param {string} text The answer.
 * @return {boolean|null} The boolean.
 */
function booleanOf(text) {
	const normal = String(text).trim().toLowerCase()
	if (['true', '1', 'yes', 'ja'].includes(normal)) {
		return true
	}
	if (['false', '0', 'no', 'nee'].includes(normal)) {
		return false
	}
	return null
}

/** How an answer reads in each value type that is not text; null when it does not fit. */
const TYPED_READERS = new Map([
	['integer', numberOf],
	['number', numberOf],
	['boolean', booleanOf],
])

/**
 * One answer in the type its field declares. An answer that does not fit the
 * type is sent as typed, so the server's refusal names the field; the form's
 * own check catches it first.
 *
 * @param {string} type The value type.
 * @param {string} text The answer as typed.
 * @return {string|number|boolean} The value.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-form-must-send-each-value-in-the-type-its-field-declares
 */
export function typedValue(type, text) {
	const read = TYPED_READERS.get(type)
	if (read === undefined) {
		return text
	}
	const value = read(text)
	return value === null ? text : value
}

/** The inputs whose empty answer is no date, or no choice, and is left out of the body. */
const UNANSWERED_LEFT_OUT = ['date', 'datetime-local', 'select']

/**
 * The body a form sends: every whitelisted field that is not a file field,
 * each in the type its field declares. An empty text field sends ''; an empty
 * number, yes/no, list, date or choice field is left out, since '' is no
 * number, no list, no date and none of the options. A list field sends its
 * answer as a list of one.
 *
 * @param {object} action The action.
 * @param {Record<string, string>} values The typed values.
 * @param {Record<string, Array>} [options] The resolved options per field.
 * @return {Record<string, string|number|boolean>} The body.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-schema-form-must-render-only-whitelisted-fields-req-srp-022
 * @spec openspec/specs/site-forms/spec.md#requirement-a-form-must-send-each-value-in-the-type-its-field-declares
 * @spec openspec/changes/archive/2026-11-29-array-field-sent-as-a-list/specs/site-forms/spec.md#requirement-a-field-that-holds-a-list-must-be-sent-as-a-list
 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
 */
export function formBody(action, values, options = {}) {
	const files = fileFields(action)
	const body = {}
	for (const field of formFields(action)) {
		const value = files.includes(field)
			? undefined
			: sentField(field, { action, values, options })
		if (value !== undefined) {
			body[field] = value
		}
	}
	// A one-day answer to a range question sends its day as the end too (REQ-SDR-001).
	return withRangeEnds(action, values, body)
}

/**
 * One field's value as the body carries it, or undefined when it is left out.
 *
 * @param {string} field The field.
 * @param {{action: object, values: Record<string, string>|null, options: Record<string, Array>}} ask The action, the typed values and the resolved options.
 * @return {string|number|boolean|Array<string>|undefined} The value.
 */
function sentField(field, { action, values, options }) {
	const input = fieldInput(action, field, options[field])
	return sentAnswer(
		{ type: valueTypeOf(action, field), input },
		sentValue(input, (values || {})[field]),
	)
}

/**
 * One answer as the body carries it, or undefined when it is left out: text
 * as typed, a list as a list of one, any other type typed; an unanswered
 * date, choice, list, number or yes/no is left out.
 *
 * @param {{type: string, input: string}} kind The value type and the input kind.
 * @param {string} text The answer as typed.
 * @return {string|number|boolean|Array<string>|undefined} The value.
 *
 * @spec openspec/changes/archive/2026-11-29-array-field-sent-as-a-list/specs/site-forms/spec.md#requirement-a-field-that-holds-a-list-must-be-sent-as-a-list
 */
function sentAnswer(kind, text) {
	const { type, input } = kind
	if (text.trim() === '' && isLeftOutWhenEmpty(type, input)) {
		return undefined
	}
	if (type === 'array') {
		return [text]
	}
	return type === 'string' ? text : typedValue(type, text)
}

/**
 * Whether an unanswered field of a type and input is left out of the body.
 *
 * @param {string} type The value type.
 * @param {string} input The input kind.
 * @return {boolean} True when it is.
 */
function isLeftOutWhenEmpty(type, input) {
	return UNANSWERED_LEFT_OUT.includes(input) || type !== 'string'
}

/**
 * Whether an action is forwarded to its app's own endpoint rather than
 * written as a record.
 *
 * @param {object} action The action.
 * @return {boolean} True for an endpoint action.
 */
export function isEndpointAction(action) {
	return (
		Boolean(action)
		&& action.type !== 'create'
		&& action.type !== 'update'
		&& typeof action.endpoint === 'string'
		&& action.endpoint !== ''
	)
}

/**
 * The field of an action that carries the open record on a record page: a
 * create action's `recordField`, an endpoint action's `rowField`; '' for any
 * other action or one that names none.
 *
 * @param {object|null|undefined} action The resolved action.
 * @return {string} The field name, or ''.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-form-may-send-to-an-endpoint-action
 */
export function recordFieldOf(action) {
	if (!action) {
		return ''
	}
	const field =
		action.type === 'create'
			? action.recordField
			: isEndpointAction(action)
				? action.rowField
				: ''
	return typeof field === 'string' ? field : ''
}

/**
 * The inline error per field: a required field left empty, a required file
 * field without a file, or a date whose day, month and year make no real date.
 *
 * @param {object} action The action.
 * @param {Record<string, string>} values The typed values.
 * @param {Record<string, File[]>} files The picked files per field.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @return {Record<string, string>} The message per field; empty when all is well.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-schema-form-must-render-only-whitelisted-fields-req-srp-022
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-date-field-must-be-asked-as-day-month-and-year-req-smf-003
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-word-its-own-error-req-smf-006
 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
 */
export function fieldErrors(action, values, files, t) {
	const ask = {
		action,
		values: values || {},
		files: files || {},
		translate: translatorOr(t),
		fileNames: fileFields(action),
	}
	const errors = {}
	for (const field of formFields(action)) {
		const error = fieldError(field, ask)
		if (error !== null) {
			errors[field] = error
		}
	}
	// A range's last day is asked in its first day's question (REQ-SDR-001).
	return rangeErrors(action, ask.values, errors, {
		translate: ask.translate,
		labelOf: (field) => fieldLabel(action, field),
	})
}

/**
 * The inline error of one field, or null when it has none.
 *
 * @param {string} field The field.
 * @param {{action: object, values: object, files: object, translate: (key: string, vars?: object) => string, fileNames: string[]}} ask The action, the typed values, the picked files, the translator and the file fields.
 * @return {string|null} The message, or null.
 */
function fieldError(field, { action, values, files, translate, fileNames }) {
	const config = fieldConfig(action, field)
	const label = fieldLabel(action, field)
	const own = ownRequiredMessage(config)
	const required = config.required === true
	if (fileNames.includes(field)) {
		return fileError(
			{ required, own, label, translate },
			(files[field] || []).length,
		)
	}
	const value = values[field]
	if (isBlank(value)) {
		return requiredError({ required, own, label }, translate)
	}
	return answerError(value, { action, field, translate, label })
}

/**
 * The error of a file field: a required one with no file picked.
 *
 * @param {{required: boolean, own: string, label: string, translate: (key: string, vars?: object) => string}} field Whether it is required, the app's own words, its label and the translator.
 * @param {number} picked How many files are picked.
 * @return {string|null} The message, or null.
 */
function fileError({ required, own, label, translate }, picked) {
	if (!required || picked > 0) {
		return null
	}
	return own || translate('Please choose a file for {field}.', { field: label })
}

/**
 * The error of an empty field: a required one.
 *
 * @param {{required: boolean, own: string, label: string}} field Whether it is required, the app's own words and its label.
 * @param {(key: string, vars?: object) => string} translate The translator.
 * @return {string|null} The message, or null.
 */
function requiredError({ required, own, label }, translate) {
	if (!required) {
		return null
	}
	return own || translate('{field} is required.', { field: label })
}

/**
 * The app's own words for an empty required field, or '' (REQ-SMF-006).
 *
 * @param {object} config The field config.
 * @return {string} The message, or ''.
 */
function ownRequiredMessage(config) {
	return typeof config.requiredMessage === 'string'
		&& config.requiredMessage.trim() !== ''
		? config.requiredMessage
		: ''
}

/**
 * Whether an answer is missing or only whitespace.
 *
 * @param {unknown} value The answer.
 * @return {boolean} True when it is blank.
 */
function isBlank(value) {
	return value === undefined || value === null || String(value).trim() === ''
}

/**
 * The error of an answer that was given: not a real date, or not its type.
 *
 * @param {unknown} value The answer.
 * @param {{action: object, field: string, translate: (key: string, vars?: object) => string, label: string}} of The action, the field, the translator and the field's label.
 * @return {string|null} The message, or null.
 */
function answerError(value, of) {
	const { action, field, translate, label } = of
	if (fieldInput(action, field) === 'date' && dateProblem(value)) {
		return translate('{field}: enter a real date, for example 1 3 2026.', {
			field: label,
		})
	}
	const wrongType = typeProblem(valueTypeOf(action, field), String(value))
	return wrongType === '' ? null : translate(wrongType, { field: label })
}

/**
 * The message key for an answer that does not fit its type, or ''.
 *
 * @param {string} type The value type.
 * @param {string} text The answer.
 * @return {string} The English source string.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-form-must-send-each-value-in-the-type-its-field-declares
 */
function typeProblem(type, text) {
	if (type === 'number' && numberOf(text) === null) {
		return '{field}: enter a number, for example 8 or 7.5.'
	}
	if (type === 'integer' && !Number.isInteger(numberOf(text))) {
		return '{field}: enter a whole number, for example 8.'
	}
	return ''
}

/**
 * The words for each kind of value the server refused (`invalid`), by kind.
 */
const INVALID_KEYS = Object.freeze({
	number: '{field}: enter a number, for example 8 or 7.5.',
	integer: '{field}: enter a whole number, for example 8.',
	date: '{field}: enter a real date, for example 1 3 2026.',
	required: '{field} is required.',
})

/**
 * The server's refusal of a value per field (`invalid`, `{field: kind}`) as
 * the form's own errors, in plain words, only for fields the form shows.
 *
 * @param {object} action The action.
 * @param {Record<string, string>|undefined} invalid The answer's `invalid`.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @return {Record<string, string>} The message per field.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-refused-answer-must-say-in-plain-words-which-field-to-change
 */
export function invalidFieldErrors(action, invalid, t) {
	const translate = translatorOr(t)
	const out = {}
	for (const field of formFields(action)) {
		const kind = (invalid || {})[field]
		if (typeof kind !== 'string') {
			continue
		}
		out[field] = translate(
			INVALID_KEYS[kind] || '{field} is not filled in correctly. Check it.',
			{ field: fieldLabel(action, field) },
		)
	}
	return out
}

/** The message of each status that says why a form was refused. */
const REFUSAL_KEYS = new Map([
	[400, 'Not everything is filled in correctly. Check your answers.'],
	[422, 'Not everything is filled in correctly. Check your answers.'],
	[403, 'This can no longer be done for this item.'],
	[404, 'This can no longer be done for this item.'],
	[409, 'This can no longer be done for this item.'],
])

/**
 * The message for a refused form that names no field, by status: a refusal of
 * the answers (400, 422), an item that can no longer take it (403, 404, 409),
 * else a failure on the way.
 *
 * @param {number} status The answer's status; 0 for a network failure.
 * @return {string} The English source string.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-refused-answer-must-say-in-plain-words-which-field-to-change
 */
export function refusalKey(status) {
	return REFUSAL_KEYS.get(status) ?? 'Saving did not work.'
}

/**
 * An endpoint forward's answer (`{ok, status, body}`) in the shape a form's
 * `send` returns: the leaf app's `errors` and `invalid` kept, so a refusal
 * that names a field lands on that field.
 *
 * @param {{ok: boolean, status: number, body: object}} result The forward's answer.
 * @return {{ok: boolean, status: number, object: object, errors: object, invalid: object}} The send result.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-an-action-that-needs-input-must-open-its-form-before-it-sends
 */
export function forwardResult(result) {
	const body = (result && result.body) || {}
	const map = (value) => (value && typeof value === 'object' ? value : {})
	return {
		ok: Boolean(result && result.ok),
		status: (result && result.status) || 0,
		object: body,
		errors: map(body.errors),
		invalid: map(body.invalid),
	}
}

/**
 * The server's refusal per field as the form's own errors: the server sends
 * the action's `requiredMessage`, or '' for the site to word, and only for
 * fields the form shows (site-multi-step-forms REQ-SMF-024).
 *
 * @param {object} action The action.
 * @param {Record<string, string>|undefined} errors The answer's `errors`.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @return {Record<string, string>} The message per field.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-contribution-contract/spec.md#requirement-the-server-must-refuse-a-submit-that-leaves-a-required-field-empty-req-smf-024
 */
export function serverFieldErrors(action, errors, t) {
	const translate = translatorOr(t)
	const out = {}
	for (const field of formFields(action)) {
		const message = (errors || {})[field]
		if (typeof message !== 'string') {
			continue
		}
		out[field] =
			message.trim() !== ''
				? message
				: translate('{field} is required.', {
						field: fieldLabel(action, field),
					})
	}
	return out
}

/**
 * A row's value as the text a propose-change field starts from.
 *
 * @param {object|null} row The row.
 * @param {string} field The field.
 * @return {string} The text.
 */
function rowText(row, field) {
	const value = row ? row[field] : undefined
	return value === null || value === undefined ? '' : String(value)
}

/**
 * The starting values of a propose-change form: the row's own values.
 *
 * @param {object} action The `propose-change` action.
 * @param {object|null} row The row.
 * @return {Record<string, string>} The values.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-resident-must-be-able-to-propose-a-change-req-srp-024
 */
export function proposalStart(action, row) {
	const out = {}
	for (const field of (action && action.proposable) || []) {
		out[field] = rowText(row, field)
	}
	return out
}

/**
 * Only the fields whose value changed, as `{property, proposedValue}` pairs.
 *
 * @param {object} action The `propose-change` action.
 * @param {object|null} row The row.
 * @param {Record<string, string>} values The edited values.
 * @return {Array<{property: string, proposedValue: string}>} The changes.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-resident-must-be-able-to-propose-a-change-req-srp-024
 */
export function proposedChanges(action, row, values) {
	return ((action && action.proposable) || [])
		.filter(
			(field) => rowText(row, field) !== String((values || {})[field] ?? ''),
		)
		.map((field) => ({
			property: field,
			proposedValue: String((values || {})[field] ?? ''),
		}))
}

/**
 * This subject's proposals on one record.
 *
 * @param {Array<object>} mine Every proposal the subject made.
 * @param {object} action The `propose-change` action.
 * @param {string} rowId The record.
 * @return {Array<object>} The proposals on that record.
 */
export function proposalsOn(mine, action, rowId) {
	return (Array.isArray(mine) ? mine : []).filter(
		(p) =>
			p
			&& p.subjectId === rowId
			&& p.subjectRegister === action.register
			&& p.subjectSchema === action.schema,
	)
}

/**
 * The words for a proposal's state, so the state reads as text, not colour.
 *
 * @param {string} state The state.
 * @return {string} The English source string.
 */
export function proposalStateKey(state) {
	return (
		{
			queued: 'Waiting for review',
			accepted: 'Accepted',
			rejected: 'Rejected',
			withdrawn: 'Withdrawn',
		}[state] || String(state || '')
	)
}

/**
 * The file input an endpoint form on a page offers: its `files` declaration
 * `{field, max, maxBytes, label?}` on an `endpoint-forward` action, else
 * null (an-endpoint-form-may-carry-files).
 *
 * @param {object} action The action.
 * @return {{field: string, max: number, maxBytes: number, label?: string}|null} The slot.
 *
 * @spec openspec/changes/an-endpoint-form-may-carry-files/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-form-may-carry-the-files-the-resident-adds
 */
export function endpointFileSlot(action) {
	const files = action && action.files
	if (action?.type !== 'endpoint-forward' || !hasFileField(files)) {
		return null
	}
	return files
}

/**
 * Whether a `files` declaration names its field.
 *
 * @param {object|undefined} files The declaration.
 * @return {boolean} True when `field` is a non-empty string.
 */
function hasFileField(files) {
	return Boolean(files) && typeof files.field === 'string' && files.field !== ''
}

/**
 * Whether a picked file is larger than the slot's limit.
 *
 * @param {File|null} file The file.
 * @param {{maxBytes: number}} slot The slot.
 * @return {boolean} True when it is.
 */
function isTooLarge(file, slot) {
	return (
		Number.isInteger(slot.maxBytes) && Boolean(file) && file.size > slot.maxBytes
	)
}

/**
 * Why the files picked for an endpoint form are refused before sending:
 * more than the slot allows, or one larger than its limit; null when they fit.
 *
 * @param {{max: number, maxBytes: number}} slot The slot.
 * @param {Array<File>} files The picked files.
 * @return {{key: string, vars: object}|null} The words to show, or null.
 *
 * @spec openspec/changes/an-endpoint-form-may-carry-files/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-form-may-carry-the-files-the-resident-adds
 */
export function fileSlotRefusal(slot, files) {
	const picked = Array.isArray(files) ? files : []
	if (Number.isInteger(slot.max) && picked.length > slot.max) {
		return { key: 'Add up to {max} files.', vars: { max: slot.max } }
	}
	const large = picked.filter((file) => isTooLarge(file, slot))
	if (large.length > 0) {
		return {
			key: 'These files are too large: {files}',
			vars: { files: large.map((file) => file.name).join(', ') },
		}
	}
	return null
}
