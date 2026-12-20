// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// WHICH OF THE VISITOR'S ENVIRONMENTS AN OWN-ENVIRONMENT BLOCK IS ABOUT
// (client-environment-status). The back-ups, changes, health and
// availability blocks all show one environment: the one the route names,
// else the first row's. A route naming an environment that is not the
// visitor's finds nothing, because the rows come from the shell's
// subject-scoped read only (REQ-CES-001).
//
// Imports nothing, so the node tests read it directly.

/**
 * The environment wanted: the route's, else the first row's that names one.
 *
 * @param {Array<object>} rows The visitor's rows.
 * @param {string} routeParam The environment id the route carries, or ''.
 * @return {string} The environment id wanted, '' for any.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-back-ups-and-can-ask-for-a-restore-req-ces-008
 */
export function wantedEnvironment(rows, routeParam) {
	if (String(routeParam || '') !== '') {
		return String(routeParam)
	}
	return String(rows.find((row) => row && row.environment)?.environment ?? '')
}

/**
 * Whether a row belongs to the wanted environment ('' wants every one).
 *
 * @param {object} row The row.
 * @param {string} wanted The environment id wanted, or ''.
 * @return {boolean} Whether it belongs.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-back-ups-and-can-ask-for-a-restore-req-ces-008
 */
export function ofEnvironment(row, wanted) {
	return wanted === '' || String(row.environment ?? '') === wanted
}

/**
 * A stored date-time as epoch milliseconds, or -Infinity.
 *
 * @param {unknown} value The value.
 * @return {number} The time.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-back-ups-and-can-ask-for-a-restore-req-ces-008
 */
export function timeOrEarliest(value) {
	const time = typeof value === 'string' ? new Date(value).getTime() : Number.NaN
	return Number.isNaN(time) ? -Infinity : time
}
