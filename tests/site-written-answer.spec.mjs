// SPDX-License-Identifier: EUPL-1.2
// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
//
// site-written-answer.spec.mjs — a member's answer link for a written
// decision: the link is parsed, the round read and answered through the
// contributing app's member actions, and the page state follows the read.
//
// Usage: node --test tests/site-written-answer.spec.mjs

import assert from 'node:assert/strict'
import { afterEach, test } from 'node:test'
import {
	ANSWERS,
	answerRound,
	parseAnswerLink,
	readRound,
	roundView,
} from '../src/site/lib/writtenAnswer.js'

const BASE = '/index.php/apps/portaliq/portal/api'
const TOKEN = 'ab'.repeat(32)
const LINK = { roundId: 'r1', token: TOKEN }
const realFetch = globalThis.fetch

afterEach(() => {
	globalThis.fetch = realFetch
})

function recordFetch(status = 200, body = {}) {
	const calls = []
	globalThis.fetch = async (url, init) => {
		calls.push({ url, init })
		return { ok: status < 400, status, json: async () => body }
	}
	return calls
}

test('an answer link is parsed with or without the app prefix', () => {
	assert.deepEqual(parseAnswerLink(`/apps/portaliq/written-answer/r1/${TOKEN}`), LINK)
	assert.deepEqual(parseAnswerLink(`/index.php/apps/portaliq/written-answer/r%201/${TOKEN.toUpperCase()}/`), { roundId: 'r 1', token: TOKEN })
	assert.equal(parseAnswerLink('/apps/portaliq/written-answer/r1/short'), null)
	assert.equal(parseAnswerLink(`/apps/portaliq/written-answer/r1/${TOKEN}/extra`), null)
	assert.equal(parseAnswerLink(''), null)
})

test('the round is read through the readWrittenRound member action with the bearer', async () => {
	const calls = recordFetch(200, { open: true, answered: 1, electorate: 3 })

	const round = await readRound({ apiBase: BASE, appId: 'decidiq', link: LINK, bearer: 'b1' })

	assert.equal(calls[0].url, `${BASE}/actions/decidiq/readWrittenRound`)
	assert.deepEqual(JSON.parse(calls[0].init.body), { roundId: 'r1', token: TOKEN })
	assert.equal(calls[0].init.headers.Authorization, 'Bearer b1')
	assert.equal(round.electorate, 3)
})

test('an answer posts the value through answerWrittenRound, and an unknown value is refused before any call', async () => {
	const calls = recordFetch(200, { ok: true })

	await answerRound({ apiBase: BASE, appId: 'decidiq', link: LINK, value: 'for', bearer: 'b1' })
	await assert.rejects(answerRound({ apiBase: BASE, appId: 'decidiq', link: LINK, value: 'maybe', bearer: 'b1' }), /unknown_answer/)

	assert.equal(calls.length, 1)
	assert.equal(calls[0].url, `${BASE}/actions/decidiq/answerWrittenRound`)
	assert.deepEqual(JSON.parse(calls[0].init.body), { roundId: 'r1', token: TOKEN, value: 'for' })
	assert.deepEqual(ANSWERS, ['for', 'against', 'abstain', 'objection'])
})

test('a refused link surfaces the 403 status', async () => {
	recordFetch(403, { error: 'This answer link is not valid for you.' })

	const error = await readRound({ apiBase: BASE, appId: 'decidiq', link: LINK, bearer: 'b1' }).catch((e) => e)

	assert.equal(error.status, 403)
	assert.equal(roundView(null, error).state, 'refused')
	assert.equal(roundView(null, error).canAnswer, false)
})

test('the page state follows the round: open, answered, closed, unavailable', () => {
	assert.deepEqual(roundView({ open: true, answered: 1, electorate: 3, myAnswer: null }), { state: 'open', canAnswer: true, answered: 1, electorate: 3 })
	assert.equal(roundView({ open: true, answered: 2, electorate: 3, myAnswer: 'for' }).state, 'answered')
	assert.deepEqual(roundView({ open: false, answered: 3, electorate: 3, myAnswer: 'for' }), { state: 'closed', canAnswer: false, answered: 3, electorate: 3 })
	assert.equal(roundView(null, { status: 500 }).state, 'unavailable')
	assert.equal(roundView(null).state, 'unavailable')
})
