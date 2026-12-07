// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// a-message-carries-its-answer-form: a message whose collection names a
// `formAction` carries the app's own form inside it (board vaartveld/Berichten:
// "Kies een tijd voor het mentorgesprek" with the times under their day), and
// a field with `widget: timeChoices` asks its times as radio cards per day.
//
// Usage:
//   node --test tests/inbox-form-action.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { optionOf } from '../src/shared/portalApi.js'
import { chosenTimeWords, timeDays } from '../src/site/components/forms/fields.js'
import { formActionOf } from '../src/site/pages/inbox/inbox.js'
import { mountSfc } from './support/mount-sfc.mjs'

const TIMES = 'src/site/components/forms/TimeChoices.vue'

// Local moments, so the day and the clock read the same in every time zone.
const at = (d, h, m) => new Date(2026, 9, d, h, m).toISOString()
const SLOTS = [
	{ value: 's4', label: 'do 18:30', startsAt: at(15, 18, 30) },
	{ value: 's2', label: 'di 16:30', startsAt: at(13, 16, 30) },
	{ value: 's1', label: 'di 16:10', startsAt: at(13, 16, 10) },
	{ value: 's9', label: 'Later afspreken' },
]

test('timeDays: the times under their day, in start order, a time without a moment last', () => {
	const days = timeDays(SLOTS, 'nl')
	assert.deepEqual(
		days.map((d) => [d.label, d.times.map((t) => t.label)]),
		[
			['Dinsdag 13 oktober', ['16:10 uur', '16:30 uur']],
			['Donderdag 15 oktober', ['18:30 uur']],
			['', ['Later afspreken']],
		],
	)
	assert.deepEqual(days[0].times.map((t) => t.value), ['s1', 's2'])
	assert.equal(timeDays(SLOTS, 'en')[0].label, 'Tuesday, October 13')
	assert.ok(!timeDays(SLOTS, 'en')[0].times[0].label.includes('uur'), 'English has no "uur"')
	assert.deepEqual(timeDays(null, 'nl'), [])
})

test('optionOf: a provider with startsField carries the moment, one without does not', () => {
	const row = { id: 'slot-1', slotLabel: 'Dinsdag 16:30', startsAt: '2026-10-13T14:30:00Z' }
	const provider = { labelField: 'slotLabel', valueField: 'id' }
	assert.deepEqual(optionOf(row, provider), { value: 'slot-1', label: 'Dinsdag 16:30' })
	assert.deepEqual(optionOf(row, { ...provider, startsField: 'startsAt' }), {
		value: 'slot-1',
		label: 'Dinsdag 16:30',
		startsAt: '2026-10-13T14:30:00Z',
	})
	assert.deepEqual(optionOf({ ...row, startsAt: '' }, { ...provider, startsField: 'startsAt' }), {
		value: 'slot-1',
		label: 'Dinsdag 16:30',
	})
})

test('formActionOf: the named create action of the message\'s own app, or null', () => {
	const book = { id: 'bookConferenceSlotAsPupil', type: 'create', fields: ['slotId'] }
	const aggregate = {
		contributions: [
			{ app: 'dossiq', actions: [{ ...book }] },
			{ app: 'learniq', actions: [{ id: 'withdraw', type: 'update' }, book] },
		],
	}
	const message = { _source: { appId: 'learniq', formAction: 'bookConferenceSlotAsPupil' } }
	assert.deepEqual(formActionOf(message, aggregate), { action: book, app: 'learniq' })
	assert.equal(formActionOf({ _source: { appId: 'learniq', formAction: 'withdraw' } }, aggregate), null, 'not a create action')
	assert.equal(formActionOf({ _source: { appId: 'pipelinq', formAction: 'bookConferenceSlotAsPupil' } }, aggregate), null, 'another app')
	assert.equal(formActionOf({ _source: { appId: 'learniq' } }, aggregate), null, 'none named')
	assert.equal(formActionOf(message, null), null, 'no contributions yet')
})

