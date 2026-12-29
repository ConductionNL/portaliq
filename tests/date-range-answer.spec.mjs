// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// a-date-question-may-fill-a-range (REQ-SDR-001): a `dateChoices` field that
// names a `rangeEnd` asks a first and a last day in one question. A named day
// or another day is a one-day answer and sends that day as the end too,
// unless `openEndWhen` holds (an illness that is not over yet); "Meerdere
// dagen" asks both days. The end field is not drawn on its own, its errors
// show on the question, and the review reads "5 oktober tot en met 7 oktober".
//
// Usage:
//   node --test tests/date-range-answer.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { fieldErrors, formBody } from '../src/site/components/c/forms.js'
import {
	dayInWords,
	isOpenEnded,
	isRangeEnd,
	rangeAnswer,
	rangeEndOf,
	rangeErrors,
	rangeStarts,
	withRangeEnds,
} from '../src/site/components/forms/dateRange.js'
import { mountSfc } from './support/mount-sfc.mjs'

const DAYS = 'src/site/components/forms/DateChoices.vue'

/** The guardian's absence form, as learniq declares it after the normaliser. */
const ABSENCE = {
	id: 'createExcuseRequest',
	type: 'create',
	fields: ['learnerRef', 'dateFrom', 'dateTo', 'reasonKind'],
	fieldConfigs: {
		learnerRef: { label: 'Kind' },
		dateFrom: {
			label: 'Wanneer?',
			input: 'date',
			required: true,
			widget: 'dateChoices',
			dateChoices: 2,
			rangeEnd: 'dateTo',
			openEndWhen: { field: 'reasonKind', values: ['illness'] },
		},
		dateTo: { label: 'Laatste dag', input: 'date' },
		reasonKind: { label: 'Soort afwezigheid' },
	},
	optionsProviders: {
		reasonKind: {
			type: 'static',
			options: [{ value: 'illness' }, { value: 'medical-appointment' }],
		},
	},
}

function t (key, vars = {}) {
  return key.replace(/\{(\w+)\}/g, (_, name) => String(vars[name] ?? ''))
}

test('the range end is named only on a named-days field', () => {
	assert.equal(rangeEndOf(ABSENCE.fieldConfigs.dateFrom), 'dateTo')
	assert.equal(rangeEndOf({ widget: 'choices', rangeEnd: 'dateTo' }), '')
	assert.equal(rangeEndOf({ widget: 'dateChoices' }), '')
	assert.equal(rangeEndOf(undefined), '')
	assert.deepEqual(rangeStarts(ABSENCE), { dateTo: 'dateFrom' })
	assert.ok(isRangeEnd(ABSENCE, 'dateTo'))
	assert.ok(!isRangeEnd(ABSENCE, 'dateFrom'))
	assert.deepEqual(rangeStarts({ fieldConfigs: { a: { widget: 'dateChoices', rangeEnd: 'a' } } }), {}, 'a field is not its own end')
})

test('a one-day answer sends the same day as its end', () => {
	const values = { learnerRef: 'sami', dateFrom: '2026-10-05', dateTo: '', reasonKind: 'medical-appointment' }
	const body = formBody(ABSENCE, values, {})
	assert.equal(body.dateFrom, '2026-10-05')
	assert.equal(body.dateTo, '2026-10-05')
})

test('an illness that is not over yet leaves the end out', () => {
	const values = { learnerRef: 'sami', dateFrom: '2026-10-05', dateTo: '', reasonKind: 'illness' }
	assert.ok(isOpenEnded(ABSENCE.fieldConfigs.dateFrom, values))
	const body = formBody(ABSENCE, values, {})
	assert.equal(body.dateFrom, '2026-10-05')
	assert.ok(!('dateTo' in body))
})

test('several days send the last day as typed', () => {
	const values = { dateFrom: '2026-10-05', dateTo: '2026-10-07', reasonKind: 'illness' }
	const body = formBody(ABSENCE, values, {})
	assert.equal(body.dateTo, '2026-10-07')
})

test('no first day fills no end', () => {
	assert.deepEqual(withRangeEnds(ABSENCE, {}, {}), {})
	assert.ok(!isOpenEnded({}, { reasonKind: 'illness' }), 'no rule, never open')
})

test('a last day before the first day is refused on the question', () => {
	const values = { learnerRef: 'sami', dateFrom: '2026-10-07', dateTo: '2026-10-05', reasonKind: 'illness' }
	const errors = fieldErrors(ABSENCE, values, {}, t)
	assert.equal(errors.dateFrom, 'Wanneer?: the last day cannot be before the first day.')
	assert.ok(!('dateTo' in errors))
})

