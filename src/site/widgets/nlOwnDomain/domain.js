// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the own-environment domain and sign-in block draws
// (client-environment-status task 2, REQ-CES-010): from the visitor's own
// `clientEnvironments` row, the address of the workplace, other addresses it
// answers on, when its certificate ends, the identity provider, how groups
// are synchronised and whether administrators need a second step. A value
// the row does not carry is left out, never replaced by an example
// (REQ-CES-011).

import { factsRecord, factText } from '../nlOwnFacts/facts.js'

export { factsRecord as domainRecord }

/**
 * The second-step setting in words, '' when it is not stated.
 *
 * @param {unknown} second The stored value.
 * @param {(key: string) => string} tr The translator.
 * @return {string} The words.
 */
function secondStepText(second, tr) {
	if (second === true || second === 'true') {
		return tr('Required')
	}
	if (second === false || second === 'false') {
		return tr('Not required')
	}
	return ''
}

/**
 * The row fields each fact reads, the name stackiq's environment row uses
 * first and the older name after it.
 */
const FIELDS = {
	domain: ['host', 'domain'],
	aliases: ['otherHosts', 'aliases'],
	certificateEnds: ['certificateValidUntil', 'certificateEnds'],
	second: ['secondFactorForAdmins', 'adminSecondStep'],
}

/**
 * The first of the named row fields that holds a value.
 *
 * @param {object} row The visitor's own environment row.
 * @param {Array<string>} names The field names, in order of preference.
 * @return {unknown} The value, undefined when none holds one.
 */
function firstOf(row, names) {
	return names
		.map((name) => row[name])
		.find((value) => value !== null && value !== undefined)
}

/**
 * The second-step setting as words, or the stored text when it is no boolean.
 *
 * @param {object} row The visitor's own environment row.
 * @param {(key: string) => string} tr The translator.
 * @return {string} The text, '' when not stated.
 */
function secondOf(row, tr) {
	const raw = firstOf(row, FIELDS.second)
	return secondStepText(raw, tr) || factText(raw)
}

/**
 * The facts about where the workplace answers, as [key, label, value] rows.
 *
 * @param {object} row The visitor's own environment row.
 * @param {{tr: (key: string) => string, formatDay: (value: unknown) => string}} words The translator and the day writer.
 * @return {Array<Array<string>>} The rows.
 */
function addressFacts(row, words) {
	const { tr, formatDay } = words
	const ends = formatDay(firstOf(row, FIELDS.certificateEnds))
	return [
		[
			'domain',
			tr('Address of the workplace'),
			factText(firstOf(row, FIELDS.domain)),
		],
		['aliases', tr('Other addresses'), factText(firstOf(row, FIELDS.aliases))],
		['certificateEnds', tr('Certificate valid until'), ends],
	]
}

/**
 * The facts about how people sign in, as [key, label, value] rows.
 *
 * @param {object} row The visitor's own environment row.
 * @param {(key: string) => string} tr The translator.
 * @return {Array<Array<string>>} The rows.
 */
function signInFacts(row, tr) {
	return [
		[
			'identityProvider',
			tr('Identity provider'),
			factText(row.identityProvider),
		],
		['groupSync', tr('Group synchronisation'), factText(row.groupSync)],
		['adminSecondStep', tr('Second step for administrators'), secondOf(row, tr)],
	]
}

/**
 * The facts of the domain block as list items, in the order the board draws
 * them. A fact without a value is left out.
 *
 * @param {object|null} row The visitor's own environment row.
 * @param {(key: string) => string} tr The translator.
 * @param {(value: unknown) => string} formatDay Draws a stored date as a day, or ''.
 * @return {Array<{key: string, label: string, value: string}>} The items.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
 */
export function domainItems(row, tr, formatDay) {
	if (!row || typeof row !== 'object') {
		return []
	}
	return [...addressFacts(row, { tr, formatDay }), ...signInFacts(row, tr)]
		.filter(([, , value]) => value !== '')
		.map(([key, label, value]) => ({ key, label, value }))
}
