// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the Mijn omgeving displays draw from a collection's rows
// (site-school-blocks wave 2): rows with a date tile, bars, mark chips,
// cards with a status, and a segmented figure. Plain functions without Vue,
// so node tests them. A field a block names but a row lacks shows nothing,
// never the field's name.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards

import { formatTag, textLanguage } from '../../../shared/readingLanguage.js'
import { fieldValueLabels, formatCell, valueLabel } from '../collections/cells.js'
import { fullDay, isToday, weekdayDay } from './dates.js'
import { MIJN_LANGUAGES } from './languages.js'

/** The tones a status pill may take. */
const TONES = ['neutral', 'success', 'warning', 'error']

/**
 * A row's value as display text: the collection's word for it when it has
 * one (`fieldConfigs.<field>.valueLabels`), else a string or number, else ''.
 *
 * @param {object} row The row.
 * @param {string} field The field.
 * @param {object} [collection] The collection, for its value labels.
 * @return {string} The text.
 * @spec openspec/changes/archive/2026-11-29-collection-column-labels/specs/portal-contribution-contract/spec.md#requirement-a-field-without-a-declared-column-must-read-its-value-labels
 */
export function textOf(row, field, collection) {
	if (!field) {
		return ''
	}
	const value = row?.[field]
	const word = valueLabel(value, fieldValueLabels(collection, field))
	return word !== undefined ? word : plainText(value)
}

/**
 * @param {unknown} value A value.
 * @return {string} A finite number or a string as text, '' for anything else.
 */
function plainText(value) {
	if (typeof value === 'number' && Number.isFinite(value)) {
		return String(value)
	}
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * Whether a value is a number the page language should write: finite, with
 * no value label of its own.
 *
 * @param {unknown} value The value.
 * @param {{locale: string, field: string, collection: object|null}} where The language, field and collection.
 * @return {boolean} True for a number to format.
 */
function isPlainNumber(value, { locale, field, collection }) {
	return (
		Boolean(locale)
		&& typeof value === 'number'
		&& Number.isFinite(value)
		&& valueLabel(value, fieldValueLabels(collection, field)) === undefined
	)
}

/**
 * A number in the page language, plain when Intl refuses the locale.
 *
 * @param {number} value The number.
 * @param {string} locale The page language.
 * @return {string} The text.
 */
function numberInLanguage(value, locale) {
	try {
		return new Intl.NumberFormat(locale, { maximumFractionDigits: 2 }).format(
			value,
		)
	} catch {
		return String(value)
	}
}

/**
 * A field's text, with a number written the way the page's language writes
 * it ("6,9" in Dutch, "6.9" in English). Without a locale, or for anything
 * but a finite number, it is `textOf`.
 *
 * @param {object} row The row.
 * @param {string} field The field.
 * @param {object} [collection] The collection, for its value labels.
 * @param {string} [locale] The page language.
 * @return {string} The text.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-writes-a-number-in-the-pages-language
 */
export function localText(row, field, collection = null, locale = '') {
	const value = field ? row?.[field] : undefined
	if (isPlainNumber(value, { locale, field, collection })) {
		return numberInLanguage(value, locale)
	}
	return textOf(row, field, collection)
}

/**
 * Several fields joined: "Sami · Ziek".
 *
 * @param {object} row The row.
 * @param {Array<string>} fields The fields.
 * @param {string} [glue] Between them.
 * @param {object} [collection] The collection, for its value labels.
 * @return {string} The text.
 */
export function joined(row, fields, glue = ' · ', collection = null) {
	return (Array.isArray(fields) ? fields : [])
		.map((field) => textOf(row, field, collection))
		.filter(Boolean)
		.join(glue)
}

/**
 * A place in a row's sentence: a field name, then at most three `.key` or
 * `.index` steps into it ("{invoiceLines.0.itemName}").
 */
const PLACE = /\{([A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z0-9_]+){0,3})\}/g

/**
 * A place in a row's sub line: a place as above, or a member of the record's
 * envelope (an at sign, then self.updated, in braces), optionally read as a
 * day relative to today with ":relative" before the closing brace
 * ("vandaag", "gisteren", else the day in words), or with ":soon" as a day
 * that is today or tomorrow only ("vandaag", "morgen"; any other day leaves
 * its part out), or with ":time" as the day and its time of day ("12 december
 * 09:48") when the value is a date-time that is not at midnight.
 */
const SENTENCE_PLACE =
	/\{(@?[A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z0-9_]+){0,3})(:relative|:soon|:time)?\}/g

/**
 * The text at a place: a plain field reads as `textOf`; a path walks into the
 * field and reads the string or number it ends on, '' for anything else.
 * With a locale and a day, a date at the end of a path reads in words.
 *
 * @param {object} row The row.
 * @param {string} place The field or the path.
 * @param {object} [collection] The collection, for its value labels.
 * @param {string} [locale] The page language.
 * @param {Date} [now] Today.
 * @return {string} The text.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-rows-sentence-may-name-a-path-into-a-field
 */
