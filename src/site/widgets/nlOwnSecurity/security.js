// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The Beveiliging card of the account page (board conduction/PtAccount):
// the way in, whether a second step is on, where to manage it and when this
// session signed in. Read only, over the bearer's own sign-in (REQ-IPP-007).
//
// @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007

import { deviceMeta, deviceTitle } from '../../pages/e/signInDevices.js'

/** The way in whose second step the portal can read. */
export const NEXTCLOUD = 'nextcloud'

/** The ways in the portal names by name; any other is the organisation's account. */
const WAY_IN_TEXT = {
	[NEXTCLOUD]: 'You sign in with your Nextcloud account.',
	digid: 'You sign in with DigiD.',
	eherkenning: 'You sign in with eHerkenning.',
	'email-link': 'You sign in with a link sent to your e-mail address.',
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

/**
 * The person's own signed-in devices, over the bearer's own sessions only.
 *
 * @param {{request?: (method: string, path: string) => Promise<object>}|null} api The portal api.
 * @return {Promise<Array<object>|null>} The devices, or null when they could not be read.
 * @spec openspec/changes/account-signed-in-devices/specs/portal-profile/spec.md#requirement-the-account-page-lists-where-the-person-is-signed-in-req-ipp-008
 */
export async function fetchOwnDevices(api) {
	if (typeof api?.request !== 'function') {
		return null
	}
	const answer = await api.request('GET', '/session/devices')
	const devices = answer?.ok ? answer.json?.devices : null
	return Array.isArray(devices) ? devices : null
}

/**
 * The rows of "Waar je bent ingelogd": a name, a line and whether it is this
 * device, as board conduction/PtAccount draws them.
 *
 * @param {Array<object>} devices The devices list.
 * @param {{t: (key: string, vars?: object) => string, locale: string, today?: Date}} reader The translator, the page language and today.
 * @return {Array<{id: string, title: string, meta: string, current: boolean}>} The rows.
 * @spec openspec/changes/account-signed-in-devices/specs/portal-profile/spec.md#requirement-the-account-page-lists-where-the-person-is-signed-in-req-ipp-008
 */
export function deviceRows(devices, { t, locale, today = new Date() }) {
	if (!Array.isArray(devices)) {
		return []
	}
	return devices
		.filter((row) => row && typeof row.id === 'string' && row.id !== '')
		.map((row) => ({
			id: row.id,
			title: deviceTitle(row.device, t),
			meta: deviceMeta(row, t, locale, today),
			current: row.current === true,
		}))
}

/**
 * Sign one of the person's other devices out.
 *
 * @param {{request?: (method: string, path: string) => Promise<object>}|null} api The portal api.
 * @param {string} id The device's id from the devices list.
 * @return {Promise<boolean>} Whether it was signed out.
 * @spec openspec/changes/account-signed-in-devices/specs/portal-profile/spec.md#requirement-the-account-page-lists-where-the-person-is-signed-in-req-ipp-008
 */
export async function signOutOwnDevice(api, id) {
	if (typeof api?.request !== 'function' || !id) {
		return false
	}
	const answer = await api.request(
		'DELETE',
		`/session/devices/${encodeURIComponent(id)}`,
	)
	return answer?.ok === true
}
