// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A form block draws a create action or an endpoint action of the app it names,
// never an update transition and never another app's action.
//
// @spec openspec/changes/credential-rotate-page/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	findFormAction,
	valuesFromQuery,
	withFieldOverrides,
} from '../src/site/lib/formAction.js'

const CONTRIBUTIONS = [
	{
		app: 'keepiq',
		actions: [
			{
				id: 'requestCredentialRotation',
				endpoint: '/api/rotate',
				rowField: 'itemId',
			},
			{ id: 'archive', type: 'update' },
		],
	},
	{ app: 'pipelinq', actions: [{ id: 'createRequest', type: 'create' }] },
]

test('an endpoint action of the named app is found', () => {
	const action = findFormAction(
		CONTRIBUTIONS,
		'keepiq',
		'requestCredentialRotation',
	)
	assert.equal(action.rowField, 'itemId')
})

test('a create action of the named app is found', () => {
	assert.equal(
		findFormAction(CONTRIBUTIONS, 'pipelinq', 'createRequest').type,
		'create',
	)
})

test('an update transition is never drawn as a form', () => {
	assert.equal(findFormAction(CONTRIBUTIONS, 'keepiq', 'archive'), null)
})

test("another app's action is not found", () => {
	assert.equal(
		findFormAction(CONTRIBUTIONS, 'pipelinq', 'requestCredentialRotation'),
		null,
	)
})

test('without contributions nothing is found', () => {
	assert.equal(
		findFormAction(undefined, 'keepiq', 'requestCredentialRotation'),
		null,
	)
})

const ROTATE = {
	id: 'requestCredentialRotation',
	fields: ['itemId', 'reason', 'urgency'],
	optionsProviders: {},
}

test('a declared field takes the site label, widget and options', () => {
	const drawn = withFieldOverrides(ROTATE, {
		reason: {
			label: 'Waarom',
			widget: 'choices',
			options: [{ value: 'left', label: 'Vertrokken', description: 'Kende het gegeven' }],
		},
	})
	assert.equal(drawn.fieldConfigs.reason.label, 'Waarom')
	assert.equal(drawn.fieldConfigs.reason.widget, 'choices')
	assert.equal(drawn.fieldConfigs.reason.options, undefined)
	assert.equal(drawn.optionsProviders.reason.type, 'static')
	assert.equal(drawn.optionsProviders.reason.options[0].description, 'Kende het gegeven')
})

test('a field the action does not declare is ignored and the field list stays', () => {
	const drawn = withFieldOverrides(ROTATE, { password: { label: 'Geheim' } })
	assert.equal(drawn.fieldConfigs.password, undefined)
	assert.deepEqual(drawn.fields, ROTATE.fields)
})

test('without overrides the action is returned as it is', () => {
	assert.equal(withFieldOverrides(ROTATE, undefined), ROTATE)
	assert.equal(withFieldOverrides(null, { reason: {} }), null)
})

test('the page address fills a field and empty ones are left out', () => {
	const map = { item: 'itemId', missing: 'reason' }
	assert.deepEqual(valuesFromQuery('?item=abc-1&missing=', map), { itemId: 'abc-1' })
	assert.deepEqual(valuesFromQuery('', map), {})
	assert.deepEqual(valuesFromQuery('?item=x', null), {})
})
