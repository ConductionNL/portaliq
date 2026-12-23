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
	if (value === null || typeof value !== 'object' || Array.isArray(value)) {
		return ''
	}
	const language = String(locale || '')
		.toLowerCase()
		.split(/[-_]/)[0]
	for (const key of [language, 'nl']) {
		if (
			key !== ''
			&& typeof value[key] === 'string'
			&& value[key].trim() !== ''
		) {
			return value[key].trim()
		}
	}
	return ''
}
