// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What a `figures` block shows (portal-declared-overview): a row of key
// figures, each a label and a value read from a collection the portal names.
// A figure whose source is absent or cannot be read shows the portal's calm
// empty value, never an error and never a zero it cannot vouch for. Plain
// functions without Vue, so node tests them.
//
// @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value

/** The empty value when the portal names none. */
export const DEFAULT_EMPTY = '–'

/**
 * A text in the page language: `texts[locale]` (or its language), else `text`.
 *
 * @param {string} text The text.
 * @param {object|null} texts The text per language.
 * @param {string} locale The page language.
 * @return {string} The text, or ''.
 */
function textIn(text, texts, locale) {
	const lang = String(locale || '')
	const all =
		texts && typeof texts === 'object' && !Array.isArray(texts) ? texts : {}
	const own = all[lang] ?? all[lang.split('-')[0]]
	if (typeof own === 'string' && own !== '') {
		return own
	}
	return typeof text === 'string' ? text : ''
}

/**
 * The source of a figure, or null: `{app, collection, field, where}`.
 * A source needs a collection; `where` is `{field, in: [...]}`.
 *
 * @param {object|null} source The figure's `source`.
 * @return {object|null} The source.
 */
export function sourceOf(source) {
	if (!source || typeof source !== 'object' || Array.isArray(source)) {
		return null
	}
	const collection = typeof source.collection === 'string' ? source.collection : ''
	if (collection === '') {
		return null
	}
	const where =
		source.where
		&& typeof source.where.field === 'string'
		&& Array.isArray(source.where.in)
			? { field: source.where.field, in: source.where.in.map(String) }
			: null
	return {
		app: typeof source.app === 'string' ? source.app : '',
		collection,
		field: typeof source.field === 'string' ? source.field : '',
		where,
	}
}

/**
 * The figures of a block in the page language, in order. A figure without
 * a label is left out.
 *
 * @param {Array<object>|null} figures The block's `figures`.
 * @param {string} locale The page language.
 * @return {Array<object>} `{key, label, empty, note, emptyNote, state, source}`.
 */
export function figuresIn(figures, locale) {
	return (Array.isArray(figures) ? figures : [])
		.map((figure, i) => {
			const label = textIn(figure?.label, figure?.labels, locale)
			return {
				key:
					typeof figure?.key === 'string' && figure.key !== ''
						? figure.key
						: `figure-${i}`,
				label,
				empty:
					textIn(figure?.empty, figure?.empties, locale) || DEFAULT_EMPTY,
				note: textIn(figure?.note, figure?.notes, locale),
				emptyNote: textIn(figure?.emptyNote, figure?.emptyNotes, locale),
				state: textIn(figure?.state, figure?.states, locale),
				source: sourceOf(figure?.source),
			}
		})
		.filter((figure) => figure.label !== '')
}

/**
 * The value a figure shows: a count of the rows (that match `where`), or
 * one field of the first row; the empty value without a source, while the
 * rows are unknown or when they could not be read.
 *
 * @param {object} figure A figure from {@link figuresIn}.
 * @param {Array<object>|null} rows The source's rows, or null when unknown.
 * @param {boolean} [failed] Whether reading the rows failed.
 * @return {{value: string, known: boolean}} The value and whether it is real.
 */
export function figureValueOf(figure, rows, failed = false) {
	const empty = { value: figure?.empty || DEFAULT_EMPTY, known: false }
	const source = figure?.source
	if (!source || failed || !Array.isArray(rows)) {
		return empty
	}
	if (source.field) {
		const value = rows[0]?.[source.field]
		if (typeof value === 'number' && Number.isFinite(value)) {
			return { value: String(value), known: true }
		}
		return typeof value === 'string' && value.trim() !== ''
			? { value: value.trim(), known: true }
			: empty
	}
	const matching = source.where
		? rows.filter((row) =>
				source.where.in.includes(String(row?.[source.where.field] ?? '')),
			)
		: rows
	return { value: String(matching.length), known: true }
}

/**
 * The collections a block's figures read, once each, as `app:collection`.
 *
 * @param {Array<object>} figures The figures from {@link figuresIn}.
 * @return {Array<{app: string, collection: string}>} The sources.
 */
export function figureSources(figures) {
	const seen = new Map()
	for (const figure of Array.isArray(figures) ? figures : []) {
		const source = figure?.source
		if (source) {
			seen.set(`${source.app}:${source.collection}`, {
				app: source.app,
				collection: source.collection,
			})
		}
	}
	return [...seen.values()]
}

/**
 * The collection a figure's source reads, from the contributions aggregate:
 * the collection of that id in the contribution of that app, or null when
 * the app does not contribute or has no such collection.
 *
 * @param {{app: string, collection: string}|null} source The source.
 * @param {Array<object>|null} contributions The contributions.
 * @return {object|null} The collection.
 */
export function figureCollectionOf(source, contributions) {
	if (!source || !source.collection) {
		return null
	}
	const contribution = (Array.isArray(contributions) ? contributions : []).find(
		(one) => one?.app === source.app,
	)
	const collection = (contribution?.collections || []).find(
		(one) => one?.id === source.collection,
	)
	return collection || null
}

/**
 * The note under a figure: its `note` while the figure has a value; while it
 * is empty its own `emptyNote`, or none. Under the empty value the note
 * repeated it ("Geen open facturen / open facturen").
 *
 * @param {object} figure A figure from {@link figuresIn}.
 * @param {boolean} known Whether the figure has a real value.
 * @return {string} The note, possibly empty.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
 */
export function figureNoteOf(figure, known) {
	return (known ? figure?.note : figure?.emptyNote) || ''
}
