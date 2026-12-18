// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The plain logic of the mijn omgeving action rows: the words of a deadline
// badge, the rows of a `tasks` block and of an `inbox` block, and the
// translator these components share. No Vue, so tests/mijn-components.spec.mjs
// runs it as node.
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004

import { formatTag, textLanguage } from '../../../shared/readingLanguage.js'
import strings from './strings.js'

/** The languages this folder's words are written in. */
const CARRIED = Object.keys(strings)

/** From this many days out a deadline counts down in days. */
export const COUNTDOWN_DAYS = 7

/** How many rows a list block shows when it declares no limit. */
export const DEFAULT_LIMIT = 5

const DAY_MS = 24 * 60 * 60 * 1000

/**
 * A translator that falls back to this folder's strings.
 *
 * @param {((key: string) => string)|null} t The site's translator.
 * @param {string} [locale] The page language.
 * @return {(key: string, vars?: object) => string}
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
 */
export function mijnTranslator(t, locale) {
	const own = strings[pageLanguage(locale)] || strings.en
	return function translate(key, vars) {
		const site = typeof t === 'function' ? t(key) : key
		const text = site !== key || !Object.hasOwn(own, key) ? site : own[key]
		return fillVars(text, vars || {})
	}
}

/**
 * @param {unknown} text The text with `{name}` places.
 * @param {object} vars The values by name.
 * @return {string} The text with the places filled.
 */
function fillVars(text, vars) {
	let filled = text
	for (const [name, value] of Object.entries(vars)) {
		filled = String(filled).split(`{${name}}`).join(String(value))
	}
	return String(filled)
}

/**
 * The page language: one this folder carries (`nl`, `en`, `fr`, `de`),
 * English for any other.
 *
 * @param {string} [locale] The locale handed in.
 * @return {string}
 */
function pageLanguage(locale) {
	return textLanguage(locale, CARRIED)
}

/**
 * A date at local midnight, or null when the value is no date.
 *
 * @param {string|Date} value The value.
 * @return {Date|null}
 */
function localDay(value) {
	const date = value instanceof Date ? value : new Date(value)
	if (!value || Number.isNaN(date.getTime())) {
		return null
	}
	return new Date(date.getFullYear(), date.getMonth(), date.getDate())
}

/**
 * A day in words: "12 oktober", with the year when it is not this year's.
 *
 * @param {Date} day The day.
 * @param {{today: Date, locale: string}} context Today and the page language.
 * @return {string}
 */
function dayInWords(day, context) {
	const { today, locale } = context
	const options = { day: 'numeric', month: 'long' }
	if (day.getFullYear() !== today.getFullYear()) {
		options.year = 'numeric'
	}
	return day.toLocaleDateString(formatTag(pageLanguage(locale), CARRIED), options)
}

/**
 * The badge of a deadline, in words: "Voor 12 oktober"; from seven days out
 * "Nog 3 dagen"; "Vandaag" on the day; "Verlopen" after it. The state gives
 * the colour, the text carries the meaning.
 *
 * @param {string|Date} due The deadline.
 * @param {Date} today Today.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} [locale] The page language.
 * @return {{text: string, state: string, datetime: string}|null} The badge, or null without a deadline.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
 */
export function deadlineBadge(due, today, tr, locale = 'nl') {
	const day = localDay(due)
	const now = localDay(today || new Date())
	if (!day || !now) {
		return null
	}
	const datetime = [
		day.getFullYear(),
		String(day.getMonth() + 1).padStart(2, '0'),
		String(day.getDate()).padStart(2, '0'),
	].join('-')
	return { ...countdown(day, { now, tr, locale }), datetime }
}

/**
 * The words and state of a deadline badge, by the days left.
 *
 * @param {Date} day The deadline's day.
 * @param {{now: Date, tr: (key: string, vars?: object) => string, locale: string}} context Today, the translator and the page language.
 * @return {{text: string, state: string}} The badge's words and state.
 */
function countdown(day, { now, tr, locale }) {
	const days = Math.round((day.getTime() - now.getTime()) / DAY_MS)
	if (days < 0) {
		return { text: tr('Overdue'), state: 'error' }
	}
	if (days === 0) {
		return { text: tr('Due today'), state: 'warning' }
	}
	if (days === 1) {
		return { text: tr('1 day left'), state: 'warning' }
	}
	if (days <= COUNTDOWN_DAYS) {
		return { text: tr('{count} days left', { count: days }), state: 'warning' }
	}
	return {
		text: tr('Before {date}', { date: dayInWords(day, { today: now, locale }) }),
		state: 'neutral',
	}
}

