// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// My details drawn from the record the account is linked to
// (details-from-linked-record). The portal's `detailsRecord` says which
// sections, rows, lists and notes the page draws and where each value sits in
// the record; this file turns that and the record into what the page renders.
// It knows no register, schema or field name of its own. Imports only
// format.js, so the node specs run it as a plain script.
//
// @spec openspec/changes/details-from-linked-record/specs/registered-details/spec.md

import { calendarDate } from './format.js'

/**
 * Whether a value is an object (arrays included).
 *
 * @param {unknown} value The value.
 * @return {boolean} True for a non-null object.
 */
function isObject(value) {
	return Boolean(value) && typeof value === 'object'
}

/**
 * A value when it is a string, else ''.
 *
 * @param {unknown} value The value.
 * @return {string} The string.
 */
function stringOrEmpty(value) {
	return typeof value === 'string' ? value : ''
}

/**
 * A config list, or an empty one when it is none.
 *
 * @param {unknown} value The value.
 * @return {Array} The list.
 */
function listOf(value) {
	return Array.isArray(value) ? value : []
}

/**
 * The parts of a dotted path.
 *
 * @param {string} path The path.
 * @return {string[]} The parts.
 */
function pathParts(path) {
	return String(path || '').split('.')
}

/**
 * The value at a dotted path (`address.place`, `activities.0.code`), or undefined.
 *
 * @param {object} record The record.
 * @param {string} path The path.
 * @return {unknown}
 */
export function valueAt(record, path) {
	let here = record
	for (const part of pathParts(path)) {
		if (part === '' || !isObject(here)) {
			return undefined
		}
		here = here[part]
	}
	return here
}

/**
 * The trimmed text a translations map holds for a language, or ''.
 *
 * @param {unknown} map The translations map.
 * @param {string} lang The language.
 * @return {string} The text.
 */
function translationIn(map, lang) {
	if (!isObject(map) || Array.isArray(map)) {
		return ''
	}
	return stringOrEmpty(map[lang]).trim()
}

/**
 * A text in the reader's language: `<key>s[locale]`, else `<key>`.
 *
 * @param {object} source The config object.
 * @param {string} key The key.
 * @param {string} locale The reader's locale.
 * @return {string}
 */
export function textIn(source, key, locale) {
	const lang = String(locale || '').split('-')[0]
	const translated = translationIn(source?.[key + 's'], lang)
	if (translated !== '') {
		return translated
	}
	return stringOrEmpty(source?.[key]).trim()
}

/**
 * The moment a record changed, in words: "vandaag, 09.14 uur", else the date
 * and time.
 *
 * @param {string} value An ISO 8601 moment.
 * @param {string} locale The reader's locale.
 * @param {Date} now Now.
 * @return {string}
 */
export function momentInWords(value, locale, now = new Date()) {
	const when = new Date(value)
	if (!value || Number.isNaN(when.getTime())) {
		return ''
	}
	// Dutch words for a Dutch reader only; any other language reads English
	// words and its own date (reading-language: never Dutch by default).
	const lang = languageOf(locale)
	const dutch = lang === 'nl'
	const time = timeOfDay(when, dutch)
	if (when.toDateString() === now.toDateString()) {
		return `${todayWord(dutch)}, ${time}`
	}
	return `${dayOf(when, { lang, value })}, ${time}`
}

/**
 * The language of a locale, Dutch when none is given.
 *
 * @param {string} locale The reader's locale.
 * @return {string} The language.
 */
function languageOf(locale) {
	return String(locale || 'nl').split('-')[0]
}

/**
 * The word for today.
 *
 * @param {boolean} dutch Whether the reader is Dutch.
 * @return {string} The word.
 */
function todayWord(dutch) {
	return dutch ? 'vandaag' : 'today'
}

/**
 * The time of day: "09.14 uur" for a Dutch reader, "09:14" otherwise.
 *
 * @param {Date} when The moment.
 * @param {boolean} dutch Whether the reader is Dutch.
 * @return {string} The time.
 */