export function placeText(row, place, collection = null, locale = '', now = null) {
	const [field, ...steps] = String(place).split('.')
	if (steps.length === 0) {
		return fieldText(row, { field, collection, locale, now })
	}
	return endText(pathEnd(row?.[field], steps), { locale, now })
}

/**
 * @param {object} row The row.
 * @param {{field: string, collection: object|null, locale: string, now: Date|null}} place The plain field, the collection (for its value labels), the page language and today.
 * @return {string} A list in words, a day in words with `now`, else the field's text.
 */
function fieldText(row, place) {
	const { field, collection, locale, now } = place
	if (Array.isArray(row?.[field])) {
		return listInWords(row[field], locale)
	}
	return now
		? sentenceValue(row, { field, collection, locale, now })
		: textOf(row, field, collection)
}

/**
 * @param {unknown} start The value the path starts at.
 * @param {Array<string>} steps The keys to walk.
 * @return {unknown} The value the path ends on, undefined when it leaves the data.
 */
function pathEnd(start, steps) {
	let value = start
	for (const step of steps) {
		if (
			value === null
			|| typeof value !== 'object'
			|| !Object.hasOwn(value, step)
		) {
			return undefined
		}
		value = value[step]
	}
	return value
}

/**
 * @param {unknown} value The value a path ends on.
 * @param {{locale: string, now: Date|null}} reading The page language and today.
 * @return {string} The number or string as text, '' for anything else.
 */
function endText(value, reading) {
	if (typeof value === 'number' && Number.isFinite(value)) {
		return numberText(value, reading.locale)
	}
	return typeof value === 'string' ? stringEnd(value, reading) : ''
}

/**
 * A text end value: trimmed, or read as a sentence value once `now` is known.
 *
 * @param {string} value The text.
 * @param {{locale: string, now: Date|null}} reading The page language and the moment.
 * @return {string} The text.
 */
function stringEnd(value, reading) {
	const { locale, now } = reading
	if (!now) {
		return value.trim()
	}
	return sentenceValue(
		{ value },
		{ field: 'value', collection: null, locale, now },
	)
}

/**
 * @param {number} value A finite number.
 * @param {string} locale The page language.
 * @return {string} The number in the page language, plain without one.
 */
function numberText(value, locale) {
	return locale ? localText({ value }, 'value', null, locale) : String(value)
}

/**
 * @param {unknown} value A list entry.
 * @return {boolean} Whether it is a string or a finite number.
 */
function isListText(value) {
	return (
		typeof value === 'string'
		|| (typeof value === 'number' && Number.isFinite(value))
	)
}

/**
 * A list of names in words, as the page's language joins them: "Niek en
 * Youssef", "Niek, Sam en Youssef"; "Niek and Youssef" in English. Only the
 * texts in it count; '' when it holds none.
 *
 * @param {Array<unknown>} values The list.
 * @param {string} [locale] The page language.
 * @return {string} The words.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-rows-sentence-writes-a-list-as-words
 */
export function listInWords(values, locale = '') {
	const texts = (Array.isArray(values) ? values : [])
		.filter(isListText)
		.map((value) => String(value).trim())
		.filter(Boolean)
	if (texts.length < 2) {
		return texts[0] || ''
	}
	const and = { nl: 'en', en: 'and', fr: 'et', de: 'und' }[
		textLanguage(locale, MIJN_LANGUAGES)
	]
	return `${texts.slice(0, -1).join(', ')} ${and} ${texts[texts.length - 1]}`
}

/**
 * @param {object} row The row.
 * @param {string} [field] The field that holds the name.
 * @return {Array<string>} The words of the name, none without one.
 */
function nameWords(row, field) {
	const value = field ? row?.[field] : undefined
	const name = Array.isArray(value) ? value[0] : value
	return typeof name === 'string' ? name.trim().split(/\s+/).filter(Boolean) : []
}

/**
 * The initials of a row's person (`avatarField`): the first letter of the
 * first and of the last word of the name, "KR" for Kees Rozendaal; one
 * letter for a one-word name, '' without one.
 *
 * @param {object} row The row.
 * @param {string} [field] The field that holds the name.
 * @return {string} The initials.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-show-a-persons-initials-instead-of-a-date
 */
export function initialsOf(row, field) {
	const words = nameWords(row, field)
	if (words.length === 0) {
		return ''
	}
	const first = words[0].charAt(0)
	const last = words.length > 1 ? words[words.length - 1].charAt(0) : ''
	return `${first}${last}`.toLocaleUpperCase()
}

/**
 * The texts a row lists under its title (`listField`): "De radiatoren staan
 * open", one per entry of a field that holds a list. An entry may be a text
 * or an object with a `text`; empty entries are left out, at most twenty are
 * kept, and a field that holds no list gives none.
 *
 * @param {object} row The row.
 * @param {string} [field] The field that holds the list.
 * @return {Array<string>} The texts.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-list-the-entries-of-a-field-under-its-text
 */
