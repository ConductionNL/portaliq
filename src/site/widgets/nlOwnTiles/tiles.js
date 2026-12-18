// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The overview's tiles (client-environment-status task 8, REQ-CES-013): which
// tiles a portal shows and in which order is the placement's configuration;
// each tile reads its number from the collection of the app that owns it, so
// two portals draw their own rows of tiles through one code path. A tile
// whose source does not answer says so instead of showing a number.

import { authoredLink } from '../../components/mijn/links.js'

/** At most this many tiles in one row. */
export const MAX_TILES = 8

/**
 * The tiles a placement names, cleaned: each needs a label, an app and a
 * collection; `value` is `count` (the number of matching rows, the default)
 * or a field of the first matching row; `where` narrows the rows by exact
 * field values; `stateField` names the field whose value is the state label.
 *
 * @param {unknown} tiles The placement's `tiles`.
 * @return {Array<{key: string, label: string, app: string, collection: string, value: string, where: object, stateField: string, state: string, note: string, link: object|null}>}
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
 */
export function authoredTiles(tiles) {
	if (!Array.isArray(tiles)) {
		return []
	}
	const out = []
	for (const [index, tile] of tiles.entries()) {
		const authored = authoredTile(tile, index)
		if (!authored) {
			continue
		}
		out.push(authored)
		if (out.length === MAX_TILES) {
			break
		}
	}
	return out
}

/**
 * @param {object} tile The authored tile.
 * @return {string} What the tile shows, `count` when unwritten.
 */
function valueOf(tile) {
	return text(tile.value) || 'count'
}

/**
 * @param {object} tile The authored tile.
 * @return {object} Its `where` when it is an object, else {}.
 */
function whereOf(tile) {
	const narrowed =
		tile.where && typeof tile.where === 'object' && !Array.isArray(tile.where)
	return narrowed ? tile.where : {}
}

/**
 * One tile as authored, or null when it lacks a label, an app or a collection.
 *
 * @param {unknown} tile The authored tile.
 * @param {number} index Its position, for a key when it has none.
 * @return {object|null} The cleaned tile.
 */
function authoredTile(tile, index) {
	if (!tile || typeof tile !== 'object') {
		return null
	}
	const label = text(tile.label)
	const app = text(tile.app)
	const collection = text(tile.collection)
	if ([label, app, collection].includes('')) {
		return null
	}
	return {
		key: text(tile.key) || `${app}:${collection}:${index}`,
		label,
		app,
		collection,
		value: valueOf(tile),
		where: whereOf(tile),
		stateField: text(tile.stateField),
		state: text(tile.state),
		note: text(tile.note),
		link: authoredLink(tile.href),
	}
}

/**
 * The distinct sources the tiles read, each once.
 *
 * @param {Array<{app: string, collection: string}>} tiles Tiles from `authoredTiles`.
 * @return {Array<{id: string, app: string, collection: string}>}
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
 */
export function tileSources(tiles) {
	const seen = new Map()
	for (const tile of tiles) {
		const id = sourceId(tile)
		if (!seen.has(id)) {
			seen.set(id, { id, app: tile.app, collection: tile.collection })
		}
	}
	return [...seen.values()]
}

/**
 * The key a tile's source is read under.
 *
 * @param {{app: string, collection: string}} tile A tile.
 * @return {string}
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
 */
export function sourceId(tile) {
	return `${tile.app}:${tile.collection}`
}

/**
 * What each tile draws, from the rows its source answered. A source that is
 * missing from `answers` or answered null did not answer: the tile keeps its
 * label and link, shows no number and says it is not available.
 *
 * @param {Array<object>} tiles Tiles from `authoredTiles`.
 * @param {Object<string, Array<object>|null>} answers Rows per source id.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} [locale] The page's BCP 47 tag, for the number.
 * @return {Array<{key: string, label: string, number: string, state: string, note: string, href: string, route: string, absent: boolean}>}
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
 */
export function tileItems(tiles, answers, tr, locale = 'nl') {
	return tiles.map((tile) => {
		const rows = answers?.[sourceId(tile)]
		const base = {
			key: tile.key,
			label: tile.label,
			href: tile.link?.href || '',
			route: tile.link?.route || '',
		}
		return Array.isArray(rows)
			? answeredTile(base, tile, rows, locale)
			: {
					...base,
					number: '',
					state: '',
					note: tr('Not available right now.'),
					absent: true,
				}
	})
}

/**
 * @param {object} base The tile's key, label and link.
 * @param {object} tile The tile.
 * @param {Array<object>} rows The rows its source answered.
 * @param {string} locale The page's BCP 47 tag.
 * @return {object} What the tile draws.
 */
function answeredTile(base, tile, rows, locale) {
	const matching = rows.filter((row) => matches(row, tile.where))
	const first = matching[0] || null
	const state =
		tile.stateField !== '' ? text(first?.[tile.stateField]) : tile.state
	return {
		...base,
		number:
			tile.value === 'count'
				? formatNumber(matching.length, locale)
				: figure(first?.[tile.value], locale),
		state,
		note: tile.note,
		absent: false,
	}
}

/**
 * Whether a row carries every value `where` names.
 *
 * @param {object} row A row.
 * @param {object} where Field values.
 * @return {boolean}
 */
function matches(row, where) {
	if (!row || typeof row !== 'object') {
		return false
	}
	return Object.entries(where).every(
		([field, value]) => String(row[field] ?? '') === String(value),
	)
}

/**
 * A field's value as the tile's number: a number in the page's format, a
 * text as it is, nothing as an empty string.
 *
 * @param {unknown} value The value.
 * @param {string} locale The BCP 47 tag.
 * @return {string}
 */
function figure(value, locale) {
	if (typeof value === 'number' && Number.isFinite(value)) {
		return formatNumber(value, locale)
	}
	return text(value)
}

/**
 * A number in the page's format.
 *
 * @param {number} value The number.
 * @param {string} locale The BCP 47 tag.
 * @return {string}
 */
function formatNumber(value, locale) {
	try {
		return new Intl.NumberFormat(locale || 'nl', {
			maximumFractionDigits: 2,
		}).format(value)
	} catch {
		return String(value)
	}
}

/**
 * A trimmed string, or '' for anything that is not a string or number.
 *
 * @param {unknown} value The value.
 * @return {string}
 */
function text(value) {
	return typeof value === 'string' || typeof value === 'number'
		? String(value).trim()
		: ''
}
