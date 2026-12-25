// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The values a text block on a record page derives for today (board
// wilgenboom/Detail: "Vera is vandaag op school. Om 13:15 uur heeft ze gym."):
// `{today}`, the record's status chip for today (card-status-today), and
// `{nextTime}` / `{nextTitle}`, the next item of another collection that
// starts later today. Nothing is stored. No Vue, so node tests it.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-on-a-record-page-may-say-where-the-record-stands-today-and-what-comes-next

import { formatTag } from '../../../shared/readingLanguage.js'
import { cardStatus } from './cardStatus.js'

/** The placeholders a text block may name beside the record's own fields. */
export const TODAY_FIELDS = ['today', 'nextTime', 'nextTitle']

/**
 * @param {unknown} value A date-time.
 * @return {Date|null} The moment, or null.
 */
function momentOf(value) {
	if (typeof value !== 'string' || value === '') {
		return null
	}
	const date = new Date(value)
	return Number.isNaN(date.getTime()) ? null : date
}

/**
 * @param {Date} a A moment.
 * @param {Date} b Another.
 * @return {boolean} Whether both fall on the same local day.
 */
function sameDay(a, b) {
	return (
		a.getFullYear() === b.getFullYear()
		&& a.getMonth() === b.getMonth()
		&& a.getDate() === b.getDate()
	)
}

/**
 * The first row that starts later today, by its start.
 *
 * @param {Array<object>} rows The rows, already narrowed to the record.
 * @param {{startField: string, titleField: string}} next The block's `next`.
 * @param {Date} now The site's clock.
 * @return {{start: Date, title: string}|null} The item, or null.
 */
export function nextToday(rows, next, now) {
	let found = null
	const ctx = { next, now }
	for (const row of Array.isArray(rows) ? rows : []) {
		const candidate = laterToday(row, ctx)
		if (isEarlier(candidate, found)) {
			found = candidate
		}
	}
	return found
}

/**
 * @param {{start: Date}|null} candidate An item.
 * @param {{start: Date}|null} found The earliest item so far.
 * @return {boolean} Whether the candidate exists and starts before the one found.
 */
function isEarlier(candidate, found) {
	return Boolean(candidate) && (!found || candidate.start < found.start)
}

/**
 * @param {object} row One row.
 * @param {{next: {startField: string, titleField: string}, now: Date}} ctx The block's `next` and the site's clock.
 * @return {{start: Date, title: string}|null} The row as an item, null unless it starts later today and has a title.
 */
function laterToday(row, ctx) {
	const { next, now } = ctx
	const start = momentOf(row?.[next.startField])
	const title = String(row?.[next.titleField] ?? '').trim()
	return title !== '' && startsLaterToday(start, now) ? { start, title } : null
}

/**
 * @param {Date|null} start A row's start.
 * @param {Date} now The site's clock.
 * @return {boolean} Whether it is a moment not before now, on the same day.
 */
function startsLaterToday(start, now) {
	return Boolean(start) && start >= now && sameDay(start, now)
}

/**
 * The values `{today}`, `{nextTime}` and `{nextTitle}` for a text block,
 * each left out when there is nothing to say, so its sentence drops.
 *
 * @param {object|null} record The open record.
 * @param {object} block The text block, with `status` and/or `next`.
 * @param {object} loaded The loaded rows.
 * @param {{loading?: boolean, failed?: boolean, objects?: Array<object>}|null} loaded.statusRows The status collection as loaded.
 * @param {Array<object>} loaded.nextRows The next collection's rows, narrowed to the record.
 * @param {Date} now The site's clock.
 * @param {string} locale The page language.
 * @return {Record<string, string>} The values.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-on-a-record-page-may-say-where-the-record-stands-today-and-what-comes-next
 */
export function todayValues(record, block, loaded, now, locale) {
	const out = {}
	if (record && block?.status) {
		Object.assign(out, statusValues(record, { block, loaded, now }))
	}
	if (record && block?.next) {
		Object.assign(
			out,
			nextValues(loaded.nextRows, { next: block.next, now, locale }),
		)
	}
	return out
}

/**
 * @param {object} record The open record.
 * @param {{block: object, loaded: object, now: Date}} ctx The text block, the loaded rows and the site's clock.
 * @return {{today?: string, todayTone?: string}} The values, none without a status text.
 */
function statusValues(record, ctx) {
	const { block, loaded, now } = ctx
	const chip = cardStatus(record, block.status, loaded.statusRows, now)
	return chip && chip.text ? { today: chip.text, todayTone: chip.tone } : {}
}

/**
 * @param {Array<object>} rows The next collection's rows.
 * @param {{next: {startField: string, titleField: string}, now: Date, locale: string}} ctx The block's `next`, the site's clock and the page language.
 * @return {{nextTime?: string, nextTitle?: string}} The values, none when nothing comes next today.
 */
function nextValues(rows, ctx) {
	const { next, now, locale } = ctx
	const item = nextToday(rows, next, now)
	if (!item) {
		return {}
	}
	const nextTime = new Intl.DateTimeFormat(formatTag(locale), {
		hour: '2-digit',
		minute: '2-digit',
		hourCycle: 'h23',
	}).format(item.start)
	return { nextTime, nextTitle: item.title }
}
