// SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtHomeMkb: the Mijn Conduction overview shows "Je contract" in its aside,
// the facts of the organisation's own contract (package, its lines, amount per month, term,
// since, purchase order, data location), drawn the way Mijn commonground.nu draws them beside
// its invoices. Configuration over the own-facts widget, no new code.
//
// @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { authoredFacts, factItems } from '../src/site/widgets/nlOwnFacts/facts.js'

/**
 * A site's settings file, parsed.
 *
 * @param {string} name The site's file name without `.json`.
 * @return {object} The site.
 */
function site(name) {
	return JSON.parse(
		readFileSync(new URL(`../lib/Settings/sites/${name}.json`, import.meta.url), 'utf8'),
	)
}

const plain = (text) => text.replace(/\s/gu, ' ')

const contract = {
	title: 'MKB',
	valuePerInterval: 380,
	lineItems: [
		{ description: 'Licenties pakket MKB', quantity: 25, unitValue: 12 },
		{ description: 'Support plus', quantity: 1, unitValue: 80 },
	],
	billingInterval: 'monthly',
	startDate: '2026-02-01',
	purchaseOrderNumber: 'PO-7781',
}

/**
 * The overview's contract block.
 *
 * @return {object} The block.
 */
function contractBlock() {
	const aside = site('mijn-conduction').portal.overview.filter((block) => block.place === 'aside')
	const block = aside.find((entry) => entry.widget?.props?.label === 'Je contract')
	assert.ok(block, 'the overview aside has a "Je contract" block')
	return block
}

test('mijn-conduction shows the contract facts in the overview aside, after the messages', () => {
	const aside = site('mijn-conduction').portal.overview.filter((block) => block.place === 'aside')
	const at = aside.findIndex((block) => block.widget?.props?.label === 'Je contract')
	assert.equal(aside[at - 1].type, 'inbox')
	const block = contractBlock()
	const props = block.widget.props
	assert.equal(block.widget.widgetKey, 'nlOwnFacts')
	assert.equal(props.app, 'pipelinq')
	assert.equal(props.collection, 'clientContracts')
	assert.equal(props.labels.en, 'Your contract')
	assert.equal(props.link.href, '/mijn/pipelinq/contracts')
	assert.equal(props.link.labels.en, 'View')
})

test('the contract facts read package, lines, month, term, since and purchase order', () => {
	const fields = contractBlock().widget.props.fields
	const nl = factItems(contract, authoredFacts(fields, 'nl'), 'nl')
	assert.deepEqual(
		nl.map((item) => [item.label, plain(item.value)]),
		[
			['Pakket', 'MKB'],
			['Licenties pakket MKB', '25 × € 12,00 = € 300,00'],
			['Support plus', '€ 80,00'],
			['Per maand', '€ 380,00 zonder btw'],
			['Looptijd', 'per maand, opzegbaar per maand'],
			['Sinds', '1 februari 2026'],
			['Inkoopnummer', 'PO-7781'],
		],
	)
	const withEnvironment = factItems(contract, authoredFacts(fields, 'nl'), 'nl', {
		rows: { 'stackiq:clientEnvironments': [{ hostingLocation: 'DE' }] },
	})
	assert.equal(withEnvironment.at(-1).label, 'Data')
	assert.equal(withEnvironment.at(-1).value, 'Duitsland')
	const en = factItems(contract, authoredFacts(fields, 'en'), 'en')
	assert.deepEqual(
		en.map((item) => item.label),
		['Package', 'Licenties pakket MKB', 'Support plus', 'Per month', 'Term', 'Since', 'Purchase order'],
	)
})
