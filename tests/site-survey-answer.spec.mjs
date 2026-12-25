#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// site-survey-answer.spec.mjs: the public page behind a survey invitation link
// (openregister survey-object 7.3, decision D5). The route, the anonymous read
// and submission against OpenRegister's public survey door, what the page keeps
// of the form, the required-question check, the page in each state, the shell's
// wiring, and every language for every string it shows.
//
// Usage:
//   node --test tests/site-survey-answer.spec.mjs
//
// @spec openspec/specs/site-survey-answer/spec.md#requirement-a-survey-link-must-open-a-public-form-req-ssa-001

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import {
	fetchSurvey,
	goneReason,
	isSurveyRoute,
	namedQuestion,
	SCALE_POINTS,
	submitSurvey,
	SURVEY_ENDPOINT,
	surveyAnchor,
	surveyAnswers,
	surveyFormView,
	unansweredRequired,
} from '../src/site/lib/surveyAnswer.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
function bundle (locale) {
  return JSON.parse(
		readFileSync(join(ROOT, 'src', 'shared', 'i18n', `${locale}.json`), 'utf8'),
	)
}
function t (key, vars = {}) {
  return key.replace(/\{(\w+)\}/g, (_, name) => String(vars[name] ?? ''))
}

const ANCHOR = 'Ab3dEf5hIj7lMn9pQr1tUv3xYz5bCd7fGh9jKl1nOp3'

/** OpenRegister's form, as SurveyAnswering::form() makes it. */
const FORM = {
	survey: {
		id: 's-1',
		title: 'Hoe was ons contact?',
		introduction: 'Drie vragen, een minuut.',
		version: 2,
		anonymity: 'anonymous',
		owner: 'medewerker',
	},
	questions: [
		{
			id: 'q-1',
			slug: 'score',
			text: 'Hoe tevreden bent u?',
			kind: 'scale',
			options: [],
			order: 1,
			required: true,
		},
		{
			id: 'q-2',
			slug: 'kanaal',
			text: 'Hoe nam u contact op?',
			kind: 'choice',
			options: ['Telefoon', 'E-mail'],
			order: 2,
			required: false,
		},
		{
			id: 'q-3',
			text: 'Wat kan beter?',
			kind: 'text',
			order: 3,
			required: false,
			respondent: 'x',
		},
		'garbage',
	],
}

function response (status, body) {
  return {
	status,
	ok: status >= 200 && status < 300,
	json: async () => body,
}
}

test('the survey route carries an anchor OpenRegister could have made', () => {
	assert.equal(isSurveyRoute('/enquete'), true)
	assert.equal(isSurveyRoute(`/enquete/${ANCHOR}`), true)
	assert.equal(isSurveyRoute('/enquetes'), false)
	assert.equal(surveyAnchor(`/enquete/${ANCHOR}`), ANCHOR)
	assert.equal(surveyAnchor(`/enquete/${ANCHOR}/`), ANCHOR)
	assert.equal(surveyAnchor('/enquete/../../etc'), '')
	assert.equal(surveyAnchor('/enquete/short'), '')
	assert.equal(surveyAnchor('/gedeeld-dossier/abc'), '')
})

test('the page keeps the title, the introduction, the anonymity and per question its key, text, kind, options and requirement', () => {
	const view = surveyFormView(FORM)
	assert.deepEqual(view.survey, {
		title: 'Hoe was ons contact?',
		introduction: 'Drie vragen, een minuut.',
		anonymous: true,
	})
	assert.equal(view.questions.length, 3)
	assert.deepEqual(view.questions[0], {
		key: 'score',
		text: 'Hoe tevreden bent u?',
		kind: 'scale',
		options: SCALE_POINTS,
		required: true,
	})
	assert.deepEqual(view.questions[1].options, ['Telefoon', 'E-mail'])
	assert.equal(
		view.questions[2].key,
		'q-3',
		'a question without a slug is answered under its id',
	)
	assert.doesNotMatch(JSON.stringify(view), /medewerker|respondent/)
	assert.equal(
		surveyFormView({ survey: { anonymity: 'attributed' } }).survey.anonymous,
		false,
	)
})

