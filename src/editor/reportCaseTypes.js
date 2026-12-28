/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The page editor's case type picker for a report block (REQ-RWA-008). Free
 * of Vue so the node tests drive it directly.
 */

/**
 * A list, or an empty one for anything else.
 *
 * @param {unknown} value The value.
 * @return {Array<object>} The list.
 */
function listOf(value) {
	return Array.isArray(value) ? value : []
}

/**
 * One case type as the editor offers it.
 *
 * @param {object} entry The contributed entry.
 * @param {{app: string, id: string}} owner The contributing app and the case type id.
 * @return {object} The case type.
 */
function caseTypeOf(entry, { app, id }) {
	return {
		app,
		id,
		label: text(entry?.label) || id,
		register: text(entry?.register),
		schema: text(entry?.schema),
	}
}

/**
 * The report case types an author can place a report block on, from the
 * anonymous contributions answer (`GET /api/content/contributions`), each
 * case type of an app once.
 *
 * @param {object} answer The answer's body.
 * @return {Array<{app: string, id: string, label: string, register: string, schema: string}>} The case types.
 * @spec openspec/specs/report-without-an-account/spec.md#requirement-a-report-block-offers-the-case-types-the-apps-declare-req-rwa-008
 */
export function reportCaseTypesFrom(answer) {
	const caseTypes = []
	// An app contributes once per audience it serves, so the same case type
	// can arrive more than once; it is offered once.
	const seen = new Set()
	for (const contribution of listOf(answer?.contributions)) {
		const app = text(contribution?.app)
		for (const entry of listOf(contribution?.reportCaseTypes)) {
			const id = text(entry?.id)
			if (id === '' || seen.has(`${app}/${id}`)) {
				continue
			}
			seen.add(`${app}/${id}`)
			caseTypes.push(caseTypeOf(entry, { app, id }))
		}
	}

	return caseTypes
}

/**
 * The props a chosen case type sets: its id with the register and schema it
 * lives in, so the three never point at different case types. An unknown
 * choice clears all three.
 *
 * @param {Array<{id: string, register: string, schema: string}>} caseTypes The case types offered.
 * @param {string} value The option's case type id, or ''.
 * @return {{caseType: (string|undefined), register: (string|undefined), schema: (string|undefined)}} The props.
 * @spec openspec/specs/report-without-an-account/spec.md#requirement-a-report-block-offers-the-case-types-the-apps-declare-req-rwa-008
 */
export function reportCaseTypeChoice(caseTypes, value) {
	const chosen = (Array.isArray(caseTypes) ? caseTypes : []).find(
		(caseType) => caseType.id === value,
	)
	if (!chosen) {
		return { caseType: undefined, register: undefined, schema: undefined }
	}

	return {
		caseType: chosen.id,
		register: chosen.register || undefined,
		schema: chosen.schema || undefined,
	}
}

/**
 * @param {unknown} value A value that should be text.
 * @return {string} The value as trimmed text, '' when it is not a string or number.
 */
function text(value) {
	return typeof value === 'string' || typeof value === 'number'
		? String(value).trim()
		: ''
}
