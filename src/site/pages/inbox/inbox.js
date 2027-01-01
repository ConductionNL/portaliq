/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The plain logic of the site's inbox: row ids, dates, the read toggle and
 * the two ways out of a message (open the record it is about, view the task
 * it asks for). The same behaviour as the React portal's InboxPage.jsx and
 * App.jsx, without a framework, so node can test it. The unread count is the
 * page's own, from its rows (src/shared/inboxUnread.js).
 */

import {
	navKeyFor,
	OPEN_STORAGE_KEY,
	parseOpenFragment,
} from '../../../shared/openRecord.js'
import { inboxMessagePath } from '../../../shared/portalApi.js'
import { routeForNav } from '../../../shared/portalNav.js'
import { formatTag } from '../../../shared/readingLanguage.js'
import { DAY_AND_MINUTE } from '../../lib/dayAndMinute.js'
import { TASK_STORAGE_KEY } from './taskStorage.js'

/** The site route of "My tasks" in the signed-in area, as the shell builds it. */
export const TASKS_ROUTE = routeForNav({ special: 'tasks' })

export { TASK_STORAGE_KEY }

/**
 * A row's id: its own, else its `@self` id, else the fallback.
 *
 * @param {object} row The row.
 * @param {string|number|null} [fallback] Used when the row has no id.
 * @return {string|number|null} The id.
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
 */
export function rowId(row, fallback = null) {
	return row?.id || row?.['@self']?.id || fallback
}

/**
 * A date and time in the page language, '' when absent.
 *
 * @param {string} value An ISO date-time.
 * @param {string} locale `nl` or `en`.
 * @return {string} The formatted value.
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
 */
export function formatDateTime(value, locale) {
	if (!value) {
		return ''
	}
	const date = new Date(value)
	if (Number.isNaN(date.getTime())) {
		return String(value)
	}
	return date.toLocaleString(formatTag(locale), DAY_AND_MINUTE)
}

/**
 * A message's moment as a resident reads it in a list of messages: the day
 * with the month in words and the time to the minute ("4 oktober 2026,
 * 13:59"), '' when absent.
 *
 * @param {string} value An ISO date-time.
 * @param {string} locale `nl` or `en`.
 * @return {string} The formatted value.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
 */
export function formatMessageMoment(value, locale) {
	if (!value) {
		return ''
	}
	const date = new Date(value)
	if (Number.isNaN(date.getTime())) {
		return String(value)
	}
	const tag = formatTag(locale)
	const day = date.toLocaleDateString(tag, {
		day: 'numeric',
		month: 'long',
		year: 'numeric',
	})
	const time = date.toLocaleTimeString(tag, {
		hour: '2-digit',
		minute: '2-digit',
	})
	return `${day}, ${time}`
}

/**
 * The time of day of a moment: 14.05 in Dutch, 14:05 elsewhere.
 *
 * @param {Date} date The moment.
 * @param {string} tag The language tag.
 * @return {string} The time.
 */
function clockTime(date, tag) {
	const hours = String(date.getHours()).padStart(2, '0')
	const minutes = String(date.getMinutes()).padStart(2, '0')
	return tag.startsWith('nl') ? `${hours}.${minutes}` : `${hours}:${minutes}`
}

/**
 * A message's moment as a short list of messages writes it (board
 * kvk/PtMessages): the time for today and yesterday ("vandaag 09.40 uur"),
 * the day and month for earlier this year ("26 november"), with the year
 * before that; '' when absent.
 *
 * @param {string} value An ISO date-time.
 * @param {string} locale `nl` or `en`.
 * @param {{today: string, yesterday: string}} words Texts with `{time}`.
 * @param {Date} [now] The present, for tests.
 * @return {string} The formatted value.
 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t5
 */
export function formatListMoment(value, locale, words, now = new Date()) {
	if (!value) {
		return ''
	}
	const date = new Date(value)
	if (Number.isNaN(date.getTime())) {
		return String(value)
	}
	const tag = formatTag(locale)
	const days = Math.round((dayStart(now) - dayStart(date)) / 86400000)
	const recent = recentWords(days, words)
	if (recent) {
		return recent.replace('{time}', clockTime(date, tag))
	}
	return date.toLocaleDateString(tag, {
		day: 'numeric',
		month: 'long',
		...yearOption(date, now),
	})
}

/**
 * The words for today or yesterday, null for any other day.
 *
 * @param {number} days How many days ago.
 * @param {{today: string, yesterday: string}} words The portal's words.
 * @return {string|null} The words, with their `{time}` slot.
 */
function recentWords(days, words) {
	if (days === 0) {
		return words.today
	}
	return days === 1 ? words.yesterday : null
}

/**
 * The year option of a date: only for a date outside this year.
 *
 * @param {Date} date The date.
 * @param {Date} now Now.
 * @return {{year?: string}} The option.
 */
function yearOption(date, now) {
	return date.getFullYear() === now.getFullYear() ? {} : { year: 'numeric' }
}

/**
 * The start of a date's day.
 *
 * @param {Date} date The date.
 * @return {number} Milliseconds since the epoch.
 */
function dayStart(date) {
	return new Date(date.getFullYear(), date.getMonth(), date.getDate()).getTime()
}

/**
 * A date in the page language, '' when absent.
 *
 * @param {string} value An ISO date-time.
 * @param {string} locale `nl` or `en`.
 * @return {string} The formatted date.
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-resident-must-be-able-to-complete-their-tasks-req-srp-035
 */
export function formatDate(value, locale) {
	if (!value) {
		return ''
	}
	const date = new Date(value)
	if (Number.isNaN(date.getTime())) {
		return String(value)
	}
	return date.toLocaleDateString(formatTag(locale))
}

/**
 * Whether a message carries any of the optional readiness fields.
 *
 * @param {object} message The message.
 * @return {boolean}
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
 */
export function hasReadiness(message) {
	return Boolean(message?.nature || message?.rechtsgevolg || message?.term)
}

/**
 * The messages with one marked read, the rest untouched.
 *
 * @param {Array<object>} messages The messages.
 * @param {string|number} id The id of the message the server marked read.
 * @return {Array<object>} The new list.
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
 */
export function markedRead(messages, id) {
	return (messages || []).map((m) => (rowId(m) === id ? { ...m, read: true } : m))
}

/**
 * The messages with one marked unread again.
 *
 * @param {Array<object>} messages The messages.
 * @param {string} id The message's id.
 * @return {Array<object>} The messages, that one with `read: false`.
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-may-mark-a-message-unread-again
 */
export function markedUnread(messages, id) {
	return (messages || []).map((m) => (rowId(m) === id ? { ...m, read: false } : m))
}

/**
 * The messages with one of them archived, or taken out of the archive.
 *
 * @param {Array<object>} messages The loaded messages.
 * @param {{id: string, archived: boolean}} change The message and its new archive state.
 * @return {Array<object>} The messages.
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-may-archive-a-message
 */
export function withArchived(messages, { id, archived }) {
	return (messages || []).map((m) => (rowId(m) === id ? { ...m, archived } : m))
}

