/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Board conduction/PtTickets: the page stands on the set's tinted ground
 * (#eef2f8) with the table, the secondary action and the side notes drawn
 * white on it. The site root never carried body.layout-base, so the ground
 * token was read nowhere; the surfaces that sat transparent on a white page
 * each take a token, unset keeps them as they were.
 */
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const app = read('src/site/App.vue')
const table = read('src/site/components/collections/CollectionTable.vue')

test('the site root reads the page ground token before the document ground', () => {
	const site = app.slice(app.indexOf('\n.pq-site {'))
	assert.match(
		site.slice(0, site.indexOf('min-height: 100vh')),
		/--pq-bg-color,\s+var\(\s+--nldesign-color-page-background,\s+var\(--utrecht-document-background-color, Canvas\)/,
	)
})

test('the secondary action may take a ground over the vendored clear one', () => {
	assert.match(
		app,
		/\.pq-site \.utrecht-button--secondary-action:not\(:hover, :focus-visible\) \{\s+background-color: var\(\s+--nldesign-website-secondary-action-background,\s+transparent\s+\) !important;/,
	)
})

test('the collection table may be a card, by tokens only', () => {
	const scroll = table.slice(table.indexOf('.pq-collection-table__scroll {'))
	const rule = scroll.slice(0, scroll.indexOf('}'))
	for (const token of [
		'--nldesign-website-collection-table-background',
		'--nldesign-website-collection-table-border-width',
		'--nldesign-website-collection-table-border-color',
		'--nldesign-website-collection-table-border-radius',
	]) {
		assert.ok(rule.includes(token), token)
	}
	assert.doesNotMatch(rule, /#[0-9a-f]{3,8}\b|rgb\(/i)
})

test('mijn-conduction draws those surfaces white on its ground', () => {
	const tokens = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
		.tokens
	assert.equal(tokens['--nldesign-color-page-background'], '#eef2f8')
	assert.equal(tokens['--nldesign-website-secondary-action-background'], '#ffffff')
	assert.equal(tokens['--nldesign-website-collection-table-background'], '#ffffff')
	assert.equal(tokens['--nldesign-website-note-aside-background'], '#ffffff')
})

test('mijn-commonground draws the same surfaces white on its own ground', () => {
	const tokens = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
		.portal.tokens
	assert.equal(tokens['--nldesign-color-page-background'], '#f5f7fa')
	assert.equal(tokens['--nldesign-website-secondary-action-background'], '#ffffff')
	assert.equal(tokens['--nldesign-website-collection-table-background'], '#ffffff')
	assert.equal(tokens['--nldesign-website-note-aside-background'], '#ffffff')
})
