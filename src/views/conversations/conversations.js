// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The plain logic of the staff conversations page (board
// portaliq/PtRecordConversations): the thread list newest first, its filters
// and record choice, the search, the words of each row, and the opened
// thread's day separators and "new since your last visit" marker. No Vue, so
// tests/record-conversations.spec.mjs runs it as node.
//
// Every function takes a translator `tr(key, vars)` and, where it shows a
// moment, `{ now, locale, timeZone }`, so the words and the times are the
// caller's.
//
// @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply

/** The filters above the list, in the order the board draws them. */
export const FILTERS = ['all', 'unread', 'waiting']

/** How many characters of the first message stand in for a missing subject. */
const SUBJECT_WIDTH = 60

/**
 * A thread's id: `id`, `uuid` or the `@self` envelope's id.
 *
 * @param {object|null} thread The thread.
 * @return {string} The id, or ''.
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function threadId(thread) {
	return String(thread?.id || thread?.uuid || thread?.['@self']?.id || '')
}

/**
 * When a thread last moved: its newest message, else its start.
 *
 * @param {object|null} thread The thread with its `summary`.
 * @return {string} The moment, or ''.
 */
function movedAt(thread) {
	return String(thread?.summary?.lastSentAt || thread?.createdAt || '')
}

/**
 * The threads newest first.
 *
 * @param {Array<object>} threads The threads.
 * @return {Array<object>} A sorted copy.
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function newestFirst(threads) {
	return (threads || [])
		.slice()
		.sort((a, b) => movedAt(b).localeCompare(movedAt(a)))
}

/**
 * How many messages of a thread the staff member has not read.
 *
 * @param {object|null} thread The thread with its `summary`.
 * @return {number}
 */
function unreadOf(thread) {
	return Math.max(0, Number(thread?.summary?.unread) || 0)
}

/**
 * Whether the thread waits for the staff member: its newest message is not theirs.
 *
 * @param {object|null} thread The thread with its `summary`.
 * @return {boolean}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function isWaiting(thread) {
	return Boolean(thread?.summary?.lastSentAt) && !thread?.summary?.lastFromMe
}

/**
 * Whether a thread passes one filter.
 *
 * @param {object} thread The thread.
 * @param {string} filter `all`, `unread` or `waiting`.
 * @return {boolean}
 */
function passes(thread, filter) {
	if (filter === 'unread') {
		return unreadOf(thread) > 0
	}
	if (filter === 'waiting') {
		return isWaiting(thread)
	}
	return true
}

/**
 * The number of threads with unread messages: the menu entry's counter.
 *
 * @param {Array<object>} threads The threads.
 * @return {number}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function unreadThreadCount(threads) {
	return (threads || []).filter((thread) => unreadOf(thread) > 0).length
}

/**
 * The words a thread is searched by: the resident, the record and the subject.
 *
 * @param {object} thread The thread.
 * @return {string} Lower case.
 */
function searchText(thread) {
	return [thread?.residentName, thread?.recordLabel, thread?.title]
		.map((part) => String(part || ''))
		.join(' ')
		.toLowerCase()
}

/**
 * The threads of one record ('' for every record) that match the search.
 *
 * @param {Array<object>} threads The threads.
 * @param {{record?: string, query?: string}} choice The record and the search.
 * @return {Array<object>} Newest first.
 */
function chosen(threads, choice) {
	const record = String(choice?.record || '')
	const words = String(choice?.query || '')
		.toLowerCase()
		.split(/\s+/)
		.filter(Boolean)
	return newestFirst(threads).filter((thread) => {
		if (record && String(thread?.recordRef || '') !== record) {
			return false
		}
		const text = searchText(thread)
		return words.every((word) => text.includes(word))
	})
}

