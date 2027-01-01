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
 * What the platform's answer to the in-page sign-in means, read from the
 * address the post ended on after the platform's own redirects: its sign-in
 * page again is a wrong password, its challenge page is a second step, any
 * other page is a visitor who is signed in.
 *
 * @param {string} finalUrl The address the post ended on.
 * @param {string} loginAddress The platform's sign-in address (`<root>/login`).
 * @return {'signed-in'|'wrong-password'|'second-step'} The outcome.
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-nextcloud-account-login/spec.md#scenario-a-wrong-password-stays-on-the-portal-page
 */
export function loginOutcome(finalUrl, loginAddress) {
	const path = pathOf(finalUrl)
	if (path === null) {
		return 'wrong-password'
	}
	const login = withoutIndex(String(loginAddress || ''))
	if (path === login) {
		return 'wrong-password'
	}
	return path.startsWith(`${login}/challenge`) ? 'second-step' : 'signed-in'
}

/**
 * A path without its `/index.php` prefix and trailing slashes.
 *
 * @param {string} path The path.
 * @return {string} The bare path.
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-nextcloud-account-login/spec.md#scenario-a-wrong-password-stays-on-the-portal-page
 */
function withoutIndex(path) {
	return path.replace(/^\/index\.php(?=\/|$)/, '').replace(/\/+$/, '')
}

/**
 * The bare path of an address, null when there is none or it is unreadable.
 *
 * @param {string} finalUrl The address.
 * @return {string|null} The path.
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-nextcloud-account-login/spec.md#scenario-a-wrong-password-stays-on-the-portal-page
 */
