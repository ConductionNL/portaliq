// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { mountSfc } from './support/mount-sfc.mjs'

test('the in-place pair saves with its first button and cancels with its second', async () => {
	const w = await mountSfc('src/site/components/e/SaveCancel.vue', {
		saveLabel: 'Opslaan',
		cancelLabel: 'Annuleren',
		saveTestid: 'plan-goal-save',
	})
	const [save, cancel] = w.findAll((n) => n.tag === 'button')
	assert.equal(save.props['data-testid'], 'plan-goal-save')
	assert.match(String(save.props.class), /primary-action/)
	assert.match(String(cancel.props.class), /secondary-action/)
	assert.equal(w.text(), 'Opslaan Annuleren')
	await w.fire(save, 'click')
	assert.deepEqual(Object.keys(w.emitted), ['save'])
	await w.fire(cancel, 'click')
	assert.equal(w.emitted.cancel.length, 1)
})