export function listItemsOf(row, field) {
	const value = field ? row?.[field] : undefined
	if (!Array.isArray(value)) {
		return []
	}
	return value
		.map((entry) => {
			const text =
				entry !== null && typeof entry === 'object' ? entry.text : entry
			return typeof text === 'string' || typeof text === 'number'
				? String(text).trim()
				: ''
		})
		.filter((text) => text !== '')
		.slice(0, 20)
}

/**
 * A dated row's title: its `titleTemplate` filled from the row when the block
 * declares one and every name in it has a value, else its title fields joined.
 *
 * @param {object} row The row.
 * @param {object} block The block.
 * @param {object} [collection] The collection, for its value labels.
 * @param {string} [locale] The page language, for a list in the sentence.
 * @return {string} The title.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-be-titled-by-a-sentence-with-fields
 */
export function titled(row, block, collection = null, locale = '') {
	const template = titleTemplateOf(block)
	const filled =
		template === '' ? null : fillTitle(template, { row, collection, locale })
	if (filled !== null) {
		return filled
	}
	return joined(row, block?.titleFields, ' · ', collection)
}

/**
 * @param {object} block The block.
 * @return {string} Its title template, '' without one.
 */
function titleTemplateOf(block) {
	return typeof block?.titleTemplate === 'string' ? block.titleTemplate : ''
}

/**
 * @param {string} template The title template.
 * @param {{row: object, collection: object|null, locale: string}} reading The row, the collection and the page language.
 * @return {string|null} The title, null when a name in the template has no value.
 */
function fillTitle(template, reading) {
	const { row, collection, locale } = reading
	let complete = true
	const text = template.replace(PLACE, (match, name) => {
		const value = placeText(row, name, collection, locale)
		if (value === '') {
			complete = false
		}
		return value
	})
	return complete ? text.trim() : null
}

/**
 * The id a row is keyed by.
 *
 * @param {object} row The row.
 * @param {number} index Its place.
 * @return {string} The key.
 */
function keyOf(row, index) {
	return String(row?.id || row?.uuid || row?.['@self']?.id || index)
}

/**
 * The tone of a status value, from the block's `statusTones`.
 *
 * @param {object} row The row.
 * @param {object} block The block.
 * @return {string} `neutral`, `success`, `warning` or `error`.
 */
export function toneOf(row, block) {
	const value = row?.[block?.statusField]
	const tone = block?.statusTones?.[String(value ?? '')]
	return TONES.includes(tone) ? tone : 'neutral'
}

/**
 * The block's own words for a status value, or undefined.
 *
 * @param {unknown} value The status value.
 * @param {object|undefined} labels The block's `statusLabels`.
 * @return {string|undefined} The label.
 */
function ownStatusLabel(value, labels) {
	if (!labels || typeof labels !== 'object') {
		return undefined
	}
	return value === undefined || value === null ? undefined : labels[String(value)]
}

/**
 * A row's status in words: the block's own word for the stored value
 * (`statusLabels`, for a status the collection has no words for, such as a
 * looked-up one: "Ingeleverd" for `submitted`), else the field's text.
 *
 * @param {object} row The row.
 * @param {object} block The block.
 * @param {object} [collection] The collection, for its value labels.
 * @param {string} [locale] The page language.
 * @return {string} The status.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-block-may-name-the-words-of-its-status
 */
export function statusText(row, block, collection = null, locale = '') {
	const own = ownStatusLabel(row?.[block?.statusField], block?.statusLabels)
	if (typeof own === 'string' && own.trim() !== '') {
		return own.trim()
	}
	return localText(row, block?.statusField, collection, locale)
}

/**
 * `display: rows`: a date tile, a title, a sub line, a quote, a status pill
 * with a line under it: who set the status and, with `statusNoteAtField`, when.
 *
 * @param {Array<object>} rows The rows.
 * @param {object} block The block.
 * @param {object} [collection] The collection, for its value labels.
 * @param {string} [locale] The page language, for numbers ("6,9" in Dutch).
 * @param {Date} [now] Today, for the dates in a sub-line sentence.
 * @return {Array<object>} `{key, row, date, title, subtitle, quote, amount, status, tone, statusNote, statusNoteAt, statusNoteTemplate}`.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-say-when-its-status-was-set
 */
