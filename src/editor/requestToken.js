/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The request token the editor's writes carry on the site page.
 *
 * `/site` renders the whole document itself, so it carries no request token,
 * and the retry `@nextcloud/axios` makes on a CSRF refusal fetches a new one
 * from `generateUrl('/csrftoken')`, which guesses the webroot from the address
 * and misses on a pretty-URL instance (`/apps/index.php/csrftoken`). The
 * editor asks the instance itself, at the address `instanceUrl()` resolves.
 *
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-an-editor-must-be-able-to-edit-a-page-in-place-on-the-portal-req-pie-006
 */

/**
 * Fetch the signed-in editor's request token and hand it to `set`.
 *
 * @param {object} deps The dependencies.
 * @param {(url: string, init: object) => Promise<Response>} deps.fetch The fetch.
 * @param {string} deps.url The instance's `/csrftoken` address.
 * @param {(token: string) => void} deps.set Stores the token for the editor's requests.
 * @return {Promise<boolean>} Whether a token was set.
 */
export async function primeRequestToken({ fetch, url, set }) {
	try {
		const response = await fetch(url, { credentials: 'same-origin' })
		if (!response.ok) {
			return false
		}
		const { token } = await response.json()
		if (typeof token !== 'string' || token === '') {
			return false
		}
		set(token)
		return true
	} catch {
		return false
	}
}
