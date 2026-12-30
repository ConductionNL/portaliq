// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What a request form attaches from the visitor's own record
// (client-environment-status REQ-CES-010): a settings-change ticket carries
// the settings as they are now, so the operator reads the starting point in
// the ticket instead of asking for it.

/** The words for a yes/no value, per language. */
const YES_NO = {
	nl: { true: 'ja', false: 'nee' },
	en: { true: 'yes', false: 'no' },
}

/**
 * @param {unknown} value Any value.
 * @return {string} The value when it is text, else ''.
 */
function text(value) {
	return typeof value === 'string' ? value : ''
}

/**
 * @param {unknown} value Any value.
 * @return {boolean} Whether the value is non-empty text.
 */
function nonEmpty(value) {
	return text(value) !== ''
}

/**
 * @param {unknown} value Any value.
 * @return {boolean} Whether the value is an object.
 */
function isObject(value) {
	return Boolean(value) && typeof value === 'object'
}

/**
 * @param {unknown} map An object of values by key, or anything else.
 * @param {string} key The key.
 * @return {unknown} The value under the key, undefined when there is none.
 */
function pick(map, key) {
	return isObject(map) ? map[key] : undefined
}

/**
 * @param {unknown} first The preferred text.
 * @param {unknown} second The fallback.
 * @return {string} The first when it is non-empty text, else the second as text.
 */
function firstText(first, second) {
	return nonEmpty(first) ? first : text(second)
}

/**
 * The attachment a placement names, kept to what can be read: an app and a
 * collection, the fields to copy (each a field name, or `{field, label,
 * labels}`) and the form field the text goes into (`into`, default
 * `description`). `next` names a date field: the record attached is then the
 * one whose date is the first still to come (the next planned update),
 * else the first record. Anything else answers null. The page language is
 * kept for the yes/no words.
 *
 * @param {unknown} attach The placement's `attach` prop.
 * @param {string} [locale] The page language, for `labels` and `headings`.
 * @return {{app: string, collection: string, into: string, next: string, heading: string, locale: string, fields: Array<{field: string, label: string}>}|null} The attachment.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
 */
export function authoredAttachment(attach, locale = '') {
	if (!isAttachTarget(attach)) {
		return null
	}
	const fields = authoredFields(attach.fields, locale)
	if (fields.length === 0) {
		return null
	}
	return { ...targetOf(attach, locale), fields }
}

/**
 * @param {object} attach The placement's `attach` prop, with an app and a collection.
 * @param {string} locale The page language.
 * @return {object} Where the attachment reads from and writes to, and its heading.
 */
function targetOf(attach, locale) {
	return {
		app: attach.app,
		collection: attach.collection,
		into: firstText(attach.into, 'description'),
		next: text(attach.next),
		heading: firstText(pick(attach.headings, locale), attach.heading),
		locale,
	}
}

/**
 * @param {unknown} attach The placement's `attach` prop.
 * @return {boolean} Whether it names an app and a collection.
 */
function isAttachTarget(attach) {
	return isObject(attach) && nonEmpty(attach.app) && nonEmpty(attach.collection)
}

/**
 * @param {unknown} fields The placement's fields.
 * @param {string} locale The page language.
 * @return {Array<{field: string, label: string}>} The fields that can be read.
 */
function authoredFields(fields, locale) {
	const list = Array.isArray(fields) ? fields : []
	return list.map((entry) => authoredField(entry, locale)).filter(Boolean)
}

/**
 * @param {unknown} entry A field name or `{field, label, labels}`.
 * @param {string} locale The page language.
 * @return {{field: string, label: string}|null} The field, or null.
 */
function authoredField(entry, locale) {
	if (nonEmpty(entry)) {
		return { field: entry, label: entry }
	}
	if (!isObject(entry) || !nonEmpty(entry.field)) {
		return null
	}
	const label = firstText(pick(entry.labels, locale), entry.label)
	return { field: entry.field, label: firstText(label, entry.field) }
}

