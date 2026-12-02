/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

import { ACCOUNT_ROUTE } from '../../shared/portalNav.js'
import { runtimeConfig } from './contentApi.js'
import { addressOfRoute } from './siteAddress.js'

/** The own area's list of cases. */
export const MY_CASES_ROUTE = `${ACCOUNT_ROUTE}/cases`

/**
 * The address of "Mijn zaken" on the portal the page is served as: the site
 * address of the cases route, or the route as a query when the page address
 * cannot be read.
 *
 * @param {string} [href] The page address; the window's by default.
 * @param {object} [config] The site's runtime config; the page's by default.
 * @return {string} The address.
 *
 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/specs/portal-form-statements/spec.md#requirement-the-confirmation-page-and-mail-follow-the-forms-settings-req-fci-003
 */
export function myCasesAddress(href, config) {
	try {
		return addressOfRoute(
			MY_CASES_ROUTE,
			href ?? window.location.href,
			config ?? runtimeConfig(),
		).toString()
	} catch {
		return `?route=${encodeURIComponent(MY_CASES_ROUTE)}`
	}
}