test('a required question left open is named, and only answered questions are sent', () => {
	const { questions } = surveyFormView(FORM)
	assert.deepEqual(unansweredRequired(questions, {}), ['score'])
	assert.deepEqual(unansweredRequired(questions, { score: '  ' }), ['score'])
	assert.deepEqual(unansweredRequired(questions, { score: '4' }), [])
	assert.deepEqual(
		surveyAnswers(questions, {
			score: '4',
			kanaal: '',
			'q-3': ' Sneller terugbellen ',
		}),
		[
			{ question: 'score', value: '4' },
			{ question: 'q-3', value: 'Sneller terugbellen' },
		],
	)
})

test('the read is anonymous and goes to OpenRegister under the instance root', async () => {
	const calls = []
	const answer = await fetchSurvey(
		ANCHOR,
		async (url, init) => {
			calls.push({ url, init })
			return response(200, FORM)
		},
		'/index.php',
	)
	assert.equal(calls[0].url, `/index.php${SURVEY_ENDPOINT}${ANCHOR}`)
	assert.equal(SURVEY_ENDPOINT, '/apps/openregister/api/public/surveys/')
	assert.equal(calls[0].init.credentials, 'omit')
	assert.equal(answer.status, 'ok')
	assert.equal(answer.form.survey.title, 'Hoe was ons contact?')
})

test('a link that opens nothing, a link that can no longer be answered and a failure are told apart', async () => {
	assert.deepEqual(
		await fetchSurvey('bad', async () =>
			assert.fail('no request for a malformed anchor'),
		),
		{ status: 'notFound' },
	)
	assert.deepEqual(
		await fetchSurvey(ANCHOR, async () => response(404, { error: 'Not found' })),
		{ status: 'notFound' },
	)
	assert.deepEqual(
		await fetchSurvey(ANCHOR, async () =>
			response(410, {
				error: 'This invitation has expired, so the survey can no longer be answered from this link.',
			}),
		),
		{ status: 'gone', reason: 'expired' },
	)
	assert.deepEqual(await fetchSurvey(ANCHOR, async () => response(500, {})), {
		status: 'error',
	})
	assert.deepEqual(
		await fetchSurvey(ANCHOR, async () => {
			throw new Error('offline')
		}),
		{ status: 'error' },
	)
	assert.equal(
		goneReason('This survey has already been answered from this link.'),
		'answered',
	)
	assert.equal(goneReason('This invitation was never sent.'), 'closed')
})

test('the submission posts the answers anonymously and reads every answer OpenRegister gives', async () => {
	const calls = []
	const sent = await submitSurvey(
		ANCHOR,
		[{ question: 'score', value: '4' }],
		async (url, init) => {
			calls.push({ url, init })
			return response(201, { answerSet: 'a-1' })
		},
	)
	assert.deepEqual(sent, { status: 'sent' })
	assert.equal(calls[0].init.method, 'POST')
	assert.equal(calls[0].init.credentials, 'omit')
	assert.deepEqual(JSON.parse(calls[0].init.body), {
		answers: [{ question: 'score', value: '4' }],
	})

	assert.deepEqual(
		await submitSurvey(ANCHOR, [], async () =>
			response(400, {
				error: 'This question still needs an answer: "Hoe tevreden bent u?".',
			}),
		),
		{ status: 'incomplete', question: 'Hoe tevreden bent u?' },
	)
	assert.deepEqual(
		await submitSurvey(ANCHOR, [], async () =>
			response(410, {
				error: 'This survey has already been answered from this link.',
			}),
		),
		{ status: 'gone', reason: 'answered' },
	)
	assert.deepEqual(await submitSurvey(ANCHOR, [], async () => response(503, {})), {
		status: 'error',
	})
	assert.equal(namedQuestion('nothing quoted'), '')
})

