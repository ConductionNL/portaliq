// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * A portal's authentication block in the page language: the sign-in cards
 * (`modeLabels`) and the page text (`signInPage`) of `translations[locale]`,
 * else of its language (`en` for `en-GB`), else the site's own. The server
 * already wrote each translation over the site's own text, so a language's
 * block is complete.
 *
 * @param {object|null|undefined} auth The portal's public `authentication`.
 * @param {string} [locale] The page language.
 * @return {object} The block, with `modeLabels` and `signInPage` of that language.
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sign-in-page-may-speak-each-language-of-the-site
 */
export function authenticationIn(auth, locale) {
	const own = isObject(auth) ? auth : {}
	const block = blockOf(own, locale)
	if (!isObject(block)) {
		return own
	}
	return withBlockKeys(own, block)
}

/**
 * The translated block of the page language, else of its base language.
 *
 * @param {object} own The site's own block.
 * @param {string} [locale] The page language.
 * @return {unknown} The block, or undefined.
 */
function blockOf(own, locale) {
	const all = isObject(own.translations) ? own.translations : {}
	const lang = String(locale || '')
	return all[lang] || all[lang.split('-')[0]]
}

/**
 * The block with the language's `modeLabels` and `signInPage` over it; a key
 * the language lacks is dropped.
 *
 * @param {object} own The site's own block.
 * @param {object} block The language's block.
 * @return {object} A copy.
 */
function withBlockKeys(own, block) {
	const out = { ...own }
	for (const key of ['modeLabels', 'signInPage']) {
		if (isObject(block[key])) {
			out[key] = block[key]
		} else {
			delete out[key]
		}
	}
	return out
}

/**
 * Whether a value is a non-null object.
 *
 * @param {unknown} value The value.
 * @return {boolean}
 */
function isObject(value) {
	return Boolean(value) && typeof value === 'object'
}
