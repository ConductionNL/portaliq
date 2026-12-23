// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Where a link to a way in leads. No Vue, so the specs run it as node.
//
// @spec openspec/specs/portaliq-cms/spec.md#requirement-the-account-way-in-may-ask-for-its-fields-in-the-page

/**
 * Where a link to a way in leads: the way's own address, or for a way whose
 * fields sit in the portal's sign-in page, that page.
 *
 * A client never meets the platform's staff login: the account route only
 * mints the portal session after the in-page form signed the visitor in.
 *
 * @param {{href: string, inPage?: boolean}} route The way in.
 * @param {string} pageHref The address of the portal's sign-in page.
 * @return {string} The address a link leads to.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-account-way-in-may-ask-for-its-fields-in-the-page
 */
export function wayLinkHref(route, pageHref) {
	return route?.inPage === true && pageHref ? pageHref : String(route?.href ?? '')
}
