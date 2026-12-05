// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A text block on a record page says where the record stands today and what
// comes next (board wilgenboom/Detail: "Vera is vandaag op school. Om 13:15
// uur heeft ze gym.").
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-on-a-record-page-may-say-where-the-record-stands-today-and-what-comes-next

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { fillTemplate } from '../src/site/components/mijn/template.js'
import {
	nextToday,
	TODAY_FIELDS,
	todayValues,
} from '../src/site/components/mijn/todayLine.js'

const VERA = { id: 'vera', givenName: 'Vera' }
const STATUS = {
	collection: 'parentExcuseRequests',
	matchField: 'learnerRef',
	fromField: 'dateFrom',
	toField: 'dateTo',
	label: 'is vandaag ziek gemeld',
	tone: 'warning',
	otherLabel: 'is vandaag op school',
	otherTone: 'success',
	schoolDaysOnly: true,
}
const NEXT = {
	collection: 'parentLessons',
	startField: 'startsAt',
	titleField: 'title',
	recordGroupsField: 'cohortId',
}
// Thursday 8 October 2026, 10:00 local time.
const NOW = new Date(2026, 9, 8, 10, 0)
const at = (h, m, day = 8) => new Date(2026, 9, day, h, m).toISOString()
const LESSONS = [
	{ title: 'Groep 7, donderdag', startsAt: at(8, 30) },
	{ title: 'gym', startsAt: at(13, 15) },
	{ title: 'muziek', startsAt: at(14, 0) },
	{ title: 'rekenen', startsAt: at(9, 0, 9) },
]
const TEMPLATE =
	'{givenName} {today}. Om {nextTime} uur heeft {givenName} {nextTitle}.'

function sentences(values) {
	return fillTemplate(
		TEMPLATE,
		{ ...VERA, ...values },
		{ fields: ['givenName', ...TODAY_FIELDS], locale: 'nl' },
	)
}

test('a school day without a report, and gym later today', () => {
	const values = todayValues(
		VERA,
		{ status: STATUS, next: NEXT },
		{ statusRows: { objects: [] }, nextRows: LESSONS },
		NOW,
		'nl',
	)
	assert.deepEqual(values, {
		today: 'is vandaag op school',
		todayTone: 'success',
		nextTime: '13:15',
		nextTitle: 'gym',
	})
	assert.deepEqual(sentences(values), [
		'Vera is vandaag op school.',
		'Om 13:15 uur heeft Vera gym.',
	])
})

test('reported sick today: the status says so', () => {
	const report = { learnerRef: 'vera', dateFrom: '2026-10-08', dateTo: '' }
	const values = todayValues(
		VERA,
		{ status: STATUS },
		{ statusRows: { objects: [report] }, nextRows: [] },
		NOW,
		'nl',
	)
	assert.equal(values.today, 'is vandaag ziek gemeld')
	assert.equal(values.todayTone, 'warning')
})

test('nothing left today, a weekend, or rows still loading: the sentence drops', () => {
	assert.equal(nextToday(LESSONS, NEXT, new Date(2026, 9, 8, 15, 0)), null)
	const evening = todayValues(
		VERA,
		{ next: NEXT },
		{ statusRows: null, nextRows: LESSONS },
		new Date(2026, 9, 8, 15, 0),
		'nl',
	)
	assert.deepEqual(sentences(evening), [])
	const saturday = todayValues(
		VERA,
		{ status: STATUS },
		{ statusRows: { objects: [] }, nextRows: [] },
		new Date(2026, 9, 10, 10, 0),
		'nl',
	)
	assert.equal(saturday.today, undefined)
	const loading = todayValues(
		VERA,
		{ status: STATUS },
		{ statusRows: { loading: true }, nextRows: [] },
		NOW,
		'nl',
	)
	assert.equal(loading.today, undefined)
	assert.deepEqual(
		todayValues(
			null,
			{ status: STATUS, next: NEXT },
			{ statusRows: { objects: [] }, nextRows: LESSONS },
			NOW,
			'nl',
		),
		{},
	)
})

test('the earliest item that has not started wins, whatever the row order', () => {
	const rows = [...LESSONS].reverse()
	assert.equal(nextToday(rows, NEXT, NOW).title, 'gym')
	assert.equal(
		nextToday(
			[
				{ title: '', startsAt: at(11, 0) },
				{ title: 'x', startsAt: 'never' },
			],
			NEXT,
			NOW,
		),
		null,
	)
})
