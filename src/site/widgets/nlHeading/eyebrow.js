// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The short line a heading may carry above it (boards conduction/PtTeam,
// PtEnvironment, PtDocuments: 'Account en team · Gemeente Zuiddrecht';
// PtAccount: 'Account · Fatima el Idrissi'). It may name the signed-in
// organisation with `{organisationName}` and the signed-in person with
// `{personName}`; a placeholder without a value is left out with the
// separator before it, so a half line never shows. No Vue, so node tests it.
//
// @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
// @spec openspec/changes/account-eyebrow-person-name/tasks.md#task-1

const PLACEHOLDERS = ['organisationName', 'personName']

/**
 * The values an eyebrow may name.
 *
 * @param {string|object} names The organisation's name, or `{organisationName, personName}`.
 * @return {Record<string, string>} Each placeholder's value, trimmed, or ''.
 * @spec openspec/changes/account-eyebrow-person-name/tasks.md#task-1
 */
function valuesOf(names) {
	const given =
		names && typeof names === 'object' ? names : { organisationName: names }
	return Object.fromEntries(
		PLACEHOLDERS.map((key) => [key, String(given[key] || '').trim()]),
	)
}

/**
 * One placeholder filled in, or left out with the separator before it.
 *
 * @param {string} text The line so far.
 * @param {[string, string]} entry The placeholder's name and its value, or ''.
 * @return {string} The line.
 * @spec openspec/changes/account-eyebrow-person-name/tasks.md#task-1
 */
function fill(text, [key, value]) {
	const token = `{${key}}`
	if (value !== '') {
		// A function, so a name holding "$&" or "$'" is written as it is.
		return text.replaceAll(token, () => value)
	}
	return text.replace(new RegExp(`\\s*[·|,-]?\\s*\\{${key}\\}\\s*`, 'g'), ' ')
}

/**
 * The eyebrow's words with the organisation and the person filled in.
 *
 * @param {unknown} template The widget's `eyebrow`.
 * @param {string|object} names The signed-in organisation's name (or ''), or
 *   `{organisationName, personName}`.
 * @return {string} The line, or ''.
 * @spec openspec/changes/account-eyebrow-person-name/tasks.md#task-1
 */
export function eyebrowLine(template, names) {
	const text = typeof template === 'string' ? template.trim() : ''
	if (text === '') {
		return ''
	}
	const values = valuesOf(names)
	const filled = Object.entries(values).reduce(fill, text)
	// A placeholder left out at the start leaves its separator behind it.
	return filled
		.replace(/\s+/g, ' ')
		.trim()
		.replace(/^(?:[·|,-]\s+)+/, '')
		.trim()
}