test('an error of the last day shows on the question, and the first day\'s own error wins', () => {
	const words = { translate: t, labelOf: (field) => field }
	assert.deepEqual(rangeErrors(ABSENCE, {}, { dateTo: 'not a date' }, words), { dateFrom: 'not a date' })
	assert.deepEqual(
		rangeErrors(ABSENCE, {}, { dateFrom: 'required', dateTo: 'not a date' }, words),
		{ dateFrom: 'required' },
	)
	assert.deepEqual(
		rangeErrors(ABSENCE, { dateFrom: '2026-10-05', dateTo: '2026-10-05' }, {}, words),
		{},
		'the same day is fine',
	)
})

test('the review reads the first and the last day', () => {
	const config = ABSENCE.fieldConfigs.dateFrom
	const textOf = (field) => ({ dateFrom: '5 oktober 2026', dateTo: '7 oktober 2026' })[field]
	const words = { first: 'dateFrom', textOf, until: 'tot en met' }
	assert.equal(
		rangeAnswer(config, { dateFrom: '2026-10-05', dateTo: '2026-10-07' }, words),
		'5 oktober 2026 tot en met 7 oktober 2026',
	)
	assert.equal(rangeAnswer(config, { dateFrom: '2026-10-05', dateTo: '' }, words), '5 oktober 2026')
	assert.equal(rangeAnswer(config, { dateFrom: '2026-10-05', dateTo: '2026-10-05' }, words), '5 oktober 2026')
	assert.equal(rangeAnswer({}, { dateFrom: '2026-10-05', dateTo: '2026-10-07' }, words), '5 oktober 2026', 'no range, one day')
})

test('"Meerdere dagen" asks a first and a last day', async () => {
	const days = await mountSfc(DAYS, {
		id: 'dateFrom',
		now: new Date(2026, 9, 5, 10, 0),
		count: 2,
		locale: 'nl',
		range: true,
	})
	assert.ok(Boolean(days.find('date-choices-several')), 'the card shows')
	assert.ok(!days.find('date-choices-range'), 'no range group yet')
	await days.fire(days.find('date-choices-several'), 'change')
	assert.ok(Boolean(days.find('date-choices-range')), 'the range group opens')
	const box = (prefix, suffix) => days.findAll((n) => n.props.id === `dateFrom-${prefix}${suffix}`)[0]
	await days.fire(box('until', ''), 'input', { value: '7' })
	await days.fire(box('until', '-month'), 'input', { value: '10' })
	await days.fire(box('until', '-year'), 'input', { value: '2026' })
	assert.equal(days.emitted['update:endValue'].at(-1)[0], '2026-10-07')
	await days.fire(box('from', ''), 'input', { value: '5' })
	await days.fire(box('from', '-month'), 'input', { value: '10' })
	await days.fire(box('from', '-year'), 'input', { value: '2026' })
	assert.equal(days.emitted['update:modelValue'].at(-1)[0], '2026-10-05')
})

test('a named day empties a last day typed before', async () => {
	const days = await mountSfc(DAYS, {
		id: 'dateFrom',
		now: new Date(2026, 9, 5, 10, 0),
		count: 2,
		locale: 'nl',
		range: true,
		modelValue: '2026-10-05',
		endValue: '2026-10-07',
	})
	assert.ok(Boolean(days.find('date-choices-range')), 'a last day of its own opens the range')
	await days.fire(days.find('dateFrom-day-0'), 'change')
	assert.equal(days.emitted['update:endValue'].at(-1)[0], '')
	assert.equal(days.emitted['update:modelValue'].at(-1)[0], '2026-10-05')
})

test('without a range there is no "Meerdere dagen"', async () => {
	const days = await mountSfc(DAYS, { id: 'dateFrom', now: new Date(2026, 9, 5, 10, 0), locale: 'nl' })
	assert.ok(!days.find('date-choices-several'))
	await days.fire(days.find('dateFrom-day-0'), 'change')
	assert.equal(days.emitted['update:endValue'], undefined)
})

test('a typed day reads in words in the page language, anything else is not a day', () => {
	assert.equal(dayInWords('2027-03-03', 'nl'), '3 maart 2027')
	assert.equal(dayInWords('2027-03-03', 'en-GB'), '3 March 2027')
	assert.equal(dayInWords('3-3-2027', 'nl'), null)
	assert.equal(dayInWords('', 'nl'), null)
})
