/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Board commonground/PtInvoices draws rows of about 45px with one unbroken
 * line under each. The portal does not load Utrecht's table CSS, so the line
 * stood in pieces, and the row-title and open buttons kept a 44px button.
 *
 * @spec openspec/changes/table-rows-as-board/specs/portal-contribution-contract/spec.md#requirement-a-table-row-line-runs-unbroken
 * @spec openspec/changes/table-rows-as-board/specs/portal-contribution-contract/spec.md#requirement-a-set-may-draw-a-tables-row-title-and-open-column-as-text
 * @spec openspec/changes/table-rows-as-board/specs/portal-contribution-contract/spec.md#requirement-a-table-block-column-may-stand-out-in-bold
 * @spec openspec/changes/table-rows-as-board/specs/portal-contribution-contract/spec.md#requirement-a-set-may-give-a-tables-head-row-its-own-ground
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { blockColumnsIn } from '../src/site/lib/blockLayout.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const theme = read('css/site-theme.css')
function rule(selector) {
	const at = theme.indexOf(`${selector} {`)
	assert.ok(at >= 0, `missing rule ${selector}`)
	return theme.slice(at, theme.indexOf('\n}', at))
}
function tokens(site) {
	return JSON.parse(read(`lib/Settings/sites/${site}.json`)).portal.tokens
}

test('every portal table collapses its borders', () => {
	assert.match(rule('.pq-site .utrecht-table'), /border-collapse:\s*collapse;/)
})

test('the row title reads its block padding and wrapping from tokens', () => {
	const r = rule('.pq-site .pq-collection-table__select')
	assert.match(
		r,
		/--nldesign-website-table-title-padding-block,\s*var\(--utrecht-button-padding-block-start\)/,
	)
	assert.match(
		r,
		/white-space:\s*var\(--nldesign-website-table-title-white-space,\s*normal\);/,
	)
})

test('the open column keeps the button unless a set names it', () => {
	const r = rule('.pq-site .pq-collection-table__open')
	assert.match(
		r,
		/--nldesign-website-table-open-min-block-size,\s*var\(--utrecht-button-min-block-size,\s*44px\)/,
	)
	assert.match(r, /--nldesign-website-table-open-padding-block,/)
	assert.match(r, /--nldesign-website-table-open-padding-inline,/)
	assert.match(r, /--nldesign-website-table-open-font-size,/)
})

test('mijn-commonground draws the rows as the board', () => {
	const t = tokens('mijn-commonground')
	assert.equal(t['--nldesign-website-table-cell-padding-inline'], '16px')
	assert.equal(t['--utrecht-table-row-border-block-end-color'], '#e3e3e3')
	assert.equal(t['--nldesign-website-table-title-white-space'], 'nowrap')
	assert.equal(t['--nldesign-website-table-title-padding-block'], '0px')
	assert.equal(t['--nldesign-website-table-open-min-block-size'], '24px')
	assert.equal(t['--nldesign-website-table-open-padding-block'], '0px')
})

test('mijn-conduction keeps its open buttons', () => {
	const t = tokens('mijn-conduction')
	assert.equal(t['--nldesign-website-table-open-min-block-size'], undefined)
	assert.equal(t['--nldesign-website-table-open-padding-block'], undefined)
})

test('a strong column draws bold in the colour the set gives it', () => {
	const r = rule('.pq-site .pq-collection-table__cell--strong')
	assert.match(
		r,
		/font-weight:\s*var\(--nldesign-website-table-strong-font-weight,\s*700\);/,
	)
	assert.match(
		r,
		/color:\s*var\(--nldesign-website-table-strong-color,\s*inherit\);/,
	)
	const table = read('src/site/components/collections/CollectionTable.vue')
	assert.match(
		table,
		/'pq-collection-table__cell--strong':\s*column\.emphasis === 'strong'/,
	)
})

test('a head row takes its ground from a token', () => {
	const at = theme.lastIndexOf('.pq-site .utrecht-table__header-cell {')
	const r = theme.slice(at, theme.indexOf('\n}', at))
	assert.match(
		r,
		/background-color:\s*var\(--utrecht-table-header-background-color,\s*transparent\);/,
	)
})

test('the commonground invoices mark Periode and Bedrag strong', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const columns = []
	const walk = (node) => {
		if (Array.isArray(node)) {
			node.forEach(walk)
		} else if (node && typeof node === 'object') {
			if (node.collection === 'salesInvoices' && Array.isArray(node.columns)) {
				columns.push(...node.columns)
			}
			Object.values(node).forEach(walk)
		}
	}
	walk(site)
	const strong = columns
		.filter((column) => column?.emphasis === 'strong')
		.map((column) => column.field)
	assert.deepEqual(strong, ['invoiceDate', 'netAmount'])
	const t = tokens('mijn-commonground')
	assert.equal(t['--nldesign-website-table-strong-color'], '#143462')
	assert.equal(t['--utrecht-table-header-background-color'], '#f5f7fa')
})

test('the site keeps a strong emphasis and drops any other', () => {
	assert.deepEqual(
		blockColumnsIn([
			{ field: 'invoiceDate', render: 'month', emphasis: 'strong' },
			{ field: 'netAmount', emphasis: '<b>' },
		]),
		[
			{ field: 'invoiceDate', render: 'month', emphasis: 'strong' },
			{ field: 'netAmount' },
		],
	)
})
