// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The lines of the own-team block (client-organisation-users task 2,
// REQ-COU-002): pure, so a unit test can reach them without a browser.

/**
 * The roles the portal knows, as the keys of the block's strings.
 */
const ROLE_LABELS = { administrator: 'Administrator', member: 'Member' }

/**
 * What each role may, for the board's "Mag" column (conduction/PtTeam): an
 * administrator manages the team as well, a member everything else.
 */
const ROLE_MAY = {
	administrator: 'Everything, the team too',
	member: 'Everything except the team',
}

/**
 * @param {unknown} value A date-time string from the reader.
 * @param {string} locale The page language.
 * @return {string} The date in the page language, or '' when none.
 */
export function lastActive(value, locale) {
	const time = typeof value === 'string' && value !== '' ? Date.parse(value) : NaN
	if (Number.isNaN(time)) {
		return ''
	}
	return new Intl.DateTimeFormat(locale || 'nl', { dateStyle: 'medium' }).format(
		new Date(time),
	)
}

/**
 * A person's initials for the round mark before the name (board
 * conduction/PtTeam): the first letter of the first and the last word, so
 * "Fatima el Idrissi" reads FI; one word gives one letter, no name none.
 *
 * @param {unknown} name The display name.
 * @return {string} At most two capitals.
 */
export function initialsOf(name) {
	const words = String(name ?? '')
		.trim()
		.split(/\s+/)
		.filter((word) => /\p{L}/u.test(word))
	if (words.length === 0) {
		return ''
	}
	const first = words[0].match(/\p{L}/u)[0]
	const last = words.length > 1 ? words[words.length - 1].match(/\p{L}/u)[0] : ''
	return `${first}${last}`.toLocaleUpperCase()
}

/**
 * @param {object|null} team The reader's answer, `{people, seats}`.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} locale The page language.
 * @return {Array<{key: string, name: string, email: string, initials: string, role: string, may: string, active: string, self: boolean}>} One line per person; `self` marks the visitor's own row.
 */
export function teamLines(team, tr, locale) {
	const people = Array.isArray(team?.people) ? team.people : []
	return people.map((person, index) => teamLine(person, index, tr, locale))
}

/**
 * @param {unknown} value A value.
 * @return {string} It as text, '' when empty.
 */
function textOf(value) {
	return String(value || '')
}

/**
 * @param {object} person One person of the answer.
 * @param {number} index Their place in the list.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} locale The page language.
 * @return {object} The person's line.
 */
function teamLine(person, index, tr, locale) {
	const roleKey = person.role === 'administrator' ? 'administrator' : 'member'
	return {
		key: String(person.subjectRef || index),
		name: textOf(person.name),
		email: textOf(person.email),
		initials: initialsOf(person.name),
		role: tr(ROLE_LABELS[roleKey]),
		may: tr(ROLE_MAY[roleKey]),
		roleKey,
		subjectRef: textOf(person.subjectRef),
		active: lastActive(person.lastActive, locale),
		self: person.self === true,
	}
}

/**
 * @param {object|null} team The reader's answer.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string} "3 of 5 seats in use", or "3 seats in use" when the limit is unknown, or ''.
 */
export function seatsText(team, tr) {
	const inUse = Number(team?.seats?.inUse)
	if (!Number.isFinite(inUse)) {
		return ''
	}
	const limit = team.seats.limit
	return Number.isFinite(limit)
		? tr('{used} of {limit} seats in use', { used: inUse, limit })
		: tr('{used} seats in use', { used: inUse })
}

/**
 * The line the block shows after an invitation (client-organisation-users
 * REQ-COU-003), from the result the server answers.
 *
 * @param {string} result `invited`, `no_seat`, `forbidden`, `invalid_email`, `mail_not_sent` or anything else.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {{ok: boolean, text: string}} Whether it worked and what to say.
 */
export function inviteMessage(result, tr) {
	const texts = {
		invited: 'The invitation has been sent.',
		no_seat:
			'There is no free seat for another colleague. Ask us for more seats through a ticket.',
		forbidden: 'Only an administrator invites colleagues.',
		invalid_email: 'Enter a valid e-mail address.',
		mail_not_sent: 'The invitation could not be mailed. Try again later.',
	}
	return {
		ok: result === 'invited',
		text: tr(texts[result] || 'The invitation could not be sent.'),
	}
}

/**
 * What the block says when a role change or withdrawal was not saved (REQ-COU-004).
 *
 * The server answers 409 when the change would leave the organisation without an
 * administrator; the block then says what to do first instead of only that it failed.
 *
 * @param {number} status The HTTP status of the refused answer.
 * @param {(key: string) => string} tr The translator.
 * @return {string} The sentence to show.
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#scenario-the-last-administrator-stays
 */
export function actionMessage(status, tr) {
	return status === 409
		? tr('Make another colleague administrator first.')
		: tr('The change could not be saved.')
}
