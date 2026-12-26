// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board commonground/PtStart "Contract en facturen": the package reads
// "Gemeente, 420 licenties", the contract's package and the seats of its
// subscription in another app, behind a comma.
//
// @spec openspec/changes/fact-second-value/specs/portal-contribution-contract/spec.md#requirement-a-fact-may-add-a-second-value

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	authoredFacts,
	factItems,
	factSources,
	sourceKey,
} from '../src/site/widgets/nlOwnFacts/facts.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const subscriptions = { app: 'shillinq', collection: 'subscriptions' }

const fields = [
	{
		field: 'title',
		label: 'Pakket',
		and: {
			field: 'contractedSeats',
			from: subscriptions,
			suffix: 'licenties',
			suffixes: { en: 'licences' },
		},
	},
]

const rowsOf = (rows) => ({ rows: { [sourceKey(subscriptions)]: rows } })

test('the package reads its seats from the subscription, behind a comma', () => {
	const facts = authoredFacts(fields, 'nl')
	const items = factItems(
		{ title: 'Gemeente' },
		facts,
		'nl',
		rowsOf([{ contractedSeats: 420, startDate: '2026-03-03' }]),
	)
	assert.deepEqual(
		items.map((item) => [item.label, item.value]),
		[['Pakket', 'Gemeente, 420 licenties']],
	)
})

test('an English page takes the English words', () => {
	const items = factItems(
		{ title: 'Gemeente' },
		authoredFacts(fields, 'en'),
		'en',
		rowsOf([{ contractedSeats: 420 }]),
	)
	assert.equal(items[0].value, 'Gemeente, 420 licences')
})

test('without a second value the fact stays as it was', () => {
	const facts = authoredFacts(fields, 'nl')
	assert.equal(
		factItems({ title: 'Gemeente' }, facts, 'nl', rowsOf([])).at(0).value,
		'Gemeente',
	)
	assert.equal(
		factItems(
			{ title: 'Gemeente' },
			facts,
			'nl',
			rowsOf([{ contractedSeats: null }]),
		).at(0).value,
		'Gemeente',
	)
	assert.equal(
		factItems({ title: 'Gemeente' }, facts, 'nl').at(0).value,
		'Gemeente',
	)
})

test('a second value without its own source is read from the same row', () => {
	const facts = authoredFacts(
		[
			{
				field: 'title',
				and: { field: 'seats', prefix: 'voor', suffix: 'mensen' },
			},
		],
		'nl',
	)
	assert.equal(
		factItems({ title: 'Gemeente', seats: 12 }, facts, 'nl').at(0).value,
		'Gemeente, voor 12 mensen',
	)
})

test('an empty first value draws nothing, whatever the second value', () => {
	const facts = authoredFacts(fields, 'nl')
	assert.deepEqual(
		factItems({ title: '' }, facts, 'nl', rowsOf([{ contractedSeats: 420 }])),
		[],
	)
})

test('a second value without a field is dropped, and its source is read once', () => {
	assert.equal(
		authoredFacts([{ field: 'title', and: { suffix: 'x' } }]).at(0).and,
		null,
	)
	assert.deepEqual(factSources(authoredFacts(fields, 'nl')), [subscriptions])
})

test('mijn-commonground start page writes the seats after the package', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const card = site.portal.overview.find(
		(block) => block.widget?.props?.label === 'Contract en facturen',
	)
	const pakket = card.widget.props.fields.find((fact) => fact.field === 'title')
	assert.deepEqual(pakket.and.from, subscriptions)
	assert.equal(pakket.and.field, 'contractedSeats')
	const items = factItems(
		{ title: 'Gemeente' },
		authoredFacts([pakket], 'nl'),
		'nl',
		rowsOf([{ contractedSeats: 420 }]),
	)
	assert.equal(items[0].value, 'Gemeente, 420 licenties')
})
