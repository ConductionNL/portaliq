#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// fact-value-labels.spec.mjs: a fact may say its value in words
// (src/site/widgets/nlOwnFacts/facts.js `valueLabels`, per language in
// `valueLabelsByLanguage.<lang>`); board commonground/PtInvoices "Je
// contract": Looptijd "per maand, opzegbaar per maand", Data "Nederland".
//
// Usage:
//   node --test tests/fact-value-labels.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	authoredFacts,
	factItems,
	wordsOf,
} from '../src/site/widgets/nlOwnFacts/facts.js'

const fields = [
	{
		field: 'billingInterval',
		label: 'Looptijd',
		valueLabels: {
			monthly: 'per maand, opzegbaar per maand',
			annual: 'per jaar',
		},
		valueLabelsByLanguage: {
			en: { monthly: 'monthly, cancel any month' },
		},
	},
	{ field: 'title', label: 'Pakket' },
]

test('a value with words reads as those words, in the page language', () => {
	const row = { billingInterval: 'monthly', title: 'Gemeente' }
	const nl = factItems(row, authoredFacts(fields, 'nl'), 'nl')
	assert.equal(nl[0].value, 'per maand, opzegbaar per maand')
	const en = factItems(row, authoredFacts(fields, 'en'), 'en')
	assert.equal(en[0].value, 'monthly, cancel any month')
	// The page language keeps the default words where it names none.
	const yearly = factItems(
		{ billingInterval: 'annual' },
		authoredFacts(fields, 'en'),
		'en',
	)
	assert.equal(yearly[0].value, 'per jaar')
})

test('a value without words, or a fact without valueLabels, stays as it is', () => {
	const items = factItems(
		{ billingInterval: 'quarterly', title: 'Gemeente' },
		authoredFacts(fields, 'nl'),
		'nl',
	)
	assert.equal(items[0].value, 'quarterly')
	assert.equal(items[1].value, 'Gemeente')
	assert.deepEqual(authoredFacts(fields, 'nl')[1].valueLabels, {})
})

test('only text counts as words; an empty value stays empty', () => {
	assert.equal(wordsOf('NL', { NL: 'Nederland' }), 'Nederland')
	assert.equal(wordsOf('NL', { NL: 3 }), 'NL')
	assert.equal(wordsOf('NL', { NL: '  ' }), 'NL')
	assert.equal(wordsOf('', { '': 'leeg' }), '')
	const facts = authoredFacts([{ field: 'x', valueLabels: ['no map'] }], 'nl')
	assert.deepEqual(facts[0].valueLabels, {})
})