const { renderSfc } = await import('./support/render-sfc.mjs')

test('the page shows the survey, says it is anonymous, and renders each question in order', async () => {
	const html = await renderSfc('src/site/components/SurveyAnswerPage.vue', {
		anchor: ANCHOR,
		t,
		initialAnswer: { status: 'ok', form: surveyFormView(FORM) },
	})
	assert.match(html, /<h1[^>]*>\s*Hoe was ons contact\?\s*<\/h1>/)
	assert.match(html, /Drie vragen, een minuut\./)
	assert.match(html, /Your answers are anonymous: they do not carry your name\./)
	assert.ok(
		html.indexOf('Hoe tevreden bent u?') < html.indexOf('Hoe nam u contact op?'),
	)
	assert.ok(html.indexOf('Hoe nam u contact op?') < html.indexOf('Wat kan beter?'))
	for (const point of SCALE_POINTS) {
		assert.match(
			html,
			new RegExp(`data-testid="pq-survey-score-choice-${point}"`),
		)
	}
	assert.match(html, /data-testid="pq-survey-kanaal-choice-Telefoon"/)
	assert.match(html, /<textarea[^>]*data-testid="survey-answer-text-q-3"/)
	assert.match(html, /\(optional\)/, 'an optional question says so')
	assert.match(html, /data-testid="survey-answer-send"/)
})

test('the page says when the link is unknown, expired, already used, or the read failed', async () => {
	const render = (initialAnswer) =>
		renderSfc('src/site/components/SurveyAnswerPage.vue', {
			anchor: ANCHOR,
			t,
			initialAnswer,
		})
	const unknown = await render({ status: 'notFound' })
	assert.match(unknown, /role="alert"/)
	assert.match(unknown, /This link does not open a survey\./)
	assert.match(
		await render({ status: 'gone', reason: 'expired' }),
		/This invitation has expired/,
	)
	const answered = await render({ status: 'gone', reason: 'answered' })
	assert.match(answered, /already been answered from this link\. Thank you\./)
	assert.doesNotMatch(answered, /<form/, 'an answered link shows no form')
	assert.match(
		await render({ status: 'gone', reason: 'closed' }),
		/can no longer be answered from this link\./,
	)
	assert.match(
		await render({ status: 'error' }),
		/We cannot show this survey right now\. Try again later\./,
	)
})

test('the shell renders the page for the route without reading a CMS page, and loads it on demand', () => {
	const app = readFileSync(join(ROOT, 'src', 'site', 'App.vue'), 'utf8')
	assert.match(
		app,
		/const SurveyAnswerPage = defineAsyncComponent\(\s*\(\) => import\('\.\/components\/SurveyAnswerPage\.vue'\),?\s*\)/,
	)
	assert.match(
		app,
		/<SurveyAnswerPage\s+v-else-if="surveyRoute"\s+:anchor="surveyAnchor"/,
	)
	const load = app.slice(app.indexOf('openPagelessRoute(route) {'))
	assert.ok(
		load.indexOf('if (isSurveyRoute(route))') > 0,
		'the route opens without a CMS page',
	)
})

test('every string the page shows exists in every language, without em-dashes', () => {
	const page = readFileSync(
		join(ROOT, 'src', 'site', 'components', 'SurveyAnswerPage.vue'),
		'utf8',
	)
	const keys = [...page.matchAll(/\bt\(\s*'([^']+)'/g)].map((m) => m[1])
	assert.ok(keys.length >= 10)
	for (const locale of ['en', 'nl', 'de', 'fr']) {
		const strings = bundle(locale)
		for (const key of keys) {
			assert.ok(strings[key], `${locale}: ${key}`)
			assert.doesNotMatch(strings[key], /—/)
		}
	}
	assert.equal(bundle('nl').Survey, 'Enquête')
})
