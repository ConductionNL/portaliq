// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The display scheme a person chose for the portal (board conduction/PtAccount,
// 'Taal en weergave', and conduction/PtAccountDark): follow the device, light
// or dark. The choice is stored on the person's own account, so it holds on
// every device they sign in on; the page applies it as a data-theme
// attribute on the root, which the dark variant of the site's thematiq set
// keys on. Without one, the set's prefers-color-scheme rule decides.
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

/**
 * The data-theme value a scheme sets on the root: 'light' or 'dark', or
 * null to follow the device.
 *
 * @param {unknown} scheme The chosen scheme.
 * @return {string|null} The theme, or null.
 */
export function themeOf(scheme) {
	const known = knownScheme(scheme)
	return known === DEVICE ? null : known
}

/**
 * Apply a scheme to the page root: set data-theme for light or dark, remove
 * it to follow the device.
 *
 * @param {{setAttribute?: (name: string, value: string) => void, removeAttribute?: (name: string) => void}|null} root The root element.
 * @param {unknown} scheme The chosen scheme.
 * @return {void}
 */
export function applyScheme(root, scheme) {
	if (!root || typeof root.setAttribute !== 'function') {
		return
	}
	const theme = themeOf(scheme)
	if (theme === null) {
		root.removeAttribute('data-theme')
		return
	}
	root.setAttribute('data-theme', theme)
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
 * Read the bearer's own scheme and apply it to the page root, so the choice
 * holds on every page and every device they sign in on. Leaves the page as
 * it is when the scheme cannot be read.
 *
 * @param {{request?: (method: string, path: string, body?: object) => Promise<object>}|null} api The portal api.
 * @param {{setAttribute?: (name: string, value: string) => void, removeAttribute?: (name: string) => void}|null} root The root element.
 * @return {Promise<string|null>} The applied scheme, or null.
 */
export async function applyOwnScheme(api, root) {
	const stored = await fetchOwnScheme(api)
	if (stored !== null) {
		applyScheme(root, stored)
	}
	return stored
}
