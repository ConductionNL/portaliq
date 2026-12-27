// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// One `{name}` placeholder filler for the site's translators and templates,
// so each slice stops carrying its own copy of the same loop.
//
// @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030

/**
 * Fill `{name}` placeholders: every occurrence of each name, the value as text.
 *
 * @param {string} text The text.
 * @param {Record<string, string|number>} [vars] The values.
 * @return {string} The filled text.
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
 */
export function fillPlaceholders(text, vars) {
	let out = String(text)
	for (const [name, value] of Object.entries(vars || {})) {
		out = out.split(`{${name}}`).join(String(value))
	}
	return out
}
