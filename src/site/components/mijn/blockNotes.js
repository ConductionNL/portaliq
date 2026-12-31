// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The portal's own note under a block an app contributes (`blockNotes`): an
// offer, a contract, a phone number, in the portal's words, so the app's
// page stays generic. Plain functions without Vue, so node tests them.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block

import { formatTag } from '../../../shared/readingLanguage.js'
import { rawLogOf } from './handoverLog.js'

/** The ways a note's lines draw as rows. */
const ROW_DISPLAYS = new Set(['rows', 'cards'])

/** An in-site path: one leading slash, no spaces. */
const IN_SITE = /^\/(?!\/)\S*$/

/** The ways a note's lines may draw besides plain lines. */
const DISPLAYS = ['rows', 'cards', 'terms', 'person', 'widget']

/** The name of a call to action of the page a note's button may open. */
const ACTION = /^[A-Za-z][A-Za-z0-9_]{0,63}$/

/** The placeholders a note fills without a record: the person, whom they act for and where they live. */
const VIEWER_VALUES = ['viewer', 'mandates', 'address']

/**
 * A note's link written as `link: {label, route}`, or an empty object.
 *
 * @param {object} note The note.
 * @return {{label?: string, route?: string}} The link.
 */
function linkOf(note) {
	return note.link && typeof note.link === 'object' && !Array.isArray(note.link)
		? note.link
		: {}
}

/**
 * @param {object} note The note.
 * @param {string} lang The page language.
 * @return {object} The note's own words for the language, else for its region-less language, else {}.
 */
function ownWords(note, lang) {
	const all =
		note.translations && typeof note.translations === 'object'
			? note.translations
			: {}
	return all[lang] || all[lang.split('-')[0]] || {}
}

/**
 * The words of a note in the page language: `translations[locale]` (or its
 * language, `en` for `en-GB`) wins per word over the note's own.
 *
 * @param {object} note The note.
 * @param {string} locale The page language.
 * @return {{title: string, text: string, label: string}} The words.
 */
function wordsIn(note, locale) {
	const own = ownWords(note, String(locale || ''))
	const pick = (key) => String(own[key] || note[key] || '').trim()
	// A link may also be written as `link: {label, route}`, as the site files do.
	const link = linkOf(note)
	return {
		title: pick('title'),
		text: pick('text'),
		label: pick('label') || String(link.label || '').trim(),
		figure: pick('figure'),
		figureNote: pick('figureNote'),
		emptyText: pick('emptyText'),
	}
}

/**
 * The portal's note under one block, in the page language:
 * `{title, text, label, route}`, or null when the portal places none there.
 * A note names its block by `collection`, and by `app` when it says which
 * app contributes it; the first matching note wins. A link without a label
 * or an in-site route is left out (label and route are then '').
 *
 * @param {Array<object>|null} notes The portal's `blockNotes`.
 * @param {{app?: string, collection?: string, type?: string}} where The block's app, collection id and type.
 * @param {string} locale The page language.
 * @return {{title: string, text: string, label: string, route: string}|null} The note.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block
 */
export function blockNoteFor(notes, where, locale) {
	const collection = String(where?.collection || '')
	if (!canMatch(notes, collection)) {
		return null
	}
	const note = notes.find((candidate) => isBlockNote(candidate, where))
	return noteIn(note, locale)
}

/**
 * Whether a note under a block stands above it instead (`at: top`, board
 * commonground/PtCredentials: the summary line over the list). Without `at`
 * it stands under its block, where every block note stood before.
 *
 * @param {object|null} note A note from {@link blockNoteFor}.
 * @return {boolean} Whether it stands above its block.
 * @spec openspec/changes/block-note-above-its-block/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-above-a-contributed-block
 */
export function noteStandsAbove(note) {
	return Boolean(note) && note.at === 'top'
}

/**
 * Every note the portal places at one block, in the page language and in the
 * portal's order: under it, and above it with `at: top`.
 *
 * @param {Array<object>|null} notes The portal's `blockNotes`.
 * @param {{app?: string, collection?: string, type?: string, locale?: string}} where The block's app, collection id and type, and the page language.
 * @return {Array<object>} The notes.
 * @spec openspec/changes/block-note-from-a-row/specs/portal-contribution-contract/spec.md#requirement-a-note-above-a-block-may-be-filled-from-the-first-row-that-matches
 */
export function blockNotesFor(notes, where) {
	if (!canMatch(notes, String(where?.collection || ''))) {
		return []
	}
	return notes
		.filter((candidate) => isBlockNote(candidate, where))
		.map((note) => noteIn(note, where?.locale))
		.filter((note) => note !== null)
}

/**
 * @param {object|undefined} where The block's collection, app and type.
 * @param {string} key The entry to read.
 * @return {string} The entry as text, '' when there is none.
 */
function textOfWhere(where, key) {
	return String(where?.[key] || '')
}

/**
 * @param {unknown} candidate A note.
 * @param {{collection?: string, app?: string, type?: string}} where The block's collection, app and type.
 * @return {boolean} Whether it is a note placed under that block.
 */
function isBlockNote(candidate, where) {
	return (
		isNoteObject(candidate)
		&& isBlockPlace(candidate)
		&& namesBlock(candidate, where)
	)
}

/**
 * @param {unknown} notes The portal's `blockNotes`.
 * @param {string} collection The block's collection id.
 * @return {boolean} Whether there is a list of notes and a collection to match.
 */
function canMatch(notes, collection) {
	return Array.isArray(notes) && collection !== ''
}

/**
 * @param {unknown} candidate A note.
 * @return {boolean} Whether it is an object.
 */
function isNoteObject(candidate) {
	return Boolean(candidate) && typeof candidate === 'object'
}

/**
 * @param {object} candidate A note.
 * @return {boolean} Whether it is placed under a block, not aside or as an action.
 */
function isBlockPlace(candidate) {
	return !['aside', 'foot', 'action'].includes(candidate.place)
}

/**
 * @param {object} candidate A note.
 * @param {string} app The block's app.
 * @return {boolean} Whether the note names no app, or this one.
 */
function namesApp(candidate, app) {
	return !candidate.app || candidate.app === app
}

/**
 * @param {object} candidate A note.
 * @param {{collection?: string, app?: string, type?: string}} where The block's collection, app and type.
 * @return {boolean} Whether the note names this collection and, when it says, this type and app.
 */
function namesBlock(candidate, where) {
	return (
		candidate.collection === textOfWhere(where, 'collection')
		&& (!candidate.type || candidate.type === where?.type)
		&& namesApp(candidate, textOfWhere(where, 'app'))
	)
}

/**
 * The portal's closing line for the card a collection's `detailAction` draws
 * under a record (`place: action`), in the page language, or '' when the
 * portal places none there. Board zuidwaard/PtInvoices: "Zuidwaard rekent
 * geen kosten voor iDEAL." under the pay button.
 *
 * @param {Array<object>|null} notes The portal's `blockNotes`.
 * @param {{app?: string, collection?: string}} where The block's app and collection id.
 * @param {string} locale The page language.
 * @return {string} The line.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-offer-a-row-action-as-a-card-under-a-records-card
 */
export function actionNoteFor(notes, where, locale) {
	const collection = String(where?.collection || '')
	if (!canMatch(notes, collection)) {
		return ''
	}
	const note = notes.find((candidate) => isActionNote(candidate, where))
	return note ? wordsIn(note, locale).text : ''
}

/**
 * @param {unknown} candidate A note.
 * @param {{collection?: string, app?: string}} where The block's collection and app.
 * @return {boolean} Whether it is the closing line of that collection's action card.
 */
function isActionNote(candidate, where) {
	return (
		isNoteObject(candidate)
		&& candidate.place === 'action'
		&& candidate.collection === textOfWhere(where, 'collection')
		&& namesApp(candidate, textOfWhere(where, 'app'))
	)
}

/**
 * @param {unknown} candidate A note.
 * @param {{blocks: Array<{type: string, collection: string}>, app: string, place?: string}} page The blocks on the page, the contributing app and the place asked for (`aside`, else `foot`).
 * @return {boolean} Whether it is a note in that place for a block on the page.
 */
function isAsideNote(candidate, page) {
	const { blocks, app, place = 'aside' } = page
	return (
		isNoteObject(candidate)
		&& candidate.place === place
		&& isOnPage(candidate, blocks)
		&& namesApp(candidate, app)
	)
}

/**
 * @param {object} candidate An aside note.
 * @param {Array<{type: string, collection: string}>} blocks The blocks on the page.
 * @return {boolean} Whether a block on the page is the one the note names.
 */
function isOnPage(candidate, blocks) {
	return blocks.some(
		(block) =>
			block?.collection === candidate.collection
			&& (!candidate.type || block?.type === candidate.type),
	)
}

