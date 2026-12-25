// SPDX-License-Identifier: EUPL-1.2
//
// The mailed link to a resident's export (download-everything-we-hold).
//
// The mail carries `#download=<token>`. The shell reads and strips it on load,
// the way it reads `#open=`, and keeps it in sessionStorage so it survives the
// sign-in round trip. Signed in, My details takes it and saves the zip; the
// server hands the zip only to the resident who asked, once.
//
// Imports nothing, so tests/download-link.spec.mjs runs it as a plain node script.
//
// @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#3

export const DOWNLOAD_STORAGE_KEY = 'portaliq.downloadExport'

const PREFIX = '#download='

/**
 * The token a fragment names, or ''.
 *
 * @param {string} hash The location hash.
 * @return {string}
 */
export function parseDownloadFragment(hash) {
	if (typeof hash !== 'string' || !hash.startsWith(PREFIX)) {
		return ''
	}
	const token = hash.slice(PREFIX.length)
	return /^[a-f0-9]{48}$/.test(token) ? token : ''
}

/**
 * Keep a token from the address for after the sign-in, and strip it from the
 * address bar. Answers whether one was kept.
 *
 * @param {{hash: string, pathname: string, search: string}} location The location.
 * @param {{replaceState: Function}} history The history.
 * @param {{setItem: Function}|null} storage sessionStorage.
 * @return {boolean}
 */
export function keepDownloadToken(location, history, storage) {
	const token = parseDownloadFragment(location?.hash || '')
	if (!token) {
		return false
	}
	try {
		history?.replaceState(
			null,
			'',
			`${location.pathname || ''}${location.search || ''}`,
		)
	} catch {
		// An address bar that cannot be rewritten still keeps the token.
	}
	try {
		storage?.setItem(DOWNLOAD_STORAGE_KEY, token)
	} catch {
		return false
	}
	return true
}

/**
 * Whether a token waits for the sign-in.
 *
 * @param {{getItem: Function}|null} storage sessionStorage.
 * @return {boolean}
 */
export function hasDownloadToken(storage) {
	try {
		return (
			parseDownloadFragment(
				PREFIX + (storage?.getItem(DOWNLOAD_STORAGE_KEY) || ''),
			) !== ''
		)
	} catch {
		return false
	}
}

/**
 * Take the kept token: it is removed, so a reload asks nothing twice.
 *
 * @param {{getItem: Function, removeItem: Function}|null} storage sessionStorage.
 * @return {string} The token, or ''.
 */
export function takeDownloadToken(storage) {
	try {
		const token = parseDownloadFragment(
			PREFIX + (storage?.getItem(DOWNLOAD_STORAGE_KEY) || ''),
		)
		storage?.removeItem(DOWNLOAD_STORAGE_KEY)
		return token
	} catch {
		return ''
	}
}

/**
 * The tab's sessionStorage, or null where it cannot be read (a node test,
 * blocked site data).
 *
 * @param {{sessionStorage?: object}} scope The global scope.
 * @return {object|null}
 */
export function tabStorage(scope) {
	try {
		return scope?.sessionStorage || null
	} catch {
		return null
	}
}
