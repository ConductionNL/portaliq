// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A set may draw a record's facts as rows the way its boards do (board
// conduction/PtTicket "Details": a narrow label column, small mono labels in
// capitals, no rule between the rows); without the tokens the rows keep their
// bold label, 8rem label column and grey rule. The pairs look is not touched.
//
// @spec openspec/changes/record-rows-tokens/specs/site-look/spec.md#requirement-a-records-facts-as-rows-must-take-the-sets-look

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const vue = readFileSync(
	new URL('../src/site/components/mijn/DescriptionList.vue', import.meta.url),
	'utf8',
)
const style = vue
	.slice(vue.indexOf('<style'))
	.replace(/\s+/g, ' ')
	.replace(/\( /g, '(')
	.replace(/ \)/g, ')')
const site = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
		'utf8',
	),
)

/**
 * The body of the rows block: what applies to the facts that are not pairs.
 *
 * @return {string} The declarations inside `.pq-description-list:not(.pq-description-list--pairs) { ... }`.
 */
function rowsBlock() {
	const at = style.indexOf(
		'.pq-description-list:not(.pq-description-list--pairs) {',
	)
	assert.ok(at > 0, 'the rows block exists')
	const end = style.indexOf('} }', at)
	return style.slice(at, end)
}

test("the label column, gaps and rule follow the set, with today's look as the default", () => {
	const rows = rowsBlock()
	assert.match(
		rows,
		/minmax\(var\(--nldesign-website-record-rows-key-min-width, 8rem\), var\(--nldesign-website-record-rows-key-max-width, 1fr\)\) minmax\(0, 2fr\)/,
	)
	assert.match(
		rows,
		/gap: var\(--nldesign-website-record-rows-gap, var\(--utrecht-space-inline-md, 1rem\)\)/,
	)
	assert.match(
		rows,
		/padding-block: var\(--nldesign-website-record-rows-padding-block, var\(--utrecht-space-block-sm, 0\.5rem\)\)/,
	)
	assert.match(
		rows,
		/border-block-end-width: var\(--nldesign-website-record-rows-rule-width, 1px\)/,
	)
})

test("the label takes the set's face, size, capitals, spacing, weight and colour", () => {
	const rows = rowsBlock()
	assert.match(
		rows,
		/font-family: var\(--nldesign-website-record-rows-key-font-family, inherit\)/,
	)
	assert.match(
		rows,
		/font-size: var\(--nldesign-website-record-rows-key-font-size, inherit\)/,
	)
	assert.match(
		rows,
		/text-transform: var\(--nldesign-website-record-rows-key-text-transform, none\)/,
	)
	assert.match(
		rows,
		/letter-spacing: var\(--nldesign-website-record-rows-key-letter-spacing, normal\)/,
	)
	assert.match(
		rows,
		/font-weight: var\(--nldesign-website-record-rows-key-font-weight, var\(--utrecht-data-list-item-key-font-weight, bold\)\)/,
	)
	assert.match(
		rows,
		/color: var\(--nldesign-website-record-rows-key-color, var\(--utrecht-data-list-item-key-color, var\(--utrecht-document-color, inherit\)\)\)/,
	)
})

test("the value takes the set's size and weight", () => {
	const rows = rowsBlock()
	assert.match(
		rows,
		/font-size: var\(--nldesign-website-record-rows-value-font-size, inherit\)/,
	)
	assert.match(
		rows,
		/font-weight: var\(--nldesign-website-record-rows-value-font-weight, inherit\)/,
	)
})

test('the pairs look keeps its own rules', () => {
	assert.match(
		style,
		/\.pq-description-list--pairs \.pq-description-list__key \{ font-size: var\(--nldesign-website-record-pairs-key-font-size, 0\.8125rem\)/,
	)
})

test('Mijn Conduction draws its ticket details as the PtTicket board does', () => {
	const tokens = site.portal.tokens
	assert.equal(tokens['--nldesign-website-record-rows-key-min-width'], '120px')
	assert.equal(tokens['--nldesign-website-record-rows-key-max-width'], '120px')
	assert.equal(tokens['--nldesign-website-record-rows-rule-width'], '0')
	assert.equal(
		tokens['--nldesign-website-record-rows-key-text-transform'],
		'uppercase',
	)
	assert.equal(tokens['--nldesign-website-record-rows-key-font-size'], '11px')
	assert.equal(tokens['--nldesign-website-record-rows-value-font-size'], '14px')
})
