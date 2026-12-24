// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// THE VISITOR'S OWN DATA, FOR THE MIJN OMGEVING WIDGETS
// (site-nlds-widget-palette T9, REQ-SNW-012).
//
// A widget in the Mijn omgeving group reads what the signed-in shell already
// holds: the portal api bound to the visitor's bearer and the contributions
// the server answered for that visitor. A placement only NAMES an app and one
// of its collections or pages; the name is looked up in those contributions,
// so a placement cannot point at an endpoint, a register or a subject the
// server did not hand this visitor. Every read goes through the api's own
// subject-scoped routes, the same ones the signed-in pages use.
//
// Without the shell's data (signed out) there is nothing to look up and
// nothing is read: the widget shows a sign-in prompt instead.
//
// Imports only plain modules, so tests/mijn-widgets.spec.mjs runs it in node.

import { authoredLink } from '../components/mijn/links.js'
import { sitePath } from '../components/mijn/siteHref.js'
import { wayLinkHref } from '../lib/wayLink.js'

/**
 * The shell's data for a Mijn omgeving widget, or null when signed out.
 *
 * @param {object|null} mijn What the shell handed down.
 * @return {object|null} The data, when it carries an api.
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
 */
export function ownShell(mijn) {
	return mijn && typeof mijn === 'object' && mijn.api ? mijn : null
}

/**
 * One app's contribution, as the server answered it for this visitor.
 *
 * @param {object|null} mijn The shell's data.
 * @param {string} app The app the placement names.
 * @return {object|null} The contribution, or null when the visitor has none from it.
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
 */
export function ownContribution(mijn, app) {
	const shell = ownShell(mijn)
	const wanted = String(app || '').trim()
	if (!shell || wanted === '') {
		return null
	}
	return contributionOf(shell, wanted)
}

/**
 * @param {object} shell The shell's data.
 * @param {string} wanted The app.
 * @return {object|null} The app's contribution, or null.
 */
function contributionOf(shell, wanted) {
	if (!Array.isArray(shell.contributions)) {
		return null
	}
	return shell.contributions.find((entry) => entry?.app === wanted) || null
}

/**
 * A collection the app's contribution declares, by its id.
 *
 * @param {object|null} mijn The shell's data.
 * @param {string} app The app the placement names.
 * @param {string} id The collection the placement names.
 * @return {object|null} The collection, or null when the contribution does not declare it.
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
 */
export function ownCollection(mijn, app, id) {
	const contribution = ownContribution(mijn, app)
	const wanted = String(id || '').trim()
	if (!contribution || wanted === '') {
		return null
	}
	return findById(contribution.collections, wanted)
}

/**
 * @param {Array<object>|undefined} list Entries that carry an `id`.
 * @param {string} id The id wanted.
 * @return {object|null} The entry, or null.
 */
function findById(list, id) {
	return (list || []).find((entry) => entry?.id === id) || null
}

/**
 * The first block of a kind on one page of the app's contribution: the
 * calendar a calendar widget draws, the figures a figures widget draws.
 *
 * @param {object|null} mijn The shell's data.
 * @param {string} app The app the placement names.
 * @param {string} page The page the placement names.
 * @param {string} type The block type.
 * @return {object|null} The block, or null.
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
 */
export function ownBlock(mijn, app, page, type) {
	const contribution = ownContribution(mijn, app)
	const wanted = String(page || '').trim()
	if (!contribution || wanted === '') {
		return null
	}
	return blockOfType(findById(contribution.pages, wanted), type)
}

/**
 * @param {object|undefined} page A page of the contribution.
 * @param {string} type The block type.
 * @return {object|null} The page's first block of that type, or null.
 */
function blockOfType(page, type) {
	return (page?.blocks || []).find((block) => block?.type === type) || null
}

/**
 * @param {object} shell The shell's data.
 * @param {string} method The api method.
 * @return {boolean} Whether the shell's api offers it.
 */
function canFetch(shell, method) {
	return typeof shell.api[method] === 'function'
}

/**
 * Read one collection's rows through the shell's subject-scoped api. A read
 * that failed answers null, so the widget can say it could not be loaded
 * rather than that there is nothing (REQ-SMO-009).
 *
 * @param {object|null} mijn The shell's data.
 * @param {object|null} collection A collection `ownCollection` found.
 * @return {Promise<Array<object>|null>} The rows, or null.
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
 */
export async function ownRows(mijn, collection) {
	const shell = ownShell(mijn)
	if (!shell || !collection || !canFetch(shell, 'fetchCollection')) {
		return null
	}
	return fetchedRows(shell, collection)
}

/**
 * @param {object} shell The shell's data.
 * @param {object} collection A collection `ownCollection` found.
 * @return {Promise<Array<object>|null>} The rows, null when the read failed.
 */
async function fetchedRows(shell, collection) {
	try {
		const rows = await shell.api.fetchCollection(collection, { orNull: true })
		return Array.isArray(rows) ? rows : null
	} catch {
		return null
	}
}

