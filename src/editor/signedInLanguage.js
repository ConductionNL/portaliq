/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The signed-in editor's Nextcloud language, read from the instance's user
 * API. The edit mode and the buildiq square both speak it, so the square's
 * menu and the edit bar read in the same language.
 */

import { editorLanguage } from './editorLanguage.js'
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
 * The signed-in editor's base language, such as `nl`.
 *
 * @param {string} fallback The language to use when the user's cannot be read, such as the page's.
 * @param {(url: string) => Promise<object|null>} [fetchJson] Reads a JSON document; the OCS reader by default.
 * @return {Promise<string>} The base language.
 *
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-portal-editor-speaks-the-editors-nextcloud-language
 */
export function signedInLanguage(fallback, fetchJson = fetchOcsJson) {
	return editorLanguage({
		fetchJson,
		url: instanceUrl('/ocs/v2.php/cloud/user?format=json'),
		fallback,
	})
}
