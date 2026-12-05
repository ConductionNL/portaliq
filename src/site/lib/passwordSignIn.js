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
 * @spec openspec/changes/portal-sign-in-in-page/specs/portaliq-cms/spec.md#requirement-the-account-way-in-may-ask-for-its-fields-in-the-page
 */
export function platformAddresses(href) {
	const address = String(href || '')
	const match = APP_ROUTE.exec(address)
	const root = match ? match[1] : '/index.php'
	return {
		login: `${root}/login`,
		token: `${root}/csrftoken`,
		// The platform only follows a path on its own host.
		redirect: address.startsWith('/') && !address.startsWith('//') ? address : '',
	}
}
