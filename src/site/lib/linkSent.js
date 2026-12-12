// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The page after "Send me a sign-in link" (board zuidwaard/PtSignIn): which
// text the portal wrote for it, the sent line with its time, and the wait
// before the link can be sent again. Framework-free, so the node tests import
// it directly.

import { authenticationIn } from './signInText.js'

/** The event the e-mail form sends on window once a link was asked for. */
export const LINK_SENT_EVENT = 'pq-email-link-sent'

/** Seconds before the same link can be asked for again. */
export const RESEND_AFTER = 60

/**
 * The portal's status page text in the page language, or null when the
 * portal wrote none (the form then keeps its one sentence).
 *
 * @param {object|null|undefined} auth The portal's public `authentication`.
 * @param {string} [locale] The page language.
 * @return {object|null} `signInPage.linkSent`.
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-portal-may-show-a-status-page-after-a-sign-in-link-is-asked-for
 */
export function linkSentPage(auth, locale) {
	const page = authenticationIn(auth, locale).signInPage
	const sent = page && typeof page === 'object' ? page.linkSent : null
	if (!sent || typeof sent !== 'object' || !sent.title || !sent.card?.title) {
		return null
	}
	return sent
}

/**
 * Say on window that a link was asked for, with the address and the moment.
 *
 * @param {object|undefined} target The window.
 * @param {string} address The address typed.
 * @param {Date} [at] When.
 * @return {boolean} Whether it was said.
 */
export function announceLinkSent(target, address, at = new Date()) {
	if (
		!target
		|| typeof target.dispatchEvent !== 'function'
		|| typeof CustomEvent !== 'function'
	) {
		return false
	}
	target.dispatchEvent(
		new CustomEvent(LINK_SENT_EVENT, {
			detail: { address: String(address || ''), at },
		}),
	)
	return true
}

/**
 * The clock time a link was asked for, as 09:41.
 *
 * @param {Date} at When.
 * @return {string} HH:MM, or '' for no valid date.
 */
export function clockTime(at) {
	if (!(at instanceof Date) || Number.isNaN(at.getTime())) {
		return ''
	}
	const two = (n) => String(n).padStart(2, '0')
	return `${two(at.getHours())}:${two(at.getMinutes())}`
}

/**
 * A wait in seconds as 0:48.
 *
 * @param {number} seconds Seconds left.
 * @return {string} M:SS.
 */
export function waitText(seconds) {
	const left = Math.max(0, Math.ceil(Number(seconds) || 0))
	return `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`
}

/**
 * Seconds left before the link may be asked for again.
 *
 * @param {Date} at When it was last asked for.
 * @param {number} now The current time in milliseconds.
 * @return {number} Whole seconds, 0 when it may.
 */
export function secondsLeft(at, now) {
	if (!(at instanceof Date)) {
		return 0
	}
	return Math.max(0, Math.ceil(RESEND_AFTER - (now - at.getTime()) / 1000))
}

/**
 * A text with every `{name}` filled in.
 *
 * @param {string} text The text.
 * @param {object} vars The values by name.
 * @return {string}
 */
export function filled(text, vars) {
	let out = String(text || '')
	for (const [name, value] of Object.entries(vars || {})) {
		out = out.split(`{${name}}`).join(String(value))
	}
	return out
}
