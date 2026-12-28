/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The language the portal editor speaks, and the library catalogue it brings.
 *
 * The site is a standalone document: its `lang` is the language of the page's
 * content, chosen by the portal and the visitor's browser, and Nextcloud's
 * layout, which normally loads an app's translations, is not on it. The editor
 * is Nextcloud's own interface, so it reads the signed-in editor's Nextcloud
 * language and falls back to the page's only when that cannot be read.
 */

/**
 * The base language of a language tag: `nl` for `nl_NL` or `nl-BE`.
 *
 * @param {unknown} tag The tag.
 * @return {string} The lower-case base language, or '' for no tag.
 */
export function baseLanguage(tag) {
	return String(tag || '')
		.trim()
		.toLowerCase()
		.split(/[-_]/)[0]
}

/**
 * The editor's language: the signed-in user's Nextcloud language as the
 * instance's user API states it, else the fallback.
 *
 * @param {object} options Where to read it.
 * @param {(url: string) => Promise<object|null>} options.fetchJson Reads a JSON document, null when it cannot.
 * @param {string} options.url The address of the instance's user API.
 * @param {string} options.fallback The language to use when the user's cannot be read.
 * @return {Promise<string>} The base language, such as `nl`.
 *
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-portal-editor-speaks-the-editors-nextcloud-language
 */
export async function editorLanguage({ fetchJson, url, fallback }) {
	const body = await Promise.resolve()
		.then(() => fetchJson(url))
		.catch(() => null)
	return baseLanguage(body?.ocs?.data?.language) || baseLanguage(fallback) || 'en'
}

/**
 * A nextcloud-vue catalogue as the entries `register('nextcloud-vue', …)`
 * takes: its translations, and each plural under the identifier
 * `translatePlural()` looks up, which the English catalogue's plural names.
 *
 * @param {{translations?: object, plurals?: object}} bundle The language's catalogue.
 * @param {{plurals?: object}} english The English catalogue.
 * @return {object} The entries.
 *
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-portal-editor-speaks-the-editors-nextcloud-language
 */
export function libraryEntries(bundle, english) {
	const entries = { ...(bundle?.translations || {}) }
	for (const [singular, forms] of Object.entries(bundle?.plurals || {})) {
		const plural = english?.plurals?.[singular]?.[1]
		if (plural && Array.isArray(forms)) {
			entries[`_${singular}_::_${plural}_`] = forms
		}
	}
	return entries
}