/**
 * The id of a row.
 *
 * @param {object} row The row.
 * @return {string}
 */
function idOf(row) {
	return String(row?.id || row?.uuid || row?.['@self']?.id || '')
}

/**
 * The block's limit, or the default.
 *
 * @param {object} block The block.
 * @return {number}
 */
function limitOf(block) {
	const limit = Number(block?.limit)
	return Number.isInteger(limit) && limit >= 1 ? limit : DEFAULT_LIMIT
}

/**
 * A sentence with `{field}` places filled from a row, or '' when a place
 * stays empty, so a half sentence never shows (lookup-by-row-field).
 *
 * @param {string|undefined} template The block's `titleTemplate`.
 * @param {object} row The row, with its looked-up values.
 * @return {string} The sentence, or ''.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-task-may-be-titled-by-a-sentence-with-fields
 */
export function filledTemplate(template, row) {
	if (typeof template !== 'string' || template === '') {
		return ''
	}
	let empty = false
	const out = template.replace(/\{([A-Za-z_][A-Za-z0-9_]*)\}/g, (match, name) => {
		const value = row?.[name]
		const text =
			typeof value === 'string' || typeof value === 'number'
				? String(value).trim()
				: ''
		if (text === '') {
			empty = true
		}
		return text
	})
	return empty ? '' : out
}

/**
 * The visitor's own date as `YYYY-MM-DD`.
 *
 * @param {Date} day The day.
 * @return {string}
 */
function localDate(day) {
	const pad = (value) => String(value).padStart(2, '0')
	return `${day.getFullYear()}-${pad(day.getMonth() + 1)}-${pad(day.getDate())}`
}

/**
 * The visitor's day when it is a valid date, else now.
 *
 * @param {Date} today The visitor's day.
 * @return {Date}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-task-may-hold-only-on-its-own-weekdays-until-it-is-done-for-the-day
 */
function validDay(today) {
	return today instanceof Date && !Number.isNaN(today.getTime())
		? today
		: new Date()
}

/**
 * A row's list field, or [] when it holds no list.
 *
 * @param {object} row The row.
 * @param {string} field The field name.
 * @return {Array}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-task-may-hold-only-on-its-own-weekdays-until-it-is-done-for-the-day
 */
function listOf(row, field) {
	return Array.isArray(row?.[field]) ? row[field] : []
}

/**
 * Whether a day lies inside the row's own period, when the rule names it
 * (`from`/`until`): a missing bound is open.
 *
 * @param {object} row The row.
 * @param {{rule: object, date: string}} when The block's `today` rule and the day (YYYY-MM-DD).
 * @return {boolean}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-task-may-hold-only-on-its-own-weekdays-until-it-is-done-for-the-day
 */
function isInPeriod(row, when) {
	const { rule, date } = when
	const from = dayOfField(row, rule.from)
	const until = dayOfField(row, rule.until)
	return !((from && date < from) || (until && date > until))
}

/**
 * The day (YYYY-MM-DD) a row's date field holds, or '' when the field is not
 * named or holds no text.
 *
 * @param {object} row The row.
 * @param {string} field The field name, or ''.
 * @return {string}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-task-may-hold-only-on-its-own-weekdays-until-it-is-done-for-the-day
 */
function dayOfField(row, field) {
	return field && typeof row?.[field] === 'string' ? row[field].slice(0, 10) : ''
}

/**
 * Whether a listed date or date-time falls on a day (YYYY-MM-DD).
 *
 * @param {string|null} value The listed value.
 * @param {string} date The day.
 * @return {boolean}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-task-may-hold-only-on-its-own-weekdays-until-it-is-done-for-the-day
 */
function isOnDay(value, date) {
	return typeof value === 'string' && value.slice(0, 10) === date
}

