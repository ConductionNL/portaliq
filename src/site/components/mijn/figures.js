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

import { authoredLink } from './links.js'

/** The empty value when the portal names none. */
export const DEFAULT_EMPTY = '–'

/**
 * @param {unknown} texts The authored text per language.
 * @return {object} The texts when they are an object that is not an array, else {}.
 */
function textsObject(texts) {
	return texts && typeof texts === 'object' && !Array.isArray(texts) ? texts : {}
}

/**
 * A text in the page language: `texts[locale]` (or its language), else `text`.
 *
 * @param {string} text The text.
 * @param {{texts: object|null, locale: string}} per The text per language and the page language.
 * @return {string} The text, or ''.
 */
function textIn(text, per) {
	const { texts, locale } = per
	const lang = String(locale || '')
	const all = textsObject(texts)
	const own = all[lang] ?? all[lang.split('-')[0]]
	return isText(own) ? own : stringOr(text)
}

/**
 * @param {unknown} value A value.
 * @return {boolean} Whether it is a non-empty string.
 */
function isText(value) {
	return typeof value === 'string' && value !== ''
}

/**
 * @param {unknown} value A value.
 * @return {string} It when it is a string, else ''.
 */
function stringOr(value) {
	return typeof value === 'string' ? value : ''
}

/** How a field figure folds its rows: average or add up a number, or the next date. */
const AGGREGATES = ['mean', 'sum', 'soonest']

/** How a field figure writes its number: `bytes` as kB, MB, GB or TB. */
const FORMATS = ['bytes']

/** The units of a byte count, each a thousand times the one before. */
const BYTE_UNITS = ['B', 'kB', 'MB', 'GB', 'TB', 'PB']

/**
 * The source of a figure, or null: `{app, collection, field, aggregate,
 * decimals, suffix, format, where}`. A source needs a collection; `where` is
 * `{field, in: [...]}`; `aggregate` (mean, soonest) and `format` (bytes)
 * only go with a field.
 *
 * @param {object|null} source The figure's `source`.
 * @return {object|null} The source.
 */
export function sourceOf(source) {
	const collection = isPlainObject(source) ? textOf(source.collection) : ''
	if (collection === '') {
		return null
	}
	const field = textOf(source.field)
	return {
		app: textOf(source.app),
		collection,
		field,
		aggregate: aggregateOf(source, field),
		decimals: decimalsOf(source.decimals),
		...affixesOf(source),
		format: formatOf(source, field),
		where: whereOf(source.where),
	}
}

/**
 * The text a number fold writes before and after its value ("€ ", "%").
 *
 * @param {object} source The figure's `source`.
 * @return {{prefix: string, suffix: string}} The affixes, '' when not a text.
 */
function affixesOf(source) {
	return { prefix: textOf(source.prefix), suffix: textOf(source.suffix) }
}

/**
 * @param {unknown} value The value.
 * @return {boolean} True for an object that is not an array.
 */
function isPlainObject(value) {
	return Boolean(value) && typeof value === 'object' && !Array.isArray(value)
}

/**
 * @param {object} source The figure's `source`.
 * @param {string} field The source's field.
 * @return {string} The format when the source has a field and it is known, else ''.
 */
function formatOf(source, field) {
	return field !== '' && FORMATS.includes(source.format) ? source.format : ''
}

/**
 * A byte count in the page language with the largest unit that keeps it at
 * one or more, in steps of a thousand ("1,84 TB", "612 GB"), with at most
 * two decimals and none for bytes.
 *
 * @param {number} bytes The byte count.
 * @param {string} locale The page language.
 * @return {string} The text.
 */
export function bytesText(bytes, locale) {
	let value = Math.abs(bytes)
	let unit = 0
	while (value >= 1000 && unit < BYTE_UNITS.length - 1) {
		value /= 1000
		unit++
	}
	const decimals = unit === 0 ? 0 : 2
	const text = numberText(bytes < 0 ? -value : value, { decimals, locale })
	return `${text} ${BYTE_UNITS[unit]}`
}

/**
 * @param {number} value The number.
 * @param {{decimals: number, locale: string}} format The most decimals to show and the page language.
 * @return {string} The number in the page language, in plain digits when the language is unknown.
 */
function numberText(value, { decimals, locale }) {
	try {
		return new Intl.NumberFormat(locale || 'nl', {
			maximumFractionDigits: decimals,
		}).format(value)
	} catch {
		return String(Number(value.toFixed(decimals)))
	}
}

/**
 * A first-row field value written the way its source asks: a number as bytes
 * for `format: bytes`, anything else as it is.
 *
 * @param {object} source The figure's source.
 * @param {{value: unknown, locale: string}} reading The field's value and the page language.
 * @return {unknown} The value to show.
 */
