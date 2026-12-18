// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the own-environment maintenance line draws (board
// commonground/PtTickets "Storingen en onderhoud": "Gepland: za 20 dec
// 02.00 uur, update naar 33.0.2, 10 minuten."): the next planned
// maintenance window of one of the visitor's own environments, from
// stackiq's `clientMaintenance` rows (`maintenanceWindow`). The rows come
// from the shell's subject-scoped read only (REQ-CES-001).
//
// Imports only dates.js, so the tests read it as node.

import { dateLocale, toDate } from '../../components/mijn/dates.js'

/**
 * A stored date-time as epoch milliseconds, or NaN.
 *
 * @param {unknown} value The value.
 * @return {number} The time.
 */
function timeOf(value) {
	return typeof value === 'string' ? new Date(value).getTime() : Number.NaN
}

/**
 * The next planned window: status planned (or none), not yet over, the
 * earliest start first; of the environment the route names when it names
 * one. Null when there is none.
 *
 * @param {Array<object>|null} rows The visitor's maintenance rows.
 * @param {string} routeParam The environment id the route carries, or ''.
 * @param {Date} [now] Now, for a test.
 * @return {object|null} The window.
 * @spec openspec/changes/aside-note-planned-maintenance/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-next-planned-maintenance
 */
export function nextWindow(rows, routeParam, now = new Date()) {
	if (!Array.isArray(rows)) {
		return null
	}
	const wanted = String(routeParam || '')
	const at = now.getTime()
	const planned = rows
		.filter((row) => row && typeof row === 'object')
		.filter((row) => (row.status ?? 'planned') === 'planned')
		.filter((row) => wanted === '' || String(row.environment ?? '') === wanted)
		.filter((row) => !Number.isNaN(timeOf(row.startsAt)))
		.filter((row) => {
			const end = timeOf(row.endsAt)
			return (Number.isNaN(end) ? timeOf(row.startsAt) : end) > at
		})
		.sort((a, b) => timeOf(a.startsAt) - timeOf(b.startsAt))
	return planned[0] || null
}

/**
 * The window's moment as the board writes it: "za 20 dec 02.00 uur",
 * "Sat 20 Dec 02:00".
 *
 * @param {string} value The start.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} locale The page language.
 * @return {string} The moment, or '' when it is no date.
 */
export function windowMoment(value, tr, locale) {
	const date = toDate(value)
	if (!date || typeof value !== 'string' || !value.includes('T')) {
		return ''
	}
	const lang = dateLocale(locale)
	const weekday = new Intl.DateTimeFormat(lang, { weekday: 'short' })
		.format(date)
		.replace(/\.$/, '')
	const month = new Intl.DateTimeFormat(lang, { month: 'short' })
		.format(date)
		.replace(/\.$/, '')
	const pad = (n) => String(n).padStart(2, '0')
	const time = tr('{hours}:{minutes}', {
		hours: pad(date.getHours()),
		minutes: pad(date.getMinutes()),
	})
	return tr('{day} {time}', {
		day: `${weekday} ${date.getDate()} ${month}`,
		time,
	})
}

/**
 * What the window changes, in a few words: the update of Nextcloud itself
 * ("update naar 33.0.2"), else the window's own title, else ''.
 *
 * @param {object} window The window.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string} The words.
 */
export function windowWhat(window, tr) {
	const changes = Array.isArray(window?.changes) ? window.changes : []
	const core = changes.find(
		(change) => change && change.target === 'nextcloud' && change.toVersion,
	)
	if (core) {
		return tr('update to {version}', { version: String(core.toVersion) })
	}
	const title = typeof window?.title === 'string' ? window.title.trim() : ''
	return title.charAt(0).toLowerCase() + title.slice(1)
}

/**
 * @param {object} window The window.
 * @return {number|null} The downtime in minutes, null when unknown.
 */
function downtimeOf(window) {
	const raw = window?.downtimeMinutes
	if (isBlank(raw)) {
		return null
	}
	const minutes = Number(raw)
	return Number.isFinite(minutes) && minutes >= 0 ? minutes : null
}

/**
 * @param {unknown} value A value.
 * @return {boolean} Whether it is null, undefined or ''.
 */
function isBlank(value) {
	return value === null || value === undefined || value === ''
}

/**
 * How long the environment is down: "10 minuten", "1 minuut", or
 * "zonder onderbreking" at 0; '' when unknown.
 *
 * @param {object} window The window.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string} The words.
 */
export function windowDowntime(window, tr) {
	const minutes = downtimeOf(window)
	if (minutes === null) {
		return ''
	}
	if (minutes === 0) {
		return tr('without downtime')
	}
	if (minutes === 1) {
		return tr('1 minute')
	}
	return tr('{count} minutes', { count: Math.round(minutes) })
}

/**
 * The one line: "Gepland: za 20 dec 02.00 uur, update naar 33.0.2,
 * 10 minuten." Without a window: "Geen onderhoud gepland."
 *
 * @param {object|null} window The window.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} locale The page language.
 * @return {string} The line.
 * @spec openspec/changes/aside-note-planned-maintenance/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-next-planned-maintenance
 */
export function plannedLine(window, tr, locale) {
	if (!window) {
		return tr('No maintenance planned.')
	}
	const parts = [
		windowMoment(window.startsAt, tr, locale),
		windowWhat(window, tr),
		windowDowntime(window, tr),
	].filter((part) => part !== '')
	return tr('Planned: {what}.', { what: parts.join(', ') })
}
