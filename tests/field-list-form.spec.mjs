#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// field-list-form.spec.mjs: the gallery fields on every widget meta and the
// registry form built from a meta's fields (pages-on-shared-widget-gallery
// REQ-PGW-001, task 1).
//
// The control a field gets, the value round trip and the required check are
// plain functions, so every meta runs through them here without a browser.
// The template is read to check it draws exactly one control per field kind.
//
// Usage:
//   node --test tests/field-list-form.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import {
	controlOf,
	formLacksDestination,
	fromControlValue,
	missingRequired,
	selectOptions,
	selectValue,
	selectWrites,
	storedContent,
	toControlValue,
} from '../src/editor/fieldListForm.js'
import { metaProblems, metas } from '../src/site/widgets/index.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const FORM = readFileSync(join(ROOT, 'src/editor/FieldListForm.vue'), 'utf8')
const CONTROLS = ['text', 'number', 'checkbox', 'textarea', 'json', 'markdown']

test('every meta carries a gallery line and sample content of its own fields and sample props', () => {
	for (const [key, meta] of Object.entries(metas)) {
		assert.equal(typeof meta.description, 'string', key)
		assert.ok(meta.description.trim().length > 0, `${key}: description`)
		assert.ok(!meta.description.includes('—'), `${key}: no em-dash`)
		assert.ok(
			meta.sampleContent && typeof meta.sampleContent === 'object',
			`${key}: sampleContent`,
		)
		const names = new Set(meta.fields.map((field) => field.name))
		for (const name of Object.keys(meta.sampleContent)) {
			assert.ok(names.has(name) || /^sample[A-Z]/.test(name), `${key}: sampleContent.${name} is a field or a sample prop`)
		}
	}
})

test('the meta check refuses a missing description and a foreign sample key', () => {
	const meta = { ...metas.nlHeading, description: '', sampleContent: { nope: 1 } }
	const problems = metaProblems(meta, 'nlHeading')
	assert.ok(problems.includes('nlHeading: description is empty'))
	assert.ok(
		problems.includes('nlHeading: sampleContent.nope is not one of its fields'),
	)
})

test('every field of every meta gets exactly one known control', () => {
	let count = 0
	for (const [key, meta] of Object.entries(metas)) {
		for (const field of meta.fields) {
			const control = controlOf(field)
			assert.ok(CONTROLS.includes(control), `${key}.${field.name}: ${control}`)
			count += 1
		}
	}
	assert.ok(count > 200, `the metas hold ${count} fields`)
})

