// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The part of the ways in (identity-ways-in-screens) the site needs at boot:
// the mailed links' fragments, taken off the address bar before anything else
// reads it, and the doors the site config opens. waysIn.js re-exports it with
// the rest (the proof of work, the identity routes, the outcome sentences),
// which loads with the screens that use it (public-bundle-budget, S18).
// Framework-free: the node tests import it through waysIn.js.

const LINK = /^#(activate|invitation|reference|email-link)=([^&]+)$/

// The e-mail link taken off the address bar at boot, before any other script
// reads the location (sign-in-with-an-email-link M4); takeWayInLink() hands it
// to the link page.
let captured = null

/**
 * The doors the site config opens, closed when absent (REQ-IWI-005).
 *
 * @param {object} signin The site config's `signin` block.
 * @return {{register: boolean, reference: boolean, emailSignIn: string, referenceCaseTypes: Array<object>, emailLink: boolean}}
 *
 * @spec openspec/specs/portal-ways-in/spec.md#requirement-the-sign-in-screen-shows-only-the-doors-that-lead-somewhere-req-iwi-005
 */
export function waysInFrom(signin) {
	const ways = (signin && signin.waysIn) || {}
	const types = referenceCaseTypesOf(ways)
	return {
		register: ways.register === true,
		reference: ways.reference === true && types.length > 0,
		emailSignIn: typeof ways.emailSignIn === 'string' ? ways.emailSignIn : '',
		referenceCaseTypes: types,
		// The e-mail link (sign-in-with-an-email-link): never a door to
		// "Create an account" (REQ-IWI-014).
		emailLink: ways.emailLink === true,
	}
}

/**
 * The case types a reference may be asked for, each naming its register,
 * schema and case type.
 *
 * @param {object} ways The site config's `waysIn` block.
 * @return {Array<object>} The well-formed case types.
 */
function referenceCaseTypesOf(ways) {
	return Array.isArray(ways.referenceCaseTypes)
		? ways.referenceCaseTypes.filter(isReferenceCaseType)
		: []
}

/**
 * Whether a declared case type names its register, schema and case type.
 *
 * @param {object} type The declared case type.
 * @return {boolean}
 */
function isReferenceCaseType(type) {
	return (
		Boolean(type)
		&& typeof type.register === 'string'
		&& typeof type.schema === 'string'
		&& typeof type.caseType === 'string'
	)
}

/**
 * Read a mailed link's secret once and strip it from the address bar:
 * `#activate=`, `#invitation=` or `#reference=`. A fragment never reaches a
 * server access log.
 *
 * @param {Location|object} location The window location.
 * @param {History|object} history The window history.
 * @return {{kind: string, token: string}|null} The link, or null when the page was not opened from one.
 *
 * @spec openspec/changes/archive/2026-10-02-identity-ways-in-screens/tasks.md#T06
 */
export function takeWayInLink(location, history) {
	if (captured !== null) {
		return handOverCaptured()
	}
	const match = linkInFragment(location)
	if (!match) {
		return null
	}

	stripFragment(location, history)
	return linkOf(match)
}

/**
 * The e-mail link captured at boot, handed over once.
 *
 * @return {{kind: string, token: string}} The link.
 */
function handOverCaptured() {
	const link = captured
	captured = null
	return link
}

/**
 * A mailed link in the location's fragment, or null.
 *
 * @param {Location|object} location The window location.
 * @return {RegExpMatchArray|null} The kind and the encoded secret.
 */
function linkInFragment(location) {
	return String((location && location.hash) || '').match(LINK)
}

/**
 * The link a fragment names, with its secret decoded.
 *
 * @param {RegExpMatchArray} match The kind and the encoded secret.
 * @return {{kind: string, token: string}} The link.
 */
function linkOf(match) {
	return { kind: match[1], token: decodeURIComponent(match[2]) }
}

/**
 * Take the fragment off the address bar, where the history allows it.
 *
 * @param {Location|object} location The window location.
 * @param {History|object} history The window history.
 * @return {void}
 */
function stripFragment(location, history) {
	const url = String(location.href || '').replace(/#.*$/, '')
	if (history && typeof history.replaceState === 'function') {
		history.replaceState(null, '', url)
	}
}

/**
 * At boot: take an `#email-link=` fragment off the address bar at once and
 * keep it for the link page, so no later script (the traffic client, a
 * session recorder) ever reads the secret from the location.
 *
 * @param {Location|object} location The window location.
 * @param {History|object} history The window history.
 * @return {boolean} Whether an e-mail link was taken.
 *
 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/specs/portal-ways-in/spec.md#requirement-the-e-mail-link-never-reaches-a-log-an-answer-or-the-traffic-store-req-iwi-012
 */
export function captureEmailLink(location, history) {
	const match = linkInFragment(location)
	if (!match || match[1] !== 'email-link') {
		return false
	}
	captured = linkOf(match)
	stripFragment(location, history)
	return true
}

/**
 * The secret of a contact invitation the visitor followed, kept in
 * sessionStorage under the key src/shared/contactInvitation.js names
 * (CONTACT_INVITATION_KEY), or ''. Read here so the sign-in screen does not
 * load that module.
 *
 * @param {Storage|null} storage sessionStorage, or null.
 * @return {string}
 *
 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t05
 */
export function keptContactInvitation(storage) {
	try {
		return storage?.getItem('portaliq.contactInvitation') || ''
	} catch {
		return ''
	}
}

/**
 * Whether the address carries a mailed link, without consuming it.
 *
 * @param {Location|object} location The window location.
 * @return {boolean}
 */
export function hasWayInLink(location) {
	return captured !== null || LINK.test(String((location && location.hash) || ''))
}
