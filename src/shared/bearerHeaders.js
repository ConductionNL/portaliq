/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Request headers with the resident's bearer when there is one, shared by
 * the site's small clients and the embed frame's draft client.
 */

import { withPagePortal } from './pagePortal.js'

/**
 * The request headers, with the bearer when there is one.
 *
 * @param {string} token The resident's bearer, or ''.
 * @param {boolean} json Whether a JSON body is sent.
 * @return {object} The headers.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export function bearerHeaders(token, json) {
	const headers = { Accept: 'application/json' }
	if (json) {
		headers['Content-Type'] = 'application/json'
	}
	if (token) {
		headers.Authorization = `Bearer ${token}`
	}
	withPagePortal(headers)
	return headers
}
