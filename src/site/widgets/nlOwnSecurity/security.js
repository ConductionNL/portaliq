// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The Beveiliging card of the account page (board conduction/PtAccount):
// the way in, whether a second step is on, where to manage it and when this
// session signed in. Read only, over the bearer's own sign-in (REQ-IPP-007).
//
// @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007

/** The way in whose second step the portal can read. */
export const NEXTCLOUD = 'nextcloud'

/** The ways in the portal names by name; any other is the organisation's account. */
const WAY_IN_TEXT = {
	[NEXTCLOUD]: 'You sign in with your Nextcloud account.',
	digid: 'You sign in with DigiD.',
	eherkenning: 'You sign in with eHerkenning.',
}

/**
 * The sentence naming the way in.
 *
 * @param {string} wayIn The session's way in.
 * @return {string} The English source sentence.
 */
export function wayInText(wayIn) {
	return Object.hasOwn(WAY_IN_TEXT, wayIn)
		? WAY_IN_TEXT[wayIn]
		: "You sign in through your organisation's account."
}

/**
 * The second-step row, or null when the portal cannot say.
 *
 * @param {object|null} answer The security answer.
 * @return {{value: string, manageUrl: string}|null} The row.
 */
export function secondStepRow(answer) {
	const state = answer?.secondStep
	if (state !== 'on' && state !== 'off') {
		return null
	}
	return {
		value: state === 'on' ? 'On' : 'Off',
		manageUrl: safeUrl(answer.manageUrl),
	}
}

/**
 * The address only when it is an http(s) address, else ''.
 *
 * @param {unknown} url The address from the answer.
 * @return {string} The address or ''.
 */
export function safeUrl(url) {
	return typeof url === 'string' && /^https?:\/\//i.test(url) ? url : ''
}

/**
 * When this session signed in, as a date in the page language, or ''.
 *
 * @param {number} seconds The sign-in time in seconds since the epoch.
 * @param {string} locale The page language.
 * @return {string} The date.
 */
export function signedInDate(seconds, locale) {
	if (!Number.isFinite(seconds) || seconds <= 0) {
		return ''
	}
	return new Date(seconds * 1000).toLocaleDateString(locale || 'nl', {
		day: 'numeric',
		month: 'long',
		year: 'numeric',
	})
}

/**
 * Read the bearer's own sign-in protection over the portal api's one
 * `request` door; null when refused or not offered.
 *
 * @param {{request?: (method: string, path: string) => Promise<object>}|null} api The portal api.
 * @return {Promise<object|null>} `{wayIn, secondStep, manageUrl, signedInAt}` or null.
 */
export async function fetchOwnSecurity(api) {
	if (typeof api?.request !== 'function') {
		return null
	}
	const answer = await api.request('GET', '/identity/security')
	const json = answer?.ok ? answer.json : null
	return json && typeof json.secondStep === 'string' ? json : null
}