/**
 * The call that archives a message, or takes it out of the archive again,
 * through the portal api's own `request`; null when the row cannot be
 * addressed.
 *
 * @param {object} message The message row.
 * @param {boolean} archived True to archive, false to take it back.
 * @return {{method: string, path: string}|null} The verb and the path.
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-may-archive-a-message
 */
export function archiveCall(message, archived) {
	const path = inboxMessagePath(message, '/archive')
	return path === null ? null : { method: archived ? 'PUT' : 'DELETE', path }
}

/**
 * Whether the resident may delete a message: the server marks it
 * `_source.deletable` (portaliq's own notices, or an app's inbox that allows
 * it), and it has an id to address it by.
 *
 * @param {object} message The message.
 * @return {boolean}
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
 */
export function canDelete(message) {
	return Boolean(rowId(message)) && message?._source?.deletable === true
}

/**
 * The messages without the given ids, as a new list.
 *
 * @param {Array<object>} messages The messages.
 * @param {Array<string>} ids The ids to leave out.
 * @return {Array<object>}
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-can-delete-their-own-inbox-messages
 */
export function withoutMessages(messages, ids) {
	const gone = new Set(ids || [])
	return (messages || []).filter((m) => !gone.has(rowId(m)))
}

/**
 * The site route of the page that shows a message's record, or null when
 * none of the resident's pages shows that collection. The route is the
 * shell's own (src/shared/portalNav.js `routeForNav`).
 *
 * @param {Array<object>} nav The navigation entries.
 * @param {{app: string, collection: string, id: string}} link The record link.
 * @return {string|null} The route.
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-on-mijn-zaken-opens-on-its-own-address
 */
export function recordRoute(nav, link) {
	const entry = navEntryFor(nav, link)
	if (!entry) {
		return null
	}
	// The record opens on its own route, on its record page (REQ-SMO-010)
	// and on a page that lists it, so the address reopens it.
	if (link?.id) {
		return `${routeForNav(entry)}/${encodeURIComponent(link.id)}`
	}
	return routeForNav(entry)
}

/**
 * The navigation section a record's list sits under, `cases` by default.
 *
 * @param {object} record The record page's record.
 * @return {string} The section.
 */
function sectionOf(record) {
	return typeof record.under === 'string' && record.under !== ''
		? record.under
		: 'cases'
}

/**
 * The site route of the page that lists a collection's records, or null.
 * When the collection's page is its record page with no list block on it,
 * that page needs a record and opens empty without one, so the list is the section the record
 * page sits under (`record.under`, else Mijn zaken for a page that holds
 * cases), when the resident's menu carries it.
 *
 * @param {Array<object>} nav The navigation entries.
 * @param {{app: string, collection: string}} link The app and collection.
 * @return {string|null} The route.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-card-must-show-what-a-resident-needs-to-decide-whether-to-open-it-req-smo-002
 */
export function listRoute(nav, link) {
	const entry = navEntryFor(nav, link)
	if (!entry) {
		return null
	}
	const record = entry.page?.record
	if (listsCollection(entry.page, link) || !isRecordOf(record, link)) {
		return routeForNav(entry)
	}
	const listed = (nav || []).find(
		(candidate) => candidate.special === sectionOf(record),
	)
	return listed ? routeForNav(listed) : null
}

/**
 * Whether a page has a block listing the link's collection.
 *
 * @param {object|undefined} page The page.
 * @param {object} link The record link.
 * @return {boolean} True when it lists it.
 */
function listsCollection(page, link) {
	return (page?.blocks || []).some(
		(block) =>
			block?.type === 'collection' && block.collection === link?.collection,
	)
}

/**
 * Whether a page's record is one of the link's collection.
 *
 * @param {object|undefined} record The page's record.
 * @param {object} link The record link.
 * @return {boolean} True when it is.
 */
function isRecordOf(record, link) {
	return Boolean(record) && record.collection === link?.collection
}

/**
 * The navigation entry of the page that shows a record link, or null.
 *
 * @param {Array<object>} nav The navigation entries.
 * @param {{app: string, collection: string, id: string}} link The record link.
 * @return {object|null} The entry.
 */
function navEntryFor(nav, link) {
	const key = navKeyFor(nav, link)
	return key ? (nav || []).find((n) => n.key === key) : null
}

/**
 * Keep the record to open, as a link from an e-mail does, so the page that
 * shows it preselects the row.
 *
 * @param {object|null} storage sessionStorage.
 * @param {{app: string, collection: string, id: string}} link The record link.
 * @return {void}
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
 */
export function keepRecordToOpen(storage, link) {
	try {
		storage?.setItem(
			OPEN_STORAGE_KEY,
			JSON.stringify({
				app: link.app,
				collection: link.collection,
				id: link.id,
			}),
		)
	} catch {
		// Without storage the page opens without a preselected row.
	}
}

/**
 * Keep the task "My tasks" opens on arrival.
 *
 * @param {object|null} storage sessionStorage.
 * @param {string} uuid The task uuid.
 * @return {void}
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-resident-must-be-able-to-complete-their-tasks-req-srp-035
 */
export function keepTaskToOpen(storage, uuid) {
	try {
		storage?.setItem(TASK_STORAGE_KEY, String(uuid))
	} catch {
		// Without storage "My tasks" opens on its list.
	}
}

/**
 * Take the task to open, once: it is forgotten as it is read.
 *
 * @param {object|null} storage sessionStorage.
 * @return {string|null} The task uuid.
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-resident-must-be-able-to-complete-their-tasks-req-srp-035
 */
export function takeTaskToOpen(storage) {
	try {
		const uuid = storage?.getItem(TASK_STORAGE_KEY) || null
		storage?.removeItem(TASK_STORAGE_KEY)
		return uuid
	} catch {
		return null
	}
}

/**
 * The browser's sessionStorage, or null where it is blocked.
 *
 * @return {object|null} The storage.
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-resident-must-be-able-to-complete-their-tasks-req-srp-035
 */
export function sessionStore() {
	try {
		return typeof window !== 'undefined' ? window.sessionStorage : null
	} catch {
		return null
	}
}

/**
 * The files that came with a message: the `_files` the server listed for an
 * inbox collection that declares `filesDownload`, each with an id to fetch.
 *
 * @param {object} message The message.
 * @return {Array<{id: (string|number), name: string, size?: number}>} The files, or `[]`.
 * @spec openspec/specs/portal-inbox-reply/spec.md#requirement-files-that-came-with-a-message-open-req-ira-004
 */
export function attachmentsOf(message) {
	const files = Array.isArray(message?._files) ? message._files : []
	return files.filter(
		(file) =>
			file
			&& (typeof file.id === 'string' || typeof file.id === 'number')
			&& String(file.id) !== '',
	)
}

/**
 * The files a post in the open thread carries inside its bubble: an earlier
 * post's attachments, none for the opened message, whose files stand in the
 * block under the thread. Posts are told apart by id, so a re-fetched copy of
 * the opened message is still recognised.
 *
 * @param {object} message A post.
 * @param {object|null} chosen The opened message.
 * @return {Array<object>} The post's files.
 * @spec openspec/changes/inbox-post-files/tasks.md#t1
 */
export function postFilesOf(message, chosen) {
	const id = rowId(message)
	if (chosen && (message === chosen || (id !== null && id === rowId(chosen)))) {
		return []
	}
	return attachmentsOf(message)
}

