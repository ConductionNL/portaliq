/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Board commonground/PtInvoices draws the invoice cells at 14px under a 17px
 * page. A designed-header site set every table to 1.0625rem with no way out,
 * and --utrecht-table-font-size on :root lost to that rule. The size is now a
 * token; unset keeps 1.0625rem.
 *
 * @spec openspec/changes/table-font-size-token/specs/portal-contribution-contract/spec.md#requirement-a-set-may-draw-its-tables-smaller-than-its-text
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const theme = read('css/site-theme.css')

test('the designed-header table size reads a token with the old size as fallback', () => {
	const at = theme.indexOf(
		'.pq-site:has(.pq-site__header--designed) .pq-site__main .utrecht-table {',
	)
	assert.ok(at > 0)
	const rule = theme.slice(at, theme.indexOf('}', at))
	assert.match(
		rule,
		/font-size:\s*var\(--nldesign-website-table-font-size,\s*1\.0625rem\);/,
	)
})

test('mijn-commonground draws its tables at 14px as the board', () => {
	const tokens = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
		.portal.tokens
	assert.equal(tokens['--nldesign-website-table-font-size'], '0.875rem')
})

test('mijn-conduction keeps the page size in its tables', () => {
	const tokens = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
		.portal.tokens
	assert.equal(tokens['--nldesign-website-table-font-size'], undefined)
})