/**
 * The listed threads: the record choice, the search and the filter applied,
 * newest first.
 *
 * @param {Array<object>} threads The threads.
 * @param {{filter?: string, record?: string, query?: string}} choice What the staff member chose.
 * @return {Array<object>}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function listedThreads(threads, choice = {}) {
	const filter = FILTERS.includes(choice.filter) ? choice.filter : 'all'
	return chosen(threads, choice).filter((thread) => passes(thread, filter))
}

/**
 * The filter buttons with their counts, which follow the record choice and
 * the search.
 *
 * @param {Array<object>} threads The threads.
 * @param {{filter?: string, record?: string, query?: string}} choice What the staff member chose.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {Array<{key: string, label: string, count: number, pressed: boolean}>}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function filterButtons(threads, choice, tr) {
	const pool = chosen(threads, choice)
	const labels = {
		all: tr('All'),
		unread: tr('Unread'),
		waiting: tr('Waiting for your reply'),
	}
	const current = FILTERS.includes(choice?.filter) ? choice.filter : 'all'
	return FILTERS.map((key) => ({
		key,
		label: labels[key],
		count: pool.filter((thread) => passes(thread, key)).length,
		pressed: key === current,
	}))
}

/**
 * The record choice: every record first, then one per record of the
 * threads, in the order they first appear newest first, each with its number
 * of threads.
 *
 * @param {Array<object>} threads The threads.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {Array<{key: string, label: string}>}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function recordChoices(threads, tr) {
	const records = new Map()
	for (const thread of newestFirst(threads)) {
		const key = String(thread?.recordRef || '')
		if (key) {
			records.set(key, recordEntry(records.get(key), { thread, key }))
		}
	}
	return [
		{ key: '', label: tr('All records ({count})', { count: records.size }) },
		...[...records].map(([key, record]) => ({
			key,
			label: `${record.label} (${record.count})`,
		})),
	]
}

/**
 * A record's label and thread count, one thread further.
 *
 * @param {{label: string, count: number}|undefined} known What is known so far.
 * @param {{thread: object, key: string}} next The thread and the record's key.
 * @return {{label: string, count: number}}
 */
function recordEntry(known, next) {
	const { thread, key } = next
	return {
		label: known?.label || String(thread?.recordLabel || '').trim() || key,
		count: (known?.count || 0) + 1,
	}
}

/**
 * The initials of a name: the first letter of its first and last word.
 *
 * @param {string} name The name.
 * @return {string}
 */
export function initialsOf(name) {
	const words = String(name || '')
		.trim()
		.split(/\s+/)
		.filter(Boolean)
	if (words.length === 0) {
		return ''
	}
	const last = words.length > 1 ? words[words.length - 1] : ''
	return (words[0][0] + (last ? last[0] : '')).toUpperCase()
}

/**
 * The start of a text on one line, cut at the subject width.
 *
 * @param {string} text The text.
 * @return {string}
 */
function startOf(text) {
	const line = String(text || '')
		.replace(/\s+/g, ' ')
		.trim()
	return line.length > SUBJECT_WIDTH
		? `${line.slice(0, SUBJECT_WIDTH - 1)}…`
		: line
}

/**
 * A thread's subject: its title, else the start of its first message.
 *
 * @param {object|null} thread The thread.
 * @param {Array<object>} [messages] The thread's messages, when they are loaded.
 * @return {string}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function threadSubject(thread, messages = []) {
	const title = String(thread?.title || '').trim()
	if (title) {
		return title
	}
	const first = oldestFirst(messages)[0]
	return startOf(first?.body || '')
}

/**
 * Who a thread is with: the resident's name, else the record's words.
 *
 * @param {object|null} thread The thread.
 * @return {string}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function threadName(thread) {
	return (
		String(thread?.residentName || '').trim()
		|| String(thread?.recordLabel || '').trim()
	)
}

/**
 * The start of the newest message, "You:" before it when the staff member wrote it.
 *
 * @param {object|null} summary The thread's summary.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function previewOf(summary, tr) {
	const body = String(summary?.lastBody || '')
		.replace(/\s+/g, ' ')
		.trim()
	if (!body) {
		return ''
	}
	return summary?.lastFromMe ? tr('You: {message}', { message: body }) : body
}

/**
 * The calendar day of a moment in the time zone: `YYYY-MM-DD`.
 *
 * @param {Date} date The moment.
 * @param {string|undefined} timeZone The time zone, or the browser's.
 * @return {string}
 */
function dayKey(date, timeZone) {
	return new Intl.DateTimeFormat('en-CA', {
		timeZone,
		year: 'numeric',
		month: '2-digit',
		day: '2-digit',
	}).format(date)
}