function formattedValue(source, { value, locale }) {
	const number = bytesInput(source, value)
	return number === null ? value : bytesText(number, locale)
}

/**
 * @param {object} source The figure's source.
 * @param {unknown} value The field's value.
 * @return {number|null} The value as a byte count when the source asks for bytes and it is a number, else null.
 */
function bytesInput(source, value) {
	return source.format === 'bytes' ? finiteNumber(value) : null
}

/**
 * @param {unknown} value The value.
 * @return {number|null} The value as a finite number, or null for a boolean, null, '' or anything not a number.
 */
function finiteNumber(value) {
	if (typeof value === 'boolean' || value === null || value === '') {
		return null
	}
	const number = Number(value)
	return Number.isFinite(number) ? number : null
}

/**
 * @param {object} source The figure's `source`.
 * @param {string} field The source's field.
 * @return {string} The aggregate when the source has a field and it is known, else ''.
 */
function aggregateOf(source, field) {
	return field !== '' && AGGREGATES.includes(source.aggregate)
		? source.aggregate
		: ''
}

/**
 * A string as it is, or '' for anything else.
 *
 * @param {*} value The value.
 * @return {string} The text.
 */
function textOf(value) {
	return typeof value === 'string' ? value : ''
}

/**
 * The decimals of a figure: a whole number from 0 to 3, else null.
 *
 * @param {*} value The value.
 * @return {number|null} The decimals.
 */
function decimalsOf(value) {
	return Number.isInteger(value) && value >= 0 ? Math.min(value, 3) : null
}

/**
 * The `where` of a source (`{field, in: [...]}`), or null.
 *
 * @param {*} where The value.
 * @return {{field: string, in: Array<string>}|null} The filter.
 */
function whereOf(where) {
	return where && typeof where.field === 'string' && Array.isArray(where.in)
		? { field: where.field, in: where.in.map(String) }
		: null
}

/**
 * The average of a number field over the rows, in the page language with
 * the source's decimals and suffix ("99,96%"), or null without numbers.
 *
 * @param {object} source The figure's source.
 * @param {{rows: Array<object>, locale: string}} reading The rows and the page language.
 * @return {string|null} The value.
 */
function meanOf(source, { rows, locale }) {
	const numbers = numbersIn(rows, source.field)
	if (numbers.length === 0) {
		return null
	}
	const mean = numbers.reduce((sum, value) => sum + value, 0) / numbers.length
	return (
		meanText(mean, { decimals: source.decimals ?? 0, locale })
		+ (source.suffix || '')
	)
}

/**
 * The total of a number field over the rows, in the page language with the
 * source's decimals, prefix and suffix ("€ 4.840"), or null without numbers,
 * so no open invoice shows the calm empty value rather than a zero.
 *
 * @param {object} source The figure's source.
 * @param {{rows: Array<object>, locale: string}} reading The rows and the page language.
 * @return {string|null} The value.
 */
function sumOf(source, { rows, locale }) {
	const numbers = numbersIn(rows, source.field)
	if (numbers.length === 0) {
		return null
	}
	const total = numbers.reduce((sum, value) => sum + value, 0)
	return (
		(source.prefix || '')
		+ meanText(total, { decimals: source.decimals ?? 0, locale })
		+ (source.suffix || '')
	)
}

/**
 * The finite numbers of one field over the rows.
 *
 * @param {Array<object>} rows The rows.
 * @param {string} field The field.
 * @return {Array<number>} The numbers.
 */
function numbersIn(rows, field) {
	return rows
		.map((row) => row?.[field])
		.filter(
			(value) => value !== null && value !== '' && typeof value !== 'boolean',
		)
		.map(Number)
		.filter((value) => Number.isFinite(value))
}

/**
 * A mean as text in the page language, plain when Intl refuses the locale.
 *
 * @param {number} mean The mean.
 * @param {{decimals: number, locale: string}} shown The decimals to show and the page language.
 * @return {string} The text.
 */
function meanText(mean, shown) {
	const { decimals, locale } = shown
	try {
		return new Intl.NumberFormat(locale || 'nl', {
			minimumFractionDigits: decimals,
			maximumFractionDigits: decimals,
		}).format(mean)
	} catch {
		return mean.toFixed(decimals)
	}
}

/**
 * The row whose date in a field is the earliest still to come, or null.
 *
 * @param {object} source The figure's source.
 * @param {{rows: Array<object>, now: Date}} reading The rows and the moment that counts as now.
 * @return {{row: object, date: Date}|null} The row and its date.
 */
function soonestRowOf(source, { rows, now }) {
	const dated = rows
		.map((row) => ({ row, value: row?.[source.field] }))
		.filter(({ value }) => typeof value === 'string' && value.trim() !== '')
		.map(({ row, value }) => ({ row, date: new Date(value) }))
		.filter(
			({ date }) =>
				Number.isFinite(date.getTime()) && date.getTime() >= now.getTime(),
		)
		.sort((a, b) => a.date.getTime() - b.date.getTime())
	return dated.length === 0 ? null : dated[0]
}

