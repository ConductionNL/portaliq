// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the own-environment availability block draws (client-environment-status
// task 2, REQ-CES-004): over the last N days of one of the visitor's own
// environments, the availability as a percentage, one mark per day and each
// incident with its date and duration, from stackiq's
// `clientEnvironmentAvailability` rows (`availabilityDay`). The rows come from
// the shell's subject-scoped read only (REQ-CES-001).

/**
 * A day as `YYYY-MM-DD` in UTC, the way stackiq counts days.
 *
 * @param {Date} date The moment.
 * @return {string} The day.
 */
export function utcDay(date) {
	return date.toISOString().slice(0, 10)
}

/**
 * The days of the period, oldest first, ending with today (UTC).
 *
 * @param {number} days How many days.
 * @param {Date} now The moment of reading.
 * @return {Array<string>} The days as `YYYY-MM-DD`.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-availability-over-a-period-req-ces-004
 */
export function periodDays(days, now) {
	const count = Math.max(1, Math.min(366, Math.trunc(Number(days)) || 30))
	const today = Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate())
	const out = []
	for (let back = count - 1; back >= 0; back--) {
		out.push(utcDay(new Date(today - back * 86400000)))
	}
	return out
}

/**
 * The visitor's day rows of one environment, by day: the environment the
 * route names, else the first row's. A route naming an environment that is
 * not the visitor's finds nothing.
 *
 * @param {Array<object>|null} rows The visitor's rows.
 * @param {string} routeParam The environment id the route carries, or ''.
 * @return {Map<string, object>} The rows by `YYYY-MM-DD`.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-client-sees-only-the-environments-of-the-organisation-they-act-for-req-ces-001
 */
export function rowsByDay(rows, routeParam) {
	const byDay = new Map()
	if (!Array.isArray(rows)) {
		return byDay
	}
	const wanted = wantedEnvironment(rows, routeParam)
	for (const row of rows) {
		if (isDayRowOf(row, wanted)) {
			byDay.set(row.date.slice(0, 10), row)
		}
	}
	return byDay
}

/**
 * @param {Array<object>} rows The visitor's rows.
 * @param {string} routeParam The environment id the route carries, or ''.
 * @return {string} The environment id wanted, '' for any.
 */
function wantedEnvironment(rows, routeParam) {
	if (String(routeParam || '') !== '') {
		return String(routeParam)
	}
	return String(rows.find((row) => row && row.environment)?.environment ?? '')
}

/**
 * @param {object} row A row.
 * @param {string} wanted The environment id wanted, '' for any.
 * @return {boolean} Whether it is a dated row of that environment.
 */
function isDayRowOf(row, wanted) {
	if (!row || typeof row.date !== 'string') {
		return false
	}
	return wanted === '' || String(row.environment ?? '') === wanted
}

/**
 * A day row's uptime, or null when it carries none.
 *
 * @param {object|undefined} row The row.
 * @return {number|null} The percentage.
 */
function uptime(row) {
	const value = Number(row?.uptimePercent)
	if (!row || row.uptimePercent === null || row.uptimePercent === '') {
		return null
	}
	return Number.isFinite(value) ? Math.min(100, Math.max(0, value)) : null
}

/**
 * The incidents of a day row, kept to those with a start.
 *
 * @param {object|undefined} row The row.
 * @return {Array<object>} The incidents.
 */
function incidentsOf(row) {
	return Array.isArray(row?.incidents)
		? row.incidents.filter(
				(incident) => incident && typeof incident.startedAt === 'string',
			)
		: []
}

/**
 * One mark per day of the period: its tone (success for a day fully up,
 * error for a day with an outage, neutral for a day without a figure) and
 * the label a screen reader and a tooltip read.
 *
 * @param {Array<string>} days The period's days.
 * @param {Map<string, object>} byDay The rows by day.
 * @param {(value: number) => string} percent Formats a percentage.
 * @param {(day: string) => string} dayText Formats a day.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {Array<{day: string, tone: string, label: string}>} The marks.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-availability-over-a-period-req-ces-004
 */
