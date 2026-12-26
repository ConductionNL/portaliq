// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The initials an avatar shows for a name, for the admin's conversations and
// the site's header chip, record switcher and own-account card alike.
// Imports nothing, so the node tests read it directly.

/**
 * The initials of a name: the first letter of its first and of its last word
 * ("Sanne de Vries" reads "SV", "Sanne" reads "S").
 *
 * @param {string} name The name.
 * @return {string} One or two capitals, '' for an empty name.
 * @spec openspec/specs/portal-profile/spec.md#requirement-you-see-your-own-account-req-ipp-001
 */
export function initialsOf(name) {
	const words = nameWords(name)
	if (words.length === 0) {
		return ''
	}
	const last = words.length > 1 ? words[words.length - 1][0] : ''
	return (words[0][0] + last).toUpperCase()
}

/**
 * The words of a name, without empty ones.
 *
 * @param {unknown} name The name.
 * @return {Array<string>} Its words, none for an empty name.
 * @spec openspec/specs/portal-profile/spec.md#requirement-you-see-your-own-account-req-ipp-001
 */
export function nameWords(name) {
	return String(name || '')
		.trim()
		.split(/\s+/)
		.filter(Boolean)
}