/**
 * Whether a post in the open thread is the client's own: its app says the
 * message came in from the client (`direction` is exactly `inbound`).
 *
 * @param {object} message A post.
 * @return {boolean} True for the client's own post.
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-open-thread-draws-the-clients-own-posts-apart
 */
export function isOwnPostOf(message) {
	return message?.direction === 'inbound'
}

/**
 * The PDF a submission receipt offers: portaliq's own receipt message, the
 * one carrying a reference, downloads its reference, moment and answers. Any
 * other message offers none.
 *
 * @param {object} message The message.
 * @return {{id: string, name: string}|null} The receipt's id and file name, or null.
 * @spec openspec/specs/supplier-portal/spec.md#requirement-a-submission-receipt-offers-the-answers-as-a-pdf-req-crg-005
 */
export function receiptPdfOf(message) {
	const source = message?._source || {}
	const reference = message?.referenceId
	const id = rowId(message)
	if (!isPortalMessage(source) || !isFilledText(reference) || !id) {
		return null
	}
	return {
		id: String(id),
		name: `${reference.replace(/[^A-Za-z0-9-]+/g, '-')}.pdf`,
	}
}

/**
 * Whether a message source is a portal message.
 *
 * @param {object} source The message's `_source`.
 * @return {boolean} True for a `portaliq` `portalMessage`.
 */
function isPortalMessage(source) {
	return source.register === 'portaliq' && source.schema === 'portalMessage'
}

/**
 * Whether a value is a string with something in it.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for a non-empty string.
 */
function isFilledText(value) {
	return typeof value === 'string' && value !== ''
}

/**
 * The collection a message's download goes through: its own source, so the
 * server proves the message is the resident's before it serves a byte.
 *
 * @param {object} message The message.
 * @return {{id: string, register: string, schema: string}|null} The collection, or null without a source.
 * @spec openspec/specs/portal-inbox-reply/spec.md#requirement-files-that-came-with-a-message-open-req-ira-004
 */
export function downloadCollection(message) {
	const source = message?._source || {}
	if (!source.register || !source.schema) {
		return null
	}
	return {
		id: source.collection || '',
		register: source.register,
		schema: source.schema,
	}
}

/** A web address in a message body, up to the first white space. */
const URL_PATTERN = /https?:\/\/\S+/g

/** The site's own address, the part every link into it shares. */
const SITE_PATH = /\/apps\/portaliq\/site\/?$/

/** Punctuation that closes a sentence after an address, not part of it. */
const TRAILING_PUNCTUATION = /[.,;:!?)\]]+$/

/**
 * A route as one comparable string: decoded, without a trailing slash.
 *
 * @param {string} route A site route.
 * @return {string} The route to compare.
 */
function comparableRoute(route) {
	let value = String(route || '')
	try {
		value = decodeURIComponent(value)
	} catch {
		// A route that does not decode compares as written.
	}
	return value.replace(/\/+$/, '')
}

/**
 * Whether a web address leads where the row's "Open" button leads: a link
 * into this site naming the same record (`#open=<app>/<collection>/<id>`) or
 * the same route (`?route=<route>`). Anything else is a different place.
 *
 * @param {string} url The address in the text.
 * @param {{link: {app: string, collection: string, id: string}, openRoute: string}} open The row's record link and the route "Open" navigates to.
 * @return {boolean}
 */
function leadsWhereOpenLeads(url, { link, openRoute }) {
	const parsed = parsedUrl(url)
	if (!parsed || !SITE_PATH.test(parsed.pathname)) {
		return false
	}
	const record = parseOpenFragment(parsed.hash)
	if (record) {
		return isLinkRecord(record, link)
	}
	const route = parsed.searchParams.get('route')
	return Boolean(route) && comparableRoute(route) === comparableRoute(openRoute)
}

/**
 * Whether a parsed open fragment names the link's record.
 *
 * @param {{app: string, collection: string, id: string}} record The fragment's record.
 * @param {{app: string, collection: string, id: string|number}} link The record link.
 * @return {boolean} True when they match.
 */
function isLinkRecord(record, link) {
	return (
		record.app === link.app
		&& record.collection === link.collection
		&& record.id === String(link.id)
	)
}

/**
 * The text before a lead-in, without the lead-in: what ends a sentence
 * before it stays, the rest of the sentence ("Lees het antwoord hier") goes.
 *
 * @param {string} before The text before the colon that ends the lead-in.
 * @return {string} The text that stays.
 */