function timeOfDay(when, dutch) {
	const pad = (n) => String(n).padStart(2, '0')
	const hours = pad(when.getHours())
	const minutes = pad(when.getMinutes())
	return dutch ? `${hours}.${minutes} uur` : `${hours}:${minutes}`
}

/**
 * The day of a moment in the reader's language, else the ISO date.
 *
 * @param {Date} when The moment.
 * @param {{lang: string, value: string}} source The language and the ISO 8601 moment.
 * @return {string} The day.
 */
function dayOf(when, source) {
	const { lang, value } = source
	try {
		return new Intl.DateTimeFormat(lang, {
			day: 'numeric',
			month: 'long',
		}).format(when)
	} catch {
		return value.slice(0, 10)
	}
}

/**
 * How each named format writes a trimmed text.
 *
 * @type {Object<string, function(string, {locale: string, now: Date}): string>}
 */
const TEXT_FORMATS = {
	date: (text, how) => calendarDate(text.slice(0, 10), how.locale),
	moment: (text, how) => momentInWords(text, how.locale, how.now),
	lower: (text, how) => text.toLocaleLowerCase(how.locale || 'nl'),
	initials: (text) =>
		text
			.split(/\s+/)
			.filter((part) => /^\p{Lu}/u.test(part))
			.map((part) => part[0])
			.join('')
			.slice(0, 2),
	age: (text, how) => ageFrom(text, how.now),
	language: (text, how) => languageName(text, how.locale),
	postcode: (text) => text.replace(/^(\d{4})\s*([A-Za-z]{2})$/, '$1 $2'),
	masked: (text) => text.replace(/^\*+/, '•••• '),
}

/**
 * One value as text: a list joins its items on new lines, a date
 * (`|date`) reads "1 december 2026", a moment (`|moment`) "vandaag, 09.14 uur",
 * `|lower` in lower case, `|initials` the first letters of the capitalised words,
 * `|age` the years since a birth year, `|language` a language code by its name,
 * `|masked` a masked number with dots (`****3731` reads "•••• 3731") and
 * `|postcode` a Dutch postcode with its space ("1017 KH").
 *
 * @param {unknown} value The value.
 * @param {object} how How to write it.
 * @param {string} how.format '', 'date', 'moment', 'lower', 'initials', 'age', 'language', 'masked' or 'postcode'.
 * @param {string} how.locale The reader's locale.
 * @param {Date} how.now Now.
 * @return {string}
 */
function asText(value, { format, locale, now }) {
	if (Array.isArray(value)) {
		return value
			.map((item) => asText(item, { format, locale, now }))
			.filter((item) => item !== '')
			.join('\n')
	}
	if (isUnwritable(value)) {
		return ''
	}
	const text = String(value).trim()
	return Object.hasOwn(TEXT_FORMATS, format)
		? TEXT_FORMATS[format](text, { locale, now })
		: text
}

/**
 * Whether a value has no text form (empty, an object, or false).
 *
 * @param {unknown} value The value.
 * @return {boolean} True when it reads as ''.
 */
function isUnwritable(value) {
	return (
		value === null
		|| value === undefined
		|| typeof value === 'object'
		|| value === false
	)
}

/**
 * The years since a birth year (`2014` reads "12" in 2026), or ''.
 *
 * @param {string} year A four-digit year.
 * @param {Date} now Now.
 * @return {string}
 */
function ageFrom(year, now) {
	if (!/^\d{4}$/.test(year)) {
		return ''
	}
	const years = now.getFullYear() - Number(year)
	return years >= 0 ? String(years) : ''
}

/**
 * A name with its first letter in capitals.
 *
 * @param {string} name The name.
 * @param {string} locale The reader's locale.
 * @return {string} The name.
 */
function capitalised(name, locale) {
	return name.charAt(0).toLocaleUpperCase(locale || 'nl') + name.slice(1)
}

/**
 * A language code as the reader's language names it (`nl` reads "Nederlands"
 * for a Dutch reader, "Dutch" for an English one), else the code.
 *
 * @param {string} code The language code.
 * @param {string} locale The reader's locale.
 * @return {string}
 */
