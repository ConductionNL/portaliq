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
 * The value at a dotted path (`address.place`, `activities.0.code`), or undefined.
 *
 * @param {object} record The record.
 * @param {string} path The path.
 * @return {*}
 */
export function valueAt(record, path) {
	let here = record
	for (const part of String(path || '').split('.')) {
		if (part === '' || here === null || typeof here !== 'object') {
			return undefined
		}
		here = here[part]
	}
	return here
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
	const map = source?.[key + 's']
	const lang = String(locale || '').split('-')[0]
	if (
		map
		&& typeof map === 'object'
		&& !Array.isArray(map)
		&& typeof map[lang] === 'string'
		&& map[lang].trim() !== ''
	) {
		return map[lang].trim()
	}
	const own = source?.[key]
	return typeof own === 'string' ? own.trim() : ''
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
	const lang = String(locale || 'nl').split('-')[0]
	const dutch = lang === 'nl'
	const pad = (n) => String(n).padStart(2, '0')
	const time = dutch
		? `${pad(when.getHours())}.${pad(when.getMinutes())} uur`
		: `${pad(when.getHours())}:${pad(when.getMinutes())}`
	if (when.toDateString() === now.toDateString()) {
		return `${dutch ? 'vandaag' : 'today'}, ${time}`
	}
	let day
	try {
		day = new Intl.DateTimeFormat(lang, {
			day: 'numeric',
			month: 'long',
		}).format(when)
	} catch {
		day = value.slice(0, 10)
	}
	return `${day}, ${time}`
}

/**
 * How each named format writes a trimmed text.
 *
 * @type {Object<string, function(string, string, Date): string>}
 */
const TEXT_FORMATS = {
	date: (text, locale) => calendarDate(text.slice(0, 10), locale),
	moment: (text, locale, now) => momentInWords(text, locale, now),
	lower: (text, locale) => text.toLocaleLowerCase(locale || 'nl'),
	initials: (text) =>
		text
			.split(/\s+/)
			.filter((part) => /^\p{Lu}/u.test(part))
			.map((part) => part[0])
			.join('')
			.slice(0, 2),
	age: (text, locale, now) => ageFrom(text, now),
	language: (text, locale) => languageName(text, locale),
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
 * @param {*} value The value.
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
	if (
		value === null
		|| value === undefined
		|| typeof value === 'object'
		|| value === false
	) {
		return ''
	}
	const text = String(value).trim()
	return Object.hasOwn(TEXT_FORMATS, format)
		? TEXT_FORMATS[format](text, locale, now)
		: text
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
		return name
			? name.charAt(0).toLocaleUpperCase(locale || 'nl') + name.slice(1)
			: code
	} catch {
		return code
	}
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
				format: format || '',
				locale,
				now,
			})
			if (value !== '') {
				given++
			}
			return value
		},
	)
	if (asked > 0 && given === 0) {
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
	if (!link || typeof link !== 'object') {
		return null
	}
	const label = textIn(link, 'label', locale)
	const route = typeof link.route === 'string' ? link.route : ''
	const href = typeof link.href === 'string' ? link.href : ''
	if (label === '' || (route === '' && href === '')) {
		return null
	}
	return {
		label,
		route,
		href,
		icon: typeof link.icon === 'string' ? link.icon : '',
	}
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
	if (!action || typeof action !== 'object') {
		return null
	}
	const tone = ['secondary', 'danger'].includes(action.tone)
		? action.tone
		: 'primary'
	if (action.do === 'exportAll') {
		const label = textIn(action, 'label', locale)
		return label === ''
			? null
			: {
					label,
					route: '',
					href: '',
					icon: typeof action.icon === 'string' ? action.icon : '',
					tone,
					do: 'exportAll',
				}
	}
	const link = linkOf(action, locale)
	return link ? { ...link, tone, do: '' } : null
}

