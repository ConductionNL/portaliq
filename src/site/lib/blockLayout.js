// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The portal's own layout of the blocks an app contributes (`blockLayout`):
// how a block draws (`display`), what it is called (`label`, per language in
// `labels`) and where it stands on the page (`place`: `top` across the
// width, `main`, or `aside` in a side column), in which order it stands
// (`order`), whether it stands at all (`hidden`), one line under each of
// its items (`line`, per language in `lines`) and, for a `cases` block,
// whether it lists open cases only (`open`) and, for a `detail` block, which
// row it shows before the resident picks one (`opensRow`), and for a
// `collection` table drawn as a `list`, how its rows read (`rows`). The app's page stays generic;
// the portal draws it the way its own boards do. Plain functions without
// Vue, so node tests them.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes

import { kindRoutesIn } from '../components/collections/linkRows.js'
import { actionFormIn } from './actionForm.js'
import { filtersIn } from './tableFilters.js'

/** Where a block may stand. `main` is where every block stands by default. */
export const PLACES = ['top', 'main', 'aside']

/** The displays a portal may give a block, per block type. */
export const DISPLAYS = {
	steps: ['list', 'bars', 'highlight'],
	cases: ['folder', 'compact', 'row'],
	// A row as label and value pairs (collection-row-pairs, board
	// conduction/PtEnvironment: the environment's facts as key/value lines).
	collection: ['list', 'pairs'],
	// The facts as label-over-value pairs in two columns, without row rules
	// (detail-facts-as-pairs, board kvk/PtStatus 'Wat KVK heeft vastgelegd').
	detail: ['pairs'],
	// The tasks as a checklist with ticked rows (tasks-checklist-display,
	// board kvk/PtStatus 'Dit kun je nu doen').
	tasks: ['checklist'],
	// The messages as a conversation: each message a card with its sender's
	// mark, name, organisation and moment (board conduction/PtTicket).
	messages: ['conversation'],
}

/**
 * How a collection table's rows read as a list, in the page language: the
 * entry's `rows` with the sentences of `rows.translations[locale]` (or its
 * language) over them. Null without keys.
 *
 * @param {object} rows The entry's `rows`.
 * @param {string} locale The page language.
 * @return {object|null} `{titleTemplate, subtitleTemplate, subtitleTemplates, amountField, statusField, statusTones}`.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-table-as-a-list
 */
export function rowsIn(rows, locale) {
	if (!isPlainObject(rows)) {
		return null
	}
	const { translations, ...base } = rows
	const all = translations && typeof translations === 'object' ? translations : {}
	const own = ownIn(all, locale)
	const merged = { ...base, ...(own && typeof own === 'object' ? own : {}) }
	return Object.keys(merged).length > 0 ? merged : null
}

/**
 * Whether a value is a non-null, non-array object.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for a plain object.
 */
function isPlainObject(value) {
	return Boolean(value) && typeof value === 'object' && !Array.isArray(value)
}

/**
 * The value a map holds for the page language, else for its base language.
 *
 * @param {object|undefined} map The values per language.
 * @param {string} locale The page language.
 * @return {unknown} The value, or undefined.
 */
function ownIn(map, locale) {
	const lang = String(locale || '')
	return map?.[lang] || map?.[lang.split('-')[0]]
}

/**
 * A value when it is a string, else ''.
 *
 * @param {unknown} value The value.
 * @return {string} The string, or ''.
 */
function textOf(value) {
	return typeof value === 'string' ? value : ''
}

/**
 * The label of an entry in the page language: `labels[locale]` (or its
 * language, `en` for `en-GB`), else `label`, else ''. The same for the item
 * line with `line` and `lines`.
 *
 * @param {object} entry The layout entry.
 * @param {{locale: string, one?: string}} ask The page language and the key of the text (`label`; the key per language adds an s).
 * @return {string} The text, or ''.
 */
function labelIn(entry, ask) {
	const one = ask.one || 'label'
	return String(
		textOf(ownIn(entry[`${one}s`], ask.locale)) || entry[one] || '',
	).trim()
}

/**
 * The entry that lays out one block: the first whose `type` and
 * `collection` are the block's, whose `app` (when it names one) is the
 * contributing app, whose `page` (when it names one) is the page, so a
 * block type that stands on several pages (a tasks list on the overview and
 * on the case page) is laid out on one of them only, and whose `blockDisplay`
 * (when it names one) is the display the app gave the block, so two blocks
 * on one collection (the messages as a list and as recent changes) are told
 * apart, and whose `blockTogether` (when it is a boolean) says whether the
 * block gathers the papers of several rows in one card (`together`), so the
 * papers of the shown row and those of the paid ones are told apart too.
 *
 * @param {Array<object>|null} layout The portal's `blockLayout`.
 * @param {object} block The page block.
 * @param {string} app The contributing app.
 * @param {string} page The page id.
 * @return {object|null} The entry.
 */
export function entryFor(layout, block, app, page) {
	if (!Array.isArray(layout) || !block || typeof block !== 'object') {
		return null
	}
	const where = { block, app, page }
	return layout.find((entry) => isFirstMatch(entry, where)) || null
}

/**
 * Whether the entry lays out the block itself: it matches and is no `again` copy.
 *
 * @param {*} entry The layout entry.
 * @param {{block: object, app: string, page: string}} where The page block, the contributing app and the page id.
 * @return {boolean} True when it does.
 */
function isFirstMatch(entry, where) {
	return entry?.again !== true && entryMatches(entry, where)
}

/**
 * Whether the entry's `type` and `collection` are the block's.
 *
 * @param {object} entry The layout entry.
 * @param {object} block The page block.
 * @return {boolean} True when both match.
 */
function sameBlock(entry, block) {
	return (
		entry.type === block.type
		&& String(entry.collection || '') === String(block.collection || '')
	)
}

/**
 * Whether the entry's optional `app` and `page` allow this app and page.
 *
 * @param {object} entry The layout entry.
 * @param {{app: string, page: string}} scope The contributing app and the page id.
 * @return {boolean} True when neither names another one.
 */
function sameScope(entry, scope) {
	return (
		(!entry.app || entry.app === scope.app)
		&& (!entry.page || entry.page === scope.page)
	)
}

/**
 * Whether the entry's optional `blockDisplay` and `blockTogether` allow the block.
 *
 * @param {object} entry The layout entry.
 * @param {object} block The page block.
 * @return {boolean} True when neither names another one.
 */
function sameDisplay(entry, block) {
	return (
		(!entry.blockDisplay || entry.blockDisplay === String(block.display || ''))
		&& (typeof entry.blockTogether !== 'boolean'
			|| entry.blockTogether === (block.together === true))
	)
}

/**
 * Whether one layout entry lays out the block.
 *
 * @param {*} entry The layout entry.
 * @param {{block: object, app: string, page: string}} where The page block, the contributing app and the page id.
 * @return {boolean} True when it does.
 */
function entryMatches(entry, where) {
	const { block, app, page } = where
	return (
		Boolean(entry)
		&& typeof entry === 'object'
		&& sameBlock(entry, block)
		&& sameScope(entry, { app, page })
		&& sameDisplay(entry, block)
	)
}

/**
 * The keys each block type takes from its entry on top of the common ones.
 */
const APPLIERS = {
	inbox: applyCountLink,
	cases: applyCases,
	tasks: applyTasks,
	steps: applySteps,
	documents: applyDocuments,
	citizenCase: applyCitizenCase,
	collection: applyCollection,
	action: applyAction,
	messages: applyMessages,
	timeline: applyTimeline,
	detail: applyDetail,
}

/**
 * One block with the portal's entry applied: a known `display` for that
 * block type, a non-empty `label`, a known `place`, and `hidden` or a
 * numeric `order` kept for the page to act on.
 *
 * @param {object} block The page block.
 * @param {object} entry The layout entry.
 * @param {string} locale The page language.
 * @return {object} The block, laid out.
 */
export function laidOut(block, entry, locale) {
	const changed = { ...block }
	const part = { changed, block, entry, locale }
	applyCommon(part)
	if (Object.hasOwn(APPLIERS, block.type)) {
		APPLIERS[block.type](part)
	}
	return changed
}

/**
 * The keys every block type takes from its entry: display, label, heading,
 * line, place, hidden and order.
 *
 * @param {object} part The block being laid out (`changed`, in place), the page block, the layout entry and the page language.
 * @param part.changed
 * @param part.block
 * @param part.entry
 * @param part.locale
 * @return {void}
 */
