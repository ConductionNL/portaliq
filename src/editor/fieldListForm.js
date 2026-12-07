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

/** The control each field kind gets; an unknown kind gets a text input. */
const CONTROL_OF_KIND = {
	string: 'text',
	number: 'number',
	boolean: 'checkbox',
	text: 'textarea',
	json: 'json',
	markdown: 'markdown',
}

/**
 * The one control a field is edited with.
 *
 * A field with a `picker` keeps its own control and adds the public source
 * picker on top when the app declares choices, as the inspector does.
 *
 * @param {{name: string, kind: string, picker?: string}} field The meta field.
 * @return {string} One of text, number, checkbox, textarea, json, markdown.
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
