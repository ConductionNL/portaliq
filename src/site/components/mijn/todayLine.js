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
	for (const row of Array.isArray(rows) ? rows : []) {
		const start = momentOf(row?.[next.startField])
		const title = String(row?.[next.titleField] ?? '').trim()
		if (!start || title === '' || start < now || !sameDay(start, now)) {
			continue
		}
		if (!found || start < found.start) {
			found = { start, title }
		}
	}
	return found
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
		const chip = cardStatus(record, block.status, loaded.statusRows, now)
		if (chip && chip.text) {
			out.today = chip.text
			out.todayTone = chip.tone
		}
	}
	if (record && block?.next) {
		const item = nextToday(loaded.nextRows, block.next, now)
		if (item) {
			out.nextTime = new Intl.DateTimeFormat(formatTag(locale), {
				hour: '2-digit',
				minute: '2-digit',
				hourCycle: 'h23',
			}).format(item.start)
			out.nextTitle = item.title
		}
	}
	return out
}
