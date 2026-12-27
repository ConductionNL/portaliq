// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * The rows a `serviceLevels` block draws: per target of the agreement, the
 * target, this month's average and how far within (or over) the target it
 * is (board conduction/PtTickets "De maand tegen de afspraken").
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-how-the-operator-met-the-service-levels-req-csp-004
 */

const DURATION =
	/^(-)?P(?=\d|T\d)(?:(\d+)D)?(?:T(?=\d)(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?)?$/

/** Minutes per day, hour and minute; seconds round to the nearest minute. */
const MINUTES = [1440, 60, 1]

/**
 * An ISO 8601 duration in whole minutes, signed; null when it is not one.
 *
 * @param {unknown} value The duration, such as `PT1H40M` or `-PT2H`.
 * @return {number|null} The minutes.
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-one-records-service-levels-are-served-to-its-organisation
 */
export function durationMinutes(value) {
	const match = typeof value === 'string' ? DURATION.exec(value) : null
	if (match === null) {
		return null
	}
	const [days, hours, minutes, seconds] = match
		.slice(2)
		.map((part) => Number(part ?? 0))
	const total =
		[days, hours, minutes].reduce((sum, part, at) => sum + part * MINUTES[at], 0)
		+ Math.round(seconds / 60)
	return match[1] === '-' ? -total : total
}

/**
 * Minutes as the reader says them: hours and minutes, never days, because
 * the agreement promises a resolution "within 72 hours".
 *
 * @param {number} minutes The minutes, not negative.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string} Such as "1 uur 40 min".
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-month-against-the-targets
 */
export function durationLabel(minutes, tr) {
	const vars = { hours: Math.floor(minutes / 60), minutes: minutes % 60 }
	const key =
		vars.hours === 0
			? '{minutes} min'
			: vars.minutes === 0
				? '{hours} h'
				: '{hours} h {minutes} min'
	return tr(key, vars)
}

/** The margin's three sides, by the sign of the margin: over, on and within the target. */
const SIDES = [
	{ key: '{duration} over the target', tone: 'warning' },
	{ key: 'Exactly on the target', tone: 'success' },
	{ key: '{duration} within the target', tone: 'success' },
]

/**
 * How far within the target the month is, with its tone.
 *
 * @param {number|null} margin The margin in minutes; negative is over the target.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {{label: string, tone: string}|null} Null when nothing was measured.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-month-against-the-targets
 */
export function marginOf(margin, tr) {
	if (margin === null) {
		return null
	}
	const side = SIDES[Math.sign(margin) + 1]
	return {
		label: tr(side.key, { duration: durationLabel(Math.abs(margin), tr) }),
		tone: side.tone,
	}
}

/**
 * This month's average as the block says it, or that nothing was measured.
 *
 * @param {number|null} average The average in minutes.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string} The line.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-month-against-the-targets
 */
function averageLine(average, tr) {
	if (average === null) {
		return tr('Nothing measured this month')
	}
	return tr('This month on average {duration}', {
		duration: durationLabel(average, tr),
	})
}

/**
 * A duration that is a measured length of time, in minutes, or null.
 *
 * @param {unknown} value The duration.
 * @return {number|null} The minutes, never negative.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-month-against-the-targets
 */
function measuredMinutes(value) {
	const minutes = durationMinutes(value)
	return minutes !== null && minutes >= 0 ? minutes : null
}

/**
 * The row's name: its label, else its kind.
 *
 * @param {object} row The served row.
 * @return {string} The name.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-month-against-the-targets
 */
function nameOf(row) {
	return String(row.label || row.kind || '')
}

/**
 * One served row as the block draws it, or null when it has no sound target.
 * Without a measured average there is no margin to show.
 *
 * @param {object} row The served row.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {object|null} The row: key, label, target, average and margin.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-month-against-the-targets
 */
function drawnRow(row, tr) {
	const target = measuredMinutes(row?.target)
	if (target === null) {
		return null
	}
	const average = measuredMinutes(row.average)
	const margin = average === null ? null : durationMinutes(row.margin)
	return {
		key: String(row.kind),
		label: nameOf(row),
		target: tr('Within {duration}', { duration: durationLabel(target, tr) }),
		average: averageLine(average, tr),
		margin: marginOf(margin, tr),
	}
}

/**
 * The rows of a service-levels answer. A row without a target is left out.
 *
 * @param {Array<object>|null|undefined} serviceLevels The rows the portal served.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {Array<object>} The rows.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-month-against-the-targets
 */
export function serviceLevelRows(serviceLevels, tr) {
	return (Array.isArray(serviceLevels) ? serviceLevels : [])
		.map((row) => drawnRow(row, tr))
		.filter((row) => row !== null)
}