/**
 * The portal's notes for the page's side column (`place: aside`), in the
 * page language and in the portal's order: each whose block is on the page,
 * named by its collection and, when the note says, its block `type`.
 *
 * @param {Array<object>|null} notes The portal's `blockNotes`.
 * @param {{app?: string, blocks?: Array<{type: string, collection: string}>}} where The contributing app and the blocks on the page.
 * @param {string} locale The page language.
 * @return {Array<{title: string, text: string, lines?: Array<string>, label: string, route: string}>} The notes.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
export function asideNotesFor(notes, where, locale) {
	return notesAt(notes, { ...where, locale, place: 'aside' })
}

/**
 * The portal's notes for one place on the page, in the page language and in
 * the portal's order, matched to the blocks on the page by collection and,
 * when the note says, block `type`: `place: aside` for the side column,
 * `place: foot` for the row of cards under the page's blocks (board
 * commonground/PtTickets: "Storingen en onderhoud", "Reactietijden" and
 * "Zelf oplossen" under the ticket box).
 *
 * @param {Array<object>|null} notes The portal's `blockNotes`.
 * @param {{app?: string, blocks?: Array<{type: string, collection: string}>, locale?: string, place?: string}} where The contributing app, the blocks on the page, the page language and the place (`aside` unless said).
 * @return {Array<object>} The notes for that place.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-notes-in-a-row-under-the-page
 */
export function notesAt(notes, where) {
	if (!Array.isArray(notes)) {
		return []
	}
	const app = String(where?.app || '')
	const blocks = Array.isArray(where?.blocks) ? where.blocks : []
	const place = where?.place || 'aside'
	return notes
		.filter((candidate) => isAsideNote(candidate, { blocks, app, place }))
		.map((note) => noteIn(note, where?.locale))
		.filter((note) => note !== null)
}

/**
 * The live widget a side-column note draws under its title (`widget`,
 * board commonground/PtTickets "Storingen en onderhoud": the environment's
 * state from stackiq), as a free placement `{id, widgetKey, props}`, or
 * null. Only a public site widget: a key that names an editor-only `mijn`
 * block, or no key, draws nothing; the props are the widget's own fields.
 *
 * @param {object} note The note.
 * @return {{id: string, widgetKey: string, props: object}|null} The placement.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-a-live-widget
 */
export function noteWidgetOf(note) {
	return placementOf(note?.widget)
}

/**
 * Every live widget a side-column note draws under its title, in order:
 * `widget` as one widget or as a list of at most three (board
 * commonground/PtTickets "Storingen en onderhoud": the environment's state,
 * then the next planned maintenance). Ill-formed entries are dropped.
 *
 * @param {object} note The note.
 * @return {Array<{id: string, widgetKey: string, props: object}>} The placements.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-several-live-widgets
 */
export function noteWidgetsOf(note) {
	const given = note?.widget
	const list = Array.isArray(given) ? given.slice(0, 3) : [given]
	const seen = new Set()
	return list
		.map((one) => placementOf(one))
		.filter((one) => one !== null)
		.map((one) => {
			let id = one.id
			for (let n = 2; seen.has(id); n++) {
				id = `${one.id}-${n}`
			}
			seen.add(id)
			return { ...one, id }
		})
}

/**
 * One widget as a free placement, or null.
 *
 * @param {unknown} widget The widget.
 * @return {{id: string, widgetKey: string, props: object}|null} The placement.
 */
function placementOf(widget) {
	if (!isNoteObject(widget) || Array.isArray(widget)) {
		return null
	}
	const key = typeof widget.widgetKey === 'string' ? widget.widgetKey.trim() : ''
	return /^nl[A-Z]\w*$/.test(key)
		? { id: `note-${key}`, widgetKey: key, props: propsOf(widget) }
		: null
}

/**
 * @param {object} widget The widget.
 * @return {object} Its props when they are an object that is not an array, else {}.
 */
function propsOf(widget) {
	const { props } = widget
	return props && typeof props === 'object' && !Array.isArray(props) ? props : {}
}

/**
 * What a note filled from the open record keeps, each rule answering its fields or null.
 */
const RECORD_FIELDS = [figureWords, figureNoteWords, termField, barDisplay]

/**
 * The figure in the page language, or null without one.
 *
 * @param {{words: object}} from The note's words.
 * @return {{figure: string}|null} The field.
 */
function figureWords({ words }) {
	return words.figure !== '' ? { figure: words.figure } : null
}

/**
 * Add what a note filled from the open record keeps to be filled: its figure, how its
 * lines draw and the term it counts.
 *
 * @param {object} shaped The note being shaped (changed in place).
 * @param {object} from What it is shaped from.
 * @param {object} from.note The note.
 * @param {object} from.words The note's words in the page language.
 * @return {void}
 */
function addRecordFields(shaped, from) {
	if (from.note.fromRecord !== true) {
		return
	}
	shaped.fromRecord = true
	Object.assign(shaped, picked(RECORD_FIELDS, from))
	const fromRow = fromRowOf(from.note)
	if (fromRow) {
		shaped.fromRow = fromRow
	}
	const whenRecord = whenRecordOf(from.note)
	if (whenRecord) {
		shaped.whenRecord = whenRecord
	}
}

/**
 * Which states of the open record a note filled from it is drawn for
 * (`whenRecord: {field, in}`, board commonground/PtCredentialDone: only a
 * confirmed handover), or null when it names none.
 *
 * @param {object} note The note.
 * @return {{field: string, in: Array<string>}|null} The filter.
 * @spec openspec/changes/credential-done-step/specs/portal-contribution-contract/spec.md#requirement-a-main-column-note-may-be-filled-from-the-open-record-and-shown-for-some-of-its-states
 */
function whenRecordOf(note) {
	const given = note?.whenRecord
	return isRowFilter(given)
		? { field: given.field, in: given.in.slice(0, 12).map(String) }
		: null
}

/**
 * Whether a record is open and in a state the note is drawn for.
 *
 * @param {object} note The note.
 * @param {object|null} record The open record.
 * @return {boolean} Whether to draw it.
 */
function matchingRecord(note, record) {
	return Boolean(record) && recordMatches(note, record)
}

/**
 * Whether the open record holds one of the values a note's `whenRecord`
 * names; a note without one matches every record.
 *
 * @param {object} note The note.
 * @param {object|null} record The open record.
 * @return {boolean} Whether the note is drawn for this record.
 */
export function recordMatches(note, record) {
	const filter = whenRecordOf(note)
	return (
		filter === null || filter.in.includes(String(record?.[filter.field] ?? ''))
	)
}

/**
 * Which row of its block a note is filled from (`fromRow: {field, in}`,
 * board commonground/PtCredentials: the first handover that waits), or null.
 *
 * @param {object} note The note.
 * @return {{field: string, in: Array<string>}|null} The filter.
 * @spec openspec/changes/block-note-from-a-row/specs/portal-contribution-contract/spec.md#requirement-a-note-above-a-block-may-be-filled-from-the-first-row-that-matches
 */
function fromRowOf(note) {
	const given = note?.fromRow
	return isRowFilter(given)
		? { field: given.field, in: given.in.slice(0, 12).map(String) }
		: null
}

/**
 * @param {unknown} given A note's `fromRow`.
 * @return {boolean} Whether it names a field and at least one value.
 */
function isRowFilter(given) {
	return (
		Boolean(given)
		&& /^[A-Za-z_][A-Za-z0-9_]{0,79}$/.test(String(given.field || ''))
		&& Array.isArray(given.in)
		&& given.in.length > 0
	)
}

/**
 * The first of a block's rows a note is filled from (`fromRow`), or null when
 * the note names none, the rows are unknown or no row matches.
 *
 * @param {object|null} note The note in the page language.
 * @param {Array<object>|null} rows The block's rows, or null when unknown.
 * @return {object|null} The row.
 * @spec openspec/changes/block-note-from-a-row/specs/portal-contribution-contract/spec.md#requirement-a-note-above-a-block-may-be-filled-from-the-first-row-that-matches
 */
export function firstRowFor(note, rows) {
	const filter = fromRowOf(note)
	if (!filter || !Array.isArray(rows)) {
		return null
	}
	return (
		rows.find((row) => filter.in.includes(String(row?.[filter.field] ?? '')))
		|| null
	)
}

/**
 * The figure's note in the page language, or null without one.
 *
 * @param {{words: object}} from The note's words.
 * @return {{figureNote: string}|null} The field.
 */
function figureNoteWords({ words }) {
	return words.figureNote !== '' ? { figureNote: words.figureNote } : null
}

/**
 * The term the note counts, or null without one.
 *
 * @param {{note: object}} from The note.
 * @return {{term: object}|null} The field.
 */
function termField({ note }) {
	return note.term && typeof note.term === 'object' ? { term: note.term } : null
}

/**
 * The figure as a line with a bar of the term (board kvk/PtStatus Termijn).
 *
 * @param {{note: object}} from The note.
 * @return {{figureDisplay: string}|null} The field.
 */
function barDisplay({ note }) {
	return note.figureDisplay === 'bar' ? { figureDisplay: 'bar' } : null
}

/**
 * The fields each rule picks from its source, in the rules' order.
 *
 * @param {Array<function(object): (object|null)>} rules Each answers an object of fields, or null.
 * @param {object} source What the rules read.
 * @return {object} The fields.
 */
function picked(rules, source) {
	return Object.assign({}, ...rules.map((rule) => rule(source)))
}

/**
 * The log a note shows under its lines, by its shape (`log: {action, rowField}`).
 *
 * @param {object} note The note.
 * @return {{log: {action: string, rowField: string}}|null} The field.
 * @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows
 */
function logField(note) {
	const log = rawLogOf(note)
	return log ? { log } : null
}

/**
 * How a note draws and where it stands, each rule answering its fields or null.
 */
const DISPLAY_FIELDS = [
	displayField,
	toneField,
	iconField,
	countFields,
	atField,
	inField,
	logField,
]

