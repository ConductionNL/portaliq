// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A form step may list who will be told about the request (story portaliq#5234,
// "Wie krijgt bericht" on board conduction/PtCredentialRotate): the step flow
// carries the recipients block as declared, and leaves out an empty one.
//
// @spec openspec/changes/mijn-conduction-rotation-form/specs/example-sites/spec.md

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { flowSteps } from '../src/site/components/forms/steps.js'

const TITLES = { other: 'Overig', review: 'Controleren' }

test('a step carries its recipients block through the flow', () => {
	const [step] = flowSteps([{ id: 'rotate', title: 'Rotatie', fields: ['reason'], recipients: { title: ' Wie krijgt bericht ', role: 'beheer', line: 'Een vertrokken collega staat hier niet meer.' } }], TITLES)
	assert.deepEqual(step.recipients, { title: 'Wie krijgt bericht', role: 'beheer', line: 'Een vertrokken collega staat hier niet meer.' })
})

test('a recipients block without a title or a role, or without a line, is shaped accordingly', () => {
	const of = (recipients) => flowSteps([{ id: 's', title: 'S', fields: ['reason'], recipients }], TITLES)[0]
	assert.equal('recipients' in of({ title: 'Wie', role: '' }), false)
	assert.equal('recipients' in of({ title: '', role: 'beheer' }), false)
	assert.equal('recipients' in of(null), false)
	assert.deepEqual(of({ title: 'Wie', role: 'beheer', line: '  ' }).recipients, { title: 'Wie', role: 'beheer' })
})
