// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the own-environment health block draws (client-environment-status
// task 4, REQ-CES-003): one state per service of one of the visitor's own
// environments, from stackiq's `clientEnvironmentChecks` rows, and the
// one-line summary the overview greets with. The rows come from the shell's
// subject-scoped read only, so a check of another organisation's
// environment is never among them (REQ-CES-001).

/** The services in the order the board lists them (stackiq `environmentCheck.service`). */
export const SERVICES = [
	'workplace',
	'sign-in',
	'mail',
	'backup',
	'test-environment',
	'certificate',
]

/** The English name of each service, the key the translator looks up. */
export const SERVICE_NAMES = {
	workplace: 'Workplace',
	'sign-in': 'Sign-in',
	mail: 'Mail',
	backup: 'Back-up',
	'test-environment': 'Test environment',
	certificate: 'Certificate',
}

/** The text a state reads when the check carries none. */
export const STATE_TEXTS = {
	ok: 'Works',
	warning: 'Needs attention',
	failed: 'Does not work',
	unknown: 'Unknown',
}

/** The data badge tone of each state: the text always carries the meaning too. */
const TONES = {
	ok: 'success',
	warning: 'warning',
	failed: 'error',
	unknown: 'neutral',
}

/**
 * A stored date-time as a Date, or null.
 *
 * @param {unknown} value The value.
 * @return {Date|null} The date.
 */
function toTime(value) {
	if (typeof value !== 'string' || value.trim() === '') {
		return null
	}
	const date = new Date(value)
	return Number.isNaN(date.getTime()) ? null : date
}

/**
 * Whether a check is past its freshness limit: older than twice its
 * expected interval (stackiq REQ-ESF-003). A check without an interval or
 * a time is never called stale on that ground.
 *
 * @param {object} row The check.
 * @param {Date} now The moment of reading.
 * @return {boolean} Whether it reads as stale.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-block-without-an-answering-source-says-so-req-ces-011
 */
export function isStale(row, now) {
	const checked = toTime(row?.checkedAt)
	const interval = Number(row?.expectedIntervalMinutes)
	if (checked === null || !Number.isFinite(interval) || interval <= 0) {
		return false
	}
	return now.getTime() - checked.getTime() > 2 * interval * 60 * 1000
}

/**
 * The checks of the environment the block is about: the one the route
 * names, else the environment of the first row. Per service only the
 * newest check counts.
 *
 * @param {Array<object>|null} rows The visitor's check rows.
 * @param {string} routeParam The environment id the route carries, or ''.
 * @return {Array<object>} One row per service, in board order; unknown services last.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-health-of-each-service-and-when-it-was-last-checked-req-ces-003
 */
export function environmentChecks(rows, routeParam) {
	if (!Array.isArray(rows) || rows.length === 0) {
		return []
	}
	const newest = newestPerService(rows, wantedEnvironment(rows, routeParam))
	return [...newest.values()].sort(
		(a, b) =>
			serviceRank(a.service) - serviceRank(b.service)
			|| a.service.localeCompare(b.service),
	)
}

/**
 * The environment the checks are about: the route's, else the first row's.
 *
 * @param {Array<object>} rows The check rows.
 * @param {string} routeParam The environment id the route carries, or ''.
 * @return {string} The environment id, or ''.
 */
function wantedEnvironment(rows, routeParam) {
	if (String(routeParam || '') !== '') {
		return String(routeParam)
	}
	return String(rows.find((row) => row && row.environment)?.environment ?? '')
}

/**
 * The newest check of each service within the wanted environment.
 *
 * @param {Array<object>} rows The check rows.
 * @param {string} wanted The environment id, or '' for every environment.
 * @return {Map<string, object>} The newest row by service.
 */
function newestPerService(rows, wanted) {
	const newest = new Map()
	for (const row of rows) {
		if (!belongsTo(row, wanted)) {
			continue
		}
		const held = newest.get(row.service)
		if (!held || checkedTime(row) > checkedTime(held)) {
			newest.set(row.service, row)
		}
	}
	return newest
}

/**
 * Whether a row is a check of a service within the wanted environment.
 *
 * @param {object} row The check row.
 * @param {string} wanted The environment id, or ''.
 * @return {boolean} Whether it counts.
 */
function belongsTo(row, wanted) {
	if (!isServiceRow(row)) {
		return false
	}
	return wanted === '' || String(row.environment ?? '') === wanted
}

/**
 * @param {object} row The check row.
 * @return {boolean} Whether it names a service.
 */
function isServiceRow(row) {
	return Boolean(row) && typeof row.service === 'string' && row.service !== ''
}

/**
 * When a check was made, as a number; the oldest possible when unknown.
 *
 * @param {object} row The check row.
 * @return {number} The time.
 */
function checkedTime(row) {
	return toTime(row.checkedAt)?.getTime() ?? -Infinity
}

/**
 * The place of a service on the board; unknown services come last.
 *
 * @param {string} service The service name.
 * @return {number} The rank.
 */
