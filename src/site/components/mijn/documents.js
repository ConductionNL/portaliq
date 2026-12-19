// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The plain logic of the file items and the contact timeline: a document's
// type and size in words ("PDF, 84 kB"), who added it and when ("Van het
// waterschap, 2 oktober 2026"), and a moment in words for the timeline. No
// Vue, so tests/mijn-documents.spec.mjs runs it as node.
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005

import { formatTag, textLanguage } from '../../../shared/readingLanguage.js'
import { meetsRowWhen } from '../../../shared/rowAction.js'
import { MIJN_LANGUAGES as CARRIED } from './languages.js'
import { organisationKind } from './organisationKind.js'

/** File types a resident recognises by name, by media type. */
const TYPES = {
	'application/pdf': 'PDF',
	'application/msword': 'Word',
	'application/vnd.openxmlformats-officedocument.wordprocessingml.document':
		'Word',
	'application/vnd.oasis.opendocument.text': 'ODT',
	'application/vnd.ms-excel': 'Excel',
	'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': 'Excel',
	'image/jpeg': 'JPG',
	'image/png': 'PNG',
	'text/plain': 'TXT',
}

/**
 * The page language: one the mijn words carry (`nl`, `en`, `fr`, `de`),
 * English for any other.
 *
 * @param {string} [locale] The locale handed in.
 * @return {string}
 */
function language(locale) {
	return textLanguage(locale, CARRIED)
}

/**
 * A document's type as a resident names it: from its media type, else its
 * file extension in capitals, else ''.
 *
 * @param {object} entry The document (`mimeType?`, `title`).
 * @return {string}
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
 */
export function fileType(entry) {
	const known = TYPES[String(entry?.mimeType || '').toLowerCase()]
	if (known) {
		return known
	}
	const match = /\.([A-Za-z0-9]{2,5})$/.exec(nameOf(entry))
	return match ? match[1].toUpperCase() : ''
}

/**
 * @param {object} entry The document.
 * @return {string} Its title, else its name, '' without either.
 */
function nameOf(entry) {
	return String(entry?.title || entry?.name || '')
}

/**
 * A size in words: "84 kB", "1,2 MB" (the decimal mark of the page language).
 *
 * @param {number} bytes The size.
 * @param {string} [locale] The page language.
 * @return {string} The words, or '' without a size.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
 */
export function sizeInWords(bytes, locale = 'nl') {
	const size = Number(bytes)
	if (!Number.isFinite(size) || size <= 0) {
		return ''
	}
	if (size < 1024 * 1024) {
		return `${Math.max(1, Math.round(size / 1024))} kB`
	}
	const mb = (size / (1024 * 1024)).toFixed(1)
	return `${language(locale) === 'en' ? mb : mb.replace('.', ',')} MB`
}

/**
 * A day in words with its year: "2 oktober 2026".
 *
 * @param {string} value An ISO date.
 * @param {string} [locale] The page language.
 * @return {string} The words, or '' for no date.
 */
export function fullDay(value, locale = 'nl') {
	const date = value ? new Date(value) : null
	if (!date || Number.isNaN(date.getTime())) {
		return ''
	}
	return date.toLocaleDateString(formatTag(language(locale), CARRIED), {
		day: 'numeric',
		month: 'long',
		year: 'numeric',
	})
}

/**
 * A moment in words: "2 oktober 2026 om 14.20 uur"; a date without a time
 * reads as the day only.
 *
 * @param {string} value An ISO date or date-time.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} [locale] The page language.
 * @return {string}
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
 */
export function momentInWords(value, tr, locale = 'nl') {
	const day = fullDay(value, locale)
	if (!day || !/T\d{2}:\d{2}/.test(String(value))) {
		return day
	}
	const lang = language(locale)
	const time = new Date(value)
		.toLocaleTimeString(formatTag(lang, CARRIED), {
			hour: '2-digit',
			minute: '2-digit',
		})
		.replace(':', lang === 'nl' ? '.' : ':')
	return tr('{date} at {time}', { date: day, time })
}

/**
 * @param {object} entry The document.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} locale The page language.
 * @param {string} kind The portal's organisation type label.
 * @return {string} "From you", or "From <the organisation>".
 */
function fromWords(entry, tr, locale, kind) {
	return entry?.kind === 'yours'
		? tr('From you')
		: tr('From {organisation}', {
				organisation: organisationKind(kind, locale),
			})
}

/**
 * The line under a document's name: who added it and when, then its type
 * and size. "Van het waterschap, 2 oktober 2026. PDF, 84 kB".
 *
 * @param {object} entry The document (`kind`, `date?`, `mimeType?`, `size?`, `title`).
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} [locale] The page language.
 * @param {string} [kind] The portal's organisation type label; none reads "de organisatie".
 * @return {string}
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-portal-names-its-organisation-type-from-tooi-req-pia-003
 */
export function fileLine(entry, tr, locale = 'nl', kind = '') {
	const from = fromWords(entry, tr, locale, kind)
	const day = fullDay(entry?.date, locale)
	const who = day ? `${from}, ${day}` : from
	const facts = [fileType(entry), sizeInWords(entry?.size, locale)]
		.filter(Boolean)
		.join(', ')
	return facts ? `${who}. ${facts}` : `${who}.`
}