/**
 * A moment as a Date, or null when it does not parse.
 *
 * @param {string} iso The moment.
 * @return {Date|null}
 */
function dateOf(iso) {
	const date = new Date(String(iso || ''))
	return Number.isNaN(date.getTime()) ? null : date
}

/**
 * Formats a moment with the given parts, without the trailing dot some
 * locales put after a short month.
 *
 * @param {Date} date The moment.
 * @param {object} options The Intl options, and the `clock` (locale and time zone) to format in.
 * @return {string}
 */
function format(date, options) {
	const { clock, ...parts } = options
	return new Intl.DateTimeFormat(clock?.locale || 'en', {
		...parts,
		timeZone: clock?.timeZone,
	})
		.format(date)
		.replace(/\.(?=\s|,|$)/g, '')
}

/**
 * Which day a moment is from now: 0 today, 1 yesterday, otherwise more.
 *
 * @param {Date} date The moment.
 * @param {{now?: Date, timeZone?: string}} clock The clock.
 * @return {number}
 */
function daysAgo(date, clock) {
	const now = clock?.now || new Date()
	const day = dayKey(date, clock?.timeZone)
	if (day === dayKey(now, clock?.timeZone)) {
		return 0
	}
	const yesterday = new Date(now.getTime() - 24 * 60 * 60 * 1000)
	return day === dayKey(yesterday, clock?.timeZone) ? 1 : 2
}

/**
 * When a thread last moved, as the list says it: "today 08:12", "yesterday"
 * or "28 Nov".
 *
 * @param {string} iso The moment.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {{now?: Date, locale?: string, timeZone?: string}} clock The clock.
 * @return {string}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function whenLabel(iso, tr, clock = {}) {
	const date = dateOf(iso)
	if (!date) {
		return ''
	}
	const ago = daysAgo(date, clock)
	if (ago === 0) {
		return tr('today {time}', { time: timeOf(date, clock) })
	}
	if (ago === 1) {
		return tr('yesterday')
	}
	return format(date, { day: 'numeric', month: 'short', clock })
}

/**
 * The hours and minutes of a moment, on the 24-hour clock.
 *
 * @param {Date} date The moment.
 * @param {{locale?: string, timeZone?: string}} clock The clock.
 * @return {string} "08:10".
 */
function timeOf(date, clock) {
	return format(date, {
		hour: '2-digit',
		minute: '2-digit',
		hourCycle: 'h23',
		clock,
	})
}

/**
 * A moment as a message says it: "today, 08:10" or "30 Nov, 16:40".
 *
 * @param {string} iso The moment.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {{now?: Date, locale?: string, timeZone?: string}} clock The clock.
 * @return {string}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function momentLabel(iso, tr, clock = {}) {
	const date = dateOf(iso)
	if (!date) {
		return ''
	}
	const time = timeOf(date, clock)
	if (daysAgo(date, clock) === 0) {
		return tr('today, {time}', { time })
	}
	return `${format(date, { day: 'numeric', month: 'short', clock })}, ${time}`
}

/**
 * A date with its year, as the thread header says when it started: "30 Nov 2026".
 *
 * @param {string} iso The moment.
 * @param {{locale?: string, timeZone?: string}} clock The clock.
 * @return {string}
 */
function dateLabel(iso, clock) {
	const date = dateOf(iso)
	return date
		? format(date, { day: 'numeric', month: 'short', year: 'numeric', clock })
		: ''
}