function applyCommon({ changed, block, entry, locale }) {
	if ((DISPLAYS[block.type] || []).includes(entry.display)) {
		changed.display = entry.display
	}
	const label = labelIn(entry, { locale })
	if (label !== '') {
		changed.label = label
	}
	// A block without its heading (board rijkshuisstijl/PtOverview draws the
	// to-do card under the greeting with none): only a boolean false.
	if (entry.heading === false) {
		changed.label = ''
		changed.heading = false
	}
	// One line under each item, filled from its record by the block.
	const line = labelIn(entry, { locale, one: 'line' })
	if (line !== '') {
		changed.line = line
	}
	if (PLACES.includes(entry.place)) {
		changed.place = entry.place
	}
	if (entry.hidden === true) {
		changed.hidden = true
	}
	if (Number.isFinite(entry.order)) {
		changed.order = entry.order
	}
}

/**
 * The count after an inbox or cases block's all-link (board
 * rijkshuisstijl/PtOverview: 'Alle berichten (14)', 'Alle zaken (5)').
 *
 * @param {object} part The block being laid out (`changed`, in place), the page block, the layout entry and the page language.
 * @param part.changed
 * @param part.entry
 * @return {void}
 */
function applyCountLink({ changed, entry }) {
	if (entry.allCount === true) {
		changed.allCount = true
	}
}

/**
 * A cases block: the count after its all-link and its open-only filter
 * (`false` lists the closed cases too, after the open ones).
 *
 * @param {object} part The block being laid out (`changed`, in place), the page block, the layout entry and the page language.
 * @param part.changed
 * @param part.entry
 * @return {void}
 */
function applyCases({ changed, entry }) {
	applyCountLink({ changed, entry })
	if (typeof entry.open === 'boolean') {
		changed.open = entry.open
	}
}

/**
 * A tasks block: it may list the resident's unfinished forms, draw its
 * highlight button as the secondary one, and tick the rows a checklist
 * reads as done (`doneWhen`, tasks-checklist-display).
 *
 * @param {object} part The block being laid out (`changed`, in place), the page block, the layout entry and the page language.
 * @param part.changed
 * @param part.entry
 * @return {void}
 */
function applyTasks({ changed, entry }) {
	if (entry.drafts === true) {
		changed.drafts = true
	}
	if (entry.button === 'secondary') {
		changed.button = 'secondary'
	}
	if (validRowWhen(entry.doneWhen)) {
		changed.doneWhen = {
			field: entry.doneWhen.field,
			in: [...entry.doneWhen.in],
		}
	}
}

/**
 * A steps block that draws only the steps reached so far, and a count line
 * beside its heading with `{done}` and `{total}`.
 *
 * @param {object} part The block being laid out (`changed`, in place), the page block, the layout entry and the page language.
 * @param part.changed
 * @param part.entry
 * @param part.locale
 * @return {void}
 */
function applySteps({ changed, entry, locale }) {
	if (entry.reached === true) {
		changed.reached = true
	}
	const count = labelIn(entry, { locale, one: 'count' })
	if (count !== '') {
		changed.count = count
	}
}

/**
 * A documents block without its add button.
 *
 * @param {object} part The block being laid out (`changed`, in place), the page block, the layout entry and the page language.
 * @param part.changed
 * @param part.entry
 * @return {void}
 */
function applyDocuments({ changed, entry }) {
	if (entry.upload === false) {
		changed.upload = false
	}
}

/**
 * A case block without its withdraw button.
 *
 * @param {object} part The block being laid out (`changed`, in place), the page block, the layout entry and the page language.
 * @param part.changed
 * @param part.entry
 * @return {void}
 */
function applyCitizenCase({ changed, entry }) {
	if (entry.withdraw === false) {
		changed.withdraw = false
	}
}

/**
 * A collection table: tabs over one field, a search field, the columns it
 * draws, and, drawn as a list, how its rows read.
 *
 * @param {object} part The block being laid out (`changed`, in place), the page block, the layout entry and the page language.
 * @param part.changed
 * @param part.entry
 * @param part.locale
 * @return {void}
 */
function applyCollection({ changed, entry, locale }) {
	for (const [key, value] of Object.entries(aroundTable(entry, locale))) {
		if (value) {
			changed[key] = value
		}
	}
	applyColumns({ changed, entry, locale })
	applyRows({ changed, entry, locale })
	if (entry.besideRecord === true) {
		changed.besideRecord = true
	}
}

/**
 * What a collection table draws around its rows: the tabs, the search field,
 * the choice filters and the export button over it, its pages, and the foot
 * line under it (board commonground/PtInvoices); each null when the entry asks for none.
 *
 * @param {object} entry The layout entry.
 * @param {string} locale The page language.
 * @return {object} The parts by key.
 */
function aroundTable(entry, locale) {
	return {
		tabs: tabsIn(entry.tabs, locale),
		search: searchIn(entry.search, locale),
		filters: filtersIn(entry.filters, locale),
		export: searchIn(entry.export, locale),
		paging: pagingIn(entry.paging, locale),
		foot: footIn(entry.foot, locale),
	}
}

/**
 * How a collection's rows read: a list reads its rows; a table keeps their
 * sentences for the line under its first cell (board conduction/PtTickets:
 * "T-2026-0871 · OpenCatalogi").
 *
 * @param {object} part The block being laid out (`changed`, in place), the layout entry and the page language.
 * @param {object} part.changed The block being laid out.
 * @param {object} part.entry The layout entry.
 * @param {string} part.locale The page language.
 * @return {void}
 */
function applyRows({ changed, entry, locale }) {
	const rows = rowsIn(entry.rows, locale)
	if (changed.display === 'list' || rows) {
		changed.rows = rows || {}
	}
}

/**
 * The collection's columns a table draws, in this order (board conduction/PtTickets).
 *
 * @param {object} part The block being laid out (`changed`, in place) and the layout entry.
 * @param {object} part.changed The block being laid out.
 * @param {object} part.entry The layout entry.
 * @param {string} part.locale The page language.
 * @return {void}
 */
function applyColumns({ changed, entry, locale }) {
	const columns = blockColumnsIn(entry.columns, locale)
	if (columns.length > 0) {
		changed.columns = columns
	}
	const words = blockValueLabelsIn(entry.valueLabels, locale)
	if (words) {
		changed.valueLabels = words
	}
}

/**
 * The line a collection table draws under each row's first cell: the block's
 * `subtitleTemplate` and `subtitleTemplates`, in the page language, when the
 * block is drawn as a table. Null for a list or tiles (they draw their own
 * line) and for a block without a line.
 *
 * @param {object} block The laid-out block.
 * @param {string} locale The page language.
 * @return {object|null} `{subtitleTemplate?, subtitleTemplates?, subtitleTemplateFields?}`, or null.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-draw-a-line-under-its-first-cell
 */
export function cellLineIn(block, locale) {
	const rows = ['list', 'tiles'].includes(block?.display)
		? null
		: rowsIn(block?.rows, locale)
	const line = Object.fromEntries(
		['subtitleTemplate', 'subtitleTemplates', 'subtitleTemplateFields']
			.filter((key) => rows?.[key] !== undefined)
			.map((key) => [key, rows[key]]),
	)
	return Object.keys(line).length > 0 ? line : null
}

/**
 * An action block: its form waits behind its button, and may read in the
 * portal's own steps and words.
 *
 * @param {object} part The block being laid out (`changed`, in place), the page block, the layout entry and the page language.
 * @param part.changed
 * @param part.entry
 * @param part.locale
 * @return {void}
 */
function applyAction({ changed, entry, locale }) {
	if (entry.behindButton === true) {
		changed.behindButton = true
	}
	const form = actionFormIn(entry.form, locale)
	if (form) {
		changed.form = form
	}
}

/**
 * Copies each named text of a layout entry, in the page language, onto the
 * block being laid out when it holds text.
 *
 * @param {object} changed The block being laid out, changed in place.
 * @param {object} from Where the words come from: the layout `entry`, the page `locale` and the single `keys` (each may have a per-language twin `<key>s`).
 * @param {object} from.entry The layout entry.
 * @param {string} from.locale The page language.
 * @param {Array<string>} from.keys The single keys.
 * @return {void}
 */
function copyWords(changed, { entry, locale, keys }) {
	for (const one of keys) {
		const text = labelIn(entry, { locale, one })
		if (text !== '') {
			changed[one] = text
		}
	}
}

