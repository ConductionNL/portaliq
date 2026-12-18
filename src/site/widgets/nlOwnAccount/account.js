// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The signed-in person's own account as the account card shows it (board
// conduction/PtTeam): a hexagon with the initials, the name, the organisation
// they act for, and the e-mail address their account carries.
//
// Imports nothing, so tests/own-account.spec.mjs reads it as node.
//
// @spec openspec/specs/portal-profile/spec.md#requirement-you-see-your-own-account-req-ipp-001

/**
 * The initials of a name: its first word's letter and its last word's.
 *
 * @param {string} name The trimmed name.
 * @return {string} The initials, in capitals.
 */
export function initialsOf(name) {
	const words = String(name || '')
		.trim()
		.split(/\s+/)
		.filter(Boolean)
	if (words.length === 0) {
		return ''
	}
	const last = words.length > 1 ? words[words.length - 1][0] : ''
	return (words[0][0] + last).toUpperCase()
}

/**
 * The card's content from the account's own details and the session, or
 * null when there is no name to show.
 *
 * @param {object|null} details What GET /identity/details answered.
 * @param {object|null} session The portal session (displayName, organisationName).
 * @return {{name: string, initials: string, subline: string, email: string}|null} The card.
 */
export function accountCard(details, session) {
	const name = String(details?.displayName || session?.displayName || '').trim()
	if (name === '' || /^\d+$/.test(name)) {
		return null
	}
	return {
		name,
		initials: initialsOf(name),
		subline: textOf(session?.organisationName),
		email: textOf(details?.email),
	}
}

/**
 * @param {unknown} value A value.
 * @return {string} It as trimmed text, '' when empty.
 */
function textOf(value) {
	return String(value || '').trim()
}

/**
 * The read-only fields the operator keeps for the person: job and the phone
 * for outages, from what GET /team/me answered (client-organisation-users
 * REQ-COU-005). Empty values and fields from elsewhere are left out.
 *
 * @param {object|null} ownCard What GET /team/me answered.
 * @return {Array<{key: string, value: string}>} The fields, in card order.
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-each-person-keeps-their-own-details-and-second-step-req-cou-005
 */
export function contactFields(ownCard) {
	const fields = Array.isArray(ownCard?.fields) ? ownCard.fields : []
	return fields
		.filter((field) => field?.source === 'contact')
		.map((field) => ({
			key: String(field.key || ''),
			value: String(field.value || '').trim(),
		}))
		.filter((field) => field.key !== '' && field.value !== '')
}
