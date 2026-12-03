// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// A create action's follow-up (create-action-follow-up): the submit button
// creates the record and runs the named row action on it through its
// collection; a second button, labelled by the app, creates the record only;
// the app's note stands under the buttons; a follow-up that does not go
// through leaves the record and says so.
//
// Usage:
//   node --test tests/create-action-follow-up.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { followUpOf, runFollowUp } from '../src/shared/createFollowUp.js'
import { mountSfc } from './support/mount-sfc.mjs'

const FORM = 'src/site/components/c/SchemaForm.vue'

/**
 * A hand-in: a create whose follow-up hands the new record in.
 *
 * @param {object} [extra] Overrides.
 * @return {object} The action.
 */
function handInAction(extra = {}) {
	return {
		id: 'createSubmission',
		type: 'create',
		register: 'learniq',
		schema: 'submission',
		fields: ['learnerNote'],
		fieldConfigs: { learnerNote: { label: 'Note' } },
		submitLabel: 'Hand in',
		followUp: {
			action: 'handIn',
			collection: 'studentSubmissions',
			skipLabel: 'Save as draft',
			note: 'Only you see a draft until you hand it in.',
		},
		...extra,
	}
}

/**
 * A fake portal api that records what the form sends.
 *
 * @param {object} [answers] Overrides.
 * @return {object} The api and its call log.
 */
function fakeApi(answers = {}) {
	const calls = { created: [], forwarded: [] }
	return {
		calls,
		async fetchOptions() {
			return []
		},
		async createObject(action, body) {
			calls.created.push(body)
			return { ok: true, object: { id: 'new-1', ...body } }
		},
		async uploadFieldFile() {
			return { ok: true }
		},
		async forwardRowAction(collection, rowId, actionId, body) {
			calls.forwarded.push({ collection, rowId, actionId, body })
			return answers.forwarded || { ok: true, status: 200, body: {} }
		},
	}
}

test('followUpOf keeps a whole follow-up on a create and nothing else', () => {
	assert.equal(followUpOf(handInAction()).action, 'handIn')
	assert.equal(followUpOf(handInAction({ type: 'update' })), null)
	assert.equal(followUpOf(handInAction({ followUp: { action: 'handIn' } })), null)
	assert.equal(
		followUpOf(handInAction({ followUp: { action: 'handIn', collection: 'c', skipLabel: ' ' } })),
		null,
	)
	assert.equal(followUpOf({ type: 'create' }), null)
})

test('runFollowUp forwards the row action on the new record through its collection', async () => {
	const api = fakeApi()
	const outcome = await runFollowUp(api, handInAction(), 'new-1')
	assert.deepEqual(outcome, { ok: true, status: 200 })
	assert.deepEqual(api.calls.forwarded, [
		{
			collection: { id: 'studentSubmissions', register: 'learniq', schema: 'submission' },
			rowId: 'new-1',
			actionId: 'handIn',
			body: {},
		},
	])
	assert.deepEqual(await runFollowUp(api, handInAction(), ''), { ok: false, status: 0 })
})

test('the form offers the second button and the note beside its submit button', async () => {
	const form = await mountSfc(FORM, { action: handInAction(), api: fakeApi() })
	await form.flush()
	assert.equal(form.textOf(form.find('schema-form-submit')), 'Hand in')
	assert.equal(form.textOf(form.find('schema-form-skip-follow-up')), 'Save as draft')
	assert.equal(
		form.textOf(form.find('schema-form-follow-up-note')),
		'Only you see a draft until you hand it in.',
	)
})

test('a form without a follow-up has one button and no note', async () => {
	const form = await mountSfc(FORM, {
		action: handInAction({ followUp: undefined }),
		api: fakeApi(),
	})
	await form.flush()
	assert.equal(form.find('schema-form-skip-follow-up'), null)
	assert.equal(form.find('schema-form-follow-up-note'), null)
})

test('the submit button creates the record and runs the follow-up on it', async () => {
	const api = fakeApi()
	const form = await mountSfc(FORM, { action: handInAction(), api })
	await form.flush()
	await form.fire(form.find('schema-form'), 'submit')

	assert.equal(api.calls.created.length, 1)
	assert.equal(api.calls.forwarded.length, 1)
	assert.equal(api.calls.forwarded[0].rowId, 'new-1')
	assert.equal(api.calls.forwarded[0].actionId, 'handIn')
	assert.equal(form.find('schema-form-error'), null)
	assert.equal(form.emitted.submitted.length, 1)
})

test('the second button creates the record only', async () => {
	const api = fakeApi()
	const form = await mountSfc(FORM, { action: handInAction(), api })
	await form.flush()
	await form.fire(form.find('schema-form-skip-follow-up'), 'click')

	assert.equal(api.calls.created.length, 1)
	assert.equal(api.calls.forwarded.length, 0)
	assert.equal(form.textOf(form.find('schema-form-done')), 'Saved.')
})

test('a follow-up that does not go through keeps the record and says so', async () => {
	const api = fakeApi({ forwarded: { ok: false, status: 409, body: {} } })
	const form = await mountSfc(FORM, { action: handInAction(), api })
	await form.flush()
	await form.fire(form.find('schema-form'), 'submit')

	assert.equal(api.calls.created.length, 1)
	assert.match(form.text(), /Saved, but the next step did not go through/)
	assert.equal(form.emitted.submitted.length, 1, 'the list still reloads with the saved record')
})