/**
 * The icon before a note's title, by its icon name (`Alert`, board
 * conduction/PtTickets "Storing? Bel direct."); the note draws only a name
 * it knows.
 *
 * @param {object} note The note.
 * @return {{icon: string}|null} The field.
 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-page-its-rows
 */
function iconField(note) {
	return typeof note.icon === 'string' && /^[A-Za-z][A-Za-z0-9]*$/.test(note.icon)
		? { icon: note.icon }
		: null
}

/**
 * How the lines draw (`rows`, `cards`, `terms`, `person`).
 *
 * @param {object} note The note.
 * @return {{display: string}|null} The field.
 */
function displayField(note) {
	return DISPLAYS.includes(note.display) ? { display: note.display } : null
}

/**
 * Add how a note draws and where it stands, which holds with or without a record.
 *
 * @param {object} shaped The note being shaped (changed in place).
 * @param {object} note The note.
 * @return {void}
 */
function addDisplayFields(shaped, note) {
	Object.assign(shaped, picked(DISPLAY_FIELDS, note))
}

/**
 * The tones a note may take besides plain: `tint`, on the set's tint among
 * record cards (board kvk/PtStatus "Wat andere organisaties nu doen"), and
 * `inverse`, on the set's primary colour with an accent button (board
 * conduction/PtTickets "Storing? Bel direct.").
 */
const NOTE_TONES = ['tint', 'inverse']

/**
 * A note's tone when it names one of NOTE_TONES; `plain`, the default, is left out.
 *
 * @param {object} note The note.
 * @return {{tone: string}|null} The field.
 */
function toneField(note) {
	return NOTE_TONES.includes(note.tone) ? { tone: note.tone } : null
}

/**
 * Where the note stands among the side column's blocks: above them (`at: top`,
 * board kvk/PtStatus "Termijn" over "Afspraak"); under them, where every note
 * stood, is the default and is left out.
 *
 * @param {object} note The note.
 * @return {{at: string}|null} The field.
 */
function atField(note) {
	return note.at === 'top' ? { at: 'top' } : null
}

/**
 * Whether the note draws inside its block's card, after the block's rows
 * (`in: card`, board conduction/PtEnvironment: "Opslag" and "Gebruikers" in
 * the Kerngegevens card); a note stands under its block by default, and that
 * default is left out.
 *
 * @param {object} note The note.
 * @return {{in: string}|null} The field.
 * @spec openspec/changes/block-note-in-its-card/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-note-inside-its-blocks-card
 */
function inField(note) {
	return note.in === 'card' ? { in: 'card' } : null
}

/**
 * Whether a note from {@link blockNotesFor} draws inside its block's card.
 *
 * @param {object|null} note The note.
 * @return {boolean} Whether it draws inside the card.
 * @spec openspec/changes/block-note-in-its-card/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-note-inside-its-blocks-card
 */
export function noteSitsInCard(note) {
	return Boolean(note) && note.in === 'card'
}

/**
 * Placeholders counted over the collection's rows on the page (board
 * conduction/PtTickets "Deze maand": Gemeld, Opgelost): the counts a note
 * keeps and the collection they count, or null without counts.
 *
 * @param {object} note The note.
 * @return {{counts: Array<object>, collection: string}|null} The fields.
 */
function countFields(note) {
	const counts = countsOf(note.counts)
	return counts ? { counts, collection: String(note.collection || '') } : null
}

/**
 * One note in the page language, or null without a text or a widget. A text of several
 * lines also comes as `lines` (absent otherwise), one per non-empty line, so a note can read
 * as a short list ("Uw rechten").
 *
 * @param {object|undefined} note The note.
 * @param {string} locale The page language.
 * @return {{title: string, text: string, lines?: Array<string>, label: string, route: string}|null} The note.
 */
function noteIn(note, locale) {
	if (!note) {
		return null
	}
	const words = wordsIn(note, locale)
	const widgets = noteWidgetsOf(note)
	if (words.text === '' && widgets.length === 0) {
		return null
	}
	const shaped = noteBase(note, words)
	addWidgets(shaped, widgets)
	addRecordFields(shaped, { note, words })
	addDisplayFields(shaped, note)
	addEmptyAndEmphasis(shaped, { note, words })
	addChipAndPreset(shaped, note)
	const lines = lineList(words.text)
	return lines.length > 1 ? { ...shaped, lines } : shaped
}

/** A field name a preset may fill in. */
const PRESET_FIELD = /^[A-Za-z][A-Za-z0-9_]{0,63}$/

/**
 * The fields a note's button fills in when it opens its call to action
 * (board conduction/PtTickets: "Meld een storing" opens "Nieuw ticket" with
 * `requestType: storing`), or null without one: at most five fields, each a
 * plain name with a short text. The form fills in only the fields its action
 * asks.
 *
 * @param {object|undefined} note The note.
 * @return {object|null} The preset.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
 */
export function notePresetOf(note) {
	const preset = note?.preset
	if (!isNoteObject(preset) || Array.isArray(preset)) {
		return null
	}
	const kept = Object.entries(preset)
		.filter(isPresetEntry)
		.slice(0, 5)
		.map(([field, value]) => [field, value.trim()])
	return kept.length > 0 ? Object.fromEntries(kept) : null
}

/**
 * Whether a preset entry is a plain field name with a short text.
 *
 * @param {Array} entry The field and its value.
 * @return {boolean}
 */
function isPresetEntry(entry) {
	const [field, value] = entry
	return (
		PRESET_FIELD.test(field)
		&& typeof value === 'string'
		&& value.trim() !== ''
		&& value.length <= 200
	)
}

/**
 * Add the note's chip and, for a note whose button opens an action, its
 * preset (changes the shaped note in place).
 *
 * @param {object} shaped The note being shaped.
 * @param {object} note The note.
 * @return {void}
 */
function addChipAndPreset(shaped, note) {
	const chip = noteChipOf(note)
	if (chip) {
		shaped.chip = chip
	}
	const preset = shaped.action ? notePresetOf(note) : null
	if (preset) {
		shaped.preset = preset
	}
}

/** An app's name, a collection id and a field name a chip may read. */
const CHIP_NAMES = {
	app: /^[a-z][a-z0-9_]{0,63}$/,
	collection: /^[A-Za-z][A-Za-z0-9_-]{0,63}$/,
	field: /^[A-Za-z][A-Za-z0-9_]{0,63}$/,
}

/**
 * The chip a note draws beside its title (board conduction/PtTickets: "SLA
 * Plus" beside "Je afspraken"): the app, the collection of the visitor's own
 * rows and the field of the first row it reads, or null when one is not a
 * plain name. The note names where the word lives, never the word itself.
 *
 * @param {object|undefined} note The note.
 * @return {{app: string, collection: string, field: string}|null} The chip.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-a-chip-from-the-visitors-own-row
 */
export function noteChipOf(note) {
	const chip = note?.chip
	if (!isNoteObject(chip) || Array.isArray(chip)) {
		return null
	}
	const named = Object.keys(CHIP_NAMES).every(
		(key) => typeof chip[key] === 'string' && CHIP_NAMES[key].test(chip[key]),
	)
	return named
		? { app: chip.app, collection: chip.collection, field: chip.field }
		: null
}

/**
 * The word a chip shows: the field of the first row that holds a short
 * text or a number, trimmed; '' when no row holds one, so no chip draws.
 *
 * @param {Array<object>|null} rows The visitor's own rows.
 * @param {string} field The field.
 * @return {string} The word, at most 40 characters.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-a-chip-from-the-visitors-own-row
 */
export function chipWord(rows, field) {
	for (const row of Array.isArray(rows) ? rows : []) {
		const value = row && typeof row === 'object' ? row[field] : undefined
		const word =
			typeof value === 'string' || typeof value === 'number'
				? String(value).trim()
				: ''
		if (word !== '') {
			return word.length > 40 ? '' : word
		}
	}
	return ''
}

/**
 * @param {object} shaped The note being shaped (changed in place).
 * @param {Array<object>} widgets The note's live widgets.
 * @return {void}
 */
function addWidgets(shaped, widgets) {
	if (widgets.length > 0) {
		shaped.widget = widgets[0]
		shaped.widgets = widgets
	}
}

/**
 * The non-empty, trimmed lines of a note text.
 *
 * @param {string} text The note text.
 * @return {Array<string>} The lines.
 */
function lineList(text) {
	return text
		.split('\n')
		.map((line) => line.trim())
		.filter((line) => line !== '')
}

/**
 * The title, text, button label and route of a note, with its action when it has no in-site route.
 *
 * @param {object} note The note.
 * @param {object} words The note in the page language.
 * @return {object} The base shape.
 */
function noteBase(note, words) {
	const route = noteRouteOf(note)
	const linked = words.label !== '' && IN_SITE.test(route)
	const action = noteActionOf(note, { label: words.label, linked })
	const shaped = baseShape(words, {
		route: linked ? route : '',
		shown: linked || action !== '',
	})
	if (action !== '') {
		shaped.action = action
	}
	return shaped
}

/**
 * The route a note's button leads to, from the note or its link; '' without one.
 *
 * @param {object} note The note.
 * @return {string} The route.
 */
function noteRouteOf(note) {
	return String(note.route || linkOf(note).route || '').trim()
}

/**
 * A button that opens a call to action of the page ("Vraag stellen") instead of a
 * link, when the note names one and has no in-site route; '' otherwise.
 *
 * @param {object} note The note.
 * @param {{label: string, linked: boolean}} button The button label in the page language and whether the note links to an in-site route.
 * @return {string} The action, or ''.
 */
