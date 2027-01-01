/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The contract block of mijn-commonground lists the papers waiting for the
 * client's signature: filinq's `signerSigningRequests`, contributed to the
 * client audience by ConductionNL/filinq#3303. A pending request reads as new
 * with its sign-before date and links to filinq's page, where the row offers
 * the `sign` action (board commonground/PtInvoices "versie 2027 klaar om te
 * tekenen", client-support-contract REQ-CSP-006, design.md Q3).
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
		new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
		'utf8',
	),
)

const contractNote = site.portal.blockNotes.find(
	(note) => note.title === 'Je contract',
)

const signingList = (contractNote?.widget || []).find(
	(widget) =>
		widget.widgetKey === 'nlOwnRecordList'
		&& widget.props.sources.some(
			(source) => source.collection === 'signerSigningRequests',
		),
)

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

test('the contract block places the signing requests filinq gives the client', () => {
	assert.ok(contractNote, 'the "Je contract" block exists')
	assert.ok(signingList, 'it lists filinq signerSigningRequests')
	const [source] = signingList.props.sources
	assert.equal(source.app, 'filinq')
	assert.equal(source.title, 'documentName')
	assert.equal(source.status, 'status')
	assert.equal(source.href, '/mijn/filinq/signerSigningRequests')
})

test('a pending request reads as new with its sign-before date and links to where it is signed', () => {
	const rows = recordRows(
		authoredSources(signingList.props.sources, 'nl'),
		STORE,
		'nl',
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

test('the block reads the same in English', () => {
	const [en] = authoredSources(signingList.props.sources, 'en')
	assert.equal(en.statuses.PENDING, 'New, sign before {until}')
	assert.equal(en.folder, 'Contracts')
	assert.equal(signingList.props.labels.en, 'To sign')
})

test("only filinq's rows for the signed-in signer are read: no other collection", () => {
	assert.deepEqual(
		signingList.props.sources.map(
			(source) => `${source.app}:${source.collection}`,
		),
		['filinq:signerSigningRequests'],
	)
	assert.deepEqual(
		recordRows(authoredSources(signingList.props.sources, 'nl'), {}, 'nl'),
		[],
		'nothing the store does not hold is listed',
	)
})

// Mijn Conduction shows the same papers to sign in its overview's side column,
// right under "Je contract" (board conduction/PtHomeMkb).
const conduction = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
		'utf8',
	),
)

test('Mijn Conduction lists the papers to sign right under "Je contract"', () => {
	const aside = conduction.portal.overview.filter((section) => section.place === 'aside')
	const contractAt = aside.findIndex((section) => section.widget?.props?.label === 'Je contract')
	assert.ok(contractAt >= 0, 'the "Je contract" block exists')
	const next = aside[contractAt + 1]
	assert.equal(next?.widget?.widgetKey, 'nlOwnRecordList')
	assert.deepEqual(next.widget.props, signingList.props, 'the same list as mijn-commonground')

	const rows = recordRows(authoredSources(next.widget.props.sources, 'nl'), STORE, 'nl')
	const pending = rows.find((row) => row.title === 'Verwerkersovereenkomst 2027')
	assert.match(pending.status, /^Nieuw, teken voor .*2027$/)
	assert.equal(pending.route, '/mijn/filinq/signerSigningRequests')
})