function languageName(code, locale) {
	if (!/^[a-z]{2,3}(-[A-Za-z]{2})?$/.test(code)) {
		return code
	}
	try {
		const name = new Intl.DisplayNames([locale || 'nl'], {
			type: 'language',
		}).of(code)
		return name ? capitalised(name, locale) : code
	} catch {
		return code
	}
}

/**
 * Whether placeholders were asked and none was given.
 *
 * @param {number} asked How many placeholders.
 * @param {number} given How many were filled.
 * @return {boolean} True when every one was empty.
 */
function allEmpty(asked, given) {
	return asked > 0 && given === 0
}

/**
 * A template with `{path}` and `{path|date}` / `{path|moment}` placeholders
 * filled from the record. A template whose every placeholder is empty
 * answers '' (so its row is left out); fixed text around a filled
 * placeholder stays.
 *
 * @param {string} template The template.
 * @param {object} record The record.
 * @param {string} locale The reader's locale.
 * @param {Date} now Now.
 * @return {string}
 */
export function filledFrom(template, record, locale = 'nl', now = new Date()) {
	const text = String(template || '')
	let asked = 0
	let given = 0
	const out = text.replace(
		/\{([A-Za-z0-9_.@]+)(?:\|(date|moment|lower|initials|age|language|masked|postcode))?\}/g,
		(whole, path, format) => {
			asked++
			const value = asText(valueAt(record, path), {
				format,
				locale,
				now,
			})
			if (value !== '') {
				given++
			}
			return value
		},
	)
	if (allEmpty(asked, given)) {
		return ''
	}
	return out.replace(/[ \t]{2,}/g, ' ').trim()
}

/**
 * A link of the config: its label and route or href, or null.
 *
 * @param {object} link The config link.
 * @param {string} locale The reader's locale.
 * @return {{label: string, route: string, href: string, icon: string}|null}
 */
function linkOf(link, locale) {
	if (!isObject(link)) {
		return null
	}
	const label = textIn(link, 'label', locale)
	const route = stringOrEmpty(link.route)
	const href = stringOrEmpty(link.href)
	if (label === '' || (route === '' && href === '')) {
		return null
	}
	return { label, route, href, icon: stringOrEmpty(link.icon) }
}

/**
 * The download-everything button, or null without a label.
 *
 * @param {object} action The config action.
 * @param {{tone: string, locale: string}} look The button's tone and the reader's locale.
 * @return {object|null} The button.
 */
function exportAction(action, look) {
	const { tone, locale } = look
	const label = textIn(action, 'label', locale)
	if (label === '') {
		return null
	}
	const icon = stringOrEmpty(action.icon)
	return { label, route: '', href: '', icon, tone, do: 'exportAll' }
}

/**
 * A button of the page's head: a link, or `do: 'exportAll'` (ask for
 * everything as one file, download-everything-we-hold). Its tone is
 * primary, secondary, or danger (an outlined button in the danger colour,
 * board frankendesk/PtMyData 'Verwijdering vragen').
 *
 * @param {object} action The config action.
 * @param {string} locale The reader's locale.
 * @return {object|null}
 */
function actionOf(action, locale) {
	if (!isObject(action)) {
		return null
	}
	const tone = ['secondary', 'danger'].includes(action.tone)
		? action.tone
		: 'primary'
	if (action.do === 'exportAll') {
		return exportAction(action, { tone, locale })
	}
	const link = linkOf(action, locale)
	return link ? { ...link, tone, do: '' } : null
}

/**
 * The items of a list in the record, each read through the config's templates.
 *
 * @param {object} list The config list (`path`, `where`, `code`, `mark`, `title`, `text`, `badge`; the badge's
 *                     `tone` fixed, or read from `badgeTone`: true is info, false done).
 * @param {{record: object, locale: string, now: Date}} reading The record, the reader's locale and now.
 * @return {Array<object>}
 */
