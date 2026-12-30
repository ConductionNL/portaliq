#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// editor-refusal.spec.mjs: a refused save in the editor is sorted into one of
// four kinds, so each gets its own sentence: a conflict with the stored page,
// a refusal of access, an error that carries its own message, or a failure.
//
// Usage:
//   node --test tests/editor-refusal.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { refusalKind } from '../src/editor/editorRefusal.js'
import { PageConflictError } from '../src/editor/pageSaver.js'

test('a page conflict is a conflict', () => {
	assert.equal(refusalKind(new PageConflictError()), 'conflict')
})

test('a 401 or 403 answer is forbidden', () => {
	assert.equal(refusalKind({ response: { status: 401 } }), 'forbidden')
	assert.equal(refusalKind({ response: { status: 403 } }), 'forbidden')
})

test('an error without an answer that has a message is a message', () => {
	assert.equal(refusalKind(new Error('Network down')), 'message')
})

test('any other answer, and an error with nothing to say, is a failure', () => {
	assert.equal(refusalKind({ response: { status: 500 }, message: 'x' }), 'failed')
	assert.equal(refusalKind({ response: { status: 404 } }), 'failed')
	assert.equal(refusalKind({}), 'failed')
	assert.equal(refusalKind(undefined), 'failed')
})
