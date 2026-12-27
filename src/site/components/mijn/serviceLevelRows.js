// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * The rows a `serviceLevels` block draws: per target of the agreement, the
 * target, this month's average and how far within (or over) the target it
 * is (board conduction/PtTickets "De maand tegen de afspraken").
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-how-the-operator-met-the-service-levels-req-csp-004
 */

const DURATION = /^(-)?P(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?)?$/

/**
 * An ISO 8601 duration in whole minutes, signed; null when it is not one.
 * Seconds are rounded away: a service level is promised in minutes.
 *
 * @param {unknown} value The duration, such as `PT1H40M` or `-PT2H`.
 * @return {number|null} The minutes.
 */
export function durationMinutes(value) {
	if (typeof value !== 'string' || value === 'P' || value.endsWith('T')) {
		return null
	}
	const match = DURATION.exec(value)
	if (match === null || match.slice(2).every((part) => part === undefined)) {
		return null
	}
	const [, minus, days, hours, minutes, seconds] = match.map((part) => part ?? '0')
	const total =
		Number(days) * 1440
		+ Number(hours) * 60
		+ Number(minutes)
		+ Math.round(Number(seconds) / 60)
	return minus === '-' ? -total : total
}

/**
 * Minutes as the reader says them: hours and minutes, never days, because
 * the agreement promises a resolution "within 72 hours".
 *
 * @param {number} minutes The minutes, not negative.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string} Such as "1 uur 40 min".
 */
export function durationLabel(minutes, tr) {
	const hours = Math.floor(minutes / 60)
	const rest = minutes % 60
	if (hours === 0) {
		return tr('{minutes} min', { minutes: rest })
	}
	if (rest === 0) {
		return tr('{hours} h', { hours })
	}
	return tr('{hours} h {minutes} min', { hours, minutes: rest })
}

/**
 * How far within the target the month is, with its tone.
 *
 * @param {number|null} margin The margin in minutes; negative is over the target.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {{label: string, tone: string}|null} Null when nothing was measured.
 */
export function marginOf(margin, tr) {
	if (margin === null) {
		return null
	}
	if (margin === 0) {
		return { label: tr('Exactly on the target'), tone: 'success' }
	}
	if (margin > 0) {
		return {
			label: tr('{duration} within the target', {
				duration: durationLabel(margin, tr),
			}),
			tone: 'success',
		}
	}
	return {
		label: tr('{duration} over the target', {
			duration: durationLabel(-margin, tr),
		}),
		tone: 'warning',
	}
}

/**
 * The rows of a service-levels answer. A row without a target is left out.
 *
 * @param {Array<object>|null|undefined} serviceLevels The rows the portal served.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {Array<{key: string, label: string, target: string, average: string, margin: object|null}>} The rows.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-month-against-the-targets
 */
export function serviceLevelRows(serviceLevels, tr) {
	if (!Array.isArray(serviceLevels)) {
		return []
	}
	return serviceLevels.flatMap((row) => {
		const target = durationMinutes(row?.target)
		if (target === null || target < 0) {
			return []
		}
		const average = durationMinutes(row.average)
		const measured = average !== null && average >= 0
		return [
			{
				key: String(row.kind || ''),
				label: String(row.label || row.kind || ''),
				target: tr('Within {duration}', {
					duration: durationLabel(target, tr),
				}),
				average: measured
					? tr('This month on average {duration}', {
							duration: durationLabel(average, tr),
						})
					: tr('Nothing measured this month'),
				margin: measured ? marginOf(durationMinutes(row.margin), tr) : null,
			},
		]
	})
}
