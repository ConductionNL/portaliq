// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The messages about one case, as the case page lists them: newest first,
// each with who wrote it and when. The server already holds them to one
// shape and order; this keeps the page right when an answer arrives in
// another order, and never drops a message it was given.
//
// Imports only plain modules, so tests/case-messages.spec.mjs reads it as node.
//
// @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07

import { nameWords } from '../../../shared/initials.js'

/**
 * The time of a message, or NaN when it has none.
 *
 * @param {object} message A message.
 * @return {number}
 */
function timeOf(message) {
	return Date.parse(String(message?.receivedAt || ''))
}

/**
 * The messages, newest first; undated ones last, in the order given.
 *
 * @param {Array<object>|unknown} messages The messages.
 * @return {Array<object>}
 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
 */
export function newestMessagesFirst(messages) {
	const list = Array.isArray(messages)
		? messages.filter((m) => m && typeof m === 'object')
		: []
	return list
		.map((message, index) => ({ message, index, time: timeOf(message) }))
		.sort((a, b) => {
			const aDated = !Number.isNaN(a.time)
			const bDated = !Number.isNaN(b.time)
			if (aDated !== bDated) {
				return aDated ? -1 : 1
			}
			if (aDated && a.time !== b.time) {
				return b.time - a.time
			}
			// At one moment a system line follows the message it came with
			// ('Wacht op jou.' after the question that asks for it).
			const aSystem = a.message.system === true
			if (aDated && aSystem !== (b.message.system === true)) {
				return aSystem ? -1 : 1
			}
			return a.index - b.index
		})
		.map((entry) => entry.message)
}

/**
 * The messages in the order a messages block asks for: newest first, or
 * oldest first (`oldestFirst: true`) so a conversation reads from top to
 * bottom (board conduction/PtTicket). Undated ones stay last either way.
 *
 * @param {Array<object>|unknown} messages The messages.
 * @param {boolean} [oldestFirst] True for oldest first; else newest first.
 * @return {Array<object>}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-list-a-records-conversation-oldest-first
 */
export function messagesInOrder(messages, oldestFirst) {
	const newest = newestMessagesFirst(messages)
	if (oldestFirst !== true) {
		return newest
	}
	const dated = newest.filter((m) => !Number.isNaN(timeOf(m)))
	const undated = newest.filter((m) => Number.isNaN(timeOf(m)))
	return [...dated.reverse(), ...undated]
}

/**
 * Who wrote a message, in words: "You wrote", "{name} wrote" or "The
 * organisation wrote".
 *
 * @param {object} message A message.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string}
 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
 */
export function writerOf(message, tr) {
	if (message?.fromResident === true) {
		return tr('You wrote')
	}
	const name = String(message?.senderName || '').trim()
	return name ? tr('{name} wrote', { name }) : tr('The organisation wrote')
}

/**
 * The names of the files a message came with (board conduction/PtTicket draws
 * them as chips under the post): its `files`, non-empty strings only.
 *
 * @param {object} message A message.
 * @return {string[]}
 * @spec openspec/changes/conversation-names-post-files/specs/portal-contribution-contract/spec.md#requirement-a-message-names-the-files-it-came-with
 */
export function filesOf(message) {
	if (!Array.isArray(message?.files)) {
		return []
	}
	return message.files
		.filter((name) => typeof name === 'string')
		.map((name) => name.trim())
		.filter((name) => name !== '')
}

/**
 * A field of the record in words: a filled string, trimmed, or a finite
 * number; '' for anything else (empty, a list, an object).
 *
 * @param {object|null|undefined} record The record.
 * @param {string} name The field.
 * @return {string}
 */
