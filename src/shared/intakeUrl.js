/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The address of one intake endpoint, on its own so the embed frame's small
 * bundle can reach the draft routes without the site's intake client.
 */

/**
 * The URL of one intake endpoint.
 *
 * The portal slug travels when the site knows it: inside Nextcloud the site is
 * served for a named portal, and the endpoints would otherwise resolve the
 * portal from the host alone and answer 404.
 *
 * @param {string} base  The portal API base, e.g. `/apps/portaliq/portal/api`.
 * @param {string} path  The endpoint path, e.g. `/intake/catalogue`.
 * @param {object} query Query parameters; empty values are left out.
 * @return {string} The URL, relative to the origin.
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-citizens-entry-point-is-composed-content-listing-the-published-catalogue-req-pifo-006
 */
export function intakeUrl(base, path, query = {}) {
	const params = new URLSearchParams()
	for (const [key, value] of Object.entries(query)) {
		if (value !== undefined && value !== null && value !== '') {
			params.set(key, String(value))
		}
	}

	const search = params.toString()
	return `${String(base || '').replace(/\/$/, '')}${path}${search ? `?${search}` : ''}`
}
