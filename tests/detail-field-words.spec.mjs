// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A detail block words and renders its own fields (blockLayout fieldWords):
// board conduction/PtTicket reads pipelinq's "Ingediend 18-12-2026" as
// "Gemeld 9 december, 11:20".
//
// @spec openspec/changes/detail-field-words/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-word-and-render-its-own-fields

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	detailFields,
	fieldsWorded,
	formatCell,
	wordedMoment,
} from '../src/site/components/collections/cells.js'
import { fieldWordsIn, laidOut, valueWordsIn } from '../src/site/lib/blockLayout.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const now = new Date(2026, 11, 21, 10, 0)

test('a moment reads its day and month in words and its time', () => {
	assert.equal(
		wordedMoment(new Date(2026, 11, 9, 11, 20), { locale: 'nl', now }),
		'9 december, 11:20',
	)
	assert.equal(
		wordedMoment(new Date(2026, 11, 9, 11, 20), { locale: 'en-GB', now }),
		'9 December, 11:20',
	)
})

test('a moment of another year carries its year', () => {
	assert.equal(
		wordedMoment(new Date(2025, 11, 9, 8, 5), { locale: 'nl', now }),
		'9 december 2025, 08:05',
	)
})

test('a value that is no moment reads as written', () => {
	assert.equal(wordedMoment('soon', { locale: 'nl', now }), 'soon')
})

test('a cell renders a moment', () => {
	const text = formatCell(new Date(2026, 11, 9, 11, 20).toISOString(), 'moment', {
		locale: 'nl',
		t: (s) => s,
	})
	assert.match(text, /^9 december( 2026)?, 11:20$/)
})

test('a detail entry lays out its field words in the page language', () => {
	const raw = {
		occurredAt: {
			label: 'Gemeld',
			labels: { en: 'Reported' },
			render: 'moment',
		},
		'not a field': { label: 'X' },
		status: 'Status',
		priority: { render: 'html', label: ' ' },
	}
	assert.deepEqual(fieldWordsIn(raw, 'nl'), {
		occurredAt: { label: 'Gemeld', render: 'moment' },
	})
	assert.deepEqual(fieldWordsIn(raw, 'en'), {
		occurredAt: { label: 'Reported', render: 'moment' },
	})
	assert.deepEqual(fieldWordsIn(['x'], 'nl'), {})
})

test('a laid-out detail block carries its field words', () => {
	const block = { type: 'detail', collection: 'clientRequests' }
	const entry = {
		type: 'detail',
		collection: 'clientRequests',
		fieldWords: { occurredAt: { label: 'Gemeld', render: 'moment' } },
	}
	assert.deepEqual(laidOut(block, entry, 'nl').fieldWords, {
		occurredAt: { label: 'Gemeld', render: 'moment' },
	})
	assert.equal(
		laidOut(block, { type: 'detail', collection: 'clientRequests' }, 'nl')
			.fieldWords,
		undefined,
	)
})

test("the block's words lie over the app's column; other fields keep the app's", () => {
	const collection = {
		columns: [
			{ field: 'occurredAt', label: 'Ingediend', render: 'date' },
			{ field: 'status', label: 'Status' },
		],
		detail: { fields: ['occurredAt', 'status'] },
	}
	const fields = detailFields(collection, {
		occurredAt: '2026-12-09T11:20:00',
		status: 'open',
	})
	const worded = fieldsWorded(fields, {
		occurredAt: { label: 'Gemeld', render: 'moment' },
	})
	assert.equal(worded[0].label, 'Gemeld')
	assert.equal(worded[0].render, 'moment')
	assert.equal(worded[1].label, fields[1].label)
	assert.equal(
		fieldsWorded(fields, { occurredAt: { render: 'html' } })[0].render,
		'date',
	)
	assert.deepEqual(fieldsWorded(fields, undefined), fields)
})