/**
 * The text a form starts from: the heading, then one line per field of the
 * row that holds a value ("Inlogdienst: Keycloak"). A list is written with
 * commas, a yes/no in words of the attachment's language. No row, or a row
 * without any of the values, answers ''.
 *
 * @param {object|null} row The visitor's own row.
 * @param {object|null} attachment What `authoredAttachment` kept.
 * @return {string} The text.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
 */
export function attachedText(row, attachment) {
	if (!isObject(row) || !attachment) {
		return ''
	}
	const words = pick(YES_NO, attachment.locale) || YES_NO.en
	const lines = attachment.fields
		.map((entry) => lineOf(entry, written(row[entry.field], words)))
		.filter(nonEmpty)
	if (lines.length === 0) {
		return ''
	}
	return [attachment.heading, ...lines].filter(nonEmpty).join('\n')
}

/**
 * @param {{label: string}} entry The field.
 * @param {string} value Its value as text.
 * @return {string} "Label: value", or '' without a value.
 */
function lineOf(entry, value) {
	return value === '' ? '' : `${entry.label}: ${value}`
}

/**
 * @param {unknown} value A field's value.
 * @param {{true: string, false: string}} words The yes/no words.
 * @return {string} The value as text, '' when it has none.
 */
function written(value, words) {
	if (typeof value === 'boolean') {
		return words[String(value)]
	}
	if (Array.isArray(value)) {
		return value
			.map((item) => written(item, words))
			.filter(nonEmpty)
			.join(', ')
	}
	return scalar(value)
}

/**
 * @param {unknown} value A field's value that is no list and no yes/no.
 * @return {string} A finite number or a text, trimmed; '' otherwise.
 */
function scalar(value) {
	if (typeof value === 'number' && Number.isFinite(value)) {
		return String(value)
	}
	return text(value).trim()
}

/**
 * The values the form starts from: the page's own, with the attached text
 * below what the page starts that field with.
 *
 * @param {object} initial The placement's `initial`.
 * @param {{text: string, into: string}} attached What `attachedText` wrote and the field it goes into.
 * @return {object} The start values.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
 */
export function withAttached(initial, attached) {
	const base = isObject(initial) ? initial : {}
	if (attached.text === '') {
		return base
	}
	const own = nonEmpty(base[attached.into]) ? `${base[attached.into]}\n\n` : ''
	return { ...base, [attached.into]: `${own}${attached.text}` }
}

/**
 * The record a form attaches: with the attachment's `next`, the one whose
 * date in that field is the first at or after the attachment's `now` (the
 * current time when it has none), or none when no record is still to come;
 * without `next`, the first record.
 *
 * @param {Array<object>|null} rows The visitor's own rows.
 * @param {{next: string, now?: number}} attachment What `authoredAttachment` kept.
 * @return {object|null} The record, or null.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-next-maintenance-window-and-can-agree-or-ask-to-move-it-req-ces-007
 */
export function attachedRow(rows, attachment) {
	const list = (Array.isArray(rows) ? rows : []).filter(isObject)
	if (list.length === 0) {
		return null
	}
	if (!nonEmpty(attachment.next)) {
		return list[0]
	}
	const upcoming = upcomingRows(list, attachment)
	return upcoming.length > 0 ? upcoming[0] : null
}

/**
 * @param {Array<object>} list The rows.
 * @param {{next: string, now?: number}} attachment The date field and the time to compare with.
 * @return {Array<object>} The rows whose date is still to come, soonest first.
 */
function upcomingRows(list, attachment) {
	const now = Number.isFinite(attachment.now) ? attachment.now : Date.now()
	return list
		.map((row) => ({ row, at: Date.parse(row[attachment.next]) }))
		.filter((entry) => Number.isFinite(entry.at) && entry.at >= now)
		.sort((a, b) => a.at - b.at)
		.map((entry) => entry.row)
}