/**
 * @param {object} entry The document.
 * @param {string} field The row field the block groups by.
 * @return {string} The field's text or number as a heading, '' without one.
 */
function headingOf(entry, field) {
	const raw = entry?.[field]
	return typeof raw === 'string' || typeof raw === 'number'
		? String(raw).trim()
		: ''
}

/**
 * The documents under one heading per distinct value of a row field, in the
 * order the provider returned them. Rows without a value come first-seen too,
 * under no heading.
 *
 * @param {Array<object>} entries The documents.
 * @param {string} field The row field the block groups by; empty for one group.
 * @return {Array<{heading: string, entries: Array<object>}>} The groups.
 * @spec openspec/changes/archive/2026-11-29-documents-grouped-per-record/tasks.md#task-2
 */
export function groupDocuments(entries, field) {
	const list = Array.isArray(entries) ? entries : []
	if (!field || typeof field !== 'string') {
		return list.length > 0 ? [{ heading: '', entries: list }] : []
	}
	return groupByHeading(list, field)
}

/**
 * @param {Array<object>} list The documents.
 * @param {string} field The row field the block groups by.
 * @return {Array<{heading: string, entries: Array<object>}>} One group per heading, first seen first.
 */
function groupByHeading(list, field) {
	const groups = []
	const byHeading = new Map()
	for (const entry of list) {
		const heading = headingOf(entry, field)
		if (!byHeading.has(heading)) {
			const group = { heading, entries: [] }
			byHeading.set(heading, group)
			groups.push(group)
		}
		byHeading.get(heading).entries.push(entry)
	}
	return groups
}

/**
 * The badge state of a document's `status` pill.
 *
 * @param {object} entry The document.
 * @return {string} success, warning, error or neutral.
 * @spec openspec/changes/archive/2026-11-29-documents-grouped-per-record/tasks.md#task-2
 */
export function statusState(entry) {
	const tone = String(entry?.statusTone || '').toLowerCase()
	return ['success', 'warning', 'error'].includes(tone) ? tone : 'neutral'
}

/**
 * The line under a paper that is not a case's: its day and its type and
 * size, "2 oktober 2026 · PDF, 84 kB". No sender: the school is not the
 * municipality, and the group heading already says whose it is.
 *
 * @param {object} entry The document (`date?`, `mimeType?`, `size?`, `title`).
 * @param {string} [locale] The page language.
 * @return {string}
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-documents-block-for-each-record-shows-one-group-per-record
 */
export function paperLine(entry, locale = 'nl') {
	const facts = [fileType(entry), sizeInWords(entry?.size, locale)]
		.filter(Boolean)
		.join(', ')
	return [fullDay(entry?.date, locale), facts].filter(Boolean).join(' · ')
}

/**
 * The block one record of an each-record documents block draws: headed by
 * the row's title fields (else the block's label) and, beside it, the row's
 * subtitle fields (else the block's subtitle).
 *
 * @param {object} block The normalised documents block.
 * @param {object} row One row of its collection.
 * @return {object} The block for that row.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-documents-block-for-each-record-shows-one-group-per-record
 */
export function eachRecordBlock(block, row) {
	const words = (fields) =>
		(Array.isArray(fields) ? fields : [])
			.map((field) => row?.[field])
			.filter((value) => typeof value === 'string' && value.trim() !== '')
			.join(' ')
	return {
		...block,
		label: words(block?.titleFields) || block?.label || '',
		subtitle: words(block?.subtitleFields) || block?.subtitle || '',
	}
}

/**
 * The rows a `together` documents block reads: every row of its collection,
 * or with `rowWhen` only those whose field holds one of the listed values
 * (the proofs of the paid invoices, board zuidwaard/PtInvoices).
 *
 * @param {object} block The normalised documents block.
 * @param {Array<object>} rows The collection's rows.
 * @return {Array<object>} The rows whose papers the card lists.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-each-record-documents-block-may-gather-the-papers-of-some-records-in-one-card
 */
export function togetherRows(block, rows) {
	const list = Array.isArray(rows) ? rows : []
	return block?.rowWhen
		? list.filter((row) => meetsRowWhen(block.rowWhen, row))
		: list
}

/**
 * A row's id: `id`, else `uuid`, else `@self.id`, else ''.
 *
 * @param {object} row A row.
 * @return {string}
 */
export function idOfRow(row) {
	return String(row?.id || row?.uuid || row?.['@self']?.id || '')
}

/**
 * The papers of several records as one list, in the records' order, each
 * marked with its record (`_record`) so it opens through that record's
 * route; null when any read failed.
 *
 * @param {Array<string>} ids The records' ids.
 * @param {Array<object|null>|null} answers Each record's answer (`documents`).
 * @return {Array<object>|null}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-each-record-documents-block-may-gather-the-papers-of-some-records-in-one-card
 */
export function mergeRecordDocuments(ids, answers) {
	if (!Array.isArray(answers) || answers.length !== ids.length) {
		return null
	}
	if (answers.some((answer) => !answer || !Array.isArray(answer.documents))) {
		return null
	}
	return answers.flatMap((answer, i) =>
		answer.documents.map((entry) => ({ ...entry, _record: ids[i] })),
	)
}