function itemsOf(list, reading) {
	const { record, locale, now } = reading
	const items = valueAt(record, list?.path)
	if (!Array.isArray(items)) {
		return []
	}
	// `where` keeps the items whose paths hold the given values
	// ({"relation": "child"}: the children of a family).
	const where = isObject(list.where) ? Object.entries(list.where) : []
	return items
		.filter((item) => isObject(item) && holdsAll(item, where))
		.map((item) => itemOf(list, { item, locale, now }))
		.filter((item) => item.title !== '' || item.code !== '')
}

/**
 * Whether an item holds every given value at its path.
 *
 * @param {object} item The item.
 * @param {Array<[string, unknown]>} where The `[path, value]` pairs.
 * @return {boolean} True when all hold.
 */
function holdsAll(item, where) {
	return where.every(([path, value]) => valueAt(item, path) === value)
}

/**
 * The tone of a list item's badge.
 *
 * @param {object} list The config list.
 * @param {object} item The item.
 * @return {string} The tone.
 */
function toneOf(list, item) {
	const tone = list.tone || (list.badgeTone ? valueAt(item, list.badgeTone) : '')
	if (typeof tone === 'string') {
		return tone
	}
	return tone === true ? 'info' : 'done'
}

/**
 * One list item read through the config's templates.
 *
 * @param {object} list The config list.
 * @param {{item: object, locale: string, now: Date}} reading The record's item, the reader's locale and now.
 * @return {object} The item.
 */
function itemOf(list, reading) {
	const { item, locale, now } = reading
	const fill = (key) => filledFrom(textIn(list, key, locale), item, locale, now)
	return {
		code: fill('code'),
		mark: fill('mark'),
		title: fill('title'),
		text: fill('text'),
		badge: fill('badge'),
		tone: toneOf(list, item),
	}
}

/**
 * One section of the page, read from the record.
 *
 * @param {object} section The config section.
 * @param {object} record The record.
 * @param {string} locale The reader's locale.
 * @param {Date} now Now.
 * @return {object|null} Null when it has nothing to show.
 */
export function sectionOf(section, record, locale, now) {
	if (!isObject(section)) {
		return null
	}
	const reading = { record, locale, now }
	const fill = (source, key) =>
		filledFrom(textIn(source, key, locale), record, locale, now)
	const rows = rowsOf(section, { locale, fill })
	const notes = notesOf(section, { locale, fill })
	const out = {
		title: fill(section, 'title'),
		tone: section.tone === 'tint' ? 'tint' : '',
		action: linkOf(section.action, locale),
		lead: fill(section, 'lead'),
		leadMeta: fill(section, 'leadMeta'),
		text: fill(section, 'text'),
		rows,
		// Whether the rows end in a source line or a link: then every row
		// gets that third column.
		rowEnds: rows.some((row) => Boolean(row.meta || row.link)),
		labelWidth: labelWidthOf(section),
		items: itemsIn(section.list, reading),
		people: itemsIn(section.people, reading),
		notes,
		notice: noticeOf(section.notice, { locale, fill }),
		note: noteLine(section, reading),
		link: linkOf(section.link, locale),
	}
	return out.title === '' || isEmptySection(out) ? null : out
}

/**
 * The section's single note line, from its own translations.
 *
 * @param {object} section The section.
 * @param {{record: object, locale: string, now: Date|null}} reading The record and the page.
 * @return {string} The line.
 */
function noteLine(section, reading) {
	const { record, locale, now } = reading
	// `notes` holds the note cards, so the line's translations sit in `noteTranslations`.
	const source = { note: section.note, notes: section.noteTranslations }
	return filledFrom(textIn(source, 'note', locale), record, locale, now)
}

/**
 * The items of an optional config list.
 *
 * @param {object|undefined} list The config list.
 * @param {{record: object, locale: string, now: Date}} reading The record, the reader's locale and now.
 * @return {Array<object>} The items.
 */
function itemsIn(list, reading) {
	return list ? itemsOf(list, reading) : []
}

/**
 * The width of a section's label column, 0 when unset.
 *
 * @param {object} section The config section.
 * @return {number} The width.
 */
function labelWidthOf(section) {
	return Number.isInteger(section.labelWidth) ? section.labelWidth : 0
}