/**
 * Whether a row is a task today under a block's `today: {weekdays,
 * doneDates, from?, until?}`: today's ISO weekday (1 Monday to 7 Sunday) is
 * listed in its weekdays field, today's date is not among its done dates (a
 * listed date-time counting by its date) and, with `from`/`until`, today
 * lies inside the row's own period. Without the key every row is a task.
 *
 * @param {object} row The row.
 * @param {object} block The block.
 * @param {Date} today The visitor's day.
 * @return {boolean}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-task-may-hold-only-on-its-own-weekdays-until-it-is-done-for-the-day
 */
export function isTaskToday(row, block, today) {
	const rule = block?.today
	if (!isTodayRule(rule)) {
		return true
	}
	const day = validDay(today)
	const weekday = day.getDay() === 0 ? 7 : day.getDay()
	if (!listOf(row, rule.weekdays).some((value) => Number(value) === weekday)) {
		return false
	}
	const date = localDate(day)
	if (!isInPeriod(row, { rule, date })) {
		return false
	}
	return !listOf(row, rule.doneDates).some((value) => isOnDay(value, date))
}

/**
 * @param {object|undefined} rule The block's `today` rule.
 * @return {boolean} Whether it names weekdays and done dates.
 */
function isTodayRule(rule) {
	return Boolean(rule) && Boolean(rule.weekdays) && Boolean(rule.doneDates)
}

/**
 * The rows of a `tasks` block: titled by its title fields, soonest deadline
 * first, rows without a deadline after them, at most its limit. With
 * `today` only the rows that are a task today (a-task-on-its-own-weekdays).
 *
 * @param {Array<object>} rows The collection's rows, already scoped to the resident.
 * @param {object} block The block (`dueField`, `titleFields`, `limit`, `today`, `undatedWhen`).
 * @param {object} collection The collection (`titleFields`, `label`).
 * @param {Date} [today] The visitor's day; now when absent.
 * @return {Array<{id: string, title: string, due: string, row: object}>}
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-task-may-hold-only-on-its-own-weekdays-until-it-is-done-for-the-day
 */
export function taskRows(rows, block, collection, today) {
	const titleFields = (Array.isArray(block?.titleFields)
	&& block.titleFields.length > 0
		? block.titleFields
		: collection?.titleFields) || ['title', 'name', 'subject', 'onderwerp']
	const dueField = block?.dueField || ''
	// A row whose `undatedWhen.field` value is listed in `undatedWhen.in`
	// shows no date (tasks-undated-when): its term is only administrative.
	const undatedField = block?.undatedWhen?.field
	const undatedIn = (block?.undatedWhen?.in || []).map(String)
	const undated = (row) =>
		typeof undatedField === 'string'
		&& undatedField !== ''
		&& undatedIn.includes(String(row?.[undatedField] ?? ''))
	// A row whose lookup value is listed in excludeWhen is not a task: work
	// already handed in (REQ-SMO-025).
	const exclude = block?.excludeWhen
	const lookup = (block?.lookups || []).find(
		(candidate) => candidate?.as === exclude?.lookup,
	)
	const left = (row) =>
		!exclude
		|| !lookup
		|| !(exclude.in || []).map(String).includes(String(row?.[lookup.as] ?? ''))
	const list = (Array.isArray(rows) ? rows : [])
		.filter(Boolean)
		.filter(left)
		.filter((row) => isTaskToday(row, block, today))
		.map((row) => ({
			id: idOf(row),
			title:
				filledTemplate(block?.titleTemplate, row)
				|| titleFields
					.map((field) => row[field])
					.filter(
						(value) => typeof value === 'string' && value.trim() !== '',
					)
					.join(' ')
				|| collection?.label
				|| '',
			due:
				dueField && row[dueField] && !undated(row)
					? String(row[dueField])
					: '',
			row,
		}))
	const time = (entry) => {
		const ms = entry.due ? new Date(entry.due).getTime() : Number.NaN
		return Number.isNaN(ms) ? Number.POSITIVE_INFINITY : ms
	}
	return list
		.map((entry, index) => ({ entry, index }))
		.sort((a, b) => time(a.entry) - time(b.entry) || a.index - b.index)
		.map(({ entry }) => entry)
		.slice(0, limitOf(block))
}

/**
 * The rows of an `inbox` block: the messages of its collection, or of every
 * inbox; unread first, then newest first; at most its limit.
 *
 * @param {Array<object>} messages The unified inbox, each with its `_source`.
 * @param {object} block The block (`collection`, `limit`).
 * @param {string} app The app of the contribution the block belongs to.
 * @return {Array<object>}
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
 */
