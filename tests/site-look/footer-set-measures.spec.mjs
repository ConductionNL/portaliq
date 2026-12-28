#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// footer-set-measures.spec.mjs: the footer's brand column and text take the
// set's measures (board kvk/PtFooter), and a set without those tokens keeps
// today's footer. Each token falls back to the value the footer had before,
// and the font tokens apply only where a set opts in with
// --nldesign-website-footer-text: on.
//
// Usage:
//   node --test tests/site-look/footer-set-measures.spec.mjs
//
// @spec openspec/specs/site-chrome/spec.md#requirement-the-footers-brand-column-and-text-may-take-the-sets-measures

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const css = readFileSync(
	new URL('../../css/site-theme.css', import.meta.url),
	'utf8',
)

/**
 * The rule body that follows a selector, up to its closing brace.
 *
 * @param {string} selector The selector, as written.
 * @return {string} The rule body.
 */
function rule(selector) {
	const start = css.indexOf(selector + ' {')
	assert.ok(start >= 0, `${selector} is in site-theme.css`)
	return css.slice(start, css.indexOf('\n}', start))
}

/**
 * The text of the style query that opts a set in to the footer font tokens.
 *
 * @return {string} The query's body.
 */
function textQuery() {
	const start = css.indexOf('@container style(--nldesign-website-footer-text: on) {')
	assert.ok(start >= 0, 'the footer font tokens sit inside a style query')
	return css.slice(start, css.indexOf('\n}\n', start))
}

test('the portal name under the logo reads its size from the set, else the logo text size', () => {
	assert.match(
		rule('.pq-site .pq-footer__band--designed .ac-footer__logo > .con-logo-container + span'),
		/max-block-size: calc\(\s*var\(\s*--nldesign-website-footer-name-size,\s*var\(--thematiq-logo-text-font-size, 100\)\s*\)\s*\*\s*1em\s*\)/,
	)
})

test("the bottom band's line takes the set's gutter, else the page gutter", () => {
	assert.match(
		css,
		/padding-inline: var\(\s*--nldesign-website-footer-legal-gutter,\s*var\(--nldesign-website-page-gutter, var\(--tilburg-space-column-rat\)\)\s*\);/,
	)
})

test("the brand column's button takes the set's height, padding and weight, else 46px and 600", () => {
	const button = rule('.pq-site .ac-footer .pq-footer__band--designed .pq-footer__cta.utrecht-button-link')
	assert.match(button, /min-block-size: var\(--nldesign-website-footer-cta-min-height, 46px\);/)
	assert.match(
		button,
		/padding-block: var\(\s*--nldesign-website-footer-cta-padding-block,\s*var\(--utrecht-button-padding-block-start\)\s*\)\s*var\(\s*--nldesign-website-footer-cta-padding-block,\s*var\(--utrecht-button-padding-block-end\)\s*\);/,
	)
	assert.match(button, /font-weight: var\(--nldesign-website-footer-cta-font-weight, 600\);/)
})

test('the font tokens apply only inside the opt-in query, each falling back to the old value', () => {
	const query = textQuery()
	assert.match(query, /font-weight: var\(--nldesign-website-footer-description-font-weight, 400\);/)
	assert.match(query, /font-size: var\(--nldesign-website-footer-contact-font-size, 1rem\);/)
	assert.match(query, /font-weight: var\(--nldesign-website-footer-contact-font-weight, 400\);/)
	assert.match(query, /font-size: var\(--nldesign-website-footer-link-font-size, 1rem\);/)
	assert.match(query, /font-weight: var\(--nldesign-website-footer-legal-font-weight, 400\);/)

	// Outside the query no rule reads them, so a set that does not opt in keeps its text.
	const outside = css.replace(query, '')
	for (const token of [
		'description-font-weight',
		'contact-font-size',
		'contact-font-weight',
		'link-font-size',
		'legal-font-weight',
	]) {
		assert.doesNotMatch(
			outside,
			new RegExp(`var\\(--nldesign-website-footer-${token}`),
			token,
		)
	}
})
