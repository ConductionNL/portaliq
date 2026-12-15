// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The short line a heading may carry above it (boards conduction/PtTeam,
// PtEnvironment, PtDocuments: 'Account en team · Gemeente Zuiddrecht'). It may
// name the signed-in organisation with `{organisationName}`; without one, that
// part and the separator before it are left out, so a half line never shows.
// No Vue, so node tests it.
//
// @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010

/**
 * The eyebrow's words with the organisation filled in.
 *
 * @param {unknown} template The widget's `eyebrow`.
 * @param {string} organisation The signed-in organisation's name, or ''.
 * @return {string} The line, or ''.
 */
export function eyebrowLine(template, organisation) {
	const text = typeof template === 'string' ? template.trim() : ''
	if (text === '') {
		return ''
	}
	const name = String(organisation || '').trim()
	if (name !== '') {
		return text.replaceAll('{organisationName}', name)
	}
	return text
		.replace(/\s*[·|,-]?\s*\{organisationName\}\s*/g, ' ')
		.replace(/\s+/g, ' ')
		.trim()
}
