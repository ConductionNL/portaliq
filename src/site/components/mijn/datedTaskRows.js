// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What one row of a tasks block with `display: rows` shows (tasks-as-dated-rows):
// a date tile, a badge beside the title, the row's text and a meta line.
// Imports only plain modules, so a node test reads it.
//
// @spec openspec/changes/archive/2026-12-06-tasks-as-dated-rows/specs/portal-contribution-contract/spec.md#requirement-a-tasks-block-may-show-its-tasks-as-dated-rows

import { formatTag } from '../../../shared/readingLanguage.js'
import { dayInWords } from './cases.js'

/** How many days ahead a due task still reads as soon, by default. */
const SOON_DAYS = 14

/**
 * A row value as text: a string, a number, or the strings of a list joined by a space.
 *
 * @param {string|number|Array|null|undefined} value The value.
 * @return {string}
 */
function textOfValue(value) {
	if (Array.isArray(value)) {
		return value.map(textOfValue).filter(Boolean).join(' ')
	}
	if (typeof value === 'number') {
		return String(value)
	}
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * The value a text field names: a plain field (`missingItems`), or a dotted
 * path into it (`missingItems.item`), where a list yields the named key of
 * each of its rows.
 *
 * @param {object} row The task row.
 * @param {string} path The field name or dotted path.
 * @return {(string|number|Array|object|undefined)} The value, or undefined.
 * @spec openspec/changes/archive/2026-12-06-task-rows-measures/specs/portal-contribution-contract/spec.md#requirement-a-task-rows-text-field-may-name-a-key-inside-a-list-of-rows
 */
function valueAtPath(row, path) {
	if (typeof path !== 'string' || path === '') {
		return undefined
	}
	return path.split('.').reduce(stepInto, row)
}

/**
 * @param {unknown} value The value so far.
 * @param {string} key The next key of the path.
 * @return {unknown} The key's value, for each item of a list.
 */
function stepInto(value, key) {
	if (Array.isArray(value)) {
		return value.map((item) => memberOf(item, key))
	}
	return memberOf(value, key)
}

/**
 * @param {unknown} value A value.
 * @param {string} key A key.
 * @return {unknown} The key's value when the value is an object.
 */
function memberOf(value, key) {
	return value && typeof value === 'object' ? value[key] : undefined
}

/**
 * The text of a task row: its text fields, joined.
 *
 * @param {object} block The block (`textFields?`).
 * @param {object} row The task's row.
 * @return {string} The text.
 */
function taskText(block, row) {
	return (Array.isArray(block?.textFields) ? block.textFields : [])
		.map((field) => textOfValue(valueAtPath(row, field)))
		.filter(Boolean)
		.join(' ')
}

/**
 * The subtitle parts of a task row, each in its own format.
 *
 * @param {object} block The block (`subtitleFields?`, `subtitleFormats?`).
 * @param {object} row The task's row.
 * @return {Array<string>} The parts that have a value.
 */
function subtitleParts(block, row) {
	const formats = block?.subtitleFormats || {}
	return (Array.isArray(block?.subtitleFields) ? block.subtitleFields : [])
		.map((field) => {
			const value = textOfValue(row[field])
			if (!value) {
				return ''
			}
			return typeof formats[field] === 'string'
				? formats[field].replace('{value}', value)
				: value
		})
		.filter(Boolean)
}

/**
 * @param {object} block The block.
 * @return {number} How many days count as soon.
 */
function soonDaysOf(block) {
	return Number.isInteger(block?.soonDays) ? block.soonDays : SOON_DAYS
}

/**
 * @param {Date|null} date The task's due date, or null.
 * @param {Date} today Today.
 * @return {number} The days left, infinite without a date.
 */
function daysUntil(date, today) {
	return date
		? Math.ceil((date.getTime() - today.getTime()) / 86400000)
		: Number.POSITIVE_INFINITY
}

/**
 * The badge a task row carries when its date is soon or later.
 *
 * @param {object} block The block (`soonDays?`, `badgeSoon?`, `badgeLater?`).
 * @param {Date|null} date The task's due date, or null when it has none.
 * @param {Date} today Today.
 * @return {{label: string, tone: string}|null} The badge, or null.
 */
function taskBadge(block, date, today) {
	const soonDays = soonDaysOf(block)
	const daysLeft = daysUntil(date, today)
	if (block?.badgeSoon && daysLeft <= soonDays) {
		return { label: block.badgeSoon, tone: 'warning' }
	}
	if (block?.badgeLater && daysLeft > soonDays) {
		return { label: block.badgeLater, tone: 'info' }
	}
	return null
}

/**
 * @param {Date} date The due date.
 * @param {string} locale The page language.
 * @return {string} The month in short, without a trailing dot.
 */
function monthText(date, locale) {
	return date
		.toLocaleDateString(formatTag(locale), { month: 'short' })
		.replace(/\.$/, '')
}

/**
 * @param {Array<string>} parts The subtitle parts, added to.
 * @param {string} due The due date.
 * @param {{today: Date, tr: (key: string, vars?: object) => string, locale: string}} context Today, the translator and the page language.
 * @return {void}
 */
function pushDueLine(parts, due, { today, tr, locale }) {
	const day = dayInWords(due, today, locale)
	if (day) {
		parts.push(tr('no later than {date}', { date: day }))
	}
}

/**
 * The parts of one dated task row.
 *
 * @param {object} entry The task row (`title`, `due`, `row`).
 * @param {object} block The block (`textFields?`, `subtitleFields?`, `subtitleFormats?`, `dueInLine?`, `soonDays?`, `badgeSoon?`, `badgeLater?`).
 * @param {Date} today Today.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} locale The page language.
 * @return {{day: string, month: string, dated: boolean, text: string, meta: string, badge: ({label: string, tone: string}|null)}}
 * @spec openspec/changes/archive/2026-12-06-tasks-as-dated-rows/specs/portal-contribution-contract/spec.md#requirement-a-tasks-block-may-show-its-tasks-as-dated-rows
 */
export function datedTaskParts(entry, block, today, tr, locale) {
	const row = entry?.row || {}
	const date = dueDate(entry)
	const dated = date !== null
	return {
		day: dated ? String(date.getDate()) : '–',
		month: dated ? monthText(date, locale) : tr('No date'),
		dated,
		text: taskText(block, row),
		meta: taskMeta(entry, block, date, { today, tr, locale }),
		badge: taskBadge(block, date, today),
	}
}

/**
 * @param {object} entry The task row.
 * @return {Date|null} Its due date, null when it has none or it is not a date.
 */
function dueDate(entry) {
	const date = entry?.due ? new Date(entry.due) : null
	return date && !Number.isNaN(date.getTime()) ? date : null
}

/**
 * @param {object} entry The task row.
 * @param {object} block The block.
 * @param {Date|null} date The task's due date.
 * @param {{today: Date, tr: (key: string, vars?: object) => string, locale: string}} context Today, the translator and the page language.
 * @return {string} The subtitle parts joined.
 */
function taskMeta(entry, block, date, context) {
	const parts = subtitleParts(block, entry?.row || {})
	if (block?.dueInLine === true && date) {
		pushDueLine(parts, entry.due, context)
	}
	return parts.join(' · ')
}