function recordWord(record, name) {
	const value = (record || {})[name]
	if (typeof value === 'number') {
		return Number.isFinite(value) ? String(value) : ''
	}
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * A help line with each `{field}` filled from the record ("Je antwoord gaat
 * naar {handlerName}." -> "Je antwoord gaat naar Joris."). When one named
 * field is empty, or there is no record, the field's `fallbackHelp` stands
 * instead, or no help line at all; a placeholder is never shown as text.
 *
 * @param {{help?: string, fallbackHelp?: string}} words The help line and the line without the record's words.
 * @param {object|null|undefined} record The open record.
 * @return {string}
 * @spec openspec/changes/reply-help-names-record-field/specs/portal-contribution-contract/spec.md#requirement-a-reply-forms-help-line-may-name-a-field-of-the-open-record
 */
export function helpForRecord(words, record) {
	let missing = false
	const filled = String(words?.help || '').replace(
		/\{([A-Za-z][A-Za-z0-9_]{0,63})\}/g,
		(token, name) => {
			const word = recordWord(record, name)
			missing = missing || word === ''
			return word
		},
	)
	return missing ? String(words?.fallbackHelp || '') : filled
}

/**
 * One reply form field with its help line filled from the open record and
 * `fallbackHelp` gone; without a help line left, the field has none.
 *
 * @param {object|null|undefined} field The field's words.
 * @param {object|null|undefined} record The open record.
 * @return {object}
 */
function fieldForRecord(field, record) {
	const { fallbackHelp, ...rest } = field || {}
	if (!rest.help) {
		return rest
	}
	const help = helpForRecord({ help: rest.help, fallbackHelp }, record)
	delete rest.help
	return help === '' ? rest : { ...rest, help }
}

/**
 * The reply form with every field's help line filled from the open record
 * (helpForRecord), and `fallbackHelp` gone; null without a form.
 *
 * @param {object|null|undefined} form The block's `askForm`: `{steps, fields}`.
 * @param {object|null|undefined} record The open record.
 * @return {object|null}
 * @spec openspec/changes/reply-help-names-record-field/specs/portal-contribution-contract/spec.md#requirement-a-reply-forms-help-line-may-name-a-field-of-the-open-record
 */
export function askFormFor(form, record) {
	if (!form || typeof form !== 'object') {
		return null
	}
	const fields = Object.fromEntries(
		Object.entries(form.fields || {}).map(([name, field]) => [
			name,
			fieldForRecord(field, record),
		]),
	)
	return { ...form, fields }
}

/**
 * The ask cta with its reply form's help lines filled from the open record
 * (askFormFor); an ask without a form, or no ask, comes back as it is.
 *
 * @param {object|null} ask The ask cta (askBlockOf, askBlockForRow).
 * @param {object|null|undefined} record The open record or the picked row.
 * @return {object|null}
 * @spec openspec/changes/reply-help-names-record-field/specs/portal-contribution-contract/spec.md#requirement-a-reply-forms-help-line-may-name-a-field-of-the-open-record
 */
export function withRecordHelp(ask, record) {
	return ask && ask.form ? { ...ask, form: askFormFor(ask.form, record) } : ask
}

/**
 * The cta block that opens the ask action for the open record, or null
 * when the messages block names none.
 *
 * @param {object} block The messages block: `askAction?`, `askLabel?`, `askForm?`.
 * @param {(key: string) => string} tr The translator.
 * @return {object|null}
 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
 */
export function askBlockOf(block, tr) {
	if (!block || typeof block.askAction !== 'string' || !block.askAction) {
		return null
	}
	return {
		type: 'cta',
		action: block.askAction,
		withRecord: true,
		label: block.askLabel || tr('Ask a question about this case'),
		// The reply form in the portal's own words (blockLayout `askForm`).
		...(block.askForm ? { form: block.askForm } : {}),
		// The form stays open under the messages (blockLayout `askOpen`).
		...(block.askOpen === true ? { open: true } : {}),
	}
}

/**
 * The ask button of a messages block on a list page: it asks about the row
 * picked in the table (board conduction/PtTicket, a ticket opened from the
 * ticket list), so it exists only once a row is picked and carries that row.
 *
 * @param {object} block The messages block.
 * @param {(text: string) => string} tr The translator.
 * @param {string|number|null|undefined} rowId The picked row's id.
 * @return {object|null} The cta, or null without an ask action or a picked row.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-messages-block-on-a-list-page-follows-the-picked-row
 */
export function askBlockForRow(block, tr, rowId) {
	const ask = askBlockOf(block, tr)
	const id = rowId === null || rowId === undefined ? '' : String(rowId)
	return ask && id !== '' ? { ...ask, record: id } : null
}

/**
 * The initials of a name, at most two letters ("Fatima el Idrissi" -> "FI",
 * "Jules Bakker" -> "JB"): the first letter of the first word and of the
 * last word, skipping lower-case name parts. '' without a name.
 *
 * @param {unknown} name The name.
 * @return {string}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-messages-block-may-read-as-a-conversation
 */
export function initialsOf(name) {
	const words = nameWords(name)
	if (words.length === 0) {
		return ''
	}
	const capitals = words.filter(
		(word) => word.charAt(0) !== word.charAt(0).toLowerCase(),
	)
	const parts = capitals.length > 0 ? capitals : words
	const first = parts[0].charAt(0)
	const last = parts.length > 1 ? parts[parts.length - 1].charAt(0) : ''
	return (first + last).toUpperCase()
}

/**
 * Who wrote a message in a conversation: the sender's own name when the app
 * gives one (also on the resident's own message), else "You" or "The
 * organisation".
 *
 * @param {object} message A message.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @return {string}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-messages-block-may-read-as-a-conversation
 */
export function senderOf(message, tr) {
	const name = String(message?.senderName || '').trim()
	if (name) {
		return name
	}
	return message?.fromResident === true ? tr('You') : tr('The organisation')
}

/**
 * The line beside a sender's name in a conversation: the organisation the app
 * names on the message, else, on a message from the organisation, the
 * block's own words for its staff (`staffOrganisation`, board
 * conduction/PtTicket "Jules · Conduction support"). '' when neither is set.
 *
 * @param {object} message A message.
 * @param {object} [block] The messages block (`staffOrganisation?`).
 * @return {string}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-messages-block-may-read-as-a-conversation
 */
export function organisationOf(message, block) {
	const own = String(message?.senderOrganisation || '').trim()
	if (own !== '' || message?.fromResident === true) {
		return own
	}
	return String(block?.staffOrganisation || '').trim()
}

/**
 * When a message was sent, as a conversation reads it (board
 * conduction/PtTicket): today or yesterday as that day's word with the time
 * ("Gisteren, 16:12"), an older moment as day, short month and time
 * ("9 dec, 11:20"), with the year when it is not this year. '' without a
 * moment.
 *
 * @param {unknown} value The moment.
 * @param {{locale?: string, now?: Date}} [reading] The page language and the present (for tests).
 * @return {string}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-messages-block-may-read-as-a-conversation
 */
export function conversationMoment(value, reading) {
	const date = new Date(String(value || ''))
	if (!value || Number.isNaN(date.getTime())) {
		return ''
	}
	const locale = reading?.locale || 'nl'
	const now = reading?.now || new Date()
	try {
		const time = date.toLocaleTimeString(locale, {
			hour: '2-digit',
			minute: '2-digit',
		})
		const days = Math.round((dayStartOf(now) - dayStartOf(date)) / 86400000)
		if (days === 0 || days === 1) {
			const word = new Intl.RelativeTimeFormat(locale, {
				numeric: 'auto',
			}).format(-days, 'day')
			return `${word.charAt(0).toLocaleUpperCase(locale)}${word.slice(1)}, ${time}`
		}
		const options = { day: 'numeric', month: 'short' }
		if (date.getFullYear() !== now.getFullYear()) {
			options.year = 'numeric'
		}
		const day = new Intl.DateTimeFormat(locale, options)
			.formatToParts(date)
			.map((part) =>
				part.type === 'month' ? part.value.replace(/\.$/, '') : part.value,
			)
			.join('')
		return `${day}, ${time}`
	} catch {
		return ''
	}
}

/**
 * The start of a moment's local day, in milliseconds.
 *
 * @param {Date} date The moment.
 * @return {number}
 */
function dayStartOf(date) {
	return new Date(date.getFullYear(), date.getMonth(), date.getDate()).getTime()
}