/**
 * A date as day and short month in the page language ("18 dec").
 *
 * @param {Date} date The date.
 * @param {string} locale The page language.
 * @return {string} The day.
 */
function shortDayOf(date, locale) {
	try {
		return new Intl.DateTimeFormat(locale || 'nl', {
			day: 'numeric',
			month: 'short',
		})
			.format(date)
			.replace(/\.$/, '')
	} catch {
		return date.toISOString().slice(0, 10)
	}
}

/**
 * The earliest date in a field that is still to come, as day and short
 * month in the page language ("18 dec"), or null when none is.
 *
 * @param {object} source The figure's source.
 * @param {{rows: Array<object>, locale: string, now: Date}} reading The rows, the page language and the moment that counts as now.
 * @return {string|null} The value.
 */
function soonestOf(source, { rows, locale, now }) {
	const soonest = soonestRowOf(source, { rows, now })
	return soonest === null ? null : shortDayOf(soonest.date, locale)
}

/**
 * The figures of a block in the page language, in order. A figure without
 * a label is left out.
 *
 * @param {Array<object>|null} figures The block's `figures`.
 * @param {string} locale The page language.
 * @return {Array<object>} `{key, label, empty, note, noteFrom, emptyNote, state, source}`.
 */
export function figuresIn(figures, locale) {
	return (Array.isArray(figures) ? figures : [])
		.map((figure, i) => figureIn(figure, { i, locale }))
		.filter((figure) => figure.label !== '')
}

/**
 * One figure in the page language.
 *
 * @param {object} figure The figure as declared.
 * @param {{i: number, locale: string}} at Its place in the block and the page language.
 * @return {object} `{key, label, empty, note, noteFrom, emptyNote, state, source, link, against?, shareAsValue?}`.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
 */
function figureIn(figure, at) {
	const { i, locale } = at
	const text = (key, plural) =>
		textIn(figure?.[key], { texts: figure?.[plural], locale })
	return {
		key: figureKey(figure, i),
		label: text('label', 'labels'),
		empty: text('empty', 'empties') || DEFAULT_EMPTY,
		note: text('note', 'notes'),
		noteFrom: text('noteFrom', 'noteFroms'),
		noteCounted: text('noteCounted', 'noteCounteds'),
		counts: figureCountsOf(figure?.counts),
		emptyNote: text('emptyNote', 'emptyNotes'),
		unavailable: text('unavailable', 'unavailables'),
		state: text('state', 'states'),
		stateRules: stateRulesIn(figure?.stateRules, locale),
		source: sourceOf(figure?.source),
		link: figureLinkOf(figure?.href),
		against: againstOf(figure?.against),
		...shareAsValueOf(figure),
	}
}

/**
 * The page a figure opens: a path in the site, made the site's own address.
 * Anything that is not a path (`javascript:`, another site, a bare word) is
 * no link, and the figure stays plain text.
 *
 * @param {unknown} href The figure's declared `href`.
 * @return {{href: string, route: string}|null} The address and its route, or null.
 * @spec openspec/changes/figure-link/specs/site-mijn-omgeving/spec.md#requirement-a-key-figure-may-open-the-page-it-summarises
 */
export function figureLinkOf(href) {
	return typeof href === 'string' && /^\/(?!\/)\S*$/.test(href.trim())
		? authoredLink(href.trim())
		: null
}

/**
 * `{shareAsValue: true}` when a figure measured against a second source
 * shows its share of it as its value ("92%" in place of "1,84 TB", board
 * commonground/PtStart), else nothing.
 *
 * @param {object|null} figure The declared figure.
 * @return {{shareAsValue?: true}} The option.
 * @spec openspec/changes/archive/2026-12-26-figure-share-as-value/specs/site-mijn-omgeving/spec.md#requirement-a-figure-may-show-its-share-of-what-it-is-measured-against
 */
function shareAsValueOf(figure) {
	return figure?.shareAsValue === true && againstOf(figure?.against)
		? { shareAsValue: true }
		: {}
}

/**
 * The value a figure shows, with the state that goes with it: its share of
 * what it is measured against once that is known and the figure asks for it
 * (`shareAsValue`), else its own value.
 *
 * @param {object} figure A figure from {@link figuresIn}.
 * @param {{value: string, known: boolean, amount: number|null, share: number|null, locale: string}} read Its own value, whether it is real, its number, its share and the page language.
 * @return {{value: string, state: string, stateTone: string}} The value, the state and its tone.
 * @spec openspec/changes/archive/2026-12-26-figure-share-as-value/specs/site-mijn-omgeving/spec.md#requirement-a-figure-may-show-its-share-of-what-it-is-measured-against
 */
