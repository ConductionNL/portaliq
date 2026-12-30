// SPDX-License-Identifier: EUPL-1.2
// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
//
// A link list whose link counts a group of papers (the Mappen folders SLA,
// Privacy and Rapportages) reads them through the once-per-row papers reader,
// and shows no number when that read fails (REQ-CDO-007).
//
// Usage:
//   node --test tests/link-list-paper-counts.spec.mjs
//
// @spec openspec/changes/folder-paper-counts/specs/client-documents-overview/spec.md#requirement-each-folder-counts-its-documents-req-cdo-007

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	linkCount,
	linkCountSources,
} from '../src/site/widgets/nlLinkList/sideMenu.js'
import { loadSfc } from './support/render-sfc.mjs'

const list = await loadSfc('src/site/widgets/nlLinkList/NlLinkList.vue', {
	'@utrecht/link-list-css/dist/index.css': '',
})

const contracts = { id: 'clientContracts' }
const privacyLink = {
	label: 'Privacy',
	count: { app: 'pipelinq', collection: 'clientContracts', documents: 'Privacy' },
}

/**
 * A stand-in for the mounted list: its data, with the methods it calls on itself.
 *
 * @param {object} api The portal api the shell hands down.
 * @param {Array} links The list's links.
 * @return {object} The stand-in `this`.
 */
function mounted(api, links = [privacyLink]) {
	const vm = {
		mijn: {
			api,
			contributions: [{ app: 'pipelinq', collections: [contracts] }],
		},
		links,
		countStore: {},
		countLoad: 0,
		paperApi: null,
	}
	for (const name of [
		'loadCounts',
		'startCountLoad',
		'readCount',
		'readPaperCount',
	]) {
		vm[name] = list.methods[name].bind(vm)
	}
	return vm
}

/**
 * The number the link would show once the counts are loaded.
 *
 * @param {object} vm The stand-in list.
 * @param {object} link The link.
 * @return {number|null} The count.
 */
function shown(vm, link = privacyLink) {
	return linkCount(linkCountSources(link), vm.countStore)
}

test('a papers source counts the papers of its group, reading each row once', async () => {
	const reads = []
	const vm = mounted({
		fetchCollection: async () => [{ id: 'c-1' }, { id: 'c-2' }],
		fetchCollectionDocuments: async (collection, owner) => {
			reads.push(owner)
			return {
				documents:
					owner === 'c-1'
						? [
								{ id: 'p-1', title: 'DPA', group: 'Privacy' },
								{ id: 'p-2', title: 'SLA 2026', group: 'SLA' },
								{ id: 'p-3', title: 'Addendum', group: 'Privacy' },
							]
						: [],
			}
		},
	})

	await vm.loadCounts()

	assert.equal(shown(vm), 2, 'only the Privacy papers count')
	assert.deepEqual(
		reads,
		['c-1', 'c-2'],
		'the documents of each row were read once',
	)
})

test('two folders on the same rows share one document read per row', async () => {
	const reads = []
	const slaLink = {
		label: 'SLA',
		count: { app: 'pipelinq', collection: 'clientContracts', documents: 'SLA' },
	}
	const vm = mounted(
		{
			fetchCollection: async () => [{ id: 'c-1' }],
			fetchCollectionDocuments: async (collection, owner) => {
				reads.push(owner)
				return {
					documents: [
						{ id: 'p-1', group: 'Privacy' },
						{ id: 'p-2', group: 'SLA' },
					],
				}
			},
		},
		[privacyLink, slaLink],
	)

	await vm.loadCounts()

	assert.equal(shown(vm, privacyLink), 1)
	assert.equal(shown(vm, slaLink), 1)
	assert.deepEqual(reads, ['c-1'], 'the second folder reuses the first read')
})

test('a failed papers read shows no number', async () => {
	const vm = mounted({
		fetchCollection: async () => [{ id: 'c-1' }],
		fetchCollectionDocuments: async () => {
			throw new Error('the documents could not be listed')
		},
	})

	await vm.loadCounts()

	assert.equal(shown(vm), null)
})

test('an api that cannot list documents shows no number', async () => {
	const vm = mounted({ fetchCollection: async () => [{ id: 'c-1' }] })

	await vm.loadCounts()

	assert.equal(shown(vm), null)
})

test('a new count load starts a fresh papers reader, so a failed read is not kept', async () => {
	let fail = true
	const vm = mounted({
		fetchCollection: async () => [{ id: 'c-1' }],
		fetchCollectionDocuments: async () =>
			fail ? null : { documents: [{ id: 'p-1', group: 'Privacy' }] },
	})

	await vm.loadCounts()
	assert.equal(shown(vm), null)

	fail = false
	await vm.loadCounts()
	assert.equal(shown(vm), 1, 'the second load asked the api again')
})

test('startCountLoad moves the load number on and drops the papers reader', () => {
	const vm = mounted({})
	vm.paperApi = { stale: true }

	assert.equal(vm.startCountLoad(), 1)
	assert.equal(vm.paperApi, null)
	assert.equal(vm.startCountLoad(), 2)
})