export function dayMarks(days, byDay, percent, dayText, tr) {
	return days.map((day) => {
		const row = byDay.get(day)
		const value = uptime(row)
		if (value === null) {
			return {
				day,
				tone: 'neutral',
				label: `${dayText(day)}: ${tr('Unknown')}`,
			}
		}
		const down =
			value < 100 || Number(row.downMinutes) > 0 || incidentsOf(row).length > 0
		return {
			day,
			tone: down ? 'error' : 'success',
			label: `${dayText(day)}: ${percent(value)}`,
		}
	})
}

/**
 * The availability over the period: the mean of the days that carry a
 * figure, or null when none does (honest absence, REQ-CES-011).
 *
 * @param {Array<string>} days The period's days.
 * @param {Map<string, object>} byDay The rows by day.
 * @return {number|null} The percentage.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-availability-over-a-period-req-ces-004
 */
export function periodUptime(days, byDay) {
	const values = days
		.map((day) => uptime(byDay.get(day)))
		.filter((value) => value !== null)
	if (values.length === 0) {
		return null
	}
	return values.reduce((sum, value) => sum + value, 0) / values.length
}

/**
 * Every incident in the period, newest first, each with its day and
 * duration.
 *
 * @param {Array<string>} days The period's days.
 * @param {Map<string, object>} byDay The rows by day.
 * @return {Array<{key: string, day: string, startedAt: string, minutes: number|null, text: string}>} The incidents.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-availability-over-a-period-req-ces-004
 */
export function periodIncidents(days, byDay) {
	const out = []
	for (const day of days) {
		for (const incident of incidentsOf(byDay.get(day))) {
			out.push(incidentEntry(day, incident))
		}
	}
	return out.sort((a, b) => b.startedAt.localeCompare(a.startedAt))
}

/**
 * Every incident in the period as the line a client reads: "50 min.
 * storing op 7 december 2026: Zoekserver niet bereikbaar".
 *
 * @param {{days: Array<string>, byDay: Map<string, object>}} period The period's days and the rows by day.
 * @param {{dayText: (day: string) => string, tr: (key: string, vars?: object) => string}} words Writes a day out, and the translator.
 * @return {Array<{key: string, day: string, text: string}>} The lines, newest first.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-availability-over-a-period-req-ces-004
 */
export function incidentLines(period, words) {
	const { dayText, tr } = words
	return periodIncidents(period.days, period.byDay).map((incident) => {
		const date = dayText(incident.day)
		const line =
			incident.minutes === null
				? tr('Outage on {date}', { date })
				: tr('{minutes} min. down on {date}', {
						minutes: incident.minutes,
						date,
					})
		return {
			key: incident.key,
			day: incident.day,
			text: incident.text !== '' ? `${line}: ${incident.text}` : line,
		}
	})
}

/**
 * @param {string} day The day.
 * @param {object} incident One incident of that day.
 * @return {{key: string, day: string, startedAt: string, minutes: number|null, text: string}} The entry.
 */
function incidentEntry(day, incident) {
	const minutes = Number(incident.minutes)
	return {
		key: `${day}-${incident.startedAt}`,
		day,
		startedAt: incident.startedAt,
		minutes:
			Number.isFinite(minutes) && incident.minutes !== null
				? Math.max(0, Math.trunc(minutes))
				: null,
		text: typeof incident.text === 'string' ? incident.text.trim() : '',
	}
}

/**
 * A percentage as the boards print it: two decimals, the page's separator.
 *
 * @param {string} tag A BCP 47 tag.
 * @return {(value: number) => string} The formatter.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-availability-over-a-period-req-ces-004
 */
export function percentFormat(tag) {
	const format = new Intl.NumberFormat(tag, {
		minimumFractionDigits: 2,
		maximumFractionDigits: 2,
	})
	return (value) => `${format.format(value)}%`
}
