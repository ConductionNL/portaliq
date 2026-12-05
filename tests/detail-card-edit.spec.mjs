#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// detail-card-edit.spec.mjs: a detail block carries its collection's update
// action that asks input as the card's edit link (board zuidwaard/PtAccount,
// Contact 'Wijzigen'); an action that sets every value, a propose-change and
// a record read under a mandate carry none.
//
// Usage: node --test tests/detail-card-edit.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { resolveBlocks, withoutRecordWrites } from '../src/site/pages/collections/pageBlocks.js'

const contactEdit = {
	id: 'contactEdit',
	type: 'update',
	fields: ['telephone', 'contactPreference'],
}
const consentOn = { id: 'consentOn', type: 'update', fields: ['state'], set: { state: 'on' } }

function detailOf(actions, rowActions) {
	const contribution = {
		collections: [{ id: 'myContact', rowActions }],
		actions,
	}
	const page = { blocks: [{ type: 'detail', collection: 'myContact', label: 'Contactgegevens' }] }
	return resolveBlocks(page, contribution).find((item) => item.kind === 'detail')
}

test('an update action that asks input becomes the edit action', () => {
	const item = detailOf([consentOn, contactEdit], ['consentOn', 'contactEdit'])
	assert.equal(item.editAction.id, 'contactEdit')
})

test('an update action that sets every value is no edit link', () => {
	const item = detailOf([consentOn], ['consentOn'])
	assert.equal(item.editAction, null)
})

test('a record read under a mandate offers no edit link', () => {
	const contribution = {
		collections: [{ id: 'myContact', rowActions: ['contactEdit'] }],
		actions: [contactEdit],
	}
	const page = { blocks: [{ type: 'detail', collection: 'myContact' }] }
	const [item] = withoutRecordWrites(resolveBlocks(page, contribution)).filter((i) => i.kind === 'detail')
	assert.equal(item.editAction, null)
})
