#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// css-whitespace-loader.spec.mjs — the embed frame's CSS loses its layout
// whitespace and nothing else.
//
// Usage:
//   node --test tests/css-whitespace-loader.spec.mjs
//
// The embed entry (webpack.site.js, REQ-SRP-047) runs every stylesheet through
// scripts/css-whitespace-loader.js before css-loader. A loader that dropped a
// declaration, merged two selectors or cut inside a string would change how the
// form looks on somebody else's website, and no build would say so. These pin
// that every Utrecht sheet the embed imports keeps the same rules, selectors,
// declarations and values, and that licence notices and quoted text stay.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { createRequire } from 'node:module'
import { test } from 'node:test'

const require = createRequire(import.meta.url)
const postcss = require('postcss')
const loader = require('../scripts/css-whitespace-loader.js')
const { compactCss, keepsComment, collapse } = loader

/**
 * The sheet as a list of what a browser reads: at-rules, selectors and
 * declarations, each with its whitespace normalised, comments left out.
 *
 * @param {string} css The stylesheet.
 * @return {string[]} One entry per node, in order.
 */
function meaning(css) {
	const out = []
	const norm = (s) => String(s).replace(/\s+/g, ' ').replace(/\s*([(),])\s*/g, '$1').trim()
	postcss.parse(css).walk((node) => {
		if (node.type === 'atrule') {
			out.push(`@${node.name} ${norm(node.params)}`)
		} else if (node.type === 'rule') {
			out.push(`rule ${norm(node.selector)}`)
		} else if (node.type === 'decl') {
			out.push(`decl ${node.prop}:${norm(node.value)}${node.important ? '!important' : ''}`)
		}
	})
	return out
}

/** The Utrecht sheets src/embed/main.js imports. */
const EMBED_SHEETS = readFileSync(new URL('../src/embed/main.js', import.meta.url), 'utf8')
	.split('\n')
	.map((line) => line.match(/^import '(@utrecht\/[^']+\.css)'/))
	.filter(Boolean)
	.map((match) => match[1])

test('the embed imports the Utrecht sheets this spec checks', () => {
	assert.ok(EMBED_SHEETS.length >= 5, `found ${EMBED_SHEETS.length} sheets`)
})

for (const sheet of EMBED_SHEETS) {
	test(`${sheet} keeps every rule and declaration, and gets smaller`, () => {
		const css = readFileSync(require.resolve(sheet), 'utf8')
		const compact = compactCss(css)
		assert.deepEqual(meaning(compact), meaning(css))
		assert.ok(compact.length < css.length, `${compact.length} >= ${css.length}`)
		assert.doesNotMatch(compact.replace(/\/\*[\s\S]*?\*\//g, ''), /\n/, 'outside licence comments the sheet is one line')
	})
}

test('a licence comment stays, a plain comment goes', () => {
	const css = '/**\n * @license EUPL-1.2\n */\n.a {\n  /* layout */\n  color: red;\n}\n'
	const compact = compactCss(css)
	assert.match(compact, /@license EUPL-1\.2/)
	assert.doesNotMatch(compact, /layout/)
	assert.match(compact, /\.a\{color:red\}/)
	assert.equal(keepsComment('! keep'), true)
	assert.equal(keepsComment(' Copyright (c) 2024 Someone'), true)
	assert.equal(keepsComment(' layout '), false)
})

test('whitespace inside quotes is content and stays', () => {
	const css = '.a::before {\n  content: "a  ,  b";\n}\n[title="x  y"] ,\n.b {\n  color: red;\n}\n'
	const compact = compactCss(css)
	assert.match(compact, /content:"a {2}, {2}b"/)
	assert.match(compact, /\[title="x {2}y"\] ,\n?\.b/)
	assert.equal(collapse('"a  b" ,  c'), '"a  b" ,  c')
})

test('values keep their single spaces and !important', () => {
	const compact = compactCss('.a {\n  margin: 0  auto ;\n  width: calc( 100%  -  2px ) !important;\n}\n')
	assert.equal(compact, '.a{margin:0 auto;width:calc(100% - 2px)!important}')
})

test('at-rules keep their parameters and nesting', () => {
	const compact = compactCss('@media (min-width:  40em) {\n  .a {\n    color: red;\n  }\n}\n')
	assert.equal(compact, '@media (min-width: 40em){.a{color:red}}')
})

test('the loader returns the compact sheet', () => {
	assert.equal(loader.call({}, '.a {\n  color: red;\n}\n'), '.a{color:red}')
})