/**
 * A messages block whose reply form stays open under the conversation, with
 * its own label and field words (`askForm`) in the page language, and that
 * may read oldest first like a conversation (`oldestFirst: true`).
 *
 * @param {object} part The block being laid out (`changed`, in place), the page block, the layout entry and the page language.
 * @param part.changed
 * @param part.entry
 * @param part.locale
 * @return {void}
 */
function applyMessages({ changed, entry, locale }) {
	if (entry.askOpen === true) {
		changed.askOpen = true
	}
	if (entry.oldestFirst === true) {
		changed.oldestFirst = true
	}
	// The reply form's label, and the words beside a staff post's name when the app names no organisation.
	copyWords(changed, { entry, locale, keys: ['askLabel', 'staffOrganisation'] })
	// The reply form's own words per field (the placeholder in 'Je antwoord').
	const askForm = actionFormIn(entry.askForm, locale)
	if (askForm) {
		changed.askForm = askForm
	}
}

/**
 * A timeline block's true-only flags: oldest first, and in a card of its own
 * (board conduction/PtTicket 'Tijdlijn').
 *
 * @param {object} part The block being laid out (`changed`, in place) and the layout entry.
 * @param part.changed
 * @param part.entry
 * @return {void}
 */
function applyTimelineFlags({ changed, entry }) {
	for (const flag of ['oldestFirst', 'card']) {
		if (entry[flag] === true) {
			changed[flag] = true
		}
	}
}

/**
 * A timeline block that reads oldest first like a lifecycle (`oldestFirst:
 * true`), and the steps still to come after what happened (`upcoming`, each
 * `{label, labels?}`), with the word that stands where their moment would
 * (`notYet`, per language in `notYets`). Board conduction/PtTicket 'Tijdlijn':
 * Ontvangen .. Wacht op jouw antwoord, then Oplossing and Gesloten 'nog niet'.
 * `card: true` draws it in a card like the detail card.
 *
 * @param {object} part The block being laid out (`changed`, in place), the page block, the layout entry and the page language.
 * @param part.changed
 * @param part.entry
 * @param part.locale
 * @return {void}
 */
function applyTimeline({ changed, entry, locale }) {
	applyTimelineFlags({ changed, entry })
	const upcoming = (Array.isArray(entry.upcoming) ? entry.upcoming : [])
		.map((step) =>
			step && typeof step === 'object' ? labelIn(step, { locale }) : '',
		)
		.filter((label) => label !== '')
	if (upcoming.length > 0) {
		changed.upcoming = upcoming
	}
	const notYet = labelIn(entry, { locale, one: 'notYet' })
	if (notYet !== '') {
		changed.notYet = notYet
	}
}

/**
 * A detail block: the row it opens on, one heading link, the fields it
 * leaves out or sets apart, the order and joins of its facts, where its
 * link rows lead and its own words per value.
 *
 * @param {object} part The block being laid out (`changed`, in place), the page block, the layout entry and the page language.
 * @return {void}
 */
function applyDetail(part) {
	applyDetailHead(part)
	applyDetailLists(part)
	applyDetailRoutes(part)
	applyDetailWords(part)
	applyDetailFieldWords(part)
}

/**
 * A detail block's own words per stored value, by field (board
 * conduction/PtTicket reads the priority as P2, like the tickets table).
 *
 * @param {object} part The block being laid out (`changed`, in place) and the layout entry.
 * @param {object} part.changed The block being laid out.
 * @param {object} part.entry The layout entry.
 * @param {string} part.locale The page language.
 * @return {void}
 * @spec openspec/changes/block-value-labels/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-name-its-own-words-per-value
 */
function applyDetailWords({ changed, entry, locale }) {
	const words = blockValueLabelsIn(entry.valueLabels, locale)
	if (words) {
		changed.valueLabels = words
	}
}

/**
 * The row a detail block opens on and its one heading link.
 *
 * @param {object} part The block being laid out (`changed`, in place), the layout entry and the page language.
 * @param part.changed
 * @param part.entry
 * @param part.locale
 * @return {void}
 */
function applyDetailHead({ changed, entry, locale }) {
	if (validRowWhen(entry.opensRow)) {
		changed.opensRow = {
			field: entry.opensRow.field,
			in: [...entry.opensRow.in],
		}
	}
	const link = headingLinkIn(entry.link, locale)
	if (link) {
		changed.link = link
	}
}

/**
 * The fields a detail block leaves out or sets apart and the order and joins
 * of its facts; each only when the entry names any.
 *
 * @param {object} part The block being laid out (`changed`, in place), the layout entry and the page language.
 * @param part.changed
 * @param part.entry
 * @param part.locale
 * @return {void}
 */
function applyDetailLists({ changed, entry, locale }) {
	const lists = detailLists(entry, locale)
	for (const key of Object.keys(lists)) {
		if (lists[key].length > 0) {
			changed[key] = lists[key]
		}
	}
	applyQuietWhenNoFacts({ changed, entry })
}

/**
 * The lists a detail entry names, each cleaned.
 *
 * @param {object} entry The layout entry.
 * @param {string} locale The page language.
 * @return {object} The lists by key.
 */
function detailLists(entry, locale) {
	return {
		omit: omittedFields(entry.omit),
		only: omittedFields(entry.only),
		fieldOrder: fieldOrderIn(entry.fieldOrder),
		joinFacts: joinFactsIn(entry.joinFacts, locale),
		apartFields: omittedFields(entry.apartFields),
		omitActions: omittedFields(entry.omitActions),
	}
}

/**
 * A detail card with nothing to say is left out, not drawn empty (board
 * conduction/PtTicket 'Hoort bij'): only a boolean true counts.
 *
 * @param {object} part The block being laid out (`changed`, in place) and the layout entry.
 * @param {object} part.changed The block being laid out.
 * @param {object} part.entry The layout entry.
 * @return {void}
 */
function applyQuietWhenNoFacts({ changed, entry }) {
	if (entry.quietWhenNoFacts === true) {
		changed.quietWhenNoFacts = true
	}
}

/** The renders a detail block may give one of its fields. */
const FIELD_RENDERS = new Set(['text', 'date', 'datetime', 'moment'])

/**
 * A detail block's own words per field, only when the entry names any.
 *
 * @param {object} part The block being laid out (`changed`, in place), the layout entry and the page language.
 * @param {object} part.changed The block being laid out.
 * @param {object} part.entry The layout entry.
 * @param {string} part.locale The page language.
 * @return {void}
 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
 */
function applyDetailFieldWords({ changed, entry, locale }) {
	const words = fieldWordsIn(entry.fieldWords, locale)
	if (Object.keys(words).length > 0) {
		changed.fieldWords = words
	}
}

/**
 * A detail block's words per field in the page language: per plain field
 * name its label (`labels[<language>]`, else `label`) and its render (text,
 * date, datetime or moment) and the note under a paused meter (`notes[<language>]`,
 * else `note`) and the word per stored value (`values`, as `valueLabels`),
 * each only when usable; at most twenty fields.
 *
 * @param {unknown} raw The entry's `fieldWords`.
 * @param {string} locale The page language.
 * @return {Record<string, {label?: string, render?: string, note?: string, valueLabels?: Record<string, string>}>} The words.
 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
 */
export function fieldWordsIn(raw, locale) {
	const out = {}
	if (!isPlainObject(raw)) {
		return out
	}
	for (const [field, own] of Object.entries(raw).slice(0, 20)) {
		if (
			!/^[A-Za-z_][A-Za-z0-9_]{0,79}$/.test(field)
			|| !own
			|| typeof own !== 'object'
		) {
			continue
		}
		const words = oneFieldWords(own, locale)
		if (Object.keys(words).length > 0) {
			out[field] = words
		}
	}
	return out
}

/**
 * One field's usable words: its label, render, note and value words, each
 * left out when empty or unknown.
 *
 * @param {object} own The field's entry in `fieldWords`.
 * @param {string} locale The page language.
 * @return {{label?: string, render?: string, note?: string, valueLabels?: Record<string, string>}} The words.
 */
function oneFieldWords(own, locale) {
	// The sentence under a paused meter in the portal's own words (board
	// conduction/PtTicket 'De klok staat stil zolang het ticket op jou wacht.').
	const words = {
		label: ownWord({ perLanguage: own.labels, plain: own.label }, locale).slice(
			0,
			80,
		),
		render: FIELD_RENDERS.has(own.render) ? own.render : '',
		note: ownWord({ perLanguage: own.notes, plain: own.note }, locale).slice(
			0,
			120,
		),
		valueLabels: valueWordsIn(own.values, locale),
	}
	const empty = (key) =>
		key === 'valueLabels'
			? Object.keys(words[key]).length === 0
			: words[key] === ''

	return Object.fromEntries(Object.entries(words).filter(([key]) => !empty(key)))
}

