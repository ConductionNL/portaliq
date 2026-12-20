/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The portal a page names in its query, and the header that tells the server.
 *
 * Two portals served from one host (`?portal=<slug>`) share a tab's session
 * store, and the host alone cannot tell them apart. Every call that carries the
 * resident's bearer names the page's portal, so the server refuses a bearer
 * minted for another portal (PortalSessionScope). A page that names no portal
 * sends nothing: its host decides.
 *
 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-session-must-be-scoped-to-the-portal-that-minted-it
 */

/** The header the server reads the named portal from (RequestedPortalInterface::HEADER). */
export const PORTAL_HEADER = 'X-Portaliq-Portal'

/**
 * The portal the page names in its query (`?portal=<slug>`), or ''.
 *
 * @return {string} The slug.
 */
export function pagePortal() {
	try {
		const value = new URLSearchParams(String(window.location?.search || '')).get(
			'portal',
		)
		return typeof value === 'string' ? value.trim() : ''
	} catch {
		return ''
	}
}

/**
 * Name the page's portal on a request's headers when they carry a bearer,
 * unless the caller already named one. An anonymous request is left alone.
 *
 * @param {object} headers The request headers; changed in place.
 * @return {object} The same headers.
 */
export function withPagePortal(headers) {
	const portal = pagePortal()
	if (headers.Authorization && portal !== '' && !headers[PORTAL_HEADER]) {
		headers[PORTAL_HEADER] = portal
	}
	return headers
}
