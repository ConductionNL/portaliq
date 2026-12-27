// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.

import { linkAddress as configuredAddress } from '../components/forms/linkedText.js'
import { runtimeConfig } from './contentApi.js'
import { linkAddress } from './shellData.js'
import { addressOfRoute } from './siteAddress.js'

/**
 * A site route as its address on this site, from the page on screen: the
 * portal and the language stay.
 *
 * @param {string} route The site route.
 * @param {string} here The address on screen.
 * @return {string} The address.
 */
function addressFrom(route, here) {
	return addressOfRoute(route, here, runtimeConfig()).toString()
}

/**
 * The href of a link authored on a block (hero action, location map,
 * contact form): a site route in the site's own addressing, so it opens in
 * a new tab as well; a language link or anything else as `linkAddress`
 * gives it. In a server render (no window) the href stays as authored.
 *
 * @param {string} href The authored destination.
 * @return {string} The href.
 *
 * @spec openspec/specs/site-navigation/spec.md#requirement-a-block-link-to-a-site-page-carries-the-sites-own-address
 */
export function blockLinkAddress(href) {
	if (typeof window === 'undefined') {
		return href
	}
	return linkAddress(href, (route) => addressFrom(route, window.location.href))
}

/**
 * The address a link in a form's configuration opens (the cards beside a
 * form, its back link): a site route becomes that page's address on this
 * site, anything else stays as configured.
 *
 * @param {string} href The configured address.
 * @return {string} The address.
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
 */
export function formLinkAddress(href) {
	return configuredAddress(href, (route) =>
		addressFrom(route, globalThis.location?.href ?? ''),
	)
}