function noteActionOf(note, { label, linked }) {
	if (linked || label === '') {
		return ''
	}
	const action = String(note.action || '')
	return ACTION.test(action) ? action : ''
}

/**
 * The title, text, button label and route of a note.
 *
 * @param {object} words The note in the page language.
 * @param {{route: string, shown: boolean}} button The route and whether the button shows.
 * @return {{title: string, text: string, label: string, route: string}} The base shape.
 */
function baseShape(words, { route, shown }) {
	return {
		title: words.title,
		text: words.text,
		label: shown ? words.label : '',
		route,
	}
}

/**
 * Adds the empty-person sentence and the bold placeholders to a shaped note.
 *
 * @param {object} shaped The note being shaped.
 * @param {object} from What it is shaped from.
 * @param {object} from.note The note.
 * @param {object} from.words The note in the page language.
 * @return {void}
 */
function addEmptyAndEmphasis(shaped, { note, words }) {
	// The sentence for a person a placeholder has nothing for ("no
	// mandates"), and the placeholders whose values read in bold.
	if (words.emptyText !== '') {
		shaped.emptyText = words.emptyText
	}
	const emphasis = Array.isArray(note.emphasis)
		? note.emphasis.filter((name) => VIEWER_VALUES.includes(name))
		: []
	if (emphasis.length > 0) {
		shaped.emphasis = emphasis
	}
}

/**
 * What a note's button opens: `head` when a head button of the record page
 * opens the same call to action, `form` when an action block on the page
 * keeps that form behind its button (board conduction/PtTickets "Meld een
 * storing" opens "Nieuw ticket"), or '' when the page cannot open it now,
 * so the note draws no button.
 *
 * @param {string} action The note's action.
 * @param {{head?: Array<string>, forms?: Array<string>}} page The actions the head buttons open and the actions whose forms wait behind a button.
 * @return {''|'head'|'form'} What opens it.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-a-person
 */
export function noteActionOpens(action, page) {
	const name = String(action || '')
	if (name === '') {
		return ''
	}
	if (listHas(page?.head, name)) {
		return 'head'
	}
	return listHas(page?.forms, name) ? 'form' : ''
}

/**
 * @param {unknown} list A list of names.
 * @param {string} name A name.
 * @return {boolean} Whether it is a list and holds the name.
 */
function listHas(list, name) {
	return Array.isArray(list) && list.includes(name)
}

/** A link inside a note's line: `[words](/route)` or `[words](action:name)`. */
const INLINE_LINK = /\[([^\]\n]+)\]\(([^)\s]+)\)/g

/**
 * One link of a line as a part: an action, an in-site route, or plain words.
 *
 * @param {string} words The link's words.
 * @param {string} target The link's target.
 * @return {{text: string, action?: string, route?: string}} The part.
 */
function linkPart(words, target) {
	const action = target.startsWith('action:') ? target.slice('action:'.length) : ''
	if (action !== '') {
		return ACTION.test(action) ? { text: words, action } : { text: words }
	}
	return IN_SITE.test(target) ? { text: words, route: target } : { text: words }
}

/**
 * A note's line as parts, its inline links resolved ("U kunt uw verzoek op elk
 * moment [intrekken](action:withdraw)."): `{text}` for words, `{text, route}`
 * for an in-site link and `{text, action}` for a call to action of the page.
 * A link to anything else reads as its words. Null when the line holds no
 * link markup, so it draws as plain text.
 *
 * @param {string} line The line.
 * @return {Array<{text: string, route?: string, action?: string}>|null} The parts.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block
 */
export function lineParts(line) {
	const text = String(line || '')
	const parts = []
	let at = 0
	let matched = false
	for (const match of text.matchAll(INLINE_LINK)) {
		matched = true
		if (match.index > at) {
			parts.push({ text: text.slice(at, match.index) })
		}
		parts.push(linkPart(match[1], match[2]))
		at = match.index + match[0].length
	}
	if (!matched) {
		return null
	}
	if (at < text.length) {
		parts.push({ text: text.slice(at) })
	}
	return parts
}

/**
 * A line as it reads without its links: `[intrekken](action:withdraw)` reads
 * "intrekken".
 *
 * @param {string} line The line.
 * @return {string} The words.
 */
export function lineWords(line) {
	return String(line || '').replace(INLINE_LINK, '$1')
}

const PLACEHOLDER = /\{([A-Za-z_][A-Za-z0-9_]*)\}/g
const DAY = 24 * 60 * 60 * 1000

/**
 * The Intl locale of a page language: English or Dutch.
 *
 * @param {string} locale The page language.
 * @return {string}
 */
function intlLocale(locale) {
	return formatTag(locale)
}

/**
 * A calendar day as a UTC midnight, or null: `2026-12-03` and
 * `2026-12-03T09:00:00+01:00` are both 3 December.
 *
 * @param {unknown} value A date or date-time, as text or a Date.
 * @return {number|null} The day's UTC midnight in milliseconds.
 */
function dayOf(value) {
	if (value instanceof Date) {
		return Date.UTC(value.getFullYear(), value.getMonth(), value.getDate())
	}
	const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(value ?? ''))
	if (!match) {
		return null
	}
	return Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3]))
}

/**
 * Whether a record has ended: its `endedField` is filled.
 *
 * @param {object} record The open record.
 * @param {{endedField?: string}} term The term.
 * @return {boolean} True for a record that has no running term.
 */
function termEnded(record, term) {
	const ended = term.endedField ? record[String(term.endedField)] : undefined
	return (
		ended === true
		|| (typeof ended === 'string' && ended.trim() !== '' && ended !== 'false')
	)
}

/**
 * The day a record's term starts: its first filled `from` field.
 *
 * @param {object} record The open record.
 * @param {{from?: string|Array<string>}} term The term.
 * @return {number|undefined} The day, or undefined when no field is filled.
 */
function termStart(record, term) {
	return (Array.isArray(term.from) ? term.from : [term.from])
		.map((field) => dayOf(record[String(field || '')]))
		.find((day) => day !== null)
}

/**
 * @param {object|null} record The open record.
 * @param {{term: object, today: Date}} when The fields the term runs between and today.
 * @return {{from: number, until: number, now: number}|null} The days the term starts, ends and today falls on; null when there is no running term.
 */
function termRange(record, when) {
	const { term, today } = when
	if (!isRunningTerm(record, term)) {
		return null
	}
	const from = termStart(record, term)
	const until = dayOf(record[String(term.until || '')])
	const now = dayOf(today)
	return isRange({ from, until, now }) ? { from, until, now } : null
}

/**
 * @param {object|null} record The open record.
 * @param {object} term The fields the term runs between.
 * @return {boolean} Whether there is a record and a term, and the record has not ended.
 */
function isRunningTerm(record, term) {
	return (
		Boolean(record)
		&& Boolean(term)
		&& typeof term === 'object'
		&& !termEnded(record, term)
	)
}

/**
 * @param {{from: number|undefined, until: number|null, now: number|null}} days The day the term starts, the day it ends and the day today falls on.
 * @return {boolean} Whether all three are days and the term does not end before it starts.
 */
function isRange(days) {
	const { from, until, now } = days
	return from !== undefined && until !== null && now !== null && until >= from
}

/**
 * A record's term in days, counted from its first filled `from` field to
 * its `until` field: `{termDay, termDays, termUntil}`, where `termDays` is the
 * number of days from the start to `until` (six weeks read 42), day 1 is the
 * day the term starts and the day is held between 1 and `termDays`. Empty
 * when a date is missing, the term ends before it starts, or the record has
 * ended.
 *
 * @param {object|null} record The open record.
 * @param {{from?: string|Array<string>, until?: string, endedField?: string}} term The fields the term runs between, and the field that says the record has ended.
 * @param {Date} today Today.
 * @param {string} locale The page language, for the end date in words.
 * @return {Record<string, string>} The values, or {}.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-note-in-the-side-column-may-be-filled-from-the-open-record
 */
export function termValues(record, term, today, locale) {
	const range = termRange(record, { term, today })
	if (range === null) {
		return {}
	}
	const { from, until, now } = range
	// A term of six weeks reads 42 days: the days from its start to its last day.
	const days = Math.max(1, Math.round((until - from) / DAY))
	const day = Math.min(days, Math.max(1, Math.round((now - from) / DAY) + 1))
	const number = new Intl.NumberFormat(intlLocale(locale))
	return {
		termDay: number.format(day),
		termDays: number.format(days),
		termUntil: new Date(until).toLocaleDateString(intlLocale(locale), {
			day: 'numeric',
			month: 'long',
			timeZone: 'UTC',
		}),
	}
}

/**
 * How far a record's term has run, from 0 to 1: its day over its days, as
 * {@link termValues} counts them; null without a running term.
 *
 * @param {object|null} record The open record.
 * @param {object} term The term the note counts.
 * @param {Date} today Today.
 * @return {number|null} The fraction.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-note-figure-may-draw-as-a-line-with-a-bar-of-the-term
 */
export function termProgress(record, term, today) {
	const values = termValues(record, term, today, 'en')
	if (!values.termDay) {
		return null
	}
	const day = Number(values.termDay.replace(/\D/g, ''))
	const days = Number(values.termDays.replace(/\D/g, ''))
	return days > 0 ? Math.min(1, Math.max(0, day / days)) : null
}

