// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// a-date-answer-may-span-days (T2): a `dateChoices` field with `rangeEnd`
// asks the first and the last day as one question (wilgenboom/MobielDetail
// "Wanneer?"); `openEndLabel` adds "Tot hij weer beter is". What is sent is
// the same two dates the two fields would send.
//
// Usage:
//   node --test tests/date-answer-spans-days.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { withoutRangeEnds } from '../src/site/components/c/forms.js'
import { mountSfc } from './support/mount-sfc.mjs'

const DAYS = 'src/site/components/forms/DateChoices.vue'
const FORM = 'src/site/components/c/SchemaForm.vue'

/**
 * The visible labels of the radio cards in a mounted tree, in order.
 *
 * @param {object} mounted The mounted component.
 * @return {string[]} The card labels.
 */
function cardLabels(mounted) {
	return mounted
		.findAll((n) => n.tag === 'span' && n.props.class === 'pq-choice-card__label')
		.map((n) => mounted.textOf(n))
}

/**
 * Today as `yyyy-mm-dd`, in the local time zone.
 *
 * @return {string} The ISO date.
 */
function todayIso() {
	const today = new Date()
	return [
		today.getFullYear(),
		String(today.getMonth() + 1).padStart(2, '0'),
		String(today.getDate()).padStart(2, '0'),
	].join('-')
}

/**
 * The guardian's absence action as learniq declares it.
 *
 * @return {object} The action.
 */
function absenceAction() {
	return {
		id: 'createExcuseRequest',
		type: 'create',
		label: 'Afwezig melden',
		register: 'learniq',
		schema: 'excuse-request',
		fields: ['dateFrom', 'dateTo', 'reason'],
		fieldConfigs: {
			dateFrom: {
				label: 'Wanneer?',
				required: true,
				input: 'date',
				widget: 'dateChoices',
				dateChoices: 2,
				rangeEnd: 'dateTo',
				openEndLabel: 'Tot hij weer beter is',
			},
			dateTo: { label: 'Laatste dag afwezig', input: 'date' },
			reason: { label: 'Reden' },
		},
	}
}

/**
 * A fake portal api that records what the form sends.
 *
 * @return {object} The api and its call log.
 */
function fakeApi() {
	const calls = { created: [] }
	return {
		calls,
		async fetchOptions() {
			return []
		},
		async createObject(_action, body) {
			calls.created.push(body)
			return { ok: true, object: { id: 'new-1', ...body } }
		},
		async uploadFieldFile() {
			return { ok: true }
		},
	}
}

test('the last day is not asked where its first day already asks it', () => {
	const action = absenceAction()
	assert.deepEqual(withoutRangeEnds(action, ['dateFrom', 'dateTo', 'reason']), ['dateFrom', 'reason'])
	assert.deepEqual(withoutRangeEnds(action, ['dateTo', 'reason']), ['dateTo', 'reason'], 'asked on its own without its first day')
	action.fieldConfigs.dateFrom.widget = 'choices'
	assert.deepEqual(withoutRangeEnds(action, ['dateFrom', 'dateTo']), ['dateFrom', 'dateTo'], 'only named days answer a range')
})

test('a named day is the first and the last day; the open-end card leaves the last day empty', async () => {
	const days = await mountSfc(DAYS, {
		id: 'dateFrom',
		now: new Date(2026, 9, 5, 8, 0),
		count: 2,
		locale: 'nl',
		range: true,
		openEndLabel: 'Tot hij weer beter is',
	})
	assert.deepEqual(cardLabels(days), ['Vandaag', 'Morgen', 'Tot hij weer beter is', 'Een andere dag'])

	await days.fire(days.find('dateFrom-day-0'), 'change')
	assert.equal(days.emitted['update:modelValue'].at(-1)[0], '2026-10-05')
	assert.equal(days.emitted['update:endValue'].at(-1)[0], '2026-10-05')

	await days.fire(days.find('dateFrom-day-open-end'), 'change')
	assert.equal(days.emitted['update:modelValue'].at(-1)[0], '2026-10-05')
	assert.equal(days.emitted['update:endValue'].at(-1)[0], '')
})

test('another day opens a first and a last day; the last day follows the first until it is later', async () => {
	const days = await mountSfc(DAYS, {
		id: 'dateFrom',
		now: new Date(2026, 9, 5, 8, 0),
		locale: 'nl',
		range: true,
	})
	assert.deepEqual(cardLabels(days), ['Vandaag', 'Morgen', 'Een andere dag'], 'no open-end card without its label')
	await days.fire(days.find('dateFrom-day-other'), 'change')
	const box = (id) => days.findAll((n) => n.props.id === id)[0]
	assert.ok(box('dateFrom-date') !== undefined, 'the first day opens')
	assert.ok(box('dateFrom-end') !== undefined, 'the last day opens')
	await days.fire(box('dateFrom-date'), 'input', { value: '7' })
	await days.fire(box('dateFrom-date-month'), 'input', { value: '10' })
	await days.fire(box('dateFrom-date-year'), 'input', { value: '2026' })
	assert.equal(days.emitted['update:modelValue'].at(-1)[0], '2026-10-07')
	assert.equal(days.emitted['update:endValue'].at(-1)[0], '2026-10-07')
})

test('without range the field answers one date as before', async () => {
	const days = await mountSfc(DAYS, { id: 'dateFrom', now: new Date(2026, 9, 5, 8, 0), locale: 'nl' })
	await days.fire(days.find('dateFrom-day-1'), 'change')
	assert.equal(days.emitted['update:modelValue'].at(-1)[0], '2026-10-06')
	assert.equal(days.emitted['update:endValue'], undefined)
	assert.equal(days.findAll((n) => n.props['data-testid'] === 'dateFrom-day-open-end').length, 0)
})

test('through the action form: one question, today sends both days, the open end sends only the first', async () => {
	const api = fakeApi()
	const form = await mountSfc(FORM, { action: absenceAction(), api, locale: 'nl' })
	await form.flush()
	assert.equal(form.findAll((n) => n.props['data-testid'] === 'schema-field-dateTo').length, 0, 'no question for the last day')

	await form.fire(form.find('f-createExcuseRequest-dateFrom-day-0'), 'change')
	await form.fire(form.find('schema-form'), 'submit')
	assert.equal(api.calls.created.length, 1)
	assert.deepEqual(api.calls.created[0], { dateFrom: todayIso(), dateTo: todayIso(), reason: '' })

	const second = fakeApi()
	const open = await mountSfc(FORM, { action: absenceAction(), api: second, locale: 'nl' })
	await open.flush()
	await open.fire(open.find('f-createExcuseRequest-dateFrom-day-open-end'), 'change')
	await open.fire(open.find('schema-form'), 'submit')
	assert.equal(second.calls.created.length, 1)
	assert.deepEqual(second.calls.created[0], { dateFrom: todayIso(), reason: '' })
})
