// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The mijn-conduction access details page walks keepiq's rotation form in the
// portal's own words (board conduction/PtCredentialRotate): one step with the
// value, the reason, the urgency and the note, drawn only from what keepiq
// declares.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { actionFormIn, withActionForm } from '../src/site/lib/actionForm.js'

const site = JSON.parse(readFileSync(new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url), 'utf8'))
const ground = JSON.parse(readFileSync(new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url), 'utf8'))
const onKeepiq = (entry) => entry.type === 'action' && entry.app === 'keepiq'
const block = site.portal.blockLayout.find(onKeepiq)

// What keepiq's rotateCredential declares (lib/Portal/PortalContribution.php).
const ACTION = {
	id: 'rotateCredential',
	type: 'endpoint-forward',
	fields: ['itemId', 'reason', 'urgency', 'note', 'notify'],
	fieldConfigs: {
		itemId: { label: 'Which value', required: true, optionsFrom: { app: 'keepiq', collection: 'credentialHandovers', value: 'itemId', label: 'label' } },
		reason: { label: 'Why do you want a new value?', required: true },
		urgency: { label: 'How fast', required: true },
		note: { label: 'Explanation' },
	},
	optionsProviders: {
		reason: { type: 'static', options: ['suspected_misuse', 'person_left', 'lost', 'periodic', 'viewed_too_late', 'other'].map((value) => ({ value, label: value })) },
		urgency: { type: 'static', options: [{ value: 'today', label: 'Today' }, { value: 'maintenance_window', label: 'Window' }] },
	},
}

test('the access details page offers the rotation form behind a button', () => {
	assert.ok(block, 'a keepiq action block is laid out')
	assert.equal(block.page, 'credentialHandovers')
	assert.equal(block.behindButton, true)
})

test('the form walks one step with the four questions, in Dutch and English', () => {
	for (const [locale, title] of [['nl', 'Vraag rotatie aan'], ['en', 'Ask for a rotation']]) {
		const form = actionFormIn(block.form, locale)
		assert.equal(form.steps.length, 1)
		assert.equal(form.steps[0].title, title)
		assert.deepEqual(form.steps[0].fields, ['itemId', 'reason', 'urgency', 'note'])
	}
})

test('the urgency cards keep the values keepiq offers and nothing else', () => {
	const drawn = withActionForm(ACTION, actionFormIn(block.form, 'nl'))
	const values = drawn.optionsProviders.urgency.options.map((option) => option.value)
	assert.deepEqual(values, ['today', 'maintenance_window'])
	assert.equal(drawn.fieldConfigs.urgency.widget, 'choices')
	assert.equal(drawn.fieldConfigs.reason.widget, 'choices')
	assert.equal(drawn.fieldConfigs.itemId.label, 'Welk gegeven')
	assert.deepEqual(drawn.fieldConfigs.itemId.optionsFrom, ACTION.fieldConfigs.itemId.optionsFrom)
})

test('the access details head carries "Vraag rotatie aan" on the same action', () => {
	const head = site.portal.pageHeads['keepiq:credentialHandovers']
	const button = head.actions.find((entry) => entry.action === 'rotateCredential')
	assert.ok(button, 'the head has a rotation button')
	assert.equal(button.label, 'Vraag rotatie aan')
	assert.equal(button.labels.en, 'Ask for a rotation')
	assert.equal(block.label, button.label, 'the block under it opens with the same words')
})

test('mijn-commonground asks the same question, with a line under each reason', () => {
	const twin = ground.portal.blockLayout.find(onKeepiq)
	assert.ok(twin, 'the twin portal lays the rotation out too')
	const drawn = withActionForm(ACTION, actionFormIn(twin.form, 'en'))
	const reasons = drawn.optionsProviders.reason.options
	assert.deepEqual(reasons.map((option) => option.value), ACTION.optionsProviders.reason.options.map((option) => option.value))
	assert.ok(reasons.every((option) => option.description), 'every reason has its line')
	// The head's rotation button opens the requests page (board PtCredentials,
	// see commonground-credentials-head-buttons.spec.mjs); the form itself sits
	// on the access details page behind its own button.
	assert.equal(twin.page, 'credentialHandovers')
	assert.equal(twin.behindButton, true)
	assert.equal(twin.label, 'Vraag rotatie aan')
})

test('the step carries "Wat er daarna gebeurt" as a note of four lines, in both languages', () => {
	for (const [locale, title] of [['nl', 'Wat er daarna gebeurt'], ['en', 'What happens next']]) {
		for (const entry of [block, ground.portal.blockLayout.find(onKeepiq)]) {
			const { note } = actionFormIn(entry.form, locale).steps[0]
			assert.equal(note.title, title)
			assert.equal(note.items.length, 4)
		}
	}
})

test('a step note keeps its words only, at most eight lines', () => {
	const form = actionFormIn({
		steps: [{
			id: 'a',
			title: 'A',
			fields: ['x'],
			note: { title: ' T ', items: ['one', '', 3, 'two', 'a', 'b', 'c', 'd', 'e', 'f'], script: 'x' },
		}, { id: 'b', title: 'B', fields: ['y'], note: { title: ' ', items: [] } }],
	}, 'nl')
	assert.deepEqual(form.steps[0].note, { title: 'T', text: '', items: ['one', 'two', 'a', 'b', 'c', 'd', 'e', 'f'] })
	assert.equal(form.steps[1].note, undefined)
})
