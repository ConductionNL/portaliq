/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

/**
 * A configured text in the page's language.
 *
 * Portal-level texts were one language only, so an English page read them in
 * Dutch. A value may now be the text itself or a map per language
 * (`{nl: '…', en: '…'}`): the current language's entry, else the Dutch one,
 * else ''.
 *
 * @param {string|object|null|undefined} value  The text, or the text per language.
 * @param {string}                       locale The page's language, such as `en` or `en-GB`.
 * @return {string} The trimmed text, or ''.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-may-carry-a-utility-bar-and-one-action-req-hub-001
 */
export function inLanguage(value, locale = '') {
	if (typeof value === 'string') {
		return value.trim()
	}
	return isTextMap(value) ? perLanguage(value, locale) : ''
}

/**
 * Whether a value is a map per language: an object, not null, not a list.
 *
 * @param {unknown} value The value.
 * @return {boolean}
 */
function isTextMap(value) {
	return value !== null && typeof value === 'object' && !Array.isArray(value)
}

/**
 * The text of a map per language: the page language's, else the Dutch one.
 *
 * @param {object} value The text per language.
 * @param {string} locale The page's language.
 * @return {string} The trimmed text, or ''.
 */
function perLanguage(value, locale) {
	const language = String(locale || '')
		.toLowerCase()
		.split(/[-_]/)[0]
	const key = [language, 'nl'].find((k) => k !== '' && hasText(value[k]))
	return key === undefined ? '' : value[key].trim()
}

/**
 * Whether a value is a string with text besides whitespace.
 *
 * @param {unknown} text The value.
 * @return {boolean}
 */
function hasText(text) {
	return typeof text === 'string' && text.trim() !== ''
}
