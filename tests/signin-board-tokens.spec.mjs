#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// signin-board-tokens.spec.mjs: the split sign-in reads its panel and card
// measures as set tokens with today's values as fallbacks, and
// mijn-commonground sets them to board commonground/PtSignIn
// (commonground-sign-in-board, portaliq#5789).
//
// Usage:
//   node --test tests/signin-board-tokens.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const css = readFileSync(join(ROOT, 'css/site-theme.css'), 'utf8')
const site = JSON.parse(readFileSync(join(ROOT, 'lib/Settings/sites/mijn-commonground.json'), 'utf8'))
const tokens = site.portal.tokens

/**
 * The CSS text of the rule with this exact selector (first match).
 *
 * @param {string} selector The selector, as written.
 * @return {string} The rule's body.
 */
function ruleOf(selector) {
	const start = css.indexOf(`\n${selector} {`)
	assert.ok(start >= 0, `${selector} is a rule`)
	return css.slice(start, css.indexOf('\n}', start))
}

test('the split sign-in keeps today\'s values when no token is set', () => {
	assert.match(ruleOf('.pq-signin--split'), /--nldesign-website-signin-panel-width, minmax\(0, 1fr\)\)/)
	assert.match(ruleOf('.pq-signin--split'), /--nldesign-website-signin-gap, 0\)/)
	assert.match(ruleOf('.pq-signin--split'), /--nldesign-website-signin-padding-inline, 0\)/)
	assert.match(ruleOf('.pq-signin--split'), /--nldesign-website-signin-ground-image, none\)/)
	assert.match(ruleOf('.pq-signin--split'), /--nldesign-website-signin-margin-inline, 0\)/)
	assert.match(ruleOf('.pq-signin__panel::before'), /--nldesign-website-signin-panel-stripe-height,\s*var\(--cn-brand-stripe-height, 0\)/)
	assert.match(ruleOf('.pq-signin--split .pq-signin__main'), /--nldesign-website-signin-card-inline-size,\s*min\(440px, calc\(100% - 64px\)\)/)
	assert.match(ruleOf('.pq-signin--split .pq-signin__title.utrecht-heading-1'), /--nldesign-website-signin-card-title-size, 1\.75rem\)/)
	assert.match(ruleOf('.pq-signin--split .pq-signin__panel'), /--nldesign-website-signin-panel-margin, 0\)/)
	assert.match(ruleOf('.pq-signin--split .pq-signin__panel'), /--nldesign-website-signin-panel-padding, 56px 72px\)/)
	assert.match(ruleOf('.pq-signin--split .pq-signin__panel'), /--nldesign-website-signin-panel-radius, 0\)/)
	assert.match(ruleOf('.pq-signin--split .pq-signin__main'), /--nldesign-website-signin-card-border-width, 1px\)/)
})

test('mijn-commonground draws commonground/PtSignIn', () => {
	assert.equal(tokens['--nldesign-website-signin-ground'], '#143462')
	assert.equal(tokens['--nldesign-website-signin-panel-background'], '#143462')
	assert.equal(tokens['--nldesign-website-signin-panel-color'], '#ffffff')
	assert.equal(
		tokens['--nldesign-website-signin-ground-image'],
		'linear-gradient(to right, #f6ad00 50%, #00a1e5 50%)',
	)
	assert.equal(tokens['--nldesign-website-signin-columns'], 'minmax(0, 1fr) 440px')
	assert.equal(tokens['--nldesign-website-signin-gap'], '32px')
	assert.equal(tokens['--nldesign-website-signin-panel-padding'], '48px')
	assert.equal(tokens['--nldesign-website-signin-margin-inline'], 'calc(50% - 50vw)')
	assert.equal(tokens['--nldesign-website-signin-panel-stripe-height'], '0')
	assert.equal(tokens['--nldesign-website-signin-card-inline-size'], '100%')
	assert.equal(tokens['--nldesign-website-signin-card-title-size'], '26px')
	assert.equal(tokens['--nldesign-website-signin-panel-radius'], '24px')
	assert.equal(tokens['--nldesign-website-signin-panel-title-size'], '36px')
	assert.equal(tokens['--nldesign-website-signin-card-radius'], '24px')
	assert.equal(tokens['--nldesign-website-signin-card-border-width'], '0')
})

test('the panel no longer asks for the yellow accent tone', () => {
	assert.equal(site.portal.authentication.signInPage.panel.tone, 'primary')
})

test('mijn-commonground keeps its header and footer around the sign-in', () => {
	assert.equal(site.portal.authentication.signInPage.chrome, true)
	const app = readFileSync(join(ROOT, 'src/site/App.vue'), 'utf8')
	const start = app.indexOf('\t\tfullPageSignIn() {')
	const body = app.slice(start, app.indexOf('\t\t},', start))
	assert.match(body, /\.signInPage\?\.chrome !== true/)
})

test('the card title is the page heading and the panel title an h2 drawn as the board', () => {
	const page = readFileSync(join(ROOT, 'src/site/components/chrome/SignInPage.vue'), 'utf8')
	const template = page.slice(0, page.indexOf('<script'))
	const h1s = [...template.matchAll(/<h1\b[^>]*>/g)].map((match) => match[0])
	assert.equal(h1s.length, 1)
	assert.match(h1s[0], /pq-signin__title/)
	assert.match(template, /<h2 v-if="panel\.title" class="[^"]*pq-signin__panel-title"/)
	assert.match(
		ruleOf('.pq-signin--split .pq-signin__panel-title.utrecht-heading-3'),
		/--nldesign-website-signin-panel-title-size, 2\.75rem\)/,
	)
	assert.equal(tokens['--nldesign-website-signin-panel-title-size'], '36px')
})
