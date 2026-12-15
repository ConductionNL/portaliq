// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What a sensitive endpoint action answered, read for the reveal block
// (keepiq portal-handover, boards conduction/PtCredentialReveal and
// commonground/PtCredentialReveal). The values live only in the open
// component: nothing here stores, caches or logs them.

/**
 * The values a sensitive answer reveals: `fields` as a list of
 * `{label, value}`, or `values` as a map of label to value. Only text and
 * numbers are kept, each once, at most 20.
 *
 * @param {object|null} body The relayed answer.
 * @return {Array<{label: string, value: string}>} The values, in order.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */
export function revealedFields(body) {
	if (!body || typeof body !== 'object') {
		return []
	}
	const pairs = Array.isArray(body.fields)
		? body.fields.map((field) => [field?.label, field?.value])
		: Object.entries(isPlainObject(body.values) ? body.values : {})
	const out = []
	for (const [label, value] of pairs) {
		const text = typeof value === 'number' ? String(value) : value
		if (
			typeof label === 'string'
			&& label.trim() !== ''
			&& typeof text === 'string'
			&& text !== ''
		) {
			out.push({ label: label.trim(), value: text })
		}
	}
	return out.slice(0, 20)
}

/**
 * @param {unknown} value A value.
 * @return {boolean} Whether it is a plain object.
 */
function isPlainObject(value) {
	return Boolean(value) && typeof value === 'object' && !Array.isArray(value)
}

/**
 * The seconds a revealed value stays on screen: the action's own, else 60.
 *
 * @param {object} action The sensitive action.
 * @return {number} Whole seconds, 10 to 600.
 */
export function revealSeconds(action) {
	const seconds = Number(action?.hideAfterSeconds)
	return Number.isInteger(seconds) && seconds >= 10 && seconds <= 600
		? seconds
		: 60
}

/**
 * The time left as the countdown reads it, `m:ss`.
 *
 * @param {number} seconds Seconds left.
 * @return {string} The time left.
 */
export function timeLeft(seconds) {
	const whole = Math.max(0, Math.floor(seconds))
	return `${Math.floor(whole / 60)}:${String(whole % 60).padStart(2, '0')}`
}
