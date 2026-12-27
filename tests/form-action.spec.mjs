// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A form block draws a create action or an endpoint action of the app it names,
// never an update transition and never another app's action.
//
// @spec openspec/changes/credential-rotate-page/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { findFormAction } from '../src/site/lib/formAction.js'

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
