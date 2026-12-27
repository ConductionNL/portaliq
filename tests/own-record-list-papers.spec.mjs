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
	documentsReadOnce,
	downloadPaper,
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

// Four contracts, three papers sources: the documents of each contract are
// read once (4 requests, not 12) and each folder keeps the rows it had
// (portaliq#5448, scenario "One documents read per contract").
const fourContracts = ['c-1', 'c-2', 'c-3', 'c-4'].map((owner) => ({
	owner,
	documents: [
		{ id: `${owner}-sla`, title: `SLA ${owner}`, group: 'SLA' },
		{ id: `${owner}-avg`, title: `Privacy ${owner}`, group: 'Privacy' },
		{ id: `${owner}-rap`, title: `Rapportage ${owner}`, group: 'Rapportages' },
	],
}))

/**
 * @param {Array<object>} documentsPerRow The answers the api gives.
 * @param {Array<string>} [failing] Rows whose read fails.
 * @return {{api: object, asked: Array<string>}} A counting api.
 */
function countingApi(documentsPerRow, failing = []) {
	const asked = []
	return {
		asked,
		api: {
			async fetchCollectionDocuments(collection, owner) {
				asked.push(`${collection.id}/${owner}`)
				if (failing.includes(owner)) {
					return null
				}
				return documentsPerRow.find((answer) => answer.owner === owner) || null
			},
		},
	}
}

const contracts = { id: 'clientContracts' }
const contractRows = fourContracts.map((answer) => ({ id: answer.owner }))
const groups = ['SLA', 'Privacy', 'Rapportages']

test('three papers sources read each of four contracts once and keep their rows', async () => {
	const { api, asked } = countingApi(fourContracts)
	const once = documentsReadOnce(api)
	const shared = []
	for (const group of groups) {
		shared.push(await readPapers({ api: once, collection: contracts, rows: contractRows, group }))
	}
	assert.equal(asked.length, 4)
	assert.deepEqual(asked, [
		'clientContracts/c-1',
		'clientContracts/c-2',
		'clientContracts/c-3',
		'clientContracts/c-4',
	])

	const apart = countingApi(fourContracts)
	const before = []
	for (const group of groups) {
		before.push(await readPapers({ api: apart.api, collection: contracts, rows: contractRows, group }))
	}
	assert.equal(apart.asked.length, 12)
	assert.deepEqual(shared, before)
	assert.deepEqual(
		shared[0].map((paper) => [paper.id, paper.paperOf]),
		[
			['c-1-sla', 'c-1'],
			['c-2-sla', 'c-2'],
			['c-3-sla', 'c-3'],
			['c-4-sla', 'c-4'],
		],
	)
})

test('the shared reads keep collections apart and a new load reads again', async () => {
	const { api, asked } = countingApi(fourContracts)
	const once = documentsReadOnce(api)
	await readPapers({ api: once, collection: contracts, rows: [{ id: 'c-1' }], group: 'SLA' })
	await readPapers({ api: once, collection: { id: 'clientOrders' }, rows: [{ id: 'c-1' }], group: 'SLA' })
	await readPapers({ api: documentsReadOnce(api), collection: contracts, rows: [{ id: 'c-1' }], group: 'SLA' })
	assert.deepEqual(asked, ['clientContracts/c-1', 'clientOrders/c-1', 'clientContracts/c-1'])
})

test('a contract whose documents cannot be read still fails every papers source', async () => {
	const { api, asked } = countingApi(fourContracts, ['c-3'])
	const once = documentsReadOnce(api)
	for (const group of groups) {
		assert.equal(
			await readPapers({ api: once, collection: contracts, rows: contractRows, group }),
			null,
		)
	}
	assert.deepEqual(asked, ['clientContracts/c-1', 'clientContracts/c-2', 'clientContracts/c-3'])

	const throwing = documentsReadOnce({
		async fetchCollectionDocuments() {
			throw new Error('offline')
		},
	})
	assert.equal(
		await readPapers({ api: throwing, collection: contracts, rows: contractRows, group: 'SLA' }),
		null,
	)
})

test('an api that cannot list documents is passed through as it is', () => {
	const api = { downloadCollectionDocument() {} }
	assert.equal(documentsReadOnce(api), api)
	assert.equal(documentsReadOnce(null), null)
})

test('a paper click downloads the paper through the contract it hangs on', async () => {
	const calls = []
	const api = {
		async downloadCollectionDocument(collection, owner, entry) {
			calls.push([collection, owner, entry])
		},
	}
	const sources = authoredSources([slaSource])
	const store = { 'pipelinq:clientContracts#SLA': papersOf(answers, 'SLA') }
	const [, row] = recordRows(sources, store, 'nl')
	const collections = {
		'pipelinq:clientContracts': { id: 'plain' },
		'pipelinq:clientContracts#SLA': contracts,
	}
	assert.equal(await downloadPaper({ api, collections, row }), true)
	assert.deepEqual(calls, [[contracts, 'contract-2', { id: 'f-4', title: 'SLA 2025' }]])

	assert.equal(await downloadPaper({ api, collections: {}, row }), false)
	assert.equal(await downloadPaper({ api: null, collections, row }), false)
	assert.equal(
		await downloadPaper({ api, collections, row: { key: 'pipelinq:clientContracts:x' } }),
		false,
	)
	assert.equal(calls.length, 1)
})

/**
 * Load the documents page widget with four contracts and the SLA, Privacy
 * and Rapportages sources, as Mijn Conduction draws "Alle documenten".
 *
 * @param {Array<string>} [failing] Contracts whose documents cannot be read.
 * @return {Promise<{self: object, asked: Array<string>, component: object}>} The loaded widget state and the document reads.
 */
async function loadDocumentsPage(failing = []) {
	const { loadSfc } = await import('./support/render-sfc.mjs')
	const component = await loadSfc('src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue')
	const { api, asked } = countingApi(fourContracts, failing)
	const mijn = {
		locale: 'nl',
		api: {
			...api,
			async fetchCollection() {
				return contractRows
			},
		},
		contributions: [{ app: 'pipelinq', collections: [contracts] }],
	}
	const self = { mijn, store: {}, collections: {}, loading: false, failed: false }
	self.signedIn = component.computed.signedIn.call(self)
	self.ownSources = authoredSources(
		groups.map((group) => ({ ...slaSource, documents: group, folder: group })),
		'nl',
	)
	await component.methods.load.call(self)
	return { self, asked, component }
}

test('the documents page reads each contract once and fills the three folders as before', async () => {
	const { self, asked } = await loadDocumentsPage()
	assert.equal(asked.length, 4, '4 requests, not 12')
	assert.equal(self.failed, false)
	assert.equal(self.loading, false)
	for (const group of groups) {
		assert.deepEqual(
			self.store[`pipelinq:clientContracts#${group}`],
			papersOf(fourContracts, group),
		)
	}
})

test('the documents page shows its failure state when one contract cannot be read', async () => {
	const { self } = await loadDocumentsPage(['c-2'])
	assert.equal(self.failed, true)
	assert.equal(self.loading, false)
})

test('a paper click on the documents page downloads through the owning contract', async () => {
	const { self, component } = await loadDocumentsPage()
	const calls = []
	self.mijn.api.downloadCollectionDocument = async (collection, owner, entry) => {
		calls.push([collection.id, owner, entry.id])
	}
	const row = recordRows(self.ownSources, self.store, 'nl').find(
		(candidate) => candidate.paper?.owner === 'c-3' && candidate.folder === 'Privacy',
	)
	await component.methods.download.call(self, row)
	assert.deepEqual(calls, [['clientContracts', 'c-3', 'c-3-avg']])
})
