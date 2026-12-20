// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Dates as the school blocks print them (site-school-blocks): a day and a
// short month for a date tile, a long date for a news row, and whether a
// date has passed. A date-only value (`2026-10-07`) is a calendar day, not a
// moment, so it is read in local time and never shifts a day at midnight UTC.
//
// Imports nothing, so node tests it (tests/site-school-blocks.spec.mjs).
//
// @spec openspec/specs/portaliq-cms/spec.md#requirement-a-dated-list-shows-each-date-as-a-tile-or-a-label

import { formatTag } from '../../../shared/readingLanguage.js'

/**
 * A stored value as a Date, or null when it is not a date.
 *
 * @param {string} value An ISO date (`YYYY-MM-DD`) or date-time.
 * @return {Date|null} The date.
 */
export function toDate(value) {
	const text = String(value ?? '').trim()
	const day = /^(\d{4})-(\d{2})-(\d{2})$/.exec(text)
	const date = day
		? new Date(Number(day[1]), Number(day[2]) - 1, Number(day[3]))
		: new Date(text)
	return text === '' || Number.isNaN(date.getTime()) ? null : date
}

/**
 * The BCP 47 language a date is printed in.
 *
 * @param {string} [locale] The page language.
 * @return {string} `nl-NL` or `en-GB`.
 */
export function dateLocale(locale) {
	const raw =
		locale
		|| (typeof document !== 'undefined' && document.documentElement?.lang)
		|| 'nl'
	return formatTag(raw)
}

/**
 * A date tile's two lines: the day and the short month without a dot.
 *
 * @param {string} value The date.
 * @param {string} [locale] The page language.
 * @return {{day: string, month: string}|null} The lines, or null.
 */
export function dayAndMonth(value, locale) {
	const date = toDate(value)
	if (!date) {
		return null
	}
	const month = new Intl.DateTimeFormat(dateLocale(locale), { month: 'short' })
		.format(date)
		.replace(/\.$/, '')
	return { day: String(date.getDate()), month }
}

/**
 * A long date: "2 oktober 2026".
 *
 * @param {string} value The date.
 * @param {string} [locale] The page language.
 * @return {string} The date, or '' when it is not one.
 */
export function longDate(value, locale) {
	const date = toDate(value)
	return date
		? new Intl.DateTimeFormat(dateLocale(locale), {
				day: 'numeric',
				month: 'long',
				year: 'numeric',
			}).format(date)
		: ''
}

/**
 * @param {{day: string, month: string}} first One day.
 * @param {{day: string, month: string}} last Another day.
 * @return {boolean} Whether both name the same day and month.
 */
function sameDayAndMonth(first, last) {
	return last.day === first.day && last.month === first.month
}

/**
 * A short label for one day or a run of days: "7 okt", "17 - 25 okt",
 * "30 sep - 2 okt".
 *
 * @param {string} start The first day.
 * @param {string} [end] The last day.
 * @param {string} [locale] The page language.
 * @return {string} The label, or '' when the start is not a date.
 */
export function dayLabel(start, end, locale) {
	const first = dayAndMonth(start, locale)
	if (!first) {
		return ''
	}
	const last = end ? dayAndMonth(end, locale) : null
	return !last || sameDayAndMonth(first, last)
		? `${first.day} ${first.month}`
		: runLabel(first, last)
}

/**
 * @param {{day: string, month: string}} first The first day.
 * @param {{day: string, month: string}} last A later day.
 * @return {string} The run, "17 - 25 okt" or "30 sep - 2 okt".
 */
function runLabel(first, last) {
	return last.month === first.month
		? `${first.day} - ${last.day} ${last.month}`
		: `${first.day} ${first.month} - ${last.day} ${last.month}`
}

/**
 * Whether a day lies before today (the end day, for a run of days).
 *
 * @param {string} start The first day.
 * @param {string} [end] The last day.
 * @param {Date} [now] Today, for a test.
 * @return {boolean} True when the whole run is over.
 */
export function isPast(start, end, now = new Date()) {
	const last = toDate(end) || toDate(start)
	if (!last) {
		return false
	}
	const today = new Date(now.getFullYear(), now.getMonth(), now.getDate())
	const day = new Date(last.getFullYear(), last.getMonth(), last.getDate())
	return day < today
}

/**
 * A day as a row's line above its title reads it: "Vrijdag 2 okt",
 * "Friday 2 Oct", with the year when it is not this year's. Capitalised,
 * since it opens the line; the short month without its dot.
 *
 * @param {string} value The date.
 * @param {string} [locale] The page language.
 * @param {Date} [now] Today, for a test.
 * @return {string} The day, or '' when it is not one.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-carry-a-line-above-its-title
 */
export function weekdayDay(value, locale, now = new Date()) {
	const date = toDate(value)
	if (!date) {
		return ''
	}
	const lang = dateLocale(locale)
	const weekday = new Intl.DateTimeFormat(lang, { weekday: 'long' }).format(date)
	const month = new Intl.DateTimeFormat(lang, { month: 'short' })
		.format(date)
		.replace(/\.$/, '')
	const text = `${weekday} ${date.getDate()} ${month}${yearSuffix(date, now)}`
	return text.charAt(0).toUpperCase() + text.slice(1)
}

/**
 * A date as its full day: the weekday, the day and the whole month
 * ("Dinsdag 6 oktober", "Tuesday 6 October"), with the year only when it
 * is not this year. `lower` keeps the weekday lower case, for the middle of
 * a sentence ("Inschrijven voor dinsdag 6 oktober"). '' when not a date.
 *
 * @param {string} value An ISO date or date-time.
 * @param {string} [locale] The page language.
 * @param {{now?: Date, lower?: boolean}} [options] Today, and whether to keep it lower case.
 * @return {string} The day in words.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-be-titled-by-its-day-and-offer-its-row-actions
 */
export function fullDay(value, locale, options = {}) {
	const date = toDate(value)
	if (!date) {
		return ''
	}
	const now = options.now || new Date()
	const lang = dateLocale(locale)
	const weekday = new Intl.DateTimeFormat(lang, { weekday: 'long' }).format(date)
	const month = new Intl.DateTimeFormat(lang, { month: 'long' }).format(date)
	const text = `${weekday} ${date.getDate()} ${month}${yearSuffix(date, now)}`
	return casedDay(text, lang, options.lower)
}

/**
 * @param {string} text The day in words.
 * @param {string} lang The date locale.
 * @param {boolean|undefined} lower Whether to keep it lower case.
 * @return {string} The text, lower case or opening with a capital. English writes its weekday with a capital everywhere; Dutch only at the start.
 */
function casedDay(text, lang, lower) {
	if (lower && lang !== 'en-GB') {
		return text.toLowerCase()
	}
	return text.charAt(0).toUpperCase() + text.slice(1)
}

/**
 * @param {Date} date A day.
 * @param {Date} now Today.
 * @return {string} A space and the year, '' in this year.
 */
function yearSuffix(date, now) {
	return date.getFullYear() === now.getFullYear() ? '' : ` ${date.getFullYear()}`
}

/**
 * Whether a date falls on today.
 *
 * @param {string} value The date.
 * @param {Date} [now] Today, for a test.
 * @return {boolean} True on the same calendar day.
 */
export function isToday(value, now = new Date()) {
	const date = toDate(value)
	return (
		Boolean(date)
		&& date.getFullYear() === now.getFullYear()
		&& date.getMonth() === now.getMonth()
		&& date.getDate() === now.getDate()
	)
}
