// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// One sentence from the resident's own answers (action-summary-sentence):
// "Sami is vandaag de hele dag ziek." Each `{field}` becomes the phrase the
// action gives that answer, else the option's own label, else the answer as
// typed. Until every placeholder has an answer there is no sentence at all,
// so the resident never reads half a statement. Text only: the caller renders
// it as text, never as markup.
//
// A date answer (`yyyy-mm-dd`, as the date choices and the date group send
// it) reads as "vandaag", "morgen" or "gisteren", else as "maandag 12
// oktober", with the year only when it is not this year. A phrase the action
// gives for that exact answer still wins.
//
// Imports nothing, so node tests it.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-may-sum-up-the-answers-in-one-sentence

import { readsEnglish } from '../../../shared/readingLanguage.js'

/** A date-only answer. */
const DAY = /^(\d{4})-(\d{2})-(\d{2})$/

/**
 * A date answer in words, or '' when the answer is no date.
 *
 * @param {string} text The answer.
 * @param {{locale?: string, now?: Date}} context The page language and today.
 * @return {string} The words.
 */
export function dayWords(text, { locale = 'nl', now = new Date() } = {}) {
	const match = DAY.exec(text)
	if (!match) {
		return ''
	}
	const day = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]))
	if (Number.isNaN(day.getTime())) {
		return ''
	}
	const english = readsEnglish(locale)
	const today = new Date(now.getFullYear(), now.getMonth(), now.getDate())
	const offset = Math.round((day - today) / 86400000)
	const relative = english
		? { 0: 'today', 1: 'tomorrow', '-1': 'yesterday' }
		: { 0: 'vandaag', 1: 'morgen', '-1': 'gisteren' }
	if (Object.hasOwn(relative, String(offset))) {
		return relative[String(offset)]
	}
	const options = { weekday: 'long', day: 'numeric', month: 'long' }
	if (day.getFullYear() !== today.getFullYear()) {
		options.year = 'numeric'
	}
	return new Intl.DateTimeFormat(english ? 'en-GB' : 'nl-NL', options).format(day)
}

/**
 * The words for one answer.
 *
 * @param {unknown} answer The answer.
 * @param {{field: string, phrases: object, options: Array<{value: unknown, label: string}>, context: {locale?: string, now?: Date}}} source The field, the action's phrases, the field's options, and the page language and today.
 * @return {string} The words, or '' when there is no answer.
 */
function wordsFor(answer, source) {
	if (Array.isArray(answer)) {
		return answer
			.map((one) => wordsFor(one, source))
			.filter(Boolean)
			.join(', ')
	}
	if (isNoAnswer(answer)) {
		return ''
	}
	const text = String(answer).trim()
	return text === '' ? '' : wordsOfText(text, source)
}

/**
 * @param {unknown} answer One answer.
 * @return {boolean} Whether it is absent or an object, which has no words.
 */
function isNoAnswer(answer) {
	return answer === null || answer === undefined || typeof answer === 'object'
}

/**
 * @param {unknown} words A phrase or a label.
 * @return {string} The words trimmed, or '' when they are no text.
 */
function filledWords(words) {
	return typeof words === 'string' ? words.trim() : ''
}

/**
 * The words for one typed answer: the action's phrase for it, else its
 * option's label, else the day it names, else the answer itself.
 *
 * @param {string} text The answer, trimmed.
 * @param {{field: string, phrases: object, options: Array<{value: unknown, label: string}>, context: {locale?: string, now?: Date}}} source The field, the action's phrases, the field's options, and the page language and today.
 * @return {string} The words.
 */
function wordsOfText(text, source) {
	const { field, phrases, options, context } = source
	const phrase = filledWords(phrases?.[field]?.[text])
	if (phrase !== '') {
		return phrase
	}
	const option = (Array.isArray(options) ? options : []).find(
		(candidate) => String(candidate?.value) === text,
	)
	const label = filledWords(option?.label)
	return label !== '' ? label : dayWords(text, context) || text
}

/**
 * @param {{template?: string}|null} summary The action's summary.
 * @return {string} The template, '' when there is none.
 */
function templateOf(summary) {
	return typeof summary?.template === 'string' ? summary.template : ''
}

/**
 * The summary sentence, or '' while an answer it names is missing.
 *
 * @param {{template: string, phrases?: object}|null} summary The action's summary.
 * @param {Record<string, unknown>} values The answers so far.
 * @param {Record<string, Array<object>>} [options] The options per field.
 * @param {{locale?: string, now?: Date}} [context] The page language and today.
 * @return {string} The sentence.
 */
export function summarySentence(summary, values, options = {}, context = {}) {
	const template = templateOf(summary)
	if (template.trim() === '') {
		return ''
	}
	let complete = true
	const sentence = template.replace(
		/\{([A-Za-z][A-Za-z0-9_]*)\}/g,
		(all, field) => {
			const words = wordsFor(values?.[field], {
				field,
				phrases: summary.phrases,
				options: options?.[field],
				context,
			})
			complete = complete && words !== ''
			return words
		},
	)
	return complete ? capitalised(sentence.replace(/\s+/g, ' ').trim()) : ''
}

/**
 * @param {string} text The text.
 * @return {string} The text with a capital first letter.
 */
function capitalised(text) {
	return text.charAt(0).toUpperCase() + text.slice(1)
}