export function dateRows(
	rows,
	block,
	collection = null,
	locale = '',
	now = new Date(),
) {
	return (Array.isArray(rows) ? rows : []).map((row, index) => ({
		key: keyOf(row, index),
		row,
		date: String(row?.[block?.dateField] ?? '').trim(),
		// Who the row is about, as initials where a date tile would stand
		// ("KR", the technician who comes); a row with a date keeps its tile.
		avatar: initialsOf(row, block?.avatarField),
		// A declared `titleTemplate` ("{givenName} {familyName}") titles the
		// row; else its title fields joined by a dot ("Sami · Rekenen"). With
		// `titleDateField` the row's day leads ("Dinsdag 6 oktober").
		title: [
			dayTitleOf(row, block, locale, now),
			titled(row, block, collection, locale),
		]
			.filter(Boolean)
			.join(', '),
		// A declared sub-line sentence ("factuur {invoiceNumber} · {invoiceDate}
		// · betalen voor {dueDate}") wins over `subtitleField`.
		subtitle:
			subtitleOf(row, block, collection, locale, now)
			|| localText(row, block?.subtitleField, collection, locale),
		quote: textOf(row, block?.quoteField, collection),
		// What the row lists under its text ("wat je kunt voorbereiden").
		items: listItemsOf(row, block?.listField),
		// A text the row hands to the foot of the block as a callout
		// ("De subsidie wordt op jouw rekening gestort ...").
		callout: localText(row, block?.calloutField, collection, locale),
		amount: amountOf(row, block, locale),
		// A grade as its value reads "6,9" on a Dutch page, not "6.9"; a
		// status the block names words for reads those (`statusLabels`).
		status: statusText(row, block, collection, locale),
		tone: toneOf(row, block),
		...statusNoteOf(row, block, collection),
	}))
}

/**
 * The day a row's title leads with (`titleDateField`): "Dinsdag 6 oktober"
 * (vaartveld/Detail, one row per lesson). '' when the block names no such
 * field or the row holds no date there.
 *
 * @param {object} row The row.
 * @param {object} block The block.
 * @param {string} [locale] The page language.
 * @param {Date} [now] Today, for a test.
 * @return {string} The day, or ''.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-be-titled-by-its-day-and-offer-its-row-actions
 */
export function dayTitleOf(row, block, locale = '', now = new Date()) {
	const field = block?.titleDateField
	if (typeof field !== 'string' || field === '') {
		return ''
	}
	return fullDay(row?.[field], locale, { now })
}

/**
 * @param {unknown} raw The row's value.
 * @param {{asDay: string|undefined, locale: string, now: Date}} reading The `:day` marker (when the value reads as a day), the page language and today.
 * @return {string} The value in words, '' when it has none.
 */
function rowLabelValue(raw, reading) {
	const { asDay, locale, now } = reading
	if (asDay) {
		return fullDay(raw, locale, { now, lower: true })
	}
	return raw === null || raw === undefined || typeof raw === 'object'
		? ''
		: String(raw).trim()
}

/**
 * The words on a row action's button in a dated row: its `rowLabel` with
 * each `{field}` filled from the row, `{field:day}` as the day in words in
 * the middle of a sentence ("Inschrijven voor dinsdag 6 oktober"); its
 * `label` when it has no `rowLabel` or the row leaves a place empty.
 *
 * @param {object} action The resolved row action.
 * @param {object} row The row.
 * @param {string} [locale] The page language.
 * @param {Date} [now] Today, for a test.
 * @return {string} The button's words.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-be-titled-by-its-day-and-offer-its-row-actions
 */
export function rowActionLabel(action, row, locale = '', now = new Date()) {
	const fallback = actionWords(action)
	const template = rowLabelTemplate(action)
	if (template === '') {
		return fallback
	}
	return fillRowLabel(template, { row, locale, now }) ?? fallback
}

/**
 * @param {object} action The resolved row action.
 * @return {string} Its `label`, else its id, '' without either.
 */
function actionWords(action) {
	return String(action?.label || action?.id || '')
}

/**
 * @param {object} action The resolved row action.
 * @return {string} Its `rowLabel`, '' without one.
 */
function rowLabelTemplate(action) {
	return typeof action?.rowLabel === 'string' ? action.rowLabel.trim() : ''
}

/**
 * @param {string} template The row label.
 * @param {{row: object, locale: string, now: Date}} reading The row, the page language and today.
 * @return {string|null} The label filled from the row, null when a place is empty.
 */
function fillRowLabel(template, reading) {
	const { row, locale, now } = reading
	let complete = true
	const text = template.replace(
		/\{([A-Za-z_][A-Za-z0-9_]*)(:day)?\}/g,
		(match, name, asDay) => {
			const value = rowLabelValue(row?.[name], { asDay, locale, now })
			if (value === '') {
				complete = false
			}
			return value
		},
	)
	return complete ? text : null
}

/**
 * The sub line template for a row: the `subtitleTemplates` entry for the value
 * of the first field in `subtitleTemplateFields` that has one (default the
 * status field), else the block's `subtitleTemplate`. A ticket a team reported
 * picks its line by `reporterKind` before its status (board
 * commonground/PtStart 'vraag van Team Communicatie').
 *
 * @param {object} row The row.
 * @param {object} block The block.
 * @return {string|undefined} The template.
 */
