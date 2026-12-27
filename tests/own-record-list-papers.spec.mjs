// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The SLA, Privacy and Rapportages folders of the documents page read the
// papers pipelinq lists on each of the client's own contracts
// (client-documents-overview task 4).
//
// @spec openspec/changes/archive/2026-12-27-client-documents-overview/tasks.md#task-4

import assert from 'node:assert/strict'
import test from 'node:test'
import {
	authoredSources,
	papersOf,
	readPapers,
	recordCount,
	recordRows,
	sourceKey,
} from '../src/site/widgets/nlOwnRecordList/records.js'

const answers = [
	{
		owner: 'contract-1',
		documents: [
			{ id: 'f-1', title: 'SLA 2026', group: 'SLA', date: '2026-02-01' },
			{
				id: 'f-2',
				title: 'Verwerkersovereenkomst',
				group: 'Privacy',
				date: '2026-01-15',
			},
			{
				id: 'f-3',
				title: 'Maandrapportage november',
				group: 'Rapportages',
				date: '2026-12-01',
			},
		],
	},
	{
		owner: 'contract-2',
		documents: [
			{ id: 'f-4', title: 'SLA 2025', group: 'SLA', date: '2025-02-01' },
		],
	},
]

const slaSource = {
	app: 'pipelinq',
	collection: 'clientContracts',
	documents: 'SLA',
	folder: 'SLA',
	kind: 'PDF',
	title: 'title',
	date: 'date',
	href: '/mijn/pipelinq/clientContracts',
}

test('papersOf keeps one group and marks the contract each paper hangs on', () => {
	const papers = papersOf(answers, 'SLA')
	assert.deepEqual(
		papers.map((paper) => [paper.id, paper.paperOf]),
		[
			['f-1', 'contract-1'],
			['f-4', 'contract-2'],
		],
	)
	assert.deepEqual(
		papersOf(answers, 'Privacy').map((paper) => paper.id),
		['f-2'],
	)
	assert.deepEqual(papersOf(null, 'SLA'), [])
	assert.deepEqual(
		papersOf(
			[{ owner: 'c', documents: [{ title: 'no id', group: 'SLA' }] }],
			'SLA',
		),
		[],
	)
})

test('a papers source is kept apart from the rows of the same collection', () => {
	const [source] = authoredSources([slaSource])
	assert.equal(source.documents, 'SLA')
	assert.equal(sourceKey(source), 'pipelinq:clientContracts#SLA')
	assert.equal(
		sourceKey({ app: 'pipelinq', collection: 'clientContracts', documents: '' }),
		'pipelinq:clientContracts',
	)
})

test('the SLA folder lists each contract SLA, newest first, opened as a paper and not as a link', () => {
	const sources = authoredSources([slaSource])
	const store = { 'pipelinq:clientContracts#SLA': papersOf(answers, 'SLA') }
	const rows = recordRows(sources, store, 'nl')
	assert.deepEqual(
		rows.map((row) => row.title),
		['SLA 2026', 'SLA 2025'],
	)
	assert.equal(rows[0].folder, 'SLA')
	assert.equal(rows[0].kind, 'PDF')
	assert.equal(rows[0].href, '')
	assert.deepEqual(rows[0].paper, {
		owner: 'contract-1',
		entry: { id: 'f-1', title: 'SLA 2026' },
	})
	assert.notEqual(rows[0].key, rows[1].key)
	assert.equal(recordCount(sources, store), 2)
})

test('a plain source still links its rows and carries no paper', () => {
	const sources = authoredSources([{ ...slaSource, documents: '' }])
	const rows = recordRows(
		sources,
		{ 'pipelinq:clientContracts': [{ id: 'contract-1', title: 'Contract' }] },
		'nl',
	)
	assert.equal(rows[0].href, '/mijn/pipelinq/clientContracts')
	assert.equal(rows[0].paper, undefined)
})

test('readPapers reads each row once and fails as a whole when one read fails', async () => {
	const asked = []
	const api = {
		async fetchCollectionDocuments(collection, owner) {
			asked.push(owner)
			return answers.find((answer) => answer.owner === owner) || null
		},
	}
	const rows = [{ id: 'contract-1' }, { id: 'contract-2' }]
	const papers = await readPapers({
		api,
		collection: { id: 'clientContracts' },
		rows,
		group: 'SLA',
	})
	assert.deepEqual(asked, ['contract-1', 'contract-2'])
	assert.deepEqual(
		papers.map((paper) => paper.id),
		['f-1', 'f-4'],
	)
	assert.equal(
		await readPapers({
			api,
			collection: {},
			rows: [{ id: 'contract-9' }],
			group: 'SLA',
		}),
		null,
	)
	assert.equal(
		await readPapers({ api: null, collection: {}, rows, group: 'SLA' }),
		null,
	)
	assert.equal(
		await readPapers({ api, collection: {}, rows: null, group: 'SLA' }),
		null,
	)
})