/**
 * A word in the page language from its per-language map, else its plain form.
 *
 * @param {{perLanguage: unknown, plain: unknown}} word The word per language and without a language.
 * @param {string} locale The page language.
 * @return {string} The word, or ''.
 */
function ownWord(word, locale) {
	return inLanguage(word.perLanguage, {
		fallback: typeof word.plain === 'string' ? word.plain : '',
		locale,
	})
}

/**
 * A field's words per stored value in the page language (board
 * conduction/PtTicket reads pipelinq's 'Wacht op je reactie' as 'Wacht op
 * jou'): per value a label, or labels per language (the page language, else
 * the first one given); at most thirty values.
 *
 * @param {unknown} raw The field's `values`.
 * @param {string} locale The page language.
 * @return {Record<string, string>} Per value its word.
 * @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields
 */
export function valueWordsIn(raw, locale) {
	const out = {}
	if (!isPlainObject(raw)) {
		return out
	}
	for (const [value, word] of Object.entries(raw).slice(0, 30)) {
		const key = value.trim()
		const text = valueWord(word, locale)
		if (key !== '' && text !== '') {
			out[key] = text.slice(0, 120)
		}
	}
	return out
}

/**
 * One stored value's word: a plain label, or from labels per language the
 * page language, else the first one given.
 *
 * @param {unknown} word The value's label or labels.
 * @param {string} locale The page language.
 * @return {string} The word, or ''.
 */
function valueWord(word, locale) {
	if (typeof word === 'string') {
		return word.trim()
	}
	if (!isPlainObject(word)) {
		return ''
	}
	const first = Object.values(word).find(
		(one) => typeof one === 'string' && one.trim() !== '',
	)
	return inLanguage(word, { fallback: first || '', locale })
}

/**
 * Where a detail block's link rows lead, only when the entry names any.
 *
 * @param {object} part The block being laid out (`changed`, in place) and the layout entry.
 * @param part.changed
 * @param part.entry
 * @return {void}
 */
function applyDetailRoutes({ changed, entry }) {
	const kindRoutes = kindRoutesIn(entry.kindRoutes)
	if (Object.keys(kindRoutes).length > 0) {
		changed.kindRoutes = kindRoutes
	}
}

/**
 * Whether a name is a field, optionally with one fact's stored label (1-80
 * characters, no control character) after a colon.
 *
 * @param {unknown} name The name.
 * @return {boolean}
 */
function isOrderName(name) {
	if (typeof name !== 'string') {
		return false
	}
	const colon = name.indexOf(':')
	const field = colon < 0 ? name : name.slice(0, colon)
	return (
		/^[A-Za-z_][A-Za-z0-9_]{0,79}$/.test(field)
		&& (colon < 0 || isFactLabel([...name.slice(colon + 1)]))
	)
}

/**
 * Whether the characters of a fact label are 1-80 and none a control character.
 *
 * @param {Array<string>} label The characters.
 * @return {boolean}
 */
function isFactLabel(label) {
	return (
		label.length >= 1
		&& label.length <= 80
		&& label.every((c) => c.charCodeAt(0) > 0x1f && c.charCodeAt(0) !== 0x7f)
	)
}

/**
 * The names a detail block draws first, in this order: each a field or
 * `<field>:<label>` for one fact of a field of facts, once, at most 20.
 *
 * @param {unknown} order The entry's `fieldOrder`.
 * @return {Array<string>} The names.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-order-a-detail-blocks-facts-and-read-some-as-one
 */
export function fieldOrderIn(order) {
	if (!Array.isArray(order)) {
		return []
	}
	return order
		.filter(isOrderName)
		.filter((name, i, all) => all.indexOf(name) === i)
		.slice(0, 20)
}

/**
 * The text per language: `texts[<language>]`, else `texts[<lang>]`, else the fallback.
 *
 * @param {object|undefined} texts The texts per language.
 * @param {{fallback: string, locale: string}} wanted The text without one and the page language.
 * @return {string}
 */
function inLanguage(texts, wanted) {
	const own = ownIn(texts, wanted.locale)
	const usable = typeof own === 'string' && own.trim() !== ''
	return String(usable ? own : wanted.fallback || '').trim()
}

/**
 * Whether a join has a field name, a label, a `{1}` template and two to four facts.
 *
 * @param {{field: string, name: string, template: string, facts: Array<string>}} join The parts.
 * @return {boolean}
 */
function validJoin({ field, name, template, facts }) {
	return (
		/^[A-Za-z_][A-Za-z0-9_]{0,79}$/.test(field)
		&& name !== ''
		&& template.includes('{1}')
		&& facts.length >= 2
		&& facts.length <= 4
	)
}

/**
 * The trimmed, non-empty fact names of a join, each once.
 *
 * @param {Array<unknown>} facts The join's `facts`.
 * @return {Array<string>}
 */
function uniqueFacts(facts) {
	return facts
		.filter((fact) => typeof fact === 'string' && fact.trim() !== '')
		.map((fact) => fact.trim())
		.filter((fact, i, all) => all.indexOf(fact) === i)
}

/**
 * One `joinFacts` entry in the page language, or null when it does not hold.
 *
 * @param {unknown} join The entry.
 * @param {string} locale The page language.
 * @return {object|null} `{field, facts, name, label, template}`, or null.
 */
function joinOf(join, locale) {
	if (!Array.isArray(join?.facts)) {
		return null
	}
	const facts = uniqueFacts(join.facts)
	const name = String(join.label || '').trim()
	const template = inLanguage(join.templates, { fallback: join.template, locale })
	const field = String(join.field || '')
	if (!validJoin({ field, name, template, facts })) {
		return null
	}
	return {
		field,
		facts,
		name,
		label: inLanguage(join.labels, { fallback: name, locale }),
		template,
	}
}

/**
 * The facts a detail block reads as one, in the page language: each
 * `{field, facts, name, label, template}`, two to four facts of a field of
 * facts by stored label, a template holding `{1}`; at most 5.
 *
 * @param {unknown} joins The entry's `joinFacts`.
 * @param {string} locale The page language.
 * @return {Array<object>} The joins.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-order-a-detail-blocks-facts-and-read-some-as-one
 */
export function joinFactsIn(joins, locale) {
	if (!Array.isArray(joins)) {
		return []
	}
	return joins
		.map((join) => joinOf(join, locale))
		.filter((join) => join !== null)
		.slice(0, 5)
}

/**
 * The steps a steps block draws: with `reached`, only those done or current
 * (a status the case never reached, or an end it did not take, is left
 * out); otherwise all of them, as before.
 *
 * @param {Array<object>|null} steps The provider's steps, in order.
 * @param {boolean} reached Whether the block draws the reached steps only.
 * @return {Array<object>} The steps to draw.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-only-the-steps-a-case-reached-with-a-count
 */
export function stepsShown(steps, reached) {
	const list = Array.isArray(steps) ? steps : []
	if (reached !== true) {
		return list
	}
	return list.filter((step) => step?.state === 'done' || step?.state === 'current')
}

/**
 * A steps block's count line: its template with `{done}` (the steps done)
 * and `{total}` (the steps drawn) filled in; '' without a template.
 *
 * @param {string} template The block's `count`.
 * @param {Array<object>} steps The steps drawn.
 * @return {string} The line.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-only-the-steps-a-case-reached-with-a-count
 */
export function stepsCount(template, steps) {
	const text = String(template || '').trim()
	if (text === '' || !Array.isArray(steps) || steps.length === 0) {
		return ''
	}
	const done = steps.filter((step) => step?.state === 'done').length
	return text
		.replace(/\{done\}/g, String(done))
		.replace(/\{total\}/g, String(steps.length))
}

/**
 * The field names a detail block leaves out: at most 20, each a field name.
 *
 * @param {unknown} omit The entry's `omit`.
 * @return {Array<string>} The names.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-leave-fields-out-of-a-detail-block
 */
export function omittedFields(omit) {
	if (!Array.isArray(omit)) {
		return []
	}
	return omit
		.filter(
			(name) =>
				typeof name === 'string'
				&& /^(?:[A-Za-z_][A-Za-z0-9_]{0,79}|@self\.(?:updated|created))$/.test(
					name,
				),
		)
		.filter((name, i, all) => all.indexOf(name) === i)
		.slice(0, 20)
}

