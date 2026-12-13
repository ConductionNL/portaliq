/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The rules behind `FieldListForm.vue`, as plain functions: which control a
 * meta field gets, how a stored value shows in it, how a typed value is
 * stored, and which required fields are still empty
 * (pages-on-shared-widget-gallery REQ-PGW-001, design D2).
 *
 * The field kinds are those the page designer's inspector supports today, so
 * an author keeps every control when the shared dialog replaces it.
 */

import { recordListChoice } from './recordLists.js'
import { reportCaseTypeChoice } from './reportCaseTypes.js'

/** The control each field kind gets; an unknown kind gets a text input. */
const CONTROL_OF_KIND = {
	string: 'text',
	number: 'number',
	boolean: 'checkbox',
	text: 'textarea',
	json: 'json',
	markdown: 'markdown',
	block: 'select',
	recordList: 'select',
	reportCaseType: 'select',
	// A fixed list of choices the field carries itself (`options`).
	choice: 'select',
}

/**
 * The one control a field is edited with.
 *
 * A field with a `picker` keeps its own control and adds the public source
 * picker on top when the app declares choices, as the inspector does.
 *
 * @param {{name: string, kind: string, picker?: string}} field The meta field.
 * @return {string} One of text, number, checkbox, textarea, json, markdown, select.
 */
export function controlOf(field) {
	return CONTROL_OF_KIND[field.kind] || 'text'
}

/**
 * A stored value as the control shows it.
 *
 * @param {{kind: string}} field The meta field.
 * @param {unknown} value The stored value.
 * @return {string|boolean} The control's value.
 */
export function toControlValue(field, value) {
	if (field.kind === 'boolean') {
		return Boolean(value)
	}

	if (value === undefined || value === null) {
		return ''
	}

	if (field.kind === 'json') {
		return JSON.stringify(value, null, 2)
	}

	return String(value)
}

/**
 * A typed value as it is stored. An empty control stores nothing.
 *
 * @param {{kind: string}} field The meta field.
 * @param {string|boolean} raw What the control holds.
 * @return {{value: unknown}|{error: string}} The value to store, or why it cannot be.
 */
export function fromControlValue(field, raw) {
	if (field.kind === 'boolean') {
		return { value: Boolean(raw) }
	}

	if (typeof raw !== 'string' || raw.trim() === '') {
		return { value: undefined }
	}

	if (field.kind === 'number') {
		const number = Number(raw)
		return Number.isFinite(number)
			? { value: number }
			: { error: 'not-a-number' }
	}

	if (field.kind === 'json') {
		try {
			return { value: JSON.parse(raw) }
		} catch {
			return { error: 'not-json' }
		}
	}

	return { value: raw }
}

/**
 * Whether a stored value counts as filled in.
 *
 * @param {unknown} value The stored value.
 * @return {boolean} False for nothing, blank text and an empty list.
 */
function isFilled(value) {
	if (value === undefined || value === null) {
		return false
	}

	if (typeof value === 'string') {
		return value.trim() !== ''
	}

	if (Array.isArray(value)) {
		return value.length > 0
	}

	return true
}

/**
 * The required fields a content leaves empty.
 *
 * @param {Array<{name: string, required?: boolean}>} fields The meta fields.
 * @param {object} content The content to check.
 * @return {Array<string>} The names of the empty required fields, in field order.
 */
export function missingRequired(fields, content) {
	const values = content || {}
	return (fields || [])
		.filter((field) => field.required && !isFilled(values[field.name]))
		.map((field) => field.name)
}

/**
 * Whether a `form` placement has nowhere to send to: no bound form row
 * (`formId`) and no fields of its own. The visitor then sees "Dit formulier
 * is niet beschikbaar.", so the designer treats it as unfinished: the first
 * dialog opens on it and Cancel removes it (REQ-PIE-003).
 *
 * @param {string} widgetKey The widget key.
 * @param {object} content The placement's props.
 * @return {boolean} True for a `form` without a destination.
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-widget-with-a-shared-configuration-form-must-be-configured-through-it-req-pie-003
 */
export function formLacksDestination(widgetKey, content) {
	if (widgetKey !== 'form') {
		return false
	}
	const values = content || {}
	return !isFilled(values.formId) && !isFilled(values.fields)
}

/**
 * A content with its empty values left out, so a form stores what the
 * inspector stored: only the props an author set.
 *
 * @param {object} content The form's content.
 * @return {object} The content without undefined values.
 */
export function storedContent(content) {
	const out = {}
	for (const [name, value] of Object.entries(content || {})) {
		if (value !== undefined) {
			out[name] = value
		}
	}

	return out
}

/**
 * The choices of a select field, from what the host loaded.
 *
 * @param {{kind: string}} field The meta field.
 * @param {{blocks?: Array<object>, recordLists?: Array<object>, reportCaseTypes?: Array<object>}} choices What the host loaded.
 * @return {Array<{value: string, label: string}>} The options, without the empty one.
 */
export function selectOptions(field, choices) {
	const all = choices || {}
	if (field.kind === 'choice') {
		return (Array.isArray(field.options) ? field.options : []).map((option) => ({
			value: String(option.value),
			label: String(option.label || option.value),
		}))
	}

	if (field.kind === 'block') {
		return (all.blocks || []).map((block) => ({
			value: String(block.id),
			label: String(block.title || block.id),
		}))
	}

	if (field.kind === 'recordList') {
		return (all.recordLists || []).map((recordList) => ({
			value: `${recordList.app}/${recordList.id}`,
			label: `${recordList.label} (${recordList.app})`,
		}))
	}

	if (field.kind === 'reportCaseType') {
		return (all.reportCaseTypes || []).map((caseType) => ({
			value: String(caseType.id),
			label: `${caseType.label} (${caseType.app})`,
		}))
	}

	return []
}

/**
 * The option a select field shows for a content.
 *
 * @param {{name: string, kind: string}} field The meta field.
 * @param {object} content The form's content.
 * @return {string} The option's value, '' when none is chosen.
 */
export function selectValue(field, content) {
	const values = content || {}
	if (field.kind === 'recordList') {
		return values.app && values.list ? `${values.app}/${values.list}` : ''
	}

	if (field.kind === 'reportCaseType') {
		return values.caseType ? String(values.caseType) : ''
	}

	const value = values[field.name]
	return value === undefined || value === null ? '' : String(value)
}

/**
 * The props a chosen option sets. A record list sets its app and list, a
 * report case type its register and schema too, so they never disagree.
 *
 * @param {{name: string, kind: string}} field The meta field.
 * @param {object} choices What the host loaded.
 * @param {string} value The chosen option's value, '' for none.
 * @return {object} The props to set; undefined clears one.
 */
export function selectWrites(field, choices, value) {
	const all = choices || {}
	if (field.kind === 'recordList') {
		return recordListChoice(all.recordLists, value)
	}

	if (field.kind === 'reportCaseType') {
		return reportCaseTypeChoice(all.reportCaseTypes, value)
	}

	return { [field.name]: value === '' ? undefined : value }
}