function subtitleTemplateOf(row, block) {
	const own = block?.subtitleTemplates
	for (const field of pickFieldsOf(block)) {
		const value = String(row?.[field] ?? '')
		if (hasStatusTemplate(own, value)) {
			return own[value]
		}
	}
	return block?.subtitleTemplate
}

/**
 * The fields whose value picks a sub line: the block's
 * `subtitleTemplateFields`, else its status field.
 *
 * @param {object} block The block.
 * @return {string[]} The field names.
 */
function pickFieldsOf(block) {
	const declared = block?.subtitleTemplateFields
	if (Array.isArray(declared) && declared.length > 0) {
		return declared.filter((field) => typeof field === 'string' && field !== '')
	}
	return block?.statusField ? [block.statusField] : []
}

/**
 * @param {unknown} own The block's `subtitleTemplates`.
 * @param {string} status The row's stored status.
 * @return {boolean} Whether the block has a template for that status.
 */
function hasStatusTemplate(own, status) {
	return (
		Boolean(own)
		&& typeof own === 'object'
		&& status !== ''
		&& Object.hasOwn(own, status)
	)
}

/**
 * A dated row's sub line from its block's sentence: the `subtitleTemplates`
 * entry for the row's stored status, else `subtitleTemplate`. The sentence's
 * parts between " · " are filled from the row; a part naming a field the row
 * leaves empty is left out ("betalen voor {dueDate}" on a row without a due
 * date), and a date reads as a day in words ("28 november", with the year
 * when it is not this year's). '' without a sentence or when nothing fills.
 *
 * @param {object} row The row.
 * @param {object} block The block.
 * @param {object} [collection] The collection, for its value labels.
 * @param {string} [locale] The page language.
 * @param {Date} [now] Today.
 * @return {string} The sub line, or ''.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-write-its-sub-line-as-a-sentence-with-fields
 */
export function subtitleOf(
	row,
	block,
	collection = null,
	locale = '',
	now = new Date(),
) {
	const template = subtitleTemplateOf(row, block)
	if (!hasSentence(template)) {
		return ''
	}
	return template
		.split(' · ')
		.map((part) => filledPart(part, { row, collection, locale, now }))
		.filter(Boolean)
		.join(' · ')
}

/**
 * @param {unknown} template A sub line template.
 * @return {boolean} Whether it is a template with words.
 */
function hasSentence(template) {
	return typeof template === 'string' && template.trim() !== ''
}

/**
 * @param {string} part One part of the sentence.
 * @param {{row: object, collection: object|null, locale: string, now: Date}} reading The row, the collection, the page language and today.
 * @return {string} The part filled from the row, '' when a name in it has no value.
 */
function filledPart(part, reading) {
	const { row, collection, locale, now } = reading
	let complete = true
	const text = part.replace(SENTENCE_PLACE, (match, name, reading) => {
		const place = { field: name, collection, locale, now }
		const value = placeReading(row, place, reading)
		if (value === '') {
			complete = false
		}
		return value
	})
	return complete ? text.trim() : ''
}

/**
 * @param {object} row The row.
 * @param {{field: string, collection: object|null, locale: string, now: Date}} place The place.
 * @param {string|undefined} reading ":relative", ":soon", ":time" or nothing.
 * @return {string} The place's text as that reading writes it.
 */
function placeReading(row, place, reading) {
	if (reading === ':soon') {
		return soonDay(row, place)
	}
	if (reading === ':time') {
		return sentenceValue(row, { ...place, withTime: true })
	}
	return reading ? relativeDay(row, place) : sentenceValue(row, place)
}

/**
 * @param {object} row The row.
 * @param {string} field The field, or a path into one.
 * @return {Date|null} The day the field or path holds, null when it holds none.
 */
function dayAt(row, field) {
	const [first, ...steps] = field.split('.')
	return isoDay(steps.length > 0 ? pathEnd(row?.[first], steps) : row?.[first])
}

/**
 * @param {Date} now Today.
 * @param {Date} day A day.
 * @return {number} Whole days from that day back to today (1 is yesterday, -1 tomorrow).
 */
function daysBack(now, day) {
	return Math.round((startOfDay(now) - startOfDay(day)) / 86400000)
}

/**
 * @param {number} days Whole days back from today.
 * @param {string} locale The page language.
 * @return {string} That day in the page language's words ("vandaag", "gisteren", "morgen").
 */
function dayWord(days, locale) {
	return new Intl.RelativeTimeFormat(formatTag(locale, MIJN_LANGUAGES), {
		numeric: 'auto',
	}).format(-days, 'day')
}

/**
 * A field's value in a sentence as a day that is near: today or tomorrow in
 * the page language's words ("vandaag", "morgen"), '' for any other day or
 * no day, so the part of the sub line that names it is left out (board
 * commonground/PtStart "Joris werkt eraan · vandaag antwoord").
 *
 * @param {object} row The row.
 * @param {{field: string, locale?: string, now: Date}} place The field or path, the page language and today.
 * @return {string} The text.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-sub-line-may-name-a-day-only-when-it-is-today-or-tomorrow
 */
