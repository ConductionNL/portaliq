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
 * @spec openspec/changes/archive/2026-12-26-aside-note-planned-maintenance/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-next-planned-maintenance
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
 * @spec openspec/changes/archive/2026-12-26-aside-note-planned-maintenance/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-next-planned-maintenance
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

/**
 * The window's moment written out, "zaterdag 20 december, 02.00 uur" (board
 * commonground/PtStart "Volgende update"), or '' without a time.
 *
 * @param {string} value The ISO date-time.
 * @param {(key: string, vars?: object) => string} tr The page translator.
 * @param {string} locale The page locale.
 * @return {string} The moment.
 * @spec openspec/changes/maintenance-card/specs/portal-contribution-contract/spec.md#requirement-the-next-maintenance-may-draw-as-a-card-with-what-it-means-and-what-to-do
 */
export function windowMomentLong(value, tr, locale) {
	const date = toDate(value)
	if (!date || typeof value !== 'string' || !value.includes('T')) {
		return ''
	}
	const lang = dateLocale(locale)
	const weekday = new Intl.DateTimeFormat(lang, { weekday: 'long' }).format(date)
	const month = new Intl.DateTimeFormat(lang, { month: 'long' }).format(date)
	const pad = (n) => String(n).padStart(2, '0')
	const time = tr('{hours}:{minutes}', {
		hours: pad(date.getHours()),
		minutes: pad(date.getMinutes()),
	})
	return tr('{day}, {time}', {
		day: `${weekday} ${date.getDate()} ${month}`,
		time,
	})
}

/**
 * What the window brings, as a card title: "Nextcloud 33.0.2" for a core
 * update, else the window's own title.
 *
 * @param {object} window The maintenance window.
 * @param {(key: string, vars?: object) => string} tr The page translator.
 * @return {string} The subject, or ''.
 * @spec openspec/changes/maintenance-card/specs/portal-contribution-contract/spec.md#requirement-the-next-maintenance-may-draw-as-a-card-with-what-it-means-and-what-to-do
 */
function windowSubject(window, tr) {
	const changes = Array.isArray(window?.changes) ? window.changes : []
	const core = changes.find(
		(change) => change && change.target === 'nextcloud' && change.toVersion,
	)
	if (core) {
		return tr('Nextcloud {version}', { version: String(core.toVersion) })
	}
	return typeof window?.title === 'string' ? window.title.trim() : ''
}

/**
 * What the window means for the client, in sentences: how long the
 * environment is unreachable, and when the test environment already had the
 * update, to check the connections there.
 *
 * @param {object} window The maintenance window.
 * @param {(key: string, vars?: object) => string} tr The page translator.
 * @param {Date} [now] The moment to compare with, for tests.
 * @return {string} The sentences, or ''.
 * @spec openspec/changes/maintenance-card/specs/portal-contribution-contract/spec.md#requirement-the-next-maintenance-may-draw-as-a-card-with-what-it-means-and-what-to-do
 */
function windowMeaning(window, tr, now) {
	const sentences = []
	const minutes = downtimeOf(window)
	if (minutes === 0) {
		sentences.push(tr('Your environment stays reachable.'))
	} else if (minutes === 1) {
		sentences.push(tr('Your environment is unreachable for 1 minute.'))
	} else if (minutes !== null) {
		sentences.push(
			tr('Your environment is unreachable for {count} minutes.', {
				count: Math.round(minutes),
			}),
		)
	}
	const tested = timeOf(window?.testedOnTestEnvironmentAt)
	if (!Number.isNaN(tested) && tested <= now.getTime()) {
		sentences.push(
			tr(
				'Your test environment already had this update: check that your connections still work.',
			),
		)
	}
	return sentences.join(' ')
}

/**
 * The card board commonground/PtStart "Volgende update" draws: the window's
 * subject and moment as a title, and what it means as text; null without a
 * planned window, so the card says the calm line instead.
 *
 * @param {object|null} window What {@link nextWindow} answered.
 * @param {(key: string, vars?: object) => string} tr The page translator.
 * @param {string} locale The page locale.
 * @param {Date} [now] The moment to compare with, for tests.
 * @return {{title: string, text: string}|null} The card.
 * @spec openspec/changes/maintenance-card/specs/portal-contribution-contract/spec.md#requirement-the-next-maintenance-may-draw-as-a-card-with-what-it-means-and-what-to-do
 */