function shownWithState(figure, { value, known, amount, share, locale }) {
	const shown =
		figure?.shareAsValue === true && share !== null
			? shareText(share, locale)
			: value
	const { state, tone } = figureStateFor(figure, {
		known,
		amount,
		value: shown,
		share,
	})
	return { value: shown, state, stateTone: tone }
}

/**
 * A share as a whole percentage in the page language ("92%").
 *
 * @param {number} share The share, 0 to 100 or more.
 * @param {string} locale The page language.
 * @return {string} The percentage.
 * @spec openspec/changes/archive/2026-12-26-figure-share-as-value/specs/site-mijn-omgeving/spec.md#requirement-a-figure-may-show-its-share-of-what-it-is-measured-against
 */
export function shareText(share, locale) {
	const number = new Intl.NumberFormat(locale || 'nl', {
		maximumFractionDigits: 0,
	}).format(share)
	return `${number}%`
}

/**
 * The source a figure is measured against (a quota, a number of seats), or
 * null: a source with a field, read like a field figure's first row or fold.
 *
 * @param {object|null} against The figure's `against`.
 * @return {object|null} The source.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-figure-may-be-measured-against-a-second-source
 */
export function againstOf(against) {
	const source = sourceOf(against)
	return source && source.field !== '' ? source : null
}

/** The tones a value-driven state chip may take. */
const STATE_TONES = ['ok', 'info', 'warn', 'bad']

/** At most this many counts per figure, as PortalFigureCounts::MAX_COUNTS. */
const MAX_COUNTS = 3

/**
 * A figure's `counts`, each `{field, values, as}`: how many of its own rows
 * hold one of `values` in `field`, set under the name `as`. A count that is
 * not whole is left out; at most three.
 *
 * @param {unknown} counts The declared counts.
 * @return {Array<{field: string, values: Array<string>, as: string}>} The counts.
 * @spec openspec/changes/figure-subset-counts/specs/site-mijn-omgeving/spec.md#requirement-a-figure-s-note-may-name-counts-of-its-own-rows
 */
export function figureCountsOf(counts) {
	return (Array.isArray(counts) ? counts : [])
		.filter(isWholeCount)
		.map((count) => ({
			field: count.field,
			values: count.values.map(String),
			as: count.as,
		}))
		.slice(0, MAX_COUNTS)
}

/**
 * Whether a declared count has a field, a name and at least one value.
 *
 * @param {object} count The declared count.
 * @return {boolean} Whether it is whole.
 */
function isWholeCount(count) {
	return (
		isText(count?.field)
		&& isText(count?.as)
		&& Array.isArray(count?.values)
		&& count.values.length > 0
	)
}

/**
 * A figure's `noteCounted` filled with its counts over all rows of its
 * source ("open tickets, 1 wacht op jou", board commonground/PtStart). ''
 * when it has no such note, the rows are unknown, or a count it names is
 * zero or not declared: the figure's plain note stands instead.
 *
 * @param {object} figure A figure from {@link figuresIn}.
 * @param {Array<object>|null} rows The rows of the figure's source.
 * @return {string} The note, or ''.
 * @spec openspec/changes/figure-subset-counts/specs/site-mijn-omgeving/spec.md#requirement-a-figure-s-note-may-name-counts-of-its-own-rows
 */
export function figureCountedNoteOf(figure, rows) {
	const template = isText(figure?.noteCounted) ? figure.noteCounted : ''
	if (template === '' || !Array.isArray(rows)) {
		return ''
	}
	const numbers = countsIn(figure?.counts, rows)
	let missing = false
	const note = template.replace(/\{([A-Za-z0-9._-]+)\}/g, (match, name) => {
		missing = missing || !(numbers[name] > 0)
		return String(numbers[name] ?? '')
	})
	return missing ? '' : note
}

/**
 * How many rows each count lets through, by its name.
 *
 * @param {Array<object>|undefined} counts The figure's counts from {@link figureCountsOf}.
 * @param {Array<object>} rows The rows of the figure's source.
 * @return {object} The numbers by name.
 */
function countsIn(counts, rows) {
	const numbers = {}
	for (const count of counts || []) {
		numbers[count.as] = rows.filter((row) =>
			count.values.includes(String(row?.[count.field] ?? '')),
		).length
	}
	return numbers
}

/**
 * The note a figure shows: the one filled from its value's row, else its
 * note with counts, else its plain note (or its empty note).
 *
 * @param {object} figure A figure from {@link figuresIn}.
 * @param {{fromRow: string, known: boolean, rows: Array<object>|null}} read The row note, whether the value is known and the rows.
 * @return {string} The note.
 */
