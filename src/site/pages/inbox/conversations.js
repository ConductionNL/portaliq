// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The plain logic of the messages page per record (site-messages-per-record):
// the tabs ("Alle berichten", "Over Vera"), the cards of the conversations,
// the choices of the "to" field, and the calls to the messaging endpoints
// through the api's one `messaging` door. Its words live here, not in
// ./strings.js, which mirrors the React portal word for word. No Vue, so
// tests/site-messages-per-record.spec.mjs runs it as node.
//
// @spec openspec/changes/archive/2026-12-02-site-messages-per-record/specs/portal-contribution-contract/spec.md#requirement-the-messages-page-groups-conversations-per-record-and-lets-a-resident-write-and-reply

import { textLanguage } from '../../../shared/readingLanguage.js'
import { portalWords } from '../../lib/portalTexts.js'
import { formatMessageMoment } from './inbox.js'

/** The words of the messages page per record, in Dutch and English. */
export const conversationStrings = {
	nl: {
		'All messages': 'Alle berichten',
		'About {name}': 'Over {name}',
		'about {name}': 'over {name}',
		'New message': 'Nieuw bericht',
		'A message to school': 'Een bericht aan school',
		To: 'Aan',
		'Choose who you write to': 'Kies aan wie u schrijft',
		'{name}, about {record}': '{name}, over {record}',
		Subject: 'Onderwerp',
		'Subject (optional)': 'Onderwerp (niet verplicht)',
		'Your message': 'Uw bericht',
		'Send message': 'Bericht sturen',
		'Your message has been sent.': 'Uw bericht is verstuurd.',
		'Your message could not be sent. Try again.':
			'Uw bericht kon niet worden verstuurd. Probeer het opnieuw.',
		'Write a message first.': 'Schrijf eerst een bericht.',
		Reply: 'Antwoorden',
		'Your reply': 'Uw antwoord',
		'Send reply': 'Antwoord sturen',
		'Read the whole conversation': 'Lees het hele gesprek',
		'No messages about {name} yet.': 'Nog geen berichten over {name}.',
		New: 'Nieuw',
		You: 'U',
		'Read by {name} on {moment}': 'Gelezen door {name} op {moment}',
	},
	en: {
		'All messages': 'All messages',
		'About {name}': 'About {name}',
		'about {name}': 'about {name}',
		'New message': 'New message',
		'A message to school': 'A message to school',
		To: 'To',
		'Choose who you write to': 'Choose who you write to',
		'{name}, about {record}': '{name}, about {record}',
		Subject: 'Subject',
		'Subject (optional)': 'Subject (optional)',
		'Your message': 'Your message',
		'Send message': 'Send message',
		'Your message has been sent.': 'Your message has been sent.',
		'Your message could not be sent. Try again.':
			'Your message could not be sent. Try again.',
		'Write a message first.': 'Write a message first.',
		Reply: 'Reply',
		'Your reply': 'Your reply',
		'Send reply': 'Send reply',
		'Read the whole conversation': 'Read the whole conversation',
		'No messages about {name} yet.': 'No messages about {name} yet.',
		New: 'New',
		You: 'You',
		'Read by {name} on {moment}': 'Read by {name} on {moment}',
	},
}

/**
 * A translator over these words, falling back to the page's own translator.
 * A text the portal words itself (a je-portal's "Je bericht") keeps the
 * portal's words.
 *
 * @param {(key: string, vars?: object) => string} fallback The page translator.
 * @param {string} lang `nl` or `en`.
 * @return {(key: string, vars?: object) => string}
 * @spec openspec/changes/archive/2026-12-02-site-messages-per-record/specs/portal-contribution-contract/spec.md#requirement-the-messages-page-groups-conversations-per-record-and-lets-a-resident-write-and-reply
 */
export function conversationTranslator(fallback, lang) {
	const own = conversationStrings[textLanguage(lang)]
	return function translate(key, vars = {}) {
		if (!Object.hasOwn(own, key) || portalWords(fallback, key)) {
			return typeof fallback === 'function' ? fallback(key, vars) : key
		}
		return filledIn(own[key], vars)
	}
}

/**
 * A text with its `{name}` slots filled.
 *
 * @param {string} template The text.
 * @param {object|null} vars The values by slot name.
 * @return {string} The text.
 */
function filledIn(template, vars) {
	let text = template
	for (const [name, value] of Object.entries(vars || {})) {
		text = text.split(`{${name}}`).join(String(value))
	}
	return text
}

