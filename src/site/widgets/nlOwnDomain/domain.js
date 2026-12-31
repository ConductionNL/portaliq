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
	// stackiq's environment row names these host, otherHosts,
	// certificateValidUntil and secondFactorForAdmins; the older names stay
	// readable.
	const secondRaw = row.secondFactorForAdmins ?? row.adminSecondStep
	const secondText =
		secondStepText(secondRaw, tr) || factText(secondRaw)
	const candidates = [
		['domain', tr('Address of the workplace'), factText(row.host ?? row.domain)],
		['aliases', tr('Other addresses'), factText(row.otherHosts ?? row.aliases)],
		[
			'certificateEnds',
			tr('Certificate valid until'),
			formatDay(row.certificateValidUntil ?? row.certificateEnds),
		],
		[
			'identityProvider',
			tr('Identity provider'),
			factText(row.identityProvider),
		],
		['groupSync', tr('Group synchronisation'), factText(row.groupSync)],
		['adminSecondStep', tr('Second step for administrators'), secondText],
	]
	return candidates
		.filter(([, , value]) => value !== '')
		.map(([key, label, value]) => ({ key, label, value }))
}
