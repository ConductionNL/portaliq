#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// record-form-endpoint-action.spec.mjs: the field that carries the open record
// on a record page's form (src/site/components/c/forms.js recordFieldOf): a
// create action's recordField, an endpoint action's rowField, so an answer
// with files on the open ticket (board commonground/PtTickets) carries the
// ticket like a create action does.
//
// Usage:
//   node --test tests/record-form-endpoint-action.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { recordFieldOf } from '../src/site/components/c/forms.js'

test('a create action carries the record in its recordField', () => {
	assert.equal(
		recordFieldOf({
			id: 'replyToRequest',
			type: 'create',
			recordField: 'parentTicket',
			rowField: 'x',
		}),
		'parentTicket',
	)
})

test('an endpoint action carries the record in its rowField', () => {
	assert.equal(
		recordFieldOf({
			id: 'answerRequest',
			endpoint: '/index.php/apps/pipelinq/api/portal/requests/reply',
			method: 'POST',
			rowField: 'request',
			fields: ['request', 'description'],
		}),
		'request',
	)
})

test('an action that names no record field, or no action, carries none', () => {
	assert.equal(recordFieldOf({ id: 'a', type: 'create' }), '')
	assert.equal(recordFieldOf({ id: 'b', type: 'update', recordField: 'x' }), '')
	assert.equal(recordFieldOf({ id: 'c', endpoint: '', rowField: 'x' }), '')
	assert.equal(recordFieldOf({ id: 'd', endpoint: '/x', rowField: 3 }), '')
	assert.equal(recordFieldOf(null), '')
	assert.equal(recordFieldOf(undefined), '')
})
