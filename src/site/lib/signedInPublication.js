// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A publication only signed-in readers may open (opencatalogi
// publications-for-signed-in-readers REQ-PSR-003). OpenCatalogi answers an
// anonymous read with 404. A resident who is signed in on the portal is read
// for through portaliq's own route, which adds the portal's key and the
// session's level server side. A visitor without a session, on a link the
// page marks as sign-in, is asked to log in instead of told it does not exist.
//
// @spec openspec/specs/portal-federated-search/spec.md#requirement-a-signed-in-reader-opens-a-publication-for-signed-in-readers-req-psr-003

/**
 * The trusted-read route, next to the content API: `.../api/content` becomes
 * `.../api/site/publications/<id>/signed-in`.
 *
 * @param {string} apiBase The content API base.
 * @param {string} id The publication id.
 * @return {string} The route.
 */

import { withPagePortal } from '../../shared/pagePortal.js'
/**
 *
 * @param apiBase
 * @param id
 */
export function signedInUrlFrom(apiBase, id) {
	return (
		String(apiBase || '').replace(/\/api\/content\/?$/, '')
		+ '/api/site/publications/'
		+ encodeURIComponent(String(id || ''))
		+ '/signed-in'
	)
}

/**
 * Whether a signed-in read can be made: a publication, a bearer and a fetch.
 *
 * @param {string} id The publication id.
 * @param {{token: string, fetchImpl: unknown}} options The resident's bearer and the fetch.
 * @return {boolean}
 */
function canRead(id, { token, fetchImpl }) {
	return Boolean(token) && Boolean(id) && typeof fetchImpl === 'function'
}

/**
 * A body that is a plain object, else null.
 *
 * @param {unknown} body The parsed body.
 * @return {object|null} The body, or null.
 */
function objectOrNull(body) {
	return body && typeof body === 'object' && !Array.isArray(body) ? body : null
}

/**
 * Read a publication for the signed-in resident.
 *
 * @param {string} id The publication id.
 * @param {{apiBase: string, token: string, fetchImpl?: (url: string, init: object) => Promise<object>}} options The content API base, the resident's bearer and the fetch to use.
 * @return {Promise<object|null>} The publication, or null when there is no session or the resident may not read it.
 */
export async function readForSignedInReader(
	id,
	{ apiBase, token, fetchImpl = globalThis.fetch },
) {
	if (!canRead(id, { token, fetchImpl })) {
		return null
	}

	try {
		const response = await fetchImpl(signedInUrlFrom(apiBase, id), {
			headers: withPagePortal({
				Accept: 'application/json',
				Authorization: `Bearer ${token}`,
			}),
		})
		if (response.ok !== true) {
			return null
		}
		const body = await response.json()
		return objectOrNull(body)
	} catch {
		return null
	}
}

/**
 * Whether a miss should become a login prompt: the anonymous read answered 404,
 * the page marks the link as sign-in, and the visitor has no session to read with.
 *
 * @param {number} status The anonymous read's status.
 * @param {{signIn: boolean, hasSession: boolean}} where What the page says and whether the tab holds a session.
 * @return {boolean} True to show the login prompt.
 */
export function asksToSignIn(status, { signIn, hasSession }) {
	return status === 404 && signIn === true && hasSession !== true
}