/**
 * A line with every `{field}` filled from the values, as text; null when
 * one of them is empty, so the line is left out.
 *
 * @param {string} line The line.
 * @param {{values: Record<string, unknown>, locale: string}} fill The values by name and the page language, for a date in words.
 * @return {string|null} The filled line.
 */
function filledLine(line, fill) {
	const { values, locale } = fill
	let empty = false
	const filled = String(line || '').replace(PLACEHOLDER, (_, name) => {
		const text = placeholderText(values[name], locale)
		empty = empty || text === null
		return text ?? ''
	})
	return empty ? null : filled.trim()
}

/**
 * One placeholder's value as text, a date in words, or null when it is empty.
 *
 * @param {unknown} value The value.
 * @param {string} locale The page language, for a date in words.
 * @return {string|null} The text.
 */
function placeholderText(value, locale) {
	if (
		value === undefined
		|| value === null
		|| typeof value === 'object'
		|| String(value).trim() === ''
	) {
		return null
	}
	return textOrDay(String(value).trim(), locale)
}

/**
 * A text, or the date it holds in words.
 *
 * @param {string} text The text.
 * @param {string} locale The page language.
 * @return {string} The text or the date in words.
 */
function textOrDay(text, locale) {
	if (!/^\d{4}-\d{2}-\d{2}(T|$)/.test(text) || dayOf(text) === null) {
		return text
	}
	return new Date(dayOf(text)).toLocaleDateString(intlLocale(locale), {
		day: 'numeric',
		month: 'long',
		year: 'numeric',
		timeZone: 'UTC',
	})
}

/**
 * The person line of a `person` note (`{name} | {team}`), filled: the
 * line under the name is left out when its value is empty, the whole line
 * when the name is. A line without ` | ` fills as any line.
 *
 * @param {string} line The line.
 * @param {{values: Record<string, unknown>, locale: string}} fill The values by name and the page language.
 * @return {string|null} The filled line.
 */
function filledPersonLine(line, fill) {
	if (!line.includes(' | ')) {
		return filledLine(line, fill)
	}
	const [head, ...rest] = line.split(' | ')
	const name = filledLine(head.trim(), fill)
	if (name === null || name === '') {
		return null
	}
	const sub = filledLine(rest.join(' | ').trim(), fill)
	return sub ? `${name} | ${sub}` : `${name} | `
}

/**
 * The initials of a name, at most two letters: the first letter of its
 * first and of its last word ("Sanne Verhoeven" reads "SV").
 *
 * @param {string} name The name.
 * @return {string} The initials, upper case.
 */
export function initialsOf(name) {
	const words = String(name || '')
		.trim()
		.split(/\s+/)
		.filter((word) => /\p{L}/u.test(word))
	if (words.length === 0) {
		return ''
	}
	const first = words[0].match(/\p{L}/u)[0]
	const last = words.length > 1 ? words[words.length - 1].match(/\p{L}/u)[0] : ''
	return (first + last).toUpperCase()
}

/**
 * The button action, tint and place of a record-filled note, each rule answering its fields or null.
 */
const RECORD_NOTE_FIELDS = [actionField, recordToneField, recordAtField]

/**
 * The figure of a record-filled note, its note and its bar.
 */
const FIGURE_FIELDS = [figureField, figureNoteField, figureBarFields]

/**
 * The filled figure line.
 *
 * @param {{figure: string}} fill The figure.
 * @return {{figure: string}} The field.
 */
function figureField({ figure }) {
	return { figure }
}

/**
 * Add the optional parts of a record-filled note: its button action, tint, place, figure
 * and the bar of a running term.
 *
 * @param {object} out The note being built (changed in place).
 * @param {object} fill What the note is filled from.
 * @param {object} fill.note The note.
 * @param {string|null} fill.figure The filled figure line.
 * @param {object} fill.values The placeholder values.
 * @param {string} fill.locale The page language.
 * @param {object} fill.record The open record.
 * @param {Date} fill.today Today.
 * @return {void}
 */
function addRecordNoteFields(out, fill) {
	Object.assign(out, picked(RECORD_NOTE_FIELDS, fill))
	if (fill.figure) {
		Object.assign(out, picked(FIGURE_FIELDS, fill))
	}
}

/**
 * The tint of a record-filled note, or null without one.
 *
 * @param {{note: object}} fill The note.
 * @return {{tone: string}|null} The field.
 */
function recordToneField(fill) {
	return toneField(fill.note)
}

/**
 * Where a record-filled note stands among the side column's cards (`at: top`).
 *
 * @param {{note: object}} fill The note.
 * @return {{at: string}|null} The field.
 */
function recordAtField(fill) {
	return atField(fill.note)
}

/**
 * The button action of a record-filled note, or null without one.
 *
 * @param {{note: object}} fill The note.
 * @return {{action: string}|null} The field.
 */
function actionField({ note }) {
	return note.action ? { action: note.action } : null
}

/**
 * The figure's note filled from the record, or null when it has none or it fills empty.
 *
 * @param {{note: object, values: object, locale: string}} fill What the note is filled from.
 * @return {{figureNote: string}|null} The field.
 */
function figureNoteField({ note, values, locale }) {
	const figureNote = note.figureNote
		? filledLine(note.figureNote, { values, locale })
		: null
	return figureNote ? { figureNote } : null
}

/**
 * A figure drawn as a line with a bar: how far the term has run, 0 to 1, only
 * when the note counts a running term.
 *
 * @param {{note: object, record: object, today: Date}} fill What the note is filled from.
 * @return {{figureDisplay: string, progress?: number}|null} The fields.
 */
function figureBarFields({ note, record, today }) {
	if (note.figureDisplay !== 'bar') {
		return null
	}
	const progress = termProgress(record, note.term, today)
	return progress === null
		? { figureDisplay: 'bar' }
		: { figureDisplay: 'bar', progress }
}

/**
 * @param {object} [context] The context given to `noteForRecord`.
 * @return {{locale: string, viewer: string, mandates: Array<string>, address: string, bsn: string, today: Date}} The context with its defaults.
 */
function recordContext(context) {
	const given = context === undefined ? {} : context
	const defaults = {
		locale: 'nl',
		viewer: '',
		mandates: [],
		address: '',
		bsn: '',
		today: new Date(),
	}
	return Object.fromEntries(
		Object.entries(defaults).map(([key, fallback]) => [
			key,
			given[key] === undefined ? fallback : given[key],
		]),
	)
}

/**
 * A side-column note filled from the open record (`fromRecord`): each line,
 * its figure and the figure's note with `{field}` replaced by the record's
 * value, `{viewer}` by the signed-in person's name and, when the note counts
 * a `term`, `{termDay}`, `{termDays}` and `{termUntil}`. A line whose value
 * is empty is left out; a note with nothing left to show is null. A note
 * that is not filled from the record comes back as it is. With `display:
 * rows` each line is a row: the words before ` | ` as its head, the words
 * after it under the head.
 *
 * @param {object} note The note in the page language.
 * @param {object|null} record The open record.
 * @param {{locale?: string, viewer?: string, mandates?: Array<string>, address?: string, bsn?: string, today?: Date}} [context] The page language, the person's name, the labels of the mandates they hold, their registered address on one line, their masked BSN and today.
 * @return {object|null} The note to draw.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-note-in-the-side-column-may-be-filled-from-the-open-record
 */
export function noteForRecord(note, record, context) {
	const { locale, viewer, mandates, address, bsn, today } = recordContext(context)
	if (!note) {
		return null
	}
	if (note.fromRecord !== true) {
		return noteForViewer(note, {
			values: viewerValues(viewer, mandates, locale, address, bsn),
			locale,
		})
	}
	if (!matchingRecord(note, record)) {
		return null
	}
	const values = {
		viewer: String(viewer || '').trim(),
		...record,
		...termValues(record, note.term, today, locale),
	}
	return recordNote(note, { values, locale, record, today })
}

/**
 * A note filled from the open record, or null when nothing is left to show.
 *
 * @param {object} note The note in the page language.
 * @param {{values: object, locale: string, record: object, today: Date}} fill What the lines are filled from.
 * @return {object|null} The note to draw.
 */
function recordNote(note, fill) {
	const { values, locale } = fill
	const lines = filledLines(note, fill)
	const figure = note.figure ? filledLine(note.figure, { values, locale }) : null
	const widgets = widgetsOf(note)
	if (hasNothingToShow({ lines, figure, widgets })) {
		return null
	}
	const out = recordNoteBase(note, lines)
	addWidgets(out, widgets)
	addRecordNoteFields(out, { ...fill, note, figure })
	return drawable(note, withLineShape(out, { display: note.display, lines }))
}

/**
 * @param {object} note The note in the page language.
 * @return {Array<object>} The live widgets the note draws, or [].
 */
function widgetsOf(note) {
	return Array.isArray(note.widgets) ? note.widgets : []
}

/**
 * @param {{lines: Array<string>, figure: object|null, widgets: Array<object>}} parts What the note would draw.
 * @return {boolean} Whether the note has no line, no figure and no widget.
 */
function hasNothingToShow({ lines, figure, widgets }) {
	return lines.length === 0 && !figure && widgets.length === 0
}

/**
 * The title, text, button label and route of a record-filled note.
 *
 * @param {object} note The note in the page language.
 * @param {Array<string>} lines The filled lines.
 * @return {{title: string, text: string, label: string, route: string}} The base shape.
 */
function recordNoteBase(note, lines) {
	return {
		title: note.title || '',
		text: lines.join('\n'),
		label: note.label || '',
		route: note.route || '',
	}
}

