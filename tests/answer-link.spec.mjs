// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A mailed answer link opens the contributing app's own read and answer actions,
// with no knowledge of the app in the site.
//
// @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { answerLinkState, resolveAnswerLink } from '../src/site/lib/answerLink.js'

const READ = { id: 'readRound', fields: ['roundId', 'token'] }
const ANSWER = {
	id: 'answerRound',
	fields: ['roundId', 'token', 'value'],
	fieldConfigs: { value: { options: ['for', 'against', 'abstain', 'objection'], optionLabels: { for: 'Confirm' } } },
	answerLink: { path: 'written-answer', params: ['roundId', 'token'], read: 'readRound', show: [{ field: 'decisionTitle', label: 'Decision' }, 'deadline', 'answered'] },
}
const CONTRIBUTIONS = [{ appId: 'decidiq', actions: [READ, ANSWER] }]

test('a link path opens the answer action with its values in the declared order', () => {
	const match = resolveAnswerLink(CONTRIBUTIONS, '/written-answer/r1/tok%2B1')
	assert.equal(match.appId, 'decidiq')
	assert.equal(match.action.id, 'answerRound')
	assert.equal(match.readAction.id, 'readRound')
	assert.deepEqual(match.values, { roundId: 'r1', token: 'tok+1' })
})

test('a path that is not declared, or has the wrong number of values, opens nothing', () => {
	assert.equal(resolveAnswerLink(CONTRIBUTIONS, '/written-answer/r1'), null)
	assert.equal(resolveAnswerLink(CONTRIBUTIONS, '/other/r1/t'), null)
	assert.equal(resolveAnswerLink([], '/written-answer/r1/t'), null)
	assert.equal(resolveAnswerLink(null, '/written-answer/r1/t'), null)
})

test('an open record shows the declared fields and the four answers', () => {
	const state = answerLinkState({ status: 200, body: { decisionTitle: 'Sign the office lease', deadline: '2027-01-20', answered: 1, other: 'x', open: true } }, ANSWER)
	assert.equal(state.kind, 'open')
	assert.deepEqual(state.rows, [
		{ field: 'decisionTitle', label: 'Decision', value: 'Sign the office lease' },
		{ field: 'deadline', label: 'deadline', value: '2027-01-20' },
		{ field: 'answered', label: 'answered', value: '1' },
	])
	assert.deepEqual(state.options, [{ value: 'for', label: 'Confirm' }, { value: 'against', label: 'against' }, { value: 'abstain', label: 'abstain' }, { value: 'objection', label: 'objection' }])
	assert.equal(state.valueField, 'value')
})

test('a refused link offers no answers, and neither does a closed round', () => {
	const refused = answerLinkState({ status: 403, body: {} }, ANSWER)
	assert.equal(refused.kind, 'refused')
	assert.deepEqual(refused.options, [])
	const closed = answerLinkState({ status: 200, body: { decisionTitle: 'A', open: false } }, ANSWER)
	assert.equal(closed.kind, 'closed')
	assert.deepEqual(closed.options, [])
	assert.equal(answerLinkState({ status: 502, body: {} }, ANSWER).kind, 'failed')
})

test('a link value that is not valid percent-encoding opens nothing', () => {
	assert.equal(resolveAnswerLink(CONTRIBUTIONS, '/written-answer/r1/%E0%A4%A'), null)
})
