// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// An own-area page title breaks a word too long for a phone instead of
// pushing the page sideways (board commonground/PtCredentials, Phone: the
// title "Toegangsgegevens" at 44px was 383px wide in a 358px column).

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const css = readFileSync(new URL('../css/site-theme.css', import.meta.url), 'utf8')

/**
 * The rule of the own-area title: from its comment to its closing brace.
 *
 * @return {string} The rule's text.
 */
function titleRule() {
	const start = css.indexOf("/* A resident page's own title (boards MyCases")
	assert.ok(start >= 0, 'the own-area title rule is in site-theme.css')
	return css.slice(start, css.indexOf('\n}', start))
}

test('the own-area title breaks a too-long word', () => {
	assert.match(titleRule(), /overflow-wrap: break-word;/)
})

test('the own-area title hyphenates where the language allows', () => {
	assert.match(titleRule(), /hyphens: auto;/)
})
