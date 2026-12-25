// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// "Berichten en meldingen" on My details (board zuidwaard/PtAccount): the
// resident's notice choices said in one line, per kind the portal names in
// `detailsNotices`. Imports nothing, so the node specs run it as a plain script.

/** Each kind's sentence, on and off, as English source keys. */
const SENTENCES = {
	'message.created': [
		'E-mail about a new message is on.',
		'E-mail about a new message is off.',
	],
	'case.updated': [
		'E-mail about a change on a case is on.',
		'E-mail about a change on a case is off.',
	],
	news: ['News is on.', 'News is off.'],
}

/**
 * Whether a kind is on for the resident: e-mail for the notice kinds, any
 * channel for news. A kind without a choice is on, except news
 * (a-resident-opts-in-to-news, REQ-NAP-014).
 *
 * @param {object|null} preferences The saved choices, kind to `{email, push}`.
 * @param {string} kind The kind.
 * @return {boolean} Whether it is on.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-sum-up-the-residents-notice-choices-on-my-details
 */
export function noticeIsOn(preferences, kind) {
	const choice = preferences?.[kind] || {}
	if (kind === 'news') {
		return choice.email === true || choice.push === true
	}
	return choice.email !== false
}

/**
 * The sentences of the summary, as English source keys, in the portal's
 * order. News is said only when an app on the portal sends news; nothing
 * is said without the resident's choices.
 *
 * @param {Array<string>|null} kinds The portal's `detailsNotices`.
 * @param {object|null} answer The `fetchNotificationPreferences` answer.
 * @param {boolean} newsOffered Whether an app on the portal sends news.
 * @return {Array<string>} The sentence keys; empty shows no card.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-sum-up-the-residents-notice-choices-on-my-details
 */
export function noticeSentences(kinds, answer, newsOffered) {
	if (!Array.isArray(kinds) || !answer || typeof answer.preferences !== 'object') {
		return []
	}
	return kinds
		.filter((kind) => SENTENCES[kind] && (kind !== 'news' || newsOffered))
		.map((kind) => SENTENCES[kind][noticeIsOn(answer.preferences, kind) ? 0 : 1])
}
