// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The rows of an `appointments` block: an appointment as a date tile, a title,
// one line of when and where, and a badge saying whether it is still to come
// (case-appointments-in-the-side-column).
//
// @spec openspec/changes/archive/2026-12-07-case-appointments-in-the-side-column/specs/portal-contribution-contract/spec.md#requirement-an-appointments-block-draws-an-appointment-as-a-date-tile-a-title-a-line-and-a-badge

import { formatTag, textLanguage } from '../../../shared/readingLanguage.js'
import { MIJN_LANGUAGES } from './languages.js'

/** The languages the mijn components read in. */
const LANGUAGES = MIJN_LANGUAGES

/**
 * A moment as a Date, or null when it is not one.
 *
 * @param {string} value The moment (ISO 8601, or a plain day).
 * @return {Date|null} The date.
 */
function momentOf(value) {
	const text = String(value ?? '').trim()
	if (text === '') {
		return null
	}
	const day = /^(\d{4})-(\d{2})-(\d{2})$/.exec(text)
	const date = day
		? new Date(Number(day[1]), Number(day[2]) - 1, Number(day[3]))
		: new Date(text)
	return Number.isNaN(date.getTime()) ? null : date
}

/**
 * Whether the moment carries a time of day (a plain day does not).
 *
 * @param {string} value The moment.
 * @param {Date} date Its date.
 * @return {boolean} True when it has a time.
 */
function timed(value, date) {
	const plainDay = /^\d{4}-\d{2}-\d{2}$/.test(String(value ?? '').trim())
	return !plainDay && (date.getHours() !== 0 || date.getMinutes() !== 0)
}

/**
 * The line of when and where: "30 november, 11.00 uur · KVK-kantoor Utrecht,
 * balie 2". Without a place the day stands alone; a day without a time leaves
 * the hour out.
 *
 * @param {object} appointment The appointment `{start, location}`.
 * @param {string} [locale] The page language.
 * @return {string} The line.
 */
export function appointmentLine(appointment, locale = 'nl') {
	const date = momentOf(appointment?.start)
	const place = placeOf(appointment)
	if (!date) {
		return place
	}
	const language = textLanguage(locale, LANGUAGES)
	const tag = formatTag(language, LANGUAGES)
	const day = new Intl.DateTimeFormat(tag, {
		day: 'numeric',
		month: 'long',
	}).format(date)
	const when = timed(appointment?.start, date)
		? `${day}, ${hourText(date, language)}`
		: day
	return place === '' ? when : `${when} · ${place}`
}

/**
 * @param {object} appointment The appointment.
 * @return {string} Its place, '' when unwritten.
 */
function placeOf(appointment) {
	return String(appointment?.location || '').trim()
}

/**
 * @param {Date} date The moment.
 * @param {string} language The page language.
 * @return {string} The hour, "11.00 uur" in Dutch, "11:00" otherwise.
 */
function hourText(date, language) {
	const hh = String(date.getHours()).padStart(2, '0')
	const mm = String(date.getMinutes()).padStart(2, '0')
	return language === 'nl' ? `${hh}.${mm} uur` : `${hh}:${mm}`
}

/**
 * The date tile: the month in three letters and the day of the month.
 *
 * @param {object} appointment The appointment `{start}`.
 * @param {string} [locale] The page language.
 * @return {{month: string, day: string, datetime: string}|null} The tile, or null without a date.
 */
export function appointmentTile(appointment, locale = 'nl') {
	const date = momentOf(appointment?.start)
	if (!date) {
		return null
	}
	const tag = formatTag(textLanguage(locale, LANGUAGES), LANGUAGES)
	const datetime = [
		date.getFullYear(),
		String(date.getMonth() + 1).padStart(2, '0'),
		String(date.getDate()).padStart(2, '0'),
	].join('-')
	return {
		month: new Intl.DateTimeFormat(tag, { month: 'short' })
			.format(date)
			.replace('.', ''),
		day: String(date.getDate()),
		datetime,
	}
}

/**
 * The badge: the appointment is still to come, or it has been. An appointment
 * counts as past once its end has passed, or, without an end, its start.
 *
 * @param {object} appointment The appointment `{start, end}`.
 * @param {(key: string) => string} tr The translator.
 * @param {Date} [today] Now; a test passes a fixed moment.
 * @return {{label: string, tone: string}|null} The badge, or null without a date.
 */
export function appointmentBadge(appointment, tr, today = new Date()) {
	const end = momentOf(appointment?.end) || momentOf(appointment?.start)
	if (!end) {
		return null
	}
	return end.getTime() < today.getTime()
		? { label: tr('Took place'), tone: 'past' }
		: { label: tr('Planned'), tone: 'planned' }
}

/**
 * The rows an appointments block draws: every appointment with its tile, its
 * line and its badge, earliest first as the provider answered them.
 *
 * @param {Array<object>} appointments The appointments.
 * @param {{tr: (key: string) => string, locale?: string, today?: Date}} context The translator, the page language and now.
 * @return {Array<object>} The rows.
 */
export function appointmentRows(
	appointments,
	{ tr, locale = 'nl', today = new Date() } = {},
) {
	return (Array.isArray(appointments) ? appointments : [])
		.filter((one) => String(one?.title || '').trim() !== '')
		.map((one, index) => ({
			key: `${index}-${one.start || ''}`,
			title: String(one.title).trim(),
			line: appointmentLine(one, locale),
			tile: appointmentTile(one, locale),
			badge: appointmentBadge(one, tr, today),
		}))
}
