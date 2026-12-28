#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// detail-card-words.spec.mjs: an action card carries the words a contribution
// wrote for other languages (`detailAction.labels`), board
// conduction/PtContractSign in English (REQ-CSA-005).
//
// Usage: node --test tests/detail-card-words.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { cardActionOf } from '../src/site/pages/collections/pageBlocks.js'

const sign = { id: 'signContract', label: 'Sign', type: 'endpoint-forward', endpoint: '/apps/x/api/sign', rowField: 'contract' }
const detailAction = {
	action: 'signContract',
	label: 'Ondertekenen',
	textTemplate: 'Je tekent namens {clientName}.',
	buttonTemplate: 'Onderteken',
	labels: { en: { label: 'Sign', textTemplate: 'You sign for {clientName}.', buttonTemplate: 'Sign' } },
}

test('the card carries the words written for other languages', () => {
	const card = cardActionOf({ collection: { detailAction }, rowActions: [sign] })
	assert.equal(card.label, 'Ondertekenen')
	assert.equal(card.labels.en.textTemplate, 'You sign for {clientName}.')
})

test('a card without words per language carries an empty map', () => {
	const { labels, ...plain } = detailAction
	assert.deepEqual(cardActionOf({ collection: { detailAction: plain }, rowActions: [sign] }).labels, {})
})