function shownNoteOf(figure, { fromRow, known, rows }) {
	if (fromRow) {
		return fromRow
	}
	const counted = known ? figureCountedNoteOf(figure, rows) : ''
	return counted || figureNoteOf(figure, known)
}

/**
 * A figure's `stateRules` in the page language: each a state that holds
 * while the figure's number lies in `[from, below)`, with an optional tone.
 * A rule without a state is left out; a bound that is not a number is open.
 *
 * @param {unknown} rules The declared rules.
 * @param {string} locale The page language.
 * @return {Array<{from: number|null, below: number|null, state: string, tone: string}>} The rules, in order.
 */
export function stateRulesIn(rules, locale) {
	return (Array.isArray(rules) ? rules : [])
		.map((rule) => ({
			from: finiteNumber(rule?.from),
			below: finiteNumber(rule?.below),
			state: textIn(rule?.state, { texts: rule?.states, locale }),
			tone: STATE_TONES.includes(rule?.tone) ? rule.tone : '',
			...(rule?.share === true ? { share: true } : {}),
		}))
		.filter((rule) => rule.state !== '')
}

/**
 * The number a figure's value stands for, for its state rules: the count of
 * the matching rows, the folded number (`mean`, `sum`) or the first row's
 * field (a list as its length); null for a date (`soonest`) or no number.
 *
 * @param {object} source The figure's source.
 * @param {Array<object>} rows The source's rows.
 * @return {number|null} The number.
 */
export function figureAmountOf(source, rows) {
	if (!source || !Array.isArray(rows)) {
		return null
	}
	const matching = matchingRows(source, rows)
	if (!source.field) {
		return matching.length
	}
	if (source.aggregate === 'soonest') {
		return null
	}
	if (source.aggregate === 'sum' || source.aggregate === 'mean') {
		const numbers = numbersIn(matching, source.field)
		if (numbers.length === 0) {
			return null
		}
		const total = numbers.reduce((sum, value) => sum + value, 0)
		return source.aggregate === 'sum' ? total : total / numbers.length
	}
	return finiteNumber(countedValue(rows[0]?.[source.field]))
}

/**
 * The first state rule whose bounds hold the number, or null.
 *
 * @param {Array<object>} rules The figure's rules from {@link figuresIn}.
 * @param {number|null} amount The figure's number.
 * @return {object|null} The rule.
 */
export function stateRuleFor(rules, amount) {
	const numbers =
		typeof amount === 'object' && amount !== null
			? amount
			: { amount, share: null }
	if (!Array.isArray(rules)) {
		return null
	}
	return rules.find((rule) => ruleHolds(rule, numbers)) || null
}

/**
 * Whether a rule's bounds hold its number: the figure's number, or with
 * `share` the figure's number as a percentage of what it is measured against.
 *
 * @param {object} rule A rule from {@link stateRulesIn}.
 * @param {{amount: number|null, share: number|null}} numbers The figure's number and its share.
 * @return {boolean} Whether the rule holds; never for a missing number.
 */
function ruleHolds(rule, numbers) {
	const number = rule.share ? numbers.share : numbers.amount
	if (number === null || number === undefined) {
		return false
	}
	return (
		(rule.from === null || number >= rule.from)
		&& (rule.below === null || number < rule.below)
	)
}

/**
 * The state chip a figure shows for its value: the first `stateRules` rule
 * that holds its number ("Bijna vol" from 90%), `{value}` filled with the
 * shown value ("412 actief"), with that rule's tone; else its fixed `state`.
 * None while the figure is empty.
 *
 * @param {object} figure A figure from {@link figuresIn}.
 * @param {{known: boolean, amount: number|null, value: string}} shown Whether the value is real, its number and its text.
 * @return {{state: string, tone: string}} The state and its tone, possibly empty.
 * @spec openspec/changes/archive/2026-12-26-figure-state-from-value/specs/site-mijn-omgeving/spec.md#requirement-a-figure-s-state-may-follow-its-value
 */
export function figureStateFor(figure, { known, amount, value, share = null }) {
	if (!known) {
		return { state: '', tone: '' }
	}
	const rule = stateRuleFor(figure?.stateRules, { amount, share })
	if (rule === null) {
		return { state: figureStateOf(figure, known), tone: '' }
	}
	return { state: rule.state.replace(/\{value\}/g, value), tone: rule.tone }
}

/**
 * The key of a figure: its own, or its place in the block.
 *
 * @param {object} figure The figure as declared.
 * @param {number} i Its place in the block.
 * @return {string} The key.
 */
function figureKey(figure, i) {
	const key = figure?.key
	return typeof key === 'string' && key !== '' ? key : `figure-${i}`
}

