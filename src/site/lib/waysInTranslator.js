// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The translator of the ways into the site (identity-ways-in-screens), apart
// from waysIn.js: its strings (waysInStrings.js) are read only on the sign-in
// screens, which load on demand, so they stay out of the site entry
// (public-bundle-budget, site-content S18). Framework-free, as waysIn.js:
// the node tests import it directly.

import strings from './waysInStrings.js'

/**
 * The translator the ways in use: the site's own `t` first, then
 * waysInStrings.js for a key the site's bundle does not carry yet, as the
 * site's slices do (the collection pages' translate.js).
 *
 * @param {Function} t The site's translator.
 * @param {string} locale The page language.
 * @return {Function} `(key, vars) => text`.
 *
 * @spec openspec/changes/archive/2026-10-02-identity-ways-in-screens/tasks.md#T08
 */
export function waysInTranslator(t, locale) {
	const lang = String(locale || 'nl')
		.toLowerCase()
		.split(/[-_]/)[0]
	const own = strings[lang] || strings.en
	return function translate(key, vars) {
		const site = siteText(t, key)
		const text = site !== key || !Object.hasOwn(own, key) ? site : own[key]
		return withVariables(text, vars)
	}
}

/**
 * The site's own text for a key, or the key without a site translator.
 *
 * @param {(key: string) => string} t The site's translator.
 * @param {string} key The English source key.
 * @return {string} The text.
 */
function siteText(t, key) {
	return typeof t === 'function' ? t(key) : key
}

/**
 * A text with every `{name}` replaced by its value.
 *
 * @param {string} text The text.
 * @param {object} [vars] The values by name.
 * @return {string} The filled text; the text as it is without values.
 */
function withVariables(text, vars) {
	let filled = text
	for (const [name, value] of Object.entries(vars || {})) {
		filled = String(filled).split(`{${name}}`).join(String(value))
	}
	return filled
}
