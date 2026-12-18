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
	return path.split('.').reduce((value, key) => {
		if (Array.isArray(value)) {
			return value.map((item) =>
				item && typeof item === 'object' ? item[key] : undefined,
			)
		}
		return value && typeof value === 'object' ? value[key] : undefined
	}, row)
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
 * The badge a task row carries when its date is soon or later.
 *
 * @param {object} block The block (`soonDays?`, `badgeSoon?`, `badgeLater?`).
 * @param {Date|null} date The task's due date, or null when it has none.
 * @param {Date} today Today.
 * @return {{label: string, tone: string}|null} The badge, or null.
 */
function taskBadge(block, date, today) {
	const soonDays = Number.isInteger(block?.soonDays) ? block.soonDays : SOON_DAYS
	const daysLeft = date
		? Math.ceil((date.getTime() - today.getTime()) / 86400000)
		: Number.POSITIVE_INFINITY
	if (block?.badgeSoon && daysLeft <= soonDays) {
		return { label: block.badgeSoon, tone: 'warning' }
	}
	if (block?.badgeLater && daysLeft > soonDays) {
		return { label: block.badgeLater, tone: 'info' }
	}
	return null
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
	const date = entry?.due ? new Date(entry.due) : null
	const dated = Boolean(date) && !Number.isNaN(date.getTime())
	const month = dated
		? date
				.toLocaleDateString(formatTag(locale), { month: 'short' })
				.replace(/\.$/, '')
		: tr('No date')

	const text = taskText(block, row)
	const parts = subtitleParts(block, row)
	if (block?.dueInLine === true && dated) {
		const day = dayInWords(entry.due, today, locale)
		if (day) {
			parts.push(tr('no later than {date}', { date: day }))
		}
	}

	const badge = taskBadge(block, dated ? date : null, today)

	return {
		day: dated ? String(date.getDate()) : '–',
		month,
		dated,
		text,
		meta: parts.join(' · '),
		badge,
	}
}