/**
 * Whether a section has nothing to show besides its title.
 *
 * @param {object} out The section.
 * @return {boolean}
 */
function isEmptySection(out) {
	return (
		out.rows.length + out.items.length + out.people.length + out.notes.length
			=== 0
		&& out.text === ''
		&& out.note === ''
		&& out.notice === null
	)
}

/**
 * The rows of a section. A row may carry a muted line at its end (`meta`:
 * where the value comes from) and a link (`link`: "wijzig").
 *
 * @param {object} section The config section.
 * @param {{locale: string, fill: function(object, string): string}} reading The reader's locale and the reader of a filled text.
 * @return {Array<object>} The rows that have a label and a value.
 */
function rowsOf(section, reading) {
	const { locale, fill } = reading
	return listOf(section.rows)
		.map((row) => {
			const meta = fill(row, 'meta')
			const link = linkOf(row.link, locale)
			return {
				label: textIn(row, 'label', locale),
				value: fill(row, 'value'),
				...(meta !== '' ? { meta } : {}),
				...(link ? { link } : {}),
			}
		})
		.filter((row) => row.label !== '' && row.value !== '')
}

/**
 * The note cards of a section.
 *
 * @param {object} section The config section.
 * @param {{locale: string, fill: function(object, string): string}} reading The reader's locale and the reader of a filled text.
 * @return {Array<object>} The notes that have a title or a text.
 */
function notesOf(section, reading) {
	const { locale, fill } = reading
	return listOf(section.notes)
		.map((note) => ({
			title: fill(note, 'title'),
			text: fill(note, 'text'),
			link: linkOf(note.link, locale),
		}))
		.filter((note) => note.title !== '' || note.text !== '')
}

/**
 * The notice of a section, or null without a title.
 *
 * @param {unknown} notice The config notice.
 * @param {{locale: string, fill: function(object, string): string}} reading The reader's locale and the reader of a filled text.
 * @return {object|null} The notice.
 */
function noticeOf(notice, reading) {
	const { locale, fill } = reading
	if (!isObject(notice)) {
		return null
	}
	const shaped = {
		title: fill(notice, 'title'),
		text: fill(notice, 'text'),
		badge: fill(notice, 'badge'),
		link: linkOf(notice.link, locale),
	}
	return shaped.title !== '' ? shaped : null
}

/**
 * The sections of a column of the page.
 *
 * @param {unknown} list The config sections.
 * @param {{record: object, locale: string, now: Date}} reading The record, the reader's locale and now.
 * @return {Array<object>} The sections with something to show.
 */
function sectionsOf(list, reading) {
	const { record, locale, now } = reading
	return listOf(list)
		.map((section) => sectionOf(section, record, locale, now))
		.filter(Boolean)
}

/**
 * The column layout of the page.
 *
 * @param {object} config The portal's `detailsRecord`.
 * @return {string} 'even' or ''.
 */
function columnsOf(config) {
	return config.columns === 'even' ? 'even' : ''
}

/**
 * The whole page: the line above the heading, the heading, the sentence
 * under it, the buttons, and the sections of the main and side columns.
 *
 * @param {object} config The portal's `detailsRecord`.
 * @param {object} record The linked record.
 * @param {string} locale The reader's locale.
 * @param {Date} now Now.
 * @return {object|null} Null when the portal sets no `detailsRecord`.
 */
export function recordPage(config, record, locale = 'nl', now = new Date()) {
	if (!isObject(config) || !isObject(record)) {
		return null
	}
	const sections = (list) => sectionsOf(list, { record, locale, now })
	return {
		meta: filledFrom(textIn(config, 'meta', locale), record, locale, now),
		title: filledFrom(textIn(config, 'title', locale), record, locale, now),
		intro: filledFrom(textIn(config, 'intro', locale), record, locale, now),
		actions: listOf(config.actions)
			.map((action) => actionOf(action, locale))
			.filter(Boolean),
		main: sections(config.main),
		aside: sections(config.aside),
		columns: columnsOf(config),
		signIns: config.signIns === true,
	}
}
