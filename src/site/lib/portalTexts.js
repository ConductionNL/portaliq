/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A PORTAL'S OWN WORDS FOR THE SITE'S STRINGS.
 *
 * The site's strings are worded once for every portal. A portal may give
 * some of them its own words, per language (`texts`, by language code and
 * then by the English source string): a portal that speaks to its visitors
 * with "je" words the strings the site words with "u". Imports nothing, so
 * a node test runs it as is.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-word-the-sites-own-strings
 */

/**
 * The portal's strings for a language: the full code first (`nl-be`), then
 * its base (`nl`).
 *
 * @param {object|null|undefined} texts The portal's `texts`.
 * @param {string} locale The page language.
 * @return {Record<string, string>} The strings, possibly empty.
 */
export function portalTextsFor(texts, locale) {
	if (!texts || typeof texts !== 'object') {
		return {}
	}
	const code = String(locale || '').toLowerCase()
	const base = code.split('-')[0]
	return { ...(texts[base] || {}), ...(code !== base ? texts[code] || {} : {}) }
}

/**
 * A translator that shows the portal's own words where it gives them, with
 * the same `{placeholder}` filling, and the site's otherwise.
 *
 * @param {(key: string, vars?: object) => string} t The site's translator.
 * @param {object|null|undefined} texts The portal's `texts`.
 * @param {string} locale The page language.
 * @return {(key: string, vars?: object) => string} The translator to use.
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-word-the-sites-own-strings
 */
export function withPortalTexts(t, texts, locale) {
	const own = portalTextsFor(texts, locale)
	if (Object.keys(own).length === 0) {
		return t
	}
	return (key, vars) => {
		if (typeof own[key] !== 'string' || own[key] === '') {
			return t(key, vars)
		}
		let text = own[key]
		for (const [name, value] of Object.entries(vars || {})) {
			text = text.split(`{${name}}`).join(String(value))
		}
		return text
	}
}