/**
 * The short name of a record: the first part of its label ("Vera" of
 * "Vera, Groep 7").
 *
 * @param {string} label The record label.
 * @return {string}
 * @spec openspec/changes/archive/2026-12-02-site-messages-per-record/specs/portal-contribution-contract/spec.md#requirement-the-messages-page-groups-conversations-per-record-and-lets-a-resident-write-and-reply
 */
export function shortName(label) {
	return String(label || '')
		.split(',')[0]
		.trim()
}

/**
 * The short name of each record that has a conversation or a contact, by
 * record reference, contacts first.
 *
 * @param {Array<object>} threads The threads.
 * @param {Array<object>} contacts The contacts.
 * @return {Map<string, string>} The names.
 */
function recordNames(threads, contacts) {
	const seen = new Map()
	for (const item of [...(contacts || []), ...(threads || [])]) {
		const { key, name } = recordOf(item)
		if (isNewRecord(key, name, seen)) {
			seen.set(key, name)
		}
	}
	return seen
}

/**
 * The record reference and short name of a thread or contact.
 *
 * @param {object|null} item The thread or contact.
 * @return {{key: string, name: string}} The reference and name.
 */
function recordOf(item) {
	return {
		key: String(item?.recordRef || ''),
		name: shortName(item?.recordLabel),
	}
}

/**
 * The tabs: "All messages", then one per record that has a conversation or
 * a contact, in the order they first appear (contacts first, so a child
 * without a message yet still has a tab). One record or none: no tabs.
 *
 * @param {Array<object>} threads The threads.
 * @param {Array<object>} contacts The contacts.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {Array<{key: string, label: string, name: string}>}
 * @spec openspec/changes/archive/2026-12-02-site-messages-per-record/specs/portal-contribution-contract/spec.md#requirement-the-messages-page-groups-conversations-per-record-and-lets-a-resident-write-and-reply
 */
export function recordTabs(threads, contacts, tr) {
	const seen = recordNames(threads, contacts)
	if (seen.size < 2) {
		return []
	}
	return [
		{ key: '', label: tr('All messages'), name: '' },
		...[...seen].map(([key, name]) => ({
			key,
			label: tr('About {name}', { name }),
			name,
		})),
	]
}

/**
 * Whether a record with a key and a name is not a tab yet.
 *
 * @param {string} key The record reference.
 * @param {string} name The record's short name.
 * @param {Map<string, string>} seen The tabs so far.
 * @return {boolean} True when it gets a tab.
 */
function isNewRecord(key, name, seen) {
	return Boolean(key && name && !seen.has(key))
}

/**
 * The threads of one tab, newest first ('' is every thread).
 *
 * @param {Array<object>} threads The threads.
 * @param {string} key The tab's record, '' for all.
 * @return {Array<object>}
 * @spec openspec/changes/archive/2026-12-02-site-messages-per-record/specs/portal-contribution-contract/spec.md#requirement-the-messages-page-groups-conversations-per-record-and-lets-a-resident-write-and-reply
 */
export function threadsInTab(threads, key) {
	return (threads || [])
		.filter((thread) => !key || String(thread?.recordRef || '') === key)
		.slice()
		.sort((a, b) => threadMoment(b).localeCompare(threadMoment(a)))
}

/**
 * When a conversation last moved: its last message, else its start.
 *
 * @param {object|null} thread The thread with its `summary`.
 * @return {string} The moment, or ''.
 */
function threadMoment(thread) {
	return String(thread?.summary?.lastSentAt || thread?.createdAt || '')
}

/**
 * What one conversation card shows.
 *
 * @param {object} thread The thread with its `summary`.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {{title: string, who: string, initials: string, about: string, when: string, preview: string, isNew: boolean}}
 * @spec openspec/changes/archive/2026-12-02-site-messages-per-record/specs/portal-contribution-contract/spec.md#requirement-the-messages-page-groups-conversations-per-record-and-lets-a-resident-write-and-reply
 */
export function threadCard(thread, tr) {
	const who = String(thread?.staffName || '').trim() || tr('School')
	const name = shortName(thread?.recordLabel)
	return {
		title: titleOf(thread, tr),
		who,
		initials: initialsOf(who),
		about: name ? tr('about {name}', { name }) : '',
		when: threadMoment(thread),
		...lastMessage(thread?.summary),
	}
}

/**
 * The title of a conversation: its own, else a stand-in.
 *
 * @param {object|null} thread The thread.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string} The title.
 */
function titleOf(thread, tr) {
	return String(thread?.title || '').trim() || untitledThread(thread, tr)
}

/**
 * The title of a conversation that has none: a group conversation, else a
 * conversation with the school.
 *
 * @param {object|null} thread The thread.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string} The title.
 */
function untitledThread(thread, tr) {
	return thread?.kind === 'group'
		? tr('Group conversation')
		: tr('Conversation with school')
}

