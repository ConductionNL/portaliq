#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// own-papers.spec.mjs: the own-papers card (own-papers-widget). It draws the
// papers of the visitor's own records in one collection as the documents
// block a page draws with eachRecord and together, only for a collection that
// declares documents, and mijn-commonground places it in the invoices aside as
// board commonground/PtInvoices draws 'Documenten'.
//
// Usage:
//   node --test tests/own-papers.spec.mjs
//
// @spec openspec/changes/own-papers-widget/specs/site-look/spec.md#requirement-a-cms-page-may-show-the-papers-of-the-visitors-own-records-in-one-card

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { asideNotesFor } from '../src/site/components/mijn/blockNotes.js'
import { metas, SIGNED_IN_WIDGETS } from '../src/site/widgets/index.js'
import {
	headingIn,
	listsPapers,
	papersBlock,
} from '../src/site/widgets/nlOwnPapers/papers.js'
import { loadSfc, renderComponent, renderSfc } from './support/render-sfc.mjs'

function site(name) {
	return JSON.parse(
		readFileSync(
			new URL(`../lib/Settings/sites/${name}.json`, import.meta.url),
			'utf8',
		),
	).portal
}

test('the card draws one documents block over every own record', () => {
	assert.deepEqual(
		papersBlock({
			collection: 'clientContracts',
			label: ' Documenten ',
			groupBy: 'group',
			empty: 'Nog geen papieren.',
		}),
		{
			type: 'documents',
			collection: 'clientContracts',
			eachRecord: true,
			together: true,
			label: 'Documenten',
			groupBy: 'group',
			emptyLabel: 'Nog geen papieren.',
		},
	)
	// Without a heading the collection's own documents label stays.
	const bare = papersBlock({ collection: 'clientContracts' })
	assert.equal(Object.hasOwn(bare, 'label'), false)
	assert.equal(Object.hasOwn(bare, 'groupBy'), false)
	assert.equal(Object.hasOwn(bare, 'emptyLabel'), false)
	assert.equal(papersBlock(null).collection, '')
})

test('the heading reads in the page language, else none', () => {
	const labels = { en: 'Documents' }
	assert.equal(headingIn(labels, 'en'), 'Documents')
	assert.equal(headingIn(labels, 'en-GB'), 'Documents')
	assert.equal(headingIn(labels, 'nl'), '')
	assert.equal(headingIn(null, ''), '')
})

test('only a collection that declares documents lists papers', () => {
	assert.equal(
		listsPapers({ id: 'clientContracts', documents: { label: 'Documenten' } }),
		true,
	)
	assert.equal(listsPapers({ id: 'salesInvoices' }), false)
	assert.equal(listsPapers({ documents: ['x'] }), false)
	assert.equal(listsPapers({ documents: 'yes' }), false)
	assert.equal(listsPapers(null), false)
})

test('the card is a signed-in widget the editor can describe', () => {
	assert.ok(SIGNED_IN_WIDGETS.includes('nlOwnPapers'))
	assert.equal(metas.nlOwnPapers.scope, 'signedIn')
	assert.equal(metas.nlOwnPapers.group, 'mijn')
})

test('signed out the card shows a sign-in prompt and no papers', async () => {
	const html = await renderSfc('src/site/widgets/nlOwnPapers/NlOwnPapers.vue', {
		app: 'pipelinq',
		collection: 'clientContracts',
		label: 'Documenten',
		mijn: null,
	})
	assert.match(html, /data-testid="mijn-sign-in-prompt"/)
	assert.doesNotMatch(html, /mijn-documents-block/)
})

test('signed in on a collection without documents the card draws nothing', async () => {
	const mijn = {
		api: {
			async fetchCollection() {
				return []
			},
		},
		contributions: [
			{ app: 'pipelinq', collections: [{ id: 'clientContracts' }] },
		],
		locale: 'nl',
	}
	const html = await renderSfc('src/site/widgets/nlOwnPapers/NlOwnPapers.vue', {
		app: 'pipelinq',
		collection: 'clientContracts',
		mijn,
	})
	assert.doesNotMatch(html, /mijn-sign-in-prompt/)
	assert.doesNotMatch(html, /mijn-documents-block/)
	assert.doesNotMatch(html, /nl-own-papers-failed/)
})

test('signed in on a collection that declares documents the card draws the documents block', async () => {
	const card = await loadSfc('src/site/widgets/nlOwnPapers/NlOwnPapers.vue')
	// The rows are read in mounted(), which a server render never runs, so the
	// component is rendered with the one own record the read would have given.
	const withRow = {
		...card,
		data: () => ({ rows: [{ id: 'c-1' }], loading: false, failed: false }),
	}
	const mijn = {
		api: {
			async fetchCollection() {
				return []
			},
		},
		contributions: [
			{
				app: 'pipelinq',
				collections: [
					{ id: 'clientContracts', documents: { label: 'Documenten' } },
				],
			},
		],
		locale: 'nl',
	}
	const html = await renderComponent(withRow, {
		app: 'pipelinq',
		collection: 'clientContracts',
		label: 'Documenten',
		mijn,
	})
	assert.match(html, /data-testid="mijn-documents-block"/)
	assert.doesNotMatch(html, /mijn-sign-in-prompt/)
	assert.doesNotMatch(html, /nl-own-papers-failed/)
})

test("mijn-commonground puts the contract's papers between the contract and the billing address", () => {
	const where = {
		app: 'shillinq',
		blocks: [{ type: 'collection', collection: 'salesInvoices' }],
	}
	for (const locale of ['nl', 'en']) {
		const notes = asideNotesFor(
			site('mijn-commonground').blockNotes,
			where,
			locale,
		)
		const keys = notes.map((note) =>
			note.display === 'widget' ? note.widgets?.[0]?.widgetKey : note.title,
		)
		const papers = keys.indexOf('nlOwnPapers')
		assert.ok(papers > 0, `${locale}: no papers card in the invoices aside`)
		const papersNote = notes[papers]
		assert.deepEqual(
			[
				papersNote.widgets[0].props.app,
				papersNote.widgets[0].props.collection,
			],
			['pipelinq', 'clientContracts'],
		)
		assert.equal(papersNote.widgets[0].props.label, 'Documenten')
		assert.equal(papersNote.widgets[0].props.labels.en, 'Documents')
		// The board's order: Je contract, Documenten, Factuuradres.
		const contract = locale === 'en' ? 'Your contract' : 'Je contract'
		const billing = locale === 'en' ? 'Billing address' : 'Factuuradres'
		assert.equal(keys[papers - 1], contract)
		assert.equal(keys[papers + 1], billing)
	}
})