export function soonDay(row, place) {
	const { field, locale, now } = place
	const day = dayAt(row, field)
	if (day === null) {
		return ''
	}
	const days = daysBack(now, day)
	return days === 0 || days === -1 ? dayWord(days, locale) : ''
}

/**
 * A field's value in a sentence as a day relative to today: today and
 * yesterday in the page language's words ("vandaag", "gisteren"), any other
 * day as `sentenceValue` writes it; '' when the value is not a day.
 *
 * @param {object} row The row.
 * @param {{field: string, collection?: object|null, locale?: string, now: Date}} place The field or path, the collection, the page language and today.
 * @return {string} The text.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-sub-line-may-name-when-the-record-last-changed-relative-to-today
 */
export function relativeDay(row, place) {
	const { field, locale, now } = place
	const day = dayAt(row, field)
	if (day === null) {
		return ''
	}
	const days = daysBack(now, day)
	if (days === 0 || days === 1) {
		return dayWord(days, locale)
	}
	return sentenceValue(row, place)
}

/**
 * @param {Date} day A moment.
 * @return {number} The start of its day, in the browser's time zone.
 */
function startOfDay(day) {
	return new Date(day.getFullYear(), day.getMonth(), day.getDate()).getTime()
}

/**
 * A field's value in a sentence: a date ("2026-11-28", or a date-time) as a
 * day in words, with its time of day ("12 december 09:48") when `withTime` is
 * set and the value has one, anything else as `localText`.
 *
 * @param {object} row The row.
 * @param {{field: string, collection?: object|null, locale?: string, now: Date, withTime?: boolean}} place The field, the collection (for its value labels), the page language, today and whether a time of day is written.
 * @return {string} The text.
 */
function sentenceValue(row, place) {
	const { field, collection, locale, now } = place
	if (field.includes('.')) {
		return placeText(row, field, collection, locale, now)
	}
	const day = isoDay(row?.[field])
	if (day !== null) {
		return writtenDay(day, { ...place, value: row[field] })
	}
	return localText(row, field, collection, locale)
}

/** The time of day a sentence writes: "09:48". */
const TIME_OF_DAY = { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }

/**
 * @param {Date} day The value as a moment.
 * @param {{locale?: string, now: Date, withTime?: boolean, value: string}} place The page language, today, whether a time of day is written and the stored value.
 * @return {string} The day in words, then its time of day when the place asks for it and the value has one.
 */
function writtenDay(day, place) {
	const tag = formatTag(place.locale, MIJN_LANGUAGES)
	const sameYear = day.getFullYear() === place.now.getFullYear()
	const written = day.toLocaleDateString(tag, {
		day: 'numeric',
		month: 'long',
		...(sameYear ? {} : { year: 'numeric' }),
	})
	if (place.withTime !== true || !hasTimeOfDay(place.value, day)) {
		return written
	}
	const time = day.toLocaleTimeString(tag, TIME_OF_DAY)
	return `${written} ${time}`
}

/**
 * @param {unknown} value A row's value, an ISO date or date-time.
 * @param {Date} day That value as a moment.
 * @return {boolean} Whether it carries a time that matters: a date-time that is not midnight. A plain date, or midnight, reads as a day only.
 */
function hasTimeOfDay(value, day) {
	return (
		/T\d{2}:\d{2}/.test(String(value))
		&& (day.getHours() !== 0 || day.getMinutes() !== 0)
	)
}

/**
 * @param {unknown} value A row's value.
 * @return {Date|null} The day when it is an ISO date or date-time, else null.
 */
function isoDay(value) {
	if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}(T|$)/.test(value.trim())) {
		return null
	}
	const text = value.trim()
	const day = /^\d{4}-\d{2}-\d{2}$/.test(text)
		? new Date(`${text}T00:00:00`)
		: new Date(text)
	return Number.isNaN(day.getTime()) ? null : day
}

/**
 * A row's amount in euros (`amountField`): "€ 185,00" on a Dutch page,
 * "€185.00" on an English one; '' when the block names no amount field or
 * the row holds no number there.
 *
 * @param {object} row The row.
 * @param {object} block The block.
 * @param {string} [locale] The page language.
 * @return {string} The amount, or ''.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-show-an-amount
 */
export function amountOf(row, block, locale = '') {
	const field = block?.amountField
	if (typeof field !== 'string' || field === '') {
		return ''
	}
	const value = numberOf(row?.[field])
	if (value === null) {
		return ''
	}
	const lang = formatTag(locale, MIJN_LANGUAGES)
	return formatCell(value, 'currency', { locale: lang, t: (key) => key })
}

/**
 * @param {object} row The row.
 * @param {object} block The block.
 * @return {unknown} The row's date for the line, '' without a field.
 */
