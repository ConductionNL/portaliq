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

/**
 * Where the portal's own reset posts ("Vergeten?"), found from the account
 * route: the same auth edge, `identity/password-reset`, and the portal the
 * route names. Empty when the route is not this app's account route on this
 * host, so the form then falls back to the link it was given.
 *
 * @param {string} href The account route (`<root>/apps/portaliq/portal/api/session/nextcloud?portal=…`).
 * @return {{url: string, portal: string}} The reset address and the portal.
 * @spec openspec/changes/client-password-reset-in-the-portal/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
 */
export function resetAddress(href) {
	const address = String(href || '')
	const match = /^(\/(?!\/).*?)\/session\/nextcloud(?:\?(.*))?$/.exec(address)
	if (!match) {
		return { url: '', portal: '' }
	}
	const portal = new URLSearchParams(match[2] || '').get('portal') || ''
	return { url: `${match[1]}/identity/password-reset`, portal }
}

/**
 * Ask the portal's own reset for a set-password link. The answer says
 * nothing about the address, so only a refused request is a failure.
 *
 * @param {{url: string, portal: string, email: string}} ask The reset address, the portal and the address as typed.
 * @param {typeof fetch} fetchImpl The fetch to use.
 * @return {Promise<boolean>} True when the request was accepted.
 * @spec openspec/changes/client-password-reset-in-the-portal/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
 */
export async function requestReset({ url, portal, email }, fetchImpl = fetch) {
	try {
		const body = JSON.stringify({ portal, email })
		const response = await fetchImpl(url, { ...JSON_POST, body })
		return response.ok
	} catch {
		return false
	}
}

/** The request a JSON post to this app sends, without its body. */
const JSON_POST = Object.freeze({
	method: 'POST',
	credentials: 'same-origin',
	headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
})
