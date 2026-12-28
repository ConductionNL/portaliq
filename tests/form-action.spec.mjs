// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A form block draws a create action or an endpoint action of the app it names,
// never an update transition and never another app's action.
//
// @spec openspec/changes/credential-rotate-page/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { findFormAction, valuesFromQuery } from '../src/site/lib/formAction.js'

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
	const action = findFormAction(CONTRIBUTIONS, {
		app: 'keepiq',
		action: 'requestCredentialRotation',
	})
	assert.equal(action.rowField, 'itemId')
})

test('a create action of the named app is found', () => {
	assert.equal(
		findFormAction(CONTRIBUTIONS, { app: 'pipelinq', action: 'createRequest' }).type,
		'create',
	)
})

test('an update transition is never drawn as a form', () => {
	assert.equal(findFormAction(CONTRIBUTIONS, { app: 'keepiq', action: 'archive' }), null)
})

test("another app's action is not found", () => {
	assert.equal(
		findFormAction(CONTRIBUTIONS, { app: 'pipelinq', action: 'requestCredentialRotation' }),
		null,
	)
})

test('without contributions nothing is found', () => {
	assert.equal(
		findFormAction(undefined, { app: 'keepiq', action: 'requestCredentialRotation' }),
		null,
	)
})

test('the rotation page words the action it forwards, in each page language', async () => {
	const { readFileSync } = await import('node:fs')
	const { actionFormIn, withActionForm } =
		await import('../src/site/lib/actionForm.js')
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	)
	const action = CONTRIBUTIONS[0].actions[0]
	for (const [locale, question] of [
		['nl', 'Welk toegangsgegeven?'],
		['en', 'Which access detail?'],
	]) {
		const page = site.pages.find(
			(p) => p.route === '/toegangsgegevens/roteren' && p.locale === locale,
		)
		const block = page.body.widgets.find((w) => w.widgetKey === 'contactForm')
		assert.equal(block.props.app, 'keepiq')
		assert.equal(block.props.action, 'requestCredentialRotation')
		const drawn = withActionForm(
			{ ...action, fields: ['itemId', 'note'] },
			actionFormIn(block.props.form, locale),
		)
		assert.equal(drawn.fieldConfigs.itemId.label, question)
		assert.match(drawn.fieldConfigs.note.help, /wachtwoord|password/)
		assert.deepEqual(drawn.fields, ['itemId', 'note'])
	}
})

test('the page address fills a field and empty ones are left out', () => {
	const map = { item: 'itemId', missing: 'reason' }
	assert.deepEqual(valuesFromQuery('?item=abc-1&missing=', map), { itemId: 'abc-1' })
	assert.deepEqual(valuesFromQuery('', map), {})
	assert.deepEqual(valuesFromQuery('?item=x', null), {})
})
