// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A customer signs or refuses a contract on its Mijn Conduction page (board
// conduction/PtContractSign). The signing card is drawn under the record's
// "Het contract" block from pipelinq's `detailAction`, so the site's part is
// that the contract page declares the blocks beside which the card sits, with
// their English words.
//
// @spec openspec/changes/contract-sign-action/specs/portal-contribution-contract/spec.md#requirement-a-customer-signs-or-refuses-a-contract-on-its-page-req-csa-002

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const site = JSON.parse(
	readFileSync(join(ROOT, 'lib', 'Settings', 'sites', 'mijn-conduction.json'), 'utf8'),
)

const contractBlocks = site.portal.blockNotes.filter(
	(block) => block.app === 'pipelinq' && block.collection === 'clientContracts' && block.type === 'detail',
)
const blockTitled = (title) => contractBlocks.find((block) => block.title === title)

test('the contract page has the block the signing card sits under, read from the open record', () => {
	const contract = blockTitled('Het contract')
	assert.ok(contract, 'the "Het contract" block is declared')
	assert.equal(contract.place, 'aside')
	assert.equal(contract.fromRecord, true)
	assert.equal(contract.translations.en.title, 'The contract')
})

test('the contract page shows who signs, in both languages', () => {
	const signers = blockTitled('Wie tekent')
	assert.ok(signers, 'the "Wie tekent" block is declared')
	assert.equal(signers.place, 'aside')
	assert.equal(signers.translations.en.title, 'Who signs')
	const field = signers.widget[0].props.fields[0]
	assert.equal(field.field, 'signers')
	assert.equal(field.valueLabels.signed, 'Getekend')
	assert.equal(field.valueLabels.waiting, 'Wacht op handtekening')
	assert.equal(field.valueLabelsByLanguage.en.signed, 'Signed')
	assert.equal(field.valueLabelsByLanguage.en.waiting, 'Waiting for signature')
})

test('the signing card is not a bespoke block: the site declares no component for it', () => {
	assert.equal(contractBlocks.some((block) => /ondertekenen/i.test(block.title)), false)
})
