// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A field may take another label while another answer holds (`labelWhen`):
// board conduction/PtTicketNew asks "Wat ging er mis?" for a bug or an
// outage, where the same form asks "Omschrijving" for a question.
//
// @spec openspec/changes/action-field-label-when/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-another-label-while-another-answer-holds

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { fieldLabel, labelVariant } from '../src/site/components/c/forms.js'

const action = {
	id: 'createRequest',
	fields: ['requestType', 'description'],
	fieldConfigs: {
		description: {
			label: 'Omschrijving',
			labelWhen: [
				{
					when: {
						field: 'requestType',
						op: 'in',
						value: ['bug', 'storing'],
					},
					label: 'Wat ging er mis?',
				},
				{
					when: { field: 'requestType', op: 'eq', value: 'vraag' },
					label: 'Wat wil je weten?',
				},
			],
		},
	},
}

/**
 * The label a form shows: the matching `labelWhen` label, else the field's own (ActionFields, SchemaForm).
 *
 * @param {string} field The field.
 * @param {Record<string, unknown>} values The answers.
 * @return {string} The label.
 */
function shown(field, values) {
	return (
		labelVariant(action.fieldConfigs[field].labelWhen, values)
		?? fieldLabel(action, field)
	)
}

test('a bug or an outage asks what went wrong', () => {
	assert.equal(shown('description', { requestType: 'bug' }), 'Wat ging er mis?')
	assert.equal(
		shown('description', { requestType: 'storing' }),
		'Wat ging er mis?',
	)
})

test('an eq condition gives its own label', () => {
	assert.equal(shown('description', { requestType: 'vraag' }), 'Wat wil je weten?')
})

test('without a matching answer, or without answers, the field keeps its own label', () => {
	assert.equal(shown('description', { requestType: 'aanvraag' }), 'Omschrijving')
	assert.equal(shown('description', {}), 'Omschrijving')
	assert.equal(
		fieldLabel(action, 'description'),
		'Omschrijving',
		'the plain label ignores labelWhen',
	)
})

test('a malformed variant list gives no label', () => {
	assert.equal(labelVariant(undefined, { requestType: 'bug' }), null)
	assert.equal(
		labelVariant(
			[{ when: { field: 'requestType', op: '<', value: 'x' }, label: 'Nee' }],
			{ requestType: 'bug' },
		),
		null,
	)
	assert.equal(
		labelVariant(
			[{ when: { field: 'requestType', op: 'eq', value: 'bug' }, label: '' }],
			{ requestType: 'bug' },
		),
		null,
	)
})