function withoutLeadIn(before) {
	const ends = [...before.matchAll(/[.!?]["'\u201d)]?\s+/g)]
	const last = ends[ends.length - 1]
	return last ? before.slice(0, last.index + last[0].length) : ''
}

/**
 * One line of a body without the addresses that lead where "Open" leads.
 *
 * The words that only introduce such an address go with it: "Lees het
 * antwoord hier: <url>" goes as a whole, from the start of its sentence. In a
 * list line ("- Titel: <url>") only ": <url>" goes, so the title stays.
 *
 * @param {string} line One line of the body.
 * @param {(url: string) => boolean} isOpenTarget Whether an address leads where "Open" leads.
 * @return {{line: string, changed: boolean}} The line, and whether anything went.
 */
function lineWithoutOpenLinks(line, isOpenTarget) {
	const cut = { line, listItem: /^\s*[-*\u2022]\s/.test(line), changed: false }
	const found = [...line.matchAll(URL_PATTERN)].reverse()
	for (const match of found) {
		if (isOpenTarget(addressOf(match))) {
			cutAddress(cut, match)
		}
	}
	return { line: cut.line, changed: cut.changed }
}

/**
 * The address an address match names, without the punctuation that ends
 * the sentence around it.
 *
 * @param {RegExpMatchArray} match The address found.
 * @return {string} The address.
 */
function addressOf(match) {
	return match[0].replace(TRAILING_PUNCTUATION, '')
}

/**
 * Cut one address out of the line being cut, with the words that only
 * introduce it; what follows goes too when it is only punctuation and
 * nothing stays before it.
 *
 * @param {{line: string, listItem: boolean, changed: boolean}} cut The line being cut, whether it is a list line, and whether anything went.
 * @param {RegExpMatchArray} match The address found.
 * @return {void}
 */
function cutAddress(cut, match) {
	const before = textBeforeAddress(cut, match.index)
	let after = cut.line.slice(match.index + addressOf(match).length)
	if (/^[.,;:!?]*\s*$/.test(after) && before.trim() === '') {
		after = ''
	}
	cut.line = (before.trimEnd() + after).trimEnd()
	cut.changed = true
}

/**
 * The text that stays before an address: up to the address, without the
 * colon that ends a lead-in and, outside a list line, the lead-in itself.
 *
 * @param {{line: string, listItem: boolean}} cut The line being cut and whether it is a list line.
 * @param {number} index Where the address starts.
 * @return {string} The text.
 */
function textBeforeAddress(cut, index) {
	const before = cut.line.slice(0, index).trimEnd()
	if (!before.endsWith(':')) {
		return before
	}
	const leadIn = before.slice(0, -1)
	return cut.listItem ? leadIn : withoutLeadIn(leadIn)
}

/**
 * Whether a body has anything to strip: text, a record id and an open route.
 *
 * @param {unknown} body The message body.
 * @param {{link: object|null, openRoute: string|null}} open The record link and the route it opens.
 * @return {boolean} True when open links can be stripped.
 */
function canStripOpenLinks(body, open) {
	return (
		typeof body === 'string'
		&& body !== ''
		&& Boolean(open.link?.id && open.openRoute)
	)
}

/**
 * A message body without the web addresses that lead where the row's
 * "Open" button leads.
 *
 * The apps that write a notice keep the address in the text on purpose: the
 * same text is the e-mail. In the inbox the row already has "Open" to that
 * place, so the bare address, and the words that only introduce it, go. An
 * address that leads anywhere else stays, and so does every address of a row
 * without "Open".
 *
 * @param {string} body The message body.
 * @param {{app: string, collection: string, id: string}|null} link The row's record link.
 * @param {string|null} openRoute The route "Open" navigates to, or null without the button.
 * @return {string} The body to show.
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-inbox-does-not-repeat-the-open-link-in-the-text-req-nap-012
 */
export function bodyWithoutOpenLink(body, link, openRoute) {
	const open = { link, openRoute }
	if (!canStripOpenLinks(body, open)) {
		return typeof body === 'string' ? body : ''
	}
	const isOpenTarget = (url) => leadsWhereOpenLeads(url, open)
	return keptBodyLines(body, isOpenTarget)
		.join('\n')
		.replace(/\n{3,}/g, '\n\n')
		.trim()
}

/**
 * The lines of a body that stay once the open link is taken out.
 *
 * @param {string} body The body.
 * @param {(url: string) => boolean} isOpenTarget Whether an address is the open link's.
 * @return {string[]} The kept lines.
 */
function keptBodyLines(body, isOpenTarget) {
	const lines = []
	for (const line of body.split('\n')) {
		const shown = lineWithoutOpenLinks(line, isOpenTarget)
		// A line that held only the address and its lead-in goes as a whole.
		if (!isEmptiedLine(shown)) {
			lines.push(shown.line)
		}
	}
	return lines
}

/**
 * A string trimmed, '' when the value is none.
 *
 * @param {unknown} value The value.
 * @return {string} The trimmed text.
 */
function trimmedText(value) {
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * Whether stripping the open link left nothing of a line.
 *
 * @param {{changed: boolean, line: string}} shown The line after stripping.
 * @return {boolean} True when the line held only the address and its lead-in.
 */
function isEmptiedLine(shown) {
	return shown.changed && shown.line.trim() === ''
}

/**
 * A list item before an address: "- Titel:" at the start of a line, or after
 * the sentence before it on the same line ('… "Fietspad". - Titel:'). The
 * first group is what stays before the item, the second the title. The mark
 * itself ("- ", "* ", "\u2022 ") goes: the linked title reads on its own.
 */
const LIST_ITEM = /^(\s*|[\s\S]*?[.!?]["'\u201d)]?\s+)[-*\u2022]\s+(.*?):\s*$/

/**
 * The route a link into this site's own pages names, or null: an http(s)
 * address on the page's own origin, under `/apps/portaliq/site`. An address
 * anywhere else is not this site's, and is never made a link.
 *
 * @param {string} url The address in the text.
 * @param {string} origin The page's origin, e.g. `https://gemeente.nl`.
 * @return {{href: string, route: string|null}|null} The link, or null.
 */
function siteLink(url, origin) {
	if (!origin) {
		return null
	}
	const parsed = parsedUrl(url)
	if (!parsed || !isSitePageOn(parsed, origin)) {
		return null
	}
	return { href: parsed.href, route: navigableRoute(parsed) }
}

/**
 * An address parsed, or null when it is not one.
 *
 * @param {string} url The address.
 * @return {URL|null} The parsed address.
 */
function parsedUrl(url) {
	try {
		return new URL(url)
	} catch {
		return null
	}
}

/**
 * Whether a parsed address is an http(s) page of this site on an origin.
 *
 * @param {URL} parsed The parsed address.
 * @param {string} origin The page's origin.
 * @return {boolean}
 */
function isSitePageOn(parsed, origin) {
	return (
		(parsed.protocol === 'https:' || parsed.protocol === 'http:')
		&& parsed.origin === origin
		&& SITE_PATH.test(parsed.pathname)
	)
}

/**
 * The route a link into this site navigates to in place, or null. Only a
 * plain route goes through the site's own navigation; a `#open=` link loads
 * the site, which reads the fragment on arrival.
 *
 * @param {URL} parsed The parsed address.
 * @return {string|null} The route.
 */
function navigableRoute(parsed) {
	const route = parsed.searchParams.get('route')
	return route && route.startsWith('/') && !parsed.hash ? route : null
}

/**
 * Add a part, joining it to a text part before it.
 *
 * @param {Array<object>} parts The parts so far.
 * @param {object} part The part to add.
 * @return {void}
 */
function pushPart(parts, part) {
	if (!part.href) {
		if (part.text === '') {
			return
		}
		const last = parts[parts.length - 1]
		if (last && !last.href) {
			last.text += part.text
			return
		}
	}
	parts.push(part)
}

/**
 * A message body as text and named links, for the inbox row.
 *
 * Every address into this site's own pages becomes a link with a name: in a
 * list item ("- Titel: <url>", on its own line or after a sentence) the title
 * is the link, and the mark "- " and ": <url>" go;
 * after a lead-in ("Lees het besluit hier: <url>") the link's name takes the
 * lead-in's place; else the name takes the address's place. The name is
 * `labels.publication` for a `/publicatie/<id>` page, `labels.link` for any
 * other. Any other address stays as text: a message body never decides where
 * a link outside this site goes.
 *
 * @param {string} body The body, already without the "Open" address.
 * @param {string} origin The page's origin.
 * @param {{publication: string, link: string}} labels The names of a link.
 * @return {Array<{text: string, href?: string, route?: (string|null)}>} The parts, in order.
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-inbox-shows-other-site-addresses-as-named-links-req-nap-013
 */
export function bodyParts(body, origin, labels) {
	const parts = []
	const lines = typeof body === 'string' ? body.split('\n') : []
	lines.forEach((line, n) => {
		if (n > 0) {
			pushPart(parts, { text: '\n' })
		}
		pushLineParts(parts, { line, origin, labels })
	})
	return parts
}

/**
 * Add one line's parts: its text, with each address into this site named.
 *
 * @param {Array<object>} parts The parts so far.
 * @param {{line: string, origin: string, labels: object}} view The line, the page's origin and the names of a link.
 * @return {void}
 */
function pushLineParts(parts, view) {
	let cursor = 0
	for (const match of view.line.matchAll(URL_PATTERN)) {
		cursor = pushLinkParts(parts, { ...view, match, cursor })
	}
	pushPart(parts, { text: view.line.slice(cursor) })
}

/**
 * Add the text before one address and the address as a named link, when it
 * is one of this site's.
 *
 * @param {Array<object>} parts The parts so far.
 * @param {{line: string, origin: string, labels: object, match: RegExpMatchArray, cursor: number}} at The line, the origin, the names, the address found and where the line's text was taken up to.
 * @return {number} Where the line's text is now taken up to.
 */
function pushLinkParts(parts, at) {
	const url = addressOf(at.match)
	const link = siteLink(url, at.origin)
	if (!link) {
		return at.cursor
	}
	const before = at.line.slice(at.cursor, at.match.index)
	const listed = LIST_ITEM.exec(before)
	if (listed && listed[2].trim() !== '') {
		pushListedLink(parts, { listed, atLineStart: at.cursor === 0, link })
	} else {
		pushNamedLink(parts, { before, link, labels: at.labels })
	}
	return at.match.index + url.length
}

/**
 * A list item's link: the title is the link, and the mark goes; between two
 * items on one line a space stays.
 *
 * @param {Array<object>} parts The parts so far.
 * @param {{listed: RegExpExecArray, atLineStart: boolean, link: object}} item The list item, whether it opens the line and the link.
 * @return {void}
 */
function pushListedLink(parts, item) {
	const kept = item.listed[1]
	if (kept.trim() !== '') {
		pushPart(parts, { text: kept })
	} else if (!item.atLineStart) {
		pushPart(parts, { text: ' ' })
	}
	pushPart(parts, { text: item.listed[2].trim(), ...item.link })
}

/**
 * A link named after what it opens, in the place of its lead-in.
 *
 * @param {Array<object>} parts The parts so far.
 * @param {{before: string, link: object, labels: object}} item The text before the address, the link and the names of a link.
 * @return {void}
 */
function pushNamedLink(parts, item) {
	const label = /^\/publicatie\/[^/]+\/?$/.test(item.link.route || '')
		? item.labels.publication
		: item.labels.link
	pushPart(parts, { text: withoutLeadInColon(item.before) })
	pushPart(parts, { text: label, ...item.link })
}

/**
 * @param {string} before The text before an address.
 * @return {string} The text, without the lead-in a colon ends.
 */
function withoutLeadInColon(before) {
	if (!before.trimEnd().endsWith(':')) {
		return before
	}
	const kept = withoutLeadIn(before.trimEnd().slice(0, -1))
	return kept.trim() === '' ? kept.trim() : `${kept.trimEnd()} `
}

/**
 * A message's action as a button, or null: only a label with an address that
 * is a page of this portal (a path on this site, or an address on this
 * origin) is drawn. Any other address is dropped.
 *
 * @param {object} message The message.
 * @param {string} origin The page origin, '' where there is no window.
 * @return {{label: string, href: string}|null} The button.
 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-2
 */
export function actionOf(message, origin = '') {
	const action = message?.action
	if (!hasLabel(action) || !isPortalHref(action.href, origin)) {
		return null
	}
	return { label: action.label.trim(), href: action.href }
}

/**
 * @param {object|null} action A message's action.
 * @return {boolean} Whether it has a label with words.
 */
function hasLabel(action) {
	return (
		Boolean(action)
		&& typeof action.label === 'string'
		&& Boolean(action.label.trim())
	)
}

/**
 * @param {unknown} href An action's address.
 * @param {string} origin The page origin, or ''.
 * @return {boolean} Whether it is a page of this portal: a path on this site, an `#open=`-style fragment, or an address on this origin.
 */
function isPortalHref(href, origin) {
	if (typeof href !== 'string' || href === '') {
		return false
	}
	return isSitePath(href) || /^#[\w/=.-]+$/.test(href) || isOnOrigin(href, origin)
}

/**
 * @param {string} href An address.
 * @return {boolean} Whether it is a path on this site, not another host's.
 */
function isSitePath(href) {
	return /^\/(?!\/)/.test(href) && !href.includes('\\')
}

/**
 * @param {string} href An address.
 * @param {string} origin The page origin, or ''.
 * @return {boolean} Whether it is an address on the page's own origin.
 */
function isOnOrigin(href, origin) {
	return origin !== '' && href.startsWith(`${origin}/`)
}

/**
 * A message's sender and the record it is about as one line, cut around the
 * record so the page can link it: "Rob Maas, administratie · bij inschrijving
 * I-2026-0412" (board warmtepompacademie/Berichten). With only a sender the
 * line is the sender; with only a record it reads as the "About" line.
 *
 * @param {object} message A message with `senderRole` and `about`.
 * @param {(key: string, vars?: object) => string} tr The page's translator.
 * @return {{before: string, record: string, after: string}|null} The line, or null with neither.
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-portal-may-draw-a-messages-sender-and-record-on-one-line
 */
export function senderRecordLine(message, tr) {
	const sender = trimmedText(message?.senderRole)
	const record = trimmedText(message?.about)
	if (record === '') {
		return sender === '' ? null : { before: sender, record: '', after: '' }
	}
	const mark = '\u0000'
	const line =
		sender === ''
			? tr('About: {value}', { value: mark })
			: tr('{sender} · regarding {record}', { sender, record: mark })
	const at = line.indexOf(mark)
	if (at < 0) {
		return { before: line, record: '', after: '' }
	}
	return { before: line.slice(0, at), record, after: line.slice(at + mark.length) }
}

/**
 * The tabs of the inbox: all, unread with its count, and one per distinct
 * `tab` value the rows carry, in the order first seen.
 *
 * @param {Array<object>} messages The loaded messages.
 * @return {Array<{key: string, kind: string, value?: string}>} The tabs.
 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-2
 */
export function inboxTabs(messages) {
	const tabs = [
		{ key: 'all', kind: 'all' },
		{ key: 'unread', kind: 'unread' },
	]
	const seen = new Set()
	for (const message of messages || []) {
		const value = tabValueOf(message)
		if (value !== '' && !seen.has(value)) {
			seen.add(value)
			tabs.push({ key: `tab:${value}`, kind: 'value', value })
		}
	}
	return tabs
}

/**
 * @param {object|null} message A loaded message.
 * @return {string} The tab it names, trimmed, or ''.
 */
function tabValueOf(message) {
	return typeof message?.tab === 'string' ? message.tab.trim() : ''
}

/**
 * The messages one tab shows.
 *
 * @param {Array<object>} messages The loaded messages.
 * @param {string} key The tab key from `inboxTabs`.
 * @return {Array<object>} The messages on that tab.
 * @spec openspec/changes/archive/2026-12-02-a-message-names-its-record-and-links-its-action/tasks.md#task-2
 */
export function messagesOnTab(messages, key) {
	// An archived message shows on the archived tab only (board conduction/PtMessages).
	const list = (messages || []).filter(
		(m) => (m?.archived === true) === (key === 'archived'),
	)
	if (key === 'unread') {
		return list.filter((m) => m?.read !== true)
	}
	if (key === 'files') {
		return list.filter((m) => attachmentsOf(m).length > 0)
	}
	const keyed = keyedTab(key)
	return keyed ? list.filter((m) => keyed.keeps(m)) : list
}

/**
 * The filter a `about:` or `tab:` tab key stands for, or null.
 *
 * @param {unknown} key The tab key.
 * @return {{keeps: function(object): boolean}|null} The filter.
 */
function keyedTab(key) {
	if (typeof key !== 'string') {
		return null
	}
	if (key.startsWith('about:')) {
		return { keeps: (m) => aboutOf(m) === key.slice(6) }
	}
	return key.startsWith('tab:') ? { keeps: (m) => m?.tab === key.slice(4) } : null
}

/**
 * The app's form that answers a message in place: the create action its
 * collection names (`_source.formAction`), looked up in the app's own
 * contribution, or null.
 *
 * @param {object} message An inbox row with its `_source`.
 * @param {object|null} aggregate The contributions aggregate (`contributions[]`).
 * @return {{action: object, app: string}|null}
 * @spec openspec/changes/archive/2026-12-04-a-message-carries-its-answer-form/tasks.md#t4
 */
export function formActionOf(message, aggregate) {
	const id = message?._source?.formAction
	const app = message?._source?.appId
	if (!isFilledText(id) || !isFilledText(app)) {
		return null
	}
	const list = Array.isArray(aggregate?.contributions)
		? aggregate.contributions
		: []
	const contribution = list.find((c) => c && c.app === app)
	const action = (contribution?.actions || []).find(
		(a) => a && a.id === id && a.type === 'create',
	)
	return action
		? { action: withOnlyFields(action, message._source.formFields), app }
		: null
}

/**
 * Whether a field stays visible: asked for, required by the action or its config.
 *
 * @param {object} config The field's config.
 * @param {boolean} listed Whether the field is asked for or required by the action.
 * @return {boolean} True when the field stays.
 */
function staysVisible(config, listed) {
	return listed || config.required === true
}

/**
 * The action with every field outside `formFields` hidden, unless it is
 * required: the message asks only what it needs (board vaartveld/Berichten
 * draws the times and the button, not the optional note).
 *
 * @param {object} action The create action.
 * @param {string[]|undefined} only The fields the message draws.
 * @return {object} The action, unchanged without a list.
 * @spec openspec/changes/archive/2026-12-04-the-chosen-time-names-the-button/tasks.md#t2
 */
function withOnlyFields(action, only) {
	if (!hasItems(only)) {
		return action
	}
	const required = new Set(
		Array.isArray(action.requiredFields) ? action.requiredFields : [],
	)
	const configs = { ...(action.fieldConfigs || {}) }
	for (const field of action.fields || []) {
		const listed = isListed(field, { only, required })
		configs[field] = configWithVisibility(configs[field], listed)
	}
	return { ...action, fieldConfigs: configs }
}

/**
 * Whether a field is asked for or required by the action.
 *
 * @param {string} field The field.
 * @param {{only: Array<string>, required: Set<string>}} wanted The fields asked for and the required ones.
 * @return {boolean} True when the field is listed.
 */
function isListed(field, wanted) {
	return wanted.only.includes(field) || wanted.required.has(field)
}

/**
 * Whether a value is a list with something in it.
 *
 * @param {unknown} list The value.
 * @return {boolean} True for a non-empty array.
 */
function hasItems(list) {
	return Array.isArray(list) && list.length > 0
}

/**
 * A field's config, hidden when it does not stay visible.
 *
 * @param {object|undefined} given The field's config, if any.
 * @param {boolean} listed Whether the field is asked for or required by the action.
 * @return {object} The config.
 */
function configWithVisibility(given, listed) {
	const config = given || {}
	return staysVisible(config, listed) ? config : { ...config, visible: false }
}

/**
 * The conversation a message belongs to: its collection plus the id of the
 * message that opened it (`thread`), or its own id when it opened one or its
 * collection names no thread field.
 *
 * @param {object|null} message An inbox row with its `_source`.
 * @return {string} The conversation key, '' without an id.
 * @spec openspec/changes/archive/2026-12-05-an-inbox-shows-a-conversation-once/tasks.md#task-2
 */
export function conversationKeyOf(message) {
	const source = message?._source || {}
	const thread = trimmedText(message?.thread)
	const id = thread !== '' ? thread : String(rowId(message) || '')
	if (id === '') {
		return ''
	}
	return `${source.appId || ''}/${source.collection || ''}:${id}`
}

/**
 * The receive moment of a message as a number, 0 when it has none.
 *
 * @param {object|null} message An inbox row.
 * @return {number} Milliseconds since the epoch.
 */
function receivedMs(message) {
	const ms = Date.parse(message?.receivedAt || '')
	return Number.isNaN(ms) ? 0 : ms
}

/**
 * Whether a message becomes its conversation's newest one.
 *
 * @param {object} message The message.
 * @param {{key: string, held: object|undefined}} slot Its conversation key and the message held for the key so far.
 * @return {boolean} True when it stands for its conversation.
 */
function replacesHeld(message, slot) {
	const { key, held } = slot
	return key === '' || held === undefined || receivedMs(message) > receivedMs(held)
}

/**
 * The slot a conversation key takes: messages without a key stand alone.
 *
 * @param {string} key The conversation key.
 * @return {string|symbol} The slot.
 */
function slotFor(key) {
	return key === '' ? Symbol('alone') : key
}

/**
 * Each conversation once, by its newest message, in the order of the list.
 * A list in which no message names a thread comes back as it is.
 *
 * @param {Array<object>} messages The loaded messages.
 * @return {Array<object>} One message per conversation.
 * @spec openspec/changes/archive/2026-12-05-an-inbox-shows-a-conversation-once/tasks.md#task-2
 */
export function conversationsOf(messages) {
	const list = Array.isArray(messages) ? messages : []
	if (!list.some((m) => trimmedText(m?.thread) !== '')) {
		return list
	}
	const newest = new Map()
	for (const message of list) {
		const key = conversationKeyOf(message)
		if (replacesHeld(message, { key, held: newest.get(key) })) {
			newest.set(slotFor(key), message)
		}
	}
	const kept = new Set(newest.values())
	return list.filter((m) => kept.has(m))
}

/**
 * The message that opened a listed message's conversation, when the portal
 * names a conversation after it (inboxSplit.threadTitle, board
 * conduction/PtMessages: "Plan voor de upgrade naar Nextcloud 32" heads the
 * row while the newest post is a reply). That is the loaded message of the
 * same conversation that names no `thread`, else the earliest one. The
 * message itself when it opened the conversation or no other is loaded.
 *
 * @param {Array<object>} messages The loaded messages.
 * @param {object|null} message A listed message.
 * @return {object|null} The opening message, null without a message.
 * @spec openspec/changes/inbox-thread-title/tasks.md#t2
 */
export function openingOf(messages, message) {
	if (!openedByAnother(message) || !Array.isArray(messages)) {
		return message || null
	}
	const key = conversationKeyOf(message)
	const same = messages.filter((m) => conversationKeyOf(m) === key)
	return (
		same.find((m) => trimmedText(m.thread) === '')
		|| same.reduce(earlier, message)
	)
}

/**
 * Whether a message is a reply in a conversation another message opened.
 *
 * @param {object|null} message A listed message.
 * @return {boolean} True when it names a thread and has a conversation key.
 */
function openedByAnother(message) {
	return (
		message !== null
		&& typeof message === 'object'
		&& trimmedText(message.thread) !== ''
		&& conversationKeyOf(message) !== ''
	)
}

/**
 * The earlier of two messages by when they came in, the first on a tie.
 *
 * @param {object} first The earliest so far.
 * @param {object} m The next message.
 * @return {object} The earlier one.
 */
function earlier(first, m) {
	return receivedMs(m) < receivedMs(first) ? m : first
}

/**
 * The other messages of a message's conversation, newest first.
 *
 * @param {Array<object>} messages The loaded messages.
 * @param {object|null} message The opened message.
 * @return {Array<object>} The earlier (and any later) messages of its conversation.
 * @spec openspec/changes/archive/2026-12-05-an-inbox-shows-a-conversation-once/tasks.md#task-3
 */
export function earlierInConversation(messages, message) {
	const key = conversationKeyOf(message)
	const id = String(rowId(message) || '')
	if (key === '' || !Array.isArray(messages)) {
		return []
	}
	return messages
		.filter((m) => String(rowId(m) || '') !== id && conversationKeyOf(m) === key)
		.sort((a, b) => receivedMs(b) - receivedMs(a))
}

/**
 * Every loaded message of a message's conversation, oldest first, the message
 * itself included: the posts the open conversation shows when the portal asks
 * for the whole thread (inboxSplit.threadPosts, board conduction/PtMessages).
 * A message without a conversation is its own only post.
 *
 * @param {Array<object>} messages The loaded messages.
 * @param {object|null} message The opened message.
 * @return {Array<object>} The posts, oldest first.
 * @spec openspec/changes/inbox-thread-posts/tasks.md#t2
 */
export function threadPostsOf(messages, message) {
	if (message === null || typeof message !== 'object') {
		return []
	}
	return [...earlierInConversation(messages, message), message].sort(
		(a, b) => receivedMs(a) - receivedMs(b),
	)
}

/**
 * The head of one post in the open thread: the sender's name in bold and the
 * role after it (board conduction/PtMessages: "Noor de Vries" and
 * "Consultant, Conduction"). pipelinq writes the sender as "Name, role"; the
 * name is the text before the first comma, the role the rest. Without a
 * sender the source app's label is the name.
 *
 * @param {object|null} message A post.
 * @return {{name: string, role: string}} The name and the role, '' when absent.
 * @spec openspec/changes/inbox-thread-posts/tasks.md#t2
 */
export function postHeadOf(message) {
	const sender = trimmedText(message?.senderRole)
	if (sender === '') {
		return { name: trimmedText(message?._source?.label), role: '' }
	}
	const comma = sender.indexOf(',')
	return comma === -1
		? { name: sender, role: '' }
		: {
				name: sender.slice(0, comma).trim(),
				role: sender.slice(comma + 1).trim(),
			}
}

/**
 * The people taking part in the open thread, each once, in the order they
 * first wrote: the chips under the conversation's title (inboxSplit
 * .threadParticipants, board conduction/PtMessages: "Noor de Vries",
 * "Fatima el Idrissi", "Bram Kok"). A name is a post's head name; a post
 * without one adds nothing.
 *
 * @param {Array<object>} posts The thread's posts, oldest first.
 * @return {Array<string>} The names, first writer first.
 * @spec openspec/changes/inbox-thread-participants/tasks.md#t2
 */
export function threadParticipantsOf(posts) {
	if (!Array.isArray(posts)) {
		return []
	}
	const names = []
	for (const post of posts) {
		const name = postHeadOf(post).name
		if (name !== '' && !names.includes(name)) {
			names.push(name)
		}
	}
	return names
}

/**
 * The configured tab keys that exist, the defaults when none do.
 *
 * @param {object|null} config The portal's `inboxSplit`, or null.
 * @param {object} counts The count of each known tab.
 * @return {Array<string>} The tab keys.
 */
function wantedTabKeys(config, counts) {
	const tabs = Array.isArray(config?.tabs) ? config.tabs : []
	const wanted = tabs.filter((key) => Object.hasOwn(counts, key))
	return wanted.length > 0 ? wanted : ['all', 'unread', 'files']
}

/**
 * The fixed tabs a split inbox may show, each counted in `splitTabs`.
 */
const SPLIT_TAB_KEYS = ['all', 'unread', 'files', 'archived']

/**
 * The tabs of the inbox drawn as a list beside the open message (board
 * kvk/PtMessages): all, new and with an attachment, each with its count. A
 * portal may name which of those it shows (`tabs`) and add one per record
 * with an unread message (`recordTabs`, board frankendesk/PtMessages).
 *
 * @param {Array<object>} messages The loaded messages (each conversation once).
 * @param {object|null} config The portal's `inboxSplit`, or null.
 * @return {Array<{key: string, kind: string, count: number, value?: string}>} The tabs.
 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
 * @spec openspec/changes/archive/2026-12-10-inbox-split-record-filters/tasks.md#t2
 */
export function splitTabs(messages, config = null) {
	const list = messages || []
	const counts = Object.fromEntries(
		SPLIT_TAB_KEYS.map((key) => [key, messagesOnTab(list, key).length]),
	)
	const tabs = wantedTabKeys(config, counts).map((key) => ({
		key,
		kind: key,
		count: counts[key],
	}))
	if (config?.recordTabs === true) {
		for (const value of unreadRecords(list)) {
			const key = `about:${value}`
			tabs.push({
				key,
				kind: 'record',
				value,
				count: messagesOnTab(list, key).length,
			})
		}
	}
	return tabs
}

/**
 * The record a message is about (its `about`), trimmed, or ''.
 *
 * @param {object|null} message A loaded message.
 * @return {string} The record.
 * @spec openspec/changes/archive/2026-12-10-inbox-split-record-filters/tasks.md#t2
 */
export function aboutOf(message) {
	return typeof message?.about === 'string' ? message.about.trim() : ''
}

/**
 * The records with an unread message, each once, in the order of the list
 * (board frankendesk/PtMessages: a filter per case that still waits to be read).
 *
 * @param {Array<object>} messages The loaded messages, newest first.
 * @return {Array<string>} The records.
 * @spec openspec/changes/archive/2026-12-10-inbox-split-record-filters/tasks.md#t2
 */
export function unreadRecords(messages) {
	const seen = []
	for (const message of messages || []) {
		const about = aboutOf(message)
		if (isUnreadAbout(message, about) && !seen.includes(about)) {
			seen.push(about)
		}
	}
	return seen
}

/**
 * Whether a message is unread and names a record.
 *
 * @param {object|null} message The message.
 * @param {string} about The record it names.
 * @return {boolean} True when it is.
 */
function isUnreadAbout(message, about) {
	return message?.read !== true && about !== ''
}

/**
 * Whether a message is the one the resident chose.
 *
 * @param {object} message The message.
 * @param {string|number|null} chosenId The id the resident chose, or null.
 * @return {boolean} True when it is.
 */
function isChosen(message, chosenId) {
	return chosenId !== null && chosenId !== undefined && rowId(message) === chosenId
}

/**
 * The message open beside the list: the one the resident chose while it is
 * on the tab, else the newest unread one, else the newest.
 *
 * @param {Array<object>} shown The messages on the tab, newest first.
 * @param {string|number|null} chosenId The id the resident chose, or null.
 * @return {object|null} The message, or null on an empty tab.
 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
 */
export function openBeside(shown, chosenId) {
	const list = shown || []
	const chosen = list.find((m) => isChosen(m, chosenId))
	return chosen || list.find((m) => m?.read !== true) || list[0] || null
}

/**
 * A text with {count} and {unread} filled in.
 *
 * @param {string} text The portal's text.
 * @param {{count: number, unread: number}} values The numbers.
 * @return {string} The text.
 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
 */
export function withCounts(text, values) {
	return String(text || '')
		.replaceAll('{count}', String(values?.count ?? 0))
		.replaceAll('{unread}', String(values?.unread ?? 0))
}

/**
 * A message text as paragraphs: a blank line starts a new one.
 *
 * @param {string} text The text.
 * @return {Array<string>} The paragraphs, without empty ones.
 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
 */
export function paragraphsOf(text) {
	return String(text || '')
		.split(/\n\s*\n/)
		.map((p) => p.trim())
		.filter((p) => p !== '')
}

/**
 * A message's own facts as rows of the open message (inbox-message-details):
 * each `details` entry with a label and a value, in the sender's order; any
 * other entry is left out.
 *
 * @param {object} message The message.
 * @return {Array<{key: string, label: string, value: string}>} The rows.
 * @spec openspec/changes/archive/2026-12-06-inbox-message-details/specs/portal-notifications-and-preferences/spec.md#requirement-a-message-may-carry-what-it-is-about-its-own-facts-and-a-note-on-its-files
 */
export function detailRowsOf(message) {
	const details = Array.isArray(message?.details) ? message.details : []
	return details
		.filter((row) => row && isFilledText(row.label) && isFilledText(row.value))
		.map((row, i) => ({
			key: `detail-${i}`,
			label: row.label,
			value: row.value,
		}))
}

/**
 * The messages whose subject, sender, record or text holds every word of a
 * search, ignoring case and accents (board conduction/PtMessages: "Zoek in
 * berichten" over the conversation list). An empty search keeps them all.
 *
 * @param {Array<object>} messages The messages on the active tab.
 * @param {string} query What the visitor typed.
 * @return {Array<object>} The messages that match, in their order.
 * @spec openspec/changes/archive/2026-12-26-inbox-split-search/tasks.md#t2
 */
export function messagesMatching(messages, query) {
	const list = messages || []
	const words = foldedText(query)
		.split(/\s+/)
		.filter((w) => w !== '')
	if (words.length === 0) {
		return list
	}
	return list.filter((message) => {
		const haystack = foldedText(
			[message?.subject, message?.senderRole, message?.about, message?.body]
				.filter((part) => typeof part === 'string')
				.join(' '),
		)
		return words.every((word) => haystack.includes(word))
	})
}

/**
 * A text in lower case without accents, so "Zoë" is found by "zoe".
 *
 * @param {unknown} text The text.
 * @return {string} The folded text.
 */
function foldedText(text) {
	return String(typeof text === 'string' ? text : '')
		.normalize('NFD')
		.replace(/[\u0300-\u036f]/g, '')
		.toLowerCase()
		.trim()
}

/**
 * The initials a listed conversation shows for its sender (board
 * conduction/PtMessages: a badge with the sender's initials before each
 * row): the first letter of the first word and of the last, in capitals.
 * Empty when the sender has no letters to show.
 *
 * A sender written as "Name, role" gives the initials of the name only
 * ("Noor de Vries, consultant" reads NV, not NC).
 *
 * @param {unknown} sender The sender's name or role.
 * @return {string} At most two capitals.
 * @spec openspec/changes/archive/2026-12-26-inbox-split-avatars/tasks.md#t2
 * @spec openspec/changes/inbox-sender-name/tasks.md#t1
 */
export function senderInitials(sender) {
	const words = senderName(sender)
		.split(/\s+/)
		.map((word) => word.replace(/[^\p{L}\p{N}]/gu, ''))
		.filter((word) => word !== '')
	if (words.length === 0) {
		return ''
	}
	const last = words.length > 1 ? words[words.length - 1][0] : ''
	return (words[0][0] + last).toUpperCase()
}

/**
 * The name part of a sender. pipelinq's `portalSender` is written as
 * "Name, role" ("Kees Rozendaal, monteur"); the name is the text before the
 * first comma, trimmed. A sender without a comma is its own name; anything
 * that is not text gives ''.
 *
 * @param {unknown} sender The sender as the message carries it.
 * @return {string} The name.
 * @spec openspec/changes/inbox-sender-name/tasks.md#t1
 */
export function senderName(sender) {
	if (typeof sender !== 'string') {
		return ''
	}
	const comma = sender.indexOf(',')
	return (comma === -1 ? sender : sender.slice(0, comma)).trim()
}

/**
 * The head line a listed conversation starts with when the portal asks for
 * one (inboxSplit.itemHead "sender", board conduction/PtMessages): the
 * sender on the left and when it came in on the right, the subject under it.
 * Null when there is neither a sender nor a moment. The caller checks
 * itemHead.
 *
 * @param {object} message The message.
 * @param {string} moment When it came in, already written for the list.
 * @return {{sender: string, moment: string}|null} The head, or null.
 * @spec openspec/changes/archive/2026-12-26-inbox-split-item-head/tasks.md#t2
 */
export function listHead(message, moment) {
	const sender = listSender(message)
	const when = typeof moment === 'string' ? moment : ''
	if (sender === '' && when === '') {
		return null
	}
	return { sender, moment: when }
}

/**
 * The longest preview line under a listed conversation, in characters. The
 * row cuts it off with an ellipsis where it runs out of room.
 */
export const PREVIEW_LENGTH = 160

/**
 * The preview line under a listed conversation's subject when the portal asks
 * for one (inboxSplit.itemPreview, board conduction/PtMessages): the start of
 * its text on one line, without list marks, at most PREVIEW_LENGTH characters.
 * '' when the message has no text.
 *
 * @param {string} text The message's shown text.
 * @return {string} The preview.
 * @spec openspec/changes/inbox-split-item-preview/tasks.md#t2
 */
export function listPreview(text) {
	if (typeof text !== 'string') {
		return ''
	}
	const line = text
		.split(/\r?\n/)
		.map((part) => part.replace(/^\s*(?:[-*\u2022]|\d+[.)])\s+/, '').trim())
		.filter((part) => part !== '')
		.join(' ')
		.replace(/\s+/g, ' ')
	return line.length > PREVIEW_LENGTH
		? line.slice(0, PREVIEW_LENGTH - 1).trimEnd() + '\u2026'
		: line
}

/**
 * Who a listed message is from: its sender's name (the role after the first
 * comma left out, board conduction/PtMessages), else the label of the app it
 * came from, trimmed; '' when neither is filled.
 *
 * @param {object} message The message.
 * @return {string} The sender.
 * @spec openspec/changes/archive/2026-12-26-inbox-split-item-head/tasks.md#t2
 * @spec openspec/changes/inbox-sender-name/tasks.md#t1
 */
export function listSender(message) {
	const named = [senderName(message?.senderRole), message?._source?.label].find(
		(value) => typeof value === 'string' && value.trim() !== '',
	)
	return named ? named.trim() : ''
}