/**
 * What one row of the list shows.
 *
 * @param {object} thread The thread with its `summary`.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {{now?: Date, locale?: string, timeZone?: string}} clock The clock.
 * @return {{id: string, name: string, initials: string, when: string, record: string, subject: string, preview: string, unread: number, unreadLabel: string}}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function threadRow(thread, tr, clock = {}) {
	const name = threadName(thread)
	const record = String(thread?.recordLabel || '').trim()
	const unread = unreadOf(thread)
	return {
		id: threadId(thread),
		name,
		initials: initialsOf(name),
		when: whenLabel(movedAt(thread), tr, clock),
		record: record ? tr('about {record}', { record }) : '',
		subject: threadSubject(thread),
		preview: previewOf(thread?.summary, tr),
		unread,
		unreadLabel: tr('{count} unread', { count: unread }),
	}
}

/**
 * The words under the page title: "3 unread in 7 conversations · …".
 *
 * @param {Array<object>} threads The threads.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function pageSummary(threads, tr) {
	const all = threads || []
	const unread = all.reduce((sum, thread) => sum + unreadOf(thread), 0)
	return tr(
		'{unread} unread in {total} conversations · residents write to you about one of their records, you reply here',
		{
			unread,
			total: all.length,
		},
	)
}

/**
 * The words under the list: how many of how many are shown.
 *
 * @param {number} shown The listed threads.
 * @param {number} total Every thread.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function listFooter(shown, total, tr) {
	return tr(
		'{shown} of {total} conversations · newest first · a conversation always starts with a resident',
		{ shown, total },
	)
}

/**
 * The words of the empty page, when no resident has written yet.
 *
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {{title: string, text: string}}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function emptyWords(tr) {
	return {
		title: tr('No conversations yet'),
		text: tr(
			'No resident has written to you yet. When a resident writes to you about one of their records, the conversation shows here.',
		),
	}
}

/**
 * The words of a thread the staff member is not party to.
 *
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function notFoundWords(tr) {
	return tr('This conversation was not found')
}

/**
 * The messages oldest first.
 *
 * @param {Array<object>} messages The messages.
 * @return {Array<object>} A sorted copy.
 */
function oldestFirst(messages) {
	return (messages || [])
		.slice()
		.sort((a, b) =>
			String(a?.sentAt || '').localeCompare(String(b?.sentAt || '')),
		)
}

/**
 * The line under the opened thread's subject: who, when it started, how many messages.
 *
 * @param {object} thread The thread.
 * @param {Array<object>} messages The thread's messages.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {{locale?: string, timeZone?: string}} clock The clock.
 * @return {string}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function threadByline(thread, messages, tr, clock = {}) {
	const started = dateLabel(
		thread?.createdAt || oldestFirst(messages)[0]?.sentAt || '',
		clock,
	)
	const parts = [
		threadName(thread),
		started ? tr('started on {date}', { date: started }) : '',
		tr('{count} messages', { count: (messages || []).length }),
	]
	return parts.filter(Boolean).join(' · ')
}

/**
 * The opened thread as the board draws it, oldest first: a separator per day,
 * the "new since your last visit" separator before the first message the
 * staff member has not read, and each message with its side, its words and
 * its read line.
 *
 * @param {Array<object>} messages The thread's messages, as loaded before the thread was marked read.
 * @param {string} me The staff member's own subjectRef.
 * @param {string} residentName The resident's name.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {{now?: Date, locale?: string, timeZone?: string}} clock The clock.
 * @return {Array<object>} Items of `type` `day`, `new` or `message`.
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function threadItems(messages, me, residentName, tr, clock = {}) {
	const items = []
	const seen = { day: '', marked: false }
	const page = { me, residentName, tr, clock }
	for (const message of oldestFirst(messages)) {
		items.push(...itemsFor(message, { page, seen, index: items.length }))
	}
	return items
}

/**
 * The thread items one message adds: its divider, if any, then the message.
 *
 * @param {object} message The message.
 * @param {{page: object, seen: {day: string, marked: boolean}, index: number}} at The reader and clock, where the thread stands and the next item's place.
 * @return {Array<object>} The items.
 */
function itemsFor(message, at) {
	const { page, seen, index } = at
	const { date, key, mine } = messageFacts(message, page)
	const unread = isUnread(message, { mine, me: page.me })
	const divider = dividerFor(seen, { ...page, unread, key, date, index })
	seen.marked = seen.marked || unread
	seen.day = key || seen.day
	return [
		...divider,
		messageItem(message, { ...page, mine, index: index + divider.length }),
	]
}

/**
 * The divider before a message: "new" before the first unread one, else the
 * day when it changes (never after the "new" one).
 *
 * @param {{day: string, marked: boolean}} seen Where the thread stands.
 * @param {{unread: boolean, key: string, date: Date|null, index: number, tr: (key: string) => string, clock: object}} facts The message, the place the divider would take, the translator and the clock.
 * @return {object[]} The divider, if any.
 */
