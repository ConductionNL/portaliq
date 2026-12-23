/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The signed-in editor's Nextcloud language, read from the instance's user
 * API. The edit mode and the buildiq square both speak it, so the square's
 * menu and the edit bar read in the same language.
 */

import { runtimeConfig } from '../site/lib/contentApi.js'
import { baseLanguage, editorLanguage } from './editorLanguage.js'
import { instanceUrl } from './instanceUrl.js'

/**
 * Read a JSON document with the session's cookies, as the OCS API asks.
 *
 * @param {string} url The address.
 * @return {Promise<object|null>} The body, null when the answer is not ok.
 */
function fetchOcsJson(url) {
	return fetch(url, {
		headers: { Accept: 'application/json', 'OCS-APIRequest': 'true' },
		credentials: 'include',
	}).then((response) => (response.ok ? response.json() : null))
}

/**
 * The signed-in user's language as the site shell sent it (`userLanguage` in
 * the portal config), or null when this shell does not send it.
 *
 * The shell sends it so the site never has to ask `/ocs/v2.php/cloud/user`:
 * on a portal host (mijn.conduction.nl) that path is not the site's, the host
 * sends it on to the instance's own address, and the page's
 * Content-Security-Policy blocks the call (portal-signed-in-load-1222).
 *
 * @return {string|null} The language ('' when signed out), or null.
 */
function shellLanguage() {
	try {
		const configured = runtimeConfig().userLanguage
		return typeof configured === 'string' ? configured : null
	} catch {
		return null
	}
}

/**
 * The signed-in editor's base language, such as `nl`.
 *
 * @param {string} fallback The language to use when the user's cannot be read, such as the page's.
 * @param {(url: string) => Promise<object|null>} [fetchJson] Reads a JSON document; the OCS reader by default.
 * @param {string|null} [configured] The language the shell sent; read from the portal config by default.
 * @return {Promise<string>} The base language.
 *
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-portal-editor-speaks-the-editors-nextcloud-language
 */
export function signedInLanguage(
	fallback,
	fetchJson = fetchOcsJson,
	configured = shellLanguage(),
) {
	if (typeof configured === 'string') {
		return Promise.resolve(
			baseLanguage(configured) || baseLanguage(fallback) || 'en',
		)
	}
	return editorLanguage({
		fetchJson,
		url: instanceUrl('/ocs/v2.php/cloud/user?format=json'),
		fallback,
	})
}