export function maintenanceCard(window, tr, locale, now = new Date()) {
	if (!window) {
		return null
	}
	const title = [
		windowSubject(window, tr),
		windowMomentLong(window.startsAt, tr, locale),
	]
		.filter((part) => part !== '')
		.join(', ')
	return { title, text: windowMeaning(window, tr, now) }
}

/**
 * The card titled with the window's time span, the new versions and what
 * the window means as its text (board conduction/PtEnvironment
 * "Onderhoudsvenster"); null without a window that has a same-day span, so
 * the caller falls back to {@link maintenanceCard}.
 *
 * @param {object|null} window What {@link nextWindow} answered.
 * @param {{tr: (key: string, vars?: object) => string, locale: string, now?: Date}} page The page translator, locale and moment.
 * @return {{title: string, text: string}|null} The card.
 * @spec openspec/changes/maintenance-card-window-range/specs/portal-contribution-contract/spec.md#requirement-the-maintenance-card-may-title-the-window-as-its-time-span
 */
export function windowSpanCard(window, page) {
	const title = window ? windowRange(window, page) : ''
	if (title === '') {
		return null
	}
	const meaning = windowMeaning(window, page.tr, page.now || new Date())
	const text = [windowChanges(window, page.locale), meaning]
		.filter((part) => part !== '')
		.join(' ')
	return { title, text }
}

/**
 * The card's authored links, `{label, labels?, href}` each: the words in the
 * page language, and only a site path or an http(s) address.
 *
 * @param {unknown} actions The authored list.
 * @param {string} language The page language.
 * @return {Array<{key: string, label: string, href: string}>} The links.
 * @spec openspec/changes/maintenance-card/specs/portal-contribution-contract/spec.md#requirement-the-next-maintenance-may-draw-as-a-card-with-what-it-means-and-what-to-do
 */
export function cardActions(actions, language) {
	return (Array.isArray(actions) ? actions : [])
		.filter((action) => action && typeof action === 'object')
		.map((action, index) => {
			const own =
				action.labels && typeof action.labels === 'object'
					? action.labels[language]
					: ''
			const label = String(
				(typeof own === 'string' && own.trim()) || action.label || '',
			).trim()
			const href = typeof action.href === 'string' ? action.href.trim() : ''
			const safe = /^\/(?!\/)/.test(href) || /^https?:\/\//i.test(href)
			return { key: `${index}-${label}`, label, href: safe ? href : '' }
		})
		.filter((action) => action.label !== '' && action.href !== '')
}

/**
 * The authored links with the address a `field` names read from the window
 * (board conduction/PtEnvironment "Lees het draaiboek": runbookUrl); a link
 * whose field holds no address keeps its own href. {@link cardActions} then
 * keeps only safe addresses.
 *
 * @param {unknown} actions The authored list.
 * @param {object|null} window The next window.
 * @return {unknown} The list, each action with its address filled in.
 * @spec openspec/changes/maintenance-card-window-range/specs/portal-contribution-contract/spec.md#requirement-the-maintenance-card-may-title-the-window-as-its-time-span
 */
export function withFieldHrefs(actions, window) {
	if (!Array.isArray(actions)) {
		return actions
	}
	return actions.map((action) => {
		const value = fieldValue(action, window)
		return value === '' ? action : { ...action, href: value }
	})
}

/**
 * The non-empty text in the window field an action names, or ''.
 *
 * @param {unknown} action The authored action.
 * @param {object|null} window The next window.
 * @return {string} The value.
 */
function fieldValue(action, window) {
	const field = typeof action?.field === 'string' ? action.field.trim() : ''
	const value = field !== '' ? window?.[field] : ''
	return typeof value === 'string' ? value.trim() : ''
}

/** Product names as their makers write them; another target reads capitalised. */
const PRODUCT_NAMES = {
	nextcloud: 'Nextcloud',
	openregister: 'OpenRegister',
	opencatalogi: 'OpenCatalogi',
}