function dividerFor(seen, facts) {
	if (seen.marked) {
		return []
	}
	if (facts.unread) {
		return [newItem(facts.index, facts.tr)]
	}
	return facts.key && facts.key !== seen.day ? [dayItem(facts, facts.clock)] : []
}

/**
 * The date, day key and side of a message.
 *
 * @param {object} message The message.
 * @param {{me: string, clock: object}} reader The staff member's own subjectRef and the clock.
 * @return {{date: Date|null, key: string, mine: boolean}}
 */
function messageFacts(message, reader) {
	const { me, clock } = reader
	const date = dateOf(message?.sentAt)
	return {
		date,
		key: date ? dayKey(date, clock.timeZone) : '',
		mine: String(message?.senderRef || '') === me,
	}
}

/**
 * The divider before the first unread message.
 *
 * @param {number} index Its place.
 * @param {(key: string) => string} tr The translator.
 * @return {object}
 */
function newItem(index, tr) {
	return {
		type: 'new',
		key: `new-${index}`,
		label: tr('New since your last visit'),
	}
}

/**
 * Whether a message is one the staff member has not read.
 *
 * @param {object} message The message.
 * @param {{mine: boolean, me: string}} reader Whether the staff member wrote it and the staff member's own subjectRef.
 * @return {boolean}
 */
function isUnread(message, reader) {
	const { mine, me } = reader
	return !mine && !(Array.isArray(message?.readBy) && message.readBy.includes(me))
}

/**
 * The day divider before a message.
 *
 * @param {{date: Date, key: string}} facts The message's date and the day key.
 * @param {object} clock The clock.
 * @return {object}
 */
function dayItem(facts, clock) {
	const { date, key } = facts
	return {
		type: 'day',
		key: `day-${key}`,
		label: format(date, {
			weekday: 'long',
			day: 'numeric',
			month: 'long',
			clock,
		}),
	}
}

/**
 * The key of a message: its id, else its place.
 *
 * @param {object} message The message.
 * @param {number} index Its place.
 * @return {string}
 */
function messageKey(message, index) {
	return String(
		message?.id || message?.uuid || message?.['@self']?.id || `message-${index}`,
	)
}

/**
 * The line telling when the resident read a staff member's message.
 *
 * @param {object} message The message.
 * @param {{mine: boolean, residentName: string, tr: (key: string, vars?: object) => string, clock: object}} side Whether the staff member wrote it, the resident's name, the translator and the clock.
 * @return {string}
 */
function readLine(message, side) {
	const { mine, residentName, tr, clock } = side
	const readAt = mine ? String(message?.readAt || '') : ''
	return readAt && residentName
		? tr('Read by {name} on {moment}', {
				name: residentName,
				moment: momentLabel(readAt, tr, clock),
			})
		: ''
}

/**
 * Who wrote a message, as shown.
 *
 * @param {{mine: boolean, residentName: string, tr: (key: string) => string}} side Whether the staff member wrote it, the resident's name and the translator.
 * @return {string}
 */
function senderName(side) {
	const { mine, residentName, tr } = side
	return mine ? tr('You') : String(residentName || '').trim() || tr('Resident')
}

/**
 * One message of the opened thread.
 *
 * @param {object} message The message.
 * @param {{mine: boolean, residentName: string, tr: (key: string, vars?: object) => string, clock: object, index: number}} side Whether the staff member wrote it, the resident's name, the translator, the clock and its place (for a key when the message has no id).
 * @return {object}
 */
function messageItem(message, side) {
	const { mine, tr, clock, index } = side
	const moment = momentLabel(message?.sentAt, tr, clock)
	const who = senderName(side)
	return {
		type: 'message',
		key: messageKey(message, index),
		mine,
		text: String(message?.body || ''),
		initials: mine ? '' : initialsOf(who),
		meta: [who, moment].filter(Boolean).join(' · '),
		read: readLine(message, side),
	}
}

/**
 * The short name of a record: the first part of its words ("Vera El-Amrani"
 * of "Vera El-Amrani, Groep 7"), for the link to the record.
 *
 * @param {string} label The record's words.
 * @return {string}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function recordName(label) {
	return String(label || '')
		.split(',')[0]
		.trim()
}
