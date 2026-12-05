/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

/**
 * The language a site module reads in, and the tag its dates and numbers use.
 *
 * A module carries its own words for some languages. It reads the page's
 * language when it carries it and English otherwise: Dutch only on a Dutch
 * page, so a French page never mixes Dutch from one module with English from
 * another. Dates and numbers follow the same language as the words around them.
 *
 * @spec openspec/changes/site-french-and-german/specs/site-chrome/spec.md#requirement-a-language-a-site-module-does-not-carry-reads-english-req-sfg-001
 */

const FORMAT_TAGS = {
	nl: 'nl-NL',
	en: 'en-GB',
	fr: 'fr-FR',
	de: 'de-DE',
}

/**
 * The language a module reads in.
 *
 * @param {string} [locale]  The page's locale, such as `nl`, `en-GB` or `fr`; empty reads Dutch.
 * @param {Array<string>} [carried] The languages the module carries.
 * @return {string} A two-letter language the module carries, else `en`.
 */
export function textLanguage(locale, carried = ['nl', 'en']) {
	const short = String(locale || 'nl')
		.slice(0, 2)
		.toLowerCase()
	return carried.includes(short) ? short : 'en'
}

/**
 * The BCP 47 tag for the dates and numbers of a module.
 *
 * @param {string} [locale]  The page's locale; empty reads Dutch.
 * @param {Array<string>} [carried] The languages the module carries.
 * @return {string} Such as `nl-NL` or `en-GB`.
 */
export function formatTag(locale, carried = ['nl', 'en']) {
	return FORMAT_TAGS[textLanguage(locale, carried)] || 'en-GB'
}

/**
 * Whether a module reads English for this locale.
 *
 * @param {string} [locale]  The page's locale.
 * @param {Array<string>} [carried] The languages the module carries.
 * @return {boolean}
 */
export function readsEnglish(locale, carried = ['nl', 'en']) {
	return textLanguage(locale, carried) === 'en'
}
