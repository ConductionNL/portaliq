// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtDocuments GROOTTE: a source of the own-record list may
// name a size; the table draws the column only when a row has one.
//
// @spec openspec/changes/documents-size-column/specs/client-documents-overview/spec.md

import assert from 'node:assert/strict'
import { test } from 'node:test'
import strings from '../src/site/components/mijn/strings.js'
import {
	authoredSources,
	formatSize,
	hasSizes,
	recordRows,
} from '../src/site/widgets/nlOwnRecordList/records.js'

const source = {
	app: 'pipelinq',
	collection: 'files',
	title: 'name',
	size: 'bytes',
	statuses: {},
}

test('bytes read as KB, MB or GB with one decimal in the page language', () => {
	assert.equal(formatSize(1258291, 'nl').replace(/\s/gu, ' '), '1,2 MB')
	assert.equal(formatSize(1258291, 'en').replace(/\s/gu, ' '), '1.2 MB')
	assert.equal(formatSize(2048, 'nl').replace(/\s/gu, ' '), '2 KB')
	assert.equal(formatSize(512, 'nl').replace(/\s/gu, ' '), '512 B')
	assert.equal(formatSize(3 * 1024 ** 3, 'en').replace(/\s/gu, ' '), '3 GB')
})

test('words stay as they are and nothing reads as empty', () => {
	assert.equal(formatSize('ongeveer 1 MB', 'nl'), 'ongeveer 1 MB')
	assert.equal(formatSize('', 'nl'), '')
	assert.equal(formatSize(null, 'nl'), '')
	assert.equal(formatSize(undefined, 'nl'), '')
	assert.equal(formatSize(-4, 'nl'), '')
})

test('a source keeps its size field and each row writes its size', () => {
	const [kept] = authoredSources([source], 'nl')
	assert.equal(kept.size, 'bytes')
	const rows = recordRows(
		[kept],
		{
			'pipelinq:files': [
				{ id: 'f-1', name: 'Plan', bytes: 1258291 },
				{ id: 'f-2', name: 'Notitie' },
			],
		},
		'nl',
	)
	assert.deepEqual(
		rows.map((row) => [row.title, row.size.replace(/\s/gu, ' ')]),
		[
			['Plan', '1,2 MB'],
			['Notitie', ''],
		],
	)
})

test('the size column shows only when a row has a size', () => {
	assert.equal(hasSizes([{ size: '' }, { size: '1 MB' }]), true)
	assert.equal(hasSizes([{ size: '' }]), false)
	assert.equal(hasSizes([]), false)
})

test('the column heading is worded in every language', () => {
	for (const [language, words] of Object.entries(strings)) {
		if (words && typeof words === 'object' && 'Amount' in words) {
			assert.ok(words.Size, `${language} words Size`)
		}
	}
})
