#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// inline-links.spec.mjs: a link inside running text stays in its sentence.
// The vendored nlds-app.css makes every .utrecht-link a flex box, which put
// the hero notice's "Lees meer" (board rijkshuisstijl/PtStart), a site
// notice's link, markdown links and inbox message links on a line of their
// own (nldesign-theme-integration, "A link in a sentence stays inline").
//
// Usage:
//   node --test tests/site-look/inline-links.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

function read(path) {
	return readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8')
}

// The unscoped style block of App.vue: the only place a site-wide rule lives.
function globalStyle() {
	const sfc = read('src/site/App.vue')
	const match = sfc.match(/<style>([\s\S]*?)<\/style>/)
	assert.ok(match, 'App.vue keeps an unscoped style block')
	return match[1]
}

test('the vendored sheet still makes a bare Utrecht link a flex box', () => {
	// If this ever stops holding, the rule below can go.
	assert.match(
		read('css/nlds/nlds-app.css'),
		/\.utrecht-link\{align-items:center;display:flex/,
	)
})

test('a link in a paragraph or an inline span is drawn inline, site-wide', () => {
	const css = globalStyle()
	const rule = css.match(
		/\.pq-site :is\(p, span\) \.utrecht-link:not\(:has\(svg, img\)\)\s*\{([^}]*)\}/,
	)
	assert.ok(rule, 'one unscoped rule covers every sentence on the site')
	assert.match(rule[1], /display:\s*inline;/)
})

test('a link that carries an icon keeps the flex box', () => {
	assert.match(globalStyle(), /:not\(:has\(svg, img\)\)/)
})

test('the sentences that carry such a link are paragraphs or inline spans', () => {
	assert.match(
		read('src/site/components/HeroBlock.vue'),
		/<p class="pq-hero__notice-text">[\s\S]*?class="utrecht-link pq-hero__notice-link"[\s\S]*?<\/p>/,
	)
	assert.match(
		read('src/site/components/SiteNotices.vue'),
		/<p class="utrecht-paragraph">[\s\S]*?class="utrecht-link"[\s\S]*?<\/p>/,
	)
	assert.match(
		read('src/site/components/inbox/LinkedText.js'),
		/as: \{ type: String, default: 'span' \}/,
	)
	assert.match(read('src/site/components/MarkdownBlock.vue'), /A: 'utrecht-link'/)
})
