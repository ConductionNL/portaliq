#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// reply-row-layout.spec.mjs: the reply card under a ticket conversation (board
// conduction/PtTicket). At desktop width the "Bestand toevoegen" line and the
// send button share one row, the file field left and the button at the end; on
// a phone the two stack. The grid is read from the ActionBlock stylesheet.
//
// Usage:
//   node --test tests/reply-row-layout.spec.mjs
//
// @spec openspec/changes/ticket-page-matches-board/tasks.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const source = readFileSync(new URL('../src/site/components/c/ActionBlock.vue', import.meta.url), 'utf8')
const style = source.slice(source.indexOf('<style scoped>'))
const phone = style.slice(style.indexOf('@media (max-width: 600px)'))
const desktop = style.slice(0, style.indexOf('@media (max-width: 600px)'))

test('the file line and the send button share the last row on a wide screen', () => {
	assert.match(desktop, /\.pq-schema-form\)\s*\{[^}]*grid-template-columns:\s*minmax\(0, 1fr\) auto;/)
	assert.match(desktop, /input\[type='file'\]\)\)\s*\{\s*grid-column:\s*1;/)
	assert.match(desktop, /pq-schema-form__buttons\)\s*\{[^}]*grid-column:\s*2;[^}]*justify-content:\s*flex-end;/)
})

test('they stack on a phone', () => {
	assert.ok(phone.startsWith('@media (max-width: 600px)'), 'a phone rule exists')
	assert.match(phone, /\.pq-schema-form\)\s*\{\s*grid-template-columns:\s*minmax\(0, 1fr\);/)
	assert.match(phone, /pq-schema-form__buttons\)\s*\{\s*grid-column:\s*1;/)
})

test('every other child of the form keeps the full width', () => {
	assert.match(desktop, /\.pq-schema-form > \*\)\s*\{\s*grid-column:\s*1 \/ -1;/)
})
