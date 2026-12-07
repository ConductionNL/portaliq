// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A set may space the page's rows as its boards do (board kvk-PtStart: 56px
// under a band, 32px between rows, 56px before the footer); without the
// tokens the designed site keeps 24px rows and a 64px end.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const css = readFileSync(new URL('../css/site-theme.css', import.meta.url), 'utf8')

/**
 * The declarations of the first rule with this selector.
 *
 * @param {string} selector The selector, as written.
 * @return {string} The rule's body.
 */
function rule(selector) {
	const at = css.indexOf(selector + ' {')
	assert.ok(at > 0, selector)
	return css.slice(at, css.indexOf('}', at))
}

test('rows of widgets keep 24px between them unless the set names a row gap', () => {
	assert.match(rule('.pq-site:has(.pq-site__header--designed) .pq-site__main .container:has(> .pq-grid) + .container:has(> .pq-grid)'), /margin-block-start: var\(--nldesign-website-row-gap, 24px\)/)
})

test('the row after a band may take its own room, falling back to the row gap', () => {
	assert.match(rule('.pq-site:has(.pq-site__header--designed) .pq-site__main .container.pq-row-band + .container:has(> .pq-grid)'), /margin-block-start: var\(--nldesign-website-row-gap-after-band, var\(--nldesign-website-row-gap, 24px\)\)/)
})

test('the designed main ends in 64px unless the set names its end', () => {
	assert.match(css, /\.pq-site:has\(\.pq-site__header--designed\) \.pq-site__main \{\s*padding-block-end: var\(--nldesign-website-main-padding-block-end, 64px\);/)
})
