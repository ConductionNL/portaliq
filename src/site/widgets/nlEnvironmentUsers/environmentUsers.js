// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the environment users page shows (client-organisation-users task 6,
// REQ-COU-007 to REQ-COU-012): pure, so a unit test reaches it without a browser.

/**
 * Which view the page shows for an answer of `fetchEnvironmentUsers`.
 *
 * - `ticket`: no consent for this environment, or the reader refused; the page keeps
 *   sending the client to a ticket as it did before.
 * - `unavailable`: the broker or the environment did not answer; no list, no actions.
 * - `list`: the users were read; the actions are offered only when the answer allows them.
 *
 * @param {{status: number, state: string, actions: boolean}} answer The reader's answer.
 * @return {{view: 'ticket'|'unavailable'|'list', actions: boolean}}
 */
export function pageState(answer) {
	if (answer?.state === 'read' && answer.status === 200) {
		return { view: 'list', actions: answer.actions === true }
	}
	if (
		answer?.state === 'no-consent'
		|| answer?.status === 401
		|| answer?.status === 403
	) {
		return { view: 'ticket', actions: false }
	}
	return { view: 'unavailable', actions: false }
}

/**
 * The users that match the page's filters: status, not signed in for 90 days, and a name search.
 *
 * @param {object[]} users The users read.
 * @param {{status?: string, inactiveOnly?: boolean, search?: string, now?: number}} filters The filters; `now` in Unix seconds.
 * @return {object[]}
 */
export function filterUsers(
	users,
	{
		status = '',
		inactiveOnly = false,
		search = '',
		now = Math.floor(Date.now() / 1000),
	} = {},
) {
	const needle = search.trim().toLowerCase()
	return (Array.isArray(users) ? users : []).filter((user) => {
		if (status && user?.status !== status) {
			return false
		}
		if (
			inactiveOnly
			&& (user?.status === 'invited' || !notSignedIn(user, now))
		) {
			return false
		}
		if (needle) {
			const text =
				`${user?.displayName ?? ''} ${user?.email ?? ''}`.toLowerCase()
			return text.includes(needle)
		}
		return true
	})
}

/**
 * Whether a user has not signed in for 90 days, as the server counts it.
 *
 * @param {object} user The user.
 * @param {number} now The current time in Unix seconds.
 * @return {boolean}
 */
export function notSignedIn(user, now) {
	const last = Number(user?.lastLogin ?? 0)
	return !(last > 0) || now - last >= 90 * 86400
}