/**
 * The lines of a record-filled note, each filled, without the empty ones.
 *
 * @param {object} note The note in the page language.
 * @param {{values: object, locale: string}} fill The placeholder values and the page language.
 * @return {Array<string>} The lines.
 */
function filledLines(note, { values, locale }) {
	const fillLine = note.display === 'person' ? filledPersonLine : filledLine
	return String(note.text || '')
		.split('\n')
		.map((line) => fillLine(line.trim(), { values, locale }))
		.filter((line) => line !== null && line !== '')
}

/**
 * The shaped note, or null for a person note whose person the record does not name.
 *
 * @param {object} note The note in the page language.
 * @param {object} shaped The shaped note.
 * @return {object|null} The note to draw.
 */
function drawable(note, shaped) {
	return note.display === 'person' && !shaped.person ? null : shaped
}

/**
 * The values a note fills without a record: `viewer`, the signed-in
 * person's name, and `mandates`, the labels of the mandates they hold as
 * one list in the page language ("J. van Dam en Bakkerij Lindelaan B.V."),
 * and `address`, their registered address on one line ('' while the
 * registration answers nothing, so its line is left out), and `bsn`, their
 * BSN as the server masks it ("****3021"; '' leaves its line out).
 *
 * @param {string} viewer The signed-in person's name.
 * @param {Array<string>} mandates The labels of the mandates held.
 * @param {string} locale The page language.
 * @param {string} [address] The registered address on one line, '' when unset.
 * @param {string} [bsn] The masked BSN, '' when unset.
 * @return {{viewer: string, mandates: string, address: string, bsn: string}}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-name-whom-the-person-acts-for
 */
export function viewerValues(viewer, mandates, locale, address, bsn) {
	return {
		viewer: String(viewer || '').trim(),
		mandates: mandateList(mandates, locale),
		address: String(address || '').trim(),
		bsn: String(bsn || '').trim(),
	}
}

/**
 * @param {Array<string>} mandates The labels of the mandates held.
 * @param {string} locale The page language.
 * @return {string} The distinct labels as one list in the page language.
 */
function mandateList(mandates, locale) {
	const labels = (Array.isArray(mandates) ? mandates : [])
		.map((label) => String(label || '').trim())
		.filter((label, i, all) => label !== '' && all.indexOf(label) === i)
	if (labels.length > 1 && typeof Intl.ListFormat === 'function') {
		return new Intl.ListFormat(intlLocale(locale), {
			type: 'conjunction',
		}).format(labels)
	}
	return labels.join(', ')
}

/**
 * Whether any of the portal's notes asks for a placeholder in its own words
 * or a translation, so the page fetches that value only when a note shows it.
 *
 * @param {Array<object>|null} notes The portal's `blockNotes`.
 * @param {string} name The placeholder, such as `address`.
 * @return {boolean}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-name-whom-the-person-acts-for
 */
export function notesAsk(notes, name) {
	if (!Array.isArray(notes)) {
		return false
	}
	const wanted = `{${name}}`
	return notes.some(
		(note) =>
			note
			&& typeof note === 'object'
			&& JSON.stringify(note).includes(wanted),
	)
}

/**
 * A note that is not filled from a record, with `{viewer}` replaced by the
 * signed-in person's name, `{mandates}` by whom they act for, `{address}`
 * by their registered address, `{bsn}` by their masked BSN, and its lines
 * in their display: a note on the overview ("Uw gegevens") names the person
 * without a case being open. A line whose placeholder is empty is left out;
 * when no line is left the note reads its `emptyText`, or is not drawn
 * without one. A note without a placeholder or a display comes back as it
 * is. The values of the placeholders named in `emphasis` come as bold
 * `parts` of a one-sentence text.
 *
 * @param {object} note The note in the page language.
 * @param {object} filling What fills the placeholders.
 * @param {{viewer: string, mandates: string, address: string, bsn: string}} filling.values The person's name, whom they act for, their address and their masked BSN.
 * @param {string} filling.locale The page language.
 * @return {object|null} The note to draw.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-name-whom-the-person-acts-for
 */
function noteForViewer(note, { values, locale }) {
	const text = String(note.text || '')
	if (staysAsIs(note, text)) {
		return note
	}
	const kept = keptLines(text, { values, locale })
	const out = bareNote(note)
	if (kept.length === 0) {
		return emptyNote(out, note)
	}
	const lines = kept.map((line) => filledLine(line, { values, locale }))
	out.text = lines.join('\n')
	const shaped = withLineShape(out, { display: note.display, lines })
	return emphasised(shaped, { first: kept[0], values, note })
}

/**
 * Whether the viewer fill leaves a note as it is: it has no placeholder and no
 * display to shape, or it is only its widgets and has no text line to keep.
 *
 * @param {object} note The note in the page language.
 * @param {string} text The note text.
 * @return {boolean} True when the note is drawn unchanged.
 */
function staysAsIs(note, text) {
	const fills = /\{(viewer|mandates|address|bsn)\}/.test(text)
	if (!DISPLAYS.includes(note.display) && !fills) {
		return true
	}
	return text.trim() === '' && noteWidgetsOf(note).length > 0
}

/**
 * The trimmed lines of a note text that the viewer fill leaves something of.
 *
 * @param {string} text The note text.
 * @param {{values: object, locale: string}} filling The viewer values and the page language.
 * @return {string[]} The lines, in order.
 */
function keptLines(text, filling) {
	return text
		.split('\n')
		.map((line) => line.trim())
		.filter((line) => line !== '' && filledLine(line, filling) !== null)
}

/**
 * A copy of a note without the keys the viewer fill replaces.
 *
 * @param {object} note The note.
 * @return {object} The copy.
 */
function bareNote(note) {
	const out = { ...note }
	delete out.lines
	delete out.emptyText
	delete out.emphasis
	return out
}

/**
 * The note that stands in when no line has a value: its empty text, or null.
 *
 * @param {object} out The bare copy.
 * @param {object} note The original note.
 * @return {object|null} The note, or null without an empty text.
 */
function emptyNote(out, note) {
	const fallback = String(note.emptyText || '').trim()
	if (fallback === '') {
		return null
	}
	out.text = fallback
	return out
}

/**
 * Give a one-line note its bold parts when it names emphasised placeholders.
 *
 * @param {object} shaped The shaped note.
 * @param {{first: string, values: Record<string, string>, note: object}} from The first line, the values and the original note.
 * @return {object} The same note.
 */
function emphasised(shaped, { first, values, note }) {
	const emphasis = Array.isArray(note.emphasis) ? note.emphasis : []
	if (emphasis.length > 0 && isPlainText(shaped)) {
		shaped.parts = partsOf(first, { values, emphasis })
	}
	return shaped
}

/**
 * Whether a note is plain text: no rows, terms or lines.
 *
 * @param {object} note The note.
 * @return {boolean} True for plain text.
 */
function isPlainText(note) {
	return !note.rows && !note.terms && !note.lines
}

/**
 * @param {string} name The placeholder's name.
 * @param {{values: Record<string, string>, emphasis: Array<string>}} fill The values by name and the placeholders whose values are bold.
 * @return {{text: string, strong?: boolean}} The value as a part.
 */
function valuePart(name, fill) {
	const { values, emphasis } = fill
	const value = String(values[name] ?? '')
	return emphasis.includes(name) ? { text: value, strong: true } : { text: value }
}

/**
 * A line as parts of text, the values of the emphasised placeholders bold:
 * "U handelt ook namens {mandates}." reads `[{text: 'U handelt ook namens '},
 * {text: 'J. van Dam', strong: true}, {text: '.'}]`.
 *
 * @param {string} line The line with its placeholders.
 * @param {{values: Record<string, string>, emphasis: Array<string>}} fill The values by name and the placeholders whose values are bold.
 * @return {Array<{text: string, strong?: boolean}>}
 */
function partsOf(line, { values, emphasis }) {
	const parts = []
	let at = 0
	for (const match of line.matchAll(PLACEHOLDER)) {
		if (match.index > at) {
			parts.push({ text: line.slice(at, match.index) })
		}
		parts.push(valuePart(match[1], { values, emphasis }))
		at = match.index + match[0].length
	}
	if (at < line.length) {
		parts.push({ text: line.slice(at) })
	}
	return parts
}

/**
 * The note with its lines in their display. `rows`: the words before
 * ` | ` as the head, the words after it under the head ("Esther van Dam",
 * "verzoeker (u)"). `cards`: the same rows, drawn as cards side by side
 * (board commonground/PtCredentials: "Eén keer bekijken", "Wat het platform
 * ziet", "Kwijt of twijfel" across the column). `terms`: the words before ` | ` as a small term, the
 * words after it as its value under it ("Naam", "Esther van Dam"); a line
 * without ` | ` stands as a sentence after the terms. Otherwise several
 * lines read as a list.
 *
 * @param {object} out The note so far.
 * @param {{display: string, lines: Array<string>}} shape The note's display and its filled lines.
 * @return {object} The note.
 */
function withLineShape(out, { display, lines }) {
	if (ROW_DISPLAYS.has(display)) {
		out.rows = lines.map(splitLine)
	} else if (display === 'person') {
		addPerson(out, lines)
	} else if (display === 'terms') {
		addTerms(out, lines)
	} else if (lines.length > 1) {
		out.lines = lines
	}
	return out
}

