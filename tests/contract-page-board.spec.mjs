// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtContractSign: a contract opens with its head, "In het
// kort" and "Wie tekent". The own-facts widget writes each signer's state
// in words; mijn-conduction declares the head and the facts as configuration.
//
// @spec openspec/changes/contract-page-board/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	asideNotesFor,
	noteForRecord,
} from '../src/site/components/mijn/blockNotes.js'
import { authoredFacts, listItems } from '../src/site/widgets/nlOwnFacts/facts.js'

const portal = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
		'utf8',
	),
).portal

const signers = [
	{ name: 'Jan de Vries', state: 'signed' },
	{ name: 'Ruben van der Linde', state: 'waiting' },
	{ name: '', state: 'waiting' },
]

const whoSigns = {
	field: 'signers',
	itemLabel: 'name',
	itemState: 'state',
	valueLabels: { signed: 'Getekend', waiting: 'Wacht op handtekening' },
}

test('each signer is a row with the words of their state', () => {
	const [fact] = authoredFacts([whoSigns], 'nl')
	const rows = listItems(signers, fact, 'nl').filter(Boolean)
	assert.deepEqual(
		rows.map((row) => [row.label, row.value]),
		[
			['Jan de Vries', 'Getekend'],
			['Ruben van der Linde', 'Wacht op handtekening'],
		],
	)
})

test('a state without words is written as it is', () => {
	const [fact] = authoredFacts([{ ...whoSigns, valueLabels: {} }], 'nl')
	const [row] = listItems([{ name: 'Jan', state: 'signed' }], fact, 'nl')
	assert.equal(row.value, 'signed')
})

test('a list without a state keeps its count and amount rows', () => {
	const [fact] = authoredFacts(
		[{ field: 'lines', itemLabel: 'd', itemCount: 'q', itemAmount: 'a' }],
		'nl',
	)
	const [row] = listItems([{ d: 'Licenties', q: 2, a: 3 }], fact, 'nl')
	assert.match(row.value.replace(/\s/gu, ' '), /^2 × € 3,00 = € 6,00$/u)
})

test('the contract head names its trail and its moment', () => {
	const head = portal.recordHeads.find(
		(entry) => entry.collection === 'clientContracts',
	)
	assert.deepEqual(
		head.trail.map((step) => step.route),
		['/documenten', '/documenten/contracten'],
	)
	assert.equal(head.trailCurrent, '{contractNumber}')
	assert.deepEqual(head.moments, ['preparedAt'])
})

test('"In het kort" words the terms in the board order, in both languages', () => {
	const note = portal.blockNotes.find(
		(entry) => entry.collection === 'clientContracts' && entry.title === 'In het kort',
	)
	const fields = note.widget[0].props.fields
	assert.deepEqual(
		fields.map((fact) => fact.field),
		['startDate', 'responseTimeHours', 'availability', 'valuePerInterval', 'paymentTermDays'],
	)
	assert.equal(fields[0].label, 'Looptijd')
	assert.equal(fields[0].and.field, 'endDate')
	for (const fact of fields) {
		assert.ok(fact.labels.en, `${fact.field} has an English label`)
	}
	assert.equal(fields[2].suffix, '% per maand')
	assert.equal(fields[3].render, 'currency')
	assert.equal(fields[4].suffixes.en, 'days')
})

test('an awaiting contract says in its head that it waits for the signature', () => {
	const head = portal.recordHeads.find(
		(entry) => entry.collection === 'clientContracts',
	)
	assert.ok(head.badgeFields.includes('signatureStatus'))
	assert.equal(
		head.badgeLabels.signatureStatus.awaiting.nl,
		'Wacht op je handtekening',
	)
	assert.equal(
		head.badgeLabels.signatureStatus.awaiting.en,
		'Waiting for your signature',
	)
})

const contractsPage = {
	app: 'pipelinq',
	// The page as pipelinq contributes it: the table, which an open contract hides, and the detail block that stays.
	blocks: [
		{ type: 'collection', collection: 'clientContracts' },
		{ type: 'detail', collection: 'clientContracts' },
	],
}

function whoSignsNote() {
	return asideNotesFor(portal.blockNotes, contractsPage, 'nl').find(
		(note) => note.title === 'Wie tekent',
	)
}

test('"Wie tekent" draws its facts widget beside an open contract', () => {
	const note = noteForRecord(
		whoSignsNote(),
		{ id: 'c-1', signers },
		{ locale: 'nl' },
	)
	assert.equal(note.widgets.length, 1)
	assert.equal(note.widgets[0].widgetKey, 'nlOwnFacts')
	assert.equal(note.widgets[0].props.ofOpenRecord, true)
	assert.equal(note.widgets[0].props.fields[0].itemState, 'state')
})

test('"Wie tekent" draws nothing while no contract is open', () => {
	assert.equal(noteForRecord(whoSignsNote(), null, { locale: 'nl' }), null)
})

test('"Wie tekent" is titled in English on an English page', () => {
	const [note] = asideNotesFor(portal.blockNotes, contractsPage, 'en').filter(
		(candidate) => candidate.title === 'Who signs',
	)
	assert.ok(note)
})

test('"Het contract" names the page count of the open contract', () => {
	const note = asideNotesFor(portal.blockNotes, contractsPage, 'nl').find(
		(candidate) => candidate.title === 'Het contract',
	)
	const open = noteForRecord(note, { id: 'c-1', pageCount: 8 }, { locale: 'nl' })
	assert.match(open.text, /^8 pagina's\./u)
	assert.equal(open.label, 'Download pdf')
	assert.equal(open.route, '/documenten/contracten')
	assert.equal(noteForRecord(note, { id: 'c-2' }, { locale: 'nl' }), null)
})
