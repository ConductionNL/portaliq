// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// An action field may take its options from a collection the subject reads
// (action-field-options-from-collection, task 1.4): the server fills in
// `options` or `optionsByRow`; the form draws a select, and a field that
// depends on another offers the options of the row that field chose.
//
// Usage:
//   node --test tests/action-field-options.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { fieldInput, servedOptions } from '../src/site/components/c/forms.js'
import { mountSfc } from './support/mount-sfc.mjs'

const FORM = 'src/site/components/c/SchemaForm.vue'

const EXTRA = [{ value: 'anders', label: 'Anders', labels: { en: 'Other' } }]

/**
 * A request form as portaliq serves it after filling the options in.
 *
 * @return {object} The action.
 */
function requestAction() {
	const source = {
		app: 'stackiq',
		collection: 'myEnvironments',
		value: 'id',
		label: 'name',
	}
	return {
		id: 'createRequest',
		type: 'create',
		label: 'Request',
		register: 'pipelinq',
		schema: 'ticket',
		fields: ['environment', 'affectedApp', 'topic'],
		fieldConfigs: {
			environment: {
				label: 'Environment',
				optionsFrom: { ...source, extra: EXTRA },
				options: [
					{ value: 'env-1', label: 'Productie' },
					{ value: 'anders', label: 'Anders' },
				],
			},
			affectedApp: {
				label: 'App',
				optionsFrom: { ...source, list: 'apps', dependsOn: 'environment' },
				optionsByRow: {
					'env-1': [
						{ value: 'dossiq', label: 'dossiq' },
						{ value: 'opencatalogi', label: 'opencatalogi' },
					],
				},
			},
			topic: { label: 'Topic' },
		},
	}
}

test('a served field is a select with its options; an extra reads in the page language', () => {
	const action = requestAction()
	const options = servedOptions(action, { language: 'en' })
	assert.deepEqual(options.environment, [
		{ value: 'env-1', label: 'Productie' },
		{ value: 'anders', label: 'Other' },
	])
	assert.equal(fieldInput(action, 'environment', options.environment), 'select')
	assert.equal(
		servedOptions(action, { language: 'nl' }).environment[1].label,
		'Anders',
	)
	assert.equal('topic' in options, false, 'a field without optionsFrom has none')
})

test("a dependent field offers nothing until its row is chosen, then that row's options", () => {
	const action = requestAction()
	assert.deepEqual(servedOptions(action, { language: 'nl' }).affectedApp, [])
	assert.deepEqual(
		servedOptions(action, {
			values: { environment: 'env-1' },
			language: 'nl',
		}).affectedApp.map((o) => o.value),
		['dossiq', 'opencatalogi'],
	)
	assert.deepEqual(
		servedOptions(action, { values: { environment: 'anders' }, language: 'nl' })
			.affectedApp,
		[],
	)
})

test('the form follows the chosen environment and clears an app it no longer offers', async () => {
	const api = {
		async fetchOptions() {
			return []
		},
		async createObject() {
			return { ok: true, object: { id: 'n' } }
		},
		async uploadFieldFile() {
			return { ok: true }
		},
	}
	const form = await mountSfc(FORM, { action: requestAction(), api })
	await form.flush()
	const field = (name) =>
		form.findAll((n) => n.props.id === `f-createRequest-${name}`)[0]
	assert.equal(field('environment').tag, 'select')
	assert.equal(field('affectedApp').tag, 'select')
	assert.doesNotMatch(form.textOf(form.find('schema-field-affectedApp')), /dossiq/)

	await form.fire(field('environment'), 'change', { value: 'env-1' })
	await form.flush()
	assert.match(form.textOf(form.find('schema-field-affectedApp')), /dossiq/)

	await form.fire(field('affectedApp'), 'change', { value: 'dossiq' })
	await form.fire(field('environment'), 'change', { value: 'anders' })
	await form.flush()
	assert.doesNotMatch(form.textOf(form.find('schema-field-affectedApp')), /dossiq/)
	assert.equal(form.vm.values.affectedApp, '')
})
