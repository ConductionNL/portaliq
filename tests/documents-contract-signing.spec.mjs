/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Mijn Conduction lists the papers waiting for the client's signature in its
 * documents: filinq's `signerSigningRequests`, contributed to the client
 * audience by ConductionNL/filinq#3303, sit in the "Te tekenen" card of
 * /documenten/contracten beside the quotes, and in the Contracten folder of the
 * "all documents" table on /documenten in Dutch and English. A pending request
 * reads as new with its sign-before date and links to filinq's page, where the
 * row offers the `sign` action (board conduction/PtDocuments,
 * client-support-contract REQ-CSP-006, design.md Q3). mijn-commonground's
 * "Je contract" block does the same (tests/contract-signing-block.spec.mjs).
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-the-contract-as-one-whole-req-csp-006
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import {
	authoredSources,
	recordRows,
} from '../src/site/widgets/nlOwnRecordList/records.js'

const site = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
		'utf8',
	),
)

function widget (id) {
	for (const page of site.pages || []) {
		const found = (page.body?.widgets || []).find((item) => item.id === id)
		if (found) {
			return { page, widget: found }
		}
	}
	return {}
}

function signingSource (list) {
	return list.props.sources.find(
		(source) => source.collection === 'signerSigningRequests',
	)
}

const STORE = {
	'filinq:signerSigningRequests': [
		{
			id: 's1',
			documentName: 'Verwerkersovereenkomst 2027',
			status: 'PENDING',
			deadline: '2027-01-15',
		},
		{
			id: 's2',
			documentName: 'Verwerkersovereenkomst 2026',
			status: 'COMPLETED',
		},
		{ id: 's3', documentName: 'Concept', status: 'DRAFT' },
	],
}

const LISTS = [
	['mc-docs-contracten-quotes', '/documenten/contracten', 'nl'],
	['mc-docs-contracten-en-quotes', '/documenten/contracten', 'en'],
	['mc-docs-all', '/documenten', 'nl'],
	['mc-docs-en-all', '/documenten', 'en'],
]

for (const [id, route, locale] of LISTS) {
	test(`${id} on ${route} (${locale}) lists filinq's signing requests`, () => {
		const { page, widget: list } = widget(id)
		assert.ok(list, `${id} exists`)
		assert.equal(page.route, route)
		assert.equal(page.locale, locale)
		const source = signingSource(list)
		assert.ok(source, 'it reads filinq signerSigningRequests')
		assert.equal(source.app, 'filinq')
		assert.equal(source.title, 'documentName')
		assert.equal(source.until, 'deadline')
		assert.equal(source.href, '/mijn/filinq/signerSigningRequests')
	})
}

for (const [id, , locale] of LISTS.filter(([, , loc]) => loc === 'nl')) {
	test(`${id}: a pending request reads as new with its sign-before date and links to where it is signed`, () => {
		const { widget: list } = widget(id)
		const rows = recordRows(
			authoredSources([signingSource(list)], locale),
			STORE,
			locale,
		)
		const pending = rows.find((row) => row.title === 'Verwerkersovereenkomst 2027')
		assert.ok(pending, 'the pending request is listed')
		assert.match(pending.status, /^Nieuw, teken voor .*2027$/)
		assert.equal(pending.route, '/mijn/filinq/signerSigningRequests')
		assert.ok(pending.href.length > 0, 'the row is a link')

		const signed = rows.find((row) => row.title === 'Verwerkersovereenkomst 2026')
		assert.equal(signed.status, 'Getekend')

		const draft = rows.find((row) => row.title === 'Concept')
		assert.equal(draft.status, '', 'a back-office state shows no raw code')
	})
}

test('the English documents page reads the request in English', () => {
	const { widget: list } = widget('mc-docs-en-all')
	const [en] = authoredSources([signingSource(list)], 'en')
	assert.equal(en.statuses.PENDING, 'New, sign before {until}')
	assert.equal(en.folder, 'Contracts')
})

test('the quotes stay in the "Te tekenen" card beside the signing requests, in Dutch and English', () => {
	for (const id of ['mc-docs-contracten-quotes', 'mc-docs-contracten-en-quotes']) {
		const { widget: list } = widget(id)
		assert.deepEqual(
			list.props.sources.map((source) => `${source.app}:${source.collection}`),
			['pipelinq:myQuotes', 'filinq:signerSigningRequests'],
		)
	}
})

test("filinq's page is in the documents menu, so its link opens a page the portal renders", () => {
	const documents = site.portal.residentMenu.groups.find((group) =>
		group.items.includes('pipelinq:quotes'),
	)
	assert.ok(documents.items.includes('filinq:signerSigningRequests'))
})
