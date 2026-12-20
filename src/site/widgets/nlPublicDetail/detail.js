// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The plain logic of a provider item's public page
// (public-detail-page-for-a-provider-item): the date cards' words, the count
// kept inside its bounds, and the choices kept across a sign-in. No Vue, so
// node tests it.
//
// @spec openspec/changes/archive/2026-12-02-public-detail-page-for-a-provider-item/tasks.md

/** Where a visitor's choices wait while they sign in. */
export const CHOICE_PREFIX = 'portaliq.detailChoice:'

/**
 * The words of a date card's places line: the app's own, else a count.
 *
 * @param {object} entry The date: `placesLine?`, `places?`.
 * @param {(key: string, vars?: object) => string} say The widget's words.
 * @return {string} The line, '' when the app says nothing about places.
 * @spec openspec/changes/archive/2026-12-02-public-detail-page-for-a-provider-item/tasks.md#task-3
 */
export function placesLine(entry, say) {
	if (typeof entry?.placesLine === 'string' && entry.placesLine !== '') {
		return entry.placesLine
	}
	return Number.isInteger(entry?.places) ? placesCount(entry.places, say) : ''
}

/**
 * @param {number} places How many places are left.
 * @param {(key: string, vars?: object) => string} say The widget's words.
 * @return {string} The count in words.
 */
function placesCount(places, say) {
	if (places === 0) {
		return say('full')
	}
	return say(places === 1 ? 'placesOne' : 'places', { count: places })
}

/**
 * Whether a date can be chosen: a date with no places left cannot.
 *
 * @param {object} entry The date.
 * @return {boolean}
 * @spec openspec/changes/archive/2026-12-02-public-detail-page-for-a-provider-item/tasks.md#task-3
 */
export function isChoosable(entry) {
	return !(Number.isInteger(entry?.places) && entry.places <= 0)
}

/**
 * A count inside 1 to the most the action allows; anything else becomes 1.
 *
 * @param {unknown} value What was typed.
 * @param {number} max The most the action allows.
 * @return {number} The count.
 * @spec openspec/changes/archive/2026-12-02-public-detail-page-for-a-provider-item/tasks.md#task-4
 */
export function clampCount(value, max = 20) {
	const count = Math.trunc(Number(value))
	if (!Number.isFinite(count) || count < 1) {
		return 1
	}
	return Math.min(count, Math.max(1, Math.trunc(Number(max)) || 20))
}

/**
 * Keep a visitor's choices while they sign in.
 *
 * @param {Storage|null} storage The session storage, or null where there is none.
 * @param {string} path The page's path.
 * @param {{date: string, count: number}} choice What was chosen.
 * @return {void}
 * @spec openspec/changes/archive/2026-12-02-public-detail-page-for-a-provider-item/tasks.md#task-4
 */
export function keepChoice(storage, path, choice) {
	try {
		storage?.setItem(CHOICE_PREFIX + path, JSON.stringify(choice))
	} catch {
		// Private mode: the choice then lasts exactly this page view.
	}
}

/**
 * Take the choices back after the sign-in, once.
 *
 * @param {Storage|null} storage The session storage, or null.
 * @param {string} path The page's path.
 * @param {Array<object>} dates The dates the page offers.
 * @param {number} max The most the action allows.
 * @return {{date: string, count: number}|null} The choices still valid, or null.
 * @spec openspec/changes/archive/2026-12-02-public-detail-page-for-a-provider-item/tasks.md#task-4
 */
export function takeChoice(storage, path, dates, max = 20) {
	const raw = takeKept(storage, CHOICE_PREFIX + path)
	if (!raw) {
		return null
	}
	try {
		const choice = JSON.parse(raw)
		return {
			date: choosableDate(dates, choice?.date),
			count: clampCount(choice?.count, max),
		}
	} catch {
		return null
	}
}

/**
 * Whether a signed-in visitor's audience may not perform the action. An
 * action that names no audience is open to every session; one that names
 * some refuses a session without an audience.
 *
 * @param {object|null} action The action: `audiences?`.
 * @param {boolean} signedIn Whether the visitor holds a session.
 * @param {string} audience The session's audience.
 * @return {boolean} True when the action must be refused.
 * @spec openspec/changes/archive/2026-12-02-public-detail-page-for-a-provider-item/tasks.md#task-4
 */
export function audienceRefused(action, signedIn, audience) {
	const allowed = Array.isArray(action?.audiences) ? action.audiences : []
	if (signedIn !== true || allowed.length === 0) {
		return false
	}
	return !allowed.includes(
		String(audience || '')
			.trim()
			.toLowerCase(),
	)
}

/**
 * Read a kept value and remove it; null when there is none or the storage
 * refuses.
 *
 * @param {Storage|null} storage The storage.
 * @param {string} key The key.
 * @return {string|null} The value.
 */
function takeKept(storage, key) {
	try {
		const raw = storage?.getItem(key) ?? null
		storage?.removeItem(key)
		return raw
	} catch {
		return null
	}
}

/**
 * The id of the kept date when it is still offered and has places, else ''.
 *
 * @param {Array<object>} dates The item's dates.
 * @param {string} id The kept date's id.
 * @return {string} The id, or ''.
 */
function choosableDate(dates, id) {
	const date = (Array.isArray(dates) ? dates : []).find(
		(entry) => entry.id === id && isChoosable(entry),
	)
	return date ? date.id : ''
}