function overlineValue(row, block) {
	const field = block?.overlineDateField
	return field ? row?.[field] : ''
}

/**
 * @param {string} value The row's date.
 * @param {{tr?: (key: string) => string, locale?: string, now: Date}} context The translator, the page language and today.
 * @return {string} "Today" on today, else the day in words.
 */
function overlineDay(value, context) {
	const { now } = context
	if (!value) {
		return ''
	}
	if (!isToday(value, now)) {
		return weekdayDay(value, context.locale, now)
	}
	return typeof context.tr === 'function' ? context.tr('Today') : 'Today'
}

/**
 * The line above a dated row's title (`overlineDateField`,
 * `overlineFields`): the day in words, "Vandaag" on today, then the fields
 * joined by a dot: "Vandaag · Nederlands", "Vrijdag 2 okt · Economie"
 * (vaartveld/MyOverview). '' when the block declares neither or the row
 * fills neither.
 *
 * @param {object} row The row.
 * @param {object} block The block.
 * @param {object} [collection] The collection, for its value labels.
 * @param {{now?: Date, tr?: (key: string) => string, locale?: string}} [context] Today, the translator and the page language.
 * @return {string} The line.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-carry-a-line-above-its-title
 */
export function overlineOf(row, block, collection = null, context = {}) {
	const now = context.now || new Date()
	const day = overlineDay(overlineValue(row, block), { ...context, now })
	return [day, joined(row, block?.overlineFields, ' · ', collection)]
		.filter(Boolean)
		.join(' · ')
}

/**
 * The note under a row's status: the entry of `statusNotes` for the row's
 * stored status value when the block declares one, else `statusNoteField`
 * and `statusNoteAtField`.
 *
 * @param {object} row The row.
 * @param {object} block The block.
 * @param {object} [collection] The collection, for its value labels.
 * @return {{statusNote: string, statusNoteAt: string, statusNoteTemplate: string}}
 * @spec openspec/changes/rows-status-note-per-state/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-say-a-different-note-per-status
 */
export function statusNoteOf(row, block, collection = null) {
	const own = ownStatusNote(row, block)
	const { field, atField } = noteFields(own, block)
	return {
		statusNote: textOf(row, field, collection),
		statusNoteAt: atField ? String(row?.[atField] ?? '').trim() : '',
		statusNoteTemplate: templateOf(own),
	}
}

/**
 * @param {object|null} own The block's own status note.
 * @param {object} block The block.
 * @return {{field: string, atField: string}} The fields of the note and of its time.
 */
function noteFields(own, block) {
	return own
		? { field: own.field, atField: own.atField }
		: { field: block?.statusNoteField, atField: block?.statusNoteAtField }
}

/**
 * @param {object|null} own The block's own status note.
 * @return {string} Its template, '' without one.
 */
function templateOf(own) {
	return typeof own?.template === 'string' ? own.template : ''
}

/**
 * The block's own `statusNotes` entry for the row's stored status value.
 *
 * @param {object} row The row.
 * @param {object} block The block.
 * @return {object|null} `{field, atField, template}`, or null.
 */
function ownStatusNote(row, block) {
	const notes = block?.statusNotes
	if (!notes || typeof notes !== 'object') {
		return null
	}
	const value = String(row?.[block?.statusField] ?? '')
	return Object.hasOwn(notes, value) ? notes[value] : null
}

/**
 * The extra parts of a `cards` card: a sub line, the status with its tone
 * and note, and the "coming up" part.
 *
 * @param {object} row The row.
 * @param {object} block The block.
 * @param {object} [collection] The collection, for its value labels.
 * @return {object} `{subtitle, status, tone, note, soon}`.
 */
export function cardParts(row, block, collection = null) {
	return {
		subtitle: joined(row, block?.subtitleFields, ' · ', collection),
		status: textOf(row, block?.statusField, collection),
		tone: toneOf(row, block),
		note: textOf(row, block?.noteField, collection),
		soon: textOf(row, block?.soonField, collection),
	}
}

/**
 * A number from a row, reading a Dutch decimal comma as well.
 *
 * @param {unknown} value The value.
 * @return {number|null} The number.
 */
export function numberOf(value) {
	if (typeof value === 'number') {
		return Number.isFinite(value) ? value : null
	}
	return typeof value === 'string' ? numberOfText(value) : null
}

/**
 * @param {string} value A text.
 * @return {number|null} The number it holds, a decimal comma allowed.
 */
function numberOfText(value) {
	if (value.trim() === '') {
		return null
	}
	const number = Number(value.trim().replace(',', '.'))
	return Number.isFinite(number) ? number : null
}

/**
 * A mark in the page language: "7,9" in Dutch, "7.9" in English.
 *
 * @param {number} value The mark.
 * @param {string} [locale] The page language.
 * @return {string} The mark.
 */