/**
 * A row of a `rows` note: the head, the words beside it, after a second
 * ` | ` a short line under both and, after a third, the row's meter (board
 * conduction/PtTickets "Je afspraken": "Eerste reactie", "< 4 uur",
 * "Gemiddeld 1u 40 deze maand", "{onTime}").
 *
 * @param {string} line A line, possibly with ` | `.
 * @return {{head: string, sub: string, note?: string, meter?: string}} The parts of the line.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-note-may-carry-a-line-under-each-row
 */
function splitLine(line) {
	const [head, sub = '', note = '', ...rest] = line.split(' | ')
	const meter = rest.join(' | ').trim()
	return {
		head: head.trim(),
		sub: sub.trim(),
		...(note.trim() ? { note: note.trim() } : {}),
		...(meter ? { meter } : {}),
	}
}

/**
 * A row meter's percentage: its filled words when they read as one whole
 * or decimal percentage from 0 to 100 ("92%", "99,9%"), else null, so a
 * meter it cannot vouch for ('–', no data) draws no bar.
 *
 * @param {string|undefined} meter The row's filled meter words.
 * @return {number|null} The percentage, or null.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-share-of-its-rows-done-within-a-time
 */
export function meterPercent(meter) {
	const match = /^(\d{1,3}(?:[.,]\d+)?)\s*%$/.exec(String(meter ?? '').trim())
	if (!match) {
		return null
	}
	const value = Number(match[1].replace(',', '.'))
	return value >= 0 && value <= 100 ? value : null
}

/**
 * The first line with ` | ` is the person: a tile with their initials, the
 * name and the line under it; the other lines are the note's sentence.
 *
 * @param {object} out The note so far (changed in place).
 * @param {Array<string>} lines The filled lines.
 * @return {void}
 */
function addPerson(out, lines) {
	const line = lines.find((one) => one.includes(' | '))
	if (line) {
		const { head, sub } = splitLine(line)
		out.person = { name: head, sub, initials: initialsOf(head) }
	}
	out.text = lines.filter((one) => one !== line).join(' ')
}

/**
 * @param {object} out The note so far (changed in place).
 * @param {Array<string>} lines The filled lines.
 * @return {void}
 */
function addTerms(out, lines) {
	out.terms = lines
		.filter((line) => line.includes(' | '))
		.map(splitLine)
		.map(({ head, sub }) => ({ term: head, value: sub }))
	const sentences = lines.filter((line) => !line.includes(' | '))
	out.text = sentences.join('\n')
}

/** A count's name: a placeholder word. */
const COUNT_NAME = /^[A-Za-z][A-Za-z0-9_]{0,31}$/

/** A record field name. */
const FIELD_NAME = /^[A-Za-z_][A-Za-z0-9_]{0,79}$/

/** The periods a count may be limited to. */
const PERIODS = ['month']

/**
 * A note's counts, well formed, or null: `{name: {where?: {field, in},
 * since?: {field, period}, average?: {from, to}, mean?: {field}}}`. A count with a malformed part is left out.
 *
 * @param {object|null|undefined} counts The note's `counts`.
 * @return {Record<string, object>|null} The counts, or null when none is left.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-count-the-rows-of-its-collection
 */
export function countsOf(counts) {
	if (!isObjectMap(counts)) {
		return null
	}
	const out = {}
	for (const [name, spec] of Object.entries(counts).slice(0, 8)) {
		const one = namedCount(name, spec)
		if (one !== null) {
			out[name] = one
		}
	}
	return Object.keys(out).length > 0 ? out : null
}

/**
 * @param {unknown} value A value.
 * @return {boolean} Whether it is an object that is not an array.
 */
function isObjectMap(value) {
	return isNoteObject(value) && !Array.isArray(value)
}

/**
 * @param {string} name The count's name.
 * @param {unknown} spec The count as authored.
 * @return {object|null} The count, null when its name or a part is malformed.
 */
function namedCount(name, spec) {
	return COUNT_NAME.test(name) ? countOf(spec) : null
}

/**
 * Whether a value names a record field.
 *
 * @param {string|number|null|undefined} value The value to test.
 * @return {boolean} True for a field name.
 */
const isField = (value) => FIELD_NAME.test(String(value || ''))

/**
 * Each part a count may carry: null when it is malformed, else its kept form.
 */
const COUNT_PARTS = {
	where: (where) =>
		where
		&& isField(where.field)
		&& Array.isArray(where.in)
		&& where.in.length > 0
			? { field: where.field, in: where.in.slice(0, 12).map(String) }
			: null,
	since: (since) =>
		since && isField(since.field) && PERIODS.includes(since.period)
			? { field: since.field, period: since.period }
			: null,
	average: (average) =>
		average && isField(average.from) && isField(average.to)
			? { from: average.from, to: average.to }
			: null,
	mean: (mean) => (mean && isField(mean.field) ? { field: mean.field } : null),
	names: (names) =>
		names && isField(names.field) ? { field: names.field } : null,
	within: (within) =>
		within
		&& isField(within.from)
		&& isField(within.to)
		&& Number.isInteger(within.minutes)
		&& within.minutes >= 1
			? { from: within.from, to: within.to, minutes: within.minutes }
			: null,
}

/**
 * One count, well formed, or null when it or any of its parts is malformed.
 *
 * @param {object|null|undefined} spec The count's specification.
 * @return {object|null} The count's kept parts, or null.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-count-the-rows-of-its-collection
 */
function countOf(spec) {
	if (!spec || typeof spec !== 'object') {
		return null
	}
	const kept = Object.entries(COUNT_PARTS)
		.filter(([part]) => spec[part] !== undefined)
		.map(([part, parse]) => [part, parse(spec[part])])
	return kept.some(([, value]) => value === null) ? null : Object.fromEntries(kept)
}

/**
 * How many rows a count takes: those whose `where.field` is one of
 * `where.in`, and whose `since.field` falls in the current calendar month
 * (UTC) when the count names one.
 *
 * @param {Array<object>} rows The collection's rows.
 * @param {{where?: {field: string, in: Array<string>}, since?: {field: string, period: string}}} count The count.
 * @param {Date} today Today.
 * @return {number} The count.
 */
export function countRows(rows, count, today) {
	return rowsOf(rows, { count, today }).length
}

/**
 * The rows a count takes (its `where` and `since`), as {@link countRows} counts them.
 *
 * @param {Array<object>} rows The collection's rows.
 * @param {{count: object, today: Date}} counted The count and today.
 * @return {Array<object>} The rows.
 */
function rowsOf(rows, counted) {
	const { count, today } = counted
	const start = Date.UTC(today.getUTCFullYear(), today.getUTCMonth(), 1)
	const end = Date.UTC(today.getUTCFullYear(), today.getUTCMonth() + 1, 1)
	return (Array.isArray(rows) ? rows : []).filter(
		(row) =>
			inWhere(row, count.where)
			&& inSince(row, { since: count.since, start, end }),
	)
}

/**
 * @param {object} row A row.
 * @param {{field: string, in: Array<string>}|undefined} where The count's `where`.
 * @return {boolean} Whether the row passes the filter, or there is none.
 */
function inWhere(row, where) {
	return !where || where.in.includes(String(row?.[where.field] ?? ''))
}

/**
 * @param {object} row A row.
 * @param {{since: {field: string}|undefined, start: number, end: number}} month The count's `since`, the start of the month and the start of the next month, in ms.
 * @return {boolean} Whether the row falls in the month, or there is no filter.
 */
function inSince(row, month) {
	const { since, start, end } = month
	if (!since) {
		return true
	}
	const at = Date.parse(String(row?.[since.field] ?? ''))
	return Number.isFinite(at) && at >= start && at < end
}

/**
 * The mean time from `average.from` to `average.to` over a count's rows, in
 * minutes, rounded; null when no row holds both moments (board
 * conduction/PtTickets "Reactietijd": opened to first answer).
 *
 * @param {Array<object>} rows The collection's rows.
 * @param {{from: string, to: string}} average The two moments.
 * @param {object} count The count (its `where` and `since` pick the rows).
 * @param {Date} today Today.
 * @return {number|null} The minutes, or null.
 * @spec openspec/changes/aside-note-average-duration/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-mean-time-between-two-moments-of-its-rows
 */
export function averageMinutes(rows, average, count, today) {
	const spans = rowsOf(rows, { count, today })
		.map(
			(row) =>
				Date.parse(String(row?.[average.to] ?? ''))
				- Date.parse(String(row?.[average.from] ?? '')),
		)
		.filter((span) => Number.isFinite(span) && span >= 0)
	if (spans.length === 0) {
		return null
	}
	return Math.round(
		spans.reduce((sum, span) => sum + span, 0) / spans.length / 60000,
	)
}

/**
 * The share of a count's rows done in time: of the rows that hold both
 * `within.from` and `within.to` (`to` not before `from`), the whole
 * percentage whose `to` came at most `within.minutes` after `from`; null when
 * no row holds both (board conduction/PtTickets "Je afspraken").
 *
 * @param {Array<object>} rows The collection's rows.
 * @param {{count: object, today: Date}} counted The count (its `where` and `since` pick the rows, its `within` holds the two moments and the limit) and today.
 * @return {number|null} The percentage 0 to 100, or null.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-share-of-its-rows-done-within-a-time
 */
