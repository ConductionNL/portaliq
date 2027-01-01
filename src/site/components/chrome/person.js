/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The person the designed header's chip shows. Its own module, imported only
 * by the lazily loaded HeaderTools, so the site's entry does not carry it.
 */

import { initialsOf } from '../../../shared/initials.js'

/**
 * Whether a name is one to show: not empty, not the subject reference, not
 * only digits (a BSN or KvK number is no name).
 *
 * @param {string} name The trimmed name.
 * @param {object} session The portal session.
 * @return {boolean} True when the chip may show it.
 */
function isShownName(name, session) {
	return (
		name !== ''
		&& name !== String(session.subjectRef || '')
		&& !/^\d+$/.test(name)
	)
}

/**
 * The signed-in person as the header chip shows them: the name, its
 * initials, and a second line (the organisation they act for) when the
 * session carries one. Null when there is no name to show. The email address
 * comes along only when the session carries one (the phone menu shows it,
 * board conduction/PtChromePhone).
 *
 * @param {object|null} session The portal session.
 * @return {{name: string, initials: string, subline: string, email?: string}|null} The person.
 *
 * @spec openspec/changes/mijn-conduction-one-phone-menu/specs/site-chrome/spec.md#requirement-a-portal-may-hold-the-account-menu-in-its-phone-menu
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-header-must-carry-the-search-box-and-one-way-to-the-own-area
 */
export function personOf(session) {
	const name = String(session?.displayName || session?.name || '').trim()
	if (!isShownName(name, session)) {
		return null
	}
	return {
		name,
		initials: initialsOf(name),
		subline: String(session.organisationName || ''),
		...emailOf(session),
	}
}

/**
 * The session's email address as a field of the person, or no field when
 * the session carries none.
 *
 * @param {object} session The portal session.
 * @return {{email?: string}} The field, or nothing.
 */
function emailOf(session) {
	const email = String(session.email || '').trim()
	return email === '' ? {} : { email }
}