/**
 * The rows a figure's `where` lets through, or all of them without one.
 *
 * @param {object} source The figure's source.
 * @param {Array<object>} rows The source's rows.
 * @return {Array<object>} The matching rows.
 */
export function matchingRows(source, rows) {
	if (!source.where) {
		return rows
	}
	return rows.filter((row) =>
		source.where.in.includes(String(row?.[source.where.field] ?? '')),
	)
}

/**
 * A field's value as a figure reads it: a list as how many entries it
 * holds ("12" apps), anything else as it is.
 *
 * @param {unknown} value The field's value.
 * @return {unknown} The length of a list, else the value.
 */
function countedValue(value) {
	return Array.isArray(value) ? value.length : value
}

/**
 * One field of the first row as a figure's value, or the empty value.
 *
 * @param {unknown} value The field's value in the first row.
 * @param {{value: string, known: boolean}} empty The empty value.
 * @return {{value: string, known: boolean}} The value and whether it is real.
 */
function firstFieldValue(value, empty) {
	if (typeof value === 'number' && Number.isFinite(value)) {
		return { value: String(value), known: true }
	}
	return typeof value === 'string' && value.trim() !== ''
		? { value: value.trim(), known: true }
		: empty
}

/**
 * @param {object} figure A figure.
 * @return {{value: string, known: boolean}} Its empty value.
 */
function emptyOf(figure) {
	return { value: figure?.empty || DEFAULT_EMPTY, known: false }
}

/**
 * @param {object|undefined} source The figure's source.
 * @param {{failed: boolean, rows: Array<object>|null}} read Whether reading failed and the source's rows.
 * @return {boolean} Whether there is a source and its rows are known.
 */
function isReadable(source, read) {
	const { failed, rows } = read
	return Boolean(source) && !failed && Array.isArray(rows)
}

/**
 * @param {object} source The figure's source.
 * @param {{rows: Array<object>, locale: string, now: Date}} context The matching rows, the page language and now.
 * @return {string|null} The mean or the soonest date, null when there is none.
 */
function foldedValue(source, { rows, locale, now }) {
	if (source.aggregate === 'soonest') {
		return soonestOf(source, { rows, locale, now })
	}
	return source.aggregate === 'sum'
		? sumOf(source, { rows, locale })
		: meanOf(source, { rows, locale })
}

/**
 * The value a figure shows: a count of the rows (that match `where`), one
 * field of the first row (a list field as its length, a number as bytes for
 * `format: bytes`), or a field folded over the matching rows (the
 * `mean` of a number, the `soonest` date to come); the empty value without
 * a source, while the rows are unknown or when they could not be read.
 *
 * @param {object} figure A figure from {@link figuresIn}.
 * @param {Array<object>|null} rows The source's rows, or null when unknown.
 * @param {boolean} [failed] Whether reading the rows failed.
 * @param {string} [locale] The page language, for a folded value.
 * @param {Date} [now] The moment that counts as now, for `soonest`.
 * @return {{value: string, known: boolean}} The value and whether it is real.
 */
export function figureValueOf(
	figure,
	rows,
	failed = false,
	locale = 'nl',
	now = new Date(),
) {
	const empty = emptyOf(figure)
	const source = figure?.source
	if (!isReadable(source, { failed, rows })) {
		return empty
	}
	return readFigure(source, { rows, empty, locale, now })
}

/**
 * @param {object} source The figure's source.
 * @param {{rows: Array<object>, empty: {value: string, known: boolean}, locale: string, now: Date}} context The source's rows, the empty value, the page language and now.
 * @return {{value: string, known: boolean}} The value and whether it is real.
 */
function readFigure(source, { rows, empty, locale, now }) {
	const matching = matchingRows(source, rows)
	if (source.field && source.aggregate) {
		const value = foldedValue(source, { rows: matching, locale, now })
		return value === null ? empty : { value, known: true }
	}
	if (source.field) {
		return firstRowFigure(source, { rows, empty, locale })
	}
	return { value: String(matching.length), known: true }
}

/**
 * @param {object} source The figure's source, with a field.
 * @param {{rows: Array<object>, empty: {value: string, known: boolean}, locale: string}} context The source's rows, the empty value and the page language.
 * @return {{value: string, known: boolean}} The first row's field, formatted.
 */