/** The renders a block's own column may ask for. */
const OWN_COLUMN_RENDERS = new Set([
	'text',
	'date',
	'longDate',
	'month',
	'currency',
	'badge',
	'number',
	'open',
])

/**
 * A table block's columns: a field name picks the collection's column; an
 * object `{field, label, labels, render, itemField}` draws a column of its
 * own for a field the rows carry (board commonground/PtInvoices: Periode
 * from the invoice date as a month, Omschrijving from the invoice lines'
 * names, Bedrag zonder btw). Its heading is in the page language. Each field
 * once, at most twenty.
 *
 * @param {unknown} raw The block's `columns`.
 * @param {string} [locale] The page language.
 * @return {Array<string|object>} The columns.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-draw-a-column-of-its-own
 */
export function blockColumnsIn(raw, locale = '') {
	if (!Array.isArray(raw)) {
		return []
	}
	const out = []
	const seen = new Set()
	for (const item of raw) {
		const column = typeof item === 'string' ? item : ownColumnOf(item, locale)
		const field = typeof column === 'string' ? column : column?.field
		if (!column || omittedFields([field]).length === 0 || seen.has(field)) {
			continue
		}
		seen.add(field)
		out.push(column)
	}
	return out.slice(0, 20)
}

/**
 * One column a block draws itself, or null without a plain field name.
 *
 * @param {unknown} item The stored column.
 * @param {string} locale The page language.
 * @return {object|null} `{field, label?, render?, itemField?, emphasis?}`.
 */
function ownColumnOf(item, locale) {
	if (!isPlainObject(item) || typeof item.field !== 'string') {
		return null
	}
	const column = { field: item.field }
	const label = ownColumnLabel(item, locale)
	if (label !== '') {
		column.label = label
	}
	if (OWN_COLUMN_RENDERS.has(item.render)) {
		column.render = item.render
	}
	if (
		typeof item.itemField === 'string'
		&& /^[A-Za-z_][A-Za-z0-9_]{0,79}$/.test(item.itemField)
	) {
		column.itemField = item.itemField
	}
	// Board commonground/PtInvoices: Periode and Bedrag stand out in bold.
	if (item.emphasis === 'strong') {
		column.emphasis = 'strong'
	}
	return withOpenWord(column, ownColumnWord(item, locale))
}

/**
 * The column, and for an `open` column the one word it draws in every row;
 * without a word it reads as text.
 *
 * @param {object} column The column kept so far.
 * @param {string} word The column's word in the page language, or ''.
 * @return {object} The column.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-table-block-column-may-open-its-row-with-one-word
 */
function withOpenWord(column, word) {
	if (column.render !== 'open') {
		return column
	}
	if (word === '') {
		const rest = { ...column }
		delete rest.render
		return rest
	}
	return { ...column, word }
}

/**
 * The word an `open` column draws in every row, in the page language:
 * `words[locale]`, else `word` (board commonground/PtInvoices "pdf · UBL").
 *
 * @param {object} item The stored column.
 * @param {string} locale The page language.
 * @return {string} The word, or ''.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-table-block-column-may-open-its-row-with-one-word
 */
function ownColumnWord(item, locale) {
	const own = isPlainObject(item.words) ? item.words[locale] : undefined
	const word = typeof own === 'string' && own.trim() !== '' ? own : item.word
	return typeof word === 'string' ? word.trim().slice(0, 40) : ''
}

/**
 * A column's heading in the page language: `labels[locale]`, else `label`.
 *
 * @param {object} item The stored column.
 * @param {string} locale The page language.
 * @return {string} The heading, or ''.
 */
function ownColumnLabel(item, locale) {
	const own = isPlainObject(item.labels) ? item.labels[locale] : undefined
	const label = typeof own === 'string' && own.trim() !== '' ? own : item.label
	return typeof label === 'string' ? label.trim().slice(0, 80) : ''
}

/**
 * The collection a table block draws: its own columns, or the pick and order
 * the block names in `columns` (board conduction/PtHome, "Open tickets").
 * A name the collection has no column for is skipped; when none is left the
 * collection is drawn as declared.
 *
 * @param {object|null} collection The collection, with its `columns`.
 * @param {unknown} columns The block's `columns`.
 * @return {object|null} The collection, or a copy with the picked columns.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-collection-block-on-the-overview-may-pick-its-columns
 * @spec openspec/changes/overview-column-heading/specs/site-mijn-omgeving/spec.md#requirement-a-collection-table-on-the-overview-may-head-a-column-itself
 */
export function columnsPicked(collection, columns) {
	const wanted = blockColumnsIn(columns)
	if (!collection || wanted.length === 0 || !Array.isArray(collection.columns)) {
		return collection
	}
	const picked = wanted
		.map((want) => pickedColumn(collection.columns, want))
		.filter(Boolean)
	return picked.length > 0 ? { ...collection, columns: picked } : collection
}

/**
 * The column for one wanted column: a name finds the collection's column;
 * a block's own column lays its heading, render and item field over the
 * collection's column for that field, or stands alone when there is none.
 *
 * @param {Array<object>} declared The collection's columns.
 * @param {string|object} want The wanted column.
 * @return {object|undefined} The column.
 */
function pickedColumn(declared, want) {
	const name = typeof want === 'string' ? want : want.field
	const found = declared.find((column) => column?.field === name)
	if (typeof want === 'string') {
		return found
	}
	return { ...(found || {}), ...want }
}

/**
 * A block's own words per stored value, by field: `{priority: {urgent: 'P1'}}`
 * (board conduction/PtTickets reads priorities as P1 to P4). Only plain field
 * names with string words are kept; null when none is left.
 *
 * A word may be one string, or per language (`{nl: 'Open', en: 'Open'}`):
 * the page language, else the first one given.
 *
 * @param {unknown} raw The block's `valueLabels`.
 * @param {string} [locale] The page language, for words given per language.
 * @return {Record<string, Record<string, string>>|null} The words by field.
 * @spec openspec/changes/block-value-labels/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-name-its-own-words-per-value
 */
export function blockValueLabelsIn(raw, locale) {
	if (!isPlainObject(raw)) {
		return null
	}
	const out = {}
	for (const field of omittedFields(Object.keys(raw))) {
		const words = wordsOf(raw[field], locale)
		if (words) {
			out[field] = words
		}
	}
	return Object.keys(out).length > 0 ? out : null
}

/**
 * A map of value to non-blank word, or null when none is left.
 *
 * @param {unknown} map The words.
 * @param {string} locale The page language.
 * @return {Record<string, string>|null} The words.
 */
function wordsOf(map, locale) {
	if (!isPlainObject(map)) {
		return null
	}
	const words = Object.entries(valueWordsIn(map, locale))
		.filter(([, word]) => word.trim() !== '')
		.slice(0, 50)
	return words.length > 0 ? Object.fromEntries(words) : null
}

/**
 * The collection a block draws with: the columns the block picks or heads
 * itself, in the page language, and the block's own words per value. A block
 * without either draws the collection as the app declares it.
 *
 * @param {object} part The collection, the block and the page language.
 * @param {object|null} part.collection The collection.
 * @param {object|null} part.block The laid-out block, with `columns` and `valueLabels`.
 * @param {string} [part.locale] The page language, for the block's own headings.
 * @return {object|null} The collection, or a copy with the block's columns and words.
 * @spec openspec/changes/collection-row-pairs/specs/portal-contribution-contract/spec.md#requirement-a-pairs-block-may-pick-its-own-facts
 */
export function blockCollectionOf({ collection, block, locale = '' }) {
	return valueLabelsWorded(
		columnsPicked(collection, blockColumnsIn(block?.columns, locale)),
		block?.valueLabels,
	)
}

/**
 * The collection a table block draws with the block's own words per value
 * laid over the app's: on the column and on the field config, so the cell,
 * the filter choices and the card read the same word.
 *
 * @param {object|null} collection The collection.
 * @param {unknown} raw The block's `valueLabels`.
 * @return {object|null} The collection, or a copy with the block's words.
 * @spec openspec/changes/block-value-labels/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-name-its-own-words-per-value
 */