function pathOf(finalUrl) {
	if (!finalUrl) {
		return null
	}
	try {
		return withoutIndex(
			new URL(String(finalUrl), 'https://portal.invalid').pathname,
		)
	} catch {
		return null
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

/** The request a JSON post to this app sends, without its body. */
const JSON_POST = Object.freeze({
	method: 'POST',
	credentials: 'same-origin',
	headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
})

/**
 * Where the portal's own reset posts ("Vergeten?"), found from the account
 * route: the same auth edge, `identity/password-reset`, and the portal the
 * route names. Empty when the route is not this app's account route on this
 * host, so the form then falls back to the link it was given.
 *
 * @param {string} href The account route (`<root>/apps/portaliq/portal/api/session/nextcloud?portal=…`).
 * @return {{url: string, portal: string}} The reset address and the portal.
 * @spec openspec/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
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
 * @spec openspec/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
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

/**
 * The account and token of a mailed set-password link, read from the page's
 * address (`?resetUser=…&resetToken=…`). Both must be there, or the page shows
 * no new-password form.
 *
 * @param {string} hash The page's address fragment (`#resetUser=&resetToken=`).
 * @return {{userId: string, token: string}|null} The link's parts, or null.
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
 */
export function resetLinkOf(hash) {
	// The mail carries the link in the address fragment, so it never reaches a server log or a referrer.
	const params = new URLSearchParams(String(hash || '').replace(/^#/, ''))
	const userId = (params.get('resetUser') || '').trim()
	const token = (params.get('resetToken') || '').trim()
	return userId !== '' && token !== '' ? { userId, token } : null
}

/**
 * Read the mailed link from the page's address and take it out of the address bar.
 *
 * @param {{location: {hash: string, pathname: string, search: string}, history?: {replaceState: Function}}|undefined} win The window, or undefined outside a browser.
 * @return {{userId: string, token: string}|null} The link's parts, or null.
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
 */
export function takeResetLink(win) {
	if (!win || !win.location) {
		return null
	}
	const link = resetLinkOf(win.location.hash)
	if (link !== null) {
		clearFragment(win)
	}
	return link
}

/**
 * Take the fragment out of the address bar.
 *
 * @param {{location: {pathname: string, search: string}, history?: {replaceState: Function}}} win The window.
 * @return {void}
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
 */
function clearFragment(win) {
	try {
		win.history?.replaceState(
			null,
			'',
			win.location.pathname + win.location.search,
		)
	} catch {
		// The address keeps its fragment; the form still works.
	}
}

/**
 * Set the new password with a mailed link's token. A refused password and a
 * bad link are told apart, so the form can keep the link for another try.
 *
 * @param {{url: string, portal: string, userId: string, token: string, password: string}} ask The reset address (from `resetAddress`), the portal, the link's parts and the new password.
 * @param {typeof fetch} fetchImpl The fetch to use.
 * @return {Promise<'done'|'invalid'|'refused'|'failed'>} How it ended.
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
 */
export async function setNewPassword(
	{ url, portal, userId, token, password },
	fetchImpl = fetch,
) {
	try {
		const body = JSON.stringify({ portal, userId, token, password })
		const response = await fetchImpl(`${url}/set`, { ...JSON_POST, body })
		return outcomeOfStatus(response)
	} catch {
		return 'failed'
	}
}

/**
 * What a set-password answer means.
 *
 * @param {{ok: boolean, status: number}} response The answer.
 * @return {'done'|'invalid'|'refused'|'failed'} How it ended.
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
 */
function outcomeOfStatus(response) {
	if (response.ok) {
		return 'done'
	}
	const byStatus = { 422: 'refused', 400: 'invalid' }
	return byStatus[response.status] || 'failed'
}

/**
 * The request that posts the card's fields to the platform's sign-in.
 *
 * @param {HTMLFormElement} form The card's form.
 * @return {object} The fetch options.
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-nextcloud-account-login/spec.md#scenario-a-wrong-password-stays-on-the-portal-page
 */
function signInRequest(form) {
	const body = new URLSearchParams(new FormData(form))
	// The account route mints the session and its token travels in the
	// address fragment, so it is opened by the browser after this post.
	body.set('redirect_url', '')
	return { method: 'POST', credentials: 'same-origin', headers: { Accept: 'text/html' }, body }
}

/**
 * Post the card's fields to the platform's sign-in and read how it ended.
 *
 * @param {{login: string, form: HTMLFormElement}} target The platform's sign-in address and the card's form.
 * @param {typeof fetch} fetchImpl The fetch to use.
 * @return {Promise<{outcome: 'signed-in'|'wrong-password'|'second-step', finalUrl: string}>} The outcome and the address the post ended on.
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-nextcloud-account-login/spec.md#scenario-a-wrong-password-stays-on-the-portal-page
 */
export async function postSignIn(target, fetchImpl = fetch) {
	try {
		const response = await fetchImpl(target.login, signInRequest(target.form))
		const outcome = response.ok ? loginOutcome(response.url, target.login) : 'wrong-password'
		return { outcome, finalUrl: response.url }
	} catch {
		return { outcome: 'wrong-password', finalUrl: '' }
	}
}

/**
 * Where the browser goes after the sign-in post, or null to stay on the card.
 *
 * @param {{outcome: string, finalUrl: string}} result What `postSignIn` returned.
 * @param {string} back Where the visitor was going.
 * @return {string|null} The address to open, or null after a wrong password.
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-nextcloud-account-login/spec.md#scenario-a-wrong-password-stays-on-the-portal-page
 */
export function addressAfterSignIn(result, back) {
	if (result.outcome === 'signed-in') {
		return back
	}
	if (result.outcome !== 'second-step') {
		return null
	}
	// Only the path and query are used, so the base never shows.
	const challenge = new URL(result.finalUrl, 'https://portal.invalid')
	challenge.searchParams.set('redirect_url', back)
	return challenge.pathname + challenge.search
}

/**
 * The card's state before anything is typed.
 *
 * @return {object} The reset and new-password fields, all empty.
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
 */
export function blankCardState() {
	return {
		user: '',
		token: '',
		sending: false,
		failed: false,
		...blankResetState(),
		...blankNewPasswordState(),
	}
}

/**
 * The "forgotten?" fields before anything is typed.
 *
 * @return {object} The reset fields, all empty.
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
 */
function blankResetState() {
	return { resetting: false, resetEmail: '', resetSending: false, resetSent: false, resetFailed: false }
}

/**
 * The new-password fields before anything is typed.
 *
 * @return {object} The new-password fields, all empty.
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
 */
function blankNewPasswordState() {
	return { newPassword: '', newPasswordSending: false, newPasswordState: '' }
}
