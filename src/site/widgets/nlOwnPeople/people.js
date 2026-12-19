// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the own-people widget draws (board conduction/PtHome "Je team bij
// Conduction"): the people a list field of one of the visitor's own records
// names, each with a role and one action. Pure, so a unit test reaches it
// without a browser. The rows come from the shell's subject-scoped read only.

import { initialsOf } from '../nlOwnTeam/team.js'

/**
 * Where an action may go: a portal path (`/aanvragen`), an https or http
 * address, or a mailto: or tel: link. Anything else ('javascript:', a
 * protocol-relative '//host') is dropped, so the person shows without it.
 *
 * @param {unknown} href The authored address.
 * @return {string} The address, or ''.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-an-own-record-may-name-its-people-each-with-a-role-and-one-action
 */
export function actionHref(href) {
	const value = typeof href === 'string' ? href.trim() : ''
	if (/^\/(?!\/)/.test(value) || /^(https?:\/\/|mailto:|tel:)/i.test(value)) {
		return value
	}
	return ''
}

/**
 * The text in a value, trimmed; '' for anything that is not text.
 *
 * @param {unknown} value The value.
 * @return {string} The text.
 */
function textIn(value) {
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * The people in a record's list field, in the record's order. An entry
 * without a name is left out; an action shows only with both its words and
 * an address `actionHref` accepts.
 *
 * @param {object|null} record The visitor's own record.
 * @param {string} field The list field, `portalTeam` when none is named.
 * @return {Array<{key: string, name: string, initials: string, role: string, actionLabel: string, href: string}>} The people.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-an-own-record-may-name-its-people-each-with-a-role-and-one-action
 */
export function peopleOf(record, field = '') {
	const list = record?.[textIn(field) || 'portalTeam']
	return (Array.isArray(list) ? list : [])
		.filter((entry) => entry && textIn(entry.name) !== '')
		.map((entry, index) => {
			const name = textIn(entry.name)
			const label = textIn(entry.actionLabel)
			const href = actionHref(entry.actionHref)
			return {
				key: `${index}-${name}`,
				name,
				initials: initialsOf(name),
				role: textIn(entry.role),
				actionLabel: label !== '' && href !== '' ? label : '',
				href: label !== '' ? href : '',
			}
		})
}

/**
 * The line under the list in the page language: `notes[lang]`, else `note`.
 *
 * @param {string} note The authored line.
 * @param {object} notes The line per language.
 * @param {string} locale The page language.
 * @return {string} The line, or ''.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-an-own-record-may-name-its-people-each-with-a-role-and-one-action
 */
export function noteIn(note, notes, locale) {
	const lang = String(locale || '').split('-')[0]
	return textIn(notes?.[lang]) || textIn(note)
}
