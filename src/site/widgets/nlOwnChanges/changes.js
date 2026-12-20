// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the own-environment changes block draws (client-environment-status
// task 2, REQ-CES-009): the latest changes to one of the visitor's own
// environments, newest first, each with a label, a date and a tone that
// marks an incident apart from a change, from stackiq's
// `clientEnvironmentEvents` rows (`environmentEvent`). The rows come from the
// shell's subject-scoped read only (REQ-CES-001).

/**
 * A stored date-time as epoch milliseconds, or -Infinity.
 *
 * @param {unknown} value The value.
 * @return {number} The time.
 */
function timeOf(value) {
	const time = typeof value === 'string' ? new Date(value).getTime() : Number.NaN
	return Number.isNaN(time) ? -Infinity : time
}

/**
 * The events of one environment, newest first, at most `limit`: the
 * environment the route names, else the first row's. A route naming an
 * environment that is not the visitor's finds nothing.
 *
 * @param {Array<object>|null} rows The visitor's event rows.
 * @param {string} routeParam The environment id the route carries, or ''.
 * @param {number} limit How many, at most.
 * @return {Array<object>} The events.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-recent-changes-to-the-environment-req-ces-009
 */
export function latestEvents(rows, routeParam, limit) {
	if (!Array.isArray(rows)) {
		return []
	}
	const wanted =
		String(routeParam || '') !== ''
			? String(routeParam)
			: String(rows.find((row) => row && row.environment)?.environment ?? '')
	return rows
		.filter((row) => row && typeof row === 'object')
		.filter((row) => wanted === '' || String(row.environment ?? '') === wanted)
		.sort((a, b) => timeOf(b.occurredAt) - timeOf(a.occurredAt))
		.slice(0, Math.max(0, limit))
}

/**
 * Whether an event is an incident: its tone says so, or, without a tone,
 * its type.
 *
 * @param {object} row The event.
 * @return {boolean} Whether it is an incident.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-recent-changes-to-the-environment-req-ces-009
 */
export function isIncident(row) {
	if (row?.tone === 'incident' || row?.tone === 'change') {
		return row.tone === 'incident'
	}
	return row?.type === 'incident'
}

/**
 * The events as rows of the block: the label (the event's own, else
 * "Change" or "Incident"), the day it happened, and the incident's duration
 * when it is known.
 *
 * @param {Array<object>} events The events.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {(value: string) => string} dayText Formats a day.
 * @return {Array<{key: string, label: string, date: string, datetime: string, incident: boolean, duration: string}>} The rows.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-recent-changes-to-the-environment-req-ces-009
 */
export function changeItems(events, tr, dayText) {
	return events.map((row, index) => changeItem(row, index, tr, dayText))
}

/**
 * @param {object} row One event.
 * @param {number} index Its place in the list.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {(value: string) => string} dayText Formats a day.
 * @return {object} The row.
 */
function changeItem(row, index, tr, dayText) {
	const incident = isIncident(row)
	const day = typeof row.occurredAt === 'string' ? row.occurredAt.slice(0, 10) : ''
	return {
		key: String(row.id ?? `${row.occurredAt ?? ''}-${index}`),
		label: labelOf(row, incident, tr),
		date: day !== '' ? dayText(row.occurredAt) : '',
		datetime: day,
		incident,
		duration: incident ? durationText(row, tr) : '',
	}
}

/**
 * @param {object} row One event.
 * @param {boolean} incident Whether it is an incident.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string} The event's own label, else "Incident" or "Change".
 */
function labelOf(row, incident, tr) {
	const own = typeof row.label === 'string' ? row.label.trim() : ''
	return own !== '' ? own : tr(incident ? 'Incident' : 'Change')
}

/**
 * @param {object} row One event.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string} The incident's duration in minutes, '' when unknown.
 */
function durationText(row, tr) {
	const minutes = Number(row.durationMinutes)
	const known =
		row.durationMinutes !== null
		&& row.durationMinutes !== undefined
		&& Number.isFinite(minutes)
	return known
		? tr('{minutes} min.', { minutes: Math.max(0, Math.trunc(minutes)) })
		: ''
}
