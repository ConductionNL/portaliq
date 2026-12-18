// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.

/**
 * The values of the choice fields a `form` widget can carry, and the one check
 * the plain field rules do not make: a checkbox group's minimum
 * (site-nlds-widget-palette design D1 and D4).
 *
 * Kept apart from FormBlock so a node test holds the rules without a DOM.
 *
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
 */

/**
 * The options chosen so far, as a list, whatever the value held.
 *
 * @param {object} field A radio or checkboxes field.
 * @param {*} value Its current value.
 * @return {Array<string>} The chosen options.
 *
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
 */
export function chosenList(field, value) {
	if (Array.isArray(value)) {
		return value.filter((option) => typeof option === 'string')
	}
	return typeof value === 'string' && value !== '' ? [value] : []
}

/**
 * The value after the visitor ticks or unticks OPTION.
 *
 * A radio holds one option as a string. Checkboxes hold a list in the order of
 * the declared options, so two visitors who tick the same boxes submit the
 * same value whatever order they clicked in.
 *
 * @param {object} field A radio or checkboxes field.
 * @param {*} value Its current value.
 * @param {string} option The option.
 * @param {boolean} checked Whether it is now ticked.
 * @return {string|Array<string>} The new value.
 *
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
 */
export function chosenValue(field, value, option, checked) {
	if (field.type === 'radio') {
		return checked ? option : ''
	}
	const chosen = new Set(chosenList(field, value))
	if (checked) {
		chosen.add(option)
	} else {
		chosen.delete(option)
	}
	const declared = Array.isArray(field.options) ? field.options : []
	return declared.filter((candidate) => chosen.has(candidate))
}

/**
 * The message per checkbox group that has fewer ticks than its minimum.
 *
 * A group nobody ticked is the required rule's to judge, not this one's: an
 * optional group may stay empty, and only a started answer must reach the
 * minimum.
 *
 * @param {Array<object>} fields The declared fields.
 * @param {object} values The values per field id.
 * @return {Record<string, string>} The message per field id.
 *
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
 */
export function minimumErrors(fields, values) {
	const errors = {}
	for (const field of Array.isArray(fields) ? fields : []) {
		const message = minimumMessage(field, values || {})
		if (message !== '') {
			errors[field.id] = message
		}
	}
	return errors
}

/**
 * @param {object} field A declared field.
 * @param {object} values The values per field id.
 * @return {string} The message for a checkbox group below its minimum, else ''.
 */
function minimumMessage(field, values) {
	if (!hasMinimum(field)) {
		return ''
	}
	const count = chosenList(field, values[field.id]).length
	return count > 0 && count < field.minimum
		? `Kies er minstens ${field.minimum} bij ${field.label}.`
		: ''
}

/**
 * @param {object} field A declared field.
 * @return {boolean} True for a checkbox group with a minimum of two or more.
 */
function hasMinimum(field) {
	return (
		field?.type === 'checkboxes'
		&& Number.isInteger(field.minimum)
		&& field.minimum >= 2
	)
}

/**
 * A date field's earliest or latest date as `yyyy-mm-dd`, or '' when the
 * editor left it empty or typed something that is not a real date.
 *
 * @param {*} value The `earliest` or `latest` setting.
 * @return {string} The limit, or ''.
 *
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
 */
export function dateLimit(value) {
	const text = typeof value === 'string' ? value.trim() : ''
	const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(text)
	if (!match) {
		return ''
	}
	const [year, month, day] = match.slice(1).map(Number)
	return isRealDate(year, month, day) ? text : ''
}

/**
 * @param {number} year The year.
 * @param {number} month The month, 1 to 12.
 * @param {number} day The day of the month.
 * @return {boolean} True when the date exists on the calendar.
 */
function isRealDate(year, month, day) {
	const date = new Date(Date.UTC(year, month - 1, day))
	return date.getUTCFullYear() === year
		&& date.getUTCMonth() === month - 1
		&& date.getUTCDate() === day
}

/**
 * `yyyy-mm-dd` as the visitor reads it: `d-m-yyyy`.
 *
 * @param {string} iso A real date.
 * @return {string} The date in Dutch order.
 */
function readableDate(iso) {
	const [year, month, day] = iso.split('-').map(Number)
	return `${day}-${month}-${year}`
}

/**
 * The message per date field whose answer lies before its earliest or after
 * its latest date (site-nlds-widget-palette D1, Date Picker: earliest, latest).
 *
 * Only a whole `yyyy-mm-dd` answer is compared; an empty or half-typed date is
 * the required and date rules' to judge. ISO dates compare as strings.
 *
 * @param {Array<object>} fields The declared fields.
 * @param {object} values The values per field id.
 * @return {Record<string, string>} The message per field id.
 *
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
 */
export function dateRangeErrors(fields, values) {
	const errors = {}
	for (const field of Array.isArray(fields) ? fields : []) {
		const message = dateRangeMessage(field, values || {})
		if (message !== '') {
			errors[field.id] = message
		}
	}
	return errors
}

/**
 * @param {object} field A declared field.
 * @param {object} values The values per field id.
 * @return {string} The message for a date field answered out of range, else ''.
 */
function dateRangeMessage(field, values) {
	const answer = field?.type === 'date' ? dateLimit(values[field.id]) : ''
	return answer === '' ? '' : rangeMessage(field, answer)
}

/**
 * @param {object} field A date field.
 * @param {string} answer A whole `yyyy-mm-dd` answer.
 * @return {string} The message when the answer is before the earliest or after the latest date, else ''.
 */
function rangeMessage(field, answer) {
	const earliest = dateLimit(field.earliest)
	const latest = dateLimit(field.latest)
	if (earliest !== '' && answer < earliest) {
		return `Kies bij ${field.label} een datum op of na ${readableDate(earliest)}.`
	}
	if (latest !== '' && answer > latest) {
		return `Kies bij ${field.label} een datum op of voor ${readableDate(latest)}.`
	}
	return ''
}
