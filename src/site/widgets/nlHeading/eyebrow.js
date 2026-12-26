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
 */
function valuesOf(names) {
	const given =
		names && typeof names === 'object' ? names : { organisationName: names }
	return Object.fromEntries(
		PLACEHOLDERS.map((key) => [key, String(given[key] || '').trim()]),
	)
}

/**
 * The eyebrow's words with the organisation and the person filled in.
 *
 * @param {unknown} template The widget's `eyebrow`.
 * @param {string|object} names The signed-in organisation's name (or ''), or
 *   `{organisationName, personName}`.
 * @return {string} The line, or ''.
 */
export function eyebrowLine(template, names) {
	let text = typeof template === 'string' ? template.trim() : ''
	if (text === '') {
		return ''
	}
	const values = valuesOf(names)
	for (const key of PLACEHOLDERS) {
		const token = `{${key}}`
		if (!text.includes(token)) {
			continue
		}
		text =
			values[key] !== ''
				? text.replaceAll(token, values[key])
				: text.replace(new RegExp(`\\s*[·|,-]?\\s*\\{${key}\\}\\s*`, 'g'), ' ')
	}
	// A placeholder left out at the start leaves its separator behind it.
	return text
		.replace(/\s+/g, ' ')
		.trim()
		.replace(/^(?:[·|,-]\s+)+/, '')
		.trim()
}