export function markText(value, locale) {
	return new Intl.NumberFormat(formatTag(locale, MIJN_LANGUAGES), {
		minimumFractionDigits: 1,
		maximumFractionDigits: 1,
	}).format(value)
}

/**
 * `display: bars`: one bar per row, as a share of `max`.
 *
 * @param {Array<object>} rows The rows.
 * @param {object} block The block.
 * @param {string} [locale] The page language.
 * @param {object} [collection] The collection, for its value labels.
 * @return {Array<object>} `{key, label, value, text, width}`; rows without a number are left out.
 */
export function barRows(rows, block, locale, collection = null) {
	const max = numberOf(block?.max) > 0 ? numberOf(block.max) : 10
	return (Array.isArray(rows) ? rows : [])
		.map((row, index) => {
			const value = numberOf(row?.[block?.valueField])
			return {
				key: keyOf(row, index),
				label: textOf(row, block?.labelField, collection),
				value,
				text: value === null ? '' : markText(value, locale),
				width:
					value === null
						? '0%'
						: `${Math.max(0, Math.min(100, Math.round((value / max) * 100)))}%`,
			}
		})
		.filter((bar) => bar.value !== null && bar.label !== '')
}

/**
 * `display: chips`: per row a label, its marks as chips, and the average.
 * A mark below `lowBelow` is marked low, which the chip says in words too.
 *
 * @param {Array<object>} rows The rows.
 * @param {object} block The block.
 * @param {string} [locale] The page language.
 * @param {object} [collection] The collection, for its value labels.
 * @return {Array<object>} `{key, label, marks: [{text, low}], average, averageLow}`.
 */
export function chipRows(rows, block, locale, collection = null) {
	const low = numberOf(block?.lowBelow)
	const isLow = (value) => low !== null && value !== null && value < low
	return (Array.isArray(rows) ? rows : [])
		.map((row, index) => {
			const values = Array.isArray(row?.[block?.valuesField])
				? row[block.valuesField]
				: []
			const marks = values
				.map((value) => numberOf(value))
				.filter((value) => value !== null)
				.map((value) => ({
					text: markText(value, locale),
					low: isLow(value),
				}))
			const average = numberOf(row?.[block?.averageField])
			return {
				key: keyOf(row, index),
				label: textOf(row, block?.labelField, collection),
				marks,
				average: average === null ? '' : markText(average, locale),
				averageLow: isLow(average),
			}
		})
		.filter((entry) => entry.label !== '')
}

/**
 * `display: segmented` on a kpi block: the share of each segment of one row.
 *
 * @param {object|null} row The row.
 * @param {object} block The block: `segments: [{field, label, tone}]`, `totalField` or `target`.
 * @return {{total: number, segments: Array<object>}|null} Each segment `{field, label, tone, value, width}`.
 */
export function segmentsOf(row, block) {
	if (!row) {
		return null
	}
	const segments = (Array.isArray(block?.segments) ? block.segments : []).map(
		(segment) => ({
			field: segment.field,
			label: String(segment.label || '').trim(),
			tone: ['positive', 'waiting', 'warning'].includes(segment.tone)
				? segment.tone
				: 'positive',
			value: Math.max(0, numberOf(row[segment.field]) ?? 0),
		}),
	)
	const declared = numberOf(row[block?.totalField]) ?? numberOf(block?.target)
	const sum = segments.reduce((total, segment) => total + segment.value, 0)
	const total = declared && declared > 0 ? declared : sum
	if (!total) {
		return {
			total: 0,
			segments: segments.map((segment) => ({ ...segment, width: '0%' })),
		}
	}
	return {
		total,
		segments: segments.map((segment) => ({
			...segment,
			width: `${Math.min(100, (segment.value / total) * 100).toFixed(2)}%`,
		})),
	}
}

/**
 * @param {object|undefined} values The block's `switchValues`.
 * @param {unknown} field The block's status field.
 * @return {boolean} Whether the block names a status field and an `on` and an `off` value.
 */
function isSwitch(values, field) {
	return (
		Boolean(values)
		&& typeof field === 'string'
		&& typeof values.on === 'string'
		&& typeof values.off === 'string'
	)
}

/**
 * Whether a dated row draws its status as a switch (`switchValues`), and
 * which way it stands: 'on' or 'off' when the row's status field holds one
 * of the block's two values, '' otherwise (the row keeps its pill and its
 * buttons, a signed mandate beside two consents).
 *
 * @param {object} row The row.
 * @param {object} block The block.
 * @return {''|'on'|'off'} The switch's position, or '' for no switch.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-block-may-draw-a-two-state-status-as-a-switch
 */
export function switchOf(row, block) {
	const values = block?.switchValues
	const field = block?.statusField
	if (!isSwitch(values, field)) {
		return ''
	}
	const value = row?.[field]
	if (value === values.on) {
		return 'on'
	}
	return value === values.off ? 'off' : ''
}