/**
 * The card's preview of the last message and whether any is unread.
 *
 * @param {object|undefined} summary The thread's summary.
 * @return {{preview: string, isNew: boolean}} The preview and the unread mark.
 */
function lastMessage(summary) {
	return {
		preview: String(summary?.lastBody || ''),
		isNew: Number(summary?.unread || 0) > 0,
	}
}

/**
 * Two letters for a name's circle: "Meester Daan" reads "MD".
 *
 * @param {string} name The name.
 * @return {string}
 * @spec openspec/changes/archive/2026-12-02-site-messages-per-record/specs/portal-contribution-contract/spec.md#requirement-the-messages-page-groups-conversations-per-record-and-lets-a-resident-write-and-reply
 */
export function initialsOf(name) {
	const parts = String(name || '')
		.trim()
		.split(/\s+/)
		.filter(Boolean)
	if (parts.length === 0) {
		return ''
	}
	const first = parts[0][0] || ''
	const last = parts.length > 1 ? parts[parts.length - 1][0] : ''
	return (first + last).toUpperCase()
}

/**
 * The choices of the "to" field: "Meester Daan, about Vera (Groep 7)". The
 * value carries the record and the person; the server proves both again.
 *
 * @param {Array<object>} contacts The contacts.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} [onlyRecord] Only the contacts of this record ('' for all).
 * @return {Array<{value: string, label: string, staffRef: string, recordRef: string}>}
 * @spec openspec/changes/archive/2026-12-02-site-messages-per-record/specs/portal-contribution-contract/spec.md#requirement-the-messages-page-groups-conversations-per-record-and-lets-a-resident-write-and-reply
 */
export function contactOptions(contacts, tr, onlyRecord = '') {
	return (contacts || [])
		.filter((c) => c?.staffRef && c?.recordRef)
		.filter((c) => !onlyRecord || c.recordRef === onlyRecord)
		.map((c) => {
			const label = String(c.recordLabel || '')
			const name = shortName(label)
			const rest = label
				.split(',')
				.slice(1)
				.map((part) => part.trim())
				.filter(Boolean)
				.join(', ')
			const record = rest ? `${name} (${rest})` : name
			const who = c.role ? `${c.name} (${c.role})` : c.name
			return {
				value: `${c.recordRef}|${c.staffRef}`,
				label: record
					? tr('{name}, about {record}', { name: c.name, record })
					: who,
				staffRef: c.staffRef,
				recordRef: c.recordRef,
			}
		})
}

/**
 * Whether a contacts read answered with a contacts list.
 *
 * @param {object|undefined} res The read's response.
 * @return {boolean} True when it holds one.
 */
function hasContacts(res) {
	return Boolean(res?.ok) && Array.isArray(res.data?.contacts)
}

/**
 * The resident's contacts, or none when the read fails (the page then shows
 * no form, never a broken one).
 *
 * @param {object} api The portal API.
 * @return {Promise<{composeLabel: string, composeHint: string, contacts: Array<object>}>}
 * @spec openspec/changes/archive/2026-12-02-site-messages-per-record/specs/portal-contribution-contract/spec.md#requirement-the-messages-page-groups-conversations-per-record-and-lets-a-resident-write-and-reply
 */
export async function fetchContacts(api) {
	const none = { composeLabel: '', composeHint: '', contacts: [] }
	if (typeof api?.messaging !== 'function') {
		return none
	}
	const res = await api.messaging('GET', '/contacts')
	if (!hasContacts(res)) {
		return none
	}
	return {
		composeLabel: String(res.data.composeLabel || ''),
		composeHint: String(res.data.composeHint || ''),
		contacts: res.data.contacts,
	}
}

/**
 * Start a conversation with one contact about one record.
 *
 * @param {object} api The portal API.
 * @param {{staffRef: string, recordRef: string, title?: string, body: string}} message The message.
 * @return {Promise<string|null>} The new thread id, or null when refused.
 * @spec openspec/changes/archive/2026-12-02-site-messages-per-record/specs/portal-contribution-contract/spec.md#requirement-the-messages-page-groups-conversations-per-record-and-lets-a-resident-write-and-reply
 */
export async function startConversation(api, message) {
	const res = await api.messaging('POST', '/threads', {
		staffRef: message.staffRef,
		recordRef: message.recordRef,
		title: message.title || '',
		body: message.body,
	})
	return res?.ok && res.data?.id ? String(res.data.id) : null
}

