// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the own-record list draws (board conduction/PtDocuments 'Alle
// documenten'): the visitor's own rows of several collections, possibly of
// several apps, in one table, newest first. Each source a placement names is
// one collection with the folder its rows sit in and the fields that give a
// row its title, its note, its date and its status. The rows come from the
// shell's subject-scoped reads only (REQ-SNW-012), so a row of another
// organisation is never among them, and a source the visitor's contributions
// do not declare is skipped rather than read.

import { formatTag, textLanguage } from '../../../shared/readingLanguage.js'
import { MIJN_LANGUAGES } from '../../components/mijn/languages.js'
import { authoredLink } from '../../components/mijn/links.js'
import { renderedFact } from '../nlOwnFacts/facts.js'
import { rowId } from '../ownData.js'

/** The most rows the table shows. */
export const MAX_ROWS = 50

/**
 * A value as trimmed text when it is text, else ''.
 *
 * @param {unknown} value The value.
 * @return {string} The text.
 */
function textIn(value) {
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * A field name as a placement may write it: plain letters, digits and
 * underscores only, so a source cannot reach into a nested or computed path.
 *
 * @param {unknown} value The authored field.
 * @return {string} The field, or ''.
 */
function fieldIn(value) {
	const field = textIn(value)
	return /^[A-Za-z_][A-Za-z0-9_]*$/.test(field) ? field : ''
}

/**
 * A text in the page language: `<plural>.<lang>` when the placement wrote it,
 * else `<key>`.
 *
 * @param {object} entry The authored entry.
 * @param {string} key The key, e.g. `folder`.
 * @param {string} plural The key of its translations, e.g. `folders`.
 * @param {string} language The page language.
 * @return {string} The text.
 */
function textInLanguage(entry, key, plural, language) {
	return textIn(entry?.[plural]?.[language]) || textIn(entry?.[key])
}

/**
 * The sources a placement names, kept to what can be read and drawn: each
 * needs an app, a collection and a title field. Labels are resolved to the
 * page language here, so the widget only draws.
 *
 * @param {unknown} sources The placement's `sources` prop.
 * @param {string} [locale] The page language.
 * @return {Array<{app: string, collection: string, folder: string, title: string, prefix: string, kind: string, meta: string, amount: string, size: string, date: string, until: string, status: string, statuses: object, href: string, route: string}>} The sources.
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
 */
export function authoredSources(sources, locale = '') {
	if (!Array.isArray(sources)) {
		return []
	}
	const language = textLanguage(locale, MIJN_LANGUAGES)
	return sources.filter(isReadableSource).map((entry) => {
		const link = authoredLink(entry.href)
		return {
			app: textIn(entry.app),
			collection: textIn(entry.collection),
			folder: textInLanguage(entry, 'folder', 'folders', language),
			prefix: textInLanguage(entry, 'prefix', 'prefixes', language),
			kind: kindIn(entry.kind),
			documents: textIn(entry.documents),
			...sourceFields(entry),
			statuses: statusLabels(entry.statuses, language),
			href: link ? link.href : '',
			route: link ? link.route : '',
		}
	})
}

/** The row fields a source may name, each by the field that holds it. */
const SOURCE_FIELDS = [
	'title',
	'meta',
	'amount',
	'size',
	'download',
	'ubl',
	'share',
	'date',
	'until',
	'due',
	'description',
	'status',
	'total',
]

/**
 * The row fields an authored source names, each '' when it names none.
 *
 * @param {object} entry One authored source.
 * @return {{title: string, meta: string, amount: string, date: string, until: string, due: string, description: string, status: string}} The field names.
 */
function sourceFields(entry) {
	const fields = {}
	for (const name of SOURCE_FIELDS) {
		fields[name] = fieldIn(entry[name])
	}
	fields.openStatuses = openStatusesIn(entry.openStatuses)
	fields.totalStates = openStatusesIn(entry.totalStates)
	fields.thisYear = entry.thisYear === true
	return fields
}

/**
 * The file type a source's documents download as, shown as a short badge
 * beside each row's title (the board's "PDF").
 *
 * @param {unknown} value The authored `kind`.
 * @return {string} At most six letters or digits in capitals, empty otherwise.
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-each-document-row-names-its-file-type-req-cdo-009
 */
export function kindIn(value) {
	const kind = textIn(value).toUpperCase()
	return /^[A-Z0-9]{1,6}$/.test(kind) ? kind : ''
}

/**
 * @param {unknown} entry One authored source.
 * @return {boolean} Whether it names an app, a collection and a title field.
 */
function isReadableSource(entry) {
	return (
		Boolean(entry)
		&& typeof entry === 'object'
		&& textIn(entry.app) !== ''
		&& textIn(entry.collection) !== ''
		&& fieldIn(entry.title) !== ''
	)
}

/**
 * The status values a source calls still to pay; a row in one of them draws
 * its pay-by date in the warning tone.
 *
 * @param {unknown} value The authored `openStatuses`.
 * @return {string[]} The status values, without blanks.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-an-open-invoice
 */
function openStatusesIn(value) {
	return Array.isArray(value)
		? value.map(textIn).filter((entry) => entry !== '')
		: []
}

/**
 * @param {unknown} statuses The authored `statuses`, value to label.
 * @param {string} language The page language.
 * @return {Object<string, string>} The labels that have words, in the page language.
 */
function statusLabels(statuses, language) {
	const labels = {}
	if (!statuses || typeof statuses !== 'object') {
		return labels
	}
	for (const [value, label] of Object.entries(statuses)) {
		const text = statusText(label, language)
		if (text !== '') {
			labels[value] = text
		}
	}
	return labels
}

/**
 * @param {unknown} label One authored status label.
 * @param {string} language The page language.
 * @return {string} The words, '' when it has none.
 */
function statusText(label, language) {
	return typeof label === 'string'
		? label.trim()
		: textInLanguage(label, 'label', 'labels', language)
}

/**
 * A row's date as a time, for the order; NaN when it has none.
 *
 * @param {unknown} value The date field's value.
 * @return {number} The time.
 */
function timeOf(value) {
	if (typeof value !== 'string' || value.trim() === '') {
		return Number.NaN
	}
	return Date.parse(value)
}

/**
 * A field's value as one line of text, or '' when it is not text or a number.
 *
 * @param {unknown} value The value.
 * @return {string} The text.
 */
function lineOf(value) {
	if (typeof value === 'number' && Number.isFinite(value)) {
		return String(value)
	}
	return textIn(value)
}

/**
 * The table's rows: every source's rows, newest first, a row without a date
 * last. A row without a title is left out. A status is shown only when the
 * source names a label for its value, so a back-office state never reaches
 * the page as a raw code.
 *
 * @param {Array<object>} sources The sources `authoredSources` kept.
 * @param {object} store The rows per source, keyed `<app>:<collection>`.
 * @param {string} [locale] The page language, for the date.
 * @param {number} [limit] How many rows, at most.
 * @return {Array<{key: string, title: string, meta: string, folder: string, date: string, status: string, href: string, route: string}>} The rows.
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
 */
export function recordRows(sources, store, locale = '', limit = MAX_ROWS) {
	const rows = (Array.isArray(sources) ? sources : []).flatMap((source) =>
		sourceEntries(source, store, locale),
	)
	return rows
		.sort((a, b) => timeRank(b) - timeRank(a))
		.slice(0, rowLimit(limit))
		.map((row) => {
			const shown = { ...row }
			delete shown.time
			delete shown.worth
			return shown
		})
}

/**
 * @param {unknown} limit The wanted number of rows.
 * @return {number} How many rows to keep, at most MAX_ROWS.
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-table-may-search-its-documents-req-cdo-005
 */
export function rowLimit(limit) {
	const count = Math.trunc(Number(limit))
	return count > 0 ? Math.min(count, MAX_ROWS) : MAX_ROWS
}

/**
 * @param {object} source One source.
 * @param {object} store The rows per source, keyed `<app>:<collection>`.
 * @param {string} locale The page language.
 * @return {Array<object>} The source's entries, each with its time.
 */
function sourceEntries(source, store, locale) {
	const key = sourceKey(source)
	const objects = Array.isArray(store?.[key]) ? store[key] : []
	const entries = objects
		.map((row, index) => recordEntry(source, key, row, index, locale))
		.filter((entry) => entry !== null)
	return source.thisYear ? entriesInYear(entries, new Date().getFullYear()) : entries
}

/**
 * The entries dated in one calendar year (board conduction/PtInvoices
 * 'Facturen 2026'); an entry without a date is left out.
 *
 * @param {Array<{time: number}>} entries The entries, each with its time.
 * @param {number} year The year to keep.
 * @return {Array<{time: number}>} The entries of that year.
 * @spec openspec/changes/invoices-board-columns/specs/client-documents-overview/spec.md#requirement-a-source-may-list-only-this-years-rows-req-cdo-015
 */
export function entriesInYear(entries, year) {
	return (Array.isArray(entries) ? entries : []).filter(
		(entry) => !Number.isNaN(entry.time) && new Date(entry.time).getFullYear() === year,
	)
}

/**
 * @param {{time: number}} row A row.
 * @return {number} Its time, the oldest possible when it has none.
 */
function timeRank(row) {
	return Number.isNaN(row.time) ? -Infinity : row.time
}

/**
 * @param {object} source The source the row came from.
 * @param {string} key The source's key, `<app>:<collection>`.
 * @param {unknown} row The stored row.
 * @param {number} index Its place in the source.
 * @param {string} locale The page language.
 * @return {object|null} The table row with its time, null when it has no title.
 */
function recordEntry(source, key, row, index, locale) {
	const name = row && typeof row === 'object' ? lineOf(row[source.title]) : ''
	if (name === '') {
		return null
	}
	return {
		key: `${key}:${entryKey(row, index)}`,
		title: titleOf(source, name),
		...rowLines(source, row, locale),
		time: timeOf(dateValueOf(source, row)),
		worth: worthOf(source, row),
		...linkOf(source, row),
	}
}

/**
 * @param {object} source The source.
 * @param {object} row The stored row.
 * @return {number} The row's share of the table's total, 0 when the source names no total field, the row holds no number there, or the source lists `totalStates` and the row's status is not one of them.
 * @spec openspec/changes/invoices-board-columns/specs/client-documents-overview/spec.md#requirement-a-documents-list-may-show-its-total-as-a-chip-beside-its-heading-req-cdo-018
 */
function worthOf(source, row) {
	const states = Array.isArray(source.totalStates) ? source.totalStates : []
	if (states.length > 0 && !states.includes(textIn(row[source.status]))) {
		return 0
	}
	const value = source.total ? Number(row[source.total]) : 0
	return Number.isFinite(value) ? value : 0
}

/**
 * The sum of the total field over every row the sources list, before the
 * table's limit (board conduction/PtInvoices 'Totaal € 41.880,00 zonder btw').
 *
 * @param {Array<object>} sources The sources `authoredSources` kept.
 * @param {object} store The rows per source, keyed `<app>:<collection>`.
 * @return {number} The sum, rounded to cents.
 * @spec openspec/changes/invoices-board-columns/specs/client-documents-overview/spec.md#requirement-a-documents-list-may-show-its-total-as-a-chip-beside-its-heading-req-cdo-018
 */
export function recordTotal(sources, store) {
	const sum = (Array.isArray(sources) ? sources : []).reduce(
		(all, source) =>
			all + sourceEntries(source, store, '').reduce((part, entry) => part + entry.worth, 0),
		0,
	)
	return Math.round(sum * 100) / 100
}

/**
 * The chip beside the heading: the authored text with `{total}` written as
 * an amount in euros; '' while the total is zero, so an empty year draws no
 * chip.
 *
 * @param {unknown} chip The authored text, text or `{nl, en}`.
 * @param {{total: number, locale?: string}} sum The total and the page language.
 * @return {string} The chip's text, '' for none.
 * @spec openspec/changes/invoices-board-columns/specs/client-documents-overview/spec.md#requirement-a-documents-list-may-show-its-total-as-a-chip-beside-its-heading-req-cdo-018
 */
export function totalChip(chip, { total, locale = '' }) {
	const language = textLanguage(locale, MIJN_LANGUAGES)
	const text =
		chip && typeof chip === 'object' ? textIn(chip[language]) || textIn(chip.nl) : textIn(chip)
	if (text === '' || !(total > 0)) {
		return ''
	}
	return text.split('{total}').join(renderedFact(total, 'currency', locale))
}

/**
 * The heading with `{year}` written as the given year (board
 * conduction/PtInvoices 'Facturen 2026').
 *
 * @param {unknown} label The authored heading.
 * @param {number} year The year.
 * @return {string} The heading.
 * @spec openspec/changes/invoices-board-columns/specs/client-documents-overview/spec.md#requirement-a-documents-list-may-show-its-total-as-a-chip-beside-its-heading-req-cdo-018
 */
export function yearLabel(label, year) {
	return textIn(label).split('{year}').join(String(year))
}

/**
 * @param {object} row The stored row.
 * @param {number} index Its place in the source.
 * @return {string} The row's key within its source, unique across the papers of several rows.
 */
function entryKey(row, index) {
	const owner = row.paperOf ? `${row.paperOf}:` : ''
	return `${owner}${rowId(row) || index}`
}

/**
 * How a row opens: a plain source links to its page, a papers source
 * opens the paper through the row it hangs on.
 *
 * @param {object} source The source the row came from.
 * @param {object} row The stored row.
 * @return {{href: string, route: string, paper?: object}} The link.
 * @spec openspec/changes/archive/2026-12-27-client-documents-overview/tasks.md#task-4
 */
function linkOf(source, row) {
	if (!source.documents) {
		return { href: source.href, route: source.route }
	}
	if (!row.paperOf) {
		return { href: '', route: '' }
	}
	return {
		href: '',
		route: '',
		paper: { owner: row.paperOf, entry: { id: row.id, title: row.title } },
	}
}

/**
 * The papers of one group on the given rows, read through the portal api
 * one row at a time; null when the api cannot list documents or a read failed.
 *
 * @param {{api: object|null, collection: object, rows: Array<object>|null, group: string}} read The portal api, the collection, the visitor's own rows and the group the source names.
 * @return {Promise<Array<object>|null>} The papers.
 * @spec openspec/changes/archive/2026-12-27-client-documents-overview/tasks.md#task-4
 */
export async function readPapers({ api, collection, rows, group }) {
	if (!Array.isArray(rows) || !listsDocuments(api)) {
		return null
	}
	const answers = []
	for (const owner of rows.map(rowId).filter(Boolean)) {
		const answer = await api.fetchCollectionDocuments(collection, owner)
		if (answer === null) {
			return null
		}
		answers.push({ owner, documents: answer.documents })
	}
	return papersOf(answers, group)
}

/**
 * The portal api with its document reads kept for one page load: the first
 * read of a row's documents asks the api, every later read of the same row
 * in the same collection gets that answer, a failed read included. The
 * SLA, Privacy and Rapportages folders all read the papers of the same
 * contracts, so a client with N contracts makes N document requests, not 3N.
 *
 * @param {object|null} api The portal api.
 * @return {object|null} An api whose `fetchCollectionDocuments` reads each row once; the api itself when it cannot list documents.
 * @spec openspec/changes/client-documents-overview/tasks.md#task-4
 */
export function documentsReadOnce(api) {
	if (!listsDocuments(api)) {
		return api
	}
	const reads = new Map()
	return {
		...api,
		fetchCollectionDocuments(collection, owner) {
			if (!reads.has(collection)) {
				reads.set(collection, new Map())
			}
			const byOwner = reads.get(collection)
			if (!byOwner.has(owner)) {
				byOwner.set(
					owner,
					Promise.resolve()
						.then(() => api.fetchCollectionDocuments(collection, owner))
						.catch(() => null),
				)
			}
			return byOwner.get(owner)
		},
	}
}

/**
 * Open a paper through the row it hangs on: the collection of the source
 * the paper row came from, the contract the paper belongs to and the paper
 * itself go to the portal api's download.
 *
 * @param {{api: object|null, collections: Object<string, object>, row: {key: string, paper?: {owner: string, entry: object}}}} open The portal api, the collections per source key and the paper row.
 * @return {Promise<boolean>} Whether the download was asked.
 * @spec openspec/changes/client-documents-overview/tasks.md#task-4
 */
export async function downloadPaper({ api, collections, row }) {
	const collection = collectionOfRow(collections, row)
	if (!collection || !row.paper || !downloads(api)) {
		return false
	}
	await api.downloadCollectionDocument(
		collection,
		row.paper.owner,
		row.paper.entry,
	)
	return true
}

/**
 * @param {Object<string, object>|null} collections The collections per source key.
 * @param {{key: string}|null} row A table row.
 * @return {object|null} The collection of the source the row came from.
 */
function collectionOfRow(collections, row) {
	const key = String(row?.key || '')
	const source = Object.keys(collections || {}).find((name) =>
		key.startsWith(`${name}:`),
	)
	return source ? collections[source] : null
}

/**
 * @param {object|null} api The portal api.
 * @return {boolean} Whether it can download a row's document.
 */
function downloads(api) {
	return typeof api?.downloadCollectionDocument === 'function'
}

/**
 * @param {object|null} api The portal api.
 * @return {boolean} Whether it can list a row's documents.
 */
function listsDocuments(api) {
	return typeof api?.fetchCollectionDocuments === 'function'
}

/**
 * Where a source's rows are kept: `<app>:<collection>`, or, for a source
 * that lists the papers of its rows, `<app>:<collection>#<group>`, so the
 * contracts and their SLA papers can both be sources of one table.
 *
 * @param {{app: string, collection: string, documents?: string}} source One source.
 * @return {string} The key.
 * @spec openspec/changes/archive/2026-12-27-client-documents-overview/tasks.md#task-4
 */
export function sourceKey(source) {
	const key = `${source.app}:${source.collection}`
	return source.documents ? `${key}#${source.documents}` : key
}

/**
 * The papers of one group from the documents each row of a collection
 * lists, each marked with the row it hangs on so it can be opened again
 * through that row. A paper of another group is left out.
 *
 * @param {Array<{owner: string, documents: Array<object>}>} answers The documents per row.
 * @param {string} group The group the source names, e.g. `SLA`.
 * @return {Array<object>} The papers.
 * @spec openspec/changes/archive/2026-12-27-client-documents-overview/tasks.md#task-4
 */
export function papersOf(answers, group) {
	return (Array.isArray(answers) ? answers : []).flatMap((answer) =>
		(Array.isArray(answer?.documents) ? answer.documents : [])
			.filter(
				(paper) =>
					paper
					&& typeof paper === 'object'
					&& paper.group === group
					&& textIn(paper.id) !== '',
			)
			.map((paper) => ({ ...paper, paperOf: answer.owner })),
	)
}

/**
 * The row's lines beside its title: note, folder, amount, date or term, and status.
 *
 * @param {object} source The source the row came from.
 * @param {object} row The stored row.
 * @param {string} locale The page language, for the amount.
 * @return {{meta: string, kind: string, folder: string, amount: string, size: string, date: string, due: string, description: string, status: string}} The lines.
 * @spec openspec/changes/invoice-due-and-description/specs/client-documents-overview/spec.md#requirement-a-document-row-may-show-a-pay-by-date-and-a-description-req-cdo-012
 */
function rowLines(source, row, locale) {
	const end = dateText(untilValueOf(source, row), locale)
	return {
		meta: metaOf(source, row),
		kind: source.kind || '',
		folder: source.folder,
		amount: amountOf(source, row, locale),
		size: source.size ? formatSize(row[source.size], locale) : '',
		...fileActionsOf(source, row),
		open: isOpenRow(source, row),
		date: termText(dateText(dateValueOf(source, row), locale), end),
		...dueAndDescriptionOf(source, { row, locale }),
		status: statusWithEnd(source.statuses[statusOf(source, row)] || '', end),
	}
}

/**
 * The row's pay-by date and description, each '' when the source names none.
 *
 * @param {object} source The source.
 * @param {{row: object, locale: string}} reading The stored row and the page language.
 * @return {{due: string, description: string}} The two lines.
 * @spec openspec/changes/invoice-due-and-description/specs/client-documents-overview/spec.md#requirement-a-document-row-may-show-a-pay-by-date-and-a-description-req-cdo-012
 */
function dueAndDescriptionOf(source, reading) {
	return {
		due: dueOf(source, reading),
		dueTone: dueToneOf(source, reading.row),
		description: descriptionOf(source, reading.row),
	}
}

/**
 * @param {object} source The source.
 * @param {{row: object, locale: string}} reading The stored row and the page language.
 * @return {string} The row's pay-by date in words, '' when the source names none.
 * @spec openspec/changes/invoice-due-and-description/specs/client-documents-overview/spec.md#requirement-a-document-row-may-show-a-pay-by-date-and-a-description-req-cdo-012
 */
function dueOf(source, { row, locale }) {
	return source.due ? dateText(row[source.due], locale) : ''
}

/**
 * @param {object} source The source.
 * @param {object} row The stored row.
 * @return {string} 'warning' when the row has a pay-by date and its status is one the source calls open, else ''.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-an-open-invoice
 */
export function dueToneOf(source, row) {
	const open = Array.isArray(source.openStatuses) ? source.openStatuses : []
	const raw = statusOf(source, row)
	return source.due && lineOf(row[source.due]) !== '' && open.includes(raw)
		? 'warning'
		: ''
}

/**
 * The row's download, UBL and share addresses, each '' when it has none.
 *
 * @param {object} source The source.
 * @param {object} row The stored row.
 * @return {{download: string, ubl: string, share: string}} The addresses.
 * @spec openspec/changes/documents-size-column/specs/client-documents-overview/spec.md#requirement-a-document-row-may-download-and-share-req-cdo-011
 */
function fileActionsOf(source, row) {
	return {
		download: actionUrl(source.download, row),
		ubl: actionUrl(source.ubl, row),
		share: actionUrl(source.share, row),
	}
}

/**
 * @param {object} source The source.
 * @param {object} row The stored row.
 * @return {boolean} Whether the row's status is one the source calls open (still to pay).
 * @spec openspec/changes/open-invoice-cards/specs/client-documents-overview/spec.md#requirement-a-placement-may-show-each-open-row-as-a-card-req-cdo-015
 */
function isOpenRow(source, row) {
	const open = Array.isArray(source.openStatuses) ? source.openStatuses : []
	return open.length > 0 && open.includes(statusOf(source, row))
}

/**
 * The rows a card display shows: only those whose status the source calls
 * open, so a paid invoice never gets a card (board conduction/PtDocuments).
 *
 * @param {Array<{open?: boolean}>} rows The rows `recordRows` made.
 * @return {Array<object>} The open rows, in the order given.
 * @spec openspec/changes/open-invoice-cards/specs/client-documents-overview/spec.md#requirement-a-placement-may-show-each-open-row-as-a-card-req-cdo-015
 */
export function openRows(rows) {
	return Array.isArray(rows) ? rows.filter((row) => row.open === true) : []
}

/**
 * The displays a placement may choose: the table, or one card per open row.
 *
 * @param {unknown} value The authored `display`.
 * @return {'table'|'open-cards'} The display, the table when unknown.
 * @spec openspec/changes/open-invoice-cards/specs/client-documents-overview/spec.md#requirement-a-placement-may-show-each-open-row-as-a-card-req-cdo-015
 */
export function displayIn(value) {
	return value === 'open-cards' ? 'open-cards' : 'table'
}

/**
 * @param {object} source The source.
 * @param {object} row The stored row.
 * @return {string} The row's description, '' when the source names none.
 * @spec openspec/changes/invoice-due-and-description/specs/client-documents-overview/spec.md#requirement-a-document-row-may-show-a-pay-by-date-and-a-description-req-cdo-012
 */
function descriptionOf(source, row) {
	return source.description ? lineOf(row[source.description]) : ''
}

/**
 * A status label may name the row's end date as `{until}` ('Eindigt
 * {until}'), as board conduction/PtContracts words an ending contract.
 *
 * @param {string} label The status label in the page language.
 * @param {string} end The row's end date in words, '' when it has none.
 * @return {string} The label with the end date, or without the placeholder when there is no end.
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
 */
export function statusWithEnd(label, end) {
	if (!label.includes('{until}')) {
		return label
	}
	return end === ''
		? label.replace(/\s*\{until\}/g, '').trim()
		: label.replace(/\{until\}/g, end)
}

/**
 * @param {object} source The source.
 * @param {object} row The stored row.
 * @param {string} locale The page language.
 * @return {string} The row's amount in euros, '' when the source has no amount field or the row no amount.
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-table-counts-its-documents-and-an-empty-table-offers-a-way-on-req-cdo-003
 */
function amountOf(source, row, locale) {
	const value = source.amount ? row[source.amount] : ''
	return value === '' || value === null || value === undefined
		? ''
		: renderedFact(value, 'currency', locale)
}

/**
 * A file size as the board's GROOTTE column writes it: a number of bytes in
 * KB or MB with one decimal in the page language ("1,2 MB"), text as it is.
 *
 * @param {unknown} value The size field's value, in bytes or as words.
 * @param {string} locale The page language.
 * @return {string} The size, '' when there is none.
 * @spec openspec/changes/documents-size-column/specs/client-documents-overview/spec.md#requirement-a-document-row-may-show-its-size-req-cdo-010
 */
export function formatSize(value, locale = '') {
	const words = sizeWords(value)
	if (words !== '') {
		return words
	}
	const bytes = sizeBytes(value)
	return bytes === null ? '' : sizeText(bytes, locale)
}

/** The size units, largest first; the last one takes everything below a KB. */
const SIZE_UNITS = [
	['GB', 1024 ** 3],
	['MB', 1024 ** 2],
	['KB', 1024],
	['B', 1],
]

/**
 * @param {unknown} value The size field's value.
 * @return {string} The value as words when it is text that is not a number, else ''.
 */
function sizeWords(value) {
	const text = typeof value === 'string' ? value.trim() : ''
	return text !== '' && Number.isNaN(Number(text)) ? text : ''
}

/**
 * @param {unknown} value The size field's value.
 * @return {number|null} The bytes, null when the value is not a size.
 */
function sizeBytes(value) {
	const bytes = value === '' || value === null ? Number.NaN : Number(value)
	return Number.isFinite(bytes) && bytes >= 0 ? bytes : null
}

/**
 * @param {number} bytes The size in bytes.
 * @param {string} locale The page language.
 * @return {string} The size as "1,2 MB".
 */
function sizeText(bytes, locale) {
	const [unit, step] =
		SIZE_UNITS.find(([, least]) => bytes >= least) || SIZE_UNITS[3]
	const number = new Intl.NumberFormat(formatTag(locale, MIJN_LANGUAGES), {
		maximumFractionDigits: step === 1 ? 0 : 1,
	}).format(bytes / step)
	return `${number} ${unit}`
}

/**
 * The address a row's download or share action opens: the field's value when
 * it is a link on this site or an https address, '' otherwise.
 *
 * @param {string} field The source's field name, '' when it names none.
 * @param {object} row The stored row.
 * @return {string} The address, '' when the row has none.
 * @spec openspec/changes/documents-size-column/specs/client-documents-overview/spec.md#requirement-a-document-row-may-download-and-share-req-cdo-011
 */
export function actionUrl(field, row) {
	const value = field ? row?.[field] : ''
	return typeof value === 'string' && isActionAddress(value.trim())
		? value.trim()
		: ''
}

/**
 * @param {string} url A trimmed address.
 * @return {boolean} True for an https address or a path on this site.
 */
function isActionAddress(url) {
	// A browser reads a slash and a backslash like two slashes (another host), so that is refused too.
	const onSite = url.startsWith('/') && !'/\\'.includes(url.charAt(1) || 'x')
	return onSite || url.startsWith('https://')
}

/**
 * Whether any row can be downloaded or shared, so the table only draws the
 * actions column when it has an action to show.
 *
 * @param {Array<{download: string, share: string, paper?: object}>} rows The rows `recordRows` made.
 * @return {boolean} True when a row has a download or a share address, or is a paper that downloads through the portal.
 * @spec openspec/changes/documents-size-column/specs/client-documents-overview/spec.md#requirement-a-document-row-may-download-and-share-req-cdo-011
 */
export function hasActions(rows) {
	return (
		Array.isArray(rows)
		&& rows.some((row) => row.download || row.ubl || row.share || row.paper)
	)
}

/**
 * Whether any row has a size, so the table only draws that column when it
 * says something.
 *
 * @param {Array<{size: string}>} rows The rows `recordRows` made.
 * @return {boolean} True when a row has a size.
 * @spec openspec/changes/documents-size-column/specs/client-documents-overview/spec.md#requirement-a-document-row-may-show-its-size-req-cdo-010
 */
export function hasSizes(rows) {
	return Array.isArray(rows) && rows.some((row) => row.size !== '')
}

/**
 * Whether any row has a pay-by date, so the table only draws that column
 * when it says something.
 *
 * @param {Array<{due: string}>} rows The rows `recordRows` made.
 * @return {boolean} True when a row has a pay-by date.
 * @spec openspec/changes/invoice-due-and-description/specs/client-documents-overview/spec.md#requirement-a-document-row-may-show-a-pay-by-date-and-a-description-req-cdo-012
 */
export function hasDueDates(rows) {
	return Array.isArray(rows) && rows.some((row) => !!row.due)
}

/**
 * Whether any row has a description, so the table only draws that column
 * when it says something.
 *
 * @param {Array<{description: string}>} rows The rows `recordRows` made.
 * @return {boolean} True when a row has a description.
 * @spec openspec/changes/invoice-due-and-description/specs/client-documents-overview/spec.md#requirement-a-document-row-may-show-a-pay-by-date-and-a-description-req-cdo-012
 */
export function hasDescriptions(rows) {
	return Array.isArray(rows) && rows.some((row) => !!row.description)
}

/**
 * Whether any row has an amount, so the table only draws that column when
 * it says something.
 *
 * @param {Array<{amount: string}>} rows The rows `recordRows` made.
 * @return {boolean} True when a row has an amount.
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-table-counts-its-documents-and-an-empty-table-offers-a-way-on-req-cdo-003
 */
export function hasAmounts(rows) {
	return Array.isArray(rows) && rows.some((row) => row.amount !== '')
}

/**
 * @param {unknown} dateValue The date field's value.
 * @param {string} locale The page language.
 * @return {string} The date in words, '' when there is none.
 */
function dateText(dateValue, locale) {
	return typeof dateValue === 'string' && dateValue.trim() !== ''
		? renderedFact(dateValue, 'date', locale)
		: ''
}

/**
 * The date cell of a row whose source names an end field: its term, start to
 * end, as the board's contract list shows it ('1 jan 2026 – 31 dec 2026').
 *
 * @param {string} start The start date in words, '' when there is none.
 * @param {string} end The end date in words, '' when there is none.
 * @return {string} The start alone, the term, or '' when neither has words.
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-every-document-the-client-has-in-one-table-req-cdo-001
 */
export function termText(start, end) {
	if (end === '') {
		return start
	}
	return start === '' ? `– ${end}` : `${start} – ${end}`
}

/**
 * @param {object} source The source.
 * @param {object} row The stored row.
 * @return {unknown} The row's end field, '' when the source has none.
 */
function untilValueOf(source, row) {
	return source.until ? row[source.until] : ''
}

/**
 * @param {object} source The source.
 * @param {string} name The row's title text.
 * @return {string} The title with the source's prefix in front.
 */
function titleOf(source, name) {
	return source.prefix ? `${source.prefix} ${name}` : name
}

/**
 * @param {object} source The source.
 * @param {object} row The stored row.
 * @return {unknown} The row's date field, '' when the source has none.
 */
function dateValueOf(source, row) {
	return source.date ? row[source.date] : ''
}

/**
 * @param {object} source The source.
 * @param {object} row The stored row.
 * @return {string} The row's meta line, '' when the source has no meta field.
 */
function metaOf(source, row) {
	return source.meta ? lineOf(row[source.meta]) : ''
}

/**
 * @param {object} source The source.
 * @param {object} row The stored row.
 * @return {string} The row's status value, '' when the source has no status field.
 */
function statusOf(source, row) {
	return source.status ? lineOf(row[source.status]) : ''
}

/**
 * How many rows the sources hold in all, before the table's limit: the
 * number the board's line under the heading counts ('38 documenten,
 * nieuwste eerst'). A row without a title is not counted, as it is not drawn.
 *
 * @param {Array<object>} sources The sources `authoredSources` kept.
 * @param {object} store The rows per source, keyed `<app>:<collection>`.
 * @return {number} The count.
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-table-counts-its-documents-and-an-empty-table-offers-a-way-on-req-cdo-003
 */
export function recordCount(sources, store) {
	return (Array.isArray(sources) ? sources : []).reduce(
		(sum, source) => sum + sourceEntries(source, store, '').length,
		0,
	)
}

/**
 * The line under the heading. A line with `{count}` in it counts the rows
 * ('{count} documenten, nieuwste eerst'); it is left out while there is
 * nothing to count, so an empty table never says '0 documenten'.
 *
 * @param {unknown} lede The authored line.
 * @param {number} count The number of rows.
 * @return {string} The line to show, '' for none.
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-table-counts-its-documents-and-an-empty-table-offers-a-way-on-req-cdo-003
 */
export function countedLede(lede, count) {
	const text = textIn(lede)
	if (!text.includes('{count}')) {
		return text
	}
	return count > 0 ? text.split('{count}').join(String(count)) : ''
}

/**
 * What an empty table says and offers, as the board draws an empty card: a
 * calm sentence and, when the placement names one, an action that goes on
 * from there (`emptyAction: {label, labels?, href}`, e.g. ask for a document
 * through a ticket). Without an authored sentence the widget keeps its own.
 *
 * @param {unknown} empty The authored sentence, text or `{nl, en}`.
 * @param {unknown} action The authored action.
 * @param {string} [locale] The page language.
 * @return {{text: string, action: {label: string, href: string, route: string}|null}} The empty state.
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-table-counts-its-documents-and-an-empty-table-offers-a-way-on-req-cdo-003
 */
export function emptyState(empty, action, locale = '') {
	const language = textLanguage(locale, MIJN_LANGUAGES)
	const text =
		empty && typeof empty === 'object'
			? textIn(empty[language]) || textIn(empty.nl)
			: textIn(empty)
	return { text, action: emptyAction(action, language) }
}

/**
 * @param {{label: string, labels?: unknown}} heading The authored heading: Dutch `label`, and `labels` per page language (`{en: 'To sign'}`).
 * @param {string} [locale] The page language.
 * @return {string} The heading in the page language, `label` when that language has none.
 * @spec openspec/changes/own-record-list-heading-language/specs/client-documents-overview/spec.md#requirement-the-own-record-list-heading-follows-the-page-language
 */
export function headingIn({ label, labels }, locale = '') {
	const language = textLanguage(locale, MIJN_LANGUAGES)
	const own = labels && typeof labels === 'object' ? textIn(labels[language]) : ''
	return own || label
}

/**
 * @param {unknown} action The authored action.
 * @param {string} language The page language.
 * @return {{label: string, href: string, route: string}|null} The action, null without a label or a safe link.
 */
function emptyAction(action, language) {
	if (!action || typeof action !== 'object') {
		return null
	}
	const label = textInLanguage(action, 'label', 'labels', language)
	const link = authoredLink(action.href)
	return label !== '' && link
		? { label, href: link.href, route: link.route }
		: null
}

/**
 * The rows whose title, note, folder or status holds every word of a search,
 * ignoring case and accents (board conduction/PtDocuments: "Zoek in
 * documenten" over the table). An empty search keeps them all, in order.
 *
 * @param {Array<{title?: string, meta?: string, folder?: string, status?: string}>} rows The table's rows.
 * @param {unknown} query What the visitor typed.
 * @return {Array<object>} The rows that match.
 * @spec openspec/specs/client-documents-overview/spec.md#requirement-the-table-may-search-its-documents-req-cdo-005
 */
export function rowsMatching(rows, query) {
	const list = Array.isArray(rows) ? rows : []
	const words = foldedText(query).split(/\s+/).filter(Boolean)
	if (words.length === 0) {
		return list
	}
	return list.filter((row) => {
		const haystack = foldedText(
			[row?.title, row?.meta, row?.description, row?.folder, row?.status].join(
				' ',
			),
		)
		return words.every((word) => haystack.includes(word))
	})
}

/**
 * A text in lower case without accents, so "Overeenkomst" is found by "overeenkomst".
 *
 * @param {unknown} text The text.
 * @return {string} The folded text.
 */
function foldedText(text) {
	return (typeof text === 'string' ? text : '')
		.normalize('NFD')
		.replace(/[\u0300-\u036f]/g, '')
		.toLowerCase()
		.trim()
}

/**
 * @param {object} entry A document entry: `{title, mimeType?}`.
 * @param {{mimes: Array<string>, extension: string}} kind The mime types and the file extension of one kind of file.
 * @return {boolean} Whether the entry is of that kind, by mime type or else by file name.
 */
function isOfKind(entry, kind) {
	const type = String(entry?.mimeType || '').toLowerCase()
	if (type !== '') {
		return kind.mimes.includes(type) || type.endsWith(`+${kind.extension}`)
	}
	return String(entry?.title || '')
		.toLowerCase()
		.endsWith(`.${kind.extension}`)
}

const PDF_FILE = { mimes: ['application/pdf'], extension: 'pdf' }

const UBL_FILE = { mimes: ['application/xml', 'text/xml'], extension: 'xml' }

/**
 * The invoice pdf and the UBL file among one row's released documents: the
 * first pdf and the first XML entry, by mime type or else by file name.
 *
 * @param {Array<object>|null} documents The row's documents: `{id, title, mimeType?}`.
 * @return {{pdf: object|null, ubl: object|null}} The two entries, null when the row has none.
 * @spec openspec/changes/open-invoice-card-files/specs/client-documents-overview/spec.md#requirement-an-open-card-opens-its-released-pdf-and-ubl-file-req-cdo-016
 */
export function cardFilesOf(documents) {
	const list = Array.isArray(documents) ? documents : []
	return {
		pdf: list.find((entry) => isOfKind(entry, PDF_FILE)) || null,
		ubl: list.find((entry) => isOfKind(entry, UBL_FILE)) || null,
	}
}

/**
 * The owner id of a table row: its key without the source prefix.
 *
 * @param {Object<string, object>|null} collections The collections per source key.
 * @param {{key: string}} row A table row.
 * @return {string} The owner id, '' when the row's source is unknown.
 */
function ownerOfRow(collections, row) {
	const key = String(row?.key || '')
	const source = Object.keys(collections || {}).find((name) =>
		key.startsWith(`${name}:`),
	)
	return source ? key.slice(source.length + 1) : ''
}

/**
 * The released pdf and UBL file of each card row, read through the portal
 * api once per row; a row whose read fails, or an api that cannot list
 * documents, gets no files.
 *
 * @param {{api: object|null, collections: Object<string, object>, rows: Array<{key: string}>}} read The portal api, the collections per source key and the card rows.
 * @return {Promise<Object<string, {pdf: object|null, ubl: object|null}>>} The files per row key.
 * @spec openspec/changes/open-invoice-card-files/specs/client-documents-overview/spec.md#requirement-an-open-card-opens-its-released-pdf-and-ubl-file-req-cdo-016
 */
export async function readCardFiles({ api, collections, rows }) {
	const files = {}
	if (!listsDocuments(api) || !Array.isArray(rows)) {
		return files
	}
	const reads = await Promise.all(
		rows.map((row) => readRowFiles({ api, collections }, row)),
	)
	rows.forEach((row, index) => {
		if (reads[index] !== null) {
			files[row.key] = reads[index]
		}
	})
	return files
}

/**
 * One card row's released pdf and UBL file; no files when the read fails.
 *
 * @param {{api: object, collections: Object<string, object>}} read The portal api and the collections per source key.
 * @param {{key: string}} row A card row.
 * @return {Promise<{pdf: object|null, ubl: object|null}|null>} The files, null when the row's source is unknown.
 */
async function readRowFiles({ api, collections }, row) {
	const collection = collectionOfRow(collections, row)
	const owner = ownerOfRow(collections, row)
	if (!collection || owner === '') {
		return null
	}
	const answer = await Promise.resolve()
		.then(() => api.fetchCollectionDocuments(collection, owner))
		.catch(() => null)
	return cardFilesOf(answer?.documents)
}

/**
 * Open one of a card's files through the portal api's download, which sends
 * the bearer; a plain link would not.
 *
 * @param {{api: object|null, collections: Object<string, object>, row: {key: string}, entry: object|null}} open The portal api, the collections per source key, the card row and the file entry.
 * @return {Promise<boolean>} Whether the download was asked.
 * @spec openspec/changes/open-invoice-card-files/specs/client-documents-overview/spec.md#requirement-an-open-card-opens-its-released-pdf-and-ubl-file-req-cdo-016
 */
export async function downloadCardFile({ api, collections, row, entry }) {
	const collection = collectionOfRow(collections, row)
	const owner = ownerOfRow(collections, row)
	if (!collection || owner === '' || !entry || !downloads(api)) {
		return false
	}
	await api.downloadCollectionDocument(collection, owner, {
		id: entry.id,
		title: entry.title,
	})
	return true
}