export function valueLabelsWorded(collection, raw) {
	const words = blockValueLabelsIn(raw)
	if (!collection || !words) {
		return collection
	}
	const columns = Array.isArray(collection.columns)
		? collection.columns.map((column) => withWords(column, words[column?.field]))
		: collection.columns
	const fieldConfigs = { ...(collection.fieldConfigs || {}) }
	for (const [field, own] of Object.entries(words)) {
		// A field without words of its own config reads its column's, so the
		// values the block does not name keep the app's words on the card too.
		const config = fieldConfigs[field] || {}
		const column = Array.isArray(collection.columns)
			? collection.columns.find((c) => c?.field === field)
			: null
		const base = config.valueLabels || column?.valueLabels
		fieldConfigs[field] = withWords(
			base ? { ...config, valueLabels: base } : config,
			own,
		)
	}
	return { ...collection, columns, fieldConfigs }
}

/**
 * A column or field config with the block's words laid over its own.
 *
 * @param {object|null} part The column or field config.
 * @param {Record<string, string>|undefined} own The block's words for its field.
 * @return {object|null} The part.
 */
function withWords(part, own) {
	if (!part || !own) {
		return part
	}
	return { ...part, valueLabels: { ...(part.valueLabels || {}), ...own } }
}

/**
 * Whether a link is an object with an in-site route ('/...', not '//...').
 *
 * @param {unknown} link The link.
 * @return {boolean}
 */
function inSiteLink(link) {
	return (
		Boolean(link)
		&& typeof link === 'object'
		&& typeof link.route === 'string'
		&& link.route.startsWith('/')
		&& !link.route.startsWith('//')
	)
}

/**
 * A layout entry's heading link in the page language: `{label, route}` when
 * it has a label and an in-site route ('/...', not '//...'), else null.
 *
 * @param {object|null|undefined} link The entry's `link`.
 * @param {string} locale The page language.
 * @return {{label: string, route: string}|null} The link.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-detail-block-as-pairs-with-a-heading-link
 */
export function headingLinkIn(link, locale) {
	if (!inSiteLink(link)) {
		return null
	}
	const label = String(ownIn(link.labels, locale) || link.label || '').trim()
	return label === '' ? null : { label, route: link.route }
}

/**
 * Whether a condition is `{field, in}` with a field name and a list.
 *
 * @param {object|null|undefined} when The condition.
 * @return {boolean}
 */
function validRowWhen(when) {
	return (
		isPlainObject(when)
		&& typeof when.field === 'string'
		&& when.field !== ''
		&& Array.isArray(when.in)
		&& when.in.length > 0
	)
}

/**
 * Whether a checklist row is done: its `doneWhen.field` holds one of
 * `doneWhen.in` (tasks-checklist-display). A block without `doneWhen` has
 * every row open.
 *
 * @param {object|null} row The row.
 * @param {object|null} doneWhen The laid-out block's `doneWhen`.
 * @return {boolean} Whether the row is ticked.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-tasks-block-as-a-checklist
 */
export function rowIsDone(row, doneWhen) {
	if (!row || !validRowWhen(doneWhen)) {
		return false
	}
	return doneWhen.in.map(String).includes(String(row[doneWhen.field] ?? ''))
}

/**
 * The row a detail block shows before the resident picks one: the first of
 * the rows whose `opensRow.field` holds one of `opensRow.in`, else null (a
 * block without `opensRow` waits for a pick, as before).
 *
 * @param {object|null} block The laid-out detail block.
 * @param {Array<object>|null} rows The collection's rows, in list order.
 * @return {object|null} The row.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
export function openingRow(block, rows) {
	const when = block?.opensRow
	if (!validRowWhen(when) || !Array.isArray(rows)) {
		return null
	}
	return rows.find((row) => row && when.in.includes(row[when.field])) || null
}

/**
 * The blocks with an `order` sorted among themselves, in the slots they
 * held: a block without one keeps its place, so a portal reorders two
 * blocks without having to number the rest. Equal orders keep page order.
 *
 * @param {Array<object>} blocks The laid-out blocks.
 * @return {Array<object>} The blocks, ordered.
 */
export function ordered(blocks) {
	const slots = []
	blocks.forEach((block, index) => {
		if (Number.isFinite(block.order)) {
			slots.push(index)
		}
	})
	if (slots.length < 2) {
		return blocks
	}
	const sorted = slots
		.map((index) => blocks[index])
		.sort((a, b) => a.order - b.order)
	const out = [...blocks]
	slots.forEach((index, n) => {
		out[index] = sorted[n]
	})
	return out
}

/**
 * A page with the portal's layout applied to each block it names: a known
 * `display` for that block type, a non-empty `label`, a known `place`, the
 * blocks with an `order` in that order, and a block the entry marks
 * `hidden` left out. A block no entry names is left as the app wrote it; an
 * unknown display or place is ignored, never guessed.
 *
 * @param {object|null} page The contribution page.
 * @param {Array<object>|null} layout The portal's `blockLayout`.
 * @param {string} app The contributing app.
 * @param {string} locale The page language.
 * @return {object|null} The page, laid out.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
export function withBlockLayout(page, layout, app, locale) {
	if (
		!page
		|| !Array.isArray(page.blocks)
		|| !Array.isArray(layout)
		|| layout.length === 0
	) {
		return page
	}
	const blocks = page.blocks.flatMap((block) => {
		const where = { app: String(app || ''), page: String(page.id || '') }
		const entry = entryFor(layout, block, where.app, where.page)
		const first = entry ? laidOut(block, entry, locale) : block
		// An entry with `again` draws one more copy of the block it matches,
		// laid out by itself (board conduction/PtTicket: the ticket's facts
		// and its 'Hoort bij' card both read the open ticket).
		const more = layout
			.filter(
				(extra) =>
					extra?.again === true
					&& entryMatches(extra, { block, ...where }),
			)
			.map((extra) => laidOut(block, extra, locale))
		return [first, ...more]
	})
	return {
		...page,
		blocks: ordered(blocks.filter((block) => block?.hidden !== true)),
	}
}

/**
 * Whether a resolved block stays on the page while a record of its list is
 * open: a list that asks to stand beside the open record (`besideRecord`,
 * board commonground/PtTickets). Every other list block steps aside then.
 *
 * @param {object} item The resolved block.
 * @return {boolean} True when the block stays beside the open record.
 * @spec openspec/changes/list-beside-open-record/specs/portal-contribution-contract/spec.md
 */
export function staysBesideRecord(item) {
	return item?.kind === 'table' && item?.block?.besideRecord === true
}

/**
 * The blocks as they stand while a record may be open: a list that stays
 * beside the open record (`besideRecord`) moves to the side column then, and
 * keeps its own place while nothing is open.
 *
 * @param {Array<object>} items The visible resolved blocks.
 * @param {boolean} recordOpen Whether a record is open on the page.
 * @return {Array<object>} The blocks, a moved list with `place: 'aside'`.
 * @spec openspec/changes/list-beside-open-record/specs/portal-contribution-contract/spec.md
 */
export function besideOpenRecord(items, recordOpen) {
	const list = Array.isArray(items) ? items : []
	if (recordOpen !== true) {
		return list
	}
	return list.map((item) =>
		staysBesideRecord(item)
			? { ...item, block: { ...item.block, place: 'aside' } }
			: item,
	)
}

/**
 * Where a resolved block stands: its `place`, else `main`.
 *
 * @param {object} item The resolved block.
 * @return {string} `top`, `main` or `aside`.
 */
export function placeOf(item) {
	const place = item?.block?.place
	return PLACES.includes(place) ? place : 'main'
}

/**
 * The page's blocks in the parts they stand in, in page order within each
 * part. A page that places nothing outside `main` is one part, `all`, so it
 * draws exactly as before; otherwise `top`, `main` and `aside`, each only
 * when it holds something (an aside also when the portal puts notes there).
 *
 * @param {Array<object>} items The visible resolved blocks.
 * @param {boolean} asideNotes Whether the portal puts notes in the side column.
 * @return {Array<{place: string, items: Array<object>}>} The parts.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
export function pageParts(items, asideNotes = false) {
	const list = Array.isArray(items) ? items : []
	const placed = list.some((item) => placeOf(item) !== 'main')
	if (!placed && !asideNotes) {
		return [{ place: 'all', items: list }]
	}
	const parts = PLACES.map((place) => ({
		place,
		items: list.filter((item) => placeOf(item) === place),
	}))
	return parts.filter(
		(part) => part.items.length > 0 || (part.place === 'aside' && asideNotes),
	)
}

/**
 * A plain field name, as the tabs' own `field`.
 */
const FIELD_NAME = /^[A-Za-z][A-Za-z0-9_-]*$/

