// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The notice switches of the account page (board conduction/PtTeam,
// 'Meldingen'): one row per kind of notice, a label, a line on how it
// arrives, and an e-mail switch. The kinds and their defaults are the
// account's own (inbox-notifications-and-preferences, REQ-NAP-007).
//
// @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007

import { isOnByDefault, offersNews } from '../../../shared/newsChoice.js'

/** The kinds a switch is drawn for, in the board's order. */
export const NOTICE_KINDS = [
	{
		key: 'message.created',
		label: 'A new message',
		text: 'By e-mail, as soon as it arrives',
	},
	{
		key: 'case.updated',
		label: 'A change on your request',
		text: 'By e-mail, when its status changes',
	},
	{
		key: 'news',
		label: 'News',
		text: 'Releases and news, at most once a month',
	},
]

/**
 * Whether a kind's e-mail switch is on.
 *
 * @param {object} choices The stored choices, kind to `{email, push}`.
 * @param {string} kind The kind.
 * @return {boolean} On or off.
 */
export function isOn(choices, kind) {
	const choice = choices?.[kind]?.email
	return isOnByDefault(kind) ? choice !== false : choice === true
}

/**
 * The rows to draw: every kind, news only when an app sends news.
 *
 * @param {object} choices The stored choices.
 * @param {Array|null} contributions The shell's contributions.
 * @return {Array<{key: string, label: string, text: string, on: boolean}>} The rows.
 */
export function noticeRows(choices, contributions) {
	const news = offersNews({
		contributions: Array.isArray(contributions) ? contributions : [],
	})
	return NOTICE_KINDS.filter((kind) => kind.key !== 'news' || news).map(
		(kind) => ({ ...kind, on: isOn(choices, kind.key) }),
	)
}

/**
 * The choices with one kind's e-mail switch set, the rest kept.
 *
 * @param {object} choices The stored choices.
 * @param {string} kind The kind.
 * @param {boolean} on The new value.
 * @return {object} The new choices.
 */
export function switched(choices, kind, on) {
	return {
		...(choices || {}),
		[kind]: { ...(choices?.[kind] || {}), email: on === true },
	}
}
