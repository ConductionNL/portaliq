// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * How a plain field of the request form is drawn, without Vue (board
 * FormFields): the input's type and keyboard, its width, and which fields
 * count as mixing required and optional answers.
 *
 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
 */

/** The input types the browser is given as they are. */
const NATIVE = ['text', 'email', 'tel', 'number', 'date', 'url']

/**
 * The width of each kind of input on the board, as a class suffix: `s` for a
 * time, `m` for a BSN, an amount or a plate, `l` for an IBAN, `xl` for an
 * e-mail address and `default` for the rest.
 */
const WIDTHS = {
	time: 's',
	amount: 'm',
	'nl-licence-plate': 'm',
	bsn: 'm',
	iban: 'l',
	email: 'xl',
}

/**
 * Whether a field asks for a time of day.
 *
 * @param {object} field The field.
 * @return {boolean}
 */
export function isTime(field) {
	return field?.type === 'time'
}

/**
 * Whether a field asks for an amount in euro.
 *
 * @param {object} field The field.
 * @return {boolean}
 */
export function isAmount(field) {
	return field?.type === 'amount'
}

/**
 * Whether a field asks for a Dutch licence plate.
 *
 * @param {object} field The field.
 * @return {boolean}
 */
export function isPlate(field) {
	return field?.format === 'nl-licence-plate'
}

/**
 * The attributes of a plain field's input: its type, its keyboard and its
 * width class. A time and an amount are text boxes, as the board draws them;
 * an amount opens the keyboard with a decimal comma.
 *
 * @param {object} field The field.
 * @return {{type: string, inputmode: string|undefined, width: string}} The attributes.
 */
export function inputOf(field) {
	const type = NATIVE.includes(field?.type) ? field.type : 'text'
	const width = WIDTHS[field?.format] || WIDTHS[field?.type] || 'default'
	return { type, inputmode: inputmodeOf(field), width }
}

/**
 * The keyboard a field opens: decimal for an amount, numeric for a BSN.
 *
 * @param {object} field The field.
 * @return {string|undefined} The input mode.
 */
function inputmodeOf(field) {
	if (isAmount(field)) {
		return 'decimal'
	}
	return field?.format === 'bsn' ? 'numeric' : undefined
}

/**
 * Whether each field must be filled in, for the line that explains
 * "niet verplicht". An address block counts as a required field with an
 * optional part, since its addition is never required.
 *
 * @param {Array<object>} fields The fields on the form.
 * @return {boolean[]} One flag per answer the resident sees.
 */
export function requiredFlags(fields) {
	const flags = []
	for (const field of Array.isArray(fields) ? fields : []) {
		flags.push(field.required === true)
		if (field.type === 'addressNL') {
			flags.push(false)
		}
	}
	return flags
}
