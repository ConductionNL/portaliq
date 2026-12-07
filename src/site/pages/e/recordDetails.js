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
	if (map && typeof map === 'object' && !Array.isArray(map) && typeof map[lang] === 'string' && map[lang].trim() !== '') {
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
	const time = dutch ? `${pad(when.getHours())}.${pad(when.getMinutes())} uur` : `${pad(when.getHours())}:${pad(when.getMinutes())}`
	if (when.toDateString() === now.toDateString()) {
		return `${dutch ? 'vandaag' : 'today'}, ${time}`
	}
	let day
	try {
		day = new Intl.DateTimeFormat(lang, { day: 'numeric', month: 'long' }).format(when)
	} catch {
		day = value.slice(0, 10)
	}
	return `${day}, ${time}`
}

/**
 * One value as text: a list joins its items on new lines, a date
 * (`|date`) reads "1 december 2026", a moment (`|moment`) "vandaag, 09.14 uur",
 * `|lower` in lower case and `|initials` the first letters of the capitalised words.
 *
 * @param {*} value The value.
 * @param {string} format '', 'date', 'moment', 'lower' or 'initials'.
 * @param {string} locale The reader's locale.
 * @param {Date} now Now.
 * @return {string}
 */
function asText(value, format, locale, now) {
	if (Array.isArray(value)) {
		return value.map((item) => asText(item, format, locale, now)).filter((item) => item !== '').join('\n')
	}
	if (value === null || value === undefined || typeof value === 'object' || value === false) {
		return ''
	}
	const text = String(value).trim()
	if (format === 'date') {
		return calendarDate(text.slice(0, 10), locale)
	}
	if (format === 'moment') {
		return momentInWords(text, locale, now)
	}
	if (format === 'lower') {
		return text.toLocaleLowerCase(locale || 'nl')
	}
	if (format === 'initials') {
		return text.split(/\s+/).filter((part) => /^\p{Lu}/u.test(part)).map((part) => part[0]).join('').slice(0, 2)
	}
	return text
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
	const out = text.replace(/\{([A-Za-z0-9_.@]+)(?:\|(date|moment|lower|initials))?\}/g, (whole, path, format) => {
		asked++
		const value = asText(valueAt(record, path), format || '', locale, now)
		if (value !== '') {
			given++
		}
		return value
	})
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
	return { label, route, href, icon: typeof link.icon === 'string' ? link.icon : '' }
}

/**
 * The items of a list in the record, each read through the config's templates.
 *
 * @param {object} list The config list (`path`, `code`, `mark`, `title`, `text`, `badge`; the badge's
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
	return items.filter((item) => item && typeof item === 'object').map((item) => {
		const fill = (key) => filledFrom(textIn(list, key, locale), item, locale, now)
		const tone = list.tone || (list.badgeTone ? valueAt(item, list.badgeTone) : '')
		return {
			code: fill('code'),
			mark: fill('mark'),
			title: fill('title'),
			text: fill('text'),
			badge: fill('badge'),
			tone: typeof tone === 'string' ? tone : (tone === true ? 'info' : 'done'),
		}
	}).filter((item) => item.title !== '' || item.code !== '')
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
	const fill = (source, key) => filledFrom(textIn(source, key, locale), record, locale, now)
	const rows = (Array.isArray(section.rows) ? section.rows : [])
		.map((row) => ({ label: textIn(row, 'label', locale), value: fill(row, 'value') }))
		.filter((row) => row.label !== '' && row.value !== '')
	const notes = (Array.isArray(section.notes) ? section.notes : [])
		.map((note) => ({ title: fill(note, 'title'), text: fill(note, 'text'), link: linkOf(note.link, locale) }))
		.filter((note) => note.title !== '' || note.text !== '')
	const notice = section.notice && typeof section.notice === 'object'
		? {
			title: fill(section.notice, 'title'),
			text: fill(section.notice, 'text'),
			badge: fill(section.notice, 'badge'),
			link: linkOf(section.notice.link, locale),
		}
		: null
	const out = {
		title: fill(section, 'title'),
		tone: section.tone === 'tint' ? 'tint' : '',
		action: linkOf(section.action, locale),
		lead: fill(section, 'lead'),
		leadMeta: fill(section, 'leadMeta'),
		text: fill(section, 'text'),
		rows,
		labelWidth: Number.isInteger(section.labelWidth) ? section.labelWidth : 0,
		items: section.list ? itemsOf(section.list, record, locale, now) : [],
		people: section.people ? itemsOf(section.people, record, locale, now) : [],
		notes,
		notice: notice && notice.title !== '' ? notice : null,
		note: fill(section, 'note'),
		link: linkOf(section.link, locale),
	}
	const empty = rows.length + out.items.length + out.people.length + notes.length === 0
		&& out.text === '' && out.note === '' && out.notice === null
	return out.title === '' || empty ? null : out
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
	if (!config || typeof config !== 'object' || !record || typeof record !== 'object') {
		return null
	}
	const sections = (list) => (Array.isArray(list) ? list : [])
		.map((section) => sectionOf(section, record, locale, now))
		.filter(Boolean)
	return {
		meta: filledFrom(textIn(config, 'meta', locale), record, locale, now),
		title: filledFrom(textIn(config, 'title', locale), record, locale, now),
		intro: filledFrom(textIn(config, 'intro', locale), record, locale, now),
		actions: (Array.isArray(config.actions) ? config.actions : [])
			.map((action) => {
				const link = linkOf(action, locale)
				return link ? { ...link, tone: action.tone === 'secondary' ? 'secondary' : 'primary' } : null
			})
			.filter(Boolean),
		main: sections(config.main),
		aside: sections(config.aside),
		signIns: config.signIns === true,
	}
}
