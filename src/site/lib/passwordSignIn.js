// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Where the account's fields in the page post (portal-sign-in-in-page): the
// instance's own sign-in and request token, found from the account route's
// address, which already carries the instance's sub-folder and, without
// pretty URLs, its `/index.php`. Imports nothing, so node specs run it as is.

const APP_ROUTE = /^(.*?)\/apps\/portaliq\//

/**
 * @param {string} href The account route (`<root>/apps/portaliq/portal/api/session/nextcloud?…`).
 * @return {{login: string, token: string, redirect: string}} The sign-in, its token and the route to return to.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-account-way-in-may-ask-for-its-fields-in-the-page
 */
export function platformAddresses(href) {
	const address = String(href || '')
	const match = APP_ROUTE.exec(address)
	const root = match ? match[1] : '/index.php'
	return {
		login: `${root}/login`,
		token: `${root}/csrftoken`,
		// The platform only follows a path on its own host.
		redirect:
			address.startsWith('/') && !address.startsWith('//') ? address : '',
	}
}

/**
 * The request token a platform page carries in its `<head data-requesttoken>`.
 *
 * The platform's own sign-in page stores the token in the visitor's session
 * while it renders, so a token read from it is one the sign-in accepts. A
 * token from `/csrftoken` is not always stored for a visitor without a
 * session yet, and the sign-in then sends them to its own page.
 *
 * @param {string} html The page.
 * @return {string} The token, '' when the page carries none.
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-account-way-in-may-ask-for-its-fields-in-the-page
 */
export function requestTokenFromPage(html) {
	const match = /data-requesttoken="([^"]*)"/.exec(String(html || ''))
	if (!match) {
		return ''
	}
	return match[1]
		.replace(/&#0?43;/g, '+')
		.replace(/&#0?61;/g, '=')
		.replace(/&#0?47;/g, '/')
		.replace(/&quot;/g, '"')
		.replace(/&amp;/g, '&')
}
