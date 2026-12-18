// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A survey answered by link, without an account (openregister `survey-object`
// 7.3, decision D5).
//
// OpenRegister mints a survey invitation as an access link and serves the form
// and the submission at `/apps/openregister/api/public/surveys/<anchor>`
// (its SurveyAnswerController). This module is the portal's half: it reads
// that route on `/enquete/<anchor>`, keeps only what the page shows, checks
// the required questions before sending, and tells the answers OpenRegister
// gives apart: the form, a link that opens nothing (404), a link that can no
// longer be answered (410, with the reason), a missing answer (400) and a
// failure.
//
// Imports only surveyRoute.js, so tests/site-survey-answer.spec.mjs runs it as node.
// The route test lives there, so the site's entry holds it without the rest
// (public-bundle-budget); this module and the page load on a survey route.
//
// @spec openspec/specs/site-survey-answer/spec.md#requirement-a-survey-link-must-open-a-public-form-req-ssa-001

import { SURVEY_ANCHOR as ANCHOR } from './surveyRoute.js'

export { isSurveyRoute, SURVEY_ROUTE, surveyAnchor } from './surveyRoute.js'

/**
 * OpenRegister's public survey door, before the anchor, from the instance root
 * on (`instanceRootFrom()` in `instanceRoot.js`).
 */
export const SURVEY_ENDPOINT = '/apps/openregister/api/public/surveys/'

/** The question kinds the survey register knows. */
const KINDS = ['scale', 'choice', 'text']

/** The points of a scale question that names no options of its own. */
export const SCALE_POINTS = ['1', '2', '3', '4', '5']

/**
 * The key an answer is sent under: the question's slug, else its id, as
 * OpenRegister's SurveyRules reads it.
 *
 * @param {{slug?: string, id?: string}} question The question.
 * @return {string}
 */
export function questionKey(question) {
	return String((question && (question.slug || question.id)) || '')
}

/**
 * What the page shows of OpenRegister's form, and nothing more.
 *
 * @param {object} body The answer of the public read.
 * @return {{survey: {title: string, introduction: string, anonymous: boolean}, questions: Array<{key: string, text: string, kind: string, options: string[], required: boolean}>}}
 * @spec openspec/specs/site-survey-answer/spec.md#requirement-the-page-must-show-only-the-survey-and-its-questions-req-ssa-002
 */
export function surveyFormView(body) {
	const source = objectOf(body)
	const survey = objectOf(source.survey)
	const questions = Array.isArray(source.questions) ? source.questions : []
	return {
		survey: {
			title: stringOf(survey.title),
			introduction: stringOf(survey.introduction),
			anonymous: survey.anonymity === 'anonymous',
		},
		questions: questions
			.filter(isObject)
			.map(questionView)
			.filter((question) => question.key !== ''),
	}
}

/**
 * @param {*} value Any value.
 * @return {boolean} Whether it is a non-null object.
 */
function isObject(value) {
	return Boolean(value) && typeof value === 'object'
}

/**
 * @param {*} value Any value.
 * @return {object} The value when it is an object, else {}.
 */
function objectOf(value) {
	return isObject(value) ? value : {}
}

/**
 * @param {*} value Any value.
 * @return {string} The value when it is a string, else ''.
 */
function stringOf(value) {
	return typeof value === 'string' ? value : ''
}

/**
 * @param {object} question One question of the form.
 * @return {{key: string, text: string, kind: string, options: string[], required: boolean}} What the page shows of it.
 */
function questionView(question) {
	const kind = KINDS.includes(question.kind) ? question.kind : 'text'
	const named = namedOptions(question.options)
	return {
		key: questionKey(question),
		text: stringOf(question.text),
		kind,
		options: kind === 'scale' && named.length === 0 ? SCALE_POINTS : named,
		required: question.required === true,
	}
}

/**
 * @param {*} options The question's options.
 * @return {string[]} The string and number options, as strings.
 */
function namedOptions(options) {
	if (!Array.isArray(options)) {
		return []
	}
	return options
		.filter((option) => ['string', 'number'].includes(typeof option))
		.map(String)
}

/**
 * Whether a value counts as an answer: anything but empty or blank, as
 * OpenRegister counts it.
 *
 * @param {unknown} value The value.
 * @return {boolean}
 */
function answered(value) {
	return value !== null && value !== undefined && String(value).trim() !== ''
}

/**
 * The required questions the values leave unanswered, in the survey's order.
 *
 * @param {Array<{key: string, required: boolean}>} questions The questions.
 * @param {Record<string, unknown>} values The values by question key.
 * @return {string[]} The keys of the unanswered required questions.
 * @spec openspec/specs/site-survey-answer/spec.md#requirement-the-page-must-name-every-required-question-left-open-req-ssa-003
 */
export function unansweredRequired(questions, values) {
	const given = values && typeof values === 'object' ? values : {}
	return (Array.isArray(questions) ? questions : [])
		.filter((question) => question.required && !answered(given[question.key]))
		.map((question) => question.key)
}

/**
 * The submission OpenRegister reads: `{question, value}` per answered
 * question, nothing for one left open.
 *
 * @param {Array<{key: string}>} questions The questions.
 * @param {Record<string, unknown>} values The values by question key.
 * @return {Array<{question: string, value: string}>}
 * @spec openspec/specs/site-survey-answer/spec.md#requirement-a-survey-link-must-open-a-public-form-req-ssa-001
 */
