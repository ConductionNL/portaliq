// SPDX-License-Identifier: EUPL-1.2
//
// A notification's link opens the record it is about
// (inbox-notifications-and-preferences, REQ-NAP-005).
//
// The e-mail and the inbox link carry `#open=<app>/<collection>/<id>`. The
// shell reads and strips it on load, the way it reads `#token=`, and keeps it
// in sessionStorage so it survives the sign-in round trip. Signed in, it opens
// the page that shows that app's collection and preselects the row. The row is
// still read through the resident's own scoped read, so a forwarded link to
// someone else's record opens nothing of it.
//
// Imports nothing, so tests/open-record.spec.mjs runs it as a plain node script.
//
// @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-notification-leads-to-the-record-req-nap-005

export const OPEN_STORAGE_KEY = 'portaliq.openRecord'

const PREFIX = '#open='

/**
 * The three parts of an open fragment, or null.
 *
 * @param {string} hash The location hash.
 * @return {string[]|null}
 */
function fragmentParts(hash) {
	if (typeof hash !== 'string' || !hash.startsWith(PREFIX)) {
		return null
	}
	const parts = hash.slice(PREFIX.length).split('/')
	return parts.length === 3 && !parts.includes('') ? parts : null
}

/**
 * The record a fragment names, or null.
 *
 * @param {string} hash The location hash.
 * @return {{app: string, collection: string, id: string}|null}
 */
export function parseOpenFragment(hash) {
	const parts = fragmentParts(hash)
	if (!parts) {
		return null
	}
	try {
		const [app, collection, id] = parts.map((p) => decodeURIComponent(p))
		return { app, collection, id }
	} catch {
		return null
	}
}

/**
 * Read the target from the address, or from before the sign-in.
 *
 * A fragment in the address wins: it is stripped from the address bar and
 * kept in storage. Without one, a target kept before the sign-in comes back.
 *
 * @param {{hash: string, pathname: string, search: string}} location The location.
 * @param {{replaceState: Function}} history The history.
 * @param {{getItem: Function, setItem: Function, removeItem: Function}|null} storage sessionStorage.
 * @return {{app: string, collection: string, id: string}|null}
 */
export function consumeOpenTarget(location, history, storage) {
	const fromHash = parseOpenFragment(location?.hash || '')
	if (!fromHash) {
		return keptOpenTarget(storage)
	}
	try {
		history?.replaceState(
			null,
			'',
			`${location.pathname || ''}${location.search || ''}`,
		)
	} catch {
		// An address bar that cannot be rewritten still opens the record.
	}
	try {
		storage?.setItem(OPEN_STORAGE_KEY, JSON.stringify(fromHash))
	} catch {
		// Without storage the target lives as long as this page.
	}
	return fromHash
}

/**
 * @param {*} value A parsed target.
 * @return {boolean} Whether it names an app, collection and id.
 */
function isOpenTarget(value) {
	return Boolean(
		value
		&& typeof value.app === 'string'
		&& typeof value.collection === 'string'
		&& typeof value.id === 'string',
	)
}

/**
 * The target kept before the sign-in, or null.
 *
 * @param {{getItem: (key: string) => string|null}|null} storage sessionStorage.
 * @return {{app: string, collection: string, id: string}|null}
 */
function keptOpenTarget(storage) {
	try {
		const kept = JSON.parse(storage?.getItem(OPEN_STORAGE_KEY) || 'null')
		if (isOpenTarget(kept)) {
			return kept
		}
	} catch {
		// A mangled entry opens nothing.
	}
	return null
}

/**
 * Forget the kept target once it has been opened.
 *
 * @param {{removeItem: Function}|null} storage sessionStorage.
 * @return {void}
 */
export function forgetOpenTarget(storage) {
	try {
		storage?.removeItem(OPEN_STORAGE_KEY)
	} catch {
		// Nothing to forget.
	}
}

/**
 * The nav key of the page that shows this app's collection, or null: a page
 * with a list or detail block on it first, else its record page.
 *
 * @param {Array<object>} nav The shell's nav entries.
 * @param {{app: string, collection: string}} target The target.
 * @return {string|null}
 */
export function navKeyFor(nav, target) {
	const entries = (nav || []).filter(
		(entry) => entry.page && entry.contribution?.app === target?.app,
	)
	// A page with a list or detail block on the collection keeps precedence.
	const list = entries.find((entry) =>
		(entry.page.blocks || []).some(
			(block) =>
				block.collection === target.collection
				&& ['collection', 'citizenCase', 'detail'].includes(block.type),
		),
	)
	if (list) {
		return list.key
	}
	// Else the record page of that collection (site-mijn-omgeving-components
	// REQ-SMO-010).
	const record = entries.find(
		(entry) =>
			(entry.page.record || entry.page.records)?.collection
			=== target.collection,
	)
	return record ? record.key : null
}

/**
 * Whether a nav entry shows a collection only as its record page, so a link
 * to one record opens on that record's route (`<page route>/<id>`).
 *
 * @param {object} entry The nav entry.
 * @param {string} collection The collection id.
 * @return {boolean}
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-opening-a-record-must-land-on-its-record-page-with-that-record-chosen-req-smo-010
 */
