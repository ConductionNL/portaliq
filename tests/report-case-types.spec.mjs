#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// report-case-types.spec.mjs: the case types the page editor offers a report
// block, read from the contributions answer, and the props a choice sets
// (REQ-RWA-008).
//
// Usage:
//   node --test tests/report-case-types.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { reportCaseTypeChoice, reportCaseTypesFrom } from '../src/editor/reportCaseTypes.js'

test('the case types that name an id, in answer order, with their app', () => {
	assert.deepEqual(reportCaseTypesFrom(null), [])
	assert.deepEqual(reportCaseTypesFrom({ contributions: 'x' }), [])
	assert.deepEqual(
		reportCaseTypesFrom({
			contributions: [
				null,
				{ app: 'pipelinq', reportCaseTypes: 'x' },
				{
					app: 'dossiq',
					reportCaseTypes: [
						{ id: 'ct-1', label: 'Melding van een vermoeden van een misstand', register: '7', schema: '12' },
						{ id: 'ct-2' },
						{ label: 'no id' },
						null,
					],
				},
			],
		}),
		[
			{ app: 'dossiq', id: 'ct-1', label: 'Melding van een vermoeden van een misstand', register: '7', schema: '12' },
			{ app: 'dossiq', id: 'ct-2', label: 'ct-2', register: '', schema: '' },
		],
	)
})

test('a case type an app contributes for several audiences is offered once', () => {
	const melding = { id: 'ct-1', label: 'Melding', register: '27', schema: '42' }
	assert.deepEqual(
		reportCaseTypesFrom({
			contributions: [
				{ app: 'dossiq', reportCaseTypes: [melding] },
				{ app: 'dossiq', reportCaseTypes: [melding] },
				{ app: 'other', reportCaseTypes: [melding] },
			],
		}),
		[
			{ app: 'dossiq', ...melding },
			{ app: 'other', ...melding },
		],
	)
})

test('a choice sets the case type with its register and schema; an unknown one clears all three', () => {
	const offered = [
		{ app: 'dossiq', id: 'ct-1', label: 'Melding', register: '7', schema: '12' },
		{ app: 'dossiq', id: 'ct-2', label: 'Ander', register: '', schema: '' },
	]
	assert.deepEqual(reportCaseTypeChoice(offered, 'ct-1'), { caseType: 'ct-1', register: '7', schema: '12' })
	assert.deepEqual(reportCaseTypeChoice(offered, 'ct-2'), { caseType: 'ct-2', register: undefined, schema: undefined })
	assert.deepEqual(reportCaseTypeChoice(offered, ''), { caseType: undefined, register: undefined, schema: undefined })
	assert.deepEqual(reportCaseTypeChoice(null, 'ct-1'), { caseType: undefined, register: undefined, schema: undefined })
})

test('the report block asks for its case type with the picker', () => {
	const catalogue = readFileSync(new URL('../src/lib/pageWidgetCatalogue.js', import.meta.url), 'utf8')
	assert.match(catalogue, /report: \{ caseType: 'reportCaseType' \}/)
	const editor = readFileSync(new URL('../src/editor/PageGridEditor.vue', import.meta.url), 'utf8')
	assert.match(editor, /reportCaseTypes: this\.reportCaseTypes/)
	const rules = readFileSync(new URL('../src/editor/fieldListForm.js', import.meta.url), 'utf8')
	assert.match(rules, /reportCaseType: 'select'/)
	assert.match(rules, /reportCaseTypeChoice\(/)
})