function firstRowFigure(source, { rows, empty, locale }) {
	const value = countedValue(rows[0]?.[source.field])
	return firstFieldValue(formattedValue(source, { value, locale }), empty)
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
		for (const source of [figure?.source, figure?.against]) {
			if (source) {
				seen.set(`${source.app}:${source.collection}`, {
					app: source.app,
					collection: source.collection,
				})
			}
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

/**
 * The state chip beside a figure's label ("Gepland"): its `state` while the
 * figure has a real value, none while it is empty. A state over "Nog niet
 * gepland" would vouch for something that is not there.
 *
 * @param {object} figure A figure from {@link figuresIn}.
 * @param {boolean} known Whether the figure has a real value.
 * @return {string} The state, possibly empty.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
 */
export function figureStateOf(figure, known) {
	return (known && figure?.state) || ''
}

/**
 * The rows a figure's source has, from the rows read per `app:collection`:
 * an array, 'failed' after a failed read, or undefined while unknown.
 *
 * @param {object} figure A figure from {@link figuresIn}.
 * @param {object} rowsBySource Rows per `app:collection`.
 * @return {Array<object>|string|undefined} The rows.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
 */
function figureRowsOf(figure, rowsBySource) {
	const source = figure.source
	return source
		? (rowsBySource || {})[`${source.app}:${source.collection}`]
		: undefined
}

/**
 * The row a figure's value comes from: the row of the soonest date for a
 * `soonest` figure, the first row for a field figure, null for a count or a
 * mean (no single row stands behind those).
 *
 * @param {object} figure A figure from {@link figuresIn}.
 * @param {{rows: Array<object>|null, now: Date}} reading The source's rows (null while unknown) and now.
 * @return {object|null} The row.
 */
function figureRowOf(figure, { rows, now }) {
	const source = figure?.source
	if (!source || !source.field || !Array.isArray(rows)) {
		return null
	}
	return sourceRowOf(source, { rows, now })
}

/**
 * The row behind a field source's value: the soonest matching row, the first
 * row of a plain field, null for any other aggregate.
 *
 * @param {object} source The figure's source, with a field.
 * @param {{rows: Array<object>, now: Date}} reading The source's rows and now.
 * @return {object|null} The row.
 */
function sourceRowOf(source, { rows, now }) {
	if (source.aggregate === 'soonest') {
		return (
			soonestRowOf(source, { rows: matchingRows(source, rows), now })?.row
			|| null
		)
	}
	return source.aggregate === '' ? rows[0] || null : null
}

/**
 * A row field as plain text: a finite number or a trimmed string.
 *
 * @param {*} value The field's value.
 * @return {string} The text, '' for anything else.
 */
function plainNoteText(value) {
	if (typeof value === 'number') {
		return Number.isFinite(value) ? String(value) : ''
	}
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * A row field as a date.
 *
 * @param {*} value The field's value.
 * @return {Date|null} The date, null when the field is empty or no date.
 */
function noteDateOf(value) {
	if (typeof value !== 'string' || value.trim() === '') {
		return null
	}
	const date = new Date(value)
	return Number.isFinite(date.getTime()) ? date : null
}

/**
 * A date's time of day ("20:00") in the page language.
 *
 * @param {Date} date The date.
 * @param {string} locale The page language.
 * @return {string} The time.
 */
function timeOfDayOf(date, locale) {
	try {
		return new Intl.DateTimeFormat(locale || 'nl', {
			hour: '2-digit',
			minute: '2-digit',
			hourCycle: 'h23',
		}).format(date)
	} catch {
		return date.toISOString().slice(11, 16)
	}
}

/**
 * One placeholder of a row note: a field as text, or with `:time` its time
 * of day ("20:00") and with `:day` its day ("18 dec") in the page language.
 *
 * @param {object} row The row.
 * @param {{name: string, form: string, locale: string}} placeholder The field, its form and the page language.
 * @return {string} The value, '' when the field is empty or no date.
 */
function rowNoteValue(row, { name, form, locale }) {
	const value = row?.[name]
	if (form === '') {
		return plainNoteText(value)
	}
	const date = noteDateOf(value)
	if (!date) {
		return ''
	}
	return form === 'day' ? shortDayOf(date, locale) : timeOfDayOf(date, locale)
}

/**
 * The `noteFrom` template of a figure when a row stands behind its value.
 *
 * @param {object} figure A figure from {@link figuresIn}.
 * @param {object|null} row The row the value comes from.
 * @return {string} The trimmed template, or ''.
 */
function noteTemplateOf(figure, row) {
	const template =
		typeof figure?.noteFrom === 'string' ? figure.noteFrom.trim() : ''
	if (row && typeof row === 'object') {
		return template
	}
	return /\{(?!(against|left)\})/.test(template) ? '' : template
}

/**
 * A figure's `noteFrom` filled from the row its value comes from, such as
 * "{title}, {startsAt:time} tot {endsAt:time}" into "Release 2026.12, 20:00
 * tot 22:00". '' when the figure has no such note, no row stands behind its
 * value, or a placeholder has no value: a half note never shows, the
 * figure's plain `note` stands instead.
 *
 * @param {object} figure A figure from {@link figuresIn}.
 * @param {{row: object|null, locale: string}} context The row and the page language.
 * @return {string} The note, or ''.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
 */
export function figureRowNoteOf(figure, { row, locale, measured = {} }) {
	const template = noteTemplateOf(figure, row)
	if (template === '') {
		return ''
	}
	let missing = false
	const note = template.replace(
		/\{([A-Za-z][A-Za-z0-9_]*)(?::(time|day))?\}/g,
		(match, name, form) => {
			const value = noteValue(row, {
				name,
				form: form || '',
				locale,
				measured,
			})
			missing = missing || value === ''
			return value
		},
	)
	return missing ? '' : note
}

/**
 * One placeholder of a note: `{against}` and `{left}` from what the figure
 * is measured against, any other from the row.
 *
 * @param {object|null} row The row.
 * @param {{name: string, form: string, locale: string, measured: object}} placeholder The field, its form, the page language and the measured texts.
 * @return {string} The value, '' when it has none.
 */
function noteValue(row, { name, form, locale, measured }) {
	if (form === '' && (name === 'against' || name === 'left')) {
		return typeof measured[name] === 'string' ? measured[name] : ''
	}
	return rowNoteValue(row, { name, form, locale })
}

/**
 * A figure's note read from the row its value comes from.
 *
 * @param {object} figure A figure from {@link figuresIn}.
 * @param {{rows: Array<object>|null, known: boolean, locale: string, now: Date}} reading The rows, whether the value is known, the page language and now.
 * @return {string} The note, '' while the value is unknown or no row note fits.
 */
function figureNoteFromRow(figure, { rows, known, locale, now, measured }) {
	if (!known) {
		return ''
	}
	const row = figureRowOf(figure, { rows, now })
	return figureRowNoteOf(figure, { row, locale, measured })
}

/**
 * What a figure is measured against, once its own number is known: the
 * texts `against` (the other value) and `left` (what remains, never below
 * zero), both written in the other source's format, and `share`, the
 * figure's number as a percentage of the other value.
 *
 * @param {object} figure A figure from {@link figuresIn}.
 * @param {{rowsBySource: object, amount: number|null, locale: string}} context Rows per `app:collection`, the figure's number and the page language.
 * @return {{against?: string, left?: string, share: number|null}} The measure; only `share: null` when it cannot be read.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-figure-may-be-measured-against-a-second-source
 */
export function figureMeasureOf(figure, { rowsBySource, amount, locale }) {
	const against = figure?.against
	const rows = against
		? (rowsBySource || {})[`${against.app}:${against.collection}`]
		: null
	const total = Array.isArray(rows) ? figureAmountOf(against, rows) : null
	if (total === null || amount === null) {
		return { share: null }
	}
	const write = (number) =>
		String(formattedValue(against, { value: number, locale }))
	return {
		against: write(total),
		left: write(Math.max(0, total - amount)),
		share: total > 0 ? (amount / total) * 100 : null,
	}
}

/**
 * A figure as shown, with the text of its `unavailable` in place of its
 * empty value and note when its source did not answer and it names one.
 *
 * @param {{figure: object, rows: Array<object>|string|undefined, known: boolean, note: string, shown: object}} read The declared figure, its source's rows, whether its value is real, its note and the value read.
 * @return {object} The shown figure with `unavailable` set.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
 */
function silentOr({ figure, rows, known, note, shown }) {
	const out = { ...figure, known, note, ...shownWithState(figure, shown) }
	if (rows === 'failed' && figure?.unavailable) {
		return { ...out, note: '', value: figure.unavailable, unavailable: true }
	}
	return { ...out, unavailable: false }
}

/**
 * A figure as the block shows it: its value read from the rows of its
 * source, with the note and the state that go with that value.
 *
 * @param {object} figure A figure from {@link figuresIn}.
 * @param {{rowsBySource: object, locale: string, now: Date}} context Rows per `app:collection` (null while unknown, 'failed' on a failed read), the page language and the moment that counts as now (default now).
 * @return {object} The figure with `value`, `known`, `note`, `state` and `stateTone`; the note filled from the value's row (`noteFrom`) when it can be.
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
 */
export function figureShownOf(figure, { rowsBySource, locale, now = new Date() }) {
	const rows = figureRowsOf(figure, rowsBySource)
	const read = Array.isArray(rows) ? rows : null
	const failed = rows === 'failed'
	const { value, known } = figureValueOf(figure, read, failed, locale, now)
	const amount = known ? figureAmountOf(figure?.source, read) : null
	const measured = figureMeasureOf(figure, { rowsBySource, amount, locale })
	const fromRow = figureNoteFromRow(figure, {
		rows: read,
		known,
		locale,
		now,
		measured,
	})
	const note = shownNoteOf(figure, { fromRow, known, rows: read })
	const shown = { value, known, amount, share: measured.share, locale }
	return silentOr({ figure, rows, known, note, shown })
}