test('the detail card and the contribution page pass the words through', () => {
	assert.match(
		read('src/site/components/collections/DetailCard.vue'),
		/fieldsWorded\(\s*detailFields\(this\.collection, row\),\s*this\.fieldWords,/,
	)
	assert.match(
		read('src/site/pages/collections/ContributionPage.vue'),
		/:fieldWords="item\.block\.fieldWords \|\| \{\}"/,
	)
})

test('mijn-conduction ticket details read the reported moment and the app as the board words them', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const text = JSON.stringify(site)
	assert.match(
		text,
		/"fieldWords":\{"appName":\{"label":"App","labels":\{"en":"App"\}\},"occurredAt":\{"label":"Gemeld","labels":\{"en":"Reported"\},"render":"moment"\}/,
	)
})

test('a meter field carries the portal sentence under a pause in the page language', () => {
	const raw = {
		agreement: {
			note: 'De klok staat stil zolang het ticket op jou wacht.',
			notes: { en: 'The clock stands still while the ticket waits on you.' },
		},
		status: { note: '   ' },
	}
	assert.deepEqual(fieldWordsIn(raw, 'nl'), {
		agreement: { note: 'De klok staat stil zolang het ticket op jou wacht.' },
	})
	assert.deepEqual(fieldWordsIn(raw, 'en'), {
		agreement: { note: 'The clock stands still while the ticket waits on you.' },
	})
	const [field] = fieldsWorded(
		[{ field: 'agreement', label: 'Afspraak', render: 'meter' }],
		{
			agreement: {
				note: 'De klok staat stil zolang het ticket op jou wacht.',
			},
		},
	)
	assert.equal(field.note, 'De klok staat stil zolang het ticket op jou wacht.')
	assert.equal(field.render, 'meter')
})

test('the meter draws the portal sentence only while paused, and the detail card hands it over', () => {
	const meter = read('src/site/components/collections/MeterValue.vue')
	assert.match(meter, /pausedNote: \{ type: String, default: '' \}/)
	assert.match(meter, /note !== '' && this\.pausedNote\.trim\(\) !== ''/)
	assert.match(
		read('src/site/components/collections/DetailCard.vue'),
		/:pausedNote="field\.note \|\| ''"/,
	)
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const detail = site.portal.blockLayout.find(
		(e) => e.type === 'detail' && e.collection === 'clientRequests',
	)
	assert.equal(
		detail.fieldWords.agreement.note,
		'De klok staat stil zolang het ticket op jou wacht.',
	)
})

test('a field reads the portal word per stored value in the page language', () => {
	const raw = {
		awaiting_customer: { nl: 'Wacht op jou', en: 'Waiting for you' },
		resolved: 'Opgelost',
		closed: '   ',
		new: { en: 'Received' },
	}
	assert.deepEqual(valueWordsIn(raw, 'nl'), {
		awaiting_customer: 'Wacht op jou',
		resolved: 'Opgelost',
		new: 'Received',
	})
	assert.deepEqual(valueWordsIn(raw, 'en'), {
		awaiting_customer: 'Waiting for you',
		resolved: 'Opgelost',
		new: 'Received',
	})
	assert.deepEqual(valueWordsIn(['x'], 'nl'), {})
	assert.deepEqual(fieldWordsIn({ status: { values: raw } }, 'en').status, {
		valueLabels: {
			awaiting_customer: 'Waiting for you',
			resolved: 'Opgelost',
			new: 'Received',
		},
	})
	const [field] = fieldsWorded(
		[
			{
				field: 'status',
				label: 'Status',
				render: 'text',
				valueLabels: {
					awaiting_customer: 'Wacht op je reactie',
					in_progress: 'In behandeling',
				},
			},
		],
		{ status: { valueLabels: { awaiting_customer: 'Wacht op jou' } } },
	)
	assert.equal(
		formatCell('awaiting_customer', field.render, {
			locale: 'nl',
			t: (key) => key,
			valueLabels: field.valueLabels,
		}),
		'Wacht op jou',
	)
	assert.equal(
		formatCell('in_progress', field.render, {
			locale: 'nl',
			t: (key) => key,
			valueLabels: field.valueLabels,
		}),
		'In behandeling',
	)
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const detail = site.portal.blockLayout.find(
		(e) => e.type === 'detail' && e.collection === 'clientRequests',
	)
	assert.equal(
		detail.fieldWords.status.values.awaiting_customer.nl,
		'Wacht op jou',
	)
})

test('a field keeps its note and value words in the page language and drops what is empty', () => {
	const words = fieldWordsIn(
		{
			deadline: {
				labels: { nl: 'Reactietermijn', en: 'Response time' },
				notes: { nl: 'De klok staat stil zolang het ticket op jou wacht.' },
				note: 'The clock stops while the ticket waits for you.',
				values: {
					' waiting ': 'Wacht op jou',
					open: { en: 'Open', nl: 'Open staand' },
					closed: { de: 'Geschlossen' },
					empty: '  ',
					'': 'no key',
				},
			},
			plain: { note: 'Only a note', render: 'not-a-render' },
			bare: { label: '   ', values: {} },
		},
		'nl',
	)
	assert.deepEqual(words, {
		deadline: {
			label: 'Reactietermijn',
			note: 'De klok staat stil zolang het ticket op jou wacht.',
			valueLabels: {
				waiting: 'Wacht op jou',
				open: 'Open staand',
				closed: 'Geschlossen',
			},
		},
		plain: { note: 'Only a note' },
	})
})