export function opensAsRecordPage(entry, collection) {
	if (!entry?.page) {
		return false
	}
	// A detail block shows the record itself and lists nothing, so a record
	// page that draws its facts with one is still the record page (board
	// zuidwaard/PtQuoteAccept: the quote's facts above its lines).
	const listed = (entry.page.blocks || []).some(
		(block) =>
			block.collection === collection
			&& ['collection', 'citizenCase'].includes(block.type),
	)
	return (
		!listed
		&& (entry.page.record || entry.page.records)?.collection === collection
	)
}

/**
 * The row with this id in the resident's own loaded list, or null.
 *
 * @param {Array<object>} objects The collection's scoped rows.
 * @param {string} id The record id.
 * @return {object|null}
 */
export function rowFor(objects, id) {
	return (
		(objects || []).find(
			(row) => (row.id || row.uuid || row['@self']?.id) === id,
		) || null
	)
}

/**
 * The nav entry a list row of this collection opens: another page of the
 * same app that is the collection's record page (REQ-SMO-010), or null. A
 * page that shows the row itself keeps it: the list's own page when it is
 * that record page, or when it carries a `detail` or `citizenCase` block on
 * the collection.
 *
 * @param {Array<object>} nav The shell's nav entries.
 * @param {object|null} current The nav entry of the page the list is on.
 * @param {object|null} page The page the list is on.
 * @param {{app: string, collection: string}} target The row's app and collection.
 * @return {object|null}
 * @spec openspec/changes/list-row-opens-its-record-page/specs/site-mijn-omgeving/spec.md#requirement-a-list-row-opens-its-collections-record-page
 */
export function recordPageForRow(nav, current, page, target) {
	if (!target?.app || !target?.collection) {
		return null
	}
	if (showsRowItself(shownPage(page, current), target.collection)) {
		return null
	}
	const found = (nav || []).find((entry) =>
		isOtherRecordPage(entry, { current, target }),
	)
	return found || null
}

/**
 * @param {object|null} page The page the list is on.
 * @param {object|null} current The nav entry of that page.
 * @return {object} The page, or an empty one.
 */
function shownPage(page, current) {
	return page || current?.page || {}
}

/**
 * Whether a nav entry is another page of the target's app that is the
 * target collection's record page.
 *
 * @param {object} entry The nav entry.
 * @param {{current: object|null, target: {app: string, collection: string}}} where The nav entry of the page the list is on, and the row's app and collection.
 * @return {boolean}
 */
function isOtherRecordPage(entry, where) {
	const { current, target } = where
	if (entry === current || (current?.key && entry.key === current.key)) {
		return false
	}
	return (
		entry.contribution?.app === target.app
		&& opensAsRecordPage(entry, target.collection)
	)
}

/**
 * Whether a page shows a chosen row of a collection itself: it is that
 * collection's record page, or it carries a `detail` or `citizenCase` block
 * on it.
 *
 * @param {object} page The page.
 * @param {string} collection The collection id.
 * @return {boolean}
 */
function showsRowItself(page, collection) {
	if ((page.record || page.records)?.collection === collection) {
		return true
	}
	return (page.blocks || []).some(
		(block) =>
			block?.collection === collection
			&& ['detail', 'citizenCase'].includes(block.type),
	)
}

/**
 * The link a block draws beside its heading (`headLink`): the words and the
 * nav entry of the page it opens. The page is named by its id and, when it
 * belongs to another app than the block's, by that app ("Facturen" above a
 * project's money opens the invoice app's page). A link without words, or to
 * a page the resident is not offered, is no link at all.
 *
 * @param {Array<object>} nav The resident's navigation entries.
 * @param {object} block The block.
 * @param {string} app The app that contributes the block.
 * @param {string} [locale] The visitor's language: its words from `labels`
 *   when the link declares them ("All tickets"), else `label`.
 * @return {{label: string, entry: object}|null} The link, or null.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-link-to-another-page-beside-its-heading
 */
export function headLinkEntry(nav, block, app, locale = '') {
	const link = headLinkOf(block, app, locale)
	const entry = link && findNavEntry(nav, link)
	return entry ? { label: link.label, entry } : null
}

/**
 * The words, owning app and page id of a block's head link, or null when it
 * has no words.
 *
 * @param {object} block The block.
 * @param {string} app The app that contributes the block.
 * @param {string} [locale] The visitor's language.
 * @return {{label: string, owner: string, page: string}|null}
 */
function headLinkOf(block, app, locale = '') {
	const link = block?.headLink
	if (!link || typeof link !== 'object') {
		return null
	}
	const own = locale && link.labels ? link.labels[locale] : ''
	const label = String(own || link.label || '').trim()
	return label === '' ? null : { label, ...headLinkTarget(link, app) }
}

/**
 * @param {object} link The head link.
 * @param {string} app The app that contributes the block.
 * @return {{owner: string, page: string}} The app and page id it names.
 */
function headLinkTarget(link, app) {
	return {
		owner: String(link.app || app || ''),
		page: String(link.page || ''),
	}
}

/**
 * The nav entry of a page of an app.
 *
 * @param {Array<object>} nav The navigation entries.
 * @param {{owner: string, page: string}} link The contributing app and the page id.
 * @return {object|undefined} The entry.
 */
function findNavEntry(nav, link) {
	const { owner, page } = link
	if (owner === '' || page === '') {
		return undefined
	}
	return (nav || []).find(
		(candidate) =>
			candidate.contribution?.app === owner && candidate.page?.id === page,
	)
}
