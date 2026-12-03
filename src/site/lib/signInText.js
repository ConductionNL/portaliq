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
	const own = auth && typeof auth === 'object' ? auth : {}
	const all =
		own.translations && typeof own.translations === 'object'
			? own.translations
			: {}
	const lang = String(locale || '')
	const block = all[lang] || all[lang.split('-')[0]]
	if (!block || typeof block !== 'object') {
		return own
	}
	const out = { ...own }
	for (const key of ['modeLabels', 'signInPage']) {
		if (block[key] && typeof block[key] === 'object') {
			out[key] = block[key]
		} else {
			delete out[key]
		}
	}
	return out
}