export function withinShare(rows, counted) {
	const { within } = counted.count
	const spans = rowsOf(rows, counted)
		.map(
			(row) =>
				Date.parse(String(row?.[within.to] ?? ''))
				- Date.parse(String(row?.[within.from] ?? '')),
		)
		.filter((span) => Number.isFinite(span) && span >= 0)
	if (spans.length === 0) {
		return null
	}
	const inTime = spans.filter((span) => span <= within.minutes * 60000).length
	return Math.round((inTime / spans.length) * 100)
}

/**
 * Minutes as the board writes a reply time: "1u 40" (nl), "1h 40", "35 min"
 * under an hour, "2d 3u" from a day; '–' when nothing was measured.
 *
 * @param {number|null} minutes The minutes.
 * @param {string} [locale] The site language.
 * @return {string} The text.
 */
export function formatDuration(minutes, locale) {
	if (minutes === null || !Number.isFinite(minutes)) {
		return '–'
	}
	const hour = hourUnit(locale)
	if (minutes < 60) {
		return `${minutes} min`
	}
	return minutes < 24 * 60 ? hoursText(minutes, hour) : daysText(minutes, hour)
}

/**
 * @param {string} [locale] The site language.
 * @return {string} `u` for Dutch, `h` otherwise.
 */
function hourUnit(locale) {
	return String(locale).toLowerCase().startsWith('nl') ? 'u' : 'h'
}

/**
 * @param {number} minutes Minutes, an hour or more and under a day.
 * @param {string} hour The hour's unit.
 * @return {string} "1u 40".
 */
function hoursText(minutes, hour) {
	return `${Math.floor(minutes / 60)}${hour} ${String(minutes % 60).padStart(2, '0')}`
}

/**
 * @param {number} minutes Minutes, a day or more.
 * @param {string} hour The hour's unit.
 * @return {string} "2d 3u".
 */
function daysText(minutes, hour) {
	const hours = Math.round(minutes / 60)
	return `${Math.floor(hours / 24)}d ${hours % 24}${hour}`
}

/**
 * The mean of a numeric field over a count's rows, written with one decimal
 * in the page language ("4,8" in Dutch); '–' when no row holds a number
 * (board conduction/PtTickets "Tevredenheid").
 *
 * @param {Array<object>} rows The collection's rows.
 * @param {{field: string}} mean The field.
 * @param {object} count The count (its `where` and `since` pick the rows).
 * @param {Date} today Today.
 * @param {string} [locale] The site language.
 * @return {string} The text.
 * @spec openspec/changes/aside-note-mean/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-mean-of-a-number-of-its-rows
 */
export function meanText(rows, mean, count, today, locale = '') {
	const values = rowsOf(rows, { count, today })
		.map((row) => row?.[mean.field])
		.filter((value) => typeof value === 'number' && Number.isFinite(value))
	if (values.length === 0) {
		return '–'
	}
	const average = values.reduce((sum, value) => sum + value, 0) / values.length
	return average.toLocaleString(locale || 'nl', {
		minimumFractionDigits: 1,
		maximumFractionDigits: 1,
	})
}

/**
 * A share as the board writes it: "92%", '–' when nothing was measured.
 *
 * @param {number|null} share The percentage, or null.
 * @return {string} The text.
 */
function percentText(share) {
	return share === null ? '–' : `${share}%`
}

/**
 * One count of a note, as the text that replaces its placeholder.
 *
 * @param {object} count The count definition.
 * @param {Array<object>} rows The collection's rows.
 * @param {Date} today Today.
 * @param {string} locale The site language.
 * @return {string} The text.
 */
function countValue(count, rows, today, locale) {
	if (count.within) {
		return percentText(withinShare(rows, { count, today }))
	}
	if (count.mean) {
		return meanText(rows, count.mean, count, today, locale)
	}
	if (count.average) {
		return formatDuration(
			averageMinutes(rows, count.average, count, today),
			locale,
		)
	}
	return String(countRows(rows, count, today))
}

/**
 * The distinct names a field holds over the rows (a text, or a list of
 * texts such as keepiq's `recipients`), in order of first appearance.
 *
 * @param {Array<object>} rows The rows the count takes.
 * @param {string} field The field holding the names.
 * @return {Array<string>} The names.
 * @spec openspec/changes/block-note-above-its-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-name-the-distinct-values-of-a-field-over-its-rows
 */
export function distinctNames(rows, field) {
	const all = rows.flatMap((row) => [row?.[field]].flat())
	const names = all
		.filter((one) => typeof one === 'string')
		.map((one) => one.trim())
		.filter((one) => one !== '')
	return [...new Set(names)]
}

/**
 * Names joined as a list in the page language ("Anna, Bram en Cor"), '–'
 * when there are none (board commonground/PtCredentials "Wie mag bekijken").
 *
 * @param {Array<string>} names The names.
 * @param {string} locale The site language.
 * @return {string} The names as one text.
 * @spec openspec/changes/block-note-above-its-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-name-the-distinct-values-of-a-field-over-its-rows
 */
export function namesList(names, locale) {
	if (names.length === 0) {
		return '–'
	}
	try {
		return new Intl.ListFormat(String(locale || 'nl'), {
			type: 'conjunction',
		}).format(names)
	} catch {
		return names.join(', ')
	}
}

/**
 * The text of a `names` count over the rows it takes.
 *
 * @param {object} count The count definition.
 * @param {{rows: Array<object>, today: Date, locale: string}} over The rows, today and the site language.
 * @return {string} The names as one text.
 */
function namesValue(count, over) {
	const taken = rowsOf(over.rows, { count, today: over.today })
	return namesList(distinctNames(taken, count.names.field), over.locale)
}

/**
 * Every count of a note by placeholder name.
 *
 * @param {object} counts The note's counts.
 * @param {Array<object>} rows The collection's rows.
 * @param {Date} today Today.
 * @param {string} locale The site language.
 * @return {Record<string, string>} The texts by name.
 */
function countValues(counts, rows, today, locale) {
	return Object.fromEntries(
		Object.entries(counts).map(([name, count]) => [
			name,
			count.names
				? namesValue(count, { rows, today, locale })
				: countValue(count, rows, today, locale),
		]),
	)
}

/**
 * A note with every placeholder of its text, lines and rows filled.
 *
 * @param {object} note The note.
 * @param {(line: string) => string} fill Fills the placeholders of one string.
 * @return {object} The filled copy, without its counts.
 */
function filledNote(note, fill) {
	const out = { ...note, text: fill(note.text || '') }
	delete out.counts
	if (Array.isArray(note.lines)) {
		out.lines = note.lines.map(fill)
	}
	if (Array.isArray(note.rows)) {
		out.rows = note.rows.map((row) => filledRow(row, fill))
	}
	return out
}

/**
 * One row with the placeholders of its string values filled.
 *
 * @param {object} row The row.
 * @param {(line: string) => string} fill Fills one string.
 * @return {object} The filled row.
 */
function filledRow(row, fill) {
	return Object.fromEntries(
		Object.entries(row).map(([key, value]) => [
			key,
			typeof value === 'string' ? fill(value) : value,
		]),
	)
}

/**
 * A note with its counts filled in from the collection's rows: `{name}` in
 * its text becomes the number. While the rows are unknown (not loaded, or
 * failed) the note is not drawn: it never shows a zero it cannot vouch for.
 * A note without counts comes back as it is.
 *
 * @param {object} note The note from {@link asideNotesFor}.
 * @param {Array<object>|null} rows The rows of the note's collection, or null when unknown.
 * @param {Date} [today] Today.
 * @param {string} [locale] The site language, for an `average` count's words.
 * @return {object|null} The note to draw, or null.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-count-the-rows-of-its-collection
 */
export function noteWithCounts(note, rows, today = new Date(), locale = '') {
	if (!note?.counts) {
		return note
	}
	if (!Array.isArray(rows)) {
		return null
	}
	const values = countValues(note.counts, rows, today, locale)
	const fill = (line) =>
		String(line).replace(
			/\{([A-Za-z][A-Za-z0-9_]*)\}/g,
			(all, name) => values[name] ?? all,
		)
	const source =
		note.display === 'rows'
			? { ...note, text: withoutUnmeasuredRowLines(note.text, values) }
			: note
	return filledNote(source, fill)
}

/**
 * A `rows` note's text with the line under a row left out when a count it
 * names measured nothing ('–'), so the row reads "Oplossing P2 | < 2 dagen"
 * rather than "Gemiddeld – deze maand" (board conduction/PtTickets "Je
 * afspraken"). The meter after it stays in its place; '–' draws no bar.
 *
 * @param {string|undefined} text The note text with its placeholders.
 * @param {Record<string, string>} values The count texts by name.
 * @return {string} The text.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-note-may-carry-a-line-under-each-row
 */
export function withoutUnmeasuredRowLines(text, values) {
	return String(text || '')
		.split('\n')
		.map((line) => {
			const parts = line.split(' | ')
			if (parts.length < 3 || !namesUnmeasured(parts[2], values)) {
				return line
			}
			parts[2] = ''
			return parts.length > 3
				? parts.join(' | ')
				: parts.slice(0, 2).join(' | ')
		})
		.join('\n')
}

/**
 * @param {string} part A part of a line with its placeholders.
 * @param {Record<string, string>} values The count texts by name.
 * @return {boolean} Whether a count it names measured nothing.
 */
function namesUnmeasured(part, values) {
	return [...part.matchAll(/\{([A-Za-z][A-Za-z0-9_]*)\}/g)].some(
		([, name]) => values[name] === '–',
	)
}
