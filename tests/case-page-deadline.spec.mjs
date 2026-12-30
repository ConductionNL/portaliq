#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// case-page-deadline.spec.mjs: the case page shows the time left to the legal
// decision date, turns to the warning state five days before it, and offers
// "Ask for an explanation" once it has passed (resident-case-page-owns-its-log).
//
// Usage:
//   node --test tests/case-page-deadline.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { deadlineState, deadlineWords } from '../src/shared/casePage.js'
import { t } from './support/page-instance.mjs'
import { loadSfc, renderSfc } from './support/render-sfc.mjs'

const SITE_CASE = 'src/site/components/e/CitizenCase.vue'
const NOW = new Date(2026, 9, 20, 14, 30)
function dayFrom (days) {
	const date = new Date(2026, 9, 20 + days)
	return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
}

test('deadlineState: open, soon within five days, overdue after the day', () => {
	assert.deepEqual(deadlineState({ legalDecisionDate: dayFrom(12) }, NOW), { state: 'open', days: 12 })
	assert.deepEqual(deadlineState({ legalDecisionDate: dayFrom(6) }, NOW), { state: 'open', days: 6 })
	assert.deepEqual(deadlineState({ legalDecisionDate: dayFrom(5) }, NOW), { state: 'soon', days: 5 })
	assert.deepEqual(deadlineState({ legalDecisionDate: dayFrom(0) }, NOW), { state: 'soon', days: 0 })
	assert.deepEqual(deadlineState({ legalDecisionDate: dayFrom(-4) }, NOW), { state: 'overdue', days: 4 })
})

test('deadlineState: no date, or an unreadable one, says nothing', () => {
	assert.equal(deadlineState({}, NOW), null)
	assert.equal(deadlineState(null, NOW), null)
	assert.equal(deadlineState({ legalDecisionDate: 'soon' }, NOW), null)
})

test('deadlineWords: an overdue case names the date and fills in the message', () => {
	const words = deadlineWords({ caseRow: { reference: '2026-0082', legalDecisionDate: '2026-11-01' }, status: { state: 'overdue', days: 4 }, t, locale: 'nl' })
	assert.match(words.text, /1 november 2026 passed 4 days ago/)
	assert.match(words.message, /case 2026-0082 passed on 1 november 2026/)
	const open = deadlineWords({ caseRow: { legalDecisionDate: '2026-11-01' }, status: { state: 'open', days: 12 }, t, locale: 'nl' })
	assert.match(open.text, /1 november 2026: 12 days/)
	assert.equal(open.message, '')
})

async function render (legalDecisionDate, extra = {}) {
	return renderSfc(SITE_CASE, {
		api: {},
		t,
		locale: 'nl',
		collection: { id: 'cases', register: 'dossiq', schema: 'zaak' },
		row: { id: 'c-82' },
		taskCollections: [],
		initialData: {
			case: { id: 'c-82', reference: '2026-0082', legalDecisionDate },
			writableSet: {
				fields: {},
				writable: [],
				window: { open: false, reason: '' },
				documents: { open: false, reason: '' },
				status: { label: 'In behandeling' },
			},
			documents: [],
			withdrawal: { declared: false },
			...extra,
		},
	})
}

test('site: a past date shows the overdue notice with the explanation action', async () => {
	const html = await render('2020-01-01')
	assert.match(html, /data-testid="case-deadline-overdue"/)
	assert.match(html, /data-testid="case-ask-explanation"/)
})

test('site: a date in reach shows the time left in the warning state, a far one the open state, both without the action', async () => {
	const soon = new Date()
	soon.setDate(soon.getDate() + 3)
	const soonHtml = await render(soon.toISOString().slice(0, 10))
	assert.match(soonHtml, /data-testid="case-deadline-soon"/)
	assert.doesNotMatch(soonHtml, /case-ask-explanation/)

	const open = await render('2099-01-01')
	assert.match(open, /data-testid="case-deadline-open"/)
	assert.doesNotMatch(open, /case-ask-explanation/)
})

test('site: a case without a legal date shows no deadline notice', async () => {
	assert.doesNotMatch(await render(''), /case-deadline/)
})

test('the page opens the messages ask form with the explanation request in its text field', async () => {
	const page = await loadSfc('src/site/pages/collections/ContributionPage.vue')
	const ask = {
		kind: 'messages',
		block: { askAction: 'ask-question' },
		action: { fields: ['zaak', 'bericht'], recordField: 'zaak' },
	}
	const vm = { headPick: null, parts: [{ items: [{ kind: 'table' }, ask] }] }

	page.methods.askForExplanation.call(vm, { message: 'Explain, please.' })

	assert.deepEqual(vm.headPick, {
		key: '',
		action: 'ask-question',
		label: '',
		preset: { bericht: 'Explain, please.' },
		n: 1,
	})

	const none = { headPick: null, parts: [{ items: [{ kind: 'table' }] }] }
	page.methods.askForExplanation.call(none, { message: 'x' })
	assert.equal(none.headPick, null, 'no ask action on the page, nothing opens')
})
