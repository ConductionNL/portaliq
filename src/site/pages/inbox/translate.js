/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The translator the inbox, messages, news and tasks screens use. The shell
 * hands every page a `t(key, vars)`. Where that translator knows a key, its
 * answer wins; where it does not (it answers the key back), this folder's own
 * strings.js answers, so a screen never shows an English key on a Dutch page.
 *
 * Imports only strings.js, so node can test it.
 */

import { readsEnglish } from '../../../shared/readingLanguage.js'
import strings from './strings.js'

/**
 * Fill `{name}` placeholders.
 *
 * @param {string} text The text.
 * @param {Record<string, string|number>} [vars] The values.
 * @return {string} The filled text.
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
 */
export function interpolate(text, vars) {
	let out = String(text)
	for (const [name, value] of Object.entries(vars || {})) {
		out = out.split(`{${name}}`).join(String(value))
	}
	return out
}

/**
 * The page language: the given one, else the document's, else Dutch.
 *
 * @param {string} [locale] The locale the shell passed.
 * @return {string} `nl` or `en`.
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
 */
export function pageLocale(locale) {
	const raw =
		locale
		|| (typeof document !== 'undefined' && document.documentElement?.lang)
		|| 'nl'
	return readsEnglish(raw) ? 'en' : 'nl'
}

/**
 * Whether the shell answered with a real translation of a key.
 *
 * @param {unknown} shell The shell's answer.
 * @param {string} key The key.
 * @param {object} [vars] The values for the key's slots.
 * @return {boolean} True when it is a text other than the key itself.
 */
function isTranslation(shell, key, vars) {
	return (
		typeof shell === 'string'
		&& shell !== ''
		&& shell !== key
		&& shell !== interpolate(key, vars)
	)
}

/**
 * A translator over the shell's `t`, falling back to this folder's strings.
 *
 * @param {((key: string, vars?: object) => string)|null} t The shell's translator, or null.
 * @param {string} [locale] The page language.
 * @return {(key: string, vars?: object) => string} The translator.
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
 */
export function withStrings(t, locale) {
	return withBundles(strings, t, locale)
}

/**
 * A translator over the shell's `t`, falling back to the given `{nl, en}`
 * strings, for any folder of pages that keeps its own.
 *
 * @param {{nl: object, en?: object}} bundles The folder's strings by language.
 * @param {((key: string, vars?: object) => string)|null} t The shell's translator, or null.
 * @param {string} [locale] The page language.
 * @return {(key: string, vars?: object) => string} The translator.
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-account-pages-speak-the-pages-language
 */
export function withBundles(bundles, t, locale) {
	const bundle = bundles[pageLocale(locale)] || bundles.en || bundles.nl
	const translate = (key, vars) => {
		const own = interpolate(bundle[key] || key, vars)
		if (typeof t !== 'function') {
			return own
		}
		const shell = t(key, vars)
		return isTranslation(shell, key, vars) ? shell : own
	}
	// Pass on the portal's own words (src/site/lib/portalTexts.js).
	if (typeof t === 'function' && t.portalWords) {
		translate.portalWords = t.portalWords
	}
	return translate
}
