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
 * The attachment a placement names, kept to what can be read: an app and a
 * collection, the fields to copy (each a field name, or `{field, label,
 * labels}`) and the form field the text goes into (`into`, default
 * `description`). Anything else answers null.
 *
 * @param {unknown} attach The placement's `attach` prop.
 * @param {string} [locale] The page language, for `labels` and `headings`.
 * @return {{app: string, collection: string, into: string, heading: string, fields: Array<{field: string, label: string}>}|null} The attachment.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
 */
export function authoredAttachment(attach, locale = '') {
	if (!attach || typeof attach !== 'object') {
		return null
	}
	const { app, collection } = attach
	if (
		typeof app !== 'string'
		|| app === ''
		|| typeof collection !== 'string'
		|| collection === ''
	) {
		return null
	}
	const fields = (Array.isArray(attach.fields) ? attach.fields : [])
		.map((entry) => authoredField(entry, locale))
		.filter(Boolean)
	if (fields.length === 0) {
		return null
	}
	const into =
		typeof attach.into === 'string' && attach.into !== ''
			? attach.into
			: 'description'
	return {
		app,
		collection,
		into,
		heading: inLanguage(attach.heading, attach.headings, locale),
		fields,
	}
}

/**
 * @param {unknown} entry A field name or `{field, label, labels}`.
 * @param {string} locale The page language.
 * @return {{field: string, label: string}|null} The field, or null.
 */
function authoredField(entry, locale) {
	if (typeof entry === 'string' && entry !== '') {
		return { field: entry, label: entry }
	}
	if (
		!entry
		|| typeof entry !== 'object'
		|| typeof entry.field !== 'string'
		|| entry.field === ''
	) {
		return null
	}
	return {
		field: entry.field,
		label: inLanguage(entry.label, entry.labels, locale) || entry.field,
	}
}

/**
 * @param {unknown} text The default text.
 * @param {unknown} byLanguage The texts per language.
 * @param {string} locale The page language.
 * @return {string} The text in the page language, else the default, else ''.
 */
function inLanguage(text, byLanguage, locale) {
	const own =
		byLanguage && typeof byLanguage === 'object' ? byLanguage[locale] : undefined
	if (typeof own === 'string' && own !== '') {
		return own
	}
	return typeof text === 'string' ? text : ''
}

/**
 * The text a form starts from: the heading, then one line per field of the
 * row that holds a value ("Inlogdienst: Keycloak"). A list is written with
 * commas, a yes/no in words. No row, or a row without any of the values,
 * answers ''.
 *
 * @param {object|null} row The visitor's own row.
 * @param {object|null} attachment What `authoredAttachment` kept.
 * @param {string} [locale] The page language, for yes/no.
 * @return {string} The text.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
 */
export function attachedText(row, attachment, locale = '') {
	if (!row || typeof row !== 'object' || !attachment) {
		return ''
	}
	const words = YES_NO[locale] || YES_NO.en
	const lines = []
	for (const { field, label } of attachment.fields) {
		const value = written(row[field], words)
		if (value !== '') {
			lines.push(`${label}: ${value}`)
		}
	}
	if (lines.length === 0) {
		return ''
	}
	return [attachment.heading, ...lines].filter((line) => line !== '').join('\n')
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
			.filter((item) => item !== '')
			.join(', ')
	}
	if (typeof value === 'number' && Number.isFinite(value)) {
		return String(value)
	}
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * The values the form starts from: the page's own, with the attached text
 * below what the page starts that field with.
 *
 * @param {object} initial The placement's `initial`.
 * @param {string} text What `attachedText` wrote.
 * @param {string} into The form field the text goes into.
 * @return {object} The start values.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
 */
export function withAttached(initial, text, into = 'description') {
	const base = initial && typeof initial === 'object' ? initial : {}
	if (text === '') {
		return base
	}
	const own =
		typeof base[into] === 'string' && base[into] !== ''
			? `${base[into]}\n\n`
			: ''
	return { ...base, [into]: `${own}${text}` }
}