test('the template draws each control in one branch', () => {
	// checkbox in its own branch, markdown/textarea+json/input as one v-if chain
	assert.match(FORM, /v-if="isFormFieldList\(field\)"/)
	assert.match(FORM, /v-else-if="controlOf\(field\) === 'checkbox'"/)
	assert.match(FORM, /v-else-if="controlOf\(field\) === 'markdown'"/)
	assert.match(FORM, /v-if="controlOf\(field\) === 'select'"/)
	assert.match(
		FORM,
		/controlOf\(field\) === 'textarea'\s*\|\|\s*controlOf\(field\) === 'json'/,
	)
	assert.match(
		FORM,
		/:type="controlOf\(field\) === 'number' \? 'number' : 'text'"/,
	)
	assert.match(FORM, /emits: \['update:content'\]/)
	assert.match(FORM, /validate\(\) \{/)
})

test('every sample value survives the control round trip', () => {
	for (const [key, meta] of Object.entries(metas)) {
		for (const field of meta.fields) {
			if (!(field.name in meta.sampleContent)) {
				continue
			}
			const value = meta.sampleContent[field.name]
			const shown = toControlValue(field, value)
			const back = fromControlValue(field, shown)
			assert.ok(!('error' in back), `${key}.${field.name}`)
			if (field.kind === 'string' || field.kind === 'text') {
				assert.equal(back.value, value === '' ? undefined : String(value))
			} else {
				assert.deepEqual(back.value, value, `${key}.${field.name}`)
			}
		}
	}
})

test('a typed value is stored as its kind, an empty one not at all', () => {
	assert.deepEqual(fromControlValue({ kind: 'number' }, '3'), { value: 3 })
	assert.deepEqual(fromControlValue({ kind: 'number' }, 'drie'), {
		error: 'not-a-number',
	})
	assert.deepEqual(fromControlValue({ kind: 'json' }, '[1]'), { value: [1] })
	assert.deepEqual(fromControlValue({ kind: 'json' }, '[1'), { error: 'not-json' })
	assert.deepEqual(fromControlValue({ kind: 'string' }, '  '), {
		value: undefined,
	})
	assert.deepEqual(fromControlValue({ kind: 'boolean' }, false), { value: false })
	assert.deepEqual(storedContent({ a: 1, b: undefined }), { a: 1 })
})

test('validate names the required fields left empty, and only those', () => {
	const { fields } = metas.nlLink
	assert.deepEqual(missingRequired(fields, {}), ['label', 'href'])
	assert.deepEqual(missingRequired(fields, { label: 'Contact', href: ' ' }), [
		'href',
	])
	assert.deepEqual(
		missingRequired(fields, { label: 'Contact', href: '/contact' }),
		[],
	)
	assert.deepEqual(missingRequired(metas.nlSeparator.fields, {}), [])
})

test('a form widget needs a bound form or fields of its own', () => {
	assert.equal(formLacksDestination('form', {}), true)
	assert.equal(formLacksDestination('form', { title: 'T', fields: [] }), true)
	assert.equal(formLacksDestination('form', { formId: ' ' }), true)
	assert.equal(formLacksDestination('form', { formId: 'f-1' }), false)
	assert.equal(formLacksDestination('form', { fields: [{ id: 'name' }] }), false)
	assert.equal(formLacksDestination('nlHeading', {}), false, 'only a form sends')
})

test('every sample content passes its own required check', () => {
	for (const [key, meta] of Object.entries(metas)) {
		const missing = missingRequired(meta.fields, meta.sampleContent)
		// A media widget's sample has no file of its own: its address stays empty.
		const allowed = ['src', 'videoId']
		assert.deepEqual(
			missing.filter((name) => !allowed.includes(name)),
			[],
			key,
		)
	}
})

test('a select field offers what the host loaded and writes its paired props', () => {
	const choices = {
		blocks: [{ id: 'b1', title: 'Openingstijden' }],
		recordLists: [{ app: 'decidiq', id: 'votes', label: 'Stemmingen' }],
		reportCaseTypes: [
			{
				id: 'ct1',
				app: 'dossiq',
				label: 'Melding',
				register: 'r',
				schema: 's',
			},
		],
	}
	const block = { name: 'block', kind: 'block' }
	const list = { name: 'list', kind: 'recordList' }
	const caseType = { name: 'caseType', kind: 'reportCaseType' }
	assert.equal(controlOf(block), 'select')
	assert.deepEqual(selectOptions(block, choices), [
		{ value: 'b1', label: 'Openingstijden' },
	])
	assert.deepEqual(selectOptions(list, choices), [
		{ value: 'decidiq/votes', label: 'Stemmingen (decidiq)' },
	])
	assert.deepEqual(selectWrites(list, choices, 'decidiq/votes'), {
		app: 'decidiq',
		list: 'votes',
	})
	assert.equal(
		selectValue(list, { app: 'decidiq', list: 'votes' }),
		'decidiq/votes',
	)
	assert.deepEqual(selectWrites(caseType, choices, 'ct1'), {
		caseType: 'ct1',
		register: 'r',
		schema: 's',
	})
	assert.equal(selectValue(caseType, { caseType: 'ct1' }), 'ct1')
	assert.deepEqual(selectWrites(block, choices, ''), { block: undefined })
	assert.deepEqual(selectOptions({ kind: 'string' }, choices), [])
})