/**
 * The items of a list in the record, each read through the config's templates.
 *
 * @param {object} list The config list (`path`, `where`, `code`, `mark`, `title`, `text`, `badge`; the badge's
 *                     `tone` fixed, or read from `badgeTone`: true is info, false done).
 * @param {object} record The record.
 * @param {string} locale The reader's locale.
 * @param {Date} now Now.
 * @return {Array<object>}
 */
function itemsOf(list, record, locale, now) {
	const items = valueAt(record, list?.path)
	if (!Array.isArray(items)) {
		return []
	}
	// `where` keeps the items whose paths hold the given values
	// ({"relation": "child"}: the children of a family).
	const where =
		list.where && typeof list.where === 'object'
			? Object.entries(list.where)
			: []
	return items
		.filter(
			(item) =>
				item
				&& typeof item === 'object'
				&& where.every(([path, value]) => valueAt(item, path) === value),
		)
		.map((item) => {
			const fill = (key) =>
				filledFrom(textIn(list, key, locale), item, locale, now)
			const tone =
				list.tone || (list.badgeTone ? valueAt(item, list.badgeTone) : '')
			return {
				code: fill('code'),
				mark: fill('mark'),
				title: fill('title'),
				text: fill('text'),
				badge: fill('badge'),
				tone:
					typeof tone === 'string'
						? tone
						: tone === true
							? 'info'
							: 'done',
			}
		})
		.filter((item) => item.title !== '' || item.code !== '')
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
	if (!section || typeof section !== 'object') {
		return null
	}
	const fill = (source, key) =>
		filledFrom(textIn(source, key, locale), record, locale, now)
	const rows = rowsOf(section, locale, fill)
	const notes = notesOf(section, locale, fill)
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
		labelWidth: Number.isInteger(section.labelWidth) ? section.labelWidth : 0,
		items: section.list ? itemsOf(section.list, record, locale, now) : [],
		people: section.people ? itemsOf(section.people, record, locale, now) : [],
		notes,
		notice: noticeOf(section.notice, locale, fill),
		// `notes` holds the note cards, so the line's translations sit in `noteTranslations`.
		note: filledFrom(
			textIn(
				{ note: section.note, notes: section.noteTranslations },
				'note',
				locale,
			),
			record,
			locale,
			now,
		),
		link: linkOf(section.link, locale),
	}
	return out.title === '' || isEmptySection(out) ? null : out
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
 * @param {string} locale The reader's locale.
 * @param {function(object, string): string} fill Reads a filled text.
 * @return {Array<object>} The rows that have a label and a value.
 */
function rowsOf(section, locale, fill) {
	return (Array.isArray(section.rows) ? section.rows : [])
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
 * @param {string} locale The reader's locale.
 * @param {function(object, string): string} fill Reads a filled text.
 * @return {Array<object>} The notes that have a title or a text.
 */
function notesOf(section, locale, fill) {
	return (Array.isArray(section.notes) ? section.notes : [])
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
 * @param {*} notice The config notice.
 * @param {string} locale The reader's locale.
 * @param {function(object, string): string} fill Reads a filled text.
 * @return {object|null} The notice.
 */
function noticeOf(notice, locale, fill) {
	if (!notice || typeof notice !== 'object') {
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
	if (
		!config
		|| typeof config !== 'object'
		|| !record
		|| typeof record !== 'object'
	) {
		return null
	}
	const sections = (list) =>
		(Array.isArray(list) ? list : [])
			.map((section) => sectionOf(section, record, locale, now))
			.filter(Boolean)
	return {
		meta: filledFrom(textIn(config, 'meta', locale), record, locale, now),
		title: filledFrom(textIn(config, 'title', locale), record, locale, now),
		intro: filledFrom(textIn(config, 'intro', locale), record, locale, now),
		actions: (Array.isArray(config.actions) ? config.actions : [])
			.map((action) => actionOf(action, locale))
			.filter(Boolean),
		main: sections(config.main),
		aside: sections(config.aside),
		columns: config.columns === 'even' ? 'even' : '',
		signIns: config.signIns === true,
	}
}