export function surveyAnswers(questions, values) {
	const given = values && typeof values === 'object' ? values : {}
	return (Array.isArray(questions) ? questions : [])
		.filter((question) => answered(given[question.key]))
		.map((question) => ({
			question: question.key,
			value: String(given[question.key]).trim(),
		}))
}

/**
 * Why a live link can no longer be answered, from OpenRegister's 410 reason.
 *
 * @param {unknown} message The reason OpenRegister gave.
 * @return {'expired'|'answered'|'closed'}
 * @spec openspec/specs/site-survey-answer/spec.md#requirement-a-survey-link-must-open-a-public-form-req-ssa-001
 */
export function goneReason(message) {
	const text = String(message || '')
	if (/expired/i.test(text)) {
		return 'expired'
	}
	if (/already been answered/i.test(text)) {
		return 'answered'
	}
	return 'closed'
}

/**
 * The question a 400 names, from OpenRegister's 'This question still needs an
 * answer: "<question>".', or ''.
 *
 * @param {unknown} message The refusal.
 * @return {string}
 */
export function namedQuestion(message) {
	const match = /"(.+)"/.exec(String(message || ''))
	return match ? match[1] : ''
}

/**
 * Read the error body of a refusal, if it has one.
 *
 * @param {{json: () => Promise<object>}} response The response.
 * @return {Promise<string>}
 */
async function errorOf(response) {
	try {
		const body = await response.json()
		return body && typeof body.error === 'string' ? body.error : ''
	} catch {
		return ''
	}
}

/**
 * Read a survey as an anonymous visitor.
 *
 * The visitor's Nextcloud session stays home (`credentials: 'omit'`): the link
 * is the respondent's proof, so what it shows must not depend on who opens it.
 *
 * @param {string} anchor The link's anchor.
 * @param {(url: string, init: object) => Promise<object>} fetchImpl `fetch`, or a stand-in in a test.
 * @param {string} [root] The instance root, '/index.php' when not known.
 * @return {Promise<{status: 'ok', form: object}|{status: 'gone', reason: string}|{status: 'notFound'}|{status: 'error'}>}
 * @spec openspec/specs/site-survey-answer/spec.md#requirement-a-survey-link-must-open-a-public-form-req-ssa-001
 */
export async function fetchSurvey(anchor, fetchImpl, root = '/index.php') {
	if (!ANCHOR.test(String(anchor || ''))) {
		return { status: 'notFound' }
	}
	try {
		const response = await fetchImpl(
			root + SURVEY_ENDPOINT + encodeURIComponent(anchor),
			{ headers: { Accept: 'application/json' }, credentials: 'omit' },
		)
		return await surveyOutcome(response)
	} catch {
		return { status: 'error' }
	}
}

/**
 * @param {{status: number, ok: boolean, json: function(): Promise<object>}} response The survey endpoint's answer.
 * @return {Promise<object>} The outcome, shaped as `fetchSurvey()` returns it.
 */
async function surveyOutcome(response) {
	if (response.status === 404) {
		return { status: 'notFound' }
	}
	if (response.status === 410) {
		return { status: 'gone', reason: goneReason(await errorOf(response)) }
	}
	if (!response.ok) {
		return { status: 'error' }
	}
	return { status: 'ok', form: surveyFormView(await response.json()) }
}

/**
 * The outcome the survey endpoint's answer stands for.
 *
 * @param {{status: number, ok: boolean}} response The endpoint's answer.
 * @return {Promise<object>} The outcome, shaped as `submitSurvey()` returns it.
 */
async function outcomeOf(response) {
	if (response.status === 201 || response.ok) {
		return { status: 'sent' }
	}
	if (response.status === 404) {
		return { status: 'notFound' }
	}
	return failureOutcome(response)
}

/**
 * @param {{status: number}} response The endpoint's refusal.
 * @return {Promise<object>} The outcome for a gone, incomplete or other refusal.
 */
async function failureOutcome(response) {
	if (response.status === 410) {
		return { status: 'gone', reason: goneReason(await errorOf(response)) }
	}
	if (response.status === 400) {
		return {
			status: 'incomplete',
			question: namedQuestion(await errorOf(response)),
		}
	}
	return { status: 'error' }
}

/**
 * Send the answers as an anonymous visitor.
 *
 * @param {string} anchor The link's anchor.
 * @param {Array<{question: string, value: string}>} answers The answers, from `surveyAnswers()`.
 * @param {(url: string, init: object) => Promise<object>} fetchImpl `fetch`, or a stand-in in a test.
 * @param {string} [root] The instance root, '/index.php' when not known.
 * @return {Promise<{status: 'sent'}|{status: 'incomplete', question: string}|{status: 'gone', reason: string}|{status: 'notFound'}|{status: 'error'}>}
 * @spec openspec/specs/site-survey-answer/spec.md#requirement-the-page-must-name-every-required-question-left-open-req-ssa-003
 */
export async function submitSurvey(anchor, answers, fetchImpl, root = '/index.php') {
	if (!ANCHOR.test(String(anchor || ''))) {
		return { status: 'notFound' }
	}
	try {
		const response = await fetchImpl(
			root + SURVEY_ENDPOINT + encodeURIComponent(anchor),
			{
				method: 'POST',
				headers: {
					Accept: 'application/json',
					'Content-Type': 'application/json',
				},
				credentials: 'omit',
				body: JSON.stringify({ answers }),
			},
		)
		return await outcomeOf(response)
	} catch {
		return { status: 'error' }
	}
}