/**
 * The tabs a collection table draws over one of its fields, in the page
 * language: `{field, items: [{id, label, in, sentence?}]}`, where `in` lists
 * the field's values of the tab, or is null for a tab that shows every row
 * ("Alles"), and `sentence` (per language in `sentences`) is the tab's part
 * of the counted line over the tabs, `{count}` its number of rows.
 * Null when the entry names no field or no valid tab; a tab without an id or
 * a label is left out. At most six tabs.
 *
 * @param {unknown} raw The layout entry's `tabs`.
 * @param {string} locale The page language.
 * @return {{field: string, items: Array<{id: string, label: string, in: Array<string>|null}>}|null}
 */
export function tabsIn(raw, locale) {
	if (!raw || typeof raw !== 'object' || !nonEmptyString(raw.field)) {
		return null
	}
	const seen = new Set()
	const items = (Array.isArray(raw.items) ? raw.items : [])
		.filter(
			(item) => item && typeof item === 'object' && nonEmptyString(item.id),
		)
		.map((item) => ({
			id: item.id,
			label: labelIn(item, { locale }),
			in: Array.isArray(item.in) ? item.in.map(String) : null,
			// A tab may read another field than the others (board
			// commonground/PtTickets: "Storingen en onderhoud" reads the
			// request type where the other tabs read the status).
			...(FIELD_NAME.test(String(item.field || ''))
				? { field: item.field }
				: {}),
			// The count in the set's warning colour (board
			// commonground/PtTickets: the yellow count of "Wacht op jou").
			...(item.tone === 'warning' ? { tone: 'warning' } : {}),
			// The tab's part of the counted line under the page title, with
			// {count} for its rows (board conduction/PtTickets "3 open.").
			...(labelIn(item, { locale, one: 'sentence' }) !== ''
				? { sentence: labelIn(item, { locale, one: 'sentence' }) }
				: {}),
		}))
		.filter(
			(item) => item.label !== '' && !seen.has(item.id) && seen.add(item.id),
		)
		.slice(0, 6)
	if (items.length === 0) {
		return null
	}
	const clear = clearIn(raw.clear, locale)
	return clear ? { field: raw.field, items, clear } : { field: raw.field, items }
}

/**
 * A field name, or two joined by a dot for a field of a summary
 * (`agreement.state`).
 */
const FIELD_PATH = /^[A-Za-z][A-Za-z0-9_]*(\.[A-Za-z][A-Za-z0-9_]*)?$/

/**
 * The closing words of the counted line (`tabs.clear`, board
 * conduction/PtTickets "Alles binnen de afgesproken tijd."), in the page
 * language: `{field, in, sentence, otherwise?}`, where `sentence` stands when
 * no counted row holds one of the values `in` names in `field`, and
 * `otherwise` (`{count}` the rows that do) when some do. Null without a
 * field, values or sentence.
 *
 * @param {unknown} raw The tabs' `clear`.
 * @param {string} locale The page language.
 * @return {{field: string, in: Array<string>, sentence: string, otherwise?: string}|null} The closing words.
 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-the-counted-line-may-close-with-whether-every-counted-row-is-in-time
 */
export function clearIn(raw, locale) {
	if (
		!raw
		|| typeof raw !== 'object'
		|| !FIELD_PATH.test(String(raw.field || ''))
	) {
		return null
	}
	const values = Array.isArray(raw.in) ? raw.in.map(String).filter(Boolean) : []
	const sentence = labelIn(raw, { locale, one: 'sentence' })
	if (values.length === 0 || sentence === '') {
		return null
	}
	const otherwise = labelIn(raw, { locale, one: 'otherwise' })
	return {
		field: raw.field,
		in: values,
		sentence,
		...(otherwise !== '' ? { otherwise } : {}),
	}
}

/**
 * Whether a value is a string that is not empty.
 *
 * @param {unknown} value The value.
 * @return {boolean}
 */
function nonEmptyString(value) {
	return typeof value === 'string' && value !== ''
}

/**
 * Whether a row belongs in a tab: every row for a tab without values,
 * otherwise a row whose field holds one of them. The field is the tab's own
 * when it names one, else the tabs' field.
 *
 * @param {object} row The row.
 * @param {{field: string, tab: {in: Array<string>|null, field?: string}}} tabbed The tabs' field and the tab.
 * @return {boolean}
 */
function inTab(row, tabbed) {
	const field = tabbed.tab.field || tabbed.field
	return (
		tabbed.tab.in === null || tabbed.tab.in.includes(String(row?.[field] ?? ''))
	)
}

/**
 * The tabs with the number of rows in each, for the counts beside their labels.
 *
 * @param {{field: string, items: Array<object>}} tabs The block's tabs.
 * @param {Array<object>} rows The collection's rows.
 * @return {Array<{id: string, label: string, in: Array<string>|null, count: number}>}
 */
export function tabCounts(tabs, rows) {
	const all = Array.isArray(rows) ? rows : []
	return tabs.items.map((tab) => ({
		...tab,
		count: all.filter((row) => inTab(row, { field: tabs.field, tab })).length,
	}))
}

/**
 * The counted line a table's tabs write over themselves (board
 * conduction/PtTickets "3 open. 1 wacht op je antwoord."): the sentence of
 * every tab that has one and holds at least one row, `{count}` filled, in the
 * tabs' order. Empty when no tab with a sentence holds a row.
 *
 * With the tabs' `clear` it closes with whether any counted row is late.
 *
 * @param {Array<{sentence?: string, count: number}>} counted The tabs with their counts (tabCounts).
 * @param {{clear?: object|null, field?: string, rows?: Array<object>}} [closing] The tabs' `clear`, their field and the rows they count.
 * @return {string} The line.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-tabs-may-write-a-counted-line-over-a-table
 */
export function tabsLine(counted, closing = {}) {
	const tabs = Array.isArray(counted) ? counted : []
	const parts = tabs
		.filter((tab) => typeof tab?.sentence === 'string' && tab.count > 0)
		.map((tab) => tab.sentence.split('{count}').join(String(tab.count)))
	const close = parts.length > 0 ? closingSentence(tabs, closing) : ''
	return [...parts, close].filter((part) => part !== '').join(' ')
}

/**
 * The closing sentence of the counted line: the `clear` sentence when no
 * row of a tab with a sentence holds a flagged value, else `otherwise` with
 * `{count}` those rows, else ''.
 *
 * @param {Array<object>} tabs The tabs with their counts.
 * @param {{clear?: object|null, field?: string, rows?: Array<object>}} closing The tabs' `clear`, their field and the rows.
 * @return {string} The sentence, or ''.
 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-the-counted-line-may-close-with-whether-every-counted-row-is-in-time
 */
function closingSentence(tabs, closing) {
	const { clear, field, rows } = closing || {}
	if (!clear) {
		return ''
	}
	const counted = tabs.filter((tab) => typeof tab?.sentence === 'string')
	const flagged = (Array.isArray(rows) ? rows : []).filter(
		(row) =>
			counted.some((tab) => inTab(row, { field, tab }))
			&& clear.in.includes(String(pathValue(row, clear.field) ?? '')),
	).length
	if (flagged === 0) {
		return clear.sentence
	}
	return (clear.otherwise || '').split('{count}').join(String(flagged))
}

/**
 * A row's value at a field, or at a field of a summary (`agreement.state`).
 *
 * @param {object} row The row.
 * @param {string} path The field, or two joined by a dot.
 * @return {unknown} The value.
 */
function pathValue(row, path) {
	return String(path)
		.split('.')
		.reduce(
			(value, key) =>
				value && typeof value === 'object' ? value[key] : undefined,
			row,
		)
}

/**
 * How a collection table pages its rows (`paging`, board conduction/PtTickets
 * "1 tot 7 van 44 tickets"): `{size, line}`, `size` rows per page (2 to 100)
 * and the line under the table in the page language, `{from}`, `{to}` and
 * `{total}` its numbers. Null without a usable size.
 *
 * @param {unknown} raw The entry's `paging`.
 * @param {string} locale The page language.
 * @return {{size: number, line: string}|null} The paging.
 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-page-its-rows
 */
export function pagingIn(raw, locale) {
	const size = raw?.size
	if (!Number.isInteger(size) || size < 2 || size > 100) {
		return null
	}
	return { size, line: labelIn(raw, { locale, one: 'line' }) }
}