/**
 * Reply in a conversation.
 *
 * @param {object} api The portal API.
 * @param {string} threadId The thread.
 * @param {string} body The reply.
 * @return {Promise<boolean>}
 * @spec openspec/changes/archive/2026-12-02-site-messages-per-record/specs/portal-contribution-contract/spec.md#requirement-the-messages-page-groups-conversations-per-record-and-lets-a-resident-write-and-reply
 */
export async function replyTo(api, threadId, body) {
	const res = await api.messaging(
		'POST',
		`/threads/${encodeURIComponent(threadId)}/messages`,
		{ body },
	)
	return Boolean(res?.ok)
}

/**
 * Mark a conversation read once it is opened; a failure changes nothing on
 * screen.
 *
 * @param {object} api The portal API.
 * @param {string} threadId The thread.
 * @return {Promise<void>}
 * @spec openspec/changes/archive/2026-12-02-site-messages-per-record/specs/portal-contribution-contract/spec.md#requirement-the-messages-page-groups-conversations-per-record-and-lets-a-resident-write-and-reply
 */
export async function markRead(api, threadId) {
	if (typeof api?.messaging === 'function') {
		await api.messaging(
			'POST',
			`/threads/${encodeURIComponent(threadId)}/read`,
			{},
		)
	}
}

/**
 * When the other side read the resident's own message: "Gelezen door juf
 * Esra op 5 oktober 2026, 10:12" (zuiddrecht/Berichten), or '' while unread.
 *
 * @param {{readAt?: string}} message The resident's own message.
 * @param {{who: string, locale: string, tr: (key: string, vars?: object) => string}} context Who she wrote to, the page language and the translator.
 * @return {string}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-sender-sees-when-her-message-was-read
 */
export function readLine(message, { who, locale, tr }) {
	const moment = formatMessageMoment(message?.readAt, locale)
	return moment ? tr('Read by {name} on {moment}', { name: who, moment }) : ''
}

/** Where a "Bericht aan ..." button leaves whom the message form opens for. */
export const MESSAGE_TO_STORAGE_KEY = 'portaliq.messageTo'

/**
 * Keep whom the messages page opens its form for: the open record and the
 * staff member its "Bericht aan ..." button names.
 *
 * @param {object|null} storage sessionStorage.
 * @param {{recordRef: string, staffRef: string}} target The record and the staff member.
 * @return {void}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-message-button-opens-the-form-with-its-teacher-chosen
 */
export function keepMessageTo(storage, target) {
	try {
		storage?.setItem(MESSAGE_TO_STORAGE_KEY, JSON.stringify(target))
	} catch {
		// Without storage the form opens with no one chosen.
	}
}

/**
 * Take whom the form opens for, once: it is forgotten as it is read.
 *
 * @param {object|null} storage sessionStorage.
 * @return {{recordRef?: string, staffRef?: string}|null}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-message-button-opens-the-form-with-its-teacher-chosen
 */
export function takeMessageTo(storage) {
	try {
		const kept = storage?.getItem(MESSAGE_TO_STORAGE_KEY)
		storage?.removeItem(MESSAGE_TO_STORAGE_KEY)
		return kept ? JSON.parse(kept) : null
	} catch {
		return null
	}
}

/**
 * The value of the only option, '' when there are several.
 *
 * @param {Array<{value: string}>} options The options.
 * @return {string} The value.
 */
function onlyValue(options) {
	return options.length === 1 ? options[0].value : ''
}

/**
 * The value of a staff member's first option, '' without a staff member or option.
 *
 * @param {Array<{value: string, staffRef?: string}>} options The options.
 * @param {string|undefined} staffRef The staff member.
 * @return {string} The value.
 */
function staffContact(options, staffRef) {
	const found = staffRef ? options.find((o) => o.staffRef === staffRef) : null
	return found?.value || ''
}

/**
 * The "to" choice for a kept target: the record and staff member it names,
 * else the record's only contact; when the record offers no contact at all
 * (a subject's final grade is no record anyone writes about), that staff
 * member's contact on another of the resident's records, the first if there
 * are several; '' when none of these is offered.
 *
 * @param {Array<{value: string, recordRef: string}>} options The "to" choices.
 * @param {{recordRef?: string, staffRef?: string}|null} target The kept target.
 * @return {string} The chosen value.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-message-button-opens-the-form-with-its-teacher-chosen
 */
export function chosenContact(options, target) {
	if (!target?.recordRef) {
		return ''
	}
	const exact = options.find(
		(o) => o.value === `${target.recordRef}|${target.staffRef}`,
	)
	const ofRecord = options.filter((o) => o.recordRef === target.recordRef)
	if (exact || ofRecord.length > 0) {
		return exact?.value || onlyValue(ofRecord)
	}
	return staffContact(options, target.staffRef)
}