/**
 * The papers every row of a collection lists, through the per-object documents
 * route that proves the row is the visitor's before the app is asked
 * (REQ-SCR-002). Each paper is one row `{id, title, date, group, paper}`, where
 * `paper` holds the row id and the listed entry the download needs. A read that
 * failed answers null, as {@link ownRows} does.
 *
 * @param {object|null} mijn The shell's data.
 * @param {{collection: object|null, rows: Array<object>}} read A collection `ownCollection` found and its rows.
 * @return {Promise<Array<object>|null>} The papers, or null.
 * @spec openspec/changes/client-documents-overview/specs/client-documents-overview/spec.md#requirement-the-documents-page-lists-the-papers-of-a-collection-s-rows-req-cdo-007
 */
export async function ownPapers(mijn, read) {
	const shell = papersShell(mijn, read.collection)
	if (!shell) {
		return null
	}
	const lists = []
	for (const id of rowIds(read.rows)) {
		lists.push(await listedPapers(shell, { collection: read.collection, id }))
	}
	return lists.includes(null) ? null : lists.flat()
}

/**
 * @param {object|null} mijn The shell's data.
 * @param {object|null} collection The collection.
 * @return {object|null} The shell when it can list a row's papers, else null.
 */
function papersShell(mijn, collection) {
	const shell = ownShell(mijn)
	return shell && collection && canFetch(shell, 'fetchCollectionDocuments')
		? shell
		: null
}

/**
 * @param {Array<object>|undefined} rows The rows.
 * @return {Array<string>} Their ids, a row without one left out.
 */
function rowIds(rows) {
	return (Array.isArray(rows) ? rows : []).map(rowId).filter((id) => id !== '')
}

/**
 * @param {object} shell The shell's data.
 * @param {{collection: object, id: string}} row The collection and the row id.
 * @return {Promise<Array<object>|null>} The row's papers, null when the read failed.
 */
async function listedPapers(shell, row) {
	try {
		const answer = await shell.api.fetchCollectionDocuments(
			row.collection,
			row.id,
		)
		return Array.isArray(answer?.documents)
			? papersOfRow(answer.documents, row.id)
			: null
	} catch {
		return null
	}
}

/**
 * @param {Array<unknown>} documents The entries the app listed for the row.
 * @param {string} id The row id.
 * @return {Array<object>} One paper per entry with an id.
 */
function papersOfRow(documents, id) {
	return documents
		.filter(
			(entry) =>
				entry && typeof entry === 'object' && String(entry.id || '') !== '',
		)
		.map((entry) => ({
			id: `${id}:${entry.id}`,
			title: entry.title,
			date: entry.date,
			group: entry.group,
			paper: { rowId: id, entry },
		}))
}

/**
 * @param {Array<string>|undefined} ids The collection ids.
 * @return {Array<string>} The ids, each once.
 */
function uniqueIds(ids) {
	return [...new Set(ids || [])]
}

/**
 * Read the rows of several collections into a store keyed by collection id,
 * `{[id]: {objects}}`, the shape `calendarItems()` reads. A collection the
 * contribution does not declare is skipped.
 *
 * @param {object|null} mijn The shell's data.
 * @param {string} app The app.
 * @param {Array<string>} ids The collection ids.
 * @return {Promise<{store: object, failed: boolean}>} The store and whether a read failed.
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
 */
export async function ownStore(mijn, app, ids) {
	const store = {}
	let failed = false
	for (const id of uniqueIds(ids)) {
		const collection = ownCollection(mijn, app, id)
		if (!collection) {
			continue
		}
		const rows = await ownRows(mijn, collection)
		failed = failed || rows === null
		store[id] = { objects: rows ?? [] }
	}
	return { store, failed }
}

/**
 * A row's id, as the scoped reads answer it.
 *
 * @param {object|null} row The row.
 * @return {string} Its id, or ''.
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
 */
export function rowId(row) {
	return String(row?.id || row?.uuid || row?.['@self']?.id || '')
}

/**
 * The row the route names, among the visitor's own rows only: a page at
 * `/zaak/<id>` cannot open somebody else's record, because it is never in
 * the list the scoped read answered.
 *
 * @param {Array<object>|null} rows The visitor's rows.
 * @param {string} id The id from the route.
 * @return {object|null} The row, or null.
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
 */
export function ownRecord(rows, id) {
	const wanted = String(id || '')
	if (wanted === '' || !Array.isArray(rows)) {
		return null
	}
	return rows.find((row) => rowId(row) === wanted) || null
}

/**
 * @param {object} route One of the shell's sign-in routes.
 * @return {boolean} Whether it has an address and words.
 */
function isWay(route) {
	return (
		Boolean(route)
		&& typeof route.href === 'string'
		&& route.href !== ''
		&& typeof route.label === 'string'
		&& route.label.trim() !== ''
	)
}