test('TimeChoices: a fieldset per day, a radio per time, the chosen one sends its value', async () => {
	const mounted = await mountSfc(TIMES, { id: 'slotId', options: SLOTS, modelValue: 's2', locale: 'nl' })
	const legends = mounted.findAll((n) => n.tag === 'legend').map((n) => mounted.textOf(n))
	assert.deepEqual(legends, ['Dinsdag 13 oktober', 'Donderdag 15 oktober'])
	const radios = mounted.findAll((n) => n.tag === 'input')
	assert.equal(radios.length, 4)
	assert.ok(radios[0].props.id === 'slotId', 'the first radio carries the field id')
	assert.ok(radios[1].props.checked === true, 'the chosen time is checked')
	assert.ok(radios[0].props.name === 'slotId')

	const empty = await mountSfc(TIMES, { id: 'slotId', options: [], noneLabel: 'Geen tijden' })
	assert.ok(empty.findAll((n) => n.tag === 'p').some((n) => empty.textOf(n).includes('Geen tijden')))
})

test('chosenTimeWords: the weekday and the clock time of the chosen option', () => {
	assert.equal(chosenTimeWords(SLOTS, 's2', 'nl'), 'Dinsdag 16:30 uur')
	assert.equal(chosenTimeWords(SLOTS, 's4', 'nl'), 'Donderdag 18:30 uur')
	assert.ok(chosenTimeWords(SLOTS, 's2', 'en').startsWith('Tuesday '))
	assert.equal(chosenTimeWords(SLOTS, 's9', 'nl'), '', 'no moment, no words')
	assert.equal(chosenTimeWords(SLOTS, '', 'nl'), '')
})

test('formActionOf: formFields hides the other optional fields, never a required one', () => {
	const book = {
		id: 'book',
		type: 'create',
		fields: ['slotId', 'notes', 'phone'],
		requiredFields: ['slotId'],
		fieldConfigs: { notes: { label: 'Notes' }, phone: { required: true } },
	}
	const aggregate = { contributions: [{ app: 'learniq', actions: [book] }] }
	const { action } = formActionOf({ _source: { appId: 'learniq', formAction: 'book', formFields: ['slotId'] } }, aggregate)
	assert.equal(action.fieldConfigs.notes.visible, false)
	assert.equal(action.fieldConfigs.notes.label, 'Notes')
	assert.equal(action.fieldConfigs.phone.visible, undefined, 'required stays')
	assert.equal(action.fieldConfigs.slotId?.visible, undefined)
	assert.equal(book.fieldConfigs.notes.visible, undefined, 'the contribution itself is untouched')
	assert.ok(formActionOf({ _source: { appId: 'learniq', formAction: 'book' } }, aggregate).action === book, 'no list: the action as is')
})

test('SchemaForm: the button names the chosen time when the action gives it words for it', async () => {
	const action = {
		id: 'book',
		type: 'create',
		fields: ['slotId'],
		requiredFields: ['slotId'],
		fieldConfigs: { slotId: { label: 'Tijd', required: true, widget: 'timeChoices' } },
		optionsProviders: { slotId: { type: 'collection', register: 'r', schema: 's', labelField: 'slotLabel', valueField: 'id', startsField: 'startsAt' } },
		submitLabel: 'Deze tijd boeken',
		choiceSubmitLabel: '{choice} vastleggen',
	}
	const api = { async fetchOptions() { return SLOTS } }
	const buttonText = (m) => m.findAll((n) => n.tag === 'button' && n.props.type === 'submit').map((n) => m.textOf(n).trim())[0]

	const open = await mountSfc('src/site/components/c/SchemaForm.vue', { action, api })
	await new Promise((r) => setTimeout(r, 0))
	assert.equal(buttonText(open), 'Deze tijd boeken', 'nothing chosen: the plain label')

	const chosen = await mountSfc('src/site/components/c/SchemaForm.vue', { action, api, initial: { slotId: 's2' } })
	await new Promise((r) => setTimeout(r, 0))
	assert.equal(buttonText(chosen), 'Dinsdag 16:30 uur vastleggen')
})