/**
 * One page of a table's rows: the rows on it, the page (held between the
 * first and the last), the number of pages and the line under the table.
 *
 * @param {Array<object>} rows The rows the tab, the search and the filters keep, in order.
 * @param {{size: number, line: string}} paging The table's paging.
 * @param {number} [chosen] The chosen page, 1 the first.
 * @return {{rows: Array<object>, page: number, pages: number, line: string}} The page.
 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-page-its-rows
 */
export function pageOfRows(rows, paging, chosen = 1) {
	const all = Array.isArray(rows) ? rows : []
	const pages = Math.max(1, Math.ceil(all.length / paging.size))
	const page = Math.min(pages, Math.max(1, Math.trunc(Number(chosen)) || 1))
	const from = (page - 1) * paging.size
	const shown = all.slice(from, from + paging.size)
	const line =
		all.length === 0
			? ''
			: paging.line
					.split('{from}')
					.join(String(from + 1))
					.split('{to}')
					.join(String(from + shown.length))
					.split('{total}')
					.join(String(all.length))
	return { rows: shown, page, pages, line }
}

/**
 * The rows of the chosen tab; the first tab when none (or an unknown one) is
 * chosen. Without tabs, all rows.
 *
 * @param {{field: string, items: Array<object>}|null|undefined} tabs The block's tabs.
 * @param {Array<object>} rows The collection's rows.
 * @param {string} [chosen] The id of the chosen tab.
 * @return {Array<object>}
 */
export function rowsInTab(tabs, rows, chosen) {
	const all = Array.isArray(rows) ? rows : []
	if (!(Array.isArray(tabs?.items) && tabs.items.length > 0)) {
		return all
	}
	const tab = tabs.items.find((item) => item.id === chosen) || tabs.items[0]
	return all.filter((row) => inTab(row, { field: tabs.field, tab }))
}

/**
 * The rows a block keeps by its own condition (`where: {field, in}`), such as
 * an overview's "Open tickets" that lists only the open ones (boards
 * conduction/PtHome, commonground/PtStart). Without a usable condition, all
 * rows.
 *
 * @param {{field: string, in: Array<string>}|null|undefined} where The block's condition.
 * @param {Array<object>} rows The collection's rows.
 * @return {Array<object>}
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-collection-block-on-the-overview-may-keep-only-the-rows-it-names
 */
export function rowsWhere(where, rows) {
	const all = Array.isArray(rows) ? rows : []
	const values = Array.isArray(where?.in) ? where.in.map(String) : []
	if (!where?.field || values.length === 0) {
		return all
	}
	return all.filter((row) => values.includes(String(row?.[where.field] ?? '')))
}

/**
 * The id of the tab a table shows: the chosen one when it exists, else the first.
 *
 * @param {{items: Array<object>}} tabs The block's tabs.
 * @param {string} [chosen] The id of the chosen tab.
 * @return {string}
 */
export function activeTab(tabs, chosen) {
	return (tabs.items.find((item) => item.id === chosen) || tabs.items[0]).id
}

/**
 * A collection table's search field or export button from a layout entry's
 * `search` or `export` (`{label, labels, placeholder, placeholders}`):
 * `{label}` in the page language, plus `placeholder` when the entry names one
 * (the hint inside the field, which a board can word apart from the label),
 * or null when the entry asks for none or names no words.
 *
 * @param {object|undefined} raw The entry's `search` or `export`.
 * @param {string} locale The page language.
 * @return {{label: string, placeholder?: string}|null} The search field.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
export function searchIn(raw, locale) {
	if (!raw || typeof raw !== 'object') {
		return null
	}
	const label = labelIn(raw, { locale })
	if (label === '') {
		return null
	}
	const placeholder = labelIn(raw, { locale, one: 'placeholder' })
	return placeholder === '' ? { label } : { label, placeholder }
}

/**
 * A collection table's foot line from a layout entry's `foot` (board
 * commonground/PtInvoices "7 van 10 facturen · Totaal: € 12.920,00"):
 * `sentence` in the page language, with `{count}` for the rows the table
 * shows (after its limit) and `{all}` for the rows its tab, search and
 * filters hold, and, when the entry names a
 * `sumField`, `sumLabel` with the field whose values add up to the total.
 * A `yearField` (a date field of the rows) fills `{year}` in the sentence and
 * the sum label ("7 van 10 facturen in 2026", "Totaal 2026").
 * Null when the entry names neither words nor a sum.
 *
 * @param {object|undefined} raw The entry's `foot`.
 * @param {string} locale The page language.
 * @return {{sentence: string, sumLabel: string, sumField: string, yearField?: string}|null} The foot.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
 * @spec openspec/changes/archive/2026-12-26-foot-line-year/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-name-the-year-of-its-rows
 */
export function footIn(raw, locale) {
	if (!(raw instanceof Object)) {
		return null
	}
	const sentence = labelIn(raw, { locale, one: 'sentence' })
	const sumField = fieldOf(raw.sumField)
	if (sentence === '' && sumField === '') {
		return null
	}
	const sumLabel = sumField === '' ? '' : labelIn(raw, { locale, one: 'sumLabel' })
	return withYearParts({ sentence, sumLabel, sumField }, { raw, locale })
}

/**
 * A foot with the parts that need its year field: the field, the year
 * download's words and the heading of the cost per month.
 *
 * @param {{sentence: string, sumLabel: string, sumField: string}} foot The foot so far.
 * @param {{raw: object, locale: string}} stored The stored foot and the page language.
 * @return {object} The foot.
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-show-the-cost-per-month
 */
function withYearParts(foot, { raw, locale }) {
	return withMonths(
		withDownload(
			withYearField(foot, raw.yearField),
			labelIn(raw, { locale, one: 'download' }),
		),
		labelIn(raw, { locale, one: 'monthsLabel' }),
	)
}

/**
 * A foot with the heading of its cost per month (`monthsLabel`, per language
 * in `monthsLabels`), when it has a sum field to add up and a year field to
 * place each row in its month.
 *
 * @param {{sumField: string, yearField?: string}} foot The foot.
 * @param {string} monthsLabel The heading's words, or ''.
 * @return {object} The foot.
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-show-the-cost-per-month
 */
function withMonths(foot, monthsLabel) {
	return monthsLabel === '' || !foot.yearField || !foot.sumField
		? foot
		: { ...foot, monthsLabel }
}

/**
 * A foot with the words of its year download (`download`, per language in
 * `downloads`), when it has a year field to name the year by.
 *
 * @param {{yearField?: string}} foot The foot.
 * @param {string} download The download's words, or ''.
 * @return {object} The foot.
 * @spec openspec/changes/client-support-contract/tasks.md#task-7
 */
function withDownload(foot, download) {
	return download === '' || !foot.yearField ? foot : { ...foot, download }
}

/**
 * A foot with its year field, when the stored one is well formed.
 *
 * @param {{sentence: string, sumLabel: string, sumField: string}} foot The foot.
 * @param {unknown} stored The stored `yearField`.
 * @return {{sentence: string, sumLabel: string, sumField: string, yearField?: string}} The foot.
 */
function withYearField(foot, stored) {
	const yearField = fieldOf(stored)
	return yearField === '' ? foot : { ...foot, yearField }
}

/**
 * A foot's field (its sum field or its year field): a well formed field
 * name, else ''.
 *
 * @param {unknown} field The field as stored.
 * @return {string} The field name, or ''.
 */
function fieldOf(field) {
	return typeof field === 'string' && /^[A-Za-z][A-Za-z0-9_]*$/.test(field)
		? field
		: ''
}

/**
 * The rows whose own words hold every word of the query, ignoring case and
 * accents: each of a row's text and number fields counts, so the search
 * needs no field names. An empty query keeps every row.
 *
 * @param {Array<object>} rows The rows.
 * @param {string} query What the resident typed.
 * @return {Array<object>} The rows that match.
 */
export function rowsMatching(rows, query) {
	const all = Array.isArray(rows) ? rows : []
	const fold = (text) =>
		String(text)
			.normalize('NFD')
			.replace(/[\u0300-\u036f]/g, '')
			.toLowerCase()
	const words = fold(query || '')
		.split(/\s+/)
		.filter((word) => word !== '')
	if (words.length === 0) {
		return all
	}
	return all.filter((row) => {
		const text = fold(
			Object.values(row && typeof row === 'object' ? row : {})
				.filter(
					(value) =>
						typeof value === 'string' || typeof value === 'number',
				)
				.join(' '),
		)
		return words.every((word) => text.includes(word))
	})
}
