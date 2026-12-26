// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// When a step happens, as a highlight card says it (steps-highlight): the
// weekday and the day, and the time when the date carries one. Dutch writes
// "dinsdag 13 oktober, 10.00 uur", English "Tuesday 13 October, 10:00".
// Imports nothing, so node tests it.
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-steps-may-draw-the-step-that-matters-now-as-a-highlight

import { formatTag, textLanguage } from '../../../shared/readingLanguage.js'
import { toDate } from './dates.js'
import { MIJN_LANGUAGES } from './languages.js'

/**
 * A step's moment in words, or '' without a readable date.
 *
 * @param {string|undefined} value A date (`2026-10-13`) or a date-time.
 * @param {string} [locale] `nl` or `en`.
 * @return {string} The words.
 */
export function stepMoment(value, locale = 'nl') {
	const date = toDate(value)
	if (!date) {
		return ''
	}
	const language = textLanguage(locale, MIJN_LANGUAGES)
	const words = dayWords(date, language)
	const clock = clockTime(date, language)
	return clock ? `${words}, ${clock}` : words
}

/**
 * The weekday, day and month of a date in the reader's language.
 *
 * @param {Date} date The date.
 * @param {string} language `nl` or `en`.
 * @return {string} For example "dinsdag 13 oktober".
 */
function dayWords(date, language) {
	return new Intl.DateTimeFormat(formatTag(language, MIJN_LANGUAGES), {
		weekday: 'long',
		day: 'numeric',
		month: 'long',
	}).format(date)
}

/**
 * The time of a date as the reader writes it, or '' at midnight (a date without a time).
 *
 * @param {Date} date The date.
 * @param {string} language `nl` or `en`.
 * @return {string} "10.00 uur" in Dutch, "10:00" in English, or ''.
 */
function clockTime(date, language) {
	if (date.getHours() === 0 && date.getMinutes() === 0) {
		return ''
	}
	const hh = String(date.getHours()).padStart(2, '0')
	const mm = String(date.getMinutes()).padStart(2, '0')
	return language === 'nl' ? `${hh}.${mm} uur` : `${hh}:${mm}`
}
