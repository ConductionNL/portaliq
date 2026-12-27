// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The display scheme a person chose for the portal (board conduction/PtAccount,
// 'Taal en weergave', and conduction/PtAccountDark): follow the device, light
// or dark. The choice is stored on the person's own account, so it holds on
// every device they sign in on. The page applies it the way Nextcloud and
// the dark variant of the site's thematiq set (css/tokens/dark/<set>.css)
// expect: `data-theme-dark` or `data-theme-light` on the body. With neither,
// the set's prefers-color-scheme rule follows the device.
//
// @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009

/** Follow the device's colour scheme: the default. */
export const DEVICE = 'device'

/** The schemes a person can choose, in the order the choice shows them. */
export const SCHEMES = [DEVICE, 'light', 'dark']

/** The route that reads and stores the bearer's own scheme. */
const ROUTE = '/identity/display-scheme'

/**
 * The scheme when it is a known one, else the device's.
 *
 * @param {unknown} scheme A stored or chosen value.
 * @return {string} One of SCHEMES.
 */
export function knownScheme(scheme) {
	return SCHEMES.includes(scheme) ? scheme : DEVICE
}

/** The body attribute each explicit scheme sets (thematiq's dark sets key on them). */
const ATTRIBUTES = { light: 'data-theme-light', dark: 'data-theme-dark' }

/**
 * The body attribute a scheme sets: `data-theme-light` or `data-theme-dark`,
 * or null to follow the device.
 *
 * @param {unknown} scheme The chosen scheme.
 * @return {string|null} The attribute, or null.
 */
export function themeOf(scheme) {
	return ATTRIBUTES[knownScheme(scheme)] || null
}

/**
 * Apply a scheme to the page body: set `data-theme-light` or
 * `data-theme-dark`, and remove both to follow the device.
 *
 * @param {{setAttribute?: (name: string, value: string) => void, removeAttribute?: (name: string) => void}|null} body The body element.
 * @param {unknown} scheme The chosen scheme.
 * @return {void}
 */
export function applyScheme(body, scheme) {
	if (!body || typeof body.setAttribute !== 'function') {
		return
	}
	for (const attribute of Object.values(ATTRIBUTES)) {
		body.removeAttribute(attribute)
	}
	const theme = themeOf(scheme)
	if (theme !== null) {
		body.setAttribute(theme, '')
	}
}

/**
 * The choice's options: "Volg mijn apparaat", "Licht" and "Donker".
 *
 * @param {(text: string) => string} t The translator.
 * @return {Array<{value: string, label: string}>} The options.
 */
export function schemeOptions(t) {
	const translate = typeof t === 'function' ? t : (text) => text
	const labels = {
		device: 'Follow my device',
		light: 'Light',
		dark: 'Dark',
	}
	return SCHEMES.map((value) => ({ value, label: translate(labels[value]) }))
}

/**
 * Read the bearer's own scheme, or null when it cannot be read.
 *
 * @param {{request?: (method: string, path: string, body?: object) => Promise<object>}|null} api The portal api.
 * @return {Promise<string|null>} One of SCHEMES, or null.
 */
export async function fetchOwnScheme(api) {
	if (typeof api?.request !== 'function') {
		return null
	}
	const answer = await api.request('GET', ROUTE)
	return answer?.ok ? knownScheme(answer.json?.displayScheme) : null
}

/**
 * Store the bearer's own scheme; answers the stored scheme, or null when it
 * was refused or could not be stored.
 *
 * @param {{request?: (method: string, path: string, body?: object) => Promise<object>}|null} api The portal api.
 * @param {string} scheme The chosen scheme.
 * @return {Promise<string|null>} The stored scheme, or null.
 */
export async function saveOwnScheme(api, scheme) {
	if (typeof api?.request !== 'function' || !SCHEMES.includes(scheme)) {
		return null
	}
	const answer = await api.request('PUT', ROUTE, { displayScheme: scheme })
	return answer?.ok ? knownScheme(answer.json?.displayScheme) : null
}

/**
 * Read the bearer's own scheme and apply it to the page body, so the choice
 * holds on every page and every device they sign in on. Leaves the page as
 * it is when the scheme cannot be read.
 *
 * @param {{request?: (method: string, path: string, body?: object) => Promise<object>}|null} api The portal api.
 * @param {{setAttribute?: (name: string, value: string) => void, removeAttribute?: (name: string) => void}|null} body The body element.
 * @return {Promise<string|null>} The applied scheme, or null.
 */
export async function applyOwnScheme(api, body) {
	const stored = await fetchOwnScheme(api)
	if (stored !== null) {
		applyScheme(body, stored)
	}
	return stored
}