export function inboxRows(messages, block, app) {
	const wanted = block?.collection || ''
	return (Array.isArray(messages) ? messages : [])
		.filter(Boolean)
		.filter(
			(message) =>
				!wanted || isFromInbox(message, { collection: wanted, app }),
		)
		.map((message, index) => ({ message, index }))
		.sort(unreadThenNewest)
		.map(({ message }) => message)
		.slice(0, limitOf(block))
}

/**
 * @param {{message: object, index: number}} a One message and its place.
 * @param {{message: object, index: number}} b Another.
 * @return {number} Unread first, then newest first, then the original order.
 */
function unreadThenNewest(a, b) {
	return (
		Number(a.message.read === true) - Number(b.message.read === true)
		|| receivedMs(b.message) - receivedMs(a.message)
		|| a.index - b.index
	)
}

/**
 * How many messages a block's inbox holds: every message of its collection
 * (all of them for a block without one), not only the rows on screen.
 *
 * @param {Array<object>} messages The unified inbox.
 * @param {object} block The block: `collection?`.
 * @param {string} app The app of the block.
 * @return {number} The count.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-count-the-link-to-all-messages-or-all-cases
 */
export function inboxCount(messages, block, app) {
	const wanted = block?.collection || ''
	return (Array.isArray(messages) ? messages : [])
		.filter(Boolean)
		.filter(
			(message) =>
				!wanted || isFromInbox(message, { collection: wanted, app }),
		).length
}

/**
 * Whether a message came from one app's inbox collection.
 *
 * @param {object} message The message, with its `_source`.
 * @param {{collection: string, app: string}} inbox The collection and its app.
 * @return {boolean} True when it came from there.
 */
function isFromInbox(message, inbox) {
	return (
		message._source?.collection === inbox.collection
		&& message._source?.appId === inbox.app
	)
}

/**
 * When a message came in, in milliseconds; 0 when it does not say.
 *
 * @param {object} message The message.
 * @return {number} The moment.
 */
function receivedMs(message) {
	const ms = new Date(message?.receivedAt || 0).getTime()
	return Number.isNaN(ms) ? 0 : ms
}

/**
 * When a message came in, in words: "Vandaag om 14.20 uur", else the date
 * and time.
 *
 * @param {string} value An ISO date-time.
 * @param {Date} today Today.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} [locale] The page language.
 * @return {string}
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
 */
export function receivedInWords(value, today, tr, locale = 'nl') {
	const moments = momentsOf(value, today)
	return moments ? receivedWords(moments, { tr, locale }) : ''
}

/**
 * @param {Date|undefined} today Today, when given.
 * @return {Date} Today, the current moment when absent.
 */
function todayOr(today) {
	return today || new Date()
}

/**
 * @param {string} value An ISO date-time.
 * @param {Date} today Today.
 * @return {{at: Date, day: Date, now: Date}|null} The moment, its day and today's, null when the value is no date.
 */
function momentsOf(value, today) {
	const at = value ? new Date(value) : null
	const day = localDay(value)
	const now = localDay(todayOr(today))
	return at && day && now ? { at, day, now } : null
}

/**
 * @param {{at: Date, day: Date, now: Date}} moments The moment, its day and today.
 * @param {{tr: (key: string, vars?: object) => string, locale: string}} words The translator and the page language.
 * @return {string} "Today at <time>", else the date and time.
 */
function receivedWords({ at, day, now }, words) {
	const { tr, locale } = words
	const time = clockTime(at, locale)
	if (day.getTime() === now.getTime()) {
		return tr('Today at {time}', { time })
	}
	return tr('{date} at {time}', {
		date: dayInWords(day, { today: now, locale }),
		time,
	})
}

/**
 * A time of day as the page language writes it: "14.20" in Dutch, "14:20"
 * in English, French and German.
 *
 * @param {Date} at The moment.
 * @param {string} locale The page language.
 * @return {string} The time.
 */
function clockTime(at, locale) {
	const language = pageLanguage(locale)
	return at
		.toLocaleTimeString(formatTag(language, CARRIED), {
			hour: '2-digit',
			minute: '2-digit',
		})
		.replace(':', language === 'nl' ? '.' : ':')
}

