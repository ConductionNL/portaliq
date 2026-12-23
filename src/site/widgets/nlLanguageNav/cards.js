// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The language choice drawn as choice cards (board conduction/PtAccount,
// 'Taal en weergave'): one card per portal language, the one in effect
// checked, and choosing a card opens the same page in that language.
//
// @spec openspec/specs/portaliq-cms/spec.md#requirement-the-language-switch-offers-the-portals-locales-and-the-choice-reaches-the-content

/**
 * The cards: one per entry, with the author's line for that language.
 *
 * @param {Array<{locale: string, label: string}>} entries The switch's entries.
 * @param {object|null} descriptions The author's line per language tag.
 * @return {Array<{value: string, label: string, description: string}>} The options.
 */
export function languageCardOptions(entries, descriptions) {
	const lines =
		descriptions && typeof descriptions === 'object' ? descriptions : {}
	return (Array.isArray(entries) ? entries : []).map((entry) => ({
		value: entry.locale,
		label: entry.label,
		description:
			typeof lines[entry.locale] === 'string' ? lines[entry.locale] : '',
	}))
}

/**
 * The address a chosen card opens, or '' for the language already in effect.
 *
 * @param {Array<{locale: string, href: string}>} entries The switch's entries.
 * @param {string} locale The chosen language.
 * @param {string} current The language in effect.
 * @return {string} The address to open, or ''.
 */
export function addressOfChoice(entries, locale, current) {
	if (locale === current) {
		return ''
	}
	const entry = (Array.isArray(entries) ? entries : []).find(
		(candidate) => candidate.locale === locale,
	)
	return entry?.href || ''
}