/**
 * A version as a reader says it: trailing `.0` parts left off, the major kept
 * ("32.0.0" is "32", "2.5.0" is "2.5").
 *
 * @param {unknown} version The version.
 * @return {string} The short version, or ''.
 */
function shortVersion(version) {
	let text = typeof version === 'string' ? version.trim() : ''
	while (/^\d+(\.\d+)*\.0$/.test(text)) {
		text = text.slice(0, -2)
	}
	return text
}

/**
 * What the window brings, as one sentence of products and their new
 * versions (board conduction/PtEnvironment "Nextcloud 32, Dossiq 2.5 en
 * OpenRegister 3.2."), or '' without a change that names both.
 *
 * @param {object} window The maintenance window.
 * @param {string} locale The page locale.
 * @return {string} The sentence.
 * @spec openspec/changes/maintenance-card-window-range/specs/portal-contribution-contract/spec.md#requirement-the-maintenance-card-may-title-the-window-as-its-time-span
 */
export function windowChanges(window, locale) {
	const changes = Array.isArray(window?.changes) ? window.changes : []
	const names = changes
		.filter((change) => change && typeof change.target === 'string')
		.map((change) => {
			const target = change.target.trim()
			const name =
				PRODUCT_NAMES[target.toLowerCase()]
				|| target.charAt(0).toUpperCase() + target.slice(1)
			const version = shortVersion(change.toVersion)
			return target !== '' && version !== '' ? `${name} ${version}` : ''
		})
		.filter((one) => one !== '')
	if (names.length === 0) {
		return ''
	}
	return `${new Intl.ListFormat(dateLocale(locale), { type: 'conjunction' }).format(names)}.`
}

/**
 * The window's start and end when both carry a time and fall on one day, the
 * end after the start; null otherwise.
 *
 * @param {object} window The maintenance window.
 * @return {{start: Date, end: Date}|null} The span.
 */
function sameDaySpan(window) {
	const start = timedDate(window?.startsAt)
	const end = timedDate(window?.endsAt)
	if (!start || !end || end <= start) {
		return null
	}
	return start.toDateString() === end.toDateString() ? { start, end } : null
}

/**
 * A moment that carries a time of day, as a date; null for a bare date or nothing.
 *
 * @param {unknown} value The stored moment.
 * @return {Date|null} The date.
 */
function timedDate(value) {
	return String(value ?? '').includes('T') ? toDate(value) : null
}

/**
 * A time as hours and minutes in the page's own notation.
 *
 * @param {Date} date The moment.
 * @param {(key: string, vars?: object) => string} tr The page translator.
 * @return {string} The time.
 */
function clockTime(date, tr) {
	const pad = (n) => String(n).padStart(2, '0')
	return tr('{hours}:{minutes}', {
		hours: pad(date.getHours()),
		minutes: pad(date.getMinutes()),
	})
}

/**
 * A day written out with a capital: weekday, date and month ("Vrijdag 18 december").
 *
 * @param {Date} date The day.
 * @param {string} locale The page locale.
 * @return {string} The day.
 */
function spokenDay(date, locale) {
	const lang = dateLocale(locale)
	const weekday = new Intl.DateTimeFormat(lang, { weekday: 'long' }).format(date)
	const month = new Intl.DateTimeFormat(lang, { month: 'long' }).format(date)
	const day = `${weekday} ${date.getDate()} ${month}`
	return day.charAt(0).toUpperCase() + day.slice(1)
}

/**
 * The window as its time span (board conduction/PtEnvironment "Donderdag 18
 * december, 20:00 tot 22:00"): the day written out with a capital, then the
 * start and end times; '' without a start time, or an end on another day.
 *
 * @param {object} window The maintenance window.
 * @param {{tr: (key: string, vars?: object) => string, locale: string}} page The page translator and locale.
 * @return {string} The span.
 * @spec openspec/changes/maintenance-card-window-range/specs/portal-contribution-contract/spec.md#requirement-the-maintenance-card-may-title-the-window-as-its-time-span
 */
export function windowRange(window, page) {
	const span = sameDaySpan(window)
	if (!span) {
		return ''
	}
	return page.tr('{day}, {from} to {to}', {
		day: spokenDay(span.start, page.locale),
		from: clockTime(span.start, page.tr),
		to: clockTime(span.end, page.tr),
	})
}