/**
 * The ways in a signed-out prompt offers: the portal's own, as the shell
 * derived them, never an address a placement typed.
 *
 * @param {Array<object>} routes The shell's sign-in routes, `{key?, mode, label, href}`.
 * @return {Array<{id: string, label: string, href: string}>} The ways in.
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
 */
export function signInWays(routes) {
	return (Array.isArray(routes) ? routes : []).filter(isWay).map((route) => ({
		id: String(route.key || route.mode || route.label),
		label: route.label.trim(),
		href: wayLinkHref(route, sitePath('/mijn')),
	}))
}

/**
 * @param {object} item One authored figure.
 * @param {number} index Its place in the list.
 * @return {{field: string, label: string, value: (number|string)}|null} The card, null without a label or a value.
 */
function figureCard(item, index) {
	const label = String(item?.label ?? '').trim()
	if (label === '' || !isFigureValue(item?.value)) {
		return null
	}
	return { field: `figure${index}`, label, value: item.value }
}

/**
 * @param {unknown} value An authored figure's value.
 * @return {boolean} Whether it is a number or a string.
 */
function isFigureValue(value) {
	return typeof value === 'number' || typeof value === 'string'
}

/**
 * Authored figures as the one row and the cards `KpiCards` draws: each
 * `{value, label}` with a label becomes a card over its own field.
 *
 * @param {Array<object>} items The authored figures.
 * @return {{cards: Array<{field: string, label: string}>, row: object|null}} The cards and their row.
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
 */
export function authoredFigures(items) {
	const cards = []
	const row = {}
	;(Array.isArray(items) ? items : []).forEach((item, index) => {
		const figure = figureCard(item, index)
		if (figure !== null) {
			cards.push({ field: figure.field, label: figure.label })
			row[figure.field] = figure.value
		}
	})
	return { cards, row: cards.length > 0 ? row : null }
}

/** The states a step may be in; anything else is still to come. */
const STEP_STATES = ['done', 'current', 'upcoming']

/**
 * @param {object} step One authored step.
 * @return {string} Its state, `upcoming` when unwritten or unknown.
 */
function stepState(step) {
	return STEP_STATES.includes(step?.state) ? step.state : 'upcoming'
}

/**
 * Authored steps as `ProcessSteps` draws them: a label each, a state of
 * done, current or upcoming, and the line under it.
 *
 * @param {Array<object>} steps The authored steps, `{label, state?, text?, date?}`.
 * @return {Array<{label: string, state: string, description: string, date: string}>} The steps.
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
 */
export function authoredSteps(steps) {
	return (Array.isArray(steps) ? steps : [])
		.map((step) => ({
			label: String(step?.label ?? '').trim(),
			state: stepState(step),
			description: String(step?.text ?? step?.description ?? '').trim(),
			date: typeof step?.date === 'string' ? step.date : '',
		}))
		.filter((step) => step.label !== '')
}

/**
 * Authored files as links: a label each and an address the site may link
 * to (http, https, mailto, tel or a path in this site), so a file list
 * cannot carry a `javascript:` address.
 *
 * @param {Array<object>} files The authored files, `{label, href, line?}`.
 * @return {Array<{label: string, href: string, line: string}>} The files.
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-every-nl-design-system-component-must-be-placeable-or-carry-a-reason-req-snw-010
 */
export function authoredFiles(files) {
	return (Array.isArray(files) ? files : [])
		.map((file) => ({
			label: String(file?.label ?? '').trim(),
			link: authoredLink(file?.href),
			line: String(file?.line ?? '').trim(),
		}))
		.filter((file) => file.label !== '' && file.link !== null)
		.map((file) => ({
			label: file.label,
			href: file.link.href,
			line: file.line,
		}))
}

/**
 * The route a chosen record opens: the authored page route with the record's
 * id after it, or '' when the placement names no in-site route.
 *
 * @param {string} route The authored route.
 * @param {string} id The chosen record's id.
 * @return {string} The route, or ''.
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
 */
export function recordRouteOf(route, id) {
	const base = String(route || '')
		.trim()
		.replace(/\/+$/, '')
	if (!/^\/[^/]/.test(base) || String(id || '') === '') {
		return ''
	}
	return `${base}/${encodeURIComponent(id)}`
}

/**
 * The visitor's open portal tasks, through the shell's api's task proxy.
 * A refused or failed read answers null, never "nothing to do".
 *
 * @param {object|null} mijn The shell's data.
 * @return {Promise<Array<object>|null>} The tasks, or null.
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
 */
export async function portalTaskRows(mijn) {
	const shell = ownShell(mijn)
	if (!shell || !canFetch(shell, 'fetchTasks')) {
		return null
	}
	try {
		return taskResults(await shell.api.fetchTasks())
	} catch {
		return null
	}
}

/**
 * @param {object|undefined} page The page of tasks the api answered.
 * @return {Array<object>|null} The tasks, null when the read failed.
 */
function taskResults(page) {
	return Array.isArray(page?.results) && page.failed !== true ? page.results : null
}