function serviceRank(service) {
	const at = SERVICES.indexOf(service)
	return at === -1 ? SERVICES.length : at
}

/**
 * The state a check reads as: its own when known and fresh, else unknown.
 *
 * @param {object} row The check.
 * @param {Date} now The moment of reading.
 * @return {string} ok, warning, failed or unknown.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-health-of-each-service-and-when-it-was-last-checked-req-ces-003
 */
export function checkState(row, now) {
	if (isStale(row, now)) {
		return 'unknown'
	}
	return Object.hasOwn(TONES, row?.state) ? row.state : 'unknown'
}

/**
 * The time of a check as the page prints it: hours and minutes today, the
 * day and month before it otherwise.
 *
 * @param {unknown} value The check's `checkedAt`.
 * @param {string} locale A BCP 47 tag.
 * @param {Date} now The moment of reading.
 * @return {string} The time, or '' when there is none.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-health-of-each-service-and-when-it-was-last-checked-req-ces-003
 */
export function checkTime(value, locale, now) {
	const date = toTime(value)
	if (date === null) {
		return ''
	}
	const sameDay = date.toDateString() === now.toDateString()
	const options = sameDay
		? { hour: '2-digit', minute: '2-digit' }
		: { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }
	return new Intl.DateTimeFormat(locale, options).format(date)
}

/**
 * One row of the block per service: its name, the text and tone of its
 * state, and when it was checked. A stale check reads "Not available right
 * now." with the time of its last result, never its old state (REQ-CES-011).
 *
 * @param {Array<object>} checks The environment's checks.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} locale A BCP 47 tag.
 * @param {Date} now The moment of reading.
 * @return {Array<{key: string, name: string, state: string, tone: string, text: string, time: string, datetime: string}>} The rows.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-health-of-each-service-and-when-it-was-last-checked-req-ces-003
 */
export function healthItems(checks, tr, locale, now) {
	return checks.map((row) => healthItem(row, tr, locale, now))
}

/**
 * @param {object} row One check.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} locale A BCP 47 tag.
 * @param {Date} now The moment of reading.
 * @return {object} The service's row.
 */
function healthItem(row, tr, locale, now) {
	const state = checkState(row, now)
	return {
		key: row.service,
		name: SERVICE_NAMES[row.service]
			? tr(SERVICE_NAMES[row.service])
			: row.service,
		state,
		tone: TONES[state],
		text: stateText(row, state, tr, now),
		time: checkTime(row.checkedAt, locale, now),
		datetime: toTime(row.checkedAt)?.toISOString() ?? '',
	}
}

/**
 * @param {object} row One check.
 * @param {string} state Its state.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {Date} now The moment of reading.
 * @return {string} The words: stale, else its own text, else the state's.
 */
function stateText(row, state, tr, now) {
	if (isStale(row, now)) {
		return tr('Not available right now.')
	}
	const own = typeof row.text === 'string' ? row.text.trim() : ''
	return own !== '' ? own : tr(STATE_TEXTS[state])
}

/**
 * The one line that sums the block up: everything works, or which services
 * do not. Failing services are named first; when none fail, those that need
 * attention; when none of those either, the ones that could not be checked.
 *
 * @param {Array<{name: string, state: string}>} items The rows.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {{text: string, tone: string}} The summary, or an empty text when there are no rows.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-health-of-each-service-and-when-it-was-last-checked-req-ces-003
 */
export function healthSummary(items, tr) {
	if (items.length === 0) {
		return { text: '', tone: 'neutral' }
	}
	const named = (state) =>
		items.filter((item) => item.state === state).map((item) => item.name)
	const failed = named('failed')
	if (failed.length > 0) {
		return {
			text: tr('Not working: {services}.', { services: failed.join(', ') }),
			tone: 'error',
		}
	}
	const warning = named('warning')
	if (warning.length > 0) {
		return {
			text: tr('Needs attention: {services}.', {
				services: warning.join(', '),
			}),
			tone: 'warning',
		}
	}
	const unknown = named('unknown')
	if (unknown.length > 0) {
		return {
			text: tr('Could not be checked: {services}.', {
				services: unknown.join(', '),
			}),
			tone: 'neutral',
		}
	}
	return { text: tr('Everything works.'), tone: 'success' }
}

/**
 * The newest check of the rows, as the "last check" the board prints.
 *
 * @param {Array<object>} checks The environment's checks.
 * @return {string} The newest `checkedAt`, or ''.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-health-of-each-service-and-when-it-was-last-checked-req-ces-003
 */
export function lastCheck(checks) {
	let newest = null
	for (const row of checks) {
		newest = laterOf(newest, toTime(row.checkedAt))
	}
	return newest === null ? '' : newest.toISOString()
}

/**
 * @param {Date|null} newest The latest so far.
 * @param {Date|null} time A candidate.
 * @return {Date|null} The later of the two.
 */
function laterOf(newest, time) {
	return time !== null && (newest === null || time > newest) ? time : newest
}
