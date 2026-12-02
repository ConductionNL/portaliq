// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The page, its container and the body all take their ground from
// `--utrecht-document-background-color` with no colour literal behind it, so
// changing only that token repaints them (REQ-PTB-001). The header bars and the
// primary navigation take the set's own header tokens instead.
//
// @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-every-surface-the-site-paints-must-read-a-theme-token-req-ptb-001

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const root = new URL('../', import.meta.url)
const read = (path) => readFileSync(new URL(path, root), 'utf8')

const LITERAL = /#[0-9a-f]{3,8}\b|\brgba?\(|\bhsla?\(|\b(white|black)\b/i

/**
 * The declarations of the first rule whose selector is exactly `selector`.
 *
 * @param {string} css The stylesheet.
 * @param {string} selector The selector, as written.
 * @return {string} The block between the braces.
 */
function ruleOf(css, selector) {
	const at = css.indexOf(`\n${selector} {`)
	assert.notEqual(at, -1, `no rule for ${selector}`)
	const open = css.indexOf('{', at)
	return css.slice(open + 1, css.indexOf('\n}', open))
}

/**
 * The value of a background declaration in a block, whitespace folded.
 *
 * @param {string} block The declarations.
 * @return {string} The value.
 */
function groundOf(block) {
	const found = block.match(/\n\s*background(?:-color)?:\s*([^;]+);/)
	assert.ok(found, 'the rule paints no ground')
	return found[1].replace(/\s+/g, ' ').trim()
}

const SURFACES = [
	['css/site-theme.css', 'html:has(.pq-site),\nbody:has(.pq-site)'],
	['src/site/App.vue', 'body.layout-base'],
	['src/site/App.vue', '.pq-site'],
]

for (const [file, selector] of SURFACES) {
	test(`${selector.replace('\n', ' ')} in ${file} follows the document ground and no literal`, () => {
		const ground = groundOf(ruleOf(read(file), selector))
		assert.match(ground, /var\(--utrecht-document-background-color\b/)
		assert.doesNotMatch(ground, LITERAL, ground)
	})
}

test('the check fails on a ground with a literal behind the token', () => {
	const css = '\n.x {\n\tbackground: var(--pq-bg-color, #ffffff);\n}\n'
	assert.doesNotMatch(groundOf(ruleOf(css, '.x')), /var\(--utrecht-document-background-color\b/)
	assert.match('var(--utrecht-document-background-color, #fff)', LITERAL)
})

test('the header bars and the primary navigation take the header tokens a set may name', () => {
	const vendored = read('css/nlds/nlds-app.css')
	assert.match(vendored, /\.ac-header__navigation-main\{[^}]*background-color:var\(--tilburg-header-background-color\)/)
	assert.match(vendored, /\.ac-c-navigation__primary\{[^}]*background-color:var\(--conduction-primary-top-nav-background-color\)/)
})