/**
 * Who settled a row and when, as wilgenboom/MijnLijst reads it under a
 * status: "Meester Daan, 1 oktober 8:20 uur", "Juf Esra, vandaag 8:12 uur".
 * Without a moment it is the name alone; without a name the moment alone.
 *
 * @param {{who: string, at: string}} note The name and the ISO moment.
 * @param {{today: Date, tr: (key: string, vars?: object) => string, locale?: string}} context Today, the translator and the page language.
 * @return {string}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-say-when-its-status-was-set
 */
export function decidedInWords(note, context) {
	const moment = momentInWords(note.at, context)
	if (!moment) {
		return note.who
	}
	return note.who
		? `${note.who}, ${moment}`
		: moment.charAt(0).toUpperCase() + moment.slice(1)
}

/**
 * The note under a status in the contributing app's own words, already
 * translated by that app: "Gezien door {name} om {time} uur" becomes
 * "Gezien door juf Esra om 8.12 uur". `{date}` is the day in words. Without
 * a name the note says nothing (nobody has seen it yet); without a template
 * it is decidedInWords().
 *
 * @param {{who: string, at: string, template?: string}} note The name, the ISO moment and the template.
 * @param {{today: Date, tr: (key: string, vars?: object) => string, locale?: string}} context Today, the translator and the page language.
 * @return {string}
 * @spec openspec/changes/rows-status-note-per-state/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-say-a-different-note-per-status
 */
export function statusNoteInWords(note, context) {
	if (!note.template) {
		return decidedInWords(note, context)
	}
	if (!note.who) {
		return ''
	}
	const vars = noteVars(note, context)
	let text = note.template
	for (const [name, value] of Object.entries(vars)) {
		text = text.split(`{${name}}`).join(value)
	}
	return text.replace(/\s+/g, ' ').trim()
}

/**
 * @param {{who: string, at: string}} note The name and the ISO moment.
 * @param {{today: Date, locale?: string}} context Today and the page language.
 * @return {{name: string, date: string, time: string}} The values of the template's places.
 */
function noteVars(note, context) {
	const day = localDay(note.at)
	const at = day ? new Date(note.at) : null
	return {
		name: note.who,
		date: day
			? dayInWords(day, {
					today: localDay(context.today || new Date()),
					locale: context.locale,
				})
			: '',
		time: at ? shortClockTime(at, context.locale) : '',
	}
}

/**
 * A time of day without a leading zero: "8.12" in Dutch, "8:12" in the others.
 *
 * @param {Date} at The moment.
 * @param {string} locale The page language.
 * @return {string}
 */
function shortClockTime(at, locale) {
	const language = pageLanguage(locale)
	return at
		.toLocaleTimeString(formatTag(language, CARRIED), {
			hour: 'numeric',
			minute: '2-digit',
		})
		.replace(':', language === 'nl' ? '.' : ':')
}

/**
 * A moment in words, lower case: "vandaag 8:12 uur", "1 oktober 8:20 uur".
 *
 * @param {string} value An ISO date-time.
 * @param {{today: Date, tr: (key: string, vars?: object) => string, locale?: string}} context Today, the translator and the page language.
 * @return {string} The words, or '' for no moment.
 */
function momentInWords(value, { today, tr, locale }) {
	const day = localDay(value)
	if (!day) {
		return ''
	}
	const time = new Date(value).toLocaleTimeString(
		formatTag(pageLanguage(locale), CARRIED),
		{ hour: 'numeric', minute: '2-digit' },
	)
	const now = localDay(today || new Date())
	return day.getTime() === now.getTime()
		? tr('today {time}', { time })
		: tr('{date} {time}', {
				date: dayInWords(day, { today: now, locale }),
				time,
			})
}

/**
 * A real address for an in-site route, so a link opens in a new tab and works
 * without the bundle; the route itself outside a browser.
 *
 * @param {string} route The in-site route.
 * @return {string}
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
 */
export function siteHref(route) {
	if (!route) {
		return ''
	}
	try {
		const url = new URL(window.location.href)
		// As App.vue's hrefForRoute: the portal the page is served as stays
		// on the address, or a new tab opens another portal.
		const portal = url.searchParams.get('portal')
		url.search = ''
		url.hash = ''
		if (portal) {
			url.searchParams.set('portal', portal)
		}
		url.searchParams.set('route', route)
		return url.toString()
	} catch {
		return route
	}
}
