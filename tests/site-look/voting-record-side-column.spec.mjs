#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// voting-record-side-column.spec.mjs: a public record reads as the voting
// record board draws it (PtVotingRecord): the side column has no border box
// but a 4px accent rule above it, the summary figures are a two-column list
// (label, then the number in bold), the links are a list without bullets, and
// the record's table has a tinted 16px header row and 12px 16px cells with a
// hairline between rows.
//
// @spec openspec/specs/site-public-records/spec.md#requirement-a-public-record-reads-as-the-voting-record-board
//
// Usage:
//   node --test tests/site-look/voting-record-side-column.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

function style (path) {
  return readFileSync(new URL(`../../src/site/components/${path}`, import.meta.url), 'utf8')
	.replace(/\/\*[\s\S]*?\*\//g, '')
	.replace(/\s+/g, ' ')
}

const block = style('PublicRecordsBlock.vue')
const kpi = style('collections/KpiCards.vue')

/**
 * @param {string} css The flattened stylesheet.
 * @param {string} selector The selector, exactly as written.
 * @return {string} The declarations of its first rule.
 */
function rule(css, selector) {
	const found = css.indexOf(`} ${selector} {`)
	const start = found === -1 ? css.indexOf(`${selector} {`) : found + 2
	assert.notEqual(start, -1, `${selector} has a rule`)
	return css.slice(start, css.indexOf('}', start))
}

test('the side column has no box but a 4px accent rule above it', () => {
	const side = rule(block, '.pq-records__side')
	assert.match(side, /border-block-start: 4px solid var\(--nldesign-color-accent, currentcolor\)/)
	assert.doesNotMatch(side, /(?<!-block-start)border: /)
	assert.doesNotMatch(side, /box-shadow|background/)
})

test('the figures are a two-column list: the label, then the number in bold', () => {
	assert.match(block, /<KpiCards v-if="record\.summary\.length" variant="list"/)
	assert.match(rule(kpi, '.pq-kpi--list .pq-kpi__card'), /grid-template-columns: minmax\(0, 1fr\) max-content/)
	assert.match(rule(kpi, '.pq-kpi--list .pq-kpi__card'), /border: 0; background: none/)
	assert.match(rule(kpi, '.pq-kpi--list .pq-kpi__value'), /grid-column: 2/)
	assert.match(rule(kpi, '.pq-kpi__value'), /font-weight: 700/)
})

test('the links are a list without bullets', () => {
	assert.match(rule(block, '.pq-records__links'), /list-style: none/)
})

test('the table has a tinted 16px header row and 12px 16px cells with a hairline', () => {
	const th = rule(block, '.pq-records__main :deep(th)')
	assert.match(th, /padding: 12px 16px/)
	assert.match(th, /font-size: 1rem/)
	assert.match(th, /background: var\(--nldesign-color-surface, #f4f6f9\)/)
	const td = rule(block, '.pq-records__main :deep(td)')
	assert.match(td, /padding: 12px 16px/)
	assert.match(td, /border-block-start: 1px solid var\(--nldesign-color-border/)
})
